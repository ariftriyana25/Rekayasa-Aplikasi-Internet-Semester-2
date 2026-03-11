<?php
// students-dosen.php - View Enrolled Students
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
    header('Location: /Website/login-dosen');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// User & Settings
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

// Get all students enrolled in lecturer's courses
$students_query = "SELECT DISTINCT u.*, 
                   (SELECT COUNT(*) FROM user_courses uc JOIN courses c ON uc.course_id = c.id WHERE uc.user_id = u.id AND c.instructor_id = :user_id) as course_count,
                   (SELECT AVG(progress) FROM user_courses uc JOIN courses c ON uc.course_id = c.id WHERE uc.user_id = u.id AND c.instructor_id = :user_id) as avg_progress,
                   (SELECT AVG(s.grade) FROM assignment_submissions s JOIN assignments a ON s.assignment_id = a.id JOIN courses c ON a.course_id = c.id WHERE s.user_id = u.id AND c.instructor_id = :user_id AND s.grade IS NOT NULL) as avg_grade
                   FROM users u
                   JOIN user_courses uc ON u.id = uc.user_id
                   JOIN courses c ON uc.course_id = c.id
                   WHERE c.instructor_id = :user_id AND u.role = 'student'
                   ORDER BY u.full_name";
$stmt = $conn->prepare($students_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get courses for filter
$courses = $conn->prepare("SELECT id, title FROM courses WHERE instructor_id = ?");
$courses->execute([$user_id]);
$my_courses = $courses->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Mahasiswa";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mahasiswa - SmartLearn Dosen</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --primary: #6f42c1; --primary-gradient: linear-gradient(135deg, #6f42c1 0%, #d63384 100%); }
        
        .page-header { margin-bottom: 30px; }
        .page-header h1 { font-size: 28px; margin-bottom: 10px; }
        
        .stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: var(--bg-card); border-radius: 15px; padding: 20px; display: flex; align-items: center; gap: 15px; border: 1px solid var(--border); }
        .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 24px; color: white; }
        .stat-icon.students { background: linear-gradient(135deg, #6f42c1, #d63384); }
        .stat-icon.progress { background: linear-gradient(135deg, #1cc88a, #169b6b); }
        .stat-icon.grade { background: linear-gradient(135deg, #f6c23e, #fd7e14); }
        .stat-icon.courses { background: linear-gradient(135deg, #4e73df, #224abe); }
        .stat-info h3 { font-size: 28px; color: var(--text-main); }
        .stat-info p { font-size: 13px; color: var(--text-sub); }
        
        .search-filter { display: flex; gap: 15px; margin-bottom: 25px; }
        .search-box { flex: 1; position: relative; }
        .search-box input { width: 100%; padding: 12px 20px 12px 45px; border: 1px solid var(--border); border-radius: 12px; background: var(--bg-card); color: var(--text-main); }
        .search-box i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--text-sub); }
        
        .students-table { background: var(--bg-card); border-radius: 15px; border: 1px solid var(--border); overflow: hidden; }
        .students-table table { width: 100%; border-collapse: collapse; }
        .students-table th, .students-table td { padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); }
        .students-table th { background: var(--bg-body); font-weight: 600; font-size: 13px; color: var(--text-sub); }
        .students-table tr:hover { background: var(--bg-body); }
        
        .student-info { display: flex; align-items: center; gap: 12px; }
        .student-avatar { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; }
        .student-name { font-weight: 500; color: var(--text-main); }
        .student-email { font-size: 12px; color: var(--text-sub); }
        
        .progress-bar { width: 100px; height: 8px; background: var(--border); border-radius: 10px; overflow: hidden; }
        .progress-fill { height: 100%; background: var(--primary); border-radius: 10px; }
        
        .grade-badge { padding: 5px 12px; border-radius: 20px; font-size: 13px; font-weight: 600; }
        .grade-a { background: rgba(28,200,138,0.15); color: #1cc88a; }
        .grade-b { background: rgba(78,115,223,0.15); color: #4e73df; }
        .grade-c { background: rgba(246,194,62,0.15); color: #f6c23e; }
        .grade-d { background: rgba(231,74,59,0.15); color: #e74a3b; }
        
        .empty-state { text-align: center; padding: 60px; color: var(--text-sub); }
        .empty-state i { font-size: 70px; color: var(--border); margin-bottom: 15px; }
        
        @media (max-width: 1024px) { .stats-row { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 768px) { .stats-row { grid-template-columns: 1fr; } .students-table { overflow-x: auto; } }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar-dosen.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar-dosen.php'; ?>
        
        <div class="content-area">
            <div class="page-header">
                <h1>👩‍🎓 Mahasiswa Saya</h1>
                <p style="color: var(--text-sub);">Lihat semua mahasiswa yang terdaftar di kursus Anda</p>
            </div>
            
            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-icon students"><i class='bx bxs-group'></i></div>
                    <div class="stat-info">
                        <h3><?php echo count($students); ?></h3>
                        <p>Total Mahasiswa</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon courses"><i class='bx bxs-book'></i></div>
                    <div class="stat-info">
                        <h3><?php echo count($my_courses); ?></h3>
                        <p>Kursus Aktif</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon progress"><i class='bx bxs-bar-chart-alt-2'></i></div>
                    <div class="stat-info">
                        <h3><?php echo count($students) > 0 ? round(array_sum(array_column($students, 'avg_progress')) / count($students)) : 0; ?>%</h3>
                        <p>Rata-rata Progress</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon grade"><i class='bx bxs-star'></i></div>
                    <div class="stat-info">
                        <h3><?php echo count($students) > 0 ? round(array_sum(array_filter(array_column($students, 'avg_grade'))) / max(1, count(array_filter(array_column($students, 'avg_grade'))))) : 0; ?></h3>
                        <p>Rata-rata Nilai</p>
                    </div>
                </div>
            </div>
            
            <div class="search-filter">
                <div class="search-box">
                    <i class='bx bx-search'></i>
                    <input type="text" id="searchInput" placeholder="Cari mahasiswa...">
                </div>
            </div>
            
            <?php if (empty($students)): ?>
            <div class="empty-state">
                <i class='bx bxs-user-x'></i>
                <h3>Belum Ada Mahasiswa</h3>
                <p>Belum ada mahasiswa yang terdaftar di kursus Anda.</p>
            </div>
            <?php else: ?>
            <div class="students-table">
                <table>
                    <thead>
                        <tr>
                            <th>Mahasiswa</th>
                            <th>Kursus Diikuti</th>
                            <th>Progress</th>
                            <th>Rata-rata Nilai</th>
                            <th>Bergabung</th>
                        </tr>
                    </thead>
                    <tbody id="studentsBody">
                        <?php foreach ($students as $s): 
                            $avg_grade = round($s['avg_grade'] ?? 0);
                            $grade_class = $avg_grade >= 85 ? 'grade-a' : ($avg_grade >= 70 ? 'grade-b' : ($avg_grade >= 55 ? 'grade-c' : 'grade-d'));
                        ?>
                        <tr data-name="<?php echo strtolower($s['full_name']); ?>">
                            <td>
                                <div class="student-info">
                                    <img src="<?php echo $s['avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($s['full_name']); ?>" class="student-avatar">
                                    <div>
                                        <div class="student-name"><?php echo htmlspecialchars($s['full_name']); ?></div>
                                        <div class="student-email"><?php echo htmlspecialchars($s['email']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo $s['course_count']; ?> kursus</td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo round($s['avg_progress'] ?? 0); ?>%"></div>
                                    </div>
                                    <span style="font-size: 13px;"><?php echo round($s['avg_progress'] ?? 0); ?>%</span>
                                </div>
                            </td>
                            <td><span class="grade-badge <?php echo $grade_class; ?>"><?php echo $avg_grade ?: '-'; ?></span></td>
                            <td style="font-size: 13px; color: var(--text-sub);"><?php echo date('d M Y', strtotime($s['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </section>
    
    <script src="/Website/public/js/dashboard.js"></script>
    <script>
        document.getElementById('searchInput')?.addEventListener('input', function() {
            const search = this.value.toLowerCase();
            document.querySelectorAll('#studentsBody tr').forEach(row => {
                row.style.display = row.dataset.name.includes(search) ? '' : 'none';
            });
        });
    </script>
</body>
</html>
