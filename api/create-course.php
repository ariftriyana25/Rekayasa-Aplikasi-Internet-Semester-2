<?php
// File: website/api/create-course.php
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

$title = $_POST['title'] ?? '';
$description = $_POST['description'] ?? '';
$category = $_POST['category'] ?? '';
$total_lessons = $_POST['total_lessons'] ?? 10;

if (empty($title) || empty($description)) {
    echo json_encode(['success' => false, 'message' => 'Judul dan deskripsi harus diisi']);
    exit();
}

$query = "INSERT INTO courses (title, description, instructor_id, category, total_lessons) 
          VALUES (:title, :description, :instructor_id, :category, :total_lessons)";
$stmt = $conn->prepare($query);
$stmt->bindParam(':title', $title);
$stmt->bindParam(':description', $description);
$stmt->bindParam(':instructor_id', $_SESSION['user_id']);
$stmt->bindParam(':category', $category);
$stmt->bindParam(':total_lessons', $total_lessons);

if ($stmt->execute()) {
    $course_id = $conn->lastInsertId();
    
    // Log activity
    logActivity($conn, $_SESSION['user_id'], 'course_create', 'Dosen membuat kursus baru: ' . $title);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Kursus berhasil dibuat',
        'course_id' => $course_id
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal membuat kursus']);
}
?>
