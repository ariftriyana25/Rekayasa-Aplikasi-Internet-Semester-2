<?php
// register-dosen.php - Lecturer Registration
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'dosen') {
    header('Location: /Website/dashboard-dosen');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
$db = new Database2();
$conn = $db->getConnection();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $nip = trim($_POST['nip'] ?? '');
    
    if (empty($full_name) || empty($email) || empty($password)) {
        $error = 'Semua field wajib diisi!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak cocok!';
    } else {
        // Check if email exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'Email sudah terdaftar!';
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            // Fixed: removed 'username' column since it doesn't exist in schema
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role, bio, is_active, created_at) VALUES (?, ?, ?, 'dosen', ?, 1, NOW())");
            $bio = $nip ? "NIP: $nip" : null;
            $stmt->execute([$full_name, $email, $hashed, $bio]);
            $new_id = $conn->lastInsertId();
            
            // Create default settings
            $conn->prepare("INSERT INTO settings (user_id, theme, ai_assistant_enabled, notifications_enabled) VALUES (?, 'light', 1, 1)")->execute([$new_id]);
            
            // Welcome notification
            $conn->prepare("INSERT INTO notifications (user_id, title, message, type, created_at) VALUES (?, 'Selamat Bergabung!', 'Selamat datang di SmartLearn. Mulai buat kursus pertama Anda!', 'success', NOW())")->execute([$new_id]);
            
            $success = 'Registrasi berhasil! Silakan login.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Dosen - SmartLearn</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { 
            background-image: linear-gradient(rgba(63, 63, 63, 0.4), rgba(13, 13, 13, 0.7)), url("/Website/public/images/Quiz-bg.jpg");
            background-size: cover;
            background-position: center;
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            padding: 20px; 
        }
        .register-box { 
            background: #fff; 
            border-radius: 30px; 
            box-shadow: 0 0 25px rgba(0, 0, 0, 0.15); 
            width: 100%; 
            max-width: 450px; 
            overflow: hidden; 
        }
        .register-header { 
            background: linear-gradient(135deg, #4e6aff, #86b0ff); 
            padding: 35px; 
            text-align: center; 
            color: white; 
        }
        .register-header i { font-size: 50px; margin-bottom: 15px; }
        .register-header h1 { font-size: 26px; margin-bottom: 8px; }
        .register-header p { opacity: 0.9; font-size: 14px; }
        .register-body { padding: 35px; background: #f8faff; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #1a2a6c; font-size: 14px; }
        .input-box { position: relative; }
        .input-box i { position: absolute; right: 20px; top: 50%; transform: translateY(-50%); color: #8a9fff; font-size: 18px; }
        .input-box input { 
            width: 100%; 
            padding: 13px 50px 13px 20px; 
            background: #eef3ff; 
            border: 2px solid #cfd8ff; 
            border-radius: 10px; 
            font-size: 15px; 
            transition: 0.3s; 
            color: #2b2b2b;
            outline: none;
        }
        .input-box input:focus { border-color: #5b8def; box-shadow: 0 0 6px rgba(91, 141, 239, 0.4); }
        .input-box input::placeholder { color: #7a7a7a; }
        .btn-register { 
            width: 100%; 
            padding: 14px; 
            background: linear-gradient(135deg, #4e6aff, #86b0ff); 
            color: white; 
            border: none; 
            border-radius: 10px; 
            font-size: 16px; 
            font-weight: 600; 
            cursor: pointer; 
            transition: 0.3s;
            box-shadow: 0 4px 12px rgba(78, 106, 255, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-register:hover { background: linear-gradient(135deg, #5a7aff, #9ec5ff); transform: translateY(-2px); }
        .register-footer { text-align: center; padding: 25px; border-top: 1px solid #e8ecf5; background: #fff; }
        .register-footer a { color: #4e6aff; text-decoration: none; font-weight: 600; }
        .register-footer a:hover { text-decoration: underline; }
        .alert { padding: 14px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; display: flex; align-items: center; gap: 10px; }
        .alert-error { background: #fff5f5; color: #e53e3e; border: 1px solid #fc8181; }
        .alert-success { background: #f0fff4; color: #38a169; border: 1px solid #9ae6b4; }
    </style>
</head>
<body>
    <div class="register-box">
        <div class="register-header">
            <i class='bx bxs-user-plus'></i>
            <h1>Daftar Dosen</h1>
            <p>Buat akun dosen SmartLearn</p>
        </div>
        <div class="register-body">
            <?php if ($error): ?><div class="alert alert-error"><i class='bx bxs-error-circle'></i> <?php echo $error; ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><i class='bx bxs-check-circle'></i> <?php echo $success; ?></div><?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label>Nama Lengkap *</label>
                    <div class="input-box">
                        <input type="text" name="full_name" placeholder="Masukkan nama lengkap" required>
                        <i class='bx bxs-user'></i>
                    </div>
                </div>
                <div class="form-group">
                    <label>NIP (Opsional)</label>
                    <div class="input-box">
                        <input type="text" name="nip" placeholder="Masukkan NIP">
                        <i class='bx bxs-id-card'></i>
                    </div>
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <div class="input-box">
                        <input type="email" name="email" placeholder="Masukkan email" required>
                        <i class='bx bxs-envelope'></i>
                    </div>
                </div>
                <div class="form-group">
                    <label>Password *</label>
                    <div class="input-box">
                        <input type="password" name="password" placeholder="Minimal 6 karakter" required minlength="6">
                        <i class='bx bxs-lock-alt'></i>
                    </div>
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password *</label>
                    <div class="input-box">
                        <input type="password" name="confirm_password" placeholder="Ulangi password" required>
                        <i class='bx bxs-lock'></i>
                    </div>
                </div>
                <button type="submit" class="btn-register"><i class='bx bxs-user-plus'></i> Daftar</button>
            </form>
        </div>
        <div class="register-footer">
            <p>Sudah punya akun? <a href="/Website/login-dosen">Login Dosen</a></p>
            <p style="margin-top: 10px;"><a href="/Website/login">Login Mahasiswa</a></p>
        </div>
    </div>
</body>
</html>
