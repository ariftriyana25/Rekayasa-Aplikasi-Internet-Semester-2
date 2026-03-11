<?php
// api/session-refresh.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

session_start();

// Cek jika session masih aktif
if (isset($_SESSION['user_id']) || isset($_SESSION['social_id'])) {
    // Update session timestamp
    $_SESSION['last_activity'] = time();
    
    echo json_encode([
        'success' => true,
        'refreshed' => true,
        'message' => 'Session refreshed'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'refreshed' => false,
        'message' => 'No active session'
    ]);
}
?>