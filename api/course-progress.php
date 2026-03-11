<?php
// api/course-progress.php - Course Progress API
// REALTIME: Mark lesson as complete, update progress

header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../config/database2.php';
require_once __DIR__ . '/../includes/admin-settings-helper.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$database = new Database2();
$conn = $database->getConnection();

// GET - Get progress
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'course';
    
    try {
        switch ($action) {
            case 'course':
                $course_id = $_GET['course_id'] ?? 0;
                
                // Get course progress
                $progressQuery = "SELECT uc.*, c.total_lessons
                                  FROM user_courses uc
                                  JOIN courses c ON uc.course_id = c.id
                                  WHERE uc.user_id = :user_id AND uc.course_id = :course_id";
                $stmt = $conn->prepare($progressQuery);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':course_id', $course_id);
                $stmt->execute();
                $enrollment = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$enrollment) {
                    echo json_encode(['success' => false, 'message' => 'Not enrolled']);
                    exit;
                }
                
                // Get completed lessons
                $lessonsQuery = "SELECT lp.lesson_id, lp.is_completed, lp.watched_duration, cl.title
                                 FROM lesson_progress lp
                                 JOIN course_lessons cl ON lp.lesson_id = cl.id
                                 WHERE lp.user_id = :user_id AND lp.course_id = :course_id
                                 ORDER BY cl.lesson_order ASC";
                $lessonsStmt = $conn->prepare($lessonsQuery);
                $lessonsStmt->bindParam(':user_id', $user_id);
                $lessonsStmt->bindParam(':course_id', $course_id);
                $lessonsStmt->execute();
                $lessons = $lessonsStmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'enrollment' => $enrollment,
                    'completed_lessons' => $lessons
                ]);
                break;
                
            case 'all':
                // Get all course progress for user
                $query = "SELECT uc.*, c.title, c.icon, c.total_lessons,
                          (SELECT COUNT(*) FROM lesson_progress WHERE course_id = c.id AND user_id = :user_id AND is_completed = 1) as completed_count
                          FROM user_courses uc
                          JOIN courses c ON uc.course_id = c.id
                          WHERE uc.user_id = :user_id
                          ORDER BY uc.enrolled_at DESC";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $courses]);
                break;
                
            case 'stats':
                // Overall learning stats
                $query = "SELECT 
                          (SELECT COUNT(*) FROM user_courses WHERE user_id = :user_id) as total_courses,
                          (SELECT COUNT(*) FROM lesson_progress WHERE user_id = :user_id AND is_completed = 1) as completed_lessons,
                          (SELECT AVG(progress) FROM user_courses WHERE user_id = :user_id) as avg_progress,
                          (SELECT SUM(watched_duration) FROM lesson_progress WHERE user_id = :user_id) as total_watch_time";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                $stats = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $stats['avg_progress'] = round($stats['avg_progress'] ?? 0);
                $stats['total_watch_time'] = $stats['total_watch_time'] ?? 0;
                
                echo json_encode(['success' => true, 'data' => $stats]);
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// POST - Update progress
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) $input = $_POST;
    
    $action = $input['action'] ?? '';
    
    try {
        switch ($action) {
            case 'complete_lesson':
            case 'update_progress':
                $lesson_id = $input['lesson_id'] ?? 0;
                $course_id = $input['course_id'] ?? 0;
                $completed = isset($input['completed']) ? ($input['completed'] ? 1 : 0) : 1;
                $watched_duration = $input['watched_duration'] ?? 0;
                
                // Get course_id from lesson if not provided
                if (!$course_id && $lesson_id) {
                    $getLessonQuery = $conn->prepare("SELECT course_id FROM course_lessons WHERE id = ?");
                    $getLessonQuery->execute([$lesson_id]);
                    $lessonData = $getLessonQuery->fetch(PDO::FETCH_ASSOC);
                    $course_id = $lessonData['course_id'] ?? 0;
                }
                
                if (!$lesson_id || !$course_id) {
                    echo json_encode(['success' => false, 'message' => 'Lesson ID is required']);
                    exit;
                }
                
                // Insert or update lesson progress
                $query = "INSERT INTO lesson_progress (user_id, lesson_id, course_id, is_completed, watched_duration, completed_at)
                          VALUES (:user_id, :lesson_id, :course_id, :completed, :duration, " . ($completed ? "NOW()" : "NULL") . ")
                          ON DUPLICATE KEY UPDATE 
                          is_completed = VALUES(is_completed),
                          watched_duration = watched_duration + VALUES(watched_duration),
                          completed_at = " . ($completed ? "IFNULL(completed_at, NOW())" : "NULL");
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':lesson_id', $lesson_id);
                $stmt->bindParam(':course_id', $course_id);
                $stmt->bindParam(':completed', $completed);
                $stmt->bindParam(':duration', $watched_duration);
                $stmt->execute();
                
                // Recalculate course progress
                $calcQuery = "SELECT 
                              (SELECT COUNT(*) FROM course_lessons WHERE course_id = :course_id) as total,
                              (SELECT COUNT(*) FROM lesson_progress WHERE course_id = :course_id AND user_id = :user_id AND is_completed = 1) as completed";
                $calcStmt = $conn->prepare($calcQuery);
                $calcStmt->bindParam(':course_id', $course_id);
                $calcStmt->bindParam(':user_id', $user_id);
                $calcStmt->execute();
                $counts = $calcStmt->fetch(PDO::FETCH_ASSOC);
                
                $progress = $counts['total'] > 0 ? round(($counts['completed'] / $counts['total']) * 100) : 0;
                
                // Update user_courses progress
                $updateQuery = "UPDATE user_courses SET progress = :progress, completed_lessons = :completed
                                WHERE user_id = :user_id AND course_id = :course_id";
                $updateStmt = $conn->prepare($updateQuery);
                $updateStmt->bindParam(':progress', $progress);
                $updateStmt->bindParam(':completed', $counts['completed']);
                $updateStmt->bindParam(':user_id', $user_id);
                $updateStmt->bindParam(':course_id', $course_id);
                $updateStmt->execute();
                
                // Check if course completed
                if ($progress >= 100) {
                    $completeQuery = "UPDATE user_courses SET status = 'completed', completed_at = NOW()
                                      WHERE user_id = :user_id AND course_id = :course_id AND status != 'completed'";
                    $completeStmt = $conn->prepare($completeQuery);
                    $completeStmt->bindParam(':user_id', $user_id);
                    $completeStmt->bindParam(':course_id', $course_id);
                    $completeStmt->execute();
                    
                    if ($completeStmt->rowCount() > 0) {
                        // Get course title for logging
                        $courseTitle = $conn->query("SELECT title FROM courses WHERE id = $course_id")->fetchColumn();
                        
                        // Log activity - course completed
                        logActivity($conn, $user_id, 'course_complete', 'Menyelesaikan kursus: ' . $courseTitle);
                        
                        // Notify user about completion
                        $notifQuery = "INSERT INTO notifications (user_id, title, message, type, link)
                                       VALUES (:user_id, 'Selamat! Kursus Selesai 🎉', 
                                       CONCAT('Anda telah menyelesaikan kursus: ', (SELECT title FROM courses WHERE id = :course_id)),
                                       'success', CONCAT('course-detail.php?id=', :course_id2))";
                        $notifStmt = $conn->prepare($notifQuery);
                        $notifStmt->bindParam(':user_id', $user_id);
                        $notifStmt->bindParam(':course_id', $course_id);
                        $notifStmt->bindParam(':course_id2', $course_id);
                        $notifStmt->execute();
                    }
                }
                
                echo json_encode([
                    'success' => true,
                    'progress' => $progress,
                    'completed_lessons' => (int)$counts['completed'],
                    'total_lessons' => (int)$counts['total']
                ]);
                break;
                
            case 'mark_complete':
                // Quick mark lesson as complete
                $lesson_id = $input['lesson_id'] ?? 0;
                $course_id = $input['course_id'] ?? 0;
                
                $query = "INSERT INTO lesson_progress (user_id, lesson_id, course_id, is_completed, completed_at)
                          VALUES (:user_id, :lesson_id, :course_id, 1, NOW())
                          ON DUPLICATE KEY UPDATE is_completed = 1, completed_at = IFNULL(completed_at, NOW())";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':lesson_id', $lesson_id);
                $stmt->bindParam(':course_id', $course_id);
                $stmt->execute();
                
                // Recalculate progress (same as above)
                $calcQuery = "SELECT 
                              (SELECT COUNT(*) FROM course_lessons WHERE course_id = :course_id) as total,
                              (SELECT COUNT(*) FROM lesson_progress WHERE course_id = :course_id AND user_id = :user_id AND is_completed = 1) as completed";
                $calcStmt = $conn->prepare($calcQuery);
                $calcStmt->bindParam(':course_id', $course_id);
                $calcStmt->bindParam(':user_id', $user_id);
                $calcStmt->execute();
                $counts = $calcStmt->fetch(PDO::FETCH_ASSOC);
                
                $progress = $counts['total'] > 0 ? round(($counts['completed'] / $counts['total']) * 100) : 0;
                
                $updateQuery = "UPDATE user_courses SET progress = :progress, completed_lessons = :completed
                                WHERE user_id = :user_id AND course_id = :course_id";
                $updateStmt = $conn->prepare($updateQuery);
                $updateStmt->bindParam(':progress', $progress);
                $updateStmt->bindParam(':completed', $counts['completed']);
                $updateStmt->bindParam(':user_id', $user_id);
                $updateStmt->bindParam(':course_id', $course_id);
                $updateStmt->execute();
                
                echo json_encode(['success' => true, 'progress' => $progress]);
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