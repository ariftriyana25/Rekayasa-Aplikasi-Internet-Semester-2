<?php
// api/grades.php - Grades API
// REALTIME: Dosen grades → Mahasiswa sees instantly
// Accumulated stats for both dashboards

header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../config/database2.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'student';
$database = new Database2();
$conn = $database->getConnection();

// GET - Get grades
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'list';
    
    try {
        switch ($action) {
            case 'list':
                if ($role === 'student') {
                    // Get student's grades
                    $query = "SELECT s.*, a.title as assignment_title, a.max_score, a.deadline,
                              c.title as course_title, c.icon as course_icon,
                              u.full_name as grader_name
                              FROM assignment_submissions s
                              JOIN assignments a ON s.assignment_id = a.id
                              JOIN courses c ON a.course_id = c.id
                              LEFT JOIN users u ON s.graded_by = u.id
                              WHERE s.user_id = :user_id AND s.grade IS NOT NULL
                              ORDER BY s.graded_at DESC";
                } else {
                    // Get all grades given by dosen
                    $query = "SELECT s.*, a.title as assignment_title, a.max_score,
                              c.title as course_title,
                              u.full_name as student_name, u.avatar as student_avatar
                              FROM assignment_submissions s
                              JOIN assignments a ON s.assignment_id = a.id
                              JOIN courses c ON a.course_id = c.id
                              JOIN users u ON s.user_id = u.id
                              WHERE c.instructor_id = :user_id AND s.grade IS NOT NULL
                              ORDER BY s.graded_at DESC";
                }
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $grades]);
                break;
                
            case 'summary':
                if ($role === 'student') {
                    // Student's grade summary
                    $query = "SELECT 
                              COUNT(*) as total_graded,
                              AVG(s.grade) as average_grade,
                              MAX(s.grade) as highest_grade,
                              MIN(s.grade) as lowest_grade,
                              SUM(CASE WHEN s.grade >= 85 THEN 1 ELSE 0 END) as grade_a,
                              SUM(CASE WHEN s.grade >= 70 AND s.grade < 85 THEN 1 ELSE 0 END) as grade_b,
                              SUM(CASE WHEN s.grade >= 55 AND s.grade < 70 THEN 1 ELSE 0 END) as grade_c,
                              SUM(CASE WHEN s.grade < 55 THEN 1 ELSE 0 END) as grade_d
                              FROM assignment_submissions s
                              WHERE s.user_id = :user_id AND s.grade IS NOT NULL";
                } else {
                    // Dosen's grading summary (all students)
                    $query = "SELECT 
                              COUNT(*) as total_graded,
                              AVG(s.grade) as average_grade,
                              MAX(s.grade) as highest_grade,
                              MIN(s.grade) as lowest_grade,
                              SUM(CASE WHEN s.grade >= 85 THEN 1 ELSE 0 END) as grade_a,
                              SUM(CASE WHEN s.grade >= 70 AND s.grade < 85 THEN 1 ELSE 0 END) as grade_b,
                              SUM(CASE WHEN s.grade >= 55 AND s.grade < 70 THEN 1 ELSE 0 END) as grade_c,
                              SUM(CASE WHEN s.grade < 55 THEN 1 ELSE 0 END) as grade_d
                              FROM assignment_submissions s
                              JOIN assignments a ON s.assignment_id = a.id
                              JOIN courses c ON a.course_id = c.id
                              WHERE c.instructor_id = :user_id AND s.grade IS NOT NULL";
                }
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                $summary = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Round average
                $summary['average_grade'] = round($summary['average_grade'] ?? 0, 1);
                
                echo json_encode(['success' => true, 'data' => $summary]);
                break;
                
            case 'by_course':
                $course_id = $_GET['course_id'] ?? 0;
                
                if ($role === 'student') {
                    $query = "SELECT s.*, a.title as assignment_title, a.max_score, a.deadline
                              FROM assignment_submissions s
                              JOIN assignments a ON s.assignment_id = a.id
                              WHERE a.course_id = :course_id AND s.user_id = :user_id AND s.grade IS NOT NULL
                              ORDER BY a.deadline ASC";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':course_id', $course_id);
                    $stmt->bindParam(':user_id', $user_id);
                } else {
                    $query = "SELECT s.*, a.title as assignment_title, a.max_score,
                              u.full_name as student_name, u.avatar as student_avatar
                              FROM assignment_submissions s
                              JOIN assignments a ON s.assignment_id = a.id
                              JOIN users u ON s.user_id = u.id
                              WHERE a.course_id = :course_id AND s.grade IS NOT NULL
                              ORDER BY s.graded_at DESC";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':course_id', $course_id);
                }
                
                $stmt->execute();
                $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $grades]);
                break;
                
            case 'leaderboard':
                // Top students across all courses (for dosen dashboard)
                $query = "SELECT u.id, u.full_name, u.avatar, u.email,
                          AVG(s.grade) as avg_grade,
                          COUNT(s.id) as total_submissions
                          FROM assignment_submissions s
                          JOIN users u ON s.user_id = u.id
                          JOIN assignments a ON s.assignment_id = a.id
                          JOIN courses c ON a.course_id = c.id
                          WHERE c.instructor_id = :user_id AND s.grade IS NOT NULL
                          GROUP BY u.id
                          HAVING total_submissions >= 3
                          ORDER BY avg_grade DESC
                          LIMIT 10";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                $leaderboard = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $leaderboard]);
                break;
                
            case 'distribution':
                // Grade distribution for charts
                if ($role === 'dosen') {
                    $query = "SELECT 
                              SUM(CASE WHEN s.grade >= 85 THEN 1 ELSE 0 END) as grade_a,
                              SUM(CASE WHEN s.grade >= 70 AND s.grade < 85 THEN 1 ELSE 0 END) as grade_b,
                              SUM(CASE WHEN s.grade >= 55 AND s.grade < 70 THEN 1 ELSE 0 END) as grade_c,
                              SUM(CASE WHEN s.grade < 55 THEN 1 ELSE 0 END) as grade_d,
                              COUNT(*) as total
                              FROM assignment_submissions s
                              JOIN assignments a ON s.assignment_id = a.id
                              JOIN courses c ON a.course_id = c.id
                              WHERE c.instructor_id = :user_id AND s.grade IS NOT NULL";
                } else {
                    $query = "SELECT 
                              SUM(CASE WHEN grade >= 85 THEN 1 ELSE 0 END) as grade_a,
                              SUM(CASE WHEN grade >= 70 AND grade < 85 THEN 1 ELSE 0 END) as grade_b,
                              SUM(CASE WHEN grade >= 55 AND grade < 70 THEN 1 ELSE 0 END) as grade_c,
                              SUM(CASE WHEN grade < 55 THEN 1 ELSE 0 END) as grade_d,
                              COUNT(*) as total
                              FROM assignment_submissions
                              WHERE user_id = :user_id AND grade IS NOT NULL";
                }
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                $distribution = $stmt->fetch(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $distribution]);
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