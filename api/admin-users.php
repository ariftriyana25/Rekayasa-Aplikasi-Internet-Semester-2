<?php
// api/admin-users.php - Admin User Management API
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../config/database2.php';
$db = new Database2();
$conn = $db->getConnection();
$admin_id = $_SESSION['user_id'];

// GET - Fetch user
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    if ($action === 'get' && isset($_GET['id'])) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            unset($user['password']);
            echo json_encode(['success' => true, 'user' => $user]);
        } else {
            echo json_encode(['success' => false, 'message' => 'User not found']);
        }
    }
    exit;
}

// POST - Create, Update, Toggle, Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'create':
                $full_name = trim($_POST['full_name']);
                $email = trim($_POST['email']);
                $password = $_POST['password'];
                $role = $_POST['role'];
                
                if (empty($full_name) || empty($email) || empty($password) || empty($role)) {
                    echo json_encode(['success' => false, 'message' => 'Semua field harus diisi']);
                    exit;
                }
                
                // Check if email exists
                $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
                $check->execute([$email]);
                if ($check->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'Email sudah terdaftar']);
                    exit;
                }
                
                $hashed_pw = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role, is_active, created_at) VALUES (?, ?, ?, ?, 1, NOW())");
                $stmt->execute([$full_name, $email, $hashed_pw, $role]);
                
                // Log activity - use correct column name 'action' not 'action_type'
                try {
                    $log = $conn->prepare("INSERT INTO activity_log (user_id, action, description, ip_address) VALUES (?, 'user_create', ?, ?)");
                    $log->execute([$admin_id, "Created user: $email", $_SERVER['REMOTE_ADDR']]);
                } catch(Exception $e) {}
                
                echo json_encode(['success' => true, 'message' => 'Pengguna berhasil ditambahkan']);
                break;
                
            case 'update':
                $id = $_POST['id'];
                $full_name = trim($_POST['full_name']);
                $email = trim($_POST['email']);
                $role = $_POST['role'];
                
                // Check email uniqueness
                $check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $check->execute([$email, $id]);
                if ($check->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'Email sudah digunakan']);
                    exit;
                }
                
                if (!empty($_POST['password'])) {
                    $hashed_pw = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, password = ?, role = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$full_name, $email, $hashed_pw, $role, $id]);
                } else {
                    $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, role = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$full_name, $email, $role, $id]);
                }
                
                // Log
                try {
                    $log = $conn->prepare("INSERT INTO activity_log (user_id, action, description, ip_address) VALUES (?, 'user_update', ?, ?)");
                    $log->execute([$admin_id, "Updated user ID: $id", $_SERVER['REMOTE_ADDR']]);
                } catch(Exception $e) {}
                
                echo json_encode(['success' => true, 'message' => 'Pengguna berhasil diperbarui']);
                break;
                
            case 'toggle':
                $id = $_POST['id'];
                $stmt = $conn->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
                $stmt->execute([$id]);
                
                // Log
                try {
                    $log = $conn->prepare("INSERT INTO activity_log (user_id, action, description, ip_address) VALUES (?, 'user_toggle', ?, ?)");
                    $log->execute([$admin_id, "Toggled user status ID: $id", $_SERVER['REMOTE_ADDR']]);
                } catch(Exception $e) {}
                
                echo json_encode(['success' => true, 'message' => 'Status berhasil diubah']);
                break;
                
            case 'delete':
                $id = $_POST['id'];
                
                // Prevent self-delete
                if ($id == $admin_id) {
                    echo json_encode(['success' => false, 'message' => 'Tidak dapat menghapus akun sendiri']);
                    exit;
                }
                
                $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$id]);
                
                // Log
                try {
                    $log = $conn->prepare("INSERT INTO activity_log (user_id, action, description, ip_address) VALUES (?, 'user_delete', ?, ?)");
                    $log->execute([$admin_id, "Deleted user ID: $id", $_SERVER['REMOTE_ADDR']]);
                } catch(Exception $e) {}
                
                echo json_encode(['success' => true, 'message' => 'Pengguna berhasil dihapus']);
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
?>
