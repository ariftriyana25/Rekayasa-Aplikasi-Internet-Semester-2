<?php
// website/api/assignments-action.php
header('Content-Type: application/json');
require_once '../config/database2.php';
require_once '../includes/admin-settings-helper.php';

session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? 'student') !== 'dosen') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

try {
    if ($action === 'create' || $action === 'add') {
        $course_id = $_POST['course_id'];
        $title = $_POST['title'];
        $description = $_POST['description'] ?? '';
        $instructions = $_POST['instructions'] ?? '';
        $deadline = $_POST['deadline'];
        $max_score = $_POST['max_score'] ?? 100;
        
        // Handle instruction file upload
        $instruction_file = null;
        $instruction_file_name = null;
        
        if (isset($_FILES['instruction_file']) && $_FILES['instruction_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['instruction_file'];
            $uploadDir = '../uploads/instructions/';
            
            // Create directory if not exists
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            // Generate unique filename
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'instruction_' . time() . '_' . uniqid() . '.' . $ext;
            $filePath = $uploadDir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filePath)) {
                $instruction_file = 'uploads/instructions/' . $filename;
                $instruction_file_name = $file['name'];
            }
        }
        
        $query = "INSERT INTO assignments (course_id, title, description, instructions, deadline, max_score, instruction_file, instruction_file_name, created_by, is_published, created_at) 
                  VALUES (:course_id, :title, :description, :instructions, :deadline, :max_score, :instruction_file, :instruction_file_name, :created_by, 1, NOW())";
        $stmt = $conn->prepare($query);
        $stmt->execute([
            ':course_id' => $course_id,
            ':title' => $title,
            ':description' => $description,
            ':instructions' => $instructions,
            ':deadline' => $deadline,
            ':max_score' => $max_score,
            ':instruction_file' => $instruction_file,
            ':instruction_file_name' => $instruction_file_name,
            ':created_by' => $user_id
        ]);
        
        $assignment_id = $conn->lastInsertId();
        
        // Notify all enrolled students (prevent duplicates)
        $notifQuery = "INSERT INTO notifications (user_id, sender_id, title, message, type, link)
                       SELECT uc.user_id, :sender_id, :notif_title, :notif_message, 'assignment', :link
                       FROM user_courses uc
                       WHERE uc.course_id = :course_id
                       AND NOT EXISTS (
                           SELECT 1 FROM notifications n 
                           WHERE n.user_id = uc.user_id AND n.title = :notif_title2 
                           AND n.created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
                       )";
        $notifStmt = $conn->prepare($notifQuery);
        $notifTitle = "Tugas Baru: $title";
        $notifMessage = "Deadline: " . date('d M Y H:i', strtotime($deadline));
        $notifLink = "assignments.php?id=$assignment_id";
        $notifStmt->bindParam(':sender_id', $user_id);
        $notifStmt->bindParam(':notif_title', $notifTitle);
        $notifStmt->bindParam(':notif_title2', $notifTitle);
        $notifStmt->bindParam(':notif_message', $notifMessage);
        $notifStmt->bindParam(':link', $notifLink);
        $notifStmt->bindParam(':course_id', $course_id);
        $notifStmt->execute();
        
        // Log activity
        logActivity($conn, $user_id, 'assignment_create', 'Dosen membuat tugas: ' . $title);
        
        echo json_encode(['success' => true, 'id' => $assignment_id, 'message' => 'Tugas berhasil dibuat']);
        
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        
        // Get assignment title for logging
        $titleStmt = $conn->prepare("SELECT title FROM assignments WHERE id = ?");
        $titleStmt->execute([$id]);
        $assignmentTitle = $titleStmt->fetchColumn() ?: 'Unknown';
        
        $stmt = $conn->prepare("DELETE FROM assignments WHERE id = :id");
        $stmt->execute([':id' => $id]);
        
        // Log activity
        logActivity($conn, $user_id, 'assignment_delete', 'Dosen menghapus tugas: ' . $assignmentTitle);
        
        echo json_encode(['success' => true, 'message' => 'Tugas berhasil dihapus']);
        
    } elseif ($action === 'grade') {
        // Grade a submission
        $submission_id = $_POST['submission_id'];
        $grade = $_POST['grade'];
        $feedback = $_POST['feedback'] ?? '';
        
        // Get student info for logging
        $studentStmt = $conn->prepare("SELECT u.full_name, a.title 
                                        FROM assignment_submissions s 
                                        JOIN users u ON s.user_id = u.id 
                                        JOIN assignments a ON s.assignment_id = a.id 
                                        WHERE s.id = ?");
        $studentStmt->execute([$submission_id]);
        $subInfo = $studentStmt->fetch(PDO::FETCH_ASSOC);
        
        $stmt = $conn->prepare("UPDATE assignment_submissions SET grade = :grade, feedback = :feedback, status = 'graded' WHERE id = :id");
        $stmt->execute([
            ':grade' => $grade,
            ':feedback' => $feedback,
            ':id' => $submission_id
        ]);
        
        // Log activity
        $logDesc = 'Dosen memberikan nilai: ' . $grade . ' untuk ' . ($subInfo['full_name'] ?? 'mahasiswa') . ' - ' . ($subInfo['title'] ?? 'tugas');
        logActivity($conn, $user_id, 'assignment_grade', $logDesc);
        
        echo json_encode(['success' => true, 'message' => 'Nilai berhasil disimpan']);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>

