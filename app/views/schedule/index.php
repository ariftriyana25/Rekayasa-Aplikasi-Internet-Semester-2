<?php
// schedule.php - Student Schedule Page
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id'])) {
    header('Location: /Website/login');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// User data
$user = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user->execute([$user_id]);
$user = $user->fetch(PDO::FETCH_ASSOC);
$user_name = $user['full_name'];
$user_avatar = $user['avatar'] ?? "https://ui-avatars.com/api/?name=".urlencode($user_name)."&background=4e73df&color=fff";
$role = $user['role'];

// Settings
$settings = $conn->prepare("SELECT * FROM settings WHERE user_id = ?");
$settings->execute([$user_id]);
$settings = $settings->fetch(PDO::FETCH_ASSOC);
$theme = $settings['theme'] ?? 'light';
$ai_enabled = $settings['ai_assistant_enabled'] ?? 1;

// Notifications
$notif = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$notif->execute([$user_id]);
$notification_count = $notif->fetchColumn() ?: 0;

// Get today's date range
$week_offset = isset($_GET['week']) ? (int)$_GET['week'] : 0;
// Limit to ±5 weeks (past and future)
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

// Get schedules for enrolled courses
$schedules_query = "SELECT s.*, c.title as course_title, c.icon as course_icon, u.full_name as instructor_name
                    FROM schedules s
                    JOIN courses c ON s.course_id = c.id
                    JOIN user_courses uc ON s.course_id = uc.course_id
                    JOIN users u ON c.instructor_id = u.id
                    WHERE uc.user_id = :user_id
                    AND DATE(s.start_time) >= :week_start AND DATE(s.start_time) <= :week_end
                    ORDER BY s.start_time ASC";
$stmt = $conn->prepare($schedules_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->bindParam(':week_start', $week_start);
$stmt->bindParam(':week_end', $week_end);
$stmt->execute();
$schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group by day
$schedule_by_day = [];
$days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
foreach ($schedules as $s) {
    $day_name = $days[date('N', strtotime($s['start_time'])) - 1];
    $schedule_by_day[$day_name][] = $s;
}

// Get upcoming assignments
$upcoming_query = "SELECT a.*, c.title as course_title
                   FROM assignments a
                   JOIN user_courses uc ON a.course_id = uc.course_id
                   JOIN courses c ON a.course_id = c.id
                   WHERE uc.user_id = :user_id 
                   AND a.deadline >= NOW()
                   AND NOT EXISTS (SELECT 1 FROM assignment_submissions WHERE assignment_id = a.id AND user_id = :user_id)
                   ORDER BY a.deadline ASC
                   LIMIT 5";
$stmt = $conn->prepare($upcoming_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$upcoming_assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Jadwal";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal - SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <style>
        .schedule-content {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 25px;
        }
        
        .page-header {
            margin-bottom: 30px;
        }
        
        .page-header h1 {
            font-size: 28px;
            margin-bottom: 5px;
        }
        
        .page-header p {
            color: var(--text-sub);
        }
        
        .week-navigation {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .nav-btn {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: var(--bg-card);
            color: var(--text-sub);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: 0.3s;
        }
        
        .nav-btn:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .week-display {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-main);
        }
        
        .today-btn {
            padding: 8px 20px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            cursor: pointer;
            transition: 0.3s;
        }
        
        .today-btn:hover {
            background: #3d5fc4;
        }
        
        .schedule-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 10px;
        }
        
        .day-column {
            background: var(--bg-card);
            border-radius: 15px;
            border: 1px solid var(--border);
            overflow: hidden;
            min-height: 300px;
        }
        
        .day-column.today {
            border-color: var(--primary);
            box-shadow: 0 0 20px rgba(78, 115, 223, 0.2);
        }
        
        .day-header {
            padding: 15px;
            text-align: center;
            border-bottom: 1px solid var(--border);
            background: var(--bg-body);
        }
        
        .day-column.today .day-header {
            background: var(--primary);
            color: white;
        }
        
        .day-name {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            color: var(--text-sub);
        }
        
        .day-column.today .day-name {
            color: rgba(255,255,255,0.9);
        }
        
        .day-number {
            font-size: 24px;
            font-weight: bold;
            color: var(--text-main);
        }
        
        .day-column.today .day-number {
            color: white;
        }
        
        .day-events {
            padding: 10px;
        }
        
        .schedule-item {
            padding: 10px;
            border-radius: 10px;
            margin-bottom: 8px;
            font-size: 12px;
            cursor: pointer;
            transition: 0.3s;
        }
        
        .schedule-item:hover {
            transform: translateY(-2px);
        }
        
        .schedule-item.class {
            background: rgba(28, 200, 138, 0.15);
            border-left: 3px solid #1cc88a;
        }
        
        .schedule-item.exam {
            background: rgba(231, 74, 59, 0.15);
            border-left: 3px solid #e74a3b;
        }
        
        .schedule-item.meeting {
            background: rgba(78, 115, 223, 0.15);
            border-left: 3px solid #4e73df;
        }
        
        .schedule-item .time {
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 3px;
        }
        
        .schedule-item .title {
            color: var(--text-main);
            font-weight: 500;
        }
        
        .schedule-item .location {
            color: var(--text-sub);
            font-size: 11px;
            margin-top: 3px;
        }
        
        .sidebar-card {
            background: var(--bg-card);
            border-radius: 15px;
            border: 1px solid var(--border);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .sidebar-card h3 {
            font-size: 16px;
            margin-bottom: 15px;
            color: var(--text-main);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .sidebar-card h3 i {
            color: var(--primary);
        }
        
        .upcoming-item {
            display: flex;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid var(--border);
        }
        
        .upcoming-item:last-child {
            border-bottom: none;
        }
        
        .upcoming-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: rgba(246, 194, 62, 0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #f6c23e;
            font-size: 18px;
        }
        
        .upcoming-info h4 {
            font-size: 14px;
            color: var(--text-main);
            margin-bottom: 3px;
        }
        
        .upcoming-info p {
            font-size: 12px;
            color: var(--text-sub);
        }
        
        .legend {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: var(--text-sub);
        }
        
        .legend-dot {
            width: 12px;
            height: 12px;
            border-radius: 3px;
        }
        
        .legend-dot.class { background: #1cc88a; }
        .legend-dot.exam { background: #e74a3b; }
        .legend-dot.meeting { background: #4e73df; }
        
        .empty-day {
            text-align: center;
            padding: 20px;
            color: var(--text-sub);
            font-size: 12px;
        }
        
        .empty-day i {
            font-size: 24px;
            margin-bottom: 5px;
            display: block;
            opacity: 0.5;
        }
        
        @media (max-width: 1200px) {
            .schedule-content {
                grid-template-columns: 1fr;
            }
            
            .schedule-grid {
                grid-template-columns: 1fr;
            }
            
            .day-column {
                min-height: auto;
            }
        }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar.php'; ?>
        
        <div class="content-area">
            <div class="page-header">
                <h1>📅 Jadwal Minggu Ini</h1>
                <p>Kelola waktu belajar Anda dengan efektif</p>
            </div>
            
            <div class="week-navigation">
                <button class="nav-btn"><i class='bx bx-chevron-left'></i></button>
                <span class="week-display"><?php echo $week_start_formatted; ?> - <?php echo $week_end_formatted; ?></span>
                <button class="nav-btn"><i class='bx bx-chevron-right'></i></button>
                <button class="today-btn">Hari Ini</button>
            </div>
            
            <div class="legend">
                <div class="legend-item"><div class="legend-dot class"></div> Kelas</div>
                <div class="legend-item"><div class="legend-dot exam"></div> Ujian</div>
                <div class="legend-item"><div class="legend-dot meeting"></div> Meeting</div>
            </div>
            
            <div class="schedule-content">
                <div class="schedule-grid">
                    <?php 
                    for ($i = 0; $i < 7; $i++):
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
                            <div class="empty-day">
                                <i class='bx bx-calendar-x'></i>
                                Tidak ada jadwal
                            </div>
                            <?php else: ?>
                                <?php foreach ($day_schedules as $schedule): ?>
                                <div class="schedule-item <?php echo $schedule['type'] ?? 'class'; ?>">
                                    <div class="time"><?php echo date('H:i', strtotime($schedule['start_time'])); ?></div>
                                    <div class="title"><?php echo htmlspecialchars($schedule['title'] ?? $schedule['course_title']); ?></div>
                                    <?php if ($schedule['location']): ?>
                                    <div class="location"><i class='bx bx-map'></i> <?php echo htmlspecialchars($schedule['location']); ?></div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>
                
                <!-- Sidebar -->
                <div>
                    <div class="sidebar-card">
                        <h3><i class='bx bx-task'></i> Tugas Mendatang</h3>
                        <?php if (empty($upcoming_assignments)): ?>
                        <p style="color: var(--text-sub); font-size: 13px;">Tidak ada tugas yang harus dikerjakan 🎉</p>
                        <?php else: ?>
                            <?php foreach ($upcoming_assignments as $assign): ?>
                            <div class="upcoming-item">
                                <div class="upcoming-icon"><i class='bx bxs-file'></i></div>
                                <div class="upcoming-info">
                                    <h4><?php echo htmlspecialchars($assign['title']); ?></h4>
                                    <p><?php echo htmlspecialchars($assign['course_title']); ?></p>
                                    <p style="color: <?php echo strtotime($assign['deadline']) < strtotime('+3 days') ? '#e74a3b' : 'var(--text-sub)'; ?>">
                                        Deadline: <?php echo date('d M, H:i', strtotime($assign['deadline'])); ?>
                                    </p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <div class="sidebar-card">
                        <h3><i class='bx bx-info-circle'></i> Tips Belajar</h3>
                        <ul style="font-size: 13px; color: var(--text-sub); padding-left: 20px; line-height: 1.8;">
                            <li>Rencanakan waktu belajar Anda</li>
                            <li>Istirahat setiap 25-30 menit</li>
                            <li>Kerjakan tugas lebih awal</li>
                            <li>Gabung study group untuk diskusi</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <script src="/Website/public/js/dashboard.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Week navigation - get current offset from URL or PHP
        let currentWeekOffset = <?php echo $week_offset; ?>;
        const maxWeekOffset = 3; // Max ±3 weeks
        
        document.querySelectorAll('.nav-btn').forEach((btn, index) => {
            btn.addEventListener('click', function() {
                if (index === 0) {
                    // Previous week
                    if (currentWeekOffset > -3) {
                        currentWeekOffset--;
                        navigateWeek();
                    }
                } else {
                    // Next week
                    if (currentWeekOffset < maxWeekOffset) {
                        currentWeekOffset++;
                        navigateWeek();
                    }
                }
            });
        });
        
        document.querySelector('.today-btn').addEventListener('click', function() {
            currentWeekOffset = 0;
            navigateWeek();
        });
        
        function navigateWeek() {
            window.location.href = `schedule.php?week=${currentWeekOffset}`;
        }
        
        // Schedule item popup
        document.querySelectorAll('.schedule-item').forEach(item => {
            item.addEventListener('click', function() {
                const title = this.querySelector('.title').textContent;
                const time = this.querySelector('.time').textContent;
                const location = this.querySelector('.location')?.textContent || 'Tidak tersedia';
                const type = this.classList.contains('exam') ? 'Ujian' : 
                            this.classList.contains('meeting') ? 'Meeting' : 'Kelas';
                
                const typeColors = {
                    'Kelas': '#1cc88a',
                    'Ujian': '#e74a3b',
                    'Meeting': '#4e73df'
                };
                
                Swal.fire({
                    title: '',
                    html: `
                        <div style="text-align: center; padding: 20px 0;">
                            <div style="width: 80px; height: 80px; background: linear-gradient(135deg, ${typeColors[type]} 0%, #4e73df 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                                <i class='bx bx-calendar-event' style="font-size: 40px; color: white;"></i>
                            </div>
                            <h2 style="font-size: 22px; margin-bottom: 5px; color: #333;">${title}</h2>
                            <span style="display: inline-block; padding: 4px 12px; background: ${typeColors[type]}20; color: ${typeColors[type]}; border-radius: 15px; font-size: 12px; font-weight: 600; margin-bottom: 20px;">${type}</span>
                            <div style="display: flex; justify-content: center; gap: 30px;">
                                <div style="text-align: center;">
                                    <div style="width: 50px; height: 50px; background: rgba(78,115,223,0.1); border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 8px;">
                                        <i class='bx bx-time' style="font-size: 24px; color: #4e73df;"></i>
                                    </div>
                                    <div style="font-size: 13px; color: #666;">Waktu</div>
                                    <div style="font-size: 16px; font-weight: bold; color: #333;">${time}</div>
                                </div>
                                <div style="text-align: center;">
                                    <div style="width: 50px; height: 50px; background: rgba(28,200,138,0.1); border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 8px;">
                                        <i class='bx bx-map' style="font-size: 24px; color: #1cc88a;"></i>
                                    </div>
                                    <div style="font-size: 13px; color: #666;">Lokasi</div>
                                    <div style="font-size: 16px; font-weight: bold; color: #333;">${location}</div>
                                </div>
                            </div>
                        </div>
                    `,
                    showCloseButton: true,
                    confirmButtonColor: '#4e73df',
                    confirmButtonText: '<i class="bx bx-check"></i> Tutup'
                });
            });
        });
    </script>
</body>
</html>