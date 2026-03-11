<?php
// website/api/grades-action.php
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
    if ($action === 'save_grade') {
        $submission_id = $_POST['submission_id'];
        $grade = $_POST['grade'];
        $feedback = $_POST['feedback'] ?? '';
        
        // Get student info for logging
        $subStmt = $conn->prepare("SELECT s.user_id, a.title, u.full_name FROM submissions s 
            JOIN assignments a ON s.assignment_id = a.id 
            JOIN users u ON s.user_id = u.id WHERE s.id = ?");
        $subStmt->execute([$submission_id]);
        $subInfo = $subStmt->fetch(PDO::FETCH_ASSOC);
        
        $stmt = $conn->prepare("UPDATE submissions SET grade = :grade, feedback = :feedback, status = 'graded' WHERE id = :id");
        $stmt->execute([
            ':grade' => $grade,
            ':feedback' => $feedback,
            ':id' => $submission_id
        ]);
        
        // Log grading activity
        $description = 'Memberi nilai ' . $grade . ' untuk ' . ($subInfo['full_name'] ?? '') . ' pada tugas: ' . ($subInfo['title'] ?? '');
        logActivity($conn, $user_id, 'grade_submission', $description);
        
        echo json_encode(['success' => true, 'message' => 'Nilai berhasil disimpan']);
        
    } elseif ($action === 'save_feedback') {
        $submission_id = $_POST['submission_id'];
        $feedback = $_POST['feedback'];
        
        $stmt = $conn->prepare("UPDATE submissions SET feedback = :feedback WHERE id = :id");
        $stmt->execute([
            ':feedback' => $feedback,
            ':id' => $submission_id
        ]);
        
        logActivity($conn, $user_id, 'save_feedback', 'Memberikan feedback untuk submission #' . $submission_id);
        
        echo json_encode(['success' => true, 'message' => 'Feedback berhasil disimpan']);
        
    } elseif ($action === 'bulk_save') {
        // Implement bulk save if needed
        echo json_encode(['success' => false, 'message' => 'Not implemented yet']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
