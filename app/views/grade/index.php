<?php
// grades.php - Student Grades Page
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id'])) {
    header('Location: /Website/login');
    exit();
}

if ($_SESSION['role'] === 'dosen') {
    header('Location: /Website/grades-dosen');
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

// Get grades
$grades_query = "SELECT s.*, a.title as assignment_title, a.max_score, a.deadline,
                 c.title as course_title, c.icon as course_icon,
                 u.full_name as grader_name
                 FROM assignment_submissions s
                 JOIN assignments a ON s.assignment_id = a.id
                 JOIN courses c ON a.course_id = c.id
                 LEFT JOIN users u ON s.graded_by = u.id
                 WHERE s.user_id = :user_id AND s.grade IS NOT NULL
                 ORDER BY s.graded_at DESC";
$stmt = $conn->prepare($grades_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$grades = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Grade statistics
$stats_query = "SELECT 
                COUNT(*) as total_graded,
                AVG(grade) as average_grade,
                MAX(grade) as highest_grade,
                MIN(grade) as lowest_grade,
                SUM(CASE WHEN grade >= 85 THEN 1 ELSE 0 END) as grade_a,
                SUM(CASE WHEN grade >= 70 AND grade < 85 THEN 1 ELSE 0 END) as grade_b,
                SUM(CASE WHEN grade >= 55 AND grade < 70 THEN 1 ELSE 0 END) as grade_c,
                SUM(CASE WHEN grade < 55 THEN 1 ELSE 0 END) as grade_d
                FROM assignment_submissions
                WHERE user_id = :user_id AND grade IS NOT NULL";
$stmt = $conn->prepare($stats_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
$avg_grade = round($stats['average_grade'] ?? 0, 1);

// Grades by course
$course_grades_query = "SELECT c.id, c.title, c.icon,
                        AVG(s.grade) as avg_grade,
                        COUNT(s.id) as graded_count
                        FROM assignment_submissions s
                        JOIN assignments a ON s.assignment_id = a.id
                        JOIN courses c ON a.course_id = c.id
                        WHERE s.user_id = :user_id AND s.grade IS NOT NULL
                        GROUP BY c.id
                        ORDER BY avg_grade DESC";
$stmt = $conn->prepare($course_grades_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$course_grades = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Nilai";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nilai - SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .grades-header {
            display: grid;
            grid-template-columns: 1fr 300px;
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .average-card {
            background: linear-gradient(135deg, #4e73df 0%, #1cc88a 100%);
            border-radius: 20px;
            padding: 30px;
            color: white;
            display: flex;
            align-items: center;
            gap: 30px;
        }
        
        .avg-circle {
            width: 120px;
            height: 120px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(10px);
        }
        
        .avg-circle .value {
            font-size: 42px;
            font-weight: bold;
        }
        
        .avg-circle .label {
            font-size: 12px;
            opacity: 0.9;
        }
        
        .avg-stats {
            flex: 1;
        }
        
        .avg-stats h2 {
            font-size: 24px;
            margin-bottom: 15px;
        }
        
        .avg-stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }
        
        .avg-stat-item {
            background: rgba(255,255,255,0.15);
            padding: 12px;
            border-radius: 12px;
            text-align: center;
        }
        
        .avg-stat-item .num {
            font-size: 20px;
            font-weight: bold;
        }
        
        .avg-stat-item .txt {
            font-size: 11px;
            opacity: 0.9;
        }
        
        .chart-card {
            background: var(--bg-card);
            border-radius: 20px;
            padding: 20px;
            border: 1px solid var(--border);
        }
        
        .chart-card h3 {
            font-size: 16px;
            margin-bottom: 15px;
            color: var(--text-main);
        }
        
        .chart-container {
            height: 180px;
        }
        
        .grades-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
        }
        
        .card {
            background: var(--bg-card);
            border-radius: 20px;
            padding: 20px;
            border: 1px solid var(--border);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .card-header h3 {
            font-size: 18px;
            color: var(--text-main);
        }
        
        .grades-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .grades-table th,
        .grades-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        
        .grades-table th {
            background: var(--bg-body);
            font-size: 12px;
            font-weight: 600;
            color: var(--text-sub);
            text-transform: uppercase;
        }
        
        .grades-table td {
            font-size: 14px;
            color: var(--text-main);
        }
        
        .grades-table tr:hover {
            background: var(--bg-body);
        }
        
        .grade-badge {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 14px;
        }
        
        .grade-badge.a { background: rgba(28, 200, 138, 0.15); color: #1cc88a; }
        .grade-badge.b { background: rgba(54, 185, 204, 0.15); color: #36b9cc; }
        .grade-badge.c { background: rgba(246, 194, 62, 0.15); color: #f6c23e; }
        .grade-badge.d { background: rgba(231, 74, 59, 0.15); color: #e74a3b; }
        
        .course-grade-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: var(--bg-body);
            border-radius: 12px;
            margin-bottom: 10px;
        }
        
        .course-grade-item:hover {
            background: var(--border);
        }
        
        .course-icon {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #4e73df, #1cc88a);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }
        
        .course-info {
            flex: 1;
        }
        
        .course-info h4 {
            font-size: 14px;
            color: var(--text-main);
            margin-bottom: 3px;
        }
        
        .course-info p {
            font-size: 12px;
            color: var(--text-sub);
        }
        
        .course-grade {
            font-size: 20px;
            font-weight: bold;
            color: var(--primary);
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: var(--text-sub);
        }
        
        .empty-state i {
            font-size: 60px;
            color: var(--border);
            margin-bottom: 15px;
        }
        
        @media (max-width: 1024px) {
            .grades-header, .grades-content {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .average-card {
                flex-direction: column;
                text-align: center;
            }
            
            .avg-stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar.php'; ?>
        
        <div class="content-area">
            <h1 style="margin-bottom: 25px; font-size: 28px;">Nilai Saya</h1>
            
            <!-- Header Stats -->
            <div class="grades-header">
                <div class="average-card">
                    <div class="avg-circle">
                        <span class="value"><?php echo $avg_grade; ?></span>
                        <span class="label">Rata-rata</span>
                    </div>
                    <div class="avg-stats">
                        <h2>Ringkasan Nilai</h2>
                        <div class="avg-stats-grid">
                            <div class="avg-stat-item">
                                <div class="num"><?php echo $stats['total_graded'] ?? 0; ?></div>
                                <div class="txt">Total Dinilai</div>
                            </div>
                            <div class="avg-stat-item">
                                <div class="num"><?php echo $stats['highest_grade'] ?? 0; ?></div>
                                <div class="txt">Tertinggi</div>
                            </div>
                            <div class="avg-stat-item">
                                <div class="num"><?php echo $stats['lowest_grade'] ?? 0; ?></div>
                                <div class="txt">Terendah</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="chart-card">
                    <h3>Distribusi Nilai</h3>
                    <div class="chart-container">
                        <canvas id="gradeChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="grades-content">
                <!-- Grades Table -->
                <div class="card">
                    <div class="card-header">
                        <h3>Riwayat Nilai</h3>
                    </div>
                    
                    <?php if (empty($grades)): ?>
                    <div class="empty-state">
                        <i class='bx bxs-award'></i>
                        <h3>Belum Ada Nilai</h3>
                        <p>Dosen belum memberikan nilai pada tugas Anda.</p>
                    </div>
                    <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table class="grades-table">
                            <thead>
                                <tr>
                                    <th>Tugas</th>
                                    <th>Kursus</th>
                                    <th>Nilai</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($grades as $grade): 
                                    $gradeClass = 'd';
                                    if ($grade['grade'] >= 85) $gradeClass = 'a';
                                    elseif ($grade['grade'] >= 70) $gradeClass = 'b';
                                    elseif ($grade['grade'] >= 55) $gradeClass = 'c';
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($grade['assignment_title']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($grade['course_title']); ?></td>
                                    <td>
                                        <span class="grade-badge <?php echo $gradeClass; ?>">
                                            <?php echo $grade['grade']; ?>/<?php echo $grade['max_score']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d M Y', strtotime($grade['graded_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Grades by Course -->
                <div class="card">
                    <div class="card-header">
                        <h3>Nilai per Kursus</h3>
                    </div>
                    
                    <?php if (empty($course_grades)): ?>
                    <div class="empty-state">
                        <i class='bx bxs-book'></i>
                        <p>Belum ada nilai per kursus.</p>
                    </div>
                    <?php else: ?>
                        <?php foreach ($course_grades as $cg): ?>
                        <div class="course-grade-item">
                            <div class="course-icon">
                                <i class='<?php echo $cg['icon'] ?? 'bx bxs-book'; ?>'></i>
                            </div>
                            <div class="course-info">
                                <h4><?php echo htmlspecialchars($cg['title']); ?></h4>
                                <p><?php echo $cg['graded_count']; ?> tugas dinilai</p>
                            </div>
                            <span class="course-grade"><?php echo round($cg['avg_grade'], 1); ?></span>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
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
                        <?php echo $stats['grade_a'] ?? 0; ?>,
                        <?php echo $stats['grade_b'] ?? 0; ?>,
                        <?php echo $stats['grade_c'] ?? 0; ?>,
                        <?php echo $stats['grade_d'] ?? 0; ?>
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
                cutout: '65%'
            }
        });
    </script>
</body>
</html>