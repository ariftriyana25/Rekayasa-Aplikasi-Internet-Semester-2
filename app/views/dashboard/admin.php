<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Check admin login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /Website/login-admin');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// Get admin info
$user_query = "SELECT * FROM users WHERE id = :id";
$stmt = $conn->prepare($user_query);
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$user_name = $user['full_name'];
$user_avatar = $user['avatar'] ?? "https://ui-avatars.com/api/?name=".urlencode($user_name)."&background=4e6aff&color=fff";

// Get statistics with error handling
$total_students = 0;
$total_dosen = 0;
$total_admins = 0;
$total_courses = 0;
try {
    $total_students = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn() ?: 0;
    $total_dosen = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'dosen'")->fetchColumn() ?: 0;
    $total_admins = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() ?: 0;
    $total_courses = $conn->query("SELECT COUNT(*) FROM courses")->fetchColumn() ?: 0;
} catch (PDOException $e) {}

// Recent activity logs with error handling
$logs = [];
try {
    $logs_query = "SELECT al.*, u.full_name, u.avatar FROM activity_log al LEFT JOIN users u ON al.user_id = u.id ORDER BY al.created_at DESC LIMIT 10";
    $logs = $conn->query($logs_query)->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $logs = [];
}

// Get admin settings with fallback
$admin_settings = ['site_name' => 'SmartLearn'];
try {
    $settings_query = "SELECT setting_key, setting_value FROM admin_settings";
    foreach($conn->query($settings_query)->fetchAll(PDO::FETCH_ASSOC) as $s) {
        $admin_settings[$s['setting_key']] = $s['setting_value'];
    }
} catch (PDOException $e) {}

$page_title = "Dashboard Admin";
$theme = $_SESSION['theme'] ?? 'light';
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        
        :root {
            --primary: #4e6aff;
            --primary-hover: #5a7aff;
            --primary-light: rgba(78, 106, 255, 0.1);
            --bg-body: #f4f6f9;
            --bg-card: #ffffff;
            --text-primary: #1a1a2e;
            --text-secondary: #666;
            --border-color: rgba(78, 106, 255, 0.15);
        }
        
        [data-theme="dark"] {
            --bg-body: #0f0f1a;
            --bg-card: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            --text-primary: #fff;
            --text-secondary: #aaa;
            --border-color: rgba(78, 106, 255, 0.2);
        }
        
        body { background: var(--bg-body); min-height: 100vh; color: var(--text-primary); }
        
        .main-section { margin-left: 260px; padding: 90px 30px 30px; min-height: 100vh; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        
        .stat-card { background: var(--bg-card); border-radius: 16px; padding: 25px; border: 1px solid var(--border-color); transition: all 0.3s; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(78,106,255,0.15); }
        
        .stat-card.students { border-left: 4px solid #4e73df; }
        .stat-card.dosen { border-left: 4px solid #6f42c1; }
        .stat-card.admins { border-left: 4px solid #4e6aff; }
        .stat-card.courses { border-left: 4px solid #1cc88a; }
        
        .stat-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
        .stat-header i { font-size: 36px; opacity: 0.5; }
        
        .stat-card.students .stat-header i { color: #4e73df; }
        .stat-card.dosen .stat-header i { color: #6f42c1; }
        .stat-card.admins .stat-header i { color: #4e6aff; }
        .stat-card.courses .stat-header i { color: #1cc88a; }
        
        .stat-label { color: var(--text-secondary); font-size: 13px; text-transform: uppercase; letter-spacing: 1px; }
        .stat-value { font-size: 32px; font-weight: 700; color: var(--text-primary); }
        
        .dashboard-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 25px; }
        
        .card { background: var(--bg-card); border-radius: 16px; border: 1px solid var(--border-color); box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        
        .card-header { padding: 20px 25px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; }
        .card-header h3 { font-size: 16px; font-weight: 600; display: flex; align-items: center; gap: 10px; }
        .card-header h3 i { color: var(--primary); }
        
        .card-body { padding: 20px 25px; }
        
        .activity-list { list-style: none; }
        .activity-item { display: flex; align-items: center; gap: 15px; padding: 12px 0; border-bottom: 1px solid var(--border-color); }
        .activity-item:last-child { border-bottom: none; }
        
        .activity-avatar { width: 40px; height: 40px; border-radius: 10px; object-fit: cover; background: var(--primary); }
        .activity-info { flex: 1; }
        .activity-info strong { color: var(--text-primary); font-size: 13px; }
        .activity-info p { color: var(--text-secondary); font-size: 12px; margin-top: 2px; }
        .activity-time { color: var(--text-secondary); font-size: 11px; }
        
        .quick-actions { display: grid; gap: 12px; }
        .action-btn { display: flex; align-items: center; gap: 12px; padding: 15px 20px; background: var(--primary-light); border: 1px solid var(--border-color); border-radius: 12px; color: var(--text-primary); text-decoration: none; transition: all 0.3s; }
        .action-btn:hover { background: rgba(78,106,255,0.2); transform: translateX(5px); }
        .action-btn i { font-size: 20px; color: var(--primary); }
        .action-btn span { font-size: 14px; }
        
        @media (max-width: 992px) { .main-section { margin-left: 0; } .dashboard-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <?php include ROOT_PATH . 'includes/sidebar-admin.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar-admin.php'; ?>
        
        <div class="stats-grid">
            <div class="stat-card students">
                <div class="stat-header">
                    <div>
                        <div class="stat-label">Total Mahasiswa</div>
                        <div class="stat-value"><?php echo number_format($total_students); ?></div>
                    </div>
                    <i class='bx bxs-user-account'></i>
                </div>
            </div>
            
            <div class="stat-card dosen">
                <div class="stat-header">
                    <div>
                        <div class="stat-label">Total Dosen</div>
                        <div class="stat-value"><?php echo number_format($total_dosen); ?></div>
                    </div>
                    <i class='bx bxs-user-badge'></i>
                </div>
            </div>
            
            <div class="stat-card admins">
                <div class="stat-header">
                    <div>
                        <div class="stat-label">Administrator</div>
                        <div class="stat-value"><?php echo number_format($total_admins); ?></div>
                    </div>
                    <i class='bx bxs-shield-alt-2'></i>
                </div>
            </div>
            
            <div class="stat-card courses">
                <div class="stat-header">
                    <div>
                        <div class="stat-label">Total Kursus</div>
                        <div class="stat-value"><?php echo number_format($total_courses); ?></div>
                    </div>
                    <i class='bx bxs-book-content'></i>
                </div>
            </div>
        </div>
        
        <div class="dashboard-grid">
            <div class="card">
                <div class="card-header">
                    <h3><i class='bx bx-history'></i> Aktivitas Terbaru</h3>
                    <a href="/Website/logs-admin" style="color: var(--primary); font-size: 13px; text-decoration: none;">Lihat Semua</a>
                </div>
                <div class="card-body">
                    <ul class="activity-list">
                        <?php if (empty($logs)): ?>
                            <li class="activity-item"><p style="color: var(--text-secondary);">Belum ada aktivitas tercatat.</p></li>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                            <li class="activity-item">
                                <img class="activity-avatar" src="<?php echo $log['avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($log['full_name'] ?? 'User').'&background=4e6aff&color=fff'; ?>" alt="">
                                <div class="activity-info">
                                    <strong><?php echo htmlspecialchars($log['full_name'] ?? 'System'); ?></strong>
                                    <p><?php echo htmlspecialchars($log['description'] ?? ''); ?></p>
                                </div>
                                <span class="activity-time"><?php echo date('d M, H:i', strtotime($log['created_at'])); ?></span>
                            </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3><i class='bx bx-rocket'></i> Aksi Cepat</h3>
                </div>
                <div class="card-body">
                    <div class="quick-actions">
                        <a href="/Website/users-admin" class="action-btn">
                            <i class='bx bx-user-plus'></i>
                            <span>Kelola Pengguna</span>
                        </a>
                        <a href="/Website/logs-admin" class="action-btn">
                            <i class='bx bx-list-ul'></i>
                            <span>Lihat Log Sistem</span>
                        </a>
                        <a href="/Website/config-admin" class="action-btn">
                            <i class='bx bx-cog'></i>
                            <span>Konfigurasi Sistem</span>
                        </a>
                        <a href="/Website/check-email-log" class="action-btn">
                            <i class='bx bx-mail-send'></i>
                            <span>Cek Email Log</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</body>
</html>
