<?php
// reset-password.php - Password Reset Page
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once ROOT_PATH . 'config/database2.php';

$db = new Database2();
$conn = $db->getConnection();

$token = $_GET['token'] ?? '';
$error = '';
$success = '';
$valid_token = false;
$user_id = null;

// Validate token
if ($token) {
    $stmt = $conn->prepare("SELECT pr.*, u.email FROM password_resets pr JOIN users u ON pr.user_id = u.id WHERE pr.reset_token = ? AND pr.expires_at > NOW() AND pr.used = 0");
    $stmt->execute([$token]);
    $reset = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($reset) {
        $valid_token = true;
        $user_id = $reset['user_id'];
    } else {
        $error = 'Link reset password tidak valid atau sudah kadaluarsa.';
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid_token) {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (strlen($new_password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok!';
    } else {
        // Update password
        $hashed = password_hash($new_password, PASSWORD_BCRYPT);
        $conn->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hashed, $user_id]);
        
        // Mark token as used
        $conn->prepare("UPDATE password_resets SET used = 1 WHERE reset_token = ?")->execute([$token]);
        
        $success = 'Password berhasil diubah! Silakan login dengan password baru.';
        $valid_token = false; // Hide form
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - SmartLearn</title>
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
        .reset-box { 
            background: #fff; 
            border-radius: 30px; 
            box-shadow: 0 0 25px rgba(0, 0, 0, 0.15); 
            width: 100%; 
            max-width: 420px; 
            overflow: hidden; 
        }
        .reset-header { 
            background: linear-gradient(135deg, #4e6aff, #86b0ff); 
            padding: 35px; 
            text-align: center; 
            color: white; 
        }
        .reset-header i { font-size: 50px; margin-bottom: 15px; }
        .reset-header h1 { font-size: 24px; margin-bottom: 8px; }
        .reset-header p { opacity: 0.9; font-size: 14px; }
        .reset-body { padding: 35px; background: #f8faff; }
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
            color: #2b2b2b;
            outline: none;
        }
        .input-box input:focus { border-color: #5b8def; box-shadow: 0 0 6px rgba(91, 141, 239, 0.4); }
        .btn { 
            width: 100%; 
            padding: 14px; 
            background: linear-gradient(135deg, #4e6aff, #86b0ff); 
            color: white; 
            border: none; 
            border-radius: 10px; 
            font-size: 16px; 
            font-weight: 600; 
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn:hover { background: linear-gradient(135deg, #5a7aff, #9ec5ff); }
        .reset-footer { text-align: center; padding: 25px; border-top: 1px solid #e8ecf5; background: #fff; }
        .reset-footer a { color: #4e6aff; text-decoration: none; font-weight: 600; }
        .alert { padding: 14px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; display: flex; align-items: center; gap: 10px; }
        .alert-error { background: #fff5f5; color: #e53e3e; border: 1px solid #fc8181; }
        .alert-success { background: #f0fff4; color: #38a169; border: 1px solid #9ae6b4; }
    </style>
</head>
<body>
    <div class="reset-box">
        <div class="reset-header">
            <i class='bx bxs-key'></i>
            <h1>Reset Password</h1>
            <p>Buat password baru untuk akun Anda</p>
        </div>
        <div class="reset-body">
            <?php if ($error): ?><div class="alert alert-error"><i class='bx bxs-error-circle'></i> <?php echo $error; ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><i class='bx bxs-check-circle'></i> <?php echo $success; ?></div><?php endif; ?>
            
            <?php if ($valid_token): ?>
            <form method="POST">
                <div class="form-group">
                    <label>Password Baru</label>
                    <div class="input-box">
                        <input type="password" name="new_password" placeholder="Minimal 6 karakter" required minlength="6">
                        <i class='bx bxs-lock-alt'></i>
                    </div>
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password</label>
                    <div class="input-box">
                        <input type="password" name="confirm_password" placeholder="Ulangi password baru" required>
                        <i class='bx bxs-lock'></i>
                    </div>
                </div>
                <button type="submit" class="btn"><i class='bx bx-check'></i> Simpan Password Baru</button>
            </form>
            <?php elseif (!$success): ?>
            <p style="text-align: center; color: #718096;">Link reset password tidak valid atau sudah kadaluarsa.</p>
            <?php endif; ?>
        </div>
        <div class="reset-footer">
            <a href="/Website/login">← Kembali ke Login</a>
        </div>
    </div>
</body>
</html>