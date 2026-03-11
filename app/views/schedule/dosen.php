<?php
// schedule-dosen.php - Lecturer Schedule Management
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
    header('Location: /Website/login-dosen');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

$user = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user->execute([$user_id]);
$user = $user->fetch(PDO::FETCH_ASSOC);
$user_name = $user['full_name'];
$user_avatar = $user['avatar'] ?? "https://ui-avatars.com/api/?name=".urlencode($user_name)."&background=6f42c1&color=fff";

$settings = $conn->prepare("SELECT * FROM settings WHERE user_id = ?");
$settings->execute([$user_id]);
$settings = $settings->fetch(PDO::FETCH_ASSOC);
$theme = $settings['theme'] ?? 'light';
$ai_enabled = $settings['ai_assistant_enabled'] ?? 1;

$notif = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$notif->execute([$user_id]);
$notification_count = $notif->fetchColumn() ?: 0;

// Get week dates with offset
$week_offset = isset($_GET['week']) ? (int)$_GET['week'] : 0;
$week_offset = max(-5, min(5, $week_offset));

// Use DateTime for reliable date calculation
$now = new DateTime();
$today = $now->format('Y-m-d');

// Get Monday of current week
$current_day = (int)$now->format('N'); // 1=Monday, 7=Sunday
$days_to_monday = $current_day - 1;
$monday = clone $now;
$monday->modify("-{$days_to_monday} days");

// Apply week offset
if ($week_offset != 0) {
    $monday->modify("{$week_offset} weeks");
}

$sunday = clone $monday;
$sunday->modify('+6 days');

$week_start = $monday->format('Y-m-d');
$week_end = $sunday->format('Y-m-d');

// Indonesian month names
$bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$week_start_formatted = $monday->format('d') . ' ' . $bulan[(int)$monday->format('n') - 1] . ' ' . $monday->format('Y');
$week_end_formatted = $sunday->format('d') . ' ' . $bulan[(int)$sunday->format('n') - 1] . ' ' . $sunday->format('Y');

// Get schedules
$schedules_query = "SELECT s.*, c.title as course_title FROM schedules s
                    JOIN courses c ON s.course_id = c.id
                    WHERE c.instructor_id = :user_id
                    AND DATE(s.start_time) >= :week_start AND DATE(s.start_time) <= :week_end
                    ORDER BY s.start_time";
$stmt = $conn->prepare($schedules_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->bindParam(':week_start', $week_start);
$stmt->bindParam(':week_end', $week_end);
$stmt->execute();
$schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group by day
$days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$schedule_by_day = [];
foreach ($schedules as $s) {
    $day_name = $days[date('N', strtotime($s['start_time'])) - 1];
    $schedule_by_day[$day_name][] = $s;
}

// Get courses
$courses = $conn->prepare("SELECT id, title FROM courses WHERE instructor_id = ?");
$courses->execute([$user_id]);
$my_courses = $courses->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Jadwal Mengajar";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Mengajar - SmartLearn Dosen</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --primary: #6f42c1; --primary-gradient: linear-gradient(135deg, #6f42c1 0%, #d63384 100%); }
        
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .page-header h1 { font-size: 28px; }
        
        .btn-add { display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; background: var(--primary-gradient); color: white; border: none; border-radius: 12px; font-weight: 600; cursor: pointer; }
        
        .week-nav { display: flex; align-items: center; gap: 15px; margin-bottom: 25px; }
        .nav-btn { width: 40px; height: 40px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text-sub); display: flex; align-items: center; justify-content: center; cursor: pointer; }
        .week-display { font-size: 18px; font-weight: 600; }
        
        .schedule-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 10px; }
        
        .day-column { background: var(--bg-card); border-radius: 15px; border: 1px solid var(--border); min-height: 300px; }
        .day-column.today { border-color: var(--primary); box-shadow: 0 0 20px rgba(111,66,193,0.2); }
        
        .day-header { padding: 15px; text-align: center; border-bottom: 1px solid var(--border); }
        .day-column.today .day-header { background: var(--primary); color: white; border-radius: 14px 14px 0 0; }
        .day-name { font-size: 12px; font-weight: 600; text-transform: uppercase; }
        .day-number { font-size: 24px; font-weight: bold; }
        
        .day-events { padding: 10px; }
        
        .schedule-item { padding: 10px; border-radius: 10px; margin-bottom: 8px; font-size: 12px; cursor: pointer; border-left: 3px solid var(--primary); background: rgba(111,66,193,0.1); }
        .schedule-item .time { font-weight: 600; color: var(--text-main); }
        .schedule-item .title { color: var(--text-main); font-weight: 500; }
        .schedule-item .location { color: var(--text-sub); font-size: 11px; }
        
        .empty-day { text-align: center; padding: 20px; color: var(--text-sub); font-size: 12px; }
        
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; }
        .modal-box { background: var(--bg-card); border-radius: 20px; width: 90%; max-width: 500px; }
        .modal-header { padding: 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; }
        .modal-close { background: none; border: none; font-size: 24px; cursor: pointer; }
        .modal-body { padding: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; }
        .form-group input, .form-group select { width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 10px; background: var(--bg-body); color: var(--text-main); }
        .modal-footer { padding: 20px; border-top: 1px solid var(--border); display: flex; justify-content: flex-end; gap: 10px; }
        
        @media (max-width: 1024px) { .schedule-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar-dosen.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar-dosen.php'; ?>
        
        <div class="content-area">
            <div class="page-header">
                <h1>📅 Jadwal Mengajar</h1>
                <button class="btn-add" onclick="openModal()"><i class='bx bx-plus'></i> Tambah Jadwal</button>
            </div>
            
            <div class="week-nav">
                <button class="nav-btn"><i class='bx bx-chevron-left'></i></button>
                <span class="week-display"><?php echo $week_start_formatted; ?> - <?php echo $week_end_formatted; ?></span>
                <button class="nav-btn"><i class='bx bx-chevron-right'></i></button>
            </div>
            
            <div class="schedule-grid">
                <?php for ($i = 0; $i < 7; $i++):
                    $day_date = date('Y-m-d', strtotime("$week_start + $i days"));
                    $day_name = $days[$i];
                    $is_today = $day_date === $today;
                    $day_schedules = $schedule_by_day[$day_name] ?? [];
                ?>
                <div class="day-column <?php echo $is_today ? 'today' : ''; ?>">
                    <div class="day-header">
                        <div class="day-name"><?php echo $day_name; ?></div>
                        <div class="day-number"><?php echo date('d', strtotime($day_date)); ?></div>
                    </div>
                    <div class="day-events">
                        <?php if (empty($day_schedules)): ?>
                        <div class="empty-day"><i class='bx bx-calendar-x'></i><br>Tidak ada jadwal</div>
                        <?php else: ?>
                            <?php foreach ($day_schedules as $s): ?>
                            <div class="schedule-item" data-id="<?php echo $s['id']; ?>" data-location="<?php echo htmlspecialchars($s['location'] ?? ''); ?>">
                                <div class="time"><?php echo date('H:i', strtotime($s['start_time'])); ?></div>
                                <div class="title"><?php echo htmlspecialchars($s['title'] ?? $s['course_title']); ?></div>
                                <?php if (!empty($s['location'])): ?>
                                <div class="location"><i class='bx bx-map'></i> <?php echo htmlspecialchars($s['location']); ?></div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endfor; ?>
            </div>
        </div>
    </section>
    
    <div class="modal-overlay" id="addModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Tambah Jadwal</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Kursus</label>
                    <select id="schedCourse">
                        <?php foreach ($my_courses as $c): ?>
                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Judul (Opsional)</label>
                    <input type="text" id="schedTitle" placeholder="Contoh: Pertemuan 1">
                </div>
                <div class="form-group">
                    <label>Waktu Mulai</label>
                    <input type="datetime-local" id="schedStart">
                </div>
                <div class="form-group">
                    <label>Lokasi</label>
                    <input type="text" id="schedLocation" placeholder="Contoh: Ruang 301">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" onclick="closeModal()">Batal</button>
                <button class="btn-primary" onclick="saveSchedule()">Simpan</button>
            </div>
        </div>
    </div>
    
    <script src="/Website/public/js/dashboard.js"></script>
    <script>
        // Week navigation
        let currentWeekOffset = <?php echo $week_offset; ?>;
        const maxWeekOffset = 3;
        
        document.querySelectorAll('.nav-btn').forEach((btn, index) => {
            btn.addEventListener('click', function() {
                if (index === 0) {
                    if (currentWeekOffset > -3) {
                        currentWeekOffset--;
                        window.location.href = `schedule-dosen.php?week=${currentWeekOffset}`;
                    }
                } else {
                    if (currentWeekOffset < maxWeekOffset) {
                        currentWeekOffset++;
                        window.location.href = `schedule-dosen.php?week=${currentWeekOffset}`;
                    }
                }
            });
        });
        
        function openModal() { document.getElementById('addModal').classList.add('active'); }
        function closeModal() { document.getElementById('addModal').classList.remove('active'); }
        
        function saveSchedule() {
            const course_id = document.getElementById('schedCourse').value;
            const title = document.getElementById('schedTitle').value;
            const start_time = document.getElementById('schedStart').value;
            const location = document.getElementById('schedLocation').value;
            
            if (!course_id || !start_time) {
                Swal.fire('Perhatian', 'Kursus dan waktu mulai harus diisi', 'warning');
                return;
            }
            
            fetch('/Website/api/schedule-action.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'create',
                    course_id: course_id,
                    title: title,
                    start_time: start_time,
                    location: location,
                    type: 'class'
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Berhasil!', 'Jadwal berhasil ditambahkan', 'success').then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message || 'Terjadi kesalahan', 'error');
                }
            });
        }
        
        // Schedule item popup
        document.querySelectorAll('.schedule-item').forEach(item => {
            item.addEventListener('click', function() {
                const title = this.querySelector('.title').textContent;
                const time = this.querySelector('.time').textContent;
                const location = this.dataset.location || 'Tidak tersedia';
                const schedId = this.dataset.id;
                
                Swal.fire({
                    title: '',
                    html: `
                        <div style="text-align: center; padding: 20px 0;">
                            <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #6f42c1(0%, #d63384 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; animation: pulse 2s infinite;">
                                <i class='bx bx-calendar-event' style="font-size: 40px; color: white;"></i>
                            </div>
                            <h2 style="font-size: 24px; margin-bottom: 20px; color: #333;">${title}</h2>
                            <div style="display: flex; justify-content: center; gap: 30px; margin-bottom: 20px;">
                                <div style="text-align: center;">
                                    <div style="width: 50px; height: 50px; background: rgba(111,66,193,0.1); border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 8px;">
                                        <i class='bx bx-time' style="font-size: 24px; color: #6f42c1;"></i>
                                    </div>
                                    <div style="font-size: 14px; color: #666;">Waktu</div>
                                    <div style="font-size: 18px; font-weight: bold; color: #333;">${time}</div>
                                </div>
                                <div style="text-align: center;">
                                    <div style="width: 50px; height: 50px; background: rgba(28,200,138,0.1); border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 8px;">
                                        <i class='bx bx-map' style="font-size: 24px; color: #1cc88a;"></i>
                                    </div>
                                    <div style="font-size: 14px; color: #666;">Lokasi</div>
                                    <div style="font-size: 18px; font-weight: bold; color: #333;">${location}</div>
                                </div>
                            </div>
                        </div>
                    `,
                    showCloseButton: true,
                    showCancelButton: true,
                    confirmButtonColor: '#6f42c1',
                    cancelButtonColor: '#e74a3b',
                    confirmButtonText: '<i class="bx bx-check"></i> Tutup',
                    cancelButtonText: '<i class="bx bx-trash"></i> Hapus'
                }).then((result) => {
                    if (result.dismiss === Swal.DismissReason.cancel && schedId) {
                        deleteSchedule(schedId);
                    }
                });
            });
        });
        
        function deleteSchedule(id) {
            Swal.fire({
                title: 'Hapus Jadwal?',
                text: 'Jadwal akan dihapus permanen',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e74a3b',
                confirmButtonText: 'Ya, Hapus'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('/Website/api/schedule-action.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'delete', schedule_id: id })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Terhapus!', 'Jadwal berhasil dihapus', 'success').then(() => location.reload());
                        }
                    });
                }
            });
        }
        
        document.getElementById('addModal').addEventListener('click', e => { if (e.target === e.currentTarget) closeModal(); });
    </script>
</body>
</html>