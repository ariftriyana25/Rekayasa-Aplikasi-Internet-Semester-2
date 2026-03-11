<?php
// api/courses.php - Courses API
// REALTIME SYNC: Dosen creates → Mahasiswa sees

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

// GET - List courses
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'list';
    
    try {
        switch ($action) {
            case 'list':
                // For students - show enrolled courses
                if ($role === 'student') {
                    $query = "SELECT c.*, uc.progress, uc.enrolled_at, u.full_name as instructor_name, u.avatar as instructor_avatar,
                              (SELECT COUNT(*) FROM course_lessons WHERE course_id = c.id) as total_lessons,
                              (SELECT COUNT(*) FROM lesson_progress WHERE course_id = c.id AND user_id = :user_id AND is_completed = 1) as completed_lessons
                              FROM user_courses uc
                              JOIN courses c ON uc.course_id = c.id
                              JOIN users u ON c.instructor_id = u.id
                              WHERE uc.user_id = :user_id
                              ORDER BY uc.enrolled_at DESC";
                } else {
                    // For dosen - show their courses
                    $query = "SELECT c.*, u.full_name as instructor_name,
                              (SELECT COUNT(*) FROM user_courses WHERE course_id = c.id) as enrolled_students,
                              (SELECT COUNT(*) FROM course_lessons WHERE course_id = c.id) as total_lessons
                              FROM courses c
                              JOIN users u ON c.instructor_id = u.id
                              WHERE c.instructor_id = :user_id
                              ORDER BY c.created_at DESC";
                }
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $courses]);
                break;
                
            case 'available':
                // Show all available courses (for enrollment)
                $query = "SELECT c.*, u.full_name as instructor_name, u.avatar as instructor_avatar,
                          (SELECT COUNT(*) FROM user_courses WHERE course_id = c.id) as enrolled_students,
                          (SELECT COUNT(*) FROM user_courses WHERE course_id = c.id AND user_id = :user_id) as is_enrolled
                          FROM courses c
                          JOIN users u ON c.instructor_id = u.id
                          WHERE c.is_active = 1 AND c.is_published = 1
                          ORDER BY c.created_at DESC";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $courses]);
                break;
                
            case 'detail':
                $course_id = $_GET['course_id'] ?? $_GET['id'] ?? 0;
                
                $query = "SELECT c.*, u.full_name as instructor_name, u.avatar as instructor_avatar, u.bio as instructor_bio,
                          (SELECT COUNT(*) FROM user_courses WHERE course_id = c.id) as enrolled_students,
                          (SELECT COUNT(*) FROM course_lessons WHERE course_id = c.id) as total_lessons,
                          (SELECT COUNT(*) FROM assignments WHERE course_id = c.id) as total_assignments
                          FROM courses c
                          JOIN users u ON c.instructor_id = u.id
                          WHERE c.id = :course_id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':course_id', $course_id);
                $stmt->execute();
                $course = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$course) {
                    echo json_encode(['success' => false, 'message' => 'Course not found']);
                    exit;
                }
                
                // Get lessons
                $lessonQuery = "SELECT cl.*, 
                                (SELECT is_completed FROM lesson_progress WHERE lesson_id = cl.id AND user_id = :user_id) as is_completed
                                FROM course_lessons cl
                                WHERE cl.course_id = :course_id
                                ORDER BY cl.lesson_order ASC";
                $lessonStmt = $conn->prepare($lessonQuery);
                $lessonStmt->bindParam(':course_id', $course_id);
                $lessonStmt->bindParam(':user_id', $user_id);
                $lessonStmt->execute();
                $lessons = $lessonStmt->fetchAll(PDO::FETCH_ASSOC);
                
                $course['lessons'] = $lessons;
                
                echo json_encode(['success' => true, 'data' => $course]);
                break;
                
            case 'students':
                // Get students enrolled in a course (for dosen)
                $course_id = $_GET['course_id'] ?? 0;
                
                $query = "SELECT u.id, u.full_name, u.email, u.avatar, uc.progress, uc.enrolled_at,
                          (SELECT AVG(grade) FROM assignment_submissions s 
                           JOIN assignments a ON s.assignment_id = a.id 
                           WHERE a.course_id = :course_id AND s.user_id = u.id AND s.grade IS NOT NULL) as avg_grade
                          FROM user_courses uc
                          JOIN users u ON uc.user_id = u.id
                          WHERE uc.course_id = :course_id
                          ORDER BY u.full_name ASC";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':course_id', $course_id);
                $stmt->execute();
                $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $students]);
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// POST - Create, Update, Enroll, etc.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) $input = $_POST;
    
    $action = $input['action'] ?? '';
    
    try {
        switch ($action) {
            case 'create':
                // Only dosen can create courses
                if ($role !== 'dosen') {
                    echo json_encode(['success' => false, 'message' => 'Only dosen can create courses']);
                    exit;
                }
                
                $title = $input['title'] ?? '';
                $description = $input['description'] ?? '';
                $category = $input['category'] ?? '';
                $icon = $input['icon'] ?? 'bx bxs-book';
                $youtube_playlist = $input['youtube_playlist'] ?? 'https://www.youtube.com/playlist?list=PLDB20iq34q9PUGfXbJhZUNxuJSEMQgKUH';
                
                if (empty($title)) {
                    echo json_encode(['success' => false, 'message' => 'Title is required']);
                    exit;
                }
                
                $query = "INSERT INTO courses (title, description, category, icon, instructor_id, youtube_playlist, is_active, is_published)
                          VALUES (:title, :description, :category, :icon, :instructor_id, :playlist, 1, 1)";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':title', $title);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':category', $category);
                $stmt->bindParam(':icon', $icon);
                $stmt->bindParam(':instructor_id', $user_id);
                $stmt->bindParam(':playlist', $youtube_playlist);
                $stmt->execute();
                
                $course_id = $conn->lastInsertId();
                
                // Create default 10 lessons
                for ($i = 1; $i <= 10; $i++) {
                    $lessonTitle = "Lesson $i - $title";
                    $lessonQuery = "INSERT INTO course_lessons (course_id, title, lesson_order) VALUES (:course_id, :title, :order)";
                    $lessonStmt = $conn->prepare($lessonQuery);
                    $lessonStmt->bindParam(':course_id', $course_id);
                    $lessonStmt->bindParam(':title', $lessonTitle);
                    $lessonStmt->bindParam(':order', $i);
                    $lessonStmt->execute();
                }
                
                // Log activity
                logActivity($conn, $user_id, 'create_course', 'Membuat course: ' . $title);
                
                echo json_encode(['success' => true, 'id' => $course_id, 'message' => 'Course created with 10 lessons']);
                break;
                
            case 'enroll':
                // Student enrolls in course
                $course_id = $input['course_id'] ?? 0;
                
                // Check if already enrolled
                $checkQuery = "SELECT id FROM user_courses WHERE user_id = :user_id AND course_id = :course_id";
                $checkStmt = $conn->prepare($checkQuery);
                $checkStmt->bindParam(':user_id', $user_id);
                $checkStmt->bindParam(':course_id', $course_id);
                $checkStmt->execute();
                
                if ($checkStmt->rowCount() > 0) {
                    echo json_encode(['success' => false, 'message' => 'Already enrolled']);
                    exit;
                }
                
                $query = "INSERT INTO user_courses (user_id, course_id, progress, enrolled_at) VALUES (:user_id, :course_id, 0, NOW())";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':course_id', $course_id);
                $stmt->execute();
                
                // Update course stats
                $updateQuery = "UPDATE courses SET total_students = total_students + 1 WHERE id = :course_id";
                $updateStmt = $conn->prepare($updateQuery);
                $updateStmt->bindParam(':course_id', $course_id);
                $updateStmt->execute();
                
                // Notify instructor
                $notifQuery = "INSERT INTO notifications (user_id, sender_id, title, message, type, link)
                               SELECT instructor_id, :student_id, 'Mahasiswa Baru Bergabung', 
                               CONCAT((SELECT full_name FROM users WHERE id = :student_id2), ' telah bergabung ke kursus Anda'),
                               'course', CONCAT('course-students.php?id=', :course_id)
                               FROM courses WHERE id = :course_id2";
                $notifStmt = $conn->prepare($notifQuery);
                $notifStmt->bindParam(':student_id', $user_id);
                $notifStmt->bindParam(':student_id2', $user_id);
                $notifStmt->bindParam(':course_id', $course_id);
                $notifStmt->bindParam(':course_id2', $course_id);
                $notifStmt->execute();
                
                // Log activity
                logActivity($conn, $user_id, 'enroll_course', 'Mendaftar ke course ID: ' . $course_id);
                
                echo json_encode(['success' => true, 'message' => 'Enrolled successfully']);
                break;
                
            case 'unenroll':
                $course_id = $input['course_id'] ?? 0;
                
                $query = "DELETE FROM user_courses WHERE user_id = :user_id AND course_id = :course_id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':course_id', $course_id);
                $stmt->execute();
                
                // Delete progress
                $delProgress = "DELETE FROM lesson_progress WHERE user_id = :user_id AND course_id = :course_id";
                $delStmt = $conn->prepare($delProgress);
                $delStmt->bindParam(':user_id', $user_id);
                $delStmt->bindParam(':course_id', $course_id);
                $delStmt->execute();
                
                // Log activity
                logActivity($conn, $user_id, 'unenroll_course', 'Keluar dari course ID: ' . $course_id);
                
                echo json_encode(['success' => true, 'message' => 'Unenrolled successfully']);
                break;
                
            case 'update':
                // Only dosen can update their courses
                $course_id = $input['course_id'] ?? 0;
                $title = $input['title'] ?? '';
                $description = $input['description'] ?? '';
                $category = $input['category'] ?? '';
                
                $query = "UPDATE courses SET title = :title, description = :description, category = :category, updated_at = NOW()
                          WHERE id = :course_id AND instructor_id = :user_id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':title', $title);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':category', $category);
                $stmt->bindParam(':course_id', $course_id);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                
                // Log activity
                logActivity($conn, $user_id, 'update_course', 'Update course: ' . $title);
                
                echo json_encode(['success' => true, 'message' => 'Course updated']);
                break;
                
            case 'delete':
                $course_id = $input['course_id'] ?? 0;
                
                $query = "DELETE FROM courses WHERE id = :course_id AND instructor_id = :user_id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':course_id', $course_id);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                
                // Log activity
                logActivity($conn, $user_id, 'delete_course', 'Hapus course ID: ' . $course_id);
                
                echo json_encode(['success' => true, 'message' => 'Course deleted']);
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