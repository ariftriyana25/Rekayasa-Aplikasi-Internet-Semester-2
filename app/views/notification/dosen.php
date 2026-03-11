<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once ROOT_PATH . 'config/database2.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: /Website/login-dosen');
    exit;
}

// Only for dosen
if (isset($_SESSION['role']) && $_SESSION['role'] !== 'dosen') {
    header('Location: /Website/notifications');
    exit;
}

$db = new Database2();
$conn = $db->getConnection();

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['full_name'] ?? $_SESSION['user_name'] ?? 'Dosen';

// Get user avatar
$userQuery = $conn->prepare("SELECT avatar FROM users WHERE id = ?");
$userQuery->execute([$user_id]);
$userData = $userQuery->fetch(PDO::FETCH_ASSOC);
$user_avatar = $userData['avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($user_name).'&size=200&background=6f42c1&color=fff';

// Get theme
$themeQuery = $conn->prepare("SELECT theme FROM settings WHERE user_id = ?");
$themeQuery->execute([$user_id]);
$themeData = $themeQuery->fetch(PDO::FETCH_ASSOC);
$theme = $themeData['theme'] ?? 'light';

// Get notification count
$countQuery = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
$countQuery->execute([$user_id]);
$notification_count = $countQuery->fetch(PDO::FETCH_ASSOC)['count'];

// AI enabled
$ai_enabled = true;

// Get all notifications
$notifQuery = $conn->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 50
");
$notifQuery->execute([$user_id]);
$notifications = $notifQuery->fetchAll(PDO::FETCH_ASSOC);

// Mark all as read if requested
if (isset($_GET['mark_all_read'])) {
    $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$user_id]);
    header('Location: /Website/notifications-dosen');
    exit;
}

$page_title = 'Notifikasi';
?>
<!DOCTYPE html>
<html lang="id" class="<?php echo $theme === 'dark' ? 'dark' : ''; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi - SmartLearn Dosen</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <style>
        .notifications-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .notifications-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border);
        }
        
        .notifications-header h2 {
            font-size: 24px;
            font-weight: 700;
            color: var(--text);
        }
        
        .mark-all-btn {
            background: #6f42c1;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .mark-all-btn:hover {
            background: #5a32a3;
            transform: translateY(-2px);
        }
        
        .notification-card {
            background: var(--bg-card);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            border: 1px solid var(--border);
            transition: all 0.3s;
            cursor: pointer;
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }
        
        .notification-card:hover {
            border-color: #6f42c1;
            transform: translateX(5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .notification-card.unread {
            background: rgba(111, 66, 193, 0.05);
            border-left: 4px solid #6f42c1;
        }
        
        .notification-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            flex-shrink: 0;
        }
        
        .notification-icon.info { background: rgba(33, 150, 243, 0.1); color: #2196F3; }
        .notification-icon.success { background: rgba(76, 175, 80, 0.1); color: #4CAF50; }
        .notification-icon.warning { background: rgba(255, 152, 0, 0.1); color: #FF9800; }
        .notification-icon.error { background: rgba(244, 67, 54, 0.1); color: #F44336; }
        .notification-icon.assignment { background: rgba(156, 39, 176, 0.1); color: #9C27B0; }
        .notification-icon.course { background: rgba(0, 150, 136, 0.1); color: #009688; }
        .notification-icon.grade { background: rgba(255, 193, 7, 0.1); color: #FFC107; }
        .notification-icon.student { background: rgba(78, 115, 223, 0.1); color: #4e73df; }
        
        .notification-content {
            flex: 1;
        }
        
        .notification-content h4 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--text);
        }
        
        .notification-content p {
            font-size: 14px;
            color: var(--text-sub);
            margin-bottom: 10px;
            line-height: 1.5;
        }
        
        .notification-meta {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 12px;
            color: var(--text-sub);
        }
        
        .notification-meta span {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .notification-actions {
            display: flex;
            gap: 10px;
        }
        
        .notification-actions button {
            background: none;
            border: none;
            color: var(--text-sub);
            cursor: pointer;
            padding: 5px;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .notification-actions button:hover {
            background: var(--bg-body);
            color: #6f42c1;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }
        
        .empty-state i {
            font-size: 80px;
            color: var(--text-sub);
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            font-size: 20px;
            margin-bottom: 10px;
            color: var(--text);
        }
        
        .empty-state p {
            color: var(--text-sub);
        }
        
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }
        
        .filter-tab {
            padding: 10px 20px;
            border-radius: 10px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            color: var(--text);
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .filter-tab:hover, .filter-tab.active {
            background: #6f42c1;
            color: white;
            border-color: #6f42c1;
        }
        
        .notification-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: var(--bg-card);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            border: 1px solid var(--border);
        }
        
        .stat-card h3 {
            font-size: 28px;
            font-weight: 700;
            color: #6f42c1;
            margin-bottom: 5px;
        }
        
        .stat-card p {
            font-size: 13px;
            color: var(--text-sub);
        }
    </style>
</head>
<body class="<?php echo $theme === 'dark' ? 'dark' : ''; ?>">
    <?php include ROOT_PATH . 'includes/sidebar-dosen.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar-dosen.php'; ?>
        
        <div class="content-area">
            <div class="notifications-container">
                <div class="notifications-header">
                    <h2><i class='bx bx-bell'></i> Notifikasi Dosen</h2>
                    <div style="display: flex; gap: 10px;">
                        <?php if ($notification_count > 0): ?>
                        <a href="?mark_all_read=1" class="mark-all-btn">
                            <i class='bx bx-check-double'></i> Tandai Semua Dibaca
                        </a>
                        <?php endif; ?>
                        <?php if (count($notifications) > 0): ?>
                        <button class="mark-all-btn" style="background: #e74a3b;" onclick="deleteAllNotifications()">
                            <i class='bx bx-trash'></i> Hapus Semua
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="notification-stats">
                    <div class="stat-card">
                        <h3><?php echo count($notifications); ?></h3>
                        <p>Total Notifikasi</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $notification_count; ?></h3>
                        <p>Belum Dibaca</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo count($notifications) - $notification_count; ?></h3>
                        <p>Sudah Dibaca</p>
                    </div>
                </div>
                
                <div class="filter-tabs">
                    <button class="filter-tab active" data-filter="all">Semua</button>
                    <button class="filter-tab" data-filter="unread">Belum Dibaca</button>
                    <button class="filter-tab" data-filter="student">Mahasiswa</button>
                    <button class="filter-tab" data-filter="assignment">Tugas</button>
                    <button class="filter-tab" data-filter="course">Kursus</button>
                </div>
                
                <div class="notifications-list">
                    <?php if (empty($notifications)): ?>
                    <div class="empty-state">
                        <i class='bx bx-bell-off'></i>
                        <h3>Tidak Ada Notifikasi</h3>
                        <p>Anda belum memiliki notifikasi saat ini.</p>
                    </div>
                    <?php else: ?>
                        <?php foreach ($notifications as $notif): ?>
                        <div class="notification-card <?php echo $notif['is_read'] == 0 ? 'unread' : ''; ?>" 
                             data-id="<?php echo $notif['id']; ?>"
                             data-type="<?php echo $notif['type'] ?? 'info'; ?>"
                             data-read="<?php echo $notif['is_read']; ?>">
                            <div class="notification-icon <?php echo $notif['type'] ?? 'info'; ?>">
                                <?php
                                $iconMap = [
                                    'info' => 'bx-info-circle',
                                    'success' => 'bx-check-circle',
                                    'warning' => 'bx-error',
                                    'error' => 'bx-x-circle',
                                    'assignment' => 'bx-task',
                                    'course' => 'bx-book',
                                    'grade' => 'bx-award',
                                    'student' => 'bx-user'
                                ];
                                $icon = $iconMap[$notif['type'] ?? 'info'] ?? 'bx-bell';
                                ?>
                                <i class='bx <?php echo $icon; ?>'></i>
                            </div>
                            <div class="notification-content">
                                <h4><?php echo htmlspecialchars($notif['title']); ?></h4>
                                <p><?php echo htmlspecialchars($notif['message']); ?></p>
                                <div class="notification-meta">
                                    <span><i class='bx bx-time-five'></i> <?php echo date('d M Y, H:i', strtotime($notif['created_at'])); ?></span>
                                    <?php if ($notif['is_read'] == 0): ?>
                                    <span style="color: #6f42c1;"><i class='bx bxs-circle'></i> Baru</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="notification-actions">
                                <?php if ($notif['is_read'] == 0): ?>
                                <button onclick="markAsRead(<?php echo $notif['id']; ?>)" title="Tandai Dibaca">
                                    <i class='bx bx-check'></i>
                                </button>
                                <?php endif; ?>
                                <button onclick="deleteNotification(<?php echo $notif['id']; ?>)" title="Hapus">
                                    <i class='bx bx-trash'></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
    <script src="/Website/public/js/dashboard.js"></script>
    <script>
        // Audio untuk suara notifikasi (seperti WhatsApp)
        const notificationSound = new Audio('audio/Bubble-Chat.mp3');
        notificationSound.volume = 0.5;
        
        // Fungsi untuk memainkan suara notifikasi
        function playNotificationSound() {
            try {
                notificationSound.currentTime = 0;
                notificationSound.play().catch(err => {
                    console.log('Notification sound play failed:', err.message);
                });
            } catch (error) {
                console.log('Notification sound error:', error.message);
            }
        }
        
        // Simpan jumlah notifikasi saat ini
        let currentNotificationCount = <?php echo $notification_count; ?>;
        
        // Cek notifikasi baru setiap 30 detik
        function checkNewNotifications() {
            fetch('/Website/api/notifications.php?action=count')
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.count > currentNotificationCount) {
                        // Ada notifikasi baru!
                        playNotificationSound();
                        currentNotificationCount = data.count;
                        
                        // Update badge di sidebar jika ada
                        const badge = document.querySelector('.notification-badge');
                        if (badge) {
                            badge.textContent = data.count;
                            badge.style.display = data.count > 0 ? 'flex' : 'none';
                        }
                    }
                })
                .catch(err => console.log('Error checking notifications:', err));
        }
        
        // Jalankan pengecekan setiap 30 detik
        setInterval(checkNewNotifications, 30000);
        
        // Filter notifications
        document.querySelectorAll('.filter-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                
                const filter = this.dataset.filter;
                document.querySelectorAll('.notification-card').forEach(card => {
                    if (filter === 'all') {
                        card.style.display = 'flex';
                    } else if (filter === 'unread') {
                        card.style.display = card.dataset.read === '0' ? 'flex' : 'none';
                    } else {
                        card.style.display = card.dataset.type === filter ? 'flex' : 'none';
                    }
                });
            });
        });
        
        // Mark as read
        function markAsRead(id) {
            fetch('/Website/api/notifications.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'mark_as_read', id: id })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const card = document.querySelector(`[data-id="${id}"]`);
                    card.classList.remove('unread');
                    card.dataset.read = '1';
                    card.querySelector('.notification-actions button[title="Tandai Dibaca"]')?.remove();
                    card.querySelector('.notification-meta span[style]')?.remove();
                }
            });
        }
        
        // Delete notification
        function deleteNotification(id) {
            Swal.fire({
                title: 'Hapus Notifikasi?',
                text: 'Notifikasi akan dihapus permanen',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e74a3b',
                cancelButtonColor: '#858796',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('/Website/api/notifications.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'delete', id: id })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            document.querySelector(`[data-id="${id}"]`).remove();
                            Swal.fire('Terhapus!', 'Notifikasi berhasil dihapus.', 'success');
                        }
                    });
                }
            });
        }
        
        // Delete all notifications
        function deleteAllNotifications() {
            Swal.fire({
                title: 'Hapus Semua Notifikasi?',
                text: 'Semua notifikasi akan dihapus permanen dan tidak dapat dikembalikan!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e74a3b',
                cancelButtonColor: '#858796',
                confirmButtonText: 'Ya, Hapus Semua',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('/Website/api/notifications.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'delete_all' })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Terhapus!', `${data.deleted} notifikasi berhasil dihapus.`, 'success')
                                .then(() => location.reload());
                        }
                    });
                }
            });
        }
        
        // Click notification to mark as read
        document.querySelectorAll('.notification-card').forEach(card => {
            card.addEventListener('click', function(e) {
                if (!e.target.closest('.notification-actions')) {
                    const id = this.dataset.id;
                    if (this.dataset.read === '0') {
                        markAsRead(id);
                    }
                }
            });
        });
    </script>
</body>
</html>
