<?php
// profile.php - Student Profile Page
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
$notif_count = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$notif_count->execute([$user_id]);
$notification_count = $notif_count->fetchColumn() ?: 0;

// Stats
$stats_query = "SELECT 
                (SELECT COUNT(*) FROM user_courses WHERE user_id = :user_id) as enrolled_courses,
                (SELECT COUNT(*) FROM assignment_submissions WHERE user_id = :user_id) as submitted_assignments,
                (SELECT AVG(grade) FROM assignment_submissions WHERE user_id = :user_id AND grade IS NOT NULL) as avg_grade,
                (SELECT AVG(progress) FROM user_courses WHERE user_id = :user_id) as avg_progress";
$stmt = $conn->prepare($stats_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    
    if (!empty($full_name) && !empty($email)) {
        $update = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, bio = ? WHERE id = ?");
        $update->execute([$full_name, $email, $phone, $bio, $user_id]);
        
        $_SESSION['full_name'] = $full_name;
        header('Location: /Website/profile?success=1');
        exit();
    }
}

$page_title = "Profil Saya";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .profile-content {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 30px;
        }
        
        .profile-sidebar {
            background: var(--bg-card);
            border-radius: 20px;
            border: 1px solid var(--border);
            overflow: hidden;
        }
        
        .profile-cover {
            height: 120px;
            background: linear-gradient(135deg, #4e73df 0%, #1cc88a 100%);
        }
        
        .profile-avatar-section {
            text-align: center;
            padding: 0 20px 20px;
            margin-top: -60px;
        }
        
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 5px solid var(--bg-card);
            object-fit: cover;
            margin-bottom: 15px;
        }
        
        .profile-name {
            font-size: 22px;
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 5px;
        }
        
        .profile-email {
            font-size: 14px;
            color: var(--text-sub);
            margin-bottom: 15px;
        }
        
        .profile-role {
            display: inline-block;
            padding: 6px 20px;
            background: rgba(78, 115, 223, 0.15);
            color: var(--primary);
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
        }
        
        .profile-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            padding: 20px;
            border-top: 1px solid var(--border);
        }
        
        .stat-item {
            text-align: center;
            padding: 15px;
            background: var(--bg-body);
            border-radius: 12px;
        }
        
        .stat-item .value {
            font-size: 28px;
            font-weight: bold;
            color: var(--primary);
        }
        
        .stat-item .label {
            font-size: 12px;
            color: var(--text-sub);
            margin-top: 5px;
        }
        
        .profile-main {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }
        
        .card {
            background: var(--bg-card);
            border-radius: 20px;
            border: 1px solid var(--border);
            padding: 25px;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .card-header h2 {
            font-size: 18px;
            color: var(--text-main);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group.full-width {
            grid-column: span 2;
        }
        
        .form-group label {
            font-size: 14px;
            font-weight: 500;
            color: var(--text-main);
            margin-bottom: 8px;
        }
        
        .form-group input,
        .form-group textarea {
            padding: 12px 15px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--bg-body);
            color: var(--text-main);
            font-size: 14px;
            transition: 0.3s;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
            margin-top: 5px;
        }
        
        .btn-submit {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 30px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 20px;
        }
        
        .btn-submit:hover {
            background: #3d5fc4;
            transform: translateY(-2px);
        }
        
        .joined-date {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 15px 20px;
            color: var(--text-sub);
            font-size: 13px;
            border-top: 1px solid var(--border);
        }
        
        .joined-date i {
            color: var(--primary);
        }
        
        @media (max-width: 1024px) {
            .profile-content {
                grid-template-columns: 1fr;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-group.full-width {
                grid-column: span 1;
            }
        }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar.php'; ?>
        
        <div class="content-area">
            <div class="profile-content">
                <!-- Left Sidebar -->
                <div class="profile-sidebar">
                    <div class="profile-cover"></div>
                    <div class="profile-avatar-section">
                        <img src="<?php echo $user_avatar; ?>" alt="" class="profile-avatar">
                        <h2 class="profile-name"><?php echo htmlspecialchars($user_name); ?></h2>
                        <p class="profile-email"><?php echo htmlspecialchars($user['email']); ?></p>
                        <span class="profile-role">Mahasiswa</span>
                    </div>
                    <div class="profile-stats">
                        <div class="stat-item">
                            <div class="value"><?php echo $stats['enrolled_courses'] ?? 0; ?></div>
                            <div class="label">Kursus</div>
                        </div>
                        <div class="stat-item">
                            <div class="value"><?php echo round($stats['avg_grade'] ?? 0); ?></div>
                            <div class="label">Rata-rata Nilai</div>
                        </div>
                        <div class="stat-item">
                            <div class="value"><?php echo $stats['submitted_assignments'] ?? 0; ?></div>
                            <div class="label">Tugas Dikumpul</div>
                        </div>
                        <div class="stat-item">
                            <div class="value"><?php echo round($stats['avg_progress'] ?? 0); ?>%</div>
                            <div class="label">Progress</div>
                        </div>
                    </div>
                    <div class="joined-date">
                        <i class='bx bx-calendar'></i>
                        Bergabung <?php echo date('d F Y', strtotime($user['created_at'])); ?>
                    </div>
                </div>
                
                <!-- Main Content -->
                <div class="profile-main">
                    <div class="card">
                        <div class="card-header">
                            <h2><i class='bx bx-user'></i> Informasi Profil</h2>
                        </div>
                        <form method="POST">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Nama Lengkap *</label>
                                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Email *</label>
                                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>No. Telepon</label>
                                    <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="+62 xxx xxxx xxxx">
                                </div>
                                <div class="form-group">
                                    <label>NIM / Username</label>
                                    <input type="text" value="<?php echo htmlspecialchars($user['username'] ?? $user['id']); ?>" disabled>
                                </div>
                                <div class="form-group full-width">
                                    <label>Bio</label>
                                    <textarea name="bio" placeholder="Ceritakan sedikit tentang diri Anda..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            <button type="submit" class="btn-submit">
                                <i class='bx bx-save'></i> Simpan Perubahan
                            </button>
                        </form>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h2><i class='bx bx-lock-alt'></i> Keamanan Akun</h2>
                        </div>
                        <p style="color: var(--text-sub); margin-bottom: 20px;">Untuk mengubah password atau pengaturan keamanan lainnya, silakan kunjungi halaman Pengaturan.</p>
                        <a href="/Website/settings" class="btn-submit" style="background: var(--bg-body); color: var(--text-main); border: 1px solid var(--border);">
                            <i class='bx bx-cog'></i> Buka Pengaturan
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <script src="/Website/public/js/dashboard.js"></script>
    <?php if (isset($_GET['success'])): ?>
    <script>
        Swal.fire({
            title: 'Berhasil!',
            text: 'Profil berhasil diperbarui.',
            icon: 'success',
            timer: 2000,
            showConfirmButton: false
        });
    </script>
    <?php endif; ?>
</body>
</html>