<?php
// api/logout.php - Logout Handler
// Destroys session and redirects based on role

session_start();

$role = $_SESSION['role'] ?? 'student';

// Destroy session
session_unset();
session_destroy();

// Clear cookies if set
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Redirect based on role
if ($role === 'dosen') {
    header('Location: ../login-dosen.php?logout=1');
} else {
    header('Location: ../login.php?logout=1');
}
exit;
?>