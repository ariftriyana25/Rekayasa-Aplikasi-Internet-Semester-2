<?php
// website/api/teaching-materials.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database2.php';

session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$db = new Database2();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user_id = $_SESSION['user_id'];
    $role = $_SESSION['role'] ?? 'student';
    $course_id = $_GET['course_id'] ?? null;
    
    if ($role === 'dosen') {
        // Dosen sees materials they uploaded
        $query = "SELECT tm.*, c.title as course_title, u.full_name as uploader_name
                  FROM teaching_materials tm
                  JOIN courses c ON tm.course_id = c.id
                  JOIN users u ON tm.uploaded_by = u.id
                  WHERE tm.uploaded_by = :user_id";
        
        if ($course_id) {
            $query .= " AND tm.course_id = :course_id";
        }
        
        $query .= " ORDER BY tm.created_at DESC";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        if ($course_id) {
            $stmt->bindParam(':course_id', $course_id);
        }
    } else {
        // Student sees materials from their courses
        $query = "SELECT tm.*, c.title as course_title, u.full_name as uploader_name
                  FROM teaching_materials tm
                  JOIN courses c ON tm.course_id = c.id
                  JOIN users u ON tm.uploaded_by = u.id
                  WHERE EXISTS (SELECT 1 FROM user_courses uc WHERE uc.user_id = :user_id AND uc.course_id = tm.course_id)";
        
        if ($course_id) {
            $query .= " AND tm.course_id = :course_id";
        }
        
        $query .= " ORDER BY tm.created_at DESC";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        if ($course_id) {
            $stmt->bindParam(':course_id', $course_id);
        }
    }
    
    $stmt->execute();
    $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $materials
    ]);
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $user_id = $_SESSION['user_id'];
    $role = $_SESSION['role'] ?? 'student';
    
    if ($role !== 'dosen') {
        echo json_encode(['success' => false, 'message' => 'Hanya dosen yang dapat mengupload materi']);
        exit();
    }
    
    $query = "INSERT INTO teaching_materials (course_id, title, description, file_path, file_type, uploaded_by) 
              VALUES (:course_id, :title, :description, :file_path, :file_type, :user_id)";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':course_id', $data['course_id']);
    $stmt->bindParam(':title', $data['title']);
    $stmt->bindParam(':description', $data['description']);
    $stmt->bindParam(':file_path', $data['file_path']);
    $stmt->bindParam(':file_type', $data['file_type']);
    $stmt->bindParam(':user_id', $user_id);
    
    if ($stmt->execute()) {
        // Create notification for students
        $notificationQuery = "INSERT INTO notifications (user_id, title, message, type) 
                              SELECT uc.user_id, 'Materi Baru', :message, 'announcement'
                              FROM user_courses uc
                              WHERE uc.course_id = :course_id AND uc.user_id != :user_id";
        $notificationStmt = $conn->prepare($notificationQuery);
        $message = "Materi baru: " . $data['title'] . " telah diupload untuk kursus " . $data['course_id'];
        $notificationStmt->bindParam(':message', $message);
        $notificationStmt->bindParam(':course_id', $data['course_id']);
        $notificationStmt->bindParam(':user_id', $user_id);
        $notificationStmt->execute();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Materi berhasil diupload',
            'material_id' => $conn->lastInsertId()
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal mengupload materi']);
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $material_id = $_GET['id'] ?? null;
    $user_id = $_SESSION['user_id'];
    
    if (!$material_id) {
        echo json_encode(['success' => false, 'message' => 'Material ID tidak ditemukan']);
        exit();
    }
    
    // Check if user owns the material
    $checkQuery = "SELECT * FROM teaching_materials WHERE id = :id AND uploaded_by = :user_id";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bindParam(':id', $material_id);
    $checkStmt->bindParam(':user_id', $user_id);
    $checkStmt->execute();
    
    if (!$checkStmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Anda tidak memiliki akses untuk menghapus materi ini']);
        exit();
    }
    
    $query = "DELETE FROM teaching_materials WHERE id = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $material_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Materi berhasil dihapus']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus materi']);
    }
}
?>