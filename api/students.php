<?php
// website/api/students.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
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
    
    if ($role !== 'dosen') {
        echo json_encode(['success' => false, 'message' => 'Akses ditolak']);
        exit();
    }
    
    if ($course_id) {
        // Get students in specific course
        $query = "SELECT u.id, u.full_name, u.email, u.avatar, uc.progress, uc.enrolled_at,
                         (SELECT COUNT(*) FROM assignment_submissions s 
                          JOIN assignments a ON s.assignment_id = a.id 
                          WHERE s.user_id = u.id AND a.course_id = :course_id) as total_assignments,
                         (SELECT AVG(s.score) FROM assignment_submissions s 
                          JOIN assignments a ON s.assignment_id = a.id 
                          WHERE s.user_id = u.id AND a.course_id = :course_id AND s.status = 'graded') as avg_score
                  FROM users u
                  JOIN user_courses uc ON u.id = uc.user_id
                  WHERE uc.course_id = :course_id AND u.role = 'student'
                  ORDER BY u.full_name ASC";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':course_id', $course_id);
    } else {
        // Get all students
        $query = "SELECT u.id, u.full_name, u.email, u.avatar, u.created_at,
                         (SELECT COUNT(*) FROM user_courses WHERE user_id = u.id) as total_courses,
                         (SELECT AVG(progress) FROM user_courses WHERE user_id = u.id) as avg_progress
                  FROM users u
                  WHERE u.role = 'student'
                  ORDER BY u.created_at DESC";
        
        $stmt = $conn->prepare($query);
    }
    
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $students
    ]);
}
?>