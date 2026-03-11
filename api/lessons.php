<?php
// api/lessons.php - Course Lessons CRUD API
header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../config/database2.php';
require_once __DIR__ . '/../includes/admin-settings-helper.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'student';

// Handle JSON input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = $_POST;

$action = $input['action'] ?? '';

try {
    switch ($action) {
        case 'create':
            if ($role !== 'dosen') {
                echo json_encode(['success' => false, 'message' => 'Only lecturers can create lessons']);
                exit;
            }
            
            $course_id = $input['course_id'] ?? null;
            $title = $input['title'] ?? '';
            $description = $input['description'] ?? '';
            $video_url = $input['video_url'] ?? '';
            $duration = $input['duration'] ?? 15;
            $lesson_order = $input['lesson_order'] ?? 1;
            
            if (!$course_id || !$title) {
                echo json_encode(['success' => false, 'message' => 'Course ID and title are required']);
                exit;
            }
            
            // Verify instructor owns this course
            $checkCourse = $conn->prepare("SELECT id FROM courses WHERE id = ? AND instructor_id = ?");
            $checkCourse->execute([$course_id, $user_id]);
            if ($checkCourse->rowCount() === 0) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized for this course']);
                exit;
            }
            
            // Convert YouTube URL to embed format if needed
            if (!empty($video_url) && strpos($video_url, 'embed') === false) {
                // Handle youtube.com/watch?v= format
                if (preg_match('/youtube\.com\/watch\?v=([a-zA-Z0-9_-]+)/', $video_url, $matches)) {
                    $video_url = 'https://www.youtube.com/embed/' . $matches[1];
                }
                // Handle youtu.be/ format
                elseif (preg_match('/youtu\.be\/([a-zA-Z0-9_-]+)/', $video_url, $matches)) {
                    $video_url = 'https://www.youtube.com/embed/' . $matches[1];
                }
            }
            
            $query = "INSERT INTO course_lessons (course_id, title, description, video_url, lesson_order, created_at) 
                      VALUES (:course_id, :title, :desc, :video, :order, NOW())";
            $stmt = $conn->prepare($query);
            $stmt->execute([
                ':course_id' => $course_id,
                ':title' => $title,
                ':desc' => $description,
                ':video' => $video_url,
                ':order' => $lesson_order
            ]);
            
            // Update course total lessons count
            $updateCourse = $conn->prepare("UPDATE courses SET total_lessons = (SELECT COUNT(*) FROM course_lessons WHERE course_id = ?) WHERE id = ?");
            $updateCourse->execute([$course_id, $course_id]);
            
            // Log activity
            logActivity($conn, $user_id, 'create_lesson', 'Membuat lesson: ' . $title);
            
            echo json_encode(['success' => true, 'id' => $conn->lastInsertId(), 'message' => 'Lesson created successfully']);
            break;
            
        case 'update':
            if ($role !== 'dosen') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            
            $lesson_id = $input['lesson_id'] ?? 0;
            $title = $input['title'] ?? '';
            $description = $input['description'] ?? '';
            $video_url = $input['video_url'] ?? '';
            
            // Verify instructor owns the course
            $checkLesson = $conn->prepare("SELECT cl.id FROM course_lessons cl JOIN courses c ON cl.course_id = c.id WHERE cl.id = ? AND c.instructor_id = ?");
            $checkLesson->execute([$lesson_id, $user_id]);
            if ($checkLesson->rowCount() === 0) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            
            // Convert YouTube URL to embed format if needed
            if (!empty($video_url) && strpos($video_url, 'embed') === false) {
                if (preg_match('/youtube\.com\/watch\?v=([a-zA-Z0-9_-]+)/', $video_url, $matches)) {
                    $video_url = 'https://www.youtube.com/embed/' . $matches[1];
                } elseif (preg_match('/youtu\.be\/([a-zA-Z0-9_-]+)/', $video_url, $matches)) {
                    $video_url = 'https://www.youtube.com/embed/' . $matches[1];
                }
            }
            
            $query = "UPDATE course_lessons SET title = :title, description = :desc, video_url = :video WHERE id = :id";
            $stmt = $conn->prepare($query);
            $stmt->execute([
                ':title' => $title,
                ':desc' => $description,
                ':video' => $video_url,
                ':id' => $lesson_id
            ]);
            
            // Log activity
            logActivity($conn, $user_id, 'update_lesson', 'Update lesson ID: ' . $lesson_id);
            
            echo json_encode(['success' => true, 'message' => 'Lesson updated successfully']);
            break;
            
        case 'delete':
            if ($role !== 'dosen') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            
            $lesson_id = $input['lesson_id'] ?? 0;
            
            // Get course_id and verify instructor owns the course
            $getLesson = $conn->prepare("SELECT cl.course_id FROM course_lessons cl JOIN courses c ON cl.course_id = c.id WHERE cl.id = ? AND c.instructor_id = ?");
            $getLesson->execute([$lesson_id, $user_id]);
            $lesson = $getLesson->fetch(PDO::FETCH_ASSOC);
            
            if (!$lesson) {
                echo json_encode(['success' => false, 'message' => 'Lesson not found or unauthorized']);
                exit;
            }
            
            // Delete related progress first
            $conn->prepare("DELETE FROM lesson_progress WHERE lesson_id = ?")->execute([$lesson_id]);
            
            // Delete lesson
            $conn->prepare("DELETE FROM course_lessons WHERE id = ?")->execute([$lesson_id]);
            
            // Update course total lessons
            $updateCourse = $conn->prepare("UPDATE courses SET total_lessons = (SELECT COUNT(*) FROM course_lessons WHERE course_id = ?) WHERE id = ?");
            $updateCourse->execute([$lesson['course_id'], $lesson['course_id']]);
            
            // Log activity
            logActivity($conn, $user_id, 'delete_lesson', 'Hapus lesson ID: ' . $lesson_id);
            
            echo json_encode(['success' => true, 'message' => 'Lesson deleted successfully']);
            break;
            
        case 'list':
            $course_id = $input['course_id'] ?? $_GET['course_id'] ?? 0;
            
            $query = "SELECT * FROM course_lessons WHERE course_id = ? ORDER BY lesson_order, id";
            $stmt = $conn->prepare($query);
            $stmt->execute([$course_id]);
            $lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $lessons]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
