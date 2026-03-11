<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once ROOT_PATH . 'config/database2.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /Website/login');
    exit();
}

$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// Get user data
$user = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user->execute([$user_id]);
$user = $user->fetch(PDO::FETCH_ASSOC);
$user_name = $user['full_name'];
$user_avatar = $user['avatar'] ?? "https://ui-avatars.com/api/?name=".urlencode($user_name)."&background=4e73df&color=fff";
$role = $user['role'] ?? 'student';

// Get settings
$settings = $conn->prepare("SELECT * FROM settings WHERE user_id = ?");
$settings->execute([$user_id]);
$settings = $settings->fetch(PDO::FETCH_ASSOC);
$theme = $settings['theme'] ?? 'light';
$ai_enabled = $settings['ai_assistant_enabled'] ?? 1;

// Notifications
$notif = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$notif->execute([$user_id]);
$notification_count = $notif->fetchColumn() ?: 0;

// Get overall progress
$overall_query = "SELECT AVG(progress) as overall_progress,
                 COUNT(*) as total_courses,
                 SUM(CASE WHEN progress = 100 THEN 1 ELSE 0 END) as completed_courses
                 FROM user_courses
                 WHERE user_id = :user_id";
$overall_stmt = $conn->prepare($overall_query);
$overall_stmt->bindParam(':user_id', $user_id);
$overall_stmt->execute();
$overall = $overall_stmt->fetch(PDO::FETCH_ASSOC);

// Get course progress details
$course_query = "SELECT c.*, uc.progress, uc.enrolled_at,
                (SELECT COUNT(*) FROM course_lessons WHERE course_id = c.id) as total_lessons,
                (SELECT COUNT(*) FROM lesson_progress WHERE user_id = :user_id AND lesson_id IN (SELECT id FROM course_lessons WHERE course_id = c.id) AND is_completed = 1) as completed_lessons,
                u.full_name as instructor_name
                FROM courses c
                JOIN user_courses uc ON c.id = uc.course_id
                JOIN users u ON c.instructor_id = u.id
                WHERE uc.user_id = :user_id
                ORDER BY uc.progress DESC";
$course_stmt = $conn->prepare($course_query);
$course_stmt->bindParam(':user_id', $user_id);
$course_stmt->execute();
$courses = $course_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent activity (last 7 days)
$activity_query = "SELECT DATE(completed_at) as date, COUNT(*) as lessons_completed 
                   FROM lesson_progress 
                   WHERE user_id = :user_id AND is_completed = 1 AND completed_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                   GROUP BY DATE(completed_at) ORDER BY date";
$activity_stmt = $conn->prepare($activity_query);
$activity_stmt->bindParam(':user_id', $user_id);
$activity_stmt->execute();
$activity = $activity_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fill in missing days
$activity_data = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $day_name = date('D', strtotime($date));
    $found = false;
    foreach ($activity as $a) {
        if ($a['date'] === $date) {
            $activity_data[] = ['day' => $day_name, 'count' => (int)$a['lessons_completed']];
            $found = true;
            break;
        }
    }
    if (!$found) {
        $activity_data[] = ['day' => $day_name, 'count' => 0];
    }
}

// Calculate achievements
$achievements = [];
$total_lessons = 0;
$completed_lessons = 0;

foreach ($courses as $course) {
    $total_lessons += $course['total_lessons'];
    $completed_lessons += $course['completed_lessons'];
}

// Get study streak
$streak_query = "SELECT DATEDIFF(CURDATE(), MAX(completed_at)) as days_since FROM lesson_progress WHERE user_id = :user_id AND is_completed = 1";
$streak_stmt = $conn->prepare($streak_query);
$streak_stmt->bindParam(':user_id', $user_id);
$streak_stmt->execute();
$streak_data = $streak_stmt->fetch(PDO::FETCH_ASSOC);
$study_streak = ($streak_data['days_since'] !== null && $streak_data['days_since'] <= 1) ? max(1, 7 - ($streak_data['days_since'] ?? 0)) : 0;

// Get average grade
$grade_query = "SELECT AVG(s.grade) as avg_grade FROM assignment_submissions s JOIN assignments a ON s.assignment_id = a.id JOIN courses c ON a.course_id = c.id JOIN user_courses uc ON c.id = uc.course_id WHERE uc.user_id = :user_id AND s.user_id = :user_id AND s.grade IS NOT NULL";
$grade_stmt = $conn->prepare($grade_query);
$grade_stmt->bindParam(':user_id', $user_id);
$grade_stmt->execute();
$grade_data = $grade_stmt->fetch(PDO::FETCH_ASSOC);
$avg_grade = round($grade_data['avg_grade'] ?? 0);

// Achievement conditions
$achievements = [
    ['icon' => 'bx-trophy', 'title' => 'Master Learner', 'desc' => 'Selesaikan semua kursus', 'unlocked' => ($overall['overall_progress'] ?? 0) >= 100, 'color' => '#ffd700'],
    ['icon' => 'bx-medal', 'title' => 'Advanced Learner', 'desc' => 'Progress > 80%', 'unlocked' => ($overall['overall_progress'] ?? 0) >= 80, 'color' => '#c0c0c0'],
    ['icon' => 'bx-book', 'title' => 'Course Collector', 'desc' => 'Selesaikan 3 kursus', 'unlocked' => ($overall['completed_courses'] ?? 0) >= 3, 'color' => '#cd7f32'],
    ['icon' => 'bx-video', 'title' => 'Video Master', 'desc' => 'Selesaikan 20 lesson', 'unlocked' => $completed_lessons >= 20, 'color' => '#4e73df'],
    ['icon' => 'bx-trending-up', 'title' => 'Halfway There', 'desc' => 'Progress > 50%', 'unlocked' => ($overall['overall_progress'] ?? 0) >= 50, 'color' => '#1cc88a'],
    ['icon' => 'bx-star', 'title' => 'Quick Starter', 'desc' => 'Daftar kursus pertama', 'unlocked' => ($overall['total_courses'] ?? 0) >= 1, 'color' => '#f6c23e'],
    ['icon' => 'bx-time-five', 'title' => 'Consistency King', 'desc' => 'Belajar 7 hari berturut', 'unlocked' => $study_streak >= 7, 'color' => '#e74a3b'],
    ['icon' => 'bx-award', 'title' => 'Perfect Score', 'desc' => 'Nilai rata-rata > 90', 'unlocked' => $avg_grade >= 90, 'color' => '#6f42c1'],
];

// Get user settings
$settings_query = "SELECT * FROM settings WHERE user_id = :user_id";
$settings_stmt = $conn->prepare($settings_query);
$settings_stmt->bindParam(':user_id', $user_id);
$settings_stmt->execute();
$user_settings = $settings_stmt->fetch(PDO::FETCH_ASSOC);
$theme = $user_settings['theme'] ?? 'light';
$ai_enabled = $user_settings['ai_assistant_enabled'] ?? 1;

$notification_count = 0;
$notif_stmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$notif_stmt->execute([$user_id]);
$notification_count = $notif_stmt->fetchColumn();

$page_title = 'Progres Belajar';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progres Belajar - SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .progress-hero {
            background: var(--primary-gradient);
            border-radius: 20px;
            padding: 30px;
            color: white;
            margin-bottom: 30px;
            display: grid;
            grid-template-columns: 200px 1fr;
            gap: 30px;
            align-items: center;
        }
        
        .progress-circle-large {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: conic-gradient(white <?php echo ($overall['overall_progress'] ?? 0) * 3.6; ?>deg, rgba(255,255,255,0.2) 0);
            position: relative;
        }
        
        .progress-circle-inner {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: rgba(255,255,255,0.15);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(10px);
        }
        
        .progress-circle-inner .percent {
            font-size: 42px;
            font-weight: bold;
        }
        
        .progress-circle-inner .label {
            font-size: 12px;
            opacity: 0.9;
        }
        
        .hero-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }
        
        .hero-stat {
            background: rgba(255,255,255,0.15);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            backdrop-filter: blur(5px);
        }
        
        .hero-stat .value {
            font-size: 32px;
            font-weight: bold;
        }
        
        .hero-stat .label {
            font-size: 12px;
            opacity: 0.9;
        }
        
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }
        
        .card {
            background: var(--bg-card);
            border-radius: 15px;
            border: 1px solid var(--border);
            padding: 25px;
        }
        
        .card-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .card-title i {
            color: var(--primary);
        }
        
        .activity-chart {
            height: 200px;
        }
        
        .course-progress-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: var(--bg-body);
            border-radius: 12px;
            margin-bottom: 12px;
            transition: 0.3s;
        }
        
        .course-progress-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .course-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
        }
        
        .course-info {
            flex: 1;
        }
        
        .course-info h4 {
            margin: 0 0 5px 0;
            font-size: 15px;
        }
        
        .course-info p {
            margin: 0;
            font-size: 12px;
            color: var(--text-sub);
        }
        
        .course-progress-bar {
            width: 100%;
            height: 6px;
            background: var(--border);
            border-radius: 10px;
            margin-top: 8px;
            overflow: hidden;
        }
        
        .course-progress-fill {
            height: 100%;
            background: var(--primary-gradient);
            border-radius: 10px;
            transition: width 1s ease;
        }
        
        .course-percent {
            font-size: 20px;
            font-weight: bold;
            color: var(--primary);
            min-width: 50px;
            text-align: right;
        }
        
        .achievement-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }
        
        .badge-item {
            background: var(--bg-body);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            position: relative;
            opacity: 0.5;
            filter: grayscale(100%);
            transition: 0.3s;
        }
        
        .badge-item.unlocked {
            opacity: 1;
            filter: none;
        }
        
        .badge-item.unlocked:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .badge-item i {
            font-size: 40px;
            margin-bottom: 10px;
            display: block;
        }
        
        .badge-title {
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .badge-desc {
            font-size: 11px;
            color: var(--text-sub);
        }
        
        .badge-star {
            position: absolute;
            top: 10px;
            right: 10px;
            color: #ffd700;
            font-size: 18px;
        }
        
        .skill-item {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .skill-item .name {
            width: 100px;
            font-size: 14px;
            font-weight: 500;
        }
        
        .skill-bar {
            flex: 1;
            height: 10px;
            background: var(--border);
            border-radius: 10px;
            overflow: hidden;
        }
        
        .skill-fill {
            height: 100%;
            border-radius: 10px;
            transition: width 1s ease;
        }
        
        .skill-percent {
            width: 40px;
            text-align: right;
            font-weight: 600;
            font-size: 14px;
        }
        
        .recommendation-card {
            display: flex;
            gap: 15px;
            padding: 15px;
            background: var(--bg-body);
            border-radius: 12px;
            margin-bottom: 12px;
            align-items: flex-start;
        }
        
        .recommendation-card i {
            font-size: 24px;
            margin-top: 3px;
        }
        
        .btn-continue {
            padding: 8px 16px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 12px;
            cursor: pointer;
            margin-top: 10px;
        }
        
        .weekly-summary {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 10px;
            text-align: center;
        }
        
        .day-box {
            padding: 15px 10px;
            background: var(--bg-body);
            border-radius: 10px;
        }
        
        .day-box .day {
            font-size: 11px;
            color: var(--text-sub);
            margin-bottom: 5px;
        }
        
        .day-box .count {
            font-size: 20px;
            font-weight: bold;
            color: var(--primary);
        }
        
        .day-box.active {
            background: var(--primary);
            color: white;
        }
        
        .day-box.active .day,
        .day-box.active .count {
            color: white;
        }
        
        @media (max-width: 1024px) {
            .progress-hero { grid-template-columns: 1fr; text-align: center; }
            .progress-circle-large { margin: 0 auto; }
            .hero-stats { grid-template-columns: repeat(2, 1fr); }
            .grid-2 { grid-template-columns: 1fr; }
            .achievement-grid { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar.php'; ?>

    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar.php'; ?>

        <div class="content-area">
            <!-- HERO SECTION -->
            <div class="progress-hero">
                <div class="progress-circle-large">
                    <div class="progress-circle-inner">
                        <span class="percent"><?php echo round($overall['overall_progress'] ?? 0); ?>%</span>
                        <span class="label">Progress Keseluruhan</span>
                    </div>
                </div>
                <div class="hero-stats">
                    <div class="hero-stat">
                        <div class="value"><?php echo $overall['total_courses'] ?? 0; ?></div>
                        <div class="label">Kursus Diikuti</div>
                    </div>
                    <div class="hero-stat">
                        <div class="value"><?php echo $overall['completed_courses'] ?? 0; ?></div>
                        <div class="label">Kursus Selesai</div>
                    </div>
                    <div class="hero-stat">
                        <div class="value"><?php echo $completed_lessons; ?></div>
                        <div class="label">Lesson Selesai</div>
                    </div>
                    <div class="hero-stat">
                        <div class="value"><?php echo $avg_grade ?: '-'; ?></div>
                        <div class="label">Rata-rata Nilai</div>
                    </div>
                </div>
            </div>

            <!-- WEEKLY ACTIVITY & SKILLS -->
            <div class="grid-2">
                <div class="card">
                    <div class="card-title"><i class='bx bxs-bar-chart-alt-2'></i> Aktivitas Mingguan</div>
                    <div class="weekly-summary">
                        <?php foreach ($activity_data as $i => $day): 
                            $is_today = $i === count($activity_data) - 1;
                        ?>
                        <div class="day-box <?php echo $is_today ? 'active' : ''; ?>">
                            <div class="day"><?php echo $day['day']; ?></div>
                            <div class="count"><?php echo $day['count']; ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div style="margin-top: 20px;">
                        <canvas id="activityChart" style="height: 150px;"></canvas>
                    </div>
                </div>

                <div class="card">
                    <div class="card-title"><i class='bx bxs-category'></i> Skill Progress</div>
                    <?php
                    // Group courses by category
                    $categories = [];
                    foreach ($courses as $c) {
                        $cat = $c['category'] ?? 'Umum';
                        if (!isset($categories[$cat])) {
                            $categories[$cat] = ['total' => 0, 'progress' => 0, 'count' => 0];
                        }
                        $categories[$cat]['progress'] += $c['progress'];
                        $categories[$cat]['count']++;
                    }
                    
                    $colors = ['#4e73df', '#1cc88a', '#f6c23e', '#e74a3b', '#6f42c1', '#36b9cc'];
                    $ci = 0;
                    foreach ($categories as $cat => $data):
                        $avg = $data['count'] > 0 ? round($data['progress'] / $data['count']) : 0;
                    ?>
                    <div class="skill-item">
                        <div class="name"><?php echo htmlspecialchars($cat); ?></div>
                        <div class="skill-bar">
                            <div class="skill-fill" style="width: <?php echo $avg; ?>%; background: <?php echo $colors[$ci % count($colors)]; ?>;"></div>
                        </div>
                        <div class="skill-percent"><?php echo $avg; ?>%</div>
                    </div>
                    <?php $ci++; endforeach; ?>
                    
                    <?php if (empty($categories)): ?>
                    <p style="color: var(--text-sub); text-align: center;">Belum ada data skill</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- COURSE PROGRESS -->
            <div class="card" style="margin-bottom: 25px;">
                <div class="card-title"><i class='bx bxs-book-open'></i> Progress per Kursus</div>
                
                <?php if (empty($courses)): ?>
                <div style="text-align: center; padding: 40px; color: var(--text-sub);">
                    <i class='bx bxs-book' style="font-size: 60px; margin-bottom: 15px;"></i>
                    <h4>Belum Ada Kursus</h4>
                    <p>Daftar ke kursus untuk mulai belajar.</p>
                    <button class="btn-continue" onclick="window.location.href='/Website/courses'" style="margin-top: 15px;">
                        <i class='bx bxs-book-add'></i> Daftar Kursus
                    </button>
                </div>
                <?php else: ?>
                <?php foreach ($courses as $course): ?>
                <div class="course-progress-item" onclick="window.location.href='course-detail.php?id=<?php echo $course['id']; ?>'">
                    <div class="course-icon">
                        <i class='<?php echo $course['icon'] ?? 'bx bxs-book'; ?>'></i>
                    </div>
                    <div class="course-info">
                        <h4><?php echo htmlspecialchars($course['title']); ?></h4>
                        <p><?php echo $course['completed_lessons']; ?>/<?php echo $course['total_lessons']; ?> lesson • <?php echo htmlspecialchars($course['instructor_name']); ?></p>
                        <div class="course-progress-bar">
                            <div class="course-progress-fill" style="width: <?php echo $course['progress']; ?>%;"></div>
                        </div>
                    </div>
                    <div class="course-percent"><?php echo round($course['progress']); ?>%</div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- ACHIEVEMENTS -->
            <div class="card" style="margin-bottom: 25px;">
                <div class="card-title"><i class='bx bxs-badge'></i> Penghargaan (<?php echo count(array_filter($achievements, fn($a) => $a['unlocked'])); ?>/<?php echo count($achievements); ?>)</div>
                
                <div class="achievement-grid">
                    <?php foreach ($achievements as $achievement): ?>
                    <div class="badge-item <?php echo $achievement['unlocked'] ? 'unlocked' : ''; ?>">
                        <i class='bx <?php echo $achievement['icon']; ?>' style="color: <?php echo $achievement['color']; ?>;"></i>
                        <div class="badge-title"><?php echo $achievement['title']; ?></div>
                        <div class="badge-desc"><?php echo $achievement['desc']; ?></div>
                        <?php if ($achievement['unlocked']): ?>
                        <i class='bx bxs-star badge-star'></i>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- RECOMMENDATIONS -->
            <div class="card">
                <div class="card-title"><i class='bx bxs-bulb'></i> Rekomendasi Belajar</div>
                
                <?php
                // Find course with lowest progress
                $lowest_progress_course = null;
                $lowest_progress = 100;
                foreach ($courses as $course) {
                    if ($course['progress'] < $lowest_progress && $course['progress'] < 100) {
                        $lowest_progress = $course['progress'];
                        $lowest_progress_course = $course;
                    }
                }
                ?>
                
                <?php if ($lowest_progress_course): ?>
                <div class="recommendation-card">
                    <i class='bx bxs-target-lock' style="color: #e74a3b;"></i>
                    <div>
                        <h4 style="margin: 0 0 5px 0;">Fokus pada: <?php echo htmlspecialchars($lowest_progress_course['title']); ?></h4>
                        <p style="margin: 0; font-size: 14px; color: var(--text-sub);">
                            Progress hanya <?php echo round($lowest_progress_course['progress']); ?>%. Selesaikan <?php echo ($lowest_progress_course['total_lessons'] - $lowest_progress_course['completed_lessons']); ?> lesson lagi untuk menyelesaikan kursus ini.
                        </p>
                        <button class="btn-continue" onclick="window.location.href='course-detail.php?id=<?php echo $lowest_progress_course['id']; ?>'">
                            <i class='bx bxs-play-circle'></i> Lanjutkan Sekarang
                        </button>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (($overall['overall_progress'] ?? 0) < 70): ?>
                <div class="recommendation-card">
                    <i class='bx bxs-timer' style="color: #f6c23e;"></i>
                    <div>
                        <h4 style="margin: 0 0 5px 0;">Target Harian</h4>
                        <p style="margin: 0; font-size: 14px; color: var(--text-sub);">
                            Coba selesaikan 2-3 lesson per hari untuk meningkatkan progress secara konsisten dan mencapai target 70%.
                        </p>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="recommendation-card">
                    <i class='bx bxs-calendar-check' style="color: #1cc88a;"></i>
                    <div>
                        <h4 style="margin: 0 0 5px 0;">Jadwal Belajar</h4>
                        <p style="margin: 0; font-size: 14px; color: var(--text-sub);">
                            Buat jadwal belajar rutin untuk menjaga konsistensi. Belajar 30 menit sehari lebih efektif daripada 3 jam sekali seminggu.
                        </p>
                    </div>
                </div>
            </div>

            <!-- FOOTER -->
            <footer class="footer">
                <p>© <?php echo date('Y'); ?> UCIC E-Learning System. All rights reserved.</p>
            </footer>
        </div>
    </section>

    <script src="/Website/public/js/dashboard.js"></script>
    <script>
        // Activity Chart
        const ctx = document.getElementById('activityChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode(array_column($activity_data, 'day')); ?>,
                    datasets: [{
                        label: 'Lessons',
                        data: <?php echo json_encode(array_column($activity_data, 'count')); ?>,
                        borderColor: '#4e73df',
                        backgroundColor: 'rgba(78, 115, 223, 0.1)',
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: '#4e73df',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1 }
                        }
                    }
                }
            });
        }

        // Animate progress bars on load
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.course-progress-fill, .skill-fill').forEach(function(el) {
                const width = el.style.width;
                el.style.width = '0';
                setTimeout(function() {
                    el.style.width = width;
                }, 300);
            });
        });
    </script>
</body>
</html>