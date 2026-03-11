<?php
// api/assignments.php - Assignments API
// REALTIME: Dosen creates → appears in Mahasiswa dashboard
// Mahasiswa submits → appears in Dosen dashboard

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

// GET - List assignments
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'list';
    
    try {
        switch ($action) {
            case 'list':
                if ($role === 'student') {
                    // Get assignments for enrolled courses
                    $query = "SELECT a.*, c.title as course_title, c.icon as course_icon, u.full_name as instructor_name,
                              (SELECT id FROM assignment_submissions WHERE assignment_id = a.id AND user_id = :user_id) as submission_id,
                              (SELECT status FROM assignment_submissions WHERE assignment_id = a.id AND user_id = :user_id) as submission_status,
                              (SELECT grade FROM assignment_submissions WHERE assignment_id = a.id AND user_id = :user_id) as grade,
                              CASE WHEN a.deadline < NOW() THEN 1 ELSE 0 END as is_overdue
                              FROM assignments a
                              JOIN user_courses uc ON a.course_id = uc.course_id
                              JOIN courses c ON a.course_id = c.id
                              JOIN users u ON c.instructor_id = u.id
                              WHERE uc.user_id = :user_id AND a.is_published = 1
                              ORDER BY a.deadline ASC";
                } else {
                    // Get assignments created by dosen
                    $query = "SELECT a.*, c.title as course_title,
                              (SELECT COUNT(*) FROM assignment_submissions WHERE assignment_id = a.id) as total_submissions,
                              (SELECT COUNT(*) FROM assignment_submissions WHERE assignment_id = a.id AND grade IS NOT NULL) as graded_count,
                              (SELECT COUNT(*) FROM assignment_submissions WHERE assignment_id = a.id AND grade IS NULL) as pending_count
                              FROM assignments a
                              JOIN courses c ON a.course_id = c.id
                              WHERE a.created_by = :user_id
                              ORDER BY a.created_at DESC";
                }
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $assignments]);
                break;
                
            case 'pending':
                // Get pending assignments for student
                $query = "SELECT a.*, c.title as course_title, c.icon as course_icon
                          FROM assignments a
                          JOIN user_courses uc ON a.course_id = uc.course_id
                          JOIN courses c ON a.course_id = c.id
                          WHERE uc.user_id = :user_id 
                          AND a.is_published = 1
                          AND a.deadline >= NOW()
                          AND NOT EXISTS (SELECT 1 FROM assignment_submissions WHERE assignment_id = a.id AND user_id = :user_id)
                          ORDER BY a.deadline ASC";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $assignments]);
                break;
                
            case 'pending_count':
                // For dosen - count submissions pending grading
                $query = "SELECT COUNT(*) FROM assignment_submissions s
                          JOIN assignments a ON s.assignment_id = a.id
                          JOIN courses c ON a.course_id = c.id
                          WHERE c.instructor_id = :user_id AND s.grade IS NULL";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                $count = $stmt->fetchColumn();
                
                echo json_encode(['success' => true, 'count' => (int)$count]);
                break;
                
            case 'detail':
                $assignment_id = $_GET['id'] ?? 0;
                
                $query = "SELECT a.*, c.title as course_title, c.id as course_id, u.full_name as instructor_name
                          FROM assignments a
                          JOIN courses c ON a.course_id = c.id
                          JOIN users u ON a.created_by = u.id
                          WHERE a.id = :assignment_id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':assignment_id', $assignment_id);
                $stmt->execute();
                $assignment = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$assignment) {
                    echo json_encode(['success' => false, 'message' => 'Assignment not found']);
                    exit;
                }
                
                // Get submission if exists
                if ($role === 'student') {
                    $subQuery = "SELECT * FROM assignment_submissions WHERE assignment_id = :assignment_id AND user_id = :user_id";
                    $subStmt = $conn->prepare($subQuery);
                    $subStmt->bindParam(':assignment_id', $assignment_id);
                    $subStmt->bindParam(':user_id', $user_id);
                    $subStmt->execute();
                    $assignment['submission'] = $subStmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    // Get all submissions for dosen
                    $subQuery = "SELECT s.*, u.full_name as student_name, u.avatar as student_avatar, u.email as student_email
                                 FROM assignment_submissions s
                                 JOIN users u ON s.user_id = u.id
                                 WHERE s.assignment_id = :assignment_id
                                 ORDER BY s.submitted_at DESC";
                    $subStmt = $conn->prepare($subQuery);
                    $subStmt->bindParam(':assignment_id', $assignment_id);
                    $subStmt->execute();
                    $assignment['submissions'] = $subStmt->fetchAll(PDO::FETCH_ASSOC);
                }
                
                echo json_encode(['success' => true, 'data' => $assignment]);
                break;
                
            case 'submissions':
                // Get submissions for a specific assignment (for dosen)
                $assignment_id = $_GET['assignment_id'] ?? 0;
                
                $query = "SELECT s.*, u.full_name as student_name, u.avatar as student_avatar, u.email as student_email
                          FROM assignment_submissions s
                          JOIN users u ON s.user_id = u.id
                          WHERE s.assignment_id = :assignment_id
                          ORDER BY s.submitted_at DESC";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':assignment_id', $assignment_id);
                $stmt->execute();
                $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $submissions]);
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// POST - Create, Submit, Grade
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) $input = $_POST;
    
    $action = $input['action'] ?? '';
    
    try {
        switch ($action) {
            case 'create':
                // Only dosen can create
                if ($role !== 'dosen') {
                    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                    exit;
                }
                
                $course_id = $input['course_id'] ?? 0;
                $title = $input['title'] ?? '';
                $description = $input['description'] ?? '';
                $instructions = $input['instructions'] ?? '';
                $deadline = $input['deadline'] ?? date('Y-m-d H:i:s', strtotime('+7 days'));
                $max_score = $input['max_score'] ?? 100;
                
                if (empty($title) || empty($course_id)) {
                    echo json_encode(['success' => false, 'message' => 'Title and course are required']);
                    exit;
                }
                
                $query = "INSERT INTO assignments (course_id, created_by, title, description, instructions, deadline, max_score, is_published)
                          VALUES (:course_id, :created_by, :title, :description, :instructions, :deadline, :max_score, 1)";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':course_id', $course_id);
                $stmt->bindParam(':created_by', $user_id);
                $stmt->bindParam(':title', $title);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':instructions', $instructions);
                $stmt->bindParam(':deadline', $deadline);
                $stmt->bindParam(':max_score', $max_score);
                $stmt->execute();
                
                $assignment_id = $conn->lastInsertId();
                
                // Notify all enrolled students (prevent duplicates)
                $notifQuery = "INSERT INTO notifications (user_id, sender_id, title, message, type, link)
                               SELECT uc.user_id, :sender_id, :title, :message, 'assignment', :link
                               FROM user_courses uc
                               WHERE uc.course_id = :course_id
                               AND NOT EXISTS (
                                   SELECT 1 FROM notifications n 
                                   WHERE n.user_id = uc.user_id AND n.title = :title2 
                                   AND n.created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
                               )";
                $notifStmt = $conn->prepare($notifQuery);
                $notifTitle = "Tugas Baru: $title";
                $notifMessage = "Deadline: " . date('d M Y H:i', strtotime($deadline));
                $notifLink = "assignments.php?id=$assignment_id";
                $notifStmt->bindParam(':sender_id', $user_id);
                $notifStmt->bindParam(':title', $notifTitle);
                $notifStmt->bindParam(':title2', $notifTitle);
                $notifStmt->bindParam(':message', $notifMessage);
                $notifStmt->bindParam(':link', $notifLink);
                $notifStmt->bindParam(':course_id', $course_id);
                $notifStmt->execute();
                
                echo json_encode(['success' => true, 'id' => $assignment_id, 'message' => 'Assignment created']);
                break;
                
            case 'submit':
                // Student submits assignment
                $assignment_id = $input['assignment_id'] ?? 0;
                $submission_text = $input['submission_text'] ?? '';
                $file_path = $input['file_path'] ?? null;
                $file_name = $input['file_name'] ?? null;
                
                // Check if already submitted
                $checkQuery = "SELECT id FROM assignment_submissions WHERE assignment_id = :assignment_id AND user_id = :user_id";
                $checkStmt = $conn->prepare($checkQuery);
                $checkStmt->bindParam(':assignment_id', $assignment_id);
                $checkStmt->bindParam(':user_id', $user_id);
                $checkStmt->execute();
                
                // Check if late
                $deadlineQuery = "SELECT deadline FROM assignments WHERE id = :assignment_id";
                $deadlineStmt = $conn->prepare($deadlineQuery);
                $deadlineStmt->bindParam(':assignment_id', $assignment_id);
                $deadlineStmt->execute();
                $deadline = $deadlineStmt->fetchColumn();
                $is_late = strtotime($deadline) < time() ? 1 : 0;
                
                if ($checkStmt->rowCount() > 0) {
                    // Update existing submission
                    $submission_id = $checkStmt->fetchColumn();
                    $query = "UPDATE assignment_submissions 
                              SET submission_text = :text, file_path = :file_path, file_name = :file_name, 
                              submitted_at = NOW(), status = 'submitted', is_late = :is_late
                              WHERE id = :id";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':text', $submission_text);
                    $stmt->bindParam(':file_path', $file_path);
                    $stmt->bindParam(':file_name', $file_name);
                    $stmt->bindParam(':is_late', $is_late);
                    $stmt->bindParam(':id', $submission_id);
                    $stmt->execute();
                } else {
                    // New submission
                    $query = "INSERT INTO assignment_submissions (assignment_id, user_id, submission_text, file_path, file_name, status, is_late, submitted_at)
                              VALUES (:assignment_id, :user_id, :text, :file_path, :file_name, 'submitted', :is_late, NOW())";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':assignment_id', $assignment_id);
                    $stmt->bindParam(':user_id', $user_id);
                    $stmt->bindParam(':text', $submission_text);
                    $stmt->bindParam(':file_path', $file_path);
                    $stmt->bindParam(':file_name', $file_name);
                    $stmt->bindParam(':is_late', $is_late);
                    $stmt->execute();
                }
                
                // Notify instructor
                $notifQuery = "INSERT INTO notifications (user_id, sender_id, title, message, type, link)
                               SELECT a.created_by, :student_id, 'Tugas Dikumpulkan', 
                               CONCAT((SELECT full_name FROM users WHERE id = :student_id2), ' mengumpulkan tugas: ', a.title),
                               'assignment', CONCAT('assignment-detail-dosen.php?id=', a.id)
                               FROM assignments a WHERE a.id = :assignment_id";
                $notifStmt = $conn->prepare($notifQuery);
                $notifStmt->bindParam(':student_id', $user_id);
                $notifStmt->bindParam(':student_id2', $user_id);
                $notifStmt->bindParam(':assignment_id', $assignment_id);
                $notifStmt->execute();
                
                echo json_encode(['success' => true, 'message' => 'Assignment submitted', 'is_late' => $is_late]);
                break;
                
            case 'grade':
                // Dosen grades submission
                if ($role !== 'dosen') {
                    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                    exit;
                }
                
                $submission_id = $input['submission_id'] ?? 0;
                $grade = $input['grade'] ?? 0;
                $feedback = $input['feedback'] ?? '';
                
                $query = "UPDATE assignment_submissions 
                          SET grade = :grade, feedback = :feedback, graded_by = :graded_by, graded_at = NOW(), status = 'graded'
                          WHERE id = :submission_id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':grade', $grade);
                $stmt->bindParam(':feedback', $feedback);
                $stmt->bindParam(':graded_by', $user_id);
                $stmt->bindParam(':submission_id', $submission_id);
                $stmt->execute();
                
                // Notify student
                $notifQuery = "INSERT INTO notifications (user_id, sender_id, title, message, type, link)
                               SELECT s.user_id, :grader_id, 'Nilai Tugas Tersedia', 
                               CONCAT('Tugas \"', a.title, '\" telah dinilai: ', :grade),
                               'grade', CONCAT('grades.php?submission=', s.id)
                               FROM assignment_submissions s
                               JOIN assignments a ON s.assignment_id = a.id
                               WHERE s.id = :submission_id";
                $notifStmt = $conn->prepare($notifQuery);
                $notifStmt->bindParam(':grader_id', $user_id);
                $notifStmt->bindParam(':grade', $grade);
                $notifStmt->bindParam(':submission_id', $submission_id);
                $notifStmt->execute();
                
                echo json_encode(['success' => true, 'message' => 'Grade submitted']);
                break;
                
            case 'update':
                // Update assignment (dosen only)
                $assignment_id = $input['assignment_id'] ?? 0;
                $title = $input['title'] ?? '';
                $description = $input['description'] ?? '';
                $deadline = $input['deadline'] ?? null;
                
                $query = "UPDATE assignments SET title = :title, description = :description";
                if ($deadline) {
                    $query .= ", deadline = :deadline";
                }
                $query .= " WHERE id = :assignment_id AND created_by = :user_id";
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':title', $title);
                $stmt->bindParam(':description', $description);
                if ($deadline) {
                    $stmt->bindParam(':deadline', $deadline);
                }
                $stmt->bindParam(':assignment_id', $assignment_id);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                
                echo json_encode(['success' => true, 'message' => 'Assignment updated']);
                break;
                
            case 'delete':
                $assignment_id = $input['assignment_id'] ?? 0;
                
                $query = "DELETE FROM assignments WHERE id = :assignment_id AND created_by = :user_id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':assignment_id', $assignment_id);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                
                echo json_encode(['success' => true, 'message' => 'Assignment deleted']);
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