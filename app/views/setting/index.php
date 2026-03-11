<?php
// settings.php - Student Settings Page
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id'])) {
    header('Location: /Website/login');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
require_once ROOT_PATH . 'includes/admin-settings-helper.php';

$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// Get admin settings to check if AI/email is globally enabled
$admin_settings = getAdminSettings($conn);
$ai_globally_enabled = $admin_settings['ai_global_enabled'] === '1';
$email_globally_enabled = $admin_settings['email_notifications'] === '1';

// User data
$user = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user->execute([$user_id]);
$user = $user->fetch(PDO::FETCH_ASSOC);
$user_name = $user['full_name'];
$user_avatar = $user['avatar'] ?? "https://ui-avatars.com/api/?name=".urlencode($user_name)."&background=4e73df&color=fff";
$role = $user['role'];

// Settings
$settings_query = $conn->prepare("SELECT * FROM settings WHERE user_id = ?");
$settings_query->execute([$user_id]);
$settings = $settings_query->fetch(PDO::FETCH_ASSOC);
$theme = $settings['theme'] ?? 'light';
$ai_enabled = $settings['ai_assistant_enabled'] ?? 1;

// Notifications
$notif = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$notif->execute([$user_id]);
$notification_count = $notif->fetchColumn() ?: 0;

// Handle password change
$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (!password_verify($current_password, $user['password'])) {
        $error = 'Password saat ini salah.';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password baru minimal 6 karakter.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $hashed = password_hash($new_password, PASSWORD_BCRYPT);
        $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update->execute([$hashed, $user_id]);
        $message = 'Password berhasil diubah!';
        
        // Log activity
        logActivity($conn, $user_id, 'password_change', 'Mengubah password akun');
    }
}

$page_title = "Pengaturan";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .settings-layout {
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 30px;
        }
        
        .settings-nav {
            background: var(--bg-card);
            border-radius: 15px;
            border: 1px solid var(--border);
            padding: 15px;
            height: fit-content;
            position: sticky;
            top: 100px;
        }
        
        .settings-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            border-radius: 10px;
            color: var(--text-sub);
            font-size: 14px;
            transition: 0.3s;
            margin-bottom: 5px;
        }
        
        .settings-nav a:hover,
        .settings-nav a.active {
            background: var(--primary);
            color: white;
        }
        
        .settings-nav a i {
            font-size: 18px;
        }
        
        .settings-main {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }
        
        .card {
            background: var(--bg-card);
            border-radius: 15px;
            border: 1px solid var(--border);
            padding: 25px;
        }
        
        .card-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border);
        }
        
        .card-header i {
            font-size: 24px;
            color: var(--primary);
        }
        
        .card-header h2 {
            font-size: 18px;
            color: var(--text-main);
        }
        
        .setting-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 0;
            border-bottom: 1px solid var(--border);
        }
        
        .setting-item:last-child {
            border-bottom: none;
        }
        
        .setting-info h4 {
            font-size: 15px;
            color: var(--text-main);
            margin-bottom: 5px;
        }
        
        .setting-info p {
            font-size: 13px;
            color: var(--text-sub);
        }
        
        /* Toggle Switch */
        .toggle-switch {
            position: relative;
            width: 55px;
            height: 28px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: var(--border);
            transition: .4s;
            border-radius: 28px;
        }
        
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 22px;
            width: 22px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .toggle-slider {
            background-color: var(--primary);
        }
        
        input:checked + .toggle-slider:before {
            transform: translateX(27px);
        }
        
        /* Form */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group.full-width {
            grid-column: span 2;
        }
        
        .form-group label {
            font-size: 14px;
            font-weight: 500;
            color: var(--text-main);
            margin-bottom: 8px;
        }
        
        .form-group input {
            padding: 12px 15px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--bg-body);
            color: var(--text-main);
            font-size: 14px;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .btn-submit {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 30px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }
        
        .btn-submit:hover {
            background: #3d5fc4;
        }
        
        .btn-danger {
            background: #e74a3b;
        }
        
        .btn-danger:hover {
            background: #be2617;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-success {
            background: rgba(28, 200, 138, 0.15);
            color: #1cc88a;
            border: 1px solid rgba(28, 200, 138, 0.3);
        }
        
        .alert-error {
            background: rgba(231, 74, 59, 0.15);
            color: #e74a3b;
            border: 1px solid rgba(231, 74, 59, 0.3);
        }
        
        .theme-options {
            display: flex;
            gap: 15px;
        }
        
        .theme-option {
            flex: 1;
            padding: 15px;
            border: 2px solid var(--border);
            border-radius: 12px;
            cursor: pointer;
            transition: 0.3s;
            text-align: center;
        }
        
        .theme-option:hover {
            border-color: var(--primary);
        }
        
        .theme-option.active {
            border-color: var(--primary);
            background: rgba(78, 115, 223, 0.1);
        }
        
        .theme-option i {
            font-size: 32px;
            margin-bottom: 10px;
            display: block;
        }
        
        .theme-option.light i { color: #f6c23e; }
        .theme-option.dark i { color: #5a5c69; }
        
        .theme-option span {
            font-size: 14px;
            font-weight: 500;
        }
        
        @media (max-width: 1024px) {
            .settings-layout {
                grid-template-columns: 1fr;
            }
            
            .settings-nav {
                position: static;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-group.full-width {
                grid-column: span 1;
            }
        }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar.php'; ?>
        
        <div class="content-area">
            <h1 style="font-size: 28px; margin-bottom: 25px;">⚙️ Pengaturan</h1>
            
            <div class="settings-layout">
                <!-- Left Nav -->
                <div class="settings-nav">
                    <a href="#appearance" class="active"><i class='bx bx-palette'></i> Tampilan</a>
                    <a href="#notifications"><i class='bx bx-bell'></i> Notifikasi</a>
                    <a href="#ai"><i class='bx bx-bot'></i> AI Assistant</a>
                    <a href="#security"><i class='bx bx-lock-alt'></i> Keamanan</a>
                    <a href="#account"><i class='bx bx-user-x'></i> Akun</a>
                </div>
                
                <!-- Main Content -->
                <div class="settings-main">
                    <?php if ($message): ?>
                    <div class="alert alert-success"><i class='bx bx-check-circle'></i> <?php echo $message; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                    <div class="alert alert-error"><i class='bx bx-x-circle'></i> <?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <!-- Appearance -->
                    <div class="card" id="appearance">
                        <div class="card-header">
                            <i class='bx bx-palette'></i>
                            <h2>Tampilan</h2>
                        </div>
                        <div class="setting-item">
                            <div class="setting-info">
                                <h4>Tema Aplikasi</h4>
                                <p>Pilih tema yang nyaman untuk mata Anda</p>
                            </div>
                        </div>
                        <div class="theme-options">
                            <div class="theme-option light <?php echo $theme === 'light' ? 'active' : ''; ?>" onclick="setTheme('light')">
                                <i class='bx bxs-sun'></i>
                                <span>Terang</span>
                            </div>
                            <div class="theme-option dark <?php echo $theme === 'dark' ? 'active' : ''; ?>" onclick="setTheme('dark')">
                                <i class='bx bxs-moon'></i>
                                <span>Gelap</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Notifications -->
                    <div class="card" id="notifications">
                        <div class="card-header">
                            <i class='bx bx-bell'></i>
                            <h2>Notifikasi</h2>
                        </div>
                        <div class="setting-item">
                            <div class="setting-info">
                                <h4>Notifikasi Push</h4>
                                <p>Terima notifikasi real-time tentang tugas dan pengumuman</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" id="pushNotif" <?php echo ($settings['push_notifications'] ?? 1) ? 'checked' : ''; ?> 
                                       onchange="updateSetting('push_notifications', this.checked)">
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        <div class="setting-item">
                            <div class="setting-info">
                                <h4>Notifikasi Email</h4>
                                <p>Terima ringkasan mingguan via email<?php if (!$email_globally_enabled): ?> <span style="color:#e74a3b;font-weight:600;">(Dinonaktifkan Admin)</span><?php endif; ?></p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" id="emailNotif" <?php echo ($settings['email_notifications'] ?? 1) ? 'checked' : ''; ?>
                                       <?php echo !$email_globally_enabled ? 'disabled' : ''; ?>
                                       onchange="updateSetting('email_notifications', this.checked)">
                                <span class="toggle-slider" <?php echo !$email_globally_enabled ? 'style="opacity:0.5;cursor:not-allowed;"' : ''; ?>></span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- AI Assistant -->
                    <div class="card" id="ai">
                        <div class="card-header">
                            <i class='bx bx-bot'></i>
                            <h2>AI Assistant (Fira)</h2>
                        </div>
                        <div class="setting-item">
                            <div class="setting-info">
                                <h4>Aktifkan AI Assistant</h4>
                                <p>Dapatkan bantuan belajar dari Fira AI<?php if (!$ai_globally_enabled): ?> <span style="color:#e74a3b;font-weight:600;">(Dinonaktifkan Admin)</span><?php endif; ?></p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" id="aiToggle" <?php echo $ai_enabled ? 'checked' : ''; ?>
                                       <?php echo !$ai_globally_enabled ? 'disabled' : ''; ?>
                                       onchange="updateSetting('ai_assistant_enabled', this.checked)">
                                <span class="toggle-slider" <?php echo !$ai_globally_enabled ? 'style="opacity:0.5;cursor:not-allowed;"' : ''; ?>></span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Security -->
                    <div class="card" id="security">
                        <div class="card-header">
                            <i class='bx bx-lock-alt'></i>
                            <h2>Keamanan</h2>
                        </div>
                        <form method="POST">
                            <input type="hidden" name="change_password" value="1">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Password Saat Ini</label>
                                    <input type="password" name="current_password" required>
                                </div>
                                <div class="form-group">
                                    <label>Password Baru</label>
                                    <input type="password" name="new_password" required minlength="6">
                                </div>
                                <div class="form-group">
                                    <label>Konfirmasi Password Baru</label>
                                    <input type="password" name="confirm_password" required>
                                </div>
                            </div>
                            <button type="submit" class="btn-submit" style="margin-top: 20px;">
                                <i class='bx bx-key'></i> Ubah Password
                            </button>
                        </form>
                    </div>
                    
                    <!-- Account -->
                    <div class="card" id="account">
                        <div class="card-header">
                            <i class='bx bx-user-x'></i>
                            <h2>Akun</h2>
                        </div>
                        <div class="setting-item">
                            <div class="setting-info">
                                <h4 style="color: #e74a3b;">Hapus Akun</h4>
                                <p>Tindakan ini tidak dapat dibatalkan. Semua data Anda akan dihapus permanen.</p>
                            </div>
                            <button class="btn-submit btn-danger" onclick="confirmDeleteAccount()">
                                <i class='bx bx-trash'></i> Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <script src="/Website/public/js/dashboard.js"></script>
    <script>
        function setTheme(theme) {
            document.body.className = theme;
            document.querySelectorAll('.theme-option').forEach(opt => opt.classList.remove('active'));
            document.querySelector('.theme-option.' + theme).classList.add('active');
            
            fetch('/Website/api/settings.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'update_theme', theme: theme })
            });
        }
        
        function updateSetting(setting, value) {
            let action = '';
            if (setting === 'ai_assistant_enabled') action = 'update_ai';
            else if (setting === 'push_notifications') action = 'update_push';
            else if (setting === 'email_notifications') action = 'update_email';
            else action = 'update_all';
            
            fetch('/Website/api/settings.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: action, enabled: value })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Pengaturan disimpan', 'success');
                } else if (data.locked) {
                    // Revert toggle if locked by admin
                    const toggle = document.querySelector(`input[onchange*="${setting}"]`);
                    if (toggle) toggle.checked = !value;
                    showToast(data.message, 'error');
                } else {
                    showToast(data.message || 'Gagal menyimpan', 'error');
                }
            });
        }
        
        function confirmDeleteAccount() {
            Swal.fire({
                title: 'Hapus Akun?',
                html: `
                    <p style="margin-bottom:15px;">Semua data Anda akan dihapus permanen. Tindakan ini tidak dapat dibatalkan!</p>
                    <input type="password" id="deletePassword" class="swal2-input" placeholder="Masukkan password untuk konfirmasi">
                `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e74a3b',
                cancelButtonColor: '#858796',
                confirmButtonText: 'Ya, Hapus Akun',
                cancelButtonText: 'Batal',
                preConfirm: () => {
                    const password = document.getElementById('deletePassword').value;
                    if (!password) {
                        Swal.showValidationMessage('Password harus diisi');
                        return false;
                    }
                    return password;
                }
            }).then((result) => {
                if (result.isConfirmed && result.value) {
                    fetch('/Website/api/settings.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'delete_account', password: result.value })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                title: 'Akun Dihapus',
                                text: 'Akun Anda telah dihapus permanen.',
                                icon: 'success',
                                confirmButtonColor: '#4e73df'
                            }).then(() => {
                                window.location.href = data.redirect || 'login.php';
                            });
                        } else {
                            Swal.fire('Gagal', data.message, 'error');
                        }
                    });
                }
            });
        }
        
        function showToast(message, type) {
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
            Toast.fire({ icon: type, title: message });
        }
        
        // Smooth scroll to sections
        document.querySelectorAll('.settings-nav a').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                document.querySelectorAll('.settings-nav a').forEach(l => l.classList.remove('active'));
                this.classList.add('active');
                
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });
    </script>
</body>
</html>