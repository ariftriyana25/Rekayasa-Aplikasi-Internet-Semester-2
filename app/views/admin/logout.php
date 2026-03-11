<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once ROOT_PATH . 'config/database2.php';

// Log logout activity
if (isset($_SESSION['user_id'])) {
    try {
        $db = new Database2();
        $conn = $db->getConnection();
        $log = $conn->prepare("INSERT INTO activity_log (user_id, action_type, description, ip_address) VALUES (?, 'logout', 'Admin logout', ?)");
        $log->execute([$_SESSION['user_id'], $_SERVER['REMOTE_ADDR']]);
    } catch(Exception $e) {}
}

// Destroy session
session_unset();
session_destroy();

// Redirect to admin login
header('Location: /Website/login-admin');
exit();
?>
