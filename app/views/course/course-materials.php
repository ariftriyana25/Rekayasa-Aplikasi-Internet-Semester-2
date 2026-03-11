<?php
// website/course-materials.php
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

// Fetch materials for THIS course
$stmt = $conn->prepare("SELECT * FROM materials WHERE course_id = :cid ORDER BY created_at DESC");
$stmt->execute([':cid' => $course_id]);
$materials = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Materi: " . $course['title'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Materi Kursus - SmartLearn</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <link rel="stylesheet" href="/Website/public/css/dashboard-dosen.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar-dosen.php'; ?>
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar.php'; ?>
        
        <div class="content-area">
            <div class="page-header-row">
                <div style="display: flex; align-items: center; gap: 15px;">
                    <a href="/Website/course-detail-dosen?id=<?php echo $course_id; ?>" class="back-link"><i class='bx bx-arrow-back'></i></a>
                    <h3>Berkas Materi Terunggah</h3>
                </div>
                <!-- Link to main materials page for upload -->
                <a href="/Website/materials-dosen" class="btn-primary">
                    <i class='bx bx-upload'></i> Kelola Semua Materi
                </a>
            </div>

            <?php if (empty($materials)): ?>
                <div class="empty-state">
                    <i class='bx bxs-file-blank'></i>
                    <p>Belum ada berkas materi untuk kursus ini.</p>
                </div>
            <?php else: ?>
                <div class="materials-grid">
                    <?php foreach ($materials as $m): ?>
                    <div class="material-card">
                        <div class="file-icon-lg <?php echo strtolower($m['file_type']); ?>">
                            <i class='bx <?php 
                                if($m['file_type'] == 'PDF') echo 'bxs-file-pdf';
                                elseif($m['file_type'] == 'PPT') echo 'bxs-slideshow';
                                else echo 'bxs-file';
                            ?>'></i>
                        </div>
                        <div class="material-details">
                            <h4><?php echo htmlspecialchars($m['title']); ?></h4>
                            <p><?php echo $m['file_type']; ?> Document</p>
                        </div>
                        <div style="display: flex; gap: 10px;">
                            <a href="<?php echo $m['file_url']; ?>" target="_blank" class="action-btn"><i class='bx bx-download'></i></a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <script src="/Website/public/js/dashboard.js"></script>
    <style>
        .back-link { font-size: 24px; color: var(--text-color); }
    </style>
</body>
</html>
