<?php
// api/study-groups.php - Study Groups API
// REALTIME: Create, Join, Leave groups with WhatsApp/Discord links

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

// GET - List groups
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'list';
    
    try {
        switch ($action) {
            case 'list':
            case 'available':
                // Get available public groups
                $query = "SELECT sg.*, u.full_name as creator_name, u.avatar as creator_avatar,
                          c.title as course_title,
                          (SELECT COUNT(*) FROM study_group_members WHERE group_id = sg.id) as member_count,
                          (SELECT COUNT(*) FROM study_group_members WHERE group_id = sg.id AND user_id = :user_id) as is_member
                          FROM study_groups sg
                          JOIN users u ON sg.created_by = u.id
                          LEFT JOIN courses c ON sg.course_id = c.id
                          WHERE sg.is_public = 1 AND sg.is_active = 1
                          ORDER BY sg.created_at DESC";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $groups]);
                break;
                
            case 'my_groups':
                // Get groups user is member of
                $query = "SELECT sg.*, u.full_name as creator_name, u.avatar as creator_avatar,
                          c.title as course_title,
                          (SELECT COUNT(*) FROM study_group_members WHERE group_id = sg.id) as member_count,
                          sgm.role as my_role, sgm.joined_at
                          FROM study_group_members sgm
                          JOIN study_groups sg ON sgm.group_id = sg.id
                          JOIN users u ON sg.created_by = u.id
                          LEFT JOIN courses c ON sg.course_id = c.id
                          WHERE sgm.user_id = :user_id
                          ORDER BY sgm.joined_at DESC";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $groups]);
                break;
                
            case 'members':
                $group_id = $_GET['group_id'] ?? 0;
                
                $query = "SELECT sgm.*, u.full_name, u.email, u.avatar
                          FROM study_group_members sgm
                          JOIN users u ON sgm.user_id = u.id
                          WHERE sgm.group_id = :group_id
                          ORDER BY sgm.role DESC, sgm.joined_at ASC";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':group_id', $group_id);
                $stmt->execute();
                $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $members]);
                break;
                
            case 'detail':
                $group_id = $_GET['id'] ?? 0;
                
                $query = "SELECT sg.*, u.full_name as creator_name, u.avatar as creator_avatar,
                          c.title as course_title,
                          (SELECT COUNT(*) FROM study_group_members WHERE group_id = sg.id) as member_count
                          FROM study_groups sg
                          JOIN users u ON sg.created_by = u.id
                          LEFT JOIN courses c ON sg.course_id = c.id
                          WHERE sg.id = :group_id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':group_id', $group_id);
                $stmt->execute();
                $group = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($group) {
                    echo json_encode(['success' => true, 'data' => $group]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Group not found']);
                }
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// POST - Create, Join, Leave
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) $input = $_POST;
    
    $action = $input['action'] ?? '';
    
    try {
        switch ($action) {
            case 'create':
                $name = $input['name'] ?? '';
                $description = $input['description'] ?? '';
                $course_id = $input['course_id'] ?? null;
                $max_members = $input['max_members'] ?? 10;
                $whatsapp_link = $input['whatsapp_link'] ?? null;
                $discord_link = $input['discord_link'] ?? null;
                $is_public = isset($input['is_public']) ? ($input['is_public'] ? 1 : 0) : 1;
                
                if (empty($name)) {
                    echo json_encode(['success' => false, 'message' => 'Group name is required']);
                    exit;
                }
                
                // Create group
                $query = "INSERT INTO study_groups (name, description, course_id, created_by, max_members, whatsapp_link, discord_link, is_public, is_active)
                          VALUES (:name, :description, :course_id, :created_by, :max_members, :whatsapp, :discord, :is_public, 1)";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':course_id', $course_id);
                $stmt->bindParam(':created_by', $user_id);
                $stmt->bindParam(':max_members', $max_members);
                $stmt->bindParam(':whatsapp', $whatsapp_link);
                $stmt->bindParam(':discord', $discord_link);
                $stmt->bindParam(':is_public', $is_public);
                $stmt->execute();
                
                $group_id = $conn->lastInsertId();
                
                // Add creator as leader
                $memberQuery = "INSERT INTO study_group_members (group_id, user_id, role) VALUES (:group_id, :user_id, 'leader')";
                $memberStmt = $conn->prepare($memberQuery);
                $memberStmt->bindParam(':group_id', $group_id);
                $memberStmt->bindParam(':user_id', $user_id);
                $memberStmt->execute();
                
                // Log activity
                logActivity($conn, $user_id, 'create_study_group', 'Membuat grup belajar: ' . $name);
                
                echo json_encode(['success' => true, 'id' => $group_id, 'message' => 'Group created']);
                break;
                
            case 'join':
                $group_id = $input['group_id'] ?? 0;
                
                // Check if already member
                $checkQuery = "SELECT id FROM study_group_members WHERE group_id = :group_id AND user_id = :user_id";
                $checkStmt = $conn->prepare($checkQuery);
                $checkStmt->bindParam(':group_id', $group_id);
                $checkStmt->bindParam(':user_id', $user_id);
                $checkStmt->execute();
                
                if ($checkStmt->rowCount() > 0) {
                    echo json_encode(['success' => false, 'message' => 'Already a member']);
                    exit;
                }
                
                // Check max members
                $countQuery = "SELECT sg.max_members, (SELECT COUNT(*) FROM study_group_members WHERE group_id = sg.id) as current
                               FROM study_groups sg WHERE sg.id = :group_id";
                $countStmt = $conn->prepare($countQuery);
                $countStmt->bindParam(':group_id', $group_id);
                $countStmt->execute();
                $counts = $countStmt->fetch(PDO::FETCH_ASSOC);
                
                if ($counts['current'] >= $counts['max_members']) {
                    echo json_encode(['success' => false, 'message' => 'Group is full']);
                    exit;
                }
                
                // Join group
                $joinQuery = "INSERT INTO study_group_members (group_id, user_id, role) VALUES (:group_id, :user_id, 'member')";
                $joinStmt = $conn->prepare($joinQuery);
                $joinStmt->bindParam(':group_id', $group_id);
                $joinStmt->bindParam(':user_id', $user_id);
                $joinStmt->execute();
                
                // Notify group leader
                $notifQuery = "INSERT INTO notifications (user_id, sender_id, title, message, type, link)
                               SELECT sg.created_by, :user_id, 'Anggota Baru Bergabung', 
                               CONCAT((SELECT full_name FROM users WHERE id = :user_id2), ' bergabung ke grup ', sg.name),
                               'info', 'study-groups.php'
                               FROM study_groups sg WHERE sg.id = :group_id";
                $notifStmt = $conn->prepare($notifQuery);
                $notifStmt->bindParam(':user_id', $user_id);
                $notifStmt->bindParam(':user_id2', $user_id);
                $notifStmt->bindParam(':group_id', $group_id);
                $notifStmt->execute();
                
                // Log activity
                logActivity($conn, $user_id, 'join_study_group', 'Bergabung ke grup belajar ID: ' . $group_id);
                
                echo json_encode(['success' => true, 'message' => 'Joined group successfully']);
                break;
                
            case 'leave':
                $group_id = $input['group_id'] ?? 0;
                
                // Check if leader (leaders can't leave, they must delete or transfer)
                $checkQuery = "SELECT role FROM study_group_members WHERE group_id = :group_id AND user_id = :user_id";
                $checkStmt = $conn->prepare($checkQuery);
                $checkStmt->bindParam(':group_id', $group_id);
                $checkStmt->bindParam(':user_id', $user_id);
                $checkStmt->execute();
                $membership = $checkStmt->fetch(PDO::FETCH_ASSOC);
                
                if ($membership && $membership['role'] === 'leader') {
                    echo json_encode(['success' => false, 'message' => 'Leaders cannot leave. Delete the group or transfer leadership.']);
                    exit;
                }
                
                $leaveQuery = "DELETE FROM study_group_members WHERE group_id = :group_id AND user_id = :user_id";
                $leaveStmt = $conn->prepare($leaveQuery);
                $leaveStmt->bindParam(':group_id', $group_id);
                $leaveStmt->bindParam(':user_id', $user_id);
                $leaveStmt->execute();
                
                // Log activity
                logActivity($conn, $user_id, 'leave_study_group', 'Keluar dari grup belajar ID: ' . $group_id);
                
                echo json_encode(['success' => true, 'message' => 'Left group successfully']);
                break;
                
            case 'delete':
                $group_id = $input['group_id'] ?? 0;
                
                // Only leader can delete
                $checkQuery = "SELECT id FROM study_groups WHERE id = :group_id AND created_by = :user_id";
                $checkStmt = $conn->prepare($checkQuery);
                $checkStmt->bindParam(':group_id', $group_id);
                $checkStmt->bindParam(':user_id', $user_id);
                $checkStmt->execute();
                
                if ($checkStmt->rowCount() === 0) {
                    echo json_encode(['success' => false, 'message' => 'Only group creator can delete']);
                    exit;
                }
                
                // Delete members first
                $delMembersQuery = "DELETE FROM study_group_members WHERE group_id = :group_id";
                $delMembersStmt = $conn->prepare($delMembersQuery);
                $delMembersStmt->bindParam(':group_id', $group_id);
                $delMembersStmt->execute();
                
                // Delete group
                $deleteQuery = "DELETE FROM study_groups WHERE id = :group_id";
                $deleteStmt = $conn->prepare($deleteQuery);
                $deleteStmt->bindParam(':group_id', $group_id);
                $deleteStmt->execute();
                
                // Log activity
                logActivity($conn, $user_id, 'delete_study_group', 'Hapus grup belajar ID: ' . $group_id);
                
                echo json_encode(['success' => true, 'message' => 'Group deleted']);
                break;
                
            case 'update':
                $group_id = $input['group_id'] ?? 0;
                $name = $input['name'] ?? '';
                $description = $input['description'] ?? '';
                $whatsapp_link = $input['whatsapp_link'] ?? null;
                $discord_link = $input['discord_link'] ?? null;
                
                $query = "UPDATE study_groups SET name = :name, description = :description, 
                          whatsapp_link = :whatsapp, discord_link = :discord
                          WHERE id = :group_id AND created_by = :user_id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':whatsapp', $whatsapp_link);
                $stmt->bindParam(':discord', $discord_link);
                $stmt->bindParam(':group_id', $group_id);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
                
                echo json_encode(['success' => true, 'message' => 'Group updated']);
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