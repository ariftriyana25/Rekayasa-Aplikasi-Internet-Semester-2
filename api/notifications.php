<?php
// api/notifications.php - Notifications API
// REALTIME SYNC MAHASISWA ⇄ DOSEN

header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../config/database2.php';
require_once __DIR__ . '/../includes/admin-settings-helper.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$database = new Database2();
$conn = $database->getConnection();

// GET request - Get notifications
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    
    // Just get count (support both ?count=true and ?action=count)
    if ((isset($_GET['count']) && $_GET['count'] === 'true') || (isset($_GET['action']) && $_GET['action'] === 'count')) {
        try {
            $query = "SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            $count = $stmt->fetchColumn();
            
            echo json_encode(['success' => true, 'count' => (int)$count]);
        } catch (PDOException $e) {
            echo json_encode(['success' => true, 'count' => 0]);
        }
        exit;
    }
    
    // Get all notifications
    try {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
        
        $query = "SELECT n.*, u.full_name as sender_name, u.avatar as sender_avatar
                  FROM notifications n
                  LEFT JOIN users u ON n.sender_id = u.id
                  WHERE n.user_id = :user_id
                  ORDER BY n.created_at DESC
                  LIMIT :limit OFFSET :offset";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get total count
        $countQuery = "SELECT COUNT(*) FROM notifications WHERE user_id = :user_id";
        $countStmt = $conn->prepare($countQuery);
        $countStmt->bindParam(':user_id', $user_id);
        $countStmt->execute();
        $total = $countStmt->fetchColumn();
        
        // Get unread count
        $unreadQuery = "SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0";
        $unreadStmt = $conn->prepare($unreadQuery);
        $unreadStmt->bindParam(':user_id', $user_id);
        $unreadStmt->execute();
        $unread = $unreadStmt->fetchColumn();
        
        echo json_encode([
            'success' => true,
            'data' => $notifications,
            'total' => (int)$total,
            'unread' => (int)$unread
        ]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// POST request - Mark as read, create notification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $input = $_POST;
    }
    
    $action = $input['action'] ?? '';
    
    try {
        switch ($action) {
            case 'mark_as_read':
                $notif_id = $input['id'] ?? 0;
                
                $query = "UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :user_id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':id', $notif_id);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                
                echo json_encode(['success' => true]);
                break;
                
            case 'mark_all_as_read':
                $query = "UPDATE notifications SET is_read = 1 WHERE user_id = :user_id AND is_read = 0";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                
                logActivity($conn, $user_id, 'mark_all_notifications_read', 'Menandai semua notifikasi sebagai dibaca');
                
                echo json_encode(['success' => true, 'marked' => $stmt->rowCount()]);
                break;
                
            case 'create':
                // Create notification (used by system/dosen)
                $target_user = $input['target_user_id'] ?? null;
                $title = $input['title'] ?? '';
                $message = $input['message'] ?? '';
                $type = $input['type'] ?? 'info';
                $link = $input['link'] ?? null;
                
                if (!$target_user || !$title || !$message) {
                    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
                    exit;
                }
                
                // Check for duplicate notification (same user, title, message within last 5 minutes)
                $dupCheck = $conn->prepare("SELECT id FROM notifications 
                    WHERE user_id = :target_user AND title = :title AND message = :message 
                    AND created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
                $dupCheck->bindParam(':target_user', $target_user);
                $dupCheck->bindParam(':title', $title);
                $dupCheck->bindParam(':message', $message);
                $dupCheck->execute();
                
                if ($dupCheck->rowCount() > 0) {
                    echo json_encode(['success' => true, 'message' => 'Notification already exists', 'duplicate' => true]);
                    break;
                }
                
                $query = "INSERT INTO notifications (user_id, sender_id, title, message, type, link, is_read, created_at)
                          VALUES (:target_user, :sender_id, :title, :message, :type, :link, 0, NOW())";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':target_user', $target_user);
                $stmt->bindParam(':sender_id', $user_id);
                $stmt->bindParam(':title', $title);
                $stmt->bindParam(':message', $message);
                $stmt->bindParam(':type', $type);
                $stmt->bindParam(':link', $link);
                $stmt->execute();
                
                echo json_encode(['success' => true, 'id' => $conn->lastInsertId()]);
                break;
                
            case 'delete':
                $notif_id = $input['id'] ?? 0;
                
                $query = "DELETE FROM notifications WHERE id = :id AND user_id = :user_id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':id', $notif_id);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                
                echo json_encode(['success' => true]);
                break;
                
            case 'delete_all':
                $query = "DELETE FROM notifications WHERE user_id = :user_id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                
                logActivity($conn, $user_id, 'delete_all_notifications', 'Menghapus semua notifikasi');
                
                echo json_encode(['success' => true, 'deleted' => $stmt->rowCount()]);
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request method']);
?>