<?php
// admin-setup.php - Setup admin tables and create admin user with password admin250904
require_once ROOT_PATH . 'config/database2.php';

$db = new Database2();
$conn = $db->getConnection();

$results = [];

try {
    // Create admin_settings table
    $conn->exec("CREATE TABLE IF NOT EXISTS admin_settings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    $results[] = "✅ Table admin_settings created/verified";
    
    // Create activity_log table if not exists (compatible with existing schema)
    $conn->exec("CREATE TABLE IF NOT EXISTS activity_log (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NULL,
        action VARCHAR(50) NOT NULL,
        description TEXT,
        ip_address VARCHAR(45),
        user_agent TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");
    $results[] = "✅ Table activity_log created/verified";
    
    // Insert default settings
    $default_settings = [
        'site_name' => 'SmartLearn',
        'maintenance_mode' => '0',
        'ai_global_enabled' => '1',
        'registration_enabled' => '1',
        'email_notifications' => '1',
        'auto_email_log_check' => '0'
    ];
    
    foreach ($default_settings as $key => $value) {
        $stmt = $conn->prepare("INSERT INTO admin_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_key = setting_key");
        $stmt->execute([$key, $value]);
    }
    $results[] = "✅ Default settings inserted";
    
    // Create admin user with password admin250904
    $admin_email = 'admin@ucic.ac.id';
    $admin_password = password_hash('admin250904', PASSWORD_DEFAULT);
    $admin_name = 'Administrator';
    
    // Check if admin exists
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->execute([$admin_email]);
    
    if ($check->fetch()) {
        // Update existing admin password
        $stmt = $conn->prepare("UPDATE users SET password = ?, role = 'admin', is_active = 1 WHERE email = ?");
        $stmt->execute([$admin_password, $admin_email]);
        $results[] = "✅ Admin password updated (admin@ucic.ac.id / admin250904)";
    } else {
        // Create new admin
        $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role, is_active, created_at) VALUES (?, ?, ?, 'admin', 1, NOW())");
        $stmt->execute([$admin_name, $admin_email, $admin_password]);
        $results[] = "✅ Admin user created (admin@ucic.ac.id / admin250904)";
    }
    
    $success = true;
} catch (PDOException $e) {
    $results[] = "❌ Error: " . $e->getMessage();
    $success = false;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Setup - SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { 
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center;
            padding: 20px;
        }
        .setup-box {
            background: #fff;
            border-radius: 20px;
            padding: 40px;
            max-width: 500px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 { color: #1a1a2e; font-size: 24px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        h1 i { color: #4e6aff; }
        .result { padding: 12px 16px; margin: 10px 0; border-radius: 10px; font-size: 14px; }
        .result.success { background: #e8f5e9; color: #2e7d32; }
        .result.error { background: #ffebee; color: #c62828; }
        .info { background: #e3f2fd; color: #1565c0; padding: 15px; border-radius: 10px; margin-top: 20px; font-size: 13px; }
        .info strong { display: block; margin-bottom: 5px; }
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 14px 28px; background: linear-gradient(135deg, #4e6aff, #86b0ff); color: #fff; text-decoration: none; border-radius: 12px; font-weight: 600; margin-top: 20px; transition: all 0.3s; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(78,106,255,0.4); }
    </style>
</head>
<body>
    <div class="setup-box">
        <h1><i class='bx bxs-cog'></i> Admin Setup</h1>
        
        <?php foreach ($results as $result): ?>
        <div class="result <?php echo strpos($result, '✅') !== false ? 'success' : 'error'; ?>">
            <?php echo $result; ?>
        </div>
        <?php endforeach; ?>
        
        <?php if ($success): ?>
        <div class="info">
            <strong><i class='bx bx-info-circle'></i> Login Credentials:</strong>
            Email: admin@ucic.ac.id<br>
            Password: admin250904
        </div>
        
        <a href="/Website/login-admin" class="btn">
            <i class='bx bx-log-in'></i> Masuk ke Admin Panel
        </a>
        <?php endif; ?>
    </div>
</body>
</html>
