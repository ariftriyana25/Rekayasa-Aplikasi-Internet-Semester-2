<?php
// materials.php - Student Materials Page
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

// Get materials from enrolled courses
$materials_query = "SELECT m.*, c.title as course_title, c.icon as course_icon, u.full_name as uploader_name
                    FROM materials m
                    JOIN user_courses uc ON m.course_id = uc.course_id
                    JOIN courses c ON m.course_id = c.id
                    JOIN users u ON m.uploaded_by = u.id
                    WHERE uc.user_id = :user_id
                    ORDER BY m.created_at DESC";
$stmt = $conn->prepare($materials_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$materials = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Materi";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Materi - SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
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
        
        .search-filter {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .search-box {
            flex: 1;
            position: relative;
        }
        
        .search-box input {
            width: 100%;
            padding: 12px 20px 12px 45px;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: var(--bg-card);
            color: var(--text-main);
            font-size: 14px;
        }
        
        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-sub);
        }
        
        .materials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .material-card {
            background: var(--bg-card);
            border-radius: 15px;
            border: 1px solid var(--border);
            overflow: hidden;
            transition: 0.3s;
        }
        
        .material-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .material-header {
            padding: 20px;
            background: linear-gradient(135deg, #4e73df 0%, #1cc88a 100%);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .file-icon {
            width: 50px;
            height: 50px;
            background: rgba(255,255,255,0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        
        .file-type {
            font-size: 14px;
            font-weight: 600;
            color: white;
        }
        
        .file-type span {
            font-size: 12px;
            opacity: 0.8;
            font-weight: normal;
        }
        
        .material-body {
            padding: 20px;
        }
        
        .material-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 10px;
        }
        
        .material-course {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: var(--text-sub);
            margin-bottom: 10px;
        }
        
        .material-course i {
            color: var(--primary);
        }
        
        .material-meta {
            display: flex;
            gap: 15px;
            font-size: 12px;
            color: var(--text-sub);
            margin-bottom: 15px;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-download {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 12px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: 0.3s;
            text-decoration: none;
        }
        
        .btn-download:hover {
            background: #3d5fc4;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px;
            color: var(--text-sub);
        }
        
        .empty-state i {
            font-size: 70px;
            color: var(--border);
            margin-bottom: 15px;
        }
        
        @media (max-width: 768px) {
            .materials-grid {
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
            <div class="page-header">
                <h1>📚 Materi Pembelajaran</h1>
                <p>Akses semua materi dari kursus yang Anda ikuti</p>
            </div>
            
            <div class="search-filter">
                <div class="search-box">
                    <i class='bx bx-search'></i>
                    <input type="text" id="searchInput" placeholder="Cari materi...">
                </div>
            </div>
            
            <?php if (empty($materials)): ?>
            <div class="empty-state">
                <i class='bx bxs-file-blank'></i>
                <h3>Belum Ada Materi</h3>
                <p>Dosen belum mengupload materi untuk kursus yang Anda ikuti.</p>
            </div>
            <?php else: ?>
            <div class="materials-grid" id="materialsGrid">
                <?php foreach ($materials as $material): 
                    $fileType = strtoupper($material['file_type'] ?? 'FILE');
                    $icon = 'bxs-file';
                    if (in_array($fileType, ['PDF'])) $icon = 'bxs-file-pdf';
                    elseif (in_array($fileType, ['DOC', 'DOCX'])) $icon = 'bxs-file-doc';
                    elseif (in_array($fileType, ['XLS', 'XLSX'])) $icon = 'bx-spreadsheet';
                    elseif (in_array($fileType, ['PPT', 'PPTX'])) $icon = 'bxs-slideshow';
                    elseif (in_array($fileType, ['ZIP', 'RAR'])) $icon = 'bxs-file-archive';
                    elseif (in_array($fileType, ['MP4', 'AVI', 'MOV'])) $icon = 'bxs-video';
                ?>
                <div class="material-card" data-title="<?php echo strtolower($material['title']); ?>">
                    <div class="material-header">
                        <div class="file-icon">
                            <i class='bx <?php echo $icon; ?>'></i>
                        </div>
                        <div class="file-type">
                            <?php echo $fileType; ?>
                            <span><?php echo $material['file_size'] ?? ''; ?></span>
                        </div>
                    </div>
                    <div class="material-body">
                        <h3 class="material-title"><?php echo htmlspecialchars($material['title']); ?></h3>
                        <div class="material-course">
                            <i class='<?php echo $material['course_icon'] ?? 'bx bxs-book'; ?>'></i>
                            <?php echo htmlspecialchars($material['course_title']); ?>
                        </div>
                        <div class="material-meta">
                            <div class="meta-item">
                                <i class='bx bx-user'></i>
                                <?php echo htmlspecialchars($material['uploader_name']); ?>
                            </div>
                            <div class="meta-item">
                                <i class='bx bx-calendar'></i>
                                <?php echo date('d M Y', strtotime($material['created_at'])); ?>
                            </div>
                        </div>
                        <a href="<?php echo htmlspecialchars($material['file_path'] ?? '#'); ?>" 
                           class="btn-download" target="_blank" download>
                            <i class='bx bx-download'></i> Download
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>
    
    <script src="/Website/public/js/dashboard.js"></script>
    <script>
        document.getElementById('searchInput')?.addEventListener('input', function() {
            const search = this.value.toLowerCase();
            document.querySelectorAll('.material-card').forEach(card => {
                const title = card.dataset.title;
                card.style.display = title.includes(search) ? 'block' : 'none';
            });
        });
    </script>
</body>
</html>