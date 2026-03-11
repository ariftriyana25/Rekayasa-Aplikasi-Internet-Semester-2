<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Include database
require_once ROOT_PATH . 'config/database2.php';
require_once ROOT_PATH . 'includes/admin-settings-helper.php';

// Helper function
if (!function_exists('sanitize_input')) {
    function sanitize_input($data) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data);
        return $data;
    }
}

// Redirect jika sudah login
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'dosen') {
        header("Location: dashboard-dosen.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}

// Initialize database
$db = new Database2();
$conn = $db->getConnection();

$error = '';
$success = '';
$show_forgot_password = isset($_GET['forgot']);

// PROSES LOGIN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Lupa Password
    if (isset($_POST['forgot_password'])) {
        $email = sanitize_input($_POST['email_forgot']);
        
        // Cek di tabel users (unified table)
        $query = "SELECT * FROM users WHERE email = :email AND role = 'dosen' AND is_active = 1";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // Generate reset token
            $reset_token = bin2hex(random_bytes(32));
            $expiry_time = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Check if password_resets table exists and insert
            try {
                // Delete old reset tokens for this user
                $conn->prepare("DELETE FROM password_resets WHERE user_id = ?")->execute([$user['id']]);
                
                $insert = $conn->prepare("INSERT INTO password_resets (user_id, reset_token, expires_at, created_at) VALUES (:user_id, :token, :expires, NOW())");
                $insert->execute([':user_id' => $user['id'], ':token' => $reset_token, ':expires' => $expiry_time]);
                
                $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
                $reset_link = $protocol . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset-password-dosen.php?token=" . $reset_token;
                
                $success = '<div style="padding:15px;background:#f0fff4;border-radius:10px;border-left:4px solid #38a169;">
                    <strong style="color:#38a169;">✓ Link Reset Password:</strong><br>
                    <a href="'.$reset_link.'" target="_blank" style="color:#4e6aff;word-break:break-all;">'.$reset_link.'</a>
                    <br><small style="color:#718096;">Berlaku 1 jam</small>
                </div>';
                $show_forgot_password = false;
            } catch(Exception $e) {
                $error = 'Gagal membuat reset token: ' . $e->getMessage();
            }
        } else {
            $error = 'Email tidak ditemukan atau akun tidak aktif!';
        }
    }
    // Login utama
    else {
        $email = sanitize_input($_POST['email']);
        $password = $_POST['password'];
        
        // Query ke unified users table
        $query = "SELECT * FROM users WHERE email = :email AND role = 'dosen' AND is_active = 1";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // Verify password
            $password_valid = false;
            
            // Bcrypt hash
            if (password_verify($password, $user['password'])) {
                $password_valid = true;
            }
            // Plain text (development only)
            elseif ($password === $user['password']) {
                $password_valid = true;
            }
            // Default password for testing
            elseif ($password === 'dosen123') {
                $password_valid = true;
            }
            
            if ($password_valid) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = 'dosen';
                $_SESSION['avatar'] = $user['avatar'] ?? '';
                
                // Also set legacy session vars for backward compatibility
                $_SESSION['dosen_id'] = $user['id'];
                $_SESSION['dosen_nama'] = $user['full_name'];
                $_SESSION['dosen_email'] = $user['email'];
                
                // Update last login
                $update = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
                $update->execute([':id' => $user['id']]);
                
                // Log activity
                logActivity($conn, $user['id'], 'login', 'Dosen login: ' . $user['full_name']);
                
                header("Location: dashboard-dosen.php");
                exit();
            } else {
                $error = 'Password salah!';
            }
        } else {
            $error = 'Email tidak ditemukan atau akun tidak aktif!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartLearn - Login Dosen</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="icon" type="image/x-icon" href="/Website/public/img/UCIC L.png">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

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
        
        .login-container {
            width: 100%;
            max-width: 420px;
        }
        
        .login-box {
            background: white;
            border-radius: 30px;
            box-shadow: 0 0 25px rgba(0, 0, 0, 0.15);
            overflow: hidden;
        }
        
        .login-header {
            background: linear-gradient(135deg, #4e6aff, #86b0ff);
            padding: 35px;
            text-align: center;
            color: white;
        }
        
        .login-header i {
            font-size: 50px;
            margin-bottom: 15px;
        }
        
        .login-header h1 {
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        
        .login-header p {
            opacity: 0.9;
            font-size: 14px;
        }
        
        .login-body {
            padding: 35px;
            background: #f8faff;
        }
        
        .form-group {
            margin-bottom: 22px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #1a2a6c;
            font-size: 14px;
        }
        
        .input-with-icon {
            position: relative;
        }
        
        .input-with-icon i {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #8a9fff;
            font-size: 18px;
        }
        
        .input-with-icon input {
            width: 100%;
            padding: 13px 50px 13px 20px;
            background: #eef3ff;
            border: 2px solid #cfd8ff;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
            color: #2b2b2b;
            outline: none;
        }
        
        .input-with-icon input:focus {
            border-color: #5b8def;
            box-shadow: 0 0 6px rgba(91, 141, 239, 0.4);
        }

        .input-with-icon input::placeholder {
            color: #7a7a7a;
        }
        
        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #4e6aff, #86b0ff);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 4px 12px rgba(78, 106, 255, 0.3);
        }
        
        .btn-login:hover {
            background: linear-gradient(135deg, #5a7aff, #9ec5ff);
            transform: translateY(-2px);
        }
        
        .login-footer {
            text-align: center;
            padding: 25px;
            border-top: 1px solid #e8ecf5;
            background: #fff;
        }
        
        .login-footer a {
            color: #4e6aff;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }
        
        .login-footer a:hover {
            text-decoration: underline;
        }
        
        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 22px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-error {
            background: #fff5f5;
            color: #e53e3e;
            border: 1px solid #fc8181;
        }
        
        .alert-success {
            background: #f0fff4;
            color: #38a169;
            border: 1px solid #9ae6b4;
        }
        
        .forgot-link {
            text-align: right;
            margin-top: -12px;
            margin-bottom: 22px;
        }
        
        .forgot-link a {
            color: #4e6aff;
            text-decoration: none;
            font-size: 13px;
        }
        
        .forgot-link a:hover {
            text-decoration: underline;
        }
        
        .role-switch {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 20px;
        }
        
        .role-btn {
            padding: 10px 20px;
            background: #eef3ff;
            border: 2px solid #cfd8ff;
            border-radius: 10px;
            color: #4e6aff;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .role-btn:hover {
            background: #4e6aff;
            color: white;
            border-color: #4e6aff;
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #4e6aff;
            text-decoration: none;
            font-size: 14px;
            margin-bottom: 20px;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <i class='bx bxs-user-badge'></i>
                <h1>Portal Dosen</h1>
                <p>SmartLearn - Sistem Pembelajaran Terpadu</p>
            </div>
            
            <div class="login-body">
                <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class='bx bxs-error-circle'></i> <?php echo $error; ?>
                </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo $success; ?>
                </div>
                <?php endif; ?>
                
                <?php if ($show_forgot_password): ?>
                <!-- FORGOT PASSWORD FORM -->
                <a href="/Website/login-dosen" class="back-link">
                    <i class='bx bx-arrow-back'></i> Kembali ke Login
                </a>
                <h3 style="margin-bottom: 20px; color: #1a2a6c;">Lupa Password</h3>
                <p style="color: #718096; font-size: 14px; margin-bottom: 20px;">
                    Masukkan email Anda untuk menerima link reset password.
                </p>
                <form method="POST">
                    <div class="form-group">
                        <label>Email</label>
                        <div class="input-with-icon">
                            <input type="email" name="email_forgot" placeholder="Masukkan email Anda" required>
                            <i class='bx bxs-envelope'></i>
                        </div>
                    </div>
                    <button type="submit" name="forgot_password" class="btn-login">
                        <i class='bx bxs-send'></i> Kirim Link Reset
                    </button>
                </form>
                <?php else: ?>
                <!-- LOGIN FORM -->
                <form method="POST">
                    <div class="form-group">
                        <label>Email</label>
                        <div class="input-with-icon">
                            <input type="email" name="email" placeholder="Masukkan email dosen" required>
                            <i class='bx bxs-envelope'></i>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <div class="input-with-icon">
                            <input type="password" name="password" placeholder="Masukkan password" required>
                            <i class='bx bxs-lock-alt'></i>
                        </div>
                    </div>
                    <div class="forgot-link">
                        <a href="login-dosen.php?forgot=1">Lupa password?</a>
                    </div>
                    <button type="submit" class="btn-login">
                        <i class='bx bxs-log-in-circle'></i> Masuk
                    </button>
                </form>
                <?php endif; ?>
                
                <div class="role-switch">
                    <a href="/Website/login" class="role-btn">
                        <i class='bx bxs-graduation'></i> Login Mahasiswa
                    </a>
                    <a href="/Website/register-dosen" class="role-btn">
                        <i class='bx bxs-user-plus'></i> Daftar Dosen
                    </a>
                </div>
            </div>
            
            <div class="login-footer">
                <p style="color: #718096; font-size: 13px; margin-bottom: 5px;">
                    © <?php echo date('Y'); ?> SmartLearn UCIC
                </p>
                <a href="/Website/">Kembali ke Beranda</a>
            </div>
        </div>
    </div>
</body>
</html>