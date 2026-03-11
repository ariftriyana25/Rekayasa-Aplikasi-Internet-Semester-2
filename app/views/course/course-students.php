<?php
// website/course-students.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
    header('Location: /Website/login');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];
$course_id = $_GET['id'] ?? 0;

// Verify course and ownership
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = :cid AND instructor_id = :uid");
$stmt->execute([':cid' => $course_id, ':uid' => $user_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    die("Kursus tidak ditemukan atau Anda tidak memiliki akses.");
}

// Get Theme
$settings_query = "SELECT theme FROM settings WHERE user_id = :id";
$stmt = $conn->prepare($settings_query);
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$theme = $stmt->fetchColumn() ?: 'light';

// Fetch real students
$sql = "SELECT u.full_name, u.email, u.avatar, uc.progress, uc.enrolled_at 
        FROM user_courses uc 
        JOIN users u ON uc.user_id = u.id 
        WHERE uc.course_id = :cid 
        ORDER BY uc.progress DESC";
$stmt = $conn->prepare($sql);
$stmt->execute([':cid' => $course_id]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Mahasiswa: " . $course['title'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Mahasiswa - SmartLearn</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <link rel="stylesheet" href="/Website/public/css/dashboard-dosen.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar-dosen.php'; ?>
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar.php'; ?>
        
        <div class="content-area">
            <div class="page-header-row">
                <div style="display: flex; align-items: center; gap: 15px;">
                    <a href="/Website/course-detail-dosen?id=<?php echo $course_id; ?>" class="back-link"><i class='bx bx-arrow-back'></i></a>
                    <h3>Daftar Mahasiswa Terdaftar</h3>
                </div>
            </div>

            <div class="card">
                <?php if (empty($students)): ?>
                    <div class="empty-state">
                        <i class='bx bx-user-x'></i>
                        <p>Belum ada mahasiswa yang terdaftar di kursus ini.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Mahasiswa</th>
                                    <th>Email</th>
                                    <th>Progres Belajar</th>
                                    <th>Tanggal Daftar</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $s): ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <img src="<?php echo $s['avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($s['full_name']); ?>" style="width: 35px; height: 35px; border-radius: 50%;">
                                            <span><?php echo htmlspecialchars($s['full_name']); ?></span>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($s['email']); ?></td>
                                    <td>
                                        <div style="width: 100px; background: var(--border); height: 8px; border-radius: 4px; overflow: hidden; display: inline-block; vertical-align: middle; margin-right: 10px;">
                                            <div style="width: <?php echo $s['progress']; ?>%; background: var(--primary); height: 100%;"></div>
                                        </div>
                                        <span style="font-weight: 600; font-size: 12px;"><?php echo $s['progress']; ?>%</span>
                                    </td>
                                    <td style="font-size: 13px; color: var(--text-muted);">
                                        <?php echo date('d M Y', strtotime($s['enrolled_at'])); ?>
                                    </td>
                                    <td>
                                        <button class="btn-sm btn-outline" onclick="Swal.fire('Info', 'Fitur detail mahasiswa akan segera hadir', 'info')">
                                            <i class='bx bx-show'></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <script src="/Website/public/js/dashboard.js"></script>
    <style>
        .back-link { font-size: 24px; color: var(--text-color); }
    </style>
</body>
</html>
