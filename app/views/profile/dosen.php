<?php
// profile-dosen.php - Lecturer Profile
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

// Stats
$stats = $conn->prepare("SELECT
    (SELECT COUNT(*) FROM courses WHERE instructor_id = :id) as course_count,
    (SELECT COUNT(DISTINCT uc.user_id) FROM user_courses uc JOIN courses c ON uc.course_id = c.id WHERE c.instructor_id = :id) as student_count,
    (SELECT COUNT(*) FROM assignments a JOIN courses c ON a.course_id = c.id WHERE c.instructor_id = :id) as assignment_count");
$stats->execute([':id' => $user_id]);
$stats = $stats->fetch(PDO::FETCH_ASSOC);

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    
    if ($full_name && $email) {
        $upd = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, bio = ? WHERE id = ?");
        $upd->execute([$full_name, $email, $phone, $bio, $user_id]);
        $_SESSION['full_name'] = $full_name;
        header('Location: /Website/profile-dosen?success=1');
        exit();
    }
}

$page_title = "Profil Dosen";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - SmartLearn Dosen</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --primary: #6f42c1; --primary-gradient: linear-gradient(135deg, #6f42c1 0%, #d63384 100%); }
        
        .profile-layout { display: grid; grid-template-columns: 350px 1fr; gap: 30px; }
        
        .profile-sidebar { background: var(--bg-card); border-radius: 20px; border: 1px solid var(--border); overflow: hidden; }
        .profile-cover { height: 120px; background: var(--primary-gradient); }
        .profile-avatar-section { text-align: center; padding: 0 20px 20px; margin-top: -60px; }
        .profile-avatar { width: 120px; height: 120px; border-radius: 50%; border: 5px solid var(--bg-card); object-fit: cover; }
        .profile-name { font-size: 22px; font-weight: 600; margin: 15px 0 5px; }
        .profile-email { font-size: 14px; color: var(--text-sub); margin-bottom: 15px; }
        .profile-role { display: inline-block; padding: 6px 20px; background: rgba(111,66,193,0.15); color: var(--primary); border-radius: 20px; font-size: 13px; }
        
        .profile-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; padding: 20px; border-top: 1px solid var(--border); }
        .stat-item { text-align: center; }
        .stat-item .value { font-size: 24px; font-weight: bold; color: var(--primary); }
        .stat-item .label { font-size: 11px; color: var(--text-sub); }
        
        .card { background: var(--bg-card); border-radius: 20px; border: 1px solid var(--border); padding: 25px; margin-bottom: 25px; }
        .card h2 { font-size: 18px; margin-bottom: 25px; display: flex; align-items: center; gap: 10px; }
        .card h2 i { color: var(--primary); }
        
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group.full { grid-column: span 2; }
        .form-group label { font-size: 14px; font-weight: 500; margin-bottom: 8px; }
        .form-group input, .form-group textarea { padding: 12px; border: 1px solid var(--border); border-radius: 10px; background: var(--bg-body); color: var(--text-main); }
        .form-group textarea { min-height: 100px; resize: vertical; margin-top: 5px; }
        
        .btn-save { display: inline-flex; align-items: center; gap: 8px; padding: 12px 30px; background: var(--primary); color: white; border: none; border-radius: 10px; font-weight: 600; cursor: pointer; margin-top: 20px; }
        
        @media (max-width: 1024px) { .profile-layout { grid-template-columns: 1fr; } .form-grid { grid-template-columns: 1fr; } .form-group.full { grid-column: span 1; } }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar-dosen.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar-dosen.php'; ?>
        
        <div class="content-area">
            <div class="profile-layout">
                <div class="profile-sidebar">
                    <div class="profile-cover"></div>
                    <div class="profile-avatar-section">
                        <img src="<?php echo $user_avatar; ?>" class="profile-avatar">
                        <h2 class="profile-name"><?php echo htmlspecialchars($user_name); ?></h2>
                        <p class="profile-email"><?php echo htmlspecialchars($user['email']); ?></p>
                        <span class="profile-role">Dosen</span>
                    </div>
                    <div class="profile-stats">
                        <div class="stat-item">
                            <div class="value"><?php echo $stats['course_count']; ?></div>
                            <div class="label">Kursus</div>
                        </div>
                        <div class="stat-item">
                            <div class="value"><?php echo $stats['student_count']; ?></div>
                            <div class="label">Mahasiswa</div>
                        </div>
                        <div class="stat-item">
                            <div class="value"><?php echo $stats['assignment_count']; ?></div>
                            <div class="label">Tugas</div>
                        </div>
                    </div>
                </div>
                
                <div>
                    <div class="card">
                        <h2><i class='bx bx-user'></i> Informasi Profil</h2>
                        <form method="POST">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Nama Lengkap</label>
                                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>No. Telepon</label>
                                    <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label>NIP</label>
                                    <input type="text" value="<?php echo htmlspecialchars($user['username'] ?? '-'); ?>" disabled>
                                </div>
                                <div class="form-group full">
                                    <label>Bio</label>
                                    <textarea name="bio"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            <button type="submit" class="btn-save"><i class='bx bx-save'></i> Simpan</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <script src="/Website/public/js/dashboard.js"></script>
    <?php if (isset($_GET['success'])): ?>
    <script>Swal.fire({title:'Berhasil!',text:'Profil diperbarui',icon:'success',timer:2000,showConfirmButton:false});</script>
    <?php endif; ?>
</body>
</html>