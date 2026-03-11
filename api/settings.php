<?php
// api/settings.php - Settings API for Theme, AI, Notifications Toggle
// REALTIME SYNC TO DATABASE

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

// Get admin settings
$admin_settings = getAdminSettings($conn);
$ai_globally_enabled = $admin_settings['ai_global_enabled'] === '1';
$email_globally_enabled = $admin_settings['email_notifications'] === '1';

// Handle GET request - Get settings
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $query = "SELECT * FROM settings WHERE user_id = :user_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($settings) {
            // Add admin lock info
            $settings['ai_locked'] = !$ai_globally_enabled;
            $settings['email_locked'] = !$email_globally_enabled;
            echo json_encode(['success' => true, 'data' => $settings]);
        } else {
            // Create default settings
            $insert = "INSERT INTO settings (user_id, theme, ai_assistant_enabled, notifications_enabled, push_notifications, navbar_enabled) 
                       VALUES (:user_id, 'light', 1, 1, 1, 1)";
            $insertStmt = $conn->prepare($insert);
            $insertStmt->bindParam(':user_id', $user_id);
            $insertStmt->execute();
            
            echo json_encode(['success' => true, 'data' => [
                'theme' => 'light',
                'ai_assistant_enabled' => 1,
                'notifications_enabled' => 1,
                'push_notifications' => 1,
                'navbar_enabled' => 1,
                'ai_locked' => !$ai_globally_enabled,
                'email_locked' => !$email_globally_enabled
            ]]);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Handle POST request - Update settings
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $input = $_POST;
    }
    
    $action = $input['action'] ?? '';
    
    try {
        switch ($action) {
            case 'update_theme':
                $theme = $input['theme'] ?? 'light';
                $theme = in_array($theme, ['light', 'dark']) ? $theme : 'light';
                
                // Update or insert
                $query = "INSERT INTO settings (user_id, theme) VALUES (:user_id, :theme)
                          ON DUPLICATE KEY UPDATE theme = :theme2";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':theme', $theme);
                $stmt->bindParam(':theme2', $theme);
                $stmt->execute();
                
                // Update session
                $_SESSION['theme'] = $theme;
                
                echo json_encode(['success' => true, 'theme' => $theme]);
                break;
                
            case 'update_ai':
                // Check if AI is globally enabled
                if (!$ai_globally_enabled) {
                    echo json_encode(['success' => false, 'message' => 'AI Assistant dinonaktifkan oleh administrator', 'locked' => true]);
                    break;
                }
                
                $enabled = $input['enabled'] ? 1 : 0;
                
                $query = "INSERT INTO settings (user_id, ai_assistant_enabled) VALUES (:user_id, :enabled)
                          ON DUPLICATE KEY UPDATE ai_assistant_enabled = :enabled2";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':enabled', $enabled);
                $stmt->bindParam(':enabled2', $enabled);
                $stmt->execute();
                
                echo json_encode(['success' => true, 'ai_enabled' => $enabled]);
                break;
                
            case 'update_notifications':
            case 'update_push':
                $enabled = $input['enabled'] ? 1 : 0;
                
                $query = "INSERT INTO settings (user_id, push_notifications) VALUES (:user_id, :enabled)
                          ON DUPLICATE KEY UPDATE push_notifications = :enabled2";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':enabled', $enabled);
                $stmt->bindParam(':enabled2', $enabled);
                $stmt->execute();
                
                echo json_encode(['success' => true, 'push_notifications' => $enabled]);
                break;
                
            case 'update_email':
                // Check if email is globally enabled
                if (!$email_globally_enabled) {
                    echo json_encode(['success' => false, 'message' => 'Email notifications dinonaktifkan oleh administrator', 'locked' => true]);
                    break;
                }
                
                $enabled = $input['enabled'] ? 1 : 0;
                
                $query = "INSERT INTO settings (user_id, email_notifications) VALUES (:user_id, :enabled)
                          ON DUPLICATE KEY UPDATE email_notifications = :enabled2";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':enabled', $enabled);
                $stmt->bindParam(':enabled2', $enabled);
                $stmt->execute();
                
                echo json_encode(['success' => true, 'email_notifications' => $enabled]);
                break;
                
            case 'update_all':
                $theme = $input['theme'] ?? 'light';
                $ai = $input['ai_assistant_enabled'] ?? 1;
                $notif = $input['notifications_enabled'] ?? 1;
                $push = $input['push_notifications'] ?? 1;
                $email_notif = $input['email_notifications'] ?? 1;
                
                $query = "INSERT INTO settings (user_id, theme, ai_assistant_enabled, notifications_enabled, push_notifications, email_notifications) 
                          VALUES (:user_id, :theme, :ai, :notif, :push, :email)
                          ON DUPLICATE KEY UPDATE 
                          theme = VALUES(theme),
                          ai_assistant_enabled = VALUES(ai_assistant_enabled),
                          notifications_enabled = VALUES(notifications_enabled),
                          push_notifications = VALUES(push_notifications),
                          email_notifications = VALUES(email_notifications)";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':theme', $theme);
                $stmt->bindParam(':ai', $ai);
                $stmt->bindParam(':notif', $notif);
                $stmt->bindParam(':push', $push);
                $stmt->bindParam(':email', $email_notif);
                $stmt->execute();
                
                $_SESSION['theme'] = $theme;
                
                echo json_encode(['success' => true, 'message' => 'Settings updated']);
                break;
                
            case 'delete_account':
                // Delete user account
                $password = $input['password'] ?? '';
                
                // Verify password first
                $userQuery = $conn->prepare("SELECT password FROM users WHERE id = ?");
                $userQuery->execute([$user_id]);
                $userData = $userQuery->fetch(PDO::FETCH_ASSOC);
                
                if (!$userData || !password_verify($password, $userData['password'])) {
                    echo json_encode(['success' => false, 'message' => 'Password salah']);
                    break;
                }
                
                // Log activity before delete
                logActivity($conn, $user_id, 'account_delete', 'User menghapus akun');
                
                // Delete related data
                $conn->prepare("DELETE FROM settings WHERE user_id = ?")->execute([$user_id]);
                $conn->prepare("DELETE FROM notifications WHERE user_id = ?")->execute([$user_id]);
                $conn->prepare("DELETE FROM sessions WHERE user_id = ?")->execute([$user_id]);
                $conn->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
                
                // Destroy session
                session_destroy();
                
                echo json_encode(['success' => true, 'message' => 'Akun berhasil dihapus', 'redirect' => 'login.php']);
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
