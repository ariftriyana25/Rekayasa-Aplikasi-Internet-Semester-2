<?php
// api/materials-action.php - Materials API
// REALTIME: Dosen uploads → Mahasiswa sees instantly

header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../config/database2.php';
require_once __DIR__ . '/../includes/admin-settings-helper.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'student';
$database = new Database2();
$conn = $database->getConnection();

// GET - List materials
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'list';
    
    try {
        switch ($action) {
            case 'list':
                if ($role === 'student') {
                    // Get materials from enrolled courses
                    $query = "SELECT m.*, c.title as course_title, c.icon as course_icon, u.full_name as uploader_name
                              FROM materials m
                              JOIN user_courses uc ON m.course_id = uc.course_id
                              JOIN courses c ON m.course_id = c.id
                              JOIN users u ON m.uploaded_by = u.id
                              WHERE uc.user_id = :user_id
                              ORDER BY m.created_at DESC";
                } else {
                    // Get materials uploaded by dosen
                    $query = "SELECT m.*, c.title as course_title
                              FROM materials m
                              LEFT JOIN courses c ON m.course_id = c.id
                              WHERE m.uploaded_by = :user_id
                              ORDER BY m.created_at DESC";
                }
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $materials]);
                break;
                
            case 'by_course':
                $course_id = $_GET['course_id'] ?? 0;
                
                $query = "SELECT m.*, u.full_name as uploader_name
                          FROM materials m
                          JOIN users u ON m.uploaded_by = u.id
                          WHERE m.course_id = :course_id
                          ORDER BY m.created_at DESC";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':course_id', $course_id);
                $stmt->execute();
                $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $materials]);
                break;
                
            case 'download':
                $material_id = $_GET['id'] ?? 0;
                
                // Increment download count
                $updateQuery = "UPDATE materials SET download_count = download_count + 1 WHERE id = :id";
                $updateStmt = $conn->prepare($updateQuery);
                $updateStmt->bindParam(':id', $material_id);
                $updateStmt->execute();
                
                // Get file path
                $query = "SELECT file_path, file_name FROM materials WHERE id = :id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':id', $material_id);
                $stmt->execute();
                $material = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($material) {
                    echo json_encode(['success' => true, 'file_path' => $material['file_path'], 'file_name' => $material['file_name']]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Material not found']);
                }
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// POST - Upload, Update, Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if content type is JSON
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'application/json') !== false) {
        $jsonInput = json_decode(file_get_contents('php://input'), true);
        $_POST = array_merge($_POST, $jsonInput ?? []);
    }
    
    $action = $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'upload':
                // Only dosen can upload
                if ($role !== 'dosen') {
                    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                    exit;
                }
                
                $course_id = $_POST['course_id'] ?? null;
                $title = $_POST['title'] ?? '';
                $description = $_POST['description'] ?? '';
                
                if (empty($title)) {
                    echo json_encode(['success' => false, 'message' => 'Title is required']);
                    exit;
                }
                
                // Handle file upload
                $file_path = null;
                $file_name = null;
                $file_type = null;
                $file_size = null;
                
                if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
                    $upload_dir = __DIR__ . '/../uploads/materials/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $file_name = $_FILES['file']['name'];
                    $file_ext = strtoupper(pathinfo($file_name, PATHINFO_EXTENSION));
                    $new_name = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9.]/', '_', $file_name);
                    $file_path = 'uploads/materials/' . $new_name;
                    $file_type = $file_ext;
                    $file_size = round($_FILES['file']['size'] / 1024) . ' KB';
                    
                    if (!move_uploaded_file($_FILES['file']['tmp_name'], $upload_dir . $new_name)) {
                        echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
                        exit;
                    }
                }
                
                $query = "INSERT INTO materials (course_id, uploaded_by, title, description, file_path, file_name, file_type, file_size)
                          VALUES (:course_id, :uploaded_by, :title, :description, :file_path, :file_name, :file_type, :file_size)";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':course_id', $course_id);
                $stmt->bindParam(':uploaded_by', $user_id);
                $stmt->bindParam(':title', $title);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':file_path', $file_path);
                $stmt->bindParam(':file_name', $file_name);
                $stmt->bindParam(':file_type', $file_type);
                $stmt->bindParam(':file_size', $file_size);
                $stmt->execute();
                
                $material_id = $conn->lastInsertId();
                
                // Notify enrolled students if course_id is set (prevent duplicates)
                if ($course_id) {
                    $notifQuery = "INSERT INTO notifications (user_id, sender_id, title, message, type, link)
                                   SELECT uc.user_id, :sender_id, 'Materi Baru Tersedia', 
                                   CONCAT(:title, ' telah diupload'),
                                   'material', 'materials.php'
                                   FROM user_courses uc
                                   WHERE uc.course_id = :course_id
                                   AND NOT EXISTS (
                                       SELECT 1 FROM notifications n 
                                       WHERE n.user_id = uc.user_id AND n.title = 'Materi Baru Tersedia' 
                                       AND n.message = CONCAT(:title2, ' telah diupload')
                                       AND n.created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
                                   )";
                    $notifStmt = $conn->prepare($notifQuery);
                    $notifStmt->bindParam(':sender_id', $user_id);
                    $notifStmt->bindParam(':title', $title);
                    $notifStmt->bindParam(':title2', $title);
                    $notifStmt->bindParam(':course_id', $course_id);
                    $notifStmt->execute();
                }
                
                // Log activity
                logActivity($conn, $user_id, 'upload_material', 'Upload materi: ' . $title);
                
                echo json_encode(['success' => true, 'id' => $material_id, 'message' => 'Material uploaded']);
                break;
                
            case 'delete':
                $material_id = $_POST['material_id'] ?? 0;
                
                // Get file path first
                $getQuery = "SELECT file_path FROM materials WHERE id = :id AND uploaded_by = :user_id";
                $getStmt = $conn->prepare($getQuery);
                $getStmt->bindParam(':id', $material_id);
                $getStmt->bindParam(':user_id', $user_id);
                $getStmt->execute();
                $material = $getStmt->fetch(PDO::FETCH_ASSOC);
                
                if ($material) {
                    // Delete file
                    $full_path = __DIR__ . '/../' . $material['file_path'];
                    if (file_exists($full_path)) {
                        unlink($full_path);
                    }
                    
                    // Delete from database
                    $deleteQuery = "DELETE FROM materials WHERE id = :id AND uploaded_by = :user_id";
                    $deleteStmt = $conn->prepare($deleteQuery);
                    $deleteStmt->bindParam(':id', $material_id);
                    $deleteStmt->bindParam(':user_id', $user_id);
                    $deleteStmt->execute();
                    
                    // Log activity
                    logActivity($conn, $user_id, 'delete_material', 'Hapus materi ID: ' . $material_id);
                    
                    echo json_encode(['success' => true, 'message' => 'Material deleted']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Material not found']);
                }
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
