<?php
// api/login.php - Login API
// Unified login for both Mahasiswa and Dosen

header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../config/database2.php';
require_once __DIR__ . '/../includes/admin-settings-helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = $_POST;

// Accept both 'email' and 'username' fields (for backward compatibility)
$email = trim($input['email'] ?? $input['username'] ?? '');
$password = $input['password'] ?? '';
$expected_role = $input['role'] ?? null; // Optional: For role verification

// Validation
if (empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Email harus diisi']);
    exit;
}

if (empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Password harus diisi']);
    exit;
}

try {
    $database = new Database2();
    $conn = $database->getConnection();
    
    // Find user by email
    $query = "SELECT * FROM users WHERE email = :email";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Email tidak ditemukan']);
        exit;
    }
    
    // Check if user is active
    if (!$user['is_active']) {
        echo json_encode(['success' => false, 'message' => 'Akun Anda dinonaktifkan']);
        exit;
    }
    
    // Verify password
    if (!password_verify($password, $user['password'])) {
        echo json_encode(['success' => false, 'message' => 'Password salah']);
        exit;
    }
    
    // Check role if expected_role is specified
    if ($expected_role && $user['role'] !== $expected_role) {
        if ($expected_role === 'dosen') {
            echo json_encode(['success' => false, 'message' => 'Akun ini bukan akun dosen. Silakan login di halaman mahasiswa.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Akun ini adalah akun dosen. Silakan login di halaman dosen.']);
        }
        exit;
    }
    
    // Create session token
    $session_token = bin2hex(random_bytes(32));
    $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    // Store session in database
    $sessionQuery = "INSERT INTO sessions (user_id, session_token, ip_address, user_agent, expires_at) 
                     VALUES (:user_id, :token, :ip, :ua, :expires)";
    $sessionStmt = $conn->prepare($sessionQuery);
    $sessionStmt->bindParam(':user_id', $user['id']);
    $sessionStmt->bindParam(':token', $session_token);
    $sessionStmt->bindParam(':ip', $ip_address);
    $sessionStmt->bindParam(':ua', $user_agent);
    $sessionStmt->bindParam(':expires', $expires_at);
    $sessionStmt->execute();
    
    // Update last login
    $updateQuery = "UPDATE users SET last_login = NOW() WHERE id = :id";
    $updateStmt = $conn->prepare($updateQuery);
    $updateStmt->bindParam(':id', $user['id']);
    $updateStmt->execute();
    
    // Log activity
    $role_label = $user['role'] === 'dosen' ? 'Dosen' : 'Mahasiswa';
    logActivity($conn, $user['id'], 'login', $role_label . ' login: ' . $user['full_name']);
    
    // Get user settings
    $settingsQuery = "SELECT * FROM settings WHERE user_id = :user_id";
    $settingsStmt = $conn->prepare($settingsQuery);
    $settingsStmt->bindParam(':user_id', $user['id']);
    $settingsStmt->execute();
    $settings = $settingsStmt->fetch(PDO::FETCH_ASSOC);
    
    // Set PHP session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['avatar'] = $user['avatar'];
    $_SESSION['token'] = $session_token;
    $_SESSION['theme'] = $settings['theme'] ?? 'light';
    
    // Determine redirect URL
    $redirect = $user['role'] === 'dosen' ? 'dashboard-dosen.php' : 'dashboard.php';
    
    echo json_encode([
        'success' => true,
        'message' => 'Login berhasil',
        'user' => [
            'id' => $user['id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'avatar' => $user['avatar']
        ],
        'redirect' => $redirect
    ]);
    
} catch (PDOException $e) {
    error_log("Login Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem']);
}
?>
