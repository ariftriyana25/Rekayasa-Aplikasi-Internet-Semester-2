<?php
// website/api/export-data.php
require_once '../config/database2.php';

session_start();

if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 401 Unauthorized');
    exit();
}

$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// Collect user data
$user_data = [];

// User info
$user_query = "SELECT id, full_name, email, role, created_at FROM users WHERE id = :user_id";
$user_stmt = $conn->prepare($user_query);
$user_stmt->bindParam(':user_id', $user_id);
$user_stmt->execute();
$user_data['profile'] = $user_stmt->fetch(PDO::FETCH_ASSOC);

// Settings
$settings_query = "SELECT * FROM settings WHERE user_id = :user_id";
$settings_stmt = $conn->prepare($settings_query);
$settings_stmt->bindParam(':user_id', $user_id);
$settings_stmt->execute();
$user_data['settings'] = $settings_stmt->fetch(PDO::FETCH_ASSOC);

// Courses
$courses_query = "SELECT c.*, uc.progress FROM courses c 
                 JOIN user_courses uc ON c.id = uc.course_id 
                 WHERE uc.user_id = :user_id";
$courses_stmt = $conn->prepare($courses_query);
$courses_stmt->bindParam(':user_id', $user_id);
$courses_stmt->execute();
$user_data['courses'] = $courses_stmt->fetchAll(PDO::FETCH_ASSOC);

// Grades
$grades_query = "SELECT * FROM grades WHERE user_id = :user_id";
$grades_stmt = $conn->prepare($grades_query);
$grades_stmt->bindParam(':user_id', $user_id);
$grades_stmt->execute();
$user_data['grades'] = $grades_stmt->fetchAll(PDO::FETCH_ASSOC);

// Convert to JSON
$json_data = json_encode($user_data, JSON_PRETTY_PRINT);

// Send as download
header('Content-Type: application/json');
header('Content-Disposition: attachment; filename="ucic-data-' . date('Y-m-d') . '.json"');
header('Content-Length: ' . strlen($json_data));

echo $json_data;
?>