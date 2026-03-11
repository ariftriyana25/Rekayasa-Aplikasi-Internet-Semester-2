<?php
// grades-dosen.php - Lecturer Grade Reports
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

// Get grade statistics per course
$stats_query = "SELECT c.id, c.title,
                (SELECT COUNT(DISTINCT uc.user_id) FROM user_courses uc WHERE uc.course_id = c.id) as student_count,
                (SELECT AVG(s.grade) FROM assignment_submissions s JOIN assignments a ON s.assignment_id = a.id WHERE a.course_id = c.id AND s.grade IS NOT NULL) as avg_grade,
                (SELECT COUNT(*) FROM assignment_submissions s JOIN assignments a ON s.assignment_id = a.id WHERE a.course_id = c.id AND s.grade IS NOT NULL) as graded_count
                FROM courses c
                WHERE c.instructor_id = :user_id
                ORDER BY c.title";
$stmt = $conn->prepare($stats_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$course_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all graded submissions
$grades_query = "SELECT s.*, a.title as assignment_title, a.max_score, c.title as course_title, u.full_name as student_name, u.avatar
                 FROM assignment_submissions s
                 JOIN assignments a ON s.assignment_id = a.id
                 JOIN courses c ON a.course_id = c.id
                 JOIN users u ON s.user_id = u.id
                 WHERE c.instructor_id = :user_id AND s.grade IS NOT NULL
                 ORDER BY s.graded_at DESC
                 LIMIT 50";
$stmt = $conn->prepare($grades_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$recent_grades = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Overall stats
$filtered_grades = array_filter(array_column($course_stats, 'avg_grade'));
$overall_avg = count($filtered_grades) > 0 ? round(array_sum($filtered_grades) / count($filtered_grades)) : 0;
$total_graded = array_sum(array_column($course_stats, 'graded_count'));

$page_title = "Laporan Nilai";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Nilai - SmartLearn Dosen</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --primary: #6f42c1; --primary-gradient: linear-gradient(135deg, #6f42c1 0%, #d63384 100%); }
        
        .page-header { margin-bottom: 30px; }
        .page-header h1 { font-size: 28px; }
        
        .stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: var(--bg-card); border-radius: 15px; padding: 25px; border: 1px solid var(--border); display: flex; align-items: center; gap: 20px; }
        .stat-icon { width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; font-size: 28px; color: white; }
        .stat-icon.purple { background: var(--primary-gradient); }
        .stat-icon.green { background: linear-gradient(135deg, #1cc88a, #169b6b); }
        .stat-icon.orange { background: linear-gradient(135deg, #f6c23e, #fd7e14); }
        .stat-info h3 { font-size: 32px; color: var(--text-main); }
        .stat-info p { color: var(--text-sub); font-size: 14px; }
        
        .content-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; }
        
        .card { background: var(--bg-card); border-radius: 15px; border: 1px solid var(--border); }
        .card-header { padding: 20px; border-bottom: 1px solid var(--border); }
        .card-header h3 { font-size: 18px; }
        .card-body { padding: 20px; }
        
        .course-grade-item { display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-bottom: 1px solid var(--border); }
        .course-grade-item:last-child { border-bottom: none; }
        .course-info h4 { font-size: 15px; color: var(--text-main); margin-bottom: 5px; }
        .course-info p { font-size: 12px; color: var(--text-sub); }
        .avg-grade { font-size: 24px; font-weight: bold; }
        .avg-grade.high { color: #1cc88a; }
        .avg-grade.mid { color: #f6c23e; }
        .avg-grade.low { color: #e74a3b; }
        
        .grade-row { display: flex; align-items: center; gap: 12px; padding: 12px 0; border-bottom: 1px solid var(--border); }
        .grade-row:last-child { border-bottom: none; }
        .grade-avatar { width: 40px; height: 40px; border-radius: 50%; }
        .grade-info { flex: 1; }
        .grade-info h4 { font-size: 14px; color: var(--text-main); }
        .grade-info p { font-size: 12px; color: var(--text-sub); }
        .grade-value { font-size: 18px; font-weight: bold; color: var(--primary); }
        
        @media (max-width: 1024px) { .stats-row, .content-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar-dosen.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar-dosen.php'; ?>
        
        <div class="content-area">
            <div class="page-header">
                <h1>📊 Laporan Nilai</h1>
            </div>
            
            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-icon purple"><i class='bx bxs-bar-chart-alt-2'></i></div>
                    <div class="stat-info">
                        <h3><?php echo $overall_avg ?: '-'; ?></h3>
                        <p>Rata-rata Keseluruhan</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><i class='bx bxs-check-circle'></i></div>
                    <div class="stat-info">
                        <h3><?php echo $total_graded; ?></h3>
                        <p>Total Dinilai</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><i class='bx bxs-book'></i></div>
                    <div class="stat-info">
                        <h3><?php echo count($course_stats); ?></h3>
                        <p>Kursus Aktif</p>
                    </div>
                </div>
            </div>
            
            <div class="content-grid">
                <div class="card">
                    <div class="card-header">
                        <h3>Rata-rata Nilai per Kursus</h3>
                    </div>
                    <div class="card-body">
                        <?php foreach ($course_stats as $cs): 
                            $avg = round($cs['avg_grade'] ?? 0);
                            $grade_class = $avg >= 75 ? 'high' : ($avg >= 55 ? 'mid' : 'low');
                        ?>
                        <div class="course-grade-item">
                            <div class="course-info">
                                <h4><?php echo htmlspecialchars($cs['title']); ?></h4>
                                <p><?php echo $cs['student_count']; ?> mahasiswa • <?php echo $cs['graded_count']; ?> tugas dinilai</p>
                            </div>
                            <div class="avg-grade <?php echo $grade_class; ?>"><?php echo $avg ?: '-'; ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>Nilai Terbaru</h3>
                    </div>
                    <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                        <?php foreach (array_slice($recent_grades, 0, 10) as $g): ?>
                        <div class="grade-row">
                            <img src="<?php echo $g['avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($g['student_name']); ?>" class="grade-avatar">
                            <div class="grade-info">
                                <h4><?php echo htmlspecialchars($g['student_name']); ?></h4>
                                <p><?php echo htmlspecialchars($g['assignment_title']); ?></p>
                            </div>
                            <div class="grade-value"><?php echo $g['grade']; ?>/<?php echo $g['max_score']; ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <script src="/Website/public/js/dashboard.js"></script>
</body>
</html>