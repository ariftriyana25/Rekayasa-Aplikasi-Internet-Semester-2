<?php
// api/assignment-submit.php - Handle file upload for assignment submissions
header('Content-Type: application/json');
session_start();
require_once '../config/database2.php';
require_once '../includes/admin-settings-helper.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$db = new Database2();
$conn = $db->getConnection();

$user_id = $_SESSION['user_id'];
$assignment_id = $_POST['assignment_id'] ?? 0;
$submission_text = $_POST['submission_text'] ?? '';
$file_path = null;
$file_name = null;

// Handle file upload
if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../uploads/assignments/';
    
    // Create directory if not exists
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $original_name = $_FILES['file']['name'];
    $file_ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
    
    // Validate file extension
    $allowed_ext = ['pdf', 'doc', 'docx', 'zip', 'jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($file_ext, $allowed_ext)) {
        echo json_encode(['success' => false, 'message' => 'Format file tidak diizinkan. Gunakan: ' . implode(', ', $allowed_ext)]);
        exit();
    }
    
    // Validate file size (10MB max)
    if ($_FILES['file']['size'] > 10 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'Ukuran file maksimal 10MB']);
        exit();
    }
    
    // Generate unique filename
    $new_filename = 'submission_' . $user_id . '_' . $assignment_id . '_' . time() . '.' . $file_ext;
    $target_path = $upload_dir . $new_filename;
    
    if (move_uploaded_file($_FILES['file']['tmp_name'], $target_path)) {
        $file_path = 'uploads/assignments/' . $new_filename;
        $file_name = $original_name;
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal mengunggah file']);
        exit();
    }
}

try {
    // Check if assignment exists and get deadline
    $deadline_query = "SELECT a.deadline, a.title FROM assignments a WHERE a.id = :assignment_id";
    $deadline_stmt = $conn->prepare($deadline_query);
    $deadline_stmt->bindParam(':assignment_id', $assignment_id);
    $deadline_stmt->execute();
    $assignment = $deadline_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$assignment) {
        echo json_encode(['success' => false, 'message' => 'Tugas tidak ditemukan']);
        exit();
    }
    
    $is_late = strtotime($assignment['deadline']) < time() ? 1 : 0;
    
    // Check if already submitted
    $check_query = "SELECT id, file_path FROM assignment_submissions WHERE assignment_id = :assignment_id AND user_id = :user_id";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bindParam(':assignment_id', $assignment_id);
    $check_stmt->bindParam(':user_id', $user_id);
    $check_stmt->execute();
    $existing = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        // Update existing submission
        // If new file uploaded, delete old file
        if ($file_path && $existing['file_path'] && file_exists('../' . $existing['file_path'])) {
            unlink('../' . $existing['file_path']);
        }
        
        // Keep old file if no new file uploaded
        if (!$file_path) {
            $file_path = $existing['file_path'];
        }
        
        $query = "UPDATE assignment_submissions 
                  SET submission_text = :text, file_path = :file_path, file_name = :file_name, 
                      submitted_at = NOW(), status = 'submitted', is_late = :is_late
                  WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':text', $submission_text);
        $stmt->bindParam(':file_path', $file_path);
        $stmt->bindParam(':file_name', $file_name);
        $stmt->bindParam(':is_late', $is_late);
        $stmt->bindParam(':id', $existing['id']);
        $stmt->execute();
    } else {
        // New submission
        $query = "INSERT INTO assignment_submissions (assignment_id, user_id, submission_text, file_path, file_name, status, is_late, submitted_at)
                  VALUES (:assignment_id, :user_id, :text, :file_path, :file_name, 'submitted', :is_late, NOW())";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':assignment_id', $assignment_id);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':text', $submission_text);
        $stmt->bindParam(':file_path', $file_path);
        $stmt->bindParam(':file_name', $file_name);
        $stmt->bindParam(':is_late', $is_late);
        $stmt->execute();
    }
    
    // Log activity
    logActivity($conn, $user_id, 'assignment_submit', 'Mengumpulkan tugas: ' . $assignment['title']);
    
    // Notify instructor
    $notif_query = "INSERT INTO notifications (user_id, sender_id, title, message, type, link, created_at)
                    SELECT a.created_by, :student_id, 'Tugas Dikumpulkan', 
                    CONCAT((SELECT full_name FROM users WHERE id = :student_id2), ' mengumpulkan tugas: ', a.title),
                    'assignment', CONCAT('assignment-detail-dosen.php?id=', a.id), NOW()
                    FROM assignments a WHERE a.id = :assignment_id";
    $notif_stmt = $conn->prepare($notif_query);
    $notif_stmt->bindParam(':student_id', $user_id);
    $notif_stmt->bindParam(':student_id2', $user_id);
    $notif_stmt->bindParam(':assignment_id', $assignment_id);
    $notif_stmt->execute();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Tugas berhasil dikumpulkan',
        'is_late' => $is_late,
        'file_path' => $file_path
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>

