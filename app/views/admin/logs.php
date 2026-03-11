<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /Website/login-admin');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
require_once ROOT_PATH . 'includes/admin-settings-helper.php';
$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch(PDO::FETCH_ASSOC);
$user_name = $user['full_name'];
$user_avatar = $user['avatar'] ?? "https://ui-avatars.com/api/?name=".urlencode($user_name)."&background=4e6aff&color=fff";

// Handle delete requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_selected']) && !empty($_POST['log_ids'])) {
        $ids = array_map('intval', $_POST['log_ids']);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $conn->prepare("DELETE FROM activity_log WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        logActivity($conn, $user_id, 'delete_logs', 'Deleted ' . count($ids) . ' activity logs');
        header('Location: /Website/logs-admin?deleted=' . count($ids));
        exit();
    }
    if (isset($_POST['delete_all'])) {
        $conn->exec("TRUNCATE TABLE activity_log");
        logActivity($conn, $user_id, 'delete_logs', 'Deleted all activity logs');
        header('Location: /Website/logs-admin?cleared=1');
        exit();
    }
}

// Filters
$action_filter = $_GET['action'] ?? '';
$user_filter = $_GET['user_id'] ?? '';
$role_filter = $_GET['role'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Fetch logs with error handling - show ALL user activity from activity_log table
$logs = [];
$action_types = [];
$all_users = [];

try {
    // Build WHERE clause
    $where = [];
    $params = [];
    if ($action_filter) { $where[] = "al.action = ?"; $params[] = $action_filter; }
    if ($user_filter) { $where[] = "al.user_id = ?"; $params[] = $user_filter; }
    if ($role_filter) { $where[] = "u.role = ?"; $params[] = $role_filter; }
    if ($date_from) { $where[] = "DATE(al.created_at) >= ?"; $params[] = $date_from; }
    if ($date_to) { $where[] = "DATE(al.created_at) <= ?"; $params[] = $date_to; }
    $where_sql = $where ? " WHERE " . implode(" AND ", $where) : "";
    
    // Main query - get all activities
    $query = "SELECT al.*, u.full_name, u.avatar, u.role, u.email 
              FROM activity_log al 
              LEFT JOIN users u ON al.user_id = u.id 
              $where_sql 
              ORDER BY al.created_at DESC 
              LIMIT 500";
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get action types for filter
    $action_types = $conn->query("SELECT DISTINCT action FROM activity_log WHERE action IS NOT NULL AND action != '' ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);
    
    // Get all users for filter - grouped by role
    $all_users = $conn->query("SELECT id, full_name, role, email FROM users ORDER BY role, full_name")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $logs = [];
    $action_types = [];
    $all_users = [];
    $db_error = $e->getMessage();
}

// Count by role
$role_counts = ['student' => 0, 'dosen' => 0, 'admin' => 0];
foreach ($logs as $log) {
    $role = $log['role'] ?? 'unknown';
    if (isset($role_counts[$role])) {
        $role_counts[$role]++;
    }
}

$page_title = "Log Aktivitas";
$theme = $_SESSION['theme'] ?? 'light';
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktivitas - Admin SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
            --bg-card: rgba(26, 26, 46, 0.8);
            --text-primary: #fff;
            --text-secondary: #aaa;
        }
        
        body { background: var(--bg-body); min-height: 100vh; color: var(--text-primary); transition: all 0.3s; }
        .main-section { margin-left: 260px; padding: 90px 30px 30px; transition: margin-left 0.3s; }
        
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px; }
        .page-header h1 { font-size: 24px; }
        
        .header-actions { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; border-radius: 10px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; border: none; transition: all 0.3s; }
        .btn-primary { background: linear-gradient(135deg, #4e6aff, #86b0ff); color: white; }
        .btn-secondary { background: var(--primary-light); color: var(--primary); }
        .btn:hover { transform: translateY(-2px); }
        
        .stats-row { display: flex; gap: 15px; margin-bottom: 20px; flex-wrap: wrap; }
        .stat-box { background: var(--bg-card); padding: 15px 20px; border-radius: 12px; flex: 1; min-width: 120px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-left: 4px solid var(--primary); }
        .stat-box.student { border-color: #4e73df; }
        .stat-box.dosen { border-color: #6f42c1; }
        .stat-box.admin { border-color: #4e6aff; }
        .stat-box .value { font-size: 24px; font-weight: 700; }
        .stat-box .label { font-size: 11px; color: var(--text-secondary); text-transform: uppercase; }
        
        .auto-refresh { display: flex; align-items: center; gap: 10px; background: var(--bg-card); padding: 8px 14px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .auto-refresh span { font-size: 12px; color: var(--text-secondary); }
        .auto-refresh .status { font-size: 10px; padding: 2px 6px; border-radius: 8px; background: rgba(28,200,138,0.2); color: #1cc88a; }
        .auto-refresh .status.off { background: rgba(231,74,59,0.2); color: #e74a3b; }
        
        .toggle-switch { position: relative; width: 44px; height: 22px; }
        .toggle-switch input { opacity: 0; width: 0; height: 0; }
        .toggle-slider { position: absolute; cursor: pointer; inset: 0; background: #ccc; border-radius: 22px; transition: 0.3s; }
        [data-theme="dark"] .toggle-slider { background: #333; }
        .toggle-slider:before { content: ''; position: absolute; height: 16px; width: 16px; left: 3px; bottom: 3px; background: #fff; border-radius: 50%; transition: 0.3s; }
        input:checked + .toggle-slider { background: var(--primary); }
        input:checked + .toggle-slider:before { transform: translateX(22px); }
        
        .filters { display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; background: var(--bg-card); padding: 18px; border-radius: 14px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .filter-group { min-width: 130px; flex: 1; }
        .filter-group label { display: block; color: var(--text-secondary); font-size: 11px; margin-bottom: 4px; text-transform: uppercase; }
        .filter-group select, .filter-group input { width: 100%; padding: 9px 12px; background: var(--bg-body); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); font-size: 12px; }
        
        .logs-container { background: var(--bg-card); border-radius: 14px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .logs-header { padding: 18px 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; }
        .logs-header h3 { font-size: 14px; color: var(--primary); display: flex; align-items: center; gap: 8px; }
        .logs-count { color: var(--text-secondary); font-size: 12px; }
        
        .log-item { display: flex; align-items: flex-start; gap: 14px; padding: 16px 20px; border-bottom: 1px solid var(--border-color); transition: background 0.3s; }
        .log-item:hover { background: var(--primary-light); }
        .log-avatar { width: 40px; height: 40px; border-radius: 10px; object-fit: cover; background: var(--primary); flex-shrink: 0; }
        .log-content { flex: 1; min-width: 0; }
        .log-user { font-weight: 600; font-size: 13px; color: var(--text-primary); }
        .log-action { display: inline-block; padding: 2px 8px; border-radius: 5px; font-size: 10px; margin-left: 6px; background: var(--primary-light); color: var(--primary); }
        .log-role { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 9px; margin-left: 4px; text-transform: uppercase; font-weight: 600; }
        .log-role.student { background: rgba(78,115,223,0.15); color: #4e73df; }
        .log-role.dosen { background: rgba(111,66,193,0.15); color: #6f42c1; }
        .log-role.admin { background: var(--primary-light); color: var(--primary); }
        .log-desc { color: var(--text-secondary); font-size: 12px; margin-top: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .log-meta { display: flex; gap: 16px; margin-top: 6px; font-size: 10px; color: var(--text-secondary); }
        .log-meta i { margin-right: 4px; }
        
        .empty-state { padding: 50px 20px; text-align: center; color: var(--text-secondary); }
        .empty-state i { font-size: 50px; margin-bottom: 12px; opacity: 0.3; }
        
        #refreshCountdown { font-weight: 600; color: var(--primary); font-size: 12px; }
        
        .error-box { background: rgba(231,74,59,0.1); border: 1px solid rgba(231,74,59,0.3); color: #e74a3b; padding: 15px; border-radius: 10px; margin-bottom: 20px; }
        
        @media (max-width: 992px) { 
            .main-section { margin-left: 0; }
            .main-section.expanded { margin-left: 0 !important; }
        }
    </style>
</head>
<body>
    <?php include ROOT_PATH . 'includes/sidebar-admin.php'; ?>
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar-admin.php'; ?>
        
        <div class="page-header">
            <h1>Log Aktivitas Sistem</h1>
            <div class="header-actions">
                <div class="auto-refresh">
                    <span>Auto-refresh</span>
                    <label class="toggle-switch">
                        <input type="checkbox" id="autoRefresh">
                        <span class="toggle-slider"></span>
                    </label>
                    <span class="status off" id="refreshStatus">OFF</span>
                    <span id="refreshCountdown"></span>
                </div>
                <button class="btn btn-primary" onclick="location.reload()"><i class='bx bx-refresh'></i> Refresh</button>
            </div>
        </div>
        
        <?php if (isset($db_error)): ?>
        <div class="error-box">
            <i class='bx bx-error-circle'></i> Database Error: <?php echo htmlspecialchars($db_error); ?>
        </div>
        <?php endif; ?>
        
        <div class="stats-row">
            <div class="stat-box student">
                <div class="value"><?php echo $role_counts['student']; ?></div>
                <div class="label">Aktivitas Mahasiswa</div>
            </div>
            <div class="stat-box dosen">
                <div class="value"><?php echo $role_counts['dosen']; ?></div>
                <div class="label">Aktivitas Dosen</div>
            </div>
            <div class="stat-box admin">
                <div class="value"><?php echo $role_counts['admin']; ?></div>
                <div class="label">Aktivitas Admin</div>
            </div>
            <div class="stat-box">
                <div class="value"><?php echo count($logs); ?></div>
                <div class="label">Total Log</div>
            </div>
        </div>
        
        <form class="filters" method="GET">
            <div class="filter-group">
                <label>Aksi</label>
                <select name="action">
                    <option value="">Semua</option>
                    <?php foreach($action_types as $type): ?>
                    <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $action_filter == $type ? 'selected' : ''; ?>><?php echo ucfirst(str_replace('_', ' ', $type)); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Role</label>
                <select name="role">
                    <option value="">Semua</option>
                    <option value="student" <?php echo $role_filter == 'student' ? 'selected' : ''; ?>>Mahasiswa</option>
                    <option value="dosen" <?php echo $role_filter == 'dosen' ? 'selected' : ''; ?>>Dosen</option>
                    <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>
            <div class="filter-group">
                <label>Pengguna</label>
                <select name="user_id">
                    <option value="">Semua</option>
                    <?php 
                    $current_role = '';
                    foreach($all_users as $u): 
                        if ($current_role != $u['role']) {
                            if ($current_role != '') echo '</optgroup>';
                            $current_role = $u['role'];
                            echo '<optgroup label="' . ucfirst($current_role) . '">';
                        }
                    ?>
                    <option value="<?php echo $u['id']; ?>" <?php echo $user_filter == $u['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($u['full_name']); ?></option>
                    <?php endforeach; ?>
                    <?php if ($current_role != '') echo '</optgroup>'; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Dari</label>
                <input type="date" name="date_from" value="<?php echo $date_from; ?>">
            </div>
            <div class="filter-group">
                <label>Sampai</label>
                <input type="date" name="date_to" value="<?php echo $date_to; ?>">
            </div>
            <div class="filter-group" style="display:flex;align-items:flex-end;min-width:80px;">
                <button type="submit" class="btn btn-primary" style="width:100%;padding:9px;"><i class='bx bx-filter'></i> Filter</button>
            </div>
        </form>
        
        <form method="POST" id="deleteLogsForm">
        <div class="logs-container">
            <div class="logs-header">
                <h3><i class='bx bx-history'></i> Log Aktivitas</h3>
                <div style="display:flex;gap:10px;align-items:center;">
                    <span class="logs-count"><?php echo count($logs); ?> entri ditampilkan</span>
                    <?php if (!empty($logs)): ?>
                    <button type="button" class="btn btn-secondary" onclick="selectAll()" style="padding:6px 12px;font-size:11px;"><i class='bx bx-check-square'></i> Pilih Semua</button>
                    <button type="submit" name="delete_selected" class="btn btn-danger" onclick="return confirm('Hapus log terpilih?')" style="padding:6px 12px;font-size:11px;background:#e74a3b;color:#fff;"><i class='bx bx-trash'></i> Hapus Terpilih</button>
                    <button type="submit" name="delete_all" class="btn btn-danger" onclick="return confirm('HAPUS SEMUA LOG? Ini tidak dapat dibatalkan!')" style="padding:6px 12px;font-size:11px;background:#e74a3b;color:#fff;"><i class='bx bx-trash-alt'></i> Hapus Semua</button>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (isset($_GET['deleted'])): ?>
            <div style="padding:12px 20px;background:rgba(28,200,138,0.15);color:#1cc88a;border-bottom:1px solid var(--border-color);"><i class='bx bx-check'></i> <?php echo (int)$_GET['deleted']; ?> log berhasil dihapus</div>
            <?php endif; ?>
            <?php if (isset($_GET['cleared'])): ?>
            <div style="padding:12px 20px;background:rgba(28,200,138,0.15);color:#1cc88a;border-bottom:1px solid var(--border-color);"><i class='bx bx-check'></i> Semua log berhasil dihapus</div>
            <?php endif; ?>
            
            <?php if (empty($logs)): ?>
            <div class="empty-state">
                <i class='bx bx-list-ul'></i>
                <p>Belum ada log aktivitas</p>
                <small>Log akan muncul saat ada aktivitas login, update, dll.</small>
            </div>
            <?php else: ?>
            <div id="logsContent">
                <?php foreach($logs as $log): ?>
                <div class="log-item">
                    <input type="checkbox" name="log_ids[]" value="<?php echo $log['id']; ?>" style="width:18px;height:18px;cursor:pointer;margin-right:6px;">
                    <img class="log-avatar" src="<?php echo $log['avatar'] ?: 'https://ui-avatars.com/api/?name='.urlencode($log['full_name'] ?? 'System').'&background=4e6aff&color=fff'; ?>" alt="">
                    <div class="log-content">
                        <div>
                            <span class="log-user"><?php echo htmlspecialchars($log['full_name'] ?? 'System'); ?></span>
                            <?php if (!empty($log['role'])): ?>
                            <span class="log-role <?php echo $log['role']; ?>"><?php echo $log['role']; ?></span>
                            <?php endif; ?>
                            <span class="log-action"><?php echo str_replace('_', ' ', $log['action'] ?? '-'); ?></span>
                        </div>
                        <div class="log-desc" title="<?php echo htmlspecialchars($log['description'] ?? ''); ?>"><?php echo htmlspecialchars($log['description'] ?? '-'); ?></div>
                        <div class="log-meta">
                            <span><i class='bx bx-time'></i><?php echo date('d M Y, H:i:s', strtotime($log['created_at'])); ?></span>
                            <span><i class='bx bx-globe'></i><?php echo htmlspecialchars($log['ip_address'] ?? '-'); ?></span>
                            <?php if (!empty($log['email'])): ?>
                            <span><i class='bx bx-envelope'></i><?php echo htmlspecialchars($log['email']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        </form>
    </section>
    
    <script>
        let countdown = 10;
        let countdownInterval;
        const autoRefreshCheckbox = document.getElementById('autoRefresh');
        const refreshStatus = document.getElementById('refreshStatus');
        const refreshCountdownEl = document.getElementById('refreshCountdown');
        
        autoRefreshCheckbox.addEventListener('change', function() {
            if (this.checked) {
                refreshStatus.textContent = 'ON';
                refreshStatus.classList.remove('off');
                countdown = 10;
                updateCountdown();
                countdownInterval = setInterval(() => {
                    countdown--;
                    updateCountdown();
                    if (countdown <= 0) {
                        location.reload();
                    }
                }, 1000);
            } else {
                refreshStatus.textContent = 'OFF';
                refreshStatus.classList.add('off');
                clearInterval(countdownInterval);
                refreshCountdownEl.textContent = '';
            }
        });
        
        function updateCountdown() {
            refreshCountdownEl.textContent = countdown + 's';
        }
        
        function selectAll() {
            const checkboxes = document.querySelectorAll('input[name="log_ids[]"]');
            const allChecked = Array.from(checkboxes).every(cb => cb.checked);
            checkboxes.forEach(cb => cb.checked = !allChecked);
        }
    </script>
</body>
</html>
