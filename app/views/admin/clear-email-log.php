<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Include config for log file path
require_once ROOT_PATH . 'includes/config/email-config.php';

// Hapus file log
$log_file = EMAIL_LOG_FILE;
if (file_exists($log_file)) {
    if (unlink($log_file)) {
        $_SESSION['message'] = 'Log email berhasil dihapus!';
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = 'Gagal menghapus log email';
        $_SESSION['message_type'] = 'error';
    }
} else {
    $_SESSION['message'] = 'File log tidak ditemukan';
    $_SESSION['message_type'] = 'error';
}

header('Location: /Website/check-email-log');
exit();
?>