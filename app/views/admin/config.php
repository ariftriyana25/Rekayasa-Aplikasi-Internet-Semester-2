<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /Website/login-admin');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch(PDO::FETCH_ASSOC);
$user_name = $user['full_name'];
$user_avatar = $user['avatar'] ?? "https://ui-avatars.com/api/?name=".urlencode($user_name)."&background=4e6aff&color=fff";

$success_msg = '';
$error_msg = '';

// Ensure admin_settings table exists
try {
    $conn->exec("CREATE TABLE IF NOT EXISTS admin_settings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
} catch (Exception $e) {}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Handle password reset
        if (isset($_POST['change_password'])) {
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            
            if ($new_password !== $confirm_password) {
                $error_msg = 'Password baru tidak cocok!';
            } elseif (strlen($new_password) < 6) {
                $error_msg = 'Password minimal 6 karakter!';
            } else {
                // Verify current password
                if (password_verify($current_password, $user['password'])) {
                    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->execute([$new_hash, $user_id]);
                    
                    // Log activity
                    $log = $conn->prepare("INSERT INTO activity_log (user_id, action, description, ip_address) VALUES (?, 'password_change', 'Admin changed password', ?)");
                    $log->execute([$user_id, $_SERVER['REMOTE_ADDR']]);
                    
                    $success_msg = 'Password berhasil diubah!';
                } else {
                    $error_msg = 'Password saat ini salah!';
                }
            }
        } else {
            // Handle settings update
            $settings = [
                'auto_email_log_check' => isset($_POST['auto_email_log_check']) ? '1' : '0',
                'ai_global_enabled' => isset($_POST['ai_global_enabled']) ? '1' : '0',
                'registration_enabled' => isset($_POST['registration_enabled']) ? '1' : '0',
                'email_notifications' => isset($_POST['email_notifications']) ? '1' : '0'
            ];
            
            foreach ($settings as $key => $value) {
                $stmt = $conn->prepare("INSERT INTO admin_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?, updated_at = NOW()");
                $stmt->execute([$key, $value, $value]);
            }
            
            // Log activity
            try {
                $log = $conn->prepare("INSERT INTO activity_log (user_id, action, description, ip_address) VALUES (?, 'config_update', 'Updated system configuration', ?)");
                $log->execute([$user_id, $_SERVER['REMOTE_ADDR']]);
            } catch(Exception $e) {}
            
            $success_msg = 'Konfigurasi berhasil disimpan!';
        }
    } catch (Exception $e) {
        $error_msg = 'Gagal menyimpan: ' . $e->getMessage();
    }
}

// Get current settings with defaults
$defaults = [
    'auto_email_log_check' => '0',
    'ai_global_enabled' => '1',
    'registration_enabled' => '1',
    'email_notifications' => '1'
];
$admin_settings = $defaults;

try {
    $settings_query = "SELECT setting_key, setting_value FROM admin_settings";
    foreach($conn->query($settings_query)->fetchAll(PDO::FETCH_ASSOC) as $s) {
        $admin_settings[$s['setting_key']] = $s['setting_value'];
    }
} catch (PDOException $e) {}

$page_title = "Konfigurasi Sistem";
$theme = $_SESSION['theme'] ?? 'light';
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfigurasi - Admin SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        
        :root {
            --primary: #4e6aff;
            --primary-light: rgba(78, 106, 255, 0.1);
            --bg-body: #f4f6f9;
            --bg-card: #ffffff;
            --text-primary: #1a1a2e;
            --text-secondary: #666;
            --border-color: rgba(78, 106, 255, 0.2);
        }
        
        [data-theme="dark"] {
            --bg-body: #0f0f1a;
            --bg-card: rgba(26, 26, 46, 0.95);
            --text-primary: #fff;
            --text-secondary: #aaa;
        }
        
        body { background: var(--bg-body); min-height: 100vh; color: var(--text-primary); }
        .main-section { margin-left: 260px; padding: 90px 30px 30px; transition: margin-left 0.3s; }
        
        .page-header { margin-bottom: 30px; }
        .page-header h1 { font-size: 24px; margin-bottom: 5px; }
        .page-header p { color: var(--text-secondary); font-size: 14px; }
        
        .config-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(380px, 1fr)); gap: 25px; }
        
        .config-card { background: var(--bg-card); border-radius: 16px; border: 1px solid var(--border-color); overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        
        .config-card-header { padding: 20px 25px; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; gap: 12px; background: var(--primary-light); }
        .config-card-header i { font-size: 24px; color: var(--primary); }
        .config-card-header h3 { font-size: 16px; font-weight: 600; }
        
        .config-card-body { padding: 25px; }
        
        .setting-item { display: flex; justify-content: space-between; align-items: center; padding: 18px 0; border-bottom: 1px solid var(--border-color); gap: 20px; }
        .setting-item:last-child { border-bottom: none; }
        
        .setting-info { flex: 1; }
        .setting-info h4 { font-size: 14px; font-weight: 500; color: var(--text-primary); margin-bottom: 4px; }
        .setting-info p { font-size: 12px; color: var(--text-secondary); }
        
        .toggle-switch { position: relative; width: 54px; height: 28px; }
        .toggle-switch input { opacity: 0; width: 0; height: 0; }
        .toggle-slider { position: absolute; cursor: pointer; inset: 0; background: #ccc; border-radius: 28px; transition: 0.3s; }
        [data-theme="dark"] .toggle-slider { background: #333; }
        .toggle-slider:before { content: ''; position: absolute; height: 22px; width: 22px; left: 3px; bottom: 3px; background: #fff; border-radius: 50%; transition: 0.3s; }
        input:checked + .toggle-slider { background: linear-gradient(135deg, #4e6aff, #86b0ff); }
        input:checked + .toggle-slider:before { transform: translateX(26px); }
        
        .btn-save { display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; padding: 16px; margin-top: 30px; background: linear-gradient(135deg, #4e6aff, #86b0ff); border: none; border-radius: 12px; color: white; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s; }
        .btn-save:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(78,106,255,0.4); }
        
        .alert { padding: 15px 20px; border-radius: 12px; margin-bottom: 20px; display: flex; align-items: center; gap: 12px; }
        .alert-success { background: rgba(28,200,138,0.15); border: 1px solid rgba(28,200,138,0.3); color: #1cc88a; }
        .alert-error { background: rgba(231,74,59,0.15); border: 1px solid rgba(231,74,59,0.3); color: #e74a3b; }
        
        .quick-links { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; }
        .quick-link { display: flex; align-items: center; gap: 10px; padding: 15px 18px; background: var(--primary-light); border-radius: 12px; text-decoration: none; color: var(--primary); font-size: 13px; font-weight: 500; transition: all 0.3s; }
        .quick-link:hover { background: rgba(78,106,255,0.2); transform: translateY(-2px); }
        .quick-link i { font-size: 20px; }
        
        @media (max-width: 992px) { 
            .main-section { margin-left: 0; } 
            .main-section.expanded { margin-left: 0 !important; }
            .config-grid { grid-template-columns: 1fr; } 
        }
    </style>
</head>
<body>
    <?php include ROOT_PATH . 'includes/sidebar-admin.php'; ?>
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar-admin.php'; ?>
        
        <div class="page-header">
            <h1>Konfigurasi Sistem</h1>
            <p>Kelola pengaturan fitur SmartLearn</p>
        </div>
        
        <?php if ($success_msg): ?>
        <div class="alert alert-success"><i class='bx bx-check-circle'></i> <?php echo $success_msg; ?></div>
        <?php endif; ?>
        <?php if ($error_msg): ?>
        <div class="alert alert-error"><i class='bx bx-error-circle'></i> <?php echo $error_msg; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="config-grid">
                <!-- Feature Settings -->
                <div class="config-card">
                    <div class="config-card-header">
                        <i class='bx bxs-magic-wand'></i>
                        <h3>Pengaturan Fitur</h3>
                    </div>
                    <div class="config-card-body">
                        <div class="setting-item">
                            <div class="setting-info">
                                <h4>AI Assistant</h4>
                                <p>Aktifkan fitur AI di platform</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" name="ai_global_enabled" <?php echo $admin_settings['ai_global_enabled'] == '1' ? 'checked' : ''; ?>>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        
                        <div class="setting-item">
                            <div class="setting-info">
                                <h4>Registrasi Pengguna</h4>
                                <p>Izinkan pendaftaran baru</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" name="registration_enabled" <?php echo $admin_settings['registration_enabled'] == '1' ? 'checked' : ''; ?>>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        
                        <div class="setting-item">
                            <div class="setting-info">
                                <h4>Email Notifikasi</h4>
                                <p>Kirim notifikasi via email</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" name="email_notifications" <?php echo $admin_settings['email_notifications'] == '1' ? 'checked' : ''; ?>>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        
                        <div class="setting-item">
                            <div class="setting-info">
                                <h4>Auto Check Email Log</h4>
                                <p>Periksa log email berkala</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" name="auto_email_log_check" <?php echo $admin_settings['auto_email_log_check'] == '1' ? 'checked' : ''; ?>>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Links -->
                <div class="config-card">
                    <div class="config-card-header">
                        <i class='bx bxs-zap'></i>
                        <h3>Akses Cepat</h3>
                    </div>
                    <div class="config-card-body">
                        <div class="quick-links">
                            <a href="/Website/check-email-log" class="quick-link">
                                <i class='bx bx-mail-send'></i> Email Log
                            </a>
                            <a href="/Website/logs-admin" class="quick-link">
                                <i class='bx bx-history'></i> Activity Log
                            </a>
                            <a href="/Website/users-admin" class="quick-link">
                                <i class='bx bx-user'></i> Users
                            </a>
                            <a href="/Website/dashboard-admin" class="quick-link">
                                <i class='bx bx-home'></i> Dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <button type="submit" class="btn-save">
                <i class='bx bx-save'></i>
                Simpan Konfigurasi
            </button>
        </form>
        
        <!-- Password Reset Section -->
        <form method="POST" style="margin-top:25px;">
            <div class="config-card">
                <div class="config-card-header">
                    <i class='bx bxs-lock-alt'></i>
                    <h3>Ubah Password Admin</h3>
                </div>
                <div class="config-card-body">
                    <input type="hidden" name="change_password" value="1">
                    <div style="margin-bottom:15px;">
                        <label style="display:block;margin-bottom:6px;font-size:13px;color:var(--text-secondary);">Password Saat Ini</label>
                        <input type="password" name="current_password" required style="width:100%;padding:12px;background:var(--bg-body);border:1px solid var(--border-color);border-radius:10px;color:var(--text-primary);font-size:14px;">
                    </div>
                    <div style="margin-bottom:15px;">
                        <label style="display:block;margin-bottom:6px;font-size:13px;color:var(--text-secondary);">Password Baru</label>
                        <input type="password" name="new_password" required minlength="6" style="width:100%;padding:12px;background:var(--bg-body);border:1px solid var(--border-color);border-radius:10px;color:var(--text-primary);font-size:14px;">
                    </div>
                    <div style="margin-bottom:20px;">
                        <label style="display:block;margin-bottom:6px;font-size:13px;color:var(--text-secondary);">Konfirmasi Password</label>
                        <input type="password" name="confirm_password" required style="width:100%;padding:12px;background:var(--bg-body);border:1px solid var(--border-color);border-radius:10px;color:var(--text-primary);font-size:14px;">
                    </div>
                    <button type="submit" class="btn-save" style="margin-top:0;background:linear-gradient(135deg, #e74a3b, #ff7b6b);">
                        <i class='bx bx-key'></i>
                        Ubah Password
                    </button>
                </div>
            </div>
        </form>
    </section>
    
    <script>
        <?php if ($success_msg): ?>
        Swal.fire({ 
            icon: 'success', 
            title: 'Berhasil!', 
            text: '<?php echo $success_msg; ?>', 
            timer: 2000, 
            showConfirmButton: false
        });
        <?php endif; ?>
    </script>
</body>
</html>
