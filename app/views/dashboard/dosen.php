<?php
// website/dashboard-dosen.php - DOSEN DASHBOARD
// INTEGRATED SYSTEM: REALTIME SYNC WITH MAHASISWA
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Cek login dan role
if (!isset($_SESSION['user_id'])) {
    header('Location: /Website/login-dosen');
    exit();
}

// Jika bukan dosen, redirect ke dashboard mahasiswa
if ($_SESSION['role'] !== 'dosen') {
    header('Location: /Website/dashboard');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// Get User Info
$user_query = "SELECT * FROM users WHERE id = :id";
$stmt = $conn->prepare($user_query);
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || $user['role'] !== 'dosen') {
    session_destroy();
    header('Location: /Website/login-dosen');
    exit();
}

$user_name = $user['full_name'];
$user_avatar = $user['avatar'] ?? "https://ui-avatars.com/api/?name=".urlencode($user_name)."&background=6f42c1&color=fff";
$role = $user['role'];

// Get Settings
try {
    $set_query = "SELECT * FROM settings WHERE user_id = :id";
    $stmt = $conn->prepare($set_query);
    $stmt->bindParam(':id', $user_id);
    $stmt->execute();
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    $theme = $settings['theme'] ?? 'light';
    $ai_enabled = $settings['ai_assistant_enabled'] ?? 1;
    $notification_enabled = $settings['notifications_enabled'] ?? 1;
} catch (PDOException $e) {
    $theme = 'light';
    $ai_enabled = 1;
    $notification_enabled = 1;
}

// --- STATS (REALTIME FROM MAHASISWA) ---

// 1. Total Students Enrolled in My Courses
try {
    $student_query = "SELECT COUNT(DISTINCT uc.user_id) 
                      FROM user_courses uc 
                      JOIN courses c ON uc.course_id = c.id 
                      WHERE c.instructor_id = :uid";
    $stmt = $conn->prepare($student_query);
    $stmt->bindParam(':uid', $user_id);
    $stmt->execute();
    $total_students = $stmt->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $total_students = 0;
}

// 2. Total Courses Active
try {
    $course_query = "SELECT COUNT(*) FROM courses WHERE instructor_id = :uid AND is_active = 1";
    $stmt = $conn->prepare($course_query);
    $stmt->bindParam(':uid', $user_id);
    $stmt->execute();
    $total_courses = $stmt->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $total_courses = 0;
}

// 3. Assignments Pending Grading (FROM MAHASISWA SUBMISSIONS)
try {
    $grading_query = "SELECT COUNT(*) 
                      FROM assignment_submissions s 
                      JOIN assignments a ON s.assignment_id = a.id 
                      JOIN courses c ON a.course_id = c.id
                      WHERE c.instructor_id = :uid AND s.status = 'submitted' AND s.grade IS NULL";
    $stmt = $conn->prepare($grading_query);
    $stmt->bindParam(':uid', $user_id);
    $stmt->execute();
    $pending_grading = $stmt->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $pending_grading = 0;
}

// 4. Total Graded Submissions
try {
    $graded_query = "SELECT COUNT(*) 
                     FROM assignment_submissions s 
                     JOIN assignments a ON s.assignment_id = a.id 
                     JOIN courses c ON a.course_id = c.id
                     WHERE c.instructor_id = :uid AND s.grade IS NOT NULL";
    $stmt = $conn->prepare($graded_query);
    $stmt->bindParam(':uid', $user_id);
    $stmt->execute();
    $total_graded = $stmt->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $total_graded = 0;
}

// 5. Average Grade Given
try {
    $avg_query = "SELECT AVG(s.grade) 
                  FROM assignment_submissions s 
                  JOIN assignments a ON s.assignment_id = a.id 
                  JOIN courses c ON a.course_id = c.id
                  WHERE c.instructor_id = :uid AND s.grade IS NOT NULL";
    $stmt = $conn->prepare($avg_query);
    $stmt->bindParam(':uid', $user_id);
    $stmt->execute();
    $avg_grade = round($stmt->fetchColumn() ?: 0, 1);
} catch (PDOException $e) {
    $avg_grade = 0;
}

// 6. Recent Submissions (FROM MAHASISWA)
try {
    $recent_subs_query = "SELECT s.*, a.title as assign_title, u.full_name as student_name, 
                          u.avatar as student_avatar, c.title as course_title
                          FROM assignment_submissions s
                          JOIN assignments a ON s.assignment_id = a.id
                          JOIN courses c ON a.course_id = c.id
                          JOIN users u ON s.user_id = u.id
                          WHERE c.instructor_id = :uid
                          ORDER BY s.submitted_at DESC LIMIT 5";
    $stmt = $conn->prepare($recent_subs_query);
    $stmt->bindParam(':uid', $user_id);
    $stmt->execute();
    $recent_submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recent_submissions = [];
}

// 7. My Courses
try {
    $my_courses_query = "SELECT c.*, 
                         (SELECT COUNT(*) FROM user_courses WHERE course_id = c.id) as enrolled_students
                         FROM courses c WHERE c.instructor_id = :uid AND c.is_active = 1 
                         ORDER BY c.created_at DESC LIMIT 4";
    $stmt = $conn->prepare($my_courses_query);
    $stmt->bindParam(':uid', $user_id);
    $stmt->execute();
    $my_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $my_courses = [];
}

// 8. Grade Distribution (ACCUMULATED FROM ALL STUDENTS)
try {
    $grade_dist_query = "SELECT 
                         SUM(CASE WHEN s.grade >= 85 THEN 1 ELSE 0 END) as grade_a,
                         SUM(CASE WHEN s.grade >= 70 AND s.grade < 85 THEN 1 ELSE 0 END) as grade_b,
                         SUM(CASE WHEN s.grade >= 55 AND s.grade < 70 THEN 1 ELSE 0 END) as grade_c,
                         SUM(CASE WHEN s.grade < 55 THEN 1 ELSE 0 END) as grade_d,
                         COUNT(*) as total
                         FROM assignment_submissions s
                         JOIN assignments a ON s.assignment_id = a.id
                         JOIN courses c ON a.course_id = c.id
                         WHERE c.instructor_id = :uid AND s.grade IS NOT NULL";
    $stmt = $conn->prepare($grade_dist_query);
    $stmt->bindParam(':uid', $user_id);
    $stmt->execute();
    $grade_dist = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $grade_dist = ['grade_a' => 0, 'grade_b' => 0, 'grade_c' => 0, 'grade_d' => 0, 'total' => 0];
}

// 9. Student Progress (ACCUMULATED)
try {
    $progress_query = "SELECT AVG(uc.progress) as avg_progress
                       FROM user_courses uc
                       JOIN courses c ON uc.course_id = c.id
                       WHERE c.instructor_id = :uid";
    $stmt = $conn->prepare($progress_query);
    $stmt->bindParam(':uid', $user_id);
    $stmt->execute();
    $student_avg_progress = round($stmt->fetchColumn() ?: 0);
} catch (PDOException $e) {
    $student_avg_progress = 0;
}

// 10. Today's Schedule
try {
    $today = date('Y-m-d');
    $schedule_query = "SELECT * FROM schedules WHERE user_id = :user_id AND DATE(start_time) = :today ORDER BY start_time ASC LIMIT 5";
    $stmt = $conn->prepare($schedule_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':today', $today);
    $stmt->execute();
    $today_schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $today_schedules = [];
}

// 11. Notification Count
try {
    $notif_query = "SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0";
    $stmt = $conn->prepare($notif_query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $notification_count = $stmt->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $notification_count = 0;
}

$page_title = "Dashboard Dosen";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Dosen - SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link rel="shortcut icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        /* DOSEN GRADIENT: Ungu → Magenta */
        :root {
            --primary: #6f42c1;
            --primary-gradient: linear-gradient(135deg, #6f42c1 0%, #e74a8c 100%);
            --accent: #e74a8c;
        }
        
        body.dark {
            --primary: #9b59b6;
        }
        
        /* Override sidebar active for dosen */
        .nav-links li a:hover,
        .nav-links li a.active {
            background: var(--primary);
            color: white;
            box-shadow: 0 4px 12px rgba(111, 66, 193, 0.3);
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: var(--bg-card);
            border-radius: 15px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            border: 1px solid var(--border);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(111, 66, 193, 0.15);
        }
        
        .icon-box {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        
        .icon-box.info { background: linear-gradient(135deg, #4e73df, #36b9cc); }
        .icon-box.warning { background: linear-gradient(135deg, #f6c23e, #fd7e14); }
        .icon-box.danger { background: linear-gradient(135deg, #e74a3b, #be2617); }
        .icon-box.success { background: linear-gradient(135deg, #1cc88a, #169b6b); }
        .icon-box.purple { background: var(--primary-gradient); }
        
        .stat-info h3 {
            font-size: 24px;
            color: var(--text-main);
            margin-bottom: 5px;
        }
        
        .stat-info p {
            font-size: 13px;
            color: var(--text-sub);
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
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
            font-size: 14px;
            font-weight: 500;
            transition: 0.3s;
        }
        
        .card-header a:hover {
            text-decoration: underline;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th,
        .data-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        
        .data-table th {
            background: var(--bg-body);
            font-weight: 600;
            font-size: 13px;
            color: var(--text-sub);
            text-transform: uppercase;
        }
        
        .data-table td {
            font-size: 14px;
            color: var(--text-main);
        }
        
        .data-table tr:hover {
            background: var(--bg-body);
        }
        
        .btn-sm {
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            transition: 0.3s;
            display: inline-block;
        }
        
        .btn-sm.btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-sm.btn-primary:hover {
            background: #5a32a3;
            transform: translateY(-2px);
        }
        
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .badge.success {
            background: rgba(28, 200, 138, 0.15);
            color: #1cc88a;
        }
        
        .badge.warning {
            background: rgba(246, 194, 62, 0.15);
            color: #f6c23e;
        }
        
        .badge.danger {
            background: rgba(231, 74, 59, 0.15);
            color: #e74a3b;
        }
        
        .quick-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .action-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px;
            background: var(--bg-body);
            border-radius: 12px;
            text-decoration: none;
            color: var(--text-main);
            font-weight: 500;
            transition: 0.3s;
            border: 1px solid var(--border);
        }
        
        .action-btn:hover {
            background: var(--primary);
            color: white;
            transform: translateX(5px);
            border-color: var(--primary);
        }
        
        .action-btn i {
            font-size: 20px;
            width: 24px;
        }
        
        /* Chart Container */
        .chart-container {
            position: relative;
            height: 200px;
            margin-top: 15px;
        }
        
        /* Course Mini Cards */
        .course-mini {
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
        
        .course-mini:hover {
            background: var(--border);
            transform: translateX(5px);
        }
        
        .course-mini .icon {
            width: 40px;
            height: 40px;
            background: var(--primary-gradient);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
        }
        
        .course-mini .info h4 {
            font-size: 14px;
            margin-bottom: 3px;
            color: var(--text-main);
        }
        
        .course-mini .info p {
            font-size: 12px;
            color: var(--text-sub);
        }
        
        .course-mini .students {
            margin-left: auto;
            font-size: 12px;
            color: var(--primary);
            font-weight: 600;
        }
        
        /* Student Avatar */
        .student-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--border);
        }
        
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 1024px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .welcome-img {
                display: none;
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .welcome-banner {
                padding: 20px;
            }
            
            .welcome-text h1 {
                font-size: 22px;
            }
        }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar-dosen.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar-dosen.php'; ?>
        
        <div class="content-area">
            <!-- Welcome Banner -->
            <div class="welcome-banner">
                <div class="welcome-text">
                    <h1>Selamat Datang, Bapak/Ibu <?php echo htmlspecialchars($user_name); ?>! 👨‍🏫</h1>
                    <p>Anda memiliki <?php echo $pending_grading; ?> tugas mahasiswa yang perlu dinilai.</p>
                </div>
                <div class="welcome-img">
                    <img src="/Website/public/images/Dosen.png" alt="Dosen" onerror="this.style.display='none'">
                </div>
            </div>

            <!-- Stats Grid (Accumulated from ALL Students) -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="icon-box info"><i class='bx bxs-user-detail'></i></div>
                    <div class="stat-info">
                        <h3><?php echo $total_students; ?></h3>
                        <p>Total Mahasiswa</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="icon-box warning"><i class='bx bxs-book-content'></i></div>
                    <div class="stat-info">
                        <h3><?php echo $total_courses; ?></h3>
                        <p>Kursus Aktif</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="icon-box danger"><i class='bx bx-task'></i></div>
                    <div class="stat-info">
                        <h3><?php echo $pending_grading; ?></h3>
                        <p>Perlu Dinilai</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="icon-box success"><i class='bx bx-check-double'></i></div>
                    <div class="stat-info">
                        <h3><?php echo $avg_grade; ?>%</h3>
                        <p>Rata-rata Nilai</p>
                    </div>
                </div>
            </div>

            <div class="dashboard-grid">
                <!-- Recent Submissions Table -->
                <div class="grid-left">
                    <div class="card">
                        <div class="card-header">
                            <h3>Pengumpulan Tugas Terbaru</h3>
                            <a href="/Website/assignments-dosen">Lihat Semua</a>
                        </div>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Mahasiswa</th>
                                        <th>Tugas</th>
                                        <th>Kursus</th>
                                        <th>Waktu</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($recent_submissions)): ?>
                                        <tr><td colspan="6" style="text-align:center;">Belum ada tugas masuk dari mahasiswa.</td></tr>
                                    <?php else: ?>
                                        <?php foreach($recent_submissions as $rs): ?>
                                        <tr>
                                            <td>
                                                <div style="display: flex; align-items: center; gap: 10px;">
                                                    <img src="<?php echo $rs['student_avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($rs['student_name']).'&size=32'; ?>" 
                                                         alt="" class="student-avatar">
                                                    <?php echo htmlspecialchars($rs['student_name']); ?>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($rs['assign_title']); ?></td>
                                            <td><?php echo htmlspecialchars($rs['course_title']); ?></td>
                                            <td><?php echo date('d M H:i', strtotime($rs['submitted_at'])); ?></td>
                                            <td>
                                                <?php if($rs['grade'] !== null): ?>
                                                    <span class="badge success">Dinilai: <?php echo $rs['grade']; ?></span>
                                                <?php elseif($rs['is_late']): ?>
                                                    <span class="badge danger">Terlambat</span>
                                                <?php else: ?>
                                                    <span class="badge warning">Menunggu</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if($rs['grade'] === null): ?>
                                                    <a href="/Website/grading?id=<?php echo $rs['id']; ?>" class="btn-sm btn-primary">Nilai</a>
                                                <?php else: ?>
                                                    <a href="/Website/grading?id=<?php echo $rs['id']; ?>" class="btn-sm btn-primary">Detail</a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- My Courses -->
                    <div class="card">
                        <div class="card-header">
                            <h3>Kursus Saya</h3>
                            <a href="/Website/courses-dosen">Lihat Semua</a>
                        </div>
                        <?php if(empty($my_courses)): ?>
                            <p style="text-align:center; color: var(--text-sub);">Belum ada kursus yang dibuat.</p>
                        <?php else: ?>
                            <?php foreach($my_courses as $course): ?>
                            <div class="course-mini" onclick="window.location.href='course-detail-dosen.php?id=<?php echo $course['id']; ?>'">
                                <div class="icon">
                                    <i class='<?php echo $course['icon'] ?? 'bx bxs-book'; ?>'></i>
                                </div>
                                <div class="info">
                                    <h4><?php echo htmlspecialchars($course['title']); ?></h4>
                                    <p><?php echo htmlspecialchars(substr($course['description'] ?? '', 0, 50)); ?>...</p>
                                </div>
                                <span class="students"><?php echo $course['enrolled_students']; ?> mahasiswa</span>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Right Side -->
                <div class="grid-right">
                    <!-- Quick Actions -->
                    <div class="card">
                        <h3 style="margin-bottom: 15px;">Aksi Cepat</h3>
                        <div class="quick-actions">
                            <a href="courses-dosen.php?action=create" class="action-btn">
                                <i class='bx bx-plus-circle'></i> Buat Kursus Baru
                            </a>
                            <a href="assignments-dosen.php?action=create" class="action-btn">
                                <i class='bx bx-file'></i> Tambah Tugas
                            </a>
                            <a href="materials-dosen.php?action=upload" class="action-btn">
                                <i class='bx bx-upload'></i> Upload Materi
                            </a>
                            <a href="schedule-dosen.php?action=add" class="action-btn">
                                <i class='bx bx-calendar-plus'></i> Tambah Jadwal
                            </a>
                        </div>
                    </div>
                    
                    <!-- Grade Distribution Chart -->
                    <div class="card">
                        <div class="card-header">
                            <h3>Distribusi Nilai</h3>
                            <a href="/Website/grades-dosen">Detail</a>
                        </div>
                        <div class="chart-container">
                            <canvas id="gradeChart"></canvas>
                        </div>
                        <div style="display: flex; justify-content: space-around; margin-top: 15px; font-size: 12px;">
                            <span style="color: #1cc88a;">A: <?php echo $grade_dist['grade_a'] ?? 0; ?></span>
                            <span style="color: #36b9cc;">B: <?php echo $grade_dist['grade_b'] ?? 0; ?></span>
                            <span style="color: #f6c23e;">C: <?php echo $grade_dist['grade_c'] ?? 0; ?></span>
                            <span style="color: #e74a3b;">D: <?php echo $grade_dist['grade_d'] ?? 0; ?></span>
                        </div>
                    </div>
                    
                    <!-- Student Progress Summary -->
                    <div class="card">
                        <div class="card-header">
                            <h3>Progres Mahasiswa</h3>
                        </div>
                        <div style="text-align: center; padding: 20px;">
                            <div style="position: relative; display: inline-block;">
                                <svg width="120" height="120" viewBox="0 0 120 120">
                                    <circle cx="60" cy="60" r="50" stroke="#e0e0e0" stroke-width="10" fill="none"/>
                                    <circle cx="60" cy="60" r="50" stroke="url(#gradient)" stroke-width="10" fill="none"
                                            stroke-dasharray="<?php echo (314 * $student_avg_progress / 100); ?> 314"
                                            stroke-linecap="round" transform="rotate(-90 60 60)"/>
                                    <defs>
                                        <linearGradient id="gradient" x1="0%" y1="0%" x2="100%" y2="0%">
                                            <stop offset="0%" stop-color="#6f42c1"/>
                                            <stop offset="100%" stop-color="#e74a8c"/>
                                        </linearGradient>
                                    </defs>
                                </svg>
                                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);">
                                    <div style="font-size: 24px; font-weight: bold; color: var(--primary);"><?php echo $student_avg_progress; ?>%</div>
                                    <div style="font-size: 11px; color: var(--text-sub);">Rata-rata</div>
                                </div>
                            </div>
                            <p style="margin-top: 15px; font-size: 13px; color: var(--text-sub);">
                                <?php echo $total_graded; ?> tugas sudah dinilai
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <script src="/Website/public/js/dashboard.js"></script>
    <script>
        // Grade Distribution Chart
        const ctx = document.getElementById('gradeChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['A (85-100)', 'B (70-84)', 'C (55-69)', 'D (<55)'],
                datasets: [{
                    data: [
                        <?php echo $grade_dist['grade_a'] ?? 0; ?>,
                        <?php echo $grade_dist['grade_b'] ?? 0; ?>,
                        <?php echo $grade_dist['grade_c'] ?? 0; ?>,
                        <?php echo $grade_dist['grade_d'] ?? 0; ?>
                    ],
                    backgroundColor: ['#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                cutout: '70%'
            }
        });
        
        // Realtime update setiap 30 detik
        setInterval(function() {
            // Refresh pending grading count
            fetch('/Website/api/assignments.php?action=pending_count')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update stat card
                        const pendingCard = document.querySelector('.stat-card:nth-child(3) h3');
                        if (pendingCard && data.count !== undefined) {
                            pendingCard.textContent = data.count;
                        }
                    }
                })
                .catch(err => console.log('Update failed'));
                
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