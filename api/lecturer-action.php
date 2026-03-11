<?php
// website/api/lecturer-action.php
header('Content-Type: application/json');
session_start();
require_once '../config/database2.php';
require_once '../includes/admin-settings-helper.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

try {
    if ($action === 'add_course') {
        $title = $_POST['title'];
        $desc = $_POST['description'];
        $cat = $_POST['category'];
        $diff = $_POST['difficulty'];
        
        // Auto-assign icon based on category
        $icon = 'bx bxs-book';
        if ($cat == 'HTML') $icon = 'bx bxl-html5';
        elseif ($cat == 'CSS') $icon = 'bx bxl-css3';
        elseif ($cat == 'JavaScript') $icon = 'bx bxl-javascript';
        elseif ($cat == 'PHP') $icon = 'bx bxl-php';
        
        $sql = "INSERT INTO courses (title, description, category, instructor_id, difficulty, icon, is_active) 
                VALUES (:title, :desc, :cat, :uid, :diff, :icon, 1)";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':desc', $desc);
        $stmt->bindParam(':cat', $cat);
        $stmt->bindParam(':uid', $user_id);
        $stmt->bindParam(':diff', $diff);
        $stmt->bindParam(':icon', $icon);
        
        if($stmt->execute()) {
            logActivity($conn, $user_id, 'add_course_dosen', 'Membuat course: ' . $title);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'DB Error']);
        }
        
    } elseif ($action === 'add_assignment') {
        $title = $_POST['title'];
        $course_id = $_POST['course_id'];
        $desc = $_POST['description'];
        $deadline = $_POST['deadline'];
        $attachment = $_POST['attachment_url'];
        
        $sql = "INSERT INTO assignments (course_id, title, description, attachment_url, deadline, created_by) 
                VALUES (:cid, :title, :desc, :url, :deadline, :uid)";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':cid', $course_id);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':desc', $desc);
        $stmt->bindParam(':url', $attachment);
        $stmt->bindParam(':deadline', $deadline);
        $stmt->bindParam(':uid', $user_id);
        
        if($stmt->execute()) {
            logActivity($conn, $user_id, 'add_assignment_dosen', 'Membuat tugas: ' . $title);
            echo json_encode(['success' => true]);
        }
        
    } elseif ($action === 'save_grade') {
        $sid = $_POST['submission_id'];
        $score = $_POST['score'];
        $feedback = $_POST['feedback'] ?? '';
        
        // 1. Get User ID and Assignment ID from submission
        $get_sub = $conn->prepare("SELECT user_id, assignment_id FROM assignment_submissions WHERE id = :sid");
        $get_sub->bindParam(':sid', $sid);
        $get_sub->execute();
        $sub_data = $get_sub->fetch(PDO::FETCH_ASSOC);
        
        if (!$sub_data) {
            echo json_encode(['success' => false, 'message' => 'Submission not found']);
            exit;
        }
        
        // 2. Update assignment_submissions directly with grade and feedback
        $update_sub = $conn->prepare("UPDATE assignment_submissions SET grade = :score, feedback = :feedback, status = 'graded', graded_at = NOW(), graded_by = :grader WHERE id = :sid");
        $update_sub->bindParam(':score', $score);
        $update_sub->bindParam(':feedback', $feedback);
        $update_sub->bindParam(':grader', $user_id);
        $update_sub->bindParam(':sid', $sid);
        $update_sub->execute();
        
        // 3. Create Notification for Student
        $notif = $conn->prepare("INSERT INTO notifications (user_id, title, message, type, link, created_at) VALUES (:uid, 'Nilai Baru', 'Tugas Anda telah dinilai', 'grade', 'grades.php', NOW())");
        $notif->bindParam(':uid', $sub_data['user_id']);
        $notif->execute();
        
        logActivity($conn, $user_id, 'grade_assignment', 'Memberi nilai ' . $score . ' untuk submission #' . $sid);
        
        echo json_encode(['success' => true, 'message' => 'Nilai berhasil disimpan']);
        
    } elseif ($action === 'upload_material') {
        $title = $_POST['title'];
        $course_id = $_POST['course_id'];
        $type = $_POST['file_type'];
        $url = $_POST['file_url'];
        $desc = $_POST['description'];
        
        $sql = "INSERT INTO materials (course_id, title, description, file_url, file_type, uploaded_by) 
                VALUES (:cid, :title, :desc, :url, :type, :uid)";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':cid', $course_id);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':desc', $desc);
        $stmt->bindParam(':url', $url);
        $stmt->bindParam(':type', $type);
        $stmt->bindParam(':uid', $user_id);
        
        if($stmt->execute()) {
            echo json_encode(['success' => true]);
        }

    } elseif ($action === 'delete_material') {
        $id = $_POST['id'];
        $del = $conn->prepare("DELETE FROM materials WHERE id = :id AND uploaded_by = :uid");
        $del->bindParam(':id', $id);
        $del->bindParam(':uid', $user_id);
        if($del->execute()) {
            logActivity($conn, $user_id, 'delete_material_dosen', 'Hapus materi ID: ' . $id);
            echo json_encode(['success' => true]);
        }
    } elseif ($action === 'add_lesson') {
        $cid = $_POST['course_id'];
        $title = $_POST['title'];
        $desc = $_POST['description'];
        $url = $_POST['video_url'];
        $dur = $_POST['video_duration'];
        $ord = $_POST['order_number'];

        // Verify ownership
        $check = $conn->prepare("SELECT id FROM courses WHERE id = :cid AND instructor_id = :uid");
        $check->execute([':cid' => $cid, ':uid' => $user_id]);
        if (!$check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit();
        }

        $sql = "INSERT INTO course_lessons (course_id, title, description, video_url, video_duration, order_number) 
                VALUES (:cid, :title, :desc, :url, :dur, :ord)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':cid' => $cid,
            ':title' => $title,
            ':desc' => $desc,
            ':url' => $url,
            ':dur' => $dur,
            ':ord' => $ord
        ]);
        logActivity($conn, $user_id, 'add_lesson_dosen', 'Membuat lesson: ' . $title);
        echo json_encode(['success' => true]);

    } elseif ($action === 'delete_lesson') {
        $id = $_POST['id'];
        // Double check ownership through join
        $del = $conn->prepare("DELETE cl FROM course_lessons cl 
                                JOIN courses c ON cl.course_id = c.id 
                                WHERE cl.id = :id AND c.instructor_id = :uid");
        $del->execute([':id' => $id, ':uid' => $user_id]);
        logActivity($conn, $user_id, 'delete_lesson_dosen', 'Hapus lesson ID: ' . $id);
        echo json_encode(['success' => true]);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
