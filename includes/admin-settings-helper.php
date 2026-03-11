<?php
/**
 * Admin Settings Helper
 * Provides utility functions for:
 * - Fetching admin settings with defaults
 * - Logging user activities to activity_log table
 */

/**
 * Get admin settings with defaults
 * @param PDO $conn Database connection
 * @return array Associative array of settings
 */
function getAdminSettings($conn) {
    $defaults = [
        'ai_global_enabled' => '1',
        'registration_enabled' => '1', 
        'email_notifications' => '1',
        'auto_email_log_check' => '0'
    ];
    
    try {
        $query = "SELECT setting_key, setting_value FROM admin_settings";
        $stmt = $conn->query($query);
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $defaults[$row['setting_key']] = $row['setting_value'];
            }
        }
    } catch (PDOException $e) {
        error_log("getAdminSettings error: " . $e->getMessage());
    }
    
    return $defaults;
}

/**
 * Log user activity
 * @param PDO $conn Database connection
 * @param int $user_id User ID
 * @param string $action Action type (login, logout, register, ai_usage, etc)
 * @param string $description Description of the activity
 * @return bool Success status
 */
function logActivity($conn, $user_id, $action, $description = '') {
    try {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        
        $query = "INSERT INTO activity_log (user_id, action, description, ip_address, created_at) 
                  VALUES (:user_id, :action, :description, :ip_address, NOW())";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':action', $action);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':ip_address', $ip_address);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("logActivity error: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if a specific setting is enabled
 * @param PDO $conn Database connection
 * @param string $setting_key The setting key to check
 * @return bool True if enabled (value is '1')
 */
function isSettingEnabled($conn, $setting_key) {
    $settings = getAdminSettings($conn);
    return ($settings[$setting_key] ?? '0') === '1';
}
?>
