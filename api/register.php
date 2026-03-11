<?php
// api/register.php - Register API
// Creates user in UNIFIED users table

header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../config/database2.php';
require_once __DIR__ . '/../includes/encryption.php';
require_once __DIR__ . '/../includes/admin-settings-helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = $_POST;

$full_name = trim($input['full_name'] ?? '');
$email = trim($input['email'] ?? '');
$password = $input['password'] ?? '';
$confirm_password = $input['confirm_password'] ?? '';
$role = $input['role'] ?? 'student'; // Default to student

// Validate role
if (!in_array($role, ['student', 'dosen'])) {
    $role = 'student';
}

// Validation
if (empty($full_name)) {
    echo json_encode(['success' => false, 'message' => 'Nama lengkap harus diisi']);
    exit;
}

if (empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Email harus diisi']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Format email tidak valid']);
    exit;
}

if (empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Password harus diisi']);
    exit;
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password minimal 6 karakter']);
    exit;
}

if ($password !== $confirm_password) {
    echo json_encode(['success' => false, 'message' => 'Password dan konfirmasi password tidak cocok']);
    exit;
}

try {
    $database = new Database2();
    $conn = $database->getConnection();
    
    // Check if registration is enabled
    if (!isSettingEnabled($conn, 'registration_enabled')) {
        echo json_encode(['success' => false, 'message' => 'Pendaftaran pengguna baru sementara ditutup oleh administrator']);
        exit;
    }
    
    // Check if email already exists
    $checkQuery = "SELECT id FROM users WHERE email = :email";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bindParam(':email', $email);
    $checkStmt->execute();
    
    if ($checkStmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'Email sudah terdaftar']);
        exit;
    }
    
    // Hash password with bcrypt
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
    
    // Generate avatar
    $avatar_color = $role === 'dosen' ? '6f42c1' : '4e73df';
    $avatar = "https://ui-avatars.com/api/?name=" . urlencode($full_name) . "&size=200&background={$avatar_color}&color=fff";
    
    // Insert user
    $insertQuery = "INSERT INTO users (full_name, email, password, role, avatar, oauth_provider, is_active, created_at) 
                    VALUES (:full_name, :email, :password, :role, :avatar, 'manual', 1, NOW())";
    $insertStmt = $conn->prepare($insertQuery);
    $insertStmt->bindParam(':full_name', $full_name);
    $insertStmt->bindParam(':email', $email);
    $insertStmt->bindParam(':password', $hashedPassword);
    $insertStmt->bindParam(':role', $role);
    $insertStmt->bindParam(':avatar', $avatar);
    
    if ($insertStmt->execute()) {
        $user_id = $conn->lastInsertId();
        
        // Create default settings
        $settingsQuery = "INSERT INTO settings (user_id, theme, ai_assistant_enabled, notifications_enabled, push_notifications, navbar_enabled) 
                          VALUES (:user_id, 'light', 1, 1, 1, 1)";
        $settingsStmt = $conn->prepare($settingsQuery);
        $settingsStmt->bindParam(':user_id', $user_id);
        $settingsStmt->execute();
        
        // Create welcome notification
        $notifQuery = "INSERT INTO notifications (user_id, title, message, type) 
                       VALUES (:user_id, 'Selamat Datang di SmartLearn! 🎉', 
                       'Akun Anda telah berhasil dibuat. Mulai jelajahi kursus dan tingkatkan kemampuan Anda!', 'success')";
        $notifStmt = $conn->prepare($notifQuery);
        $notifStmt->bindParam(':user_id', $user_id);
        $notifStmt->execute();
        
        // Log activity
        $role_label = $role === 'dosen' ? 'Dosen' : 'Mahasiswa';
        logActivity($conn, $user_id, 'register', $role_label . ' baru terdaftar: ' . $full_name . ' (' . $email . ')');
        
        echo json_encode([
            'success' => true, 
            'message' => 'Registrasi berhasil! Silakan login.',
            'user_id' => $user_id,
            'role' => $role
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal membuat akun']);
    }
    
} catch (PDOException $e) {
    error_log("Register Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem']);
}
?>
