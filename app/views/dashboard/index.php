<?php
// website/dashboard.php - MAHASISWA DASHBOARD
// INTEGRATED SYSTEM: REALTIME SYNC WITH DOSEN
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Cek login dan role
if (!isset($_SESSION['user_id'])) {
    header('Location: /Website/login');
    exit();
}

// Jika dosen, redirect ke dashboard dosen
if (isset($_SESSION['role']) && $_SESSION['role'] === 'dosen') {
    header('Location: /Website/dashboard-dosen');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
$db = new Database2();
$conn = $db->getConnection();

$user_id = $_SESSION['user_id'];

// Get User Data
$user_query = "SELECT * FROM users WHERE id = :id";
$stmt = $conn->prepare($user_query);
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header('Location: /Website/login');
    exit();
}

$user_name = $user['full_name'];
$user_avatar = $user['avatar'] ?? "https://ui-avatars.com/api/?name=".urlencode($user_name)."&background=4e73df&color=fff";
$role = $user['role'];

// Get User Settings
$settings_query = "SELECT * FROM settings WHERE user_id = :user_id";
$stmt = $conn->prepare($settings_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

$theme = $settings['theme'] ?? 'light';
$ai_enabled = $settings['ai_assistant_enabled'] ?? 1;
$notification_enabled = $settings['notifications_enabled'] ?? 1;

// 1. Get Enrolled Courses Stats
try {
    $courses_query = "SELECT c.*, uc.progress, u.full_name as instructor_name 
                      FROM user_courses uc 
                      JOIN courses c ON uc.course_id = c.id 
                      JOIN users u ON c.instructor_id = u.id
                      WHERE uc.user_id = :user_id 
                      ORDER BY uc.enrolled_at DESC LIMIT 3";
    $stmt = $conn->prepare($courses_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $my_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $my_courses = [];
}

try {
    $total_courses_query = "SELECT COUNT(*) FROM user_courses WHERE user_id = :user_id";
    $stmt = $conn->prepare($total_courses_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $total_courses = $stmt->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $total_courses = 0;
}

// 2. Get Pending Assignments (REALTIME from Dosen)
try {
    $assignments_query = "SELECT a.*, c.title as course_title, u.full_name as instructor_name,
                          (SELECT COUNT(*) FROM assignment_submissions WHERE assignment_id = a.id AND user_id = :user_id) as submitted
                          FROM assignments a
                          JOIN user_courses uc ON a.course_id = uc.course_id
                          JOIN courses c ON a.course_id = c.id
                          JOIN users u ON c.instructor_id = u.id
                          WHERE uc.user_id = :user_id
                          AND a.deadline >= NOW()
                          AND a.is_published = 1
                          HAVING submitted = 0
                          ORDER BY a.deadline ASC LIMIT 5";
    $stmt = $conn->prepare($assignments_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $upcoming_assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $upcoming_assignments = [];
}

try {
    $total_pending_query = "SELECT COUNT(*) FROM assignments a
                            JOIN user_courses uc ON a.course_id = uc.course_id
                            WHERE uc.user_id = :user_id
                            AND a.deadline >= NOW()
                            AND a.is_published = 1
                            AND NOT EXISTS (SELECT 1 FROM assignment_submissions s WHERE s.assignment_id = a.id AND s.user_id = :user_id)";
    $stmt = $conn->prepare($total_pending_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $total_pending = $stmt->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $total_pending = 0;
}

// 3. Get Today's Schedule (from user's enrolled courses + personal schedules)
try {
    $today = date('Y-m-d');
    $schedule_query = "SELECT s.*, c.title as course_title 
                       FROM schedules s
                       LEFT JOIN courses c ON s.course_id = c.id
                       WHERE (s.user_id = :user_id 
                              OR s.course_id IN (SELECT course_id FROM user_courses WHERE user_id = :user_id2))
                       AND DATE(s.start_time) = :today 
                       ORDER BY s.start_time ASC LIMIT 5";
    $stmt = $conn->prepare($schedule_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':user_id2', $user_id);
    $stmt->bindParam(':today', $today);
    $stmt->execute();
    $today_schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $today_schedules = [];
}

// 4. Get Learning Statistics (Progress)
try {
    $avg_progress_query = "SELECT AVG(progress) FROM user_courses WHERE user_id = :user_id";
    $stmt = $conn->prepare($avg_progress_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $avg_progress = round($stmt->fetchColumn() ?: 0);
} catch (PDOException $e) {
    $avg_progress = 0;
}

// 5. Get Recent Materials (Uploaded by Dosen)
try {
    $materials_query = "SELECT m.*, c.title as course_title, u.full_name as uploader_name
                        FROM materials m
                        JOIN user_courses uc ON m.course_id = uc.course_id
                        JOIN courses c ON m.course_id = c.id
                        JOIN users u ON m.uploaded_by = u.id
                        WHERE uc.user_id = :user_id
                        ORDER BY m.created_at DESC LIMIT 3";
    $stmt = $conn->prepare($materials_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $recent_materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recent_materials = [];
}

// 6. Get Notifications Count
try {
    $notif_query = "SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0";
    $stmt = $conn->prepare($notif_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $notification_count = $stmt->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $notification_count = 0;
}

// 7. Get Recent Grades (From Dosen Grading)
try {
    $grades_query = "SELECT s.*, a.title as assignment_title, c.title as course_title
                     FROM assignment_submissions s
                     JOIN assignments a ON s.assignment_id = a.id
                     JOIN courses c ON a.course_id = c.id
                     WHERE s.user_id = :user_id AND s.grade IS NOT NULL
                     ORDER BY s.graded_at DESC LIMIT 3";
    $stmt = $conn->prepare($grades_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $recent_grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recent_grades = [];
}

// 8. Calculate Statistics
try {
    $stats_query = "SELECT 
                    (SELECT AVG(grade) FROM assignment_submissions WHERE user_id = :user_id AND grade IS NOT NULL) as avg_grade,
                    (SELECT COUNT(*) FROM assignment_submissions WHERE user_id = :user_id AND status = 'graded') as graded_count,
                    (SELECT COUNT(*) FROM lesson_progress WHERE user_id = :user_id AND is_completed = 1) as lessons_completed";
    $stmt = $conn->prepare($stats_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    $avg_grade = round($stats['avg_grade'] ?? 0, 1);
    $graded_count = $stats['graded_count'] ?? 0;
    $lessons_completed = $stats['lessons_completed'] ?? 0;
} catch (PDOException $e) {
    $avg_grade = 0;
    $graded_count = 0;
    $lessons_completed = 0;
}

$page_title = "Dashboard";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Mahasiswa - SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link rel="shortcut icon" href="/Website/public/img/UCIC L.png" type="image/png">
    
    <!-- CSS Libraries -->
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    
    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        /* MAHASISWA GRADIENT: Biru → Cyan */
        :root {
            --primary: #4e73df;
            --primary-gradient: linear-gradient(135deg, #4e73df 0%, #1cc88a 100%);
            --accent: #36b9cc;
        }
        
        .welcome-banner {
            background: var(--primary-gradient);
            border-radius: 20px;
            padding: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            color: white;
            overflow: hidden;
            position: relative;
        }
        
        .welcome-banner::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: float 6s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(5deg); }
        }
        
        .welcome-text {
            position: relative;
            z-index: 1;
            flex: 1;
        }
        
        .welcome-text h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .welcome-text p {
            opacity: 0.9;
            margin-bottom: 15px;
        }
        
        .welcome-img {
            position: relative;
            z-index: 1;
        }
        
        .welcome-img img {
            height: 180px;
            object-fit: contain;
            filter: drop-shadow(0 10px 20px rgba(0,0,0,0.2));
        }
        
        .stats-badges {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .badge {
            background: rgba(255,255,255,0.2);
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 6px;
            backdrop-filter: blur(10px);
        }
        
        .badge.warning {
            background: rgba(246, 194, 62, 0.3);
        }
        
        .badge.success {
            background: rgba(28, 200, 138, 0.3);
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .section-header h3 {
            font-size: 18px;
            color: var(--text-main);
        }
        
        .section-header a {
            color: var(--primary);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: 0.3s;
        }
        
        .section-header a:hover {
            text-decoration: underline;
        }
        
        .course-card-horizontal {
            background: var(--bg-card);
            border-radius: 15px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
            border: 1px solid var(--border);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .course-card-horizontal:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 20px rgba(78, 115, 223, 0.15);
            border-color: var(--primary);
        }
        
        .course-icon {
            width: 50px;
            height: 50px;
            background: var(--primary-gradient);
            border-radius: 12px;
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
            font-size: 16px;
            margin-bottom: 5px;
            color: var(--text-main);
        }
        
        .course-info .instructor {
            font-size: 12px;
            color: var(--text-sub);
            margin-bottom: 10px;
        }
        
        .progress-bar-sm {
            height: 6px;
            background: var(--bg-body);
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 5px;
        }
        
        .progress-fill {
            height: 100%;
            background: var(--primary-gradient);
            border-radius: 10px;
            transition: width 0.5s ease;
        }
        
        .progress-text {
            font-size: 11px;
            color: var(--text-sub);
        }
        
        .btn-icon {
            background: none;
            border: none;
            color: var(--text-sub);
            cursor: pointer;
            font-size: 20px;
            transition: 0.3s;
        }
        
        .btn-icon:hover {
            color: var(--primary);
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: var(--text-sub);
        }
        
        .empty-state i {
            font-size: 50px;
            margin-bottom: 15px;
            color: var(--border);
        }
        
        .card {
            background: var(--bg-card);
            border-radius: 20px;
            padding: 20px;
            border: 1px solid var(--border);
            margin-bottom: 20px;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .card-header h3 {
            font-size: 16px;
            color: var(--text-main);
        }
        
        .card-header a {
            color: var(--primary);
            text-decoration: none;
            font-size: 18px;
            transition: 0.3s;
        }
        
        .card-header a:hover {
            transform: scale(1.1);
        }
        
        .schedule-list {
            max-height: 300px;
            overflow-y: auto;
        }
        
        .schedule-item {
            display: flex;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid var(--border);
        }
        
        .schedule-item:last-child {
            border-bottom: none;
        }
        
        .schedule-item .time {
            display: flex;
            flex-direction: column;
            align-items: center;
            min-width: 60px;
        }
        
        .schedule-item .time span {
            font-size: 12px;
            color: var(--text-sub);
        }
        
        .schedule-item .line {
            width: 2px;
            height: 20px;
            background: var(--primary);
            margin: 5px 0;
        }
        
        .schedule-item .detail h4 {
            font-size: 14px;
            margin-bottom: 5px;
            color: var(--text-main);
        }
        
        .schedule-item .detail p {
            font-size: 12px;
            color: var(--text-sub);
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .empty-schedule {
            text-align: center;
            padding: 30px;
            color: var(--text-sub);
        }
        
        .empty-schedule i {
            font-size: 40px;
            margin-bottom: 10px;
            color: var(--border);
        }
        
        .assignment-item-sm {
            display: flex;
            gap: 12px;
            padding: 12px;
            background: var(--bg-body);
            border-radius: 12px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: 0.3s;
        }
        
        .assignment-item-sm:hover {
            background: var(--border);
        }
        
        .assign-icon {
            width: 40px;
            height: 40px;
            background: var(--primary-gradient);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        
        .assign-info h4 {
            font-size: 14px;
            margin-bottom: 3px;
            color: var(--text-main);
        }
        
        .assign-info p {
            font-size: 12px;
            color: var(--text-sub);
        }
        
        .deadline {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11px;
            padding: 3px 8px;
            background: rgba(246, 194, 62, 0.2);
            color: #f6c23e;
            border-radius: 15px;
            margin-top: 5px;
        }
        
        .materials-list {
            max-height: 250px;
            overflow-y: auto;
        }
        
        .material-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            background: var(--bg-body);
            border-radius: 12px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: 0.3s;
        }
        
        .material-item:hover {
            background: var(--border);
        }
        
        .file-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
        }
        
        .file-icon.pdf {
            background: #e74a3b;
        }
        
        .file-icon.doc, .file-icon.docx {
            background: #4e73df;
        }
        
        .file-icon.ppt, .file-icon.pptx {
            background: #f6c23e;
        }
        
        .material-info h4 {
            font-size: 14px;
            margin-bottom: 3px;
            color: var(--text-main);
        }
        
        .material-info p {
            font-size: 12px;
            color: var(--text-sub);
        }
        
        .date {
            font-size: 11px;
            color: var(--text-sub);
            margin-left: auto;
        }
        
        .empty-state-sm {
            text-align: center;
            padding: 20px;
            color: var(--text-sub);
            font-size: 14px;
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .welcome-img {
                display: none;
            }
        }
        
        @media (max-width: 768px) {
            .welcome-banner {
                padding: 20px;
            }
            
            .welcome-text h1 {
                font-size: 22px;
            }
            
            .stats-badges {
                flex-direction: column;
            }
        }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    
    <!-- SIDEBAR include -->
    <?php include ROOT_PATH . 'includes/sidebar.php'; ?>

    <!-- MAIN CONTENT -->
    <section class="main-section">
        <!-- HEADER include -->
        <?php include ROOT_PATH . 'includes/navbar.php'; ?>

        <div class="content-area">
            <!-- Welcome Banner -->
            <div class="welcome-banner">
                <div class="welcome-text">
                    <h1>Halo, <?php echo htmlspecialchars($user_name); ?>! 👋</h1>
                    <p>Siap untuk melanjutkan pembelajaran hari ini? Anda memiliki <?php echo $total_pending; ?> tugas yang harus diselesaikan.</p>
                    <div class="stats-badges">
                        <div class="badge">
                            <i class='bx bxs-book-open'></i> <?php echo $total_courses; ?> Kursus
                        </div>
                        <div class="badge warning">
                            <i class='bx bxs-time'></i> <?php echo $total_pending; ?> Tugas Pending
                        </div>
                        <div class="badge success">
                            <i class='bx bxs-chart'></i> <?php echo $avg_progress; ?>% Progres
                        </div>
                    </div>
                </div>
                <div class="welcome-img">
                    <img src="/Website/public/images/Baca.png" alt="Learning" onerror="this.style.display='none'">
                </div>
            </div>

            <!-- Dashboard Grid -->
            <div class="dashboard-grid">
                <!-- Left Column -->
                <div class="grid-left">
                    <!-- My Courses Section -->
                    <div class="section-header">
                        <h3>Kursus Saya</h3>
                        <a href="/Website/courses">Lihat Semua</a>
                    </div>
                    
                    <div class="cards-container">
                        <?php if (empty($my_courses)): ?>
                        <div class="empty-state">
                            <i class='bx bxs-graduation'></i>
                            <p>Anda belum mengikuti kursus apapun.</p>
                            <a href="/Website/courses" class="btn-primary">Cari Kursus</a>
                        </div>
                        <?php else: ?>
                            <?php foreach ($my_courses as $course): ?>
                            <div class="course-card-horizontal" onclick="window.location.href='course-detail.php?id=<?php echo $course['id']; ?>'">
                                <div class="course-icon">
                                    <i class='<?php echo $course['icon'] ?? 'bx bxs-book'; ?>'></i>
                                </div>
                                <div class="course-info">
                                    <h4><?php echo htmlspecialchars($course['title']); ?></h4>
                                    <p class="instructor"><?php echo htmlspecialchars($course['instructor_name']); ?></p>
                                    <div class="progress-bar-sm">
                                        <div class="progress-fill" style="width: <?php echo $course['progress']; ?>%"></div>
                                    </div>
                                    <span class="progress-text"><?php echo $course['progress']; ?>% Selesai</span>
                                </div>
                                <button class="btn-icon"><i class='bx bx-chevron-right'></i></button>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Recent Materials -->
                    <div class="section-header" style="margin-top: 30px;">
                        <h3>Materi Ajar Terbaru</h3>
                        <a href="/Website/materials">Lihat Semua</a>
                    </div>
                    
                    <div class="materials-list">
                        <?php if (empty($recent_materials)): ?>
                        <div class="empty-state-sm">Belum ada materi terbaru dari dosen.</div>
                        <?php else: ?>
                            <?php foreach ($recent_materials as $material): ?>
                            <div class="material-item" onclick="window.location.href='/Website/materials'">
                                <div class="file-icon <?php echo strtolower($material['file_type'] ?? 'pdf'); ?>">
                                    <i class='bx bxs-file-<?php echo ($material['file_type'] == 'PDF') ? 'pdf' : 'doc'; ?>'></i>
                                </div>
                                <div class="material-info">
                                    <h4><?php echo htmlspecialchars($material['title']); ?></h4>
                                    <p><?php echo htmlspecialchars($material['course_title']); ?> • <?php echo htmlspecialchars($material['uploader_name']); ?></p>
                                </div>
                                <span class="date"><?php echo date('d M', strtotime($material['created_at'])); ?></span>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="grid-right">
                    <!-- Today's Schedule -->
                    <div class="card schedule-card">
                        <div class="card-header">
                            <h3>Jadwal Hari Ini</h3>
                            <a href="/Website/schedule"><i class='bx bx-plus'></i></a>
                        </div>
                        <div class="schedule-list">
                            <?php if (empty($today_schedules)): ?>
                            <div class="empty-schedule">
                                <i class='bx bx-calendar-check'></i>
                                <p>Tidak ada jadwal untuk hari ini.</p>
                            </div>
                            <?php else: ?>
                                <?php foreach ($today_schedules as $schedule): ?>
                                <div class="schedule-item <?php echo $schedule['type'] ?? 'class'; ?>">
                                    <div class="time">
                                        <span><?php echo date('H:i', strtotime($schedule['start_time'])); ?></span>
                                        <div class="line"></div>
                                        <span><?php echo date('H:i', strtotime($schedule['end_time'])); ?></span>
                                    </div>
                                    <div class="detail">
                                        <h4><?php echo htmlspecialchars($schedule['title']); ?></h4>
                                        <p><i class='bx bx-map'></i> <?php echo htmlspecialchars($schedule['location'] ?? 'Online'); ?></p>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Upcoming Assignments -->
                    <div class="card assignments-card">
                        <div class="card-header">
                            <h3>Tugas Mendatang</h3>
                            <a href="/Website/assignments">Lihat Semua</a>
                        </div>
                        <div class="assignments-list">
                            <?php if (empty($upcoming_assignments)): ?>
                            <div class="empty-state-sm">Tidak ada tugas yang harus dikumpulkan segera.</div>
                            <?php else: ?>
                                <?php foreach ($upcoming_assignments as $assignment): ?>
                                <div class="assignment-item-sm" onclick="window.location.href='assignments.php?id=<?php echo $assignment['id']; ?>'">
                                    <div class="assign-icon">
                                        <i class='bx bxs-file-blank'></i>
                                    </div>
                                    <div class="assign-info">
                                        <h4><?php echo htmlspecialchars($assignment['title']); ?></h4>
                                        <p><?php echo htmlspecialchars($assignment['course_title']); ?></p>
                                        <span class="deadline">
                                            <i class='bx bx-time'></i> <?php echo date('d M, H:i', strtotime($assignment['deadline'])); ?>
                                        </span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Recent Grades -->
                    <div class="card">
                        <div class="card-header">
                            <h3>Nilai Terbaru</h3>
                            <a href="/Website/grades">Lihat Semua</a>
                        </div>
                        <?php if (empty($recent_grades)): ?>
                        <div class="empty-state-sm">Belum ada nilai dari dosen.</div>
                        <?php else: ?>
                            <?php foreach ($recent_grades as $grade): ?>
                            <div class="assignment-item-sm" onclick="window.location.href='/Website/grades'">
                                <div class="assign-icon" style="background: <?php echo $grade['grade'] >= 80 ? '#1cc88a' : ($grade['grade'] >= 60 ? '#f6c23e' : '#e74a3b'); ?>;">
                                    <i class='bx bxs-award'></i>
                                </div>
                                <div class="assign-info">
                                    <h4><?php echo htmlspecialchars($grade['assignment_title']); ?></h4>
                                    <p><?php echo htmlspecialchars($grade['course_title']); ?></p>
                                    <span class="deadline" style="background: <?php echo $grade['grade'] >= 80 ? 'rgba(28,200,138,0.2)' : ($grade['grade'] >= 60 ? 'rgba(246,194,62,0.2)' : 'rgba(231,74,59,0.2)'); ?>; color: <?php echo $grade['grade'] >= 80 ? '#1cc88a' : ($grade['grade'] >= 60 ? '#f6c23e' : '#e74a3b'); ?>;">
                                        <i class='bx bx-star'></i> Nilai: <?php echo $grade['grade']; ?>
                                    </span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script src="/Website/public/js/dashboard.js"></script>
    <script>
        // Realtime update setiap 30 detik
        setInterval(function() {
            // Refresh notification count
            fetch('/Website/api/notifications.php?count=true')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const badge = document.querySelector('.notification-count');
                        if (badge) {
                            badge.textContent = data.count;
                            badge.style.display = data.count > 0 ? 'flex' : 'none';
                        }
                    }
                })
                .catch(err => console.log('Notification update failed'));
        }, 30000);
    </script>
</body>
</html>