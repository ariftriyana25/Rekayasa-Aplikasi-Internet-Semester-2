<?php
// api/schedule-action.php - Schedule CRUD for Dosen and Students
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
                echo json_encode(['success' => false, 'message' => 'Only lecturers can create schedules']);
                exit;
            }
            
            $course_id = $input['course_id'] ?? null;
            $title = $input['title'] ?? '';
            $start_time = $input['start_time'] ?? '';
            $end_time = $input['end_time'] ?? null;
            $location = $input['location'] ?? '';
            $type = $input['type'] ?? 'class';
            $description = $input['description'] ?? '';
            
            if (!$course_id || !$start_time) {
                echo json_encode(['success' => false, 'message' => 'Course and start time are required']);
                exit;
            }
            
            // Auto-calculate end_time if not provided (2 hours after start)
            if (empty($end_time)) {
                $end_time = date('Y-m-d H:i:s', strtotime($start_time . ' +2 hours'));
            }
            
            // Get course title if no title provided
            if (empty($title)) {
                $courseQuery = $conn->prepare("SELECT title FROM courses WHERE id = ?");
                $courseQuery->execute([$course_id]);
                $course = $courseQuery->fetch(PDO::FETCH_ASSOC);
                $title = $course['title'] ?? 'Kelas';
            }
            
            $query = "INSERT INTO schedules (user_id, course_id, title, start_time, end_time, location, type, description, created_at) 
                      VALUES (:user_id, :course_id, :title, :start, :end, :location, :type, :desc, NOW())";
            $stmt = $conn->prepare($query);
            $stmt->execute([
                ':user_id' => $user_id,
                ':course_id' => $course_id,
                ':title' => $title,
                ':start' => $start_time,
                ':end' => $end_time,
                ':location' => $location,
                ':type' => $type,
                ':desc' => $description
            ]);
            
            $schedule_id = $conn->lastInsertId();
            
            // Notify enrolled students about new schedule
            $studentsQuery = $conn->prepare("SELECT user_id FROM user_courses WHERE course_id = ?");
            $studentsQuery->execute([$course_id]);
            $students = $studentsQuery->fetchAll(PDO::FETCH_COLUMN);
            
            $formatted_time = date('d M Y, H:i', strtotime($start_time));
            $notifTitle = 'Jadwal Baru: ' . $title;
            $notifMessage = 'Jadwal baru telah ditambahkan untuk ' . $formatted_time . ($location ? ' di ' . $location : '');
            
            foreach ($students as $student_id) {
                // Check for duplicate notification within 5 minutes
                $dupCheck = $conn->prepare("SELECT id FROM notifications 
                    WHERE user_id = ? AND title = ? AND created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
                $dupCheck->execute([$student_id, $notifTitle]);
                
                if ($dupCheck->rowCount() == 0) {
                    $notifQuery = $conn->prepare("INSERT INTO notifications (user_id, title, message, type, link, created_at) 
                                                  VALUES (?, ?, ?, 'info', ?, NOW())");
                    $notifQuery->execute([$student_id, $notifTitle, $notifMessage, 'schedule.php']);
                }
            }
            
            // Log activity
            logActivity($conn, $user_id, 'create_schedule', 'Membuat jadwal: ' . $title . ' pada ' . $formatted_time);
            
            echo json_encode(['success' => true, 'id' => $schedule_id, 'message' => 'Jadwal berhasil ditambahkan']);
            break;
            
        case 'update':
            if ($role !== 'dosen') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            
            $schedule_id = $input['schedule_id'] ?? 0;
            $title = $input['title'] ?? '';
            $start_time = $input['start_time'] ?? '';
            $location = $input['location'] ?? '';
            
            $query = "UPDATE schedules SET title = :title, start_time = :start, location = :location 
                      WHERE id = :id";
            $stmt = $conn->prepare($query);
            $stmt->execute([
                ':title' => $title,
                ':start' => $start_time,
                ':location' => $location,
                ':id' => $schedule_id
            ]);
            
            // Log activity
            logActivity($conn, $user_id, 'update_schedule', 'Update jadwal ID: ' . $schedule_id);
            
            echo json_encode(['success' => true, 'message' => 'Jadwal berhasil diupdate']);
            break;
            
        case 'delete':
            if ($role !== 'dosen') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            
            $schedule_id = $input['schedule_id'] ?? $input['id'] ?? 0;
            
            // Verify the schedule belongs to a course owned by this dosen
            $checkQuery = "SELECT s.id FROM schedules s 
                          JOIN courses c ON s.course_id = c.id 
                          WHERE s.id = :sid AND c.instructor_id = :uid";
            $checkStmt = $conn->prepare($checkQuery);
            $checkStmt->execute([':sid' => $schedule_id, ':uid' => $user_id]);
            
            if ($checkStmt->rowCount() === 0) {
                echo json_encode(['success' => false, 'message' => 'Schedule not found or unauthorized']);
                exit;
            }
            
            $stmt = $conn->prepare("DELETE FROM schedules WHERE id = :id");
            $stmt->execute([':id' => $schedule_id]);
            
            // Log activity
            logActivity($conn, $user_id, 'delete_schedule', 'Hapus jadwal ID: ' . $schedule_id);
            
            echo json_encode(['success' => true, 'message' => 'Jadwal berhasil dihapus']);
            break;
            
        case 'list':
            $week = $input['week'] ?? 0;
            $week = max(-3, min(3, (int)$week));
            
            $week_start = date('Y-m-d', strtotime("monday this week + $week weeks"));
            $week_end = date('Y-m-d', strtotime("sunday this week + $week weeks"));
            
            if ($role === 'dosen') {
                $query = "SELECT s.*, c.title as course_title 
                          FROM schedules s
                          JOIN courses c ON s.course_id = c.id
                          WHERE c.instructor_id = :user_id
                          AND DATE(s.start_time) >= :week_start 
                          AND DATE(s.start_time) <= :week_end
                          ORDER BY s.start_time";
            } else {
                $query = "SELECT s.*, c.title as course_title 
                          FROM schedules s
                          JOIN courses c ON s.course_id = c.id
                          JOIN user_courses uc ON c.id = uc.course_id
                          WHERE uc.user_id = :user_id
                          AND DATE(s.start_time) >= :week_start 
                          AND DATE(s.start_time) <= :week_end
                          ORDER BY s.start_time";
            }
            
            $stmt = $conn->prepare($query);
            $stmt->execute([':user_id' => $user_id, ':week_start' => $week_start, ':week_end' => $week_end]);
            $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $schedules]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
