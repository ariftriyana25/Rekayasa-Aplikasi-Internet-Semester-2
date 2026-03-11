<?php
// File: website/api/get-submission.php
header('Content-Type: application/json');
require_once '../config/database2.php';

session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$submission_id = $_GET['id'] ?? null;
if (!$submission_id) {
    echo json_encode(['success' => false, 'message' => 'Submission ID tidak ditemukan']);
    exit();
}

$db = new Database2();
$conn = $db->getConnection();

$query = "SELECT s.*, u.full_name, u.avatar, u.email,
                 a.title as assignment_title, a.max_score, c.title as course_title
          FROM assignment_submissions s
          JOIN users u ON s.user_id = u.id
          JOIN assignments a ON s.assignment_id = a.id
          JOIN courses c ON a.course_id = c.id
          WHERE s.id = :id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id', $submission_id);
$stmt->execute();

$submission = $stmt->fetch(PDO::FETCH_ASSOC);

if ($submission) {
    echo json_encode(['success' => true, 'data' => $submission]);
} else {
    echo json_encode(['success' => false, 'message' => 'Submission tidak ditemukan']);
}
?>