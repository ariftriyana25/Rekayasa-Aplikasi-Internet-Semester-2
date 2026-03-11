<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once ROOT_PATH . 'config/database2.php';

// Initialize database
$db = new Database2();
$conn = $db->getConnection();

$error = '';
$success = '';
$token = isset($_GET['token']) ? $_GET['token'] : '';
$email = '';
$user_id = null;
$valid_token = false;

// Cek jika token ada
if ($token) {
    try {
        // Cari token di tabel password_resets dengan join ke users (dosen only)
        $query = "SELECT pr.*, u.email, u.id as user_id, u.full_name 
                  FROM password_resets pr 
                  JOIN users u ON pr.user_id = u.id 
                  WHERE pr.reset_token = :token 
                  AND pr.expires_at > NOW() 
                  AND u.role = 'dosen'
                  AND u.is_active = 1";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':token', $token);
        $stmt->execute();
        $reset_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$reset_data) {
            $error = 'Token reset password tidak valid atau sudah kadaluarsa!';
            $token = ''; // Reset token karena tidak valid
        } else {
            $email = $reset_data['email'];
            $user_id = $reset_data['user_id'];
            $valid_token = true;
        }
    } catch(PDOException $e) {
        $error = 'Terjadi kesalahan sistem. Silakan coba lagi atau hubungi administrator.';
        $token = '';
    }
} else {
    $error = 'Token reset password tidak ditemukan!';
}

// PROSES RESET PASSWORD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid_token && $user_id) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validasi password
    if (strlen($new_password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Password dan konfirmasi password tidak cocok!';
    } else {
        // Hash password baru
        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
        
        // Update password di tabel users
        try {
            $update_query = "UPDATE users SET password = :password WHERE id = :user_id";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bindParam(':password', $hashed_password);
            $update_stmt->bindParam(':user_id', $user_id);
            $update_stmt->execute();
            
            // Hapus token yang sudah digunakan
            $delete_query = "DELETE FROM password_resets WHERE user_id = :user_id";
            $delete_stmt = $conn->prepare($delete_query);
            $delete_stmt->bindParam(':user_id', $user_id);
            $delete_stmt->execute();
            
            $success = '<div style="text-align: center; padding: 15px; background: #f0fff4; border-radius: 8px; border-left: 4px solid #38a169; margin: 15px 0;">
                           <i class="bx bx-check-circle" style="color: #38a169; font-size: 24px; display: block; margin-bottom: 10px;"></i>
                           <strong style="color: #276749; font-size: 16px;">Password berhasil direset!</strong><br>
                           <p style="margin-top: 10px;">Silakan login dengan password baru Anda.</p>
                           <a href="/Website/login-dosen" style="display: inline-block; margin-top: 15px; padding: 10px 20px; background: #38a169; color: white; text-decoration: none; border-radius: 5px; font-weight: 600;">
                               <i class="bx bx-log-in"></i> Login Sekarang
                           </a>
                        </div>';
            $token = ''; // Reset token setelah berhasil
            $valid_token = false;
            
        } catch(PDOException $e) {
            $error = 'Terjadi kesalahan saat mereset password. Silakan coba lagi.';
        }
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
    <link rel="icon" type="image/x-icon" href="/Website/public/img/UCIC L.png">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap');
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        body {
            background: linear-gradient(rgba(63, 63, 63, 0.4), rgba(13, 13, 13, 0.7)), url("/Website/public/images/Quiz-bg.jpg");
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 15px;
        }
        
        .reset-container {
            width: 100%;
            max-width: 400px;
            margin: auto;
        }
        
        .reset-box {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            width: 100%;
            overflow: hidden;
            border: 1px solid rgba(100, 149, 237, 0.1);
        }
        
        .reset-header {
            background: linear-gradient(135deg, #6495ed 0%, #4682b4 100%);
            padding: 25px 25px;
            text-align: center;
            color: white;
        }
        
        .reset-header h1 {
            margin: 0 0 6px 0;
            font-size: 22px;
            font-weight: 700;
        }
        
        .reset-header p {
            margin: 0;
            opacity: 0.95;
            font-size: 13px;
            font-weight: 400;
        }
        
        .reset-header i {
            font-size: 36px;
            margin-bottom: 12px;
            display: block;
            color: white;
        }
        
        .reset-body {
            padding: 25px 25px;
        }
        
        .form-group {
            margin-bottom: 18px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: #4a5568;
            font-size: 13px;
        }
        
        .input-with-icon {
            position: relative;
        }
        
        .input-with-icon i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #90a4ae;
            font-size: 16px;
        }
        
        .input-with-icon input {
            width: 100%;
            padding: 12px 14px 12px 42px;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s;
            background: #f8fafc;
            color: #2d3748;
        }
        
        .input-with-icon input:focus {
            border-color: #6495ed;
            background: white;
            box-shadow: 0 0 0 2px rgba(100, 149, 237, 0.15);
            outline: none;
        }
        
        .btn-reset {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #6495ed 0%, #4682b4 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 8px;
        }
        
        .btn-reset:hover {
            background: linear-gradient(135deg, #4682b4 0%, #357abd 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(100, 149, 237, 0.25);
        }
        
        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #718096 0%, #4a5568 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 8px;
            text-decoration: none;
        }
        
        .btn-login:hover {
            background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(74, 85, 104, 0.25);
        }
        
        .reset-footer {
            text-align: center;
            padding: 18px 25px;
            border-top: 1px solid #f1f5f9;
            background: #f8fafc;
            border-radius: 0 0 20px 20px;
        }
        
        .reset-footer p {
            font-size: 12px;
            color: #718096;
            margin: 3px 0;
        }
        
        .reset-footer a {
            color: #6495ed;
            text-decoration: none;
            font-weight: 600;
            font-size: 12px;
            transition: color 0.3s;
        }
        
        .reset-footer a:hover {
            color: #4682b4;
            text-decoration: underline;
        }
        
        .alert-error {
            background: linear-gradient(135deg, #fff5f5 0%, #fed7d7 100%);
            color: #e53e3e;
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 18px;
            border: 1px solid #fc8181;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #f0fff4 0%, #c6f6d5 100%);
            color: #38a169;
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 18px;
            border: 1px solid #9ae6b4;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .alert-info {
            background: linear-gradient(135deg, #ebf8ff 0%, #bee3f8 100%);
            color: #3182ce;
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 18px;
            border: 1px solid #90cdf4;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .logo-brand {
            text-align: center;
            margin-bottom: 5px;
        }
        
        .logo-brand span {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
            letter-spacing: 0.5px;
        }
        
        .token-info {
            background: #f8fafc;
            border-radius: 8px;
            padding: 14px;
            margin-bottom: 18px;
            font-size: 12px;
            color: #4a5568;
            border-left: 4px solid #6495ed;
            word-break: break-all;
        }
        
        .password-strength {
            font-size: 12px;
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .strength-weak { color: #e53e3e; }
        .strength-medium { color: #d69e2e; }
        .strength-strong { color: #38a169; }
        
        @media (max-width: 480px) {
            body {
                padding: 10px;
                align-items: flex-start;
                padding-top: 20px;
            }
            
            .reset-container {
                max-width: 100%;
            }
            
            .reset-box {
                border-radius: 18px;
            }
            
            .reset-header, .reset-body {
                padding: 22px 20px;
            }
            
            .reset-header h1 {
                font-size: 20px;
            }
            
            .reset-header p {
                font-size: 12px;
            }
            
            .reset-header i {
                font-size: 32px;
                margin-bottom: 10px;
            }
            
            .form-group {
                margin-bottom: 16px;
            }
            
            .form-group label {
                font-size: 12px;
            }
            
            .input-with-icon input {
                padding: 11px 12px 11px 40px;
                font-size: 13px;
            }
            
            .input-with-icon i {
                font-size: 15px;
                left: 12px;
            }
            
            .btn-reset, .btn-login {
                padding: 13px;
                font-size: 13px;
            }
            
            .reset-footer {
                padding: 16px 20px;
            }
            
            .reset-footer p {
                font-size: 11px;
            }
            
            .reset-footer a {
                font-size: 11px;
            }
            
            .alert-error, .alert-success, .alert-info {
                padding: 11px 12px;
                font-size: 12px;
                margin-bottom: 16px;
            }
            
            .token-info {
                padding: 12px;
                font-size: 11px;
            }
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="reset-box">
            <div class="reset-header">
                <div class="logo-brand">
                    <span>UNIVERSITAS CATUR INSAN CENDEKIA</span>
                </div>
                <i class='bx bx-key'></i>
                <h1>Reset Password</h1>
                <p>Atur password baru untuk akun dosen Anda</p>
            </div>
            
            <div class="reset-body">
                <?php if ($error): ?>
                    <div class="alert-error">
                        <i class='bx bx-error-circle'></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <?php echo $success; ?>
                <?php endif; ?>
                
                <?php if ($valid_token): ?>
                    <div class="token-info">
                        <strong><i class='bx bx-info-circle'></i> Reset password untuk:</strong><br>
                        Email: <?php echo htmlspecialchars($email); ?><br>
                        Token: <?php echo substr($_GET['token'] ?? '', 0, 20) . '...'; ?>
                    </div>
                    
                    <form method="POST" action="" id="resetForm">
                        <div class="form-group">
                            <label>Password Baru</label>
                            <div class="input-with-icon">
                                <i class='bx bx-lock-alt'></i>
                                <input type="password" name="new_password" id="new_password" placeholder="Minimal 6 karakter" required minlength="6">
                            </div>
                            <div class="password-strength">
                                <i class='bx bx-shield'></i>
                                <span id="passwordStrength">Kekuatan password</span>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Konfirmasi Password</label>
                            <div class="input-with-icon">
                                <i class='bx bx-lock-alt'></i>
                                <input type="password" name="confirm_password" id="confirm_password" placeholder="Ulangi password baru" required minlength="6">
                            </div>
                            <div id="passwordMatch" class="password-strength">
                                <i class='bx bx-check'></i>
                                <span>Password harus cocok</span>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-reset">
                            <i class='bx bx-refresh'></i>
                            Reset Password
                        </button>
                    </form>
                <?php else: ?>
                    <div class="alert-info">
                        <i class='bx bx-info-circle'></i>
                        Token reset password tidak valid, sudah kadaluarsa, atau password sudah berhasil direset.
                    </div>
                    
                    <a href="/Website/login-dosen" class="btn-login">
                        <i class='bx bx-log-in'></i>
                        Kembali ke Login
                    </a>
                    
                    <div style="text-align: center; margin-top: 15px;">
                        <a href="login-dosen.php?forgot=true">Minta link reset password baru</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="reset-footer">
                <p>© 2025 SmartLearn - Universitas Catur Insan Cendekia</p>
                <p style="margin-top: 6px;">
                    Muhammad Arif Triyana | hairift@gmail.com
                </p>
            </div>
        </div>
    </div>
    
    <script>
        // Password strength checker
        const passwordInput = document.getElementById('new_password');
        const confirmInput = document.getElementById('confirm_password');
        const strengthText = document.getElementById('passwordStrength');
        const matchText = document.getElementById('passwordMatch');
        
        if (passwordInput) {
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                let strengthClass = 'strength-weak';
                let strengthMessage = 'Lemah';
                
                // Check password strength
                if (password.length >= 6) strength++;
                if (password.length >= 8) strength++;
                if (/[A-Z]/.test(password)) strength++;
                if (/[0-9]/.test(password)) strength++;
                if (/[^A-Za-z0-9]/.test(password)) strength++;
                
                if (strength <= 2) {
                    strengthClass = 'strength-weak';
                    strengthMessage = 'Lemah';
                } else if (strength <= 4) {
                    strengthClass = 'strength-medium';
                    strengthMessage = 'Sedang';
                } else {
                    strengthClass = 'strength-strong';
                    strengthMessage = 'Kuat';
                }
                
                strengthText.innerHTML = '<i class="bx bx-shield"></i> Kekuatan password: <span class="' + strengthClass + '">' + strengthMessage + '</span>';
                strengthText.className = 'password-strength ' + strengthClass;
                
                // Check password match
                if (confirmInput && confirmInput.value) {
                    checkPasswordMatch();
                }
            });
        }
        
        if (confirmInput) {
            confirmInput.addEventListener('input', checkPasswordMatch);
        }
        
        function checkPasswordMatch() {
            if (passwordInput && confirmInput) {
                if (confirmInput.value === passwordInput.value) {
                    matchText.innerHTML = '<i class="bx bx-check-circle" style="color:#38a169"></i> Password cocok';
                    matchText.style.color = '#38a169';
                } else {
                    matchText.innerHTML = '<i class="bx bx-x-circle" style="color:#e53e3e"></i> Password tidak cocok';
                    matchText.style.color = '#e53e3e';
                }
            }
        }
        
        // Show password toggle
        const passwordIcons = document.querySelectorAll('.input-with-icon i.bx-lock-alt');
        passwordIcons.forEach(icon => {
            icon.style.cursor = 'pointer';
            icon.title = 'Klik untuk menampilkan/sembunyikan password';
            
            icon.addEventListener('click', function() {
                const input = this.parentElement.querySelector('input');
                if (input.type === 'password') {
                    input.type = 'text';
                    this.className = 'bx bx-show';
                } else {
                    input.type = 'password';
                    this.className = 'bx bx-lock-alt';
                }
            });
        });
        
        // Form validation
        const form = document.getElementById('resetForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                const newPassword = document.getElementById('new_password').value;
                const confirmPassword = document.getElementById('confirm_password').value;
                
                if (newPassword.length < 6) {
                    e.preventDefault();
                    alert('Password minimal 6 karakter!');
                    return false;
                }
                
                if (newPassword !== confirmPassword) {
                    e.preventDefault();
                    alert('Password dan konfirmasi password tidak cocok!');
                    return false;
                }
                
                // Add loading state
                const submitBtn = this.querySelector('.btn-reset');
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i> Memproses...';
                    submitBtn.disabled = true;
                }
            });
        }
        
        // Add focus effects
        document.querySelectorAll('.input-with-icon input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.querySelector('i').style.color = '#6495ed';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.querySelector('i').style.color = '#90a4ae';
            });
        });
    </script>
</body>
</html>