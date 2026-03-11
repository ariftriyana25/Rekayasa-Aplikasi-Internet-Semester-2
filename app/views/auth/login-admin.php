<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once ROOT_PATH . 'config/database2.php';

// Redirect if already logged in as admin
if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header("Location: dashboard-admin.php");
    exit();
}

$db = new Database2();
$conn = $db->getConnection();

$error = '';

// Process Login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(htmlspecialchars($_POST['email']));
    $password = $_POST['password'];
    
    $query = "SELECT * FROM users WHERE email = :email AND role = 'admin' AND is_active = 1";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        $password_valid = password_verify($password, $user['password']) || $password === $user['password'];
        
        if ($password_valid) {
            // Log activity
            try {
                $log = $conn->prepare("INSERT INTO activity_log (user_id, action, description, ip_address) VALUES (?, 'login', 'Admin login', ?)");
                $log->execute([$user['id'], $_SERVER['REMOTE_ADDR']]);
            } catch(Exception $e) {}
            
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = 'admin';
            $_SESSION['avatar'] = $user['avatar'] ?? '';
            
            header("Location: dashboard-admin.php");
            exit();
        } else {
            $error = 'Password salah!';
        }
    } else {
        $error = 'Email tidak ditemukan atau bukan admin!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartLearn - Login Admin</title>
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
        
        .admin-badge {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1px;
            margin-top: 10px;
        }
        
        .security-note {
            margin-top: 15px;
            padding: 12px;
            background: #e0f2fe;
            border-radius: 8px;
            font-size: 12px;
            color: #0369a1;
            display: flex;
            align-items: center;
            gap: 8px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <i class='bx bxs-graduation'></i>
                <h1>Admin Panel</h1>
                <p>SmartLearn Management System</p>
                <div class="admin-badge">ADMINISTRATOR</div>
            </div>
            
            <div class="login-body">
                <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class='bx bx-error-circle'></i>
                    <?php echo $error; ?>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Email Administrator</label>
                        <div class="input-with-icon">
                            <input type="email" name="email" placeholder="admin@ucic.ac.id" required>
                            <i class='bx bx-envelope'></i>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Password</label>
                        <div class="input-with-icon">
                            <input type="password" name="password" id="password" placeholder="••••••••" required>
                            <i class='bx bx-lock-alt toggle-password' onclick="togglePassword()" style="cursor:pointer;"></i>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-login">
                        <i class='bx bx-log-in'></i>
                        Masuk ke Admin Panel
                    </button>
                    
                    <div class="security-note">
                        <i class='bx bxs-lock-alt'></i>
                        Area ini hanya untuk administrator. Semua aktivitas dicatat.
                    </div>
                </form>
            </div>
            
            <div class="login-footer">
                <div class="role-switch">
                    <a href="/Website/login" class="role-btn">
                        <i class='bx bxs-user'></i> Login Mahasiswa
                    </a>
                    <a href="/Website/login-dosen" class="role-btn">
                        <i class='bx bxs-user-badge'></i> Login Dosen
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function togglePassword() {
            const pwd = document.getElementById('password');
            const icon = document.querySelector('.toggle-password');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                icon.className = 'bx bx-show toggle-password';
            } else {
                pwd.type = 'password';
                icon.className = 'bx bx-lock-alt toggle-password';
            }
        }
    </script>
</body>
</html>
