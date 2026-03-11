<?php
// api/save-theme.php - Save theme preference to session
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $theme = $_POST['theme'] ?? 'light';
    $theme = in_array($theme, ['light', 'dark']) ? $theme : 'light';
    $_SESSION['theme'] = $theme;
    
    // Also save to database if user is logged in
    if (isset($_SESSION['user_id'])) {
        require_once __DIR__ . '/../config/database2.php';
        try {
            $db = new Database2();
            $conn = $db->getConnection();
            $stmt = $conn->prepare("UPDATE settings SET theme = ? WHERE user_id = ?");
            $stmt->execute([$theme, $_SESSION['user_id']]);
            
            if ($stmt->rowCount() == 0) {
                // Insert if not exists
                $stmt = $conn->prepare("INSERT INTO settings (user_id, theme) VALUES (?, ?) ON DUPLICATE KEY UPDATE theme = ?");
                $stmt->execute([$_SESSION['user_id'], $theme, $theme]);
            }
        } catch (Exception $e) {
            // Ignore database errors for theme
        }
    }
    
    echo json_encode(['success' => true, 'theme' => $theme]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
