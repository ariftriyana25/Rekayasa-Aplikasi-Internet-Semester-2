<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once ROOT_PATH . 'config/database2.php';
require_once ROOT_PATH . 'includes/admin-settings-helper.php';

// Log activity before destroying session
if (isset($_SESSION['user_id'])) {
    try {
        $db = new Database2();
        $conn = $db->getConnection();
        $role = $_SESSION['role'] ?? 'student';
        $role_label = $role === 'dosen' ? 'Dosen' : 'Mahasiswa';
        $name = $_SESSION['full_name'] ?? 'User';
        logActivity($conn, $_SESSION['user_id'], 'logout', $role_label . ' logout: ' . $name);
    } catch (Exception $e) {
        // Continue with logout even if logging fails
    }
}

// Hapus semua session variable
$_SESSION = array();

// Hapus session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Hancurkan session
session_destroy();

// Check for redirect parameter (for dosen users)
$redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'login.php';

// Validate redirect to prevent open redirect vulnerability
$allowed_redirects = ['login.php', 'login-dosen.php'];
if (!in_array($redirect, $allowed_redirects)) {
    $redirect = 'login.php';
}

// Redirect ke halaman login yang sesuai
header('Location: ' . $redirect);
exit();
?>
