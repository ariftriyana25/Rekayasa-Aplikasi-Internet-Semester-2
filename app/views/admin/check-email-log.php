<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Include config and functions
require_once ROOT_PATH . 'config/email-config.php';
require_once ROOT_PATH . 'includes/email-functions.php';

// Get log file path from config
$log_file = EMAIL_LOG_FILE;

// Cek jika request untuk hapus log
if (isset($_GET['clear']) && $_GET['clear'] == 'true') {
    if (file_exists($log_file)) {
        unlink($log_file);
        $_SESSION['message'] = 'Log email berhasil dihapus!';
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = 'File log tidak ditemukan!';
        $_SESSION['message_type'] = 'error';
    }
    header('Location: /Website/check-email-log');
    exit();
}

// Handle send email form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_email'])) {
    $to_email = trim($_POST['to_email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    if (!empty($to_email) && !empty($subject) && !empty($message)) {
        if (filter_var($to_email, FILTER_VALIDATE_EMAIL)) {
            $result = send_email($to_email, $subject, $message);
            if ($result) {
                $_SESSION['message'] = 'Email berhasil dikirim ke ' . htmlspecialchars($to_email);
                $_SESSION['message_type'] = 'success';
            } else {
                $_SESSION['message'] = 'Gagal mengirim email!';
                $_SESSION['message_type'] = 'error';
            }
        } else {
            $_SESSION['message'] = 'Format email tidak valid!';
            $_SESSION['message_type'] = 'error';
        }
    } else {
        $_SESSION['message'] = 'Semua field harus diisi!';
        $_SESSION['message_type'] = 'error';
    }
    header('Location: /Website/check-email-log');
    exit();
}

// Ambil data log
$email_log = read_email_log();
$email_count = count_email_log();
$last_updated = file_exists($log_file) ? date('Y-m-d H:i:s', filemtime($log_file)) : '-';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Log - SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-image: linear-gradient(rgba(63, 63, 63, 0.4), rgba(13, 13, 13, 0.7)), url("/Website/public/images/Quiz-bg.jpg");
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .header h1 {
            color: #4a5568;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .header h1 i {
            color: #667eea;
        }
        
        .header p {
            color: #718096;
            margin-bottom: 15px;
        }
        
        .stats-box {
            display: flex;
            gap: 15px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        
        .stat-item {
            background: #f7fafc;
            border-radius: 8px;
            padding: 15px;
            flex: 1;
            min-width: 200px;
            border-left: 4px solid #667eea;
        }
        
        .stat-item h3 {
            color: #4a5568;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .stat-item p {
            color: #667eea;
            font-size: 24px;
            font-weight: bold;
            margin: 0;
        }
        
        .email-log-container {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .email-log-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f7fafc;
        }
        
        .email-log-header h2 {
            color: #4a5568;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5a67d8;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-danger {
            background: #fc8181;
            color: white;
        }
        
        .btn-danger:hover {
            background: #f56565;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(252, 129, 129, 0.4);
        }
        
        .btn-secondary {
            background: #a0aec0;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #718096;
            transform: translateY(-2px);
        }
        
        .email-log-content {
            background: #f7fafc;
            border-radius: 10px;
            padding: 20px;
            max-height: 600px;
            overflow-y: auto;
            border: 1px solid #e2e8f0;
        }
        
        .email-log-item {
            background: white;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            border: 1px solid #e2e8f0;
        }
        
        .email-log-item:last-child {
            margin-bottom: 0;
        }
        
        .email-log-item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .email-log-item-header h3 {
            color: #4a5568;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .email-date {
            color: #718096;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .email-details {
            background: #f1f5f9;
            border-radius: 6px;
            padding: 12px;
            margin-top: 10px;
        }
        
        .email-field {
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .email-field:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .email-field strong {
            color: #4a5568;
            display: inline-block;
            min-width: 100px;
        }
        
        .email-field .value {
            color: #2d3748;
            word-break: break-all;
        }
        
        .email-message {
            white-space: pre-wrap;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            line-height: 1.5;
            background: white;
            padding: 10px;
            border-radius: 4px;
            margin-top: 10px;
            border: 1px solid #e2e8f0;
        }
        
        .no-email {
            text-align: center;
            padding: 40px;
            color: #718096;
        }
        
        .no-email i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #cbd5e0;
        }
        
        .message-alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .message-success {
            background: #c6f6d5;
            color: #276749;
            border: 1px solid #9ae6b4;
        }
        
        .message-error {
            background: #fed7d7;
            color: #9b2c2c;
            border: 1px solid #fc8181;
        }
        
        @media (max-width: 768px) {
            .stats-box {
                flex-direction: column;
            }
            
            .email-log-header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            
            .actions {
                width: 100%;
            }
            
            .btn {
                flex: 1;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class='bx bx-envelope'></i> Email Log System - SmartLearn</h1>
            <p>Berikut adalah log email yang telah "dikirim" dalam mode testing. Di server production, email akan benar-benar dikirim ke penerima.</p>
            
            <?php if (isset($_SESSION['message'])): ?>
                <div class="message-alert message-<?php echo $_SESSION['message_type']; ?>">
                    <i class='bx <?php echo $_SESSION['message_type'] == 'success' ? 'bx-check-circle' : 'bx-error-circle'; ?>'></i>
                    <?php echo $_SESSION['message']; ?>
                </div>
                <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
            <?php endif; ?>
            
            <div class="stats-box">
                <div class="stat-item">
                    <h3>Status Sistem</h3>
                    <p>TESTING MODE</p>
                </div>
                <div class="stat-item">
                    <h3>Total Email dalam Log</h3>
                    <p><?php echo $email_count; ?></p>
                </div>
                <div class="stat-item">
                    <h3>File Log</h3>
                    <p>email_log.txt</p>
                </div>
                <div class="stat-item">
                    <h3>Terakhir Diupdate</h3>
                    <p><?php echo $last_updated; ?></p>
                </div>
            </div>
        </div>
        
        <div class="email-log-container">
            <div class="email-log-header">
                <h2><i class='bx bx-history'></i> Riwayat Email</h2>
                <div class="actions">
                    <a href="/Website/login-admin" class="btn btn-secondary">
                        <i class='bx bx-arrow-back'></i> Kembali ke Login
                    </a>
                    <button class="btn btn-primary" onclick="openEmailModal()">
                        <i class='bx bx-send'></i> Kirim Email Baru
                    </button>
                    <a href="check-email-log.php?clear=true" class="btn btn-danger" onclick="return confirm('Apakah Anda yakin ingin menghapus semua log email?')">
                        <i class='bx bx-trash'></i> Hapus Log
                    </a>
                </div>
            </div>
            
            <div class="email-log-content">
                <?php if (!empty($email_log)): ?>
                    <?php
                    // Parse log email
                    $email_blocks = explode("==========================================", $email_log);
                    $email_blocks = array_reverse($email_blocks); // Yang terbaru di atas
                    
                    foreach ($email_blocks as $block):
                        $block = trim($block);
                        if (empty($block)) continue;
                        
                        // Parse data email
                        $lines = explode("\n", $block);
                        $email_data = [];
                        
                        foreach ($lines as $line) {
                            if (strpos($line, 'WAKTU:') === 0) {
                                $email_data['time'] = substr($line, 7);
                            } elseif (strpos($line, 'KEPADA:') === 0) {
                                $email_data['to'] = substr($line, 8);
                            } elseif (strpos($line, 'SUBJEK:') === 0) {
                                $email_data['subject'] = substr($line, 8);
                            } elseif (strpos($line, 'PESAN:') === 0) {
                                $message_start = array_search($line, $lines) + 1;
                                $email_data['message'] = implode("\n", array_slice($lines, $message_start));
                                break;
                            }
                        }
                        
                        if (!empty($email_data)):
                    ?>
                    <div class="email-log-item">
                        <div class="email-log-item-header">
                            <h3><i class="bx bx-paper-plane"></i> <?php echo htmlspecialchars($email_data['subject']); ?></h3>
                            <div class="email-date"><i class="bx bx-time"></i> <?php echo htmlspecialchars($email_data['time']); ?></div>
                        </div>
                        
                        <div class="email-details">
                            <div class="email-field">
                                <strong>Kepada:</strong> 
                                <span class="value"><?php echo htmlspecialchars($email_data['to']); ?></span>
                            </div>
                            <div class="email-field">
                                <strong>Subjek:</strong> 
                                <span class="value"><?php echo htmlspecialchars($email_data['subject']); ?></span>
                            </div>
                            <div class="email-field">
                                <strong>Pesan:</strong>
                            </div>
                            <div class="email-message"><?php echo htmlspecialchars($email_data['message']); ?></div>
                        </div>
                    </div>
                    <?php
                        endif;
                    endforeach;
                    ?>
                <?php else: ?>
                    <div class="no-email">
                        <i class="bx bx-envelope-open"></i>
                        <h3>Belum ada email dalam log</h3>
                        <p>Kirim pesan melalui form hubungi admin atau lupa password untuk melihat email disini.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Auto refresh setiap 30 detik
        setInterval(() => {
            location.reload();
        }, 30000);
        
        function openEmailModal() {
            document.getElementById('emailModal').style.display = 'flex';
        }
        
        function closeEmailModal() {
            document.getElementById('emailModal').style.display = 'none';
        }
        
        document.getElementById('emailModal')?.addEventListener('click', function(e) {
            if (e.target === this) closeEmailModal();
        });
    </script>
    
    <!-- Email Modal -->
    <div id="emailModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 1000; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 20px; padding: 30px; width: 100%; max-width: 500px; box-shadow: 0 20px 50px rgba(0,0,0,0.3); animation: modalPop 0.3s ease;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                <h2 style="color: #4a5568; display: flex; align-items: center; gap: 10px;">
                    <i class='bx bx-send' style="color: #667eea;"></i> Kirim Email Baru
                </h2>
                <button onclick="closeEmailModal()" style="background: none; border: none; font-size: 28px; cursor: pointer; color: #a0aec0;">&times;</button>
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="send_email" value="1">
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #4a5568;">Email Tujuan *</label>
                    <input type="email" name="to_email" placeholder="contoh@email.com" required
                           style="width: 100%; padding: 12px 15px; border: 2px solid #e2e8f0; border-radius: 10px; font-size: 14px; transition: border-color 0.3s;">
                </div>
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #4a5568;">Subjek Email *</label>
                    <input type="text" name="subject" placeholder="Subjek email..." required
                           style="width: 100%; padding: 12px 15px; border: 2px solid #e2e8f0; border-radius: 10px; font-size: 14px; transition: border-color 0.3s;">
                </div>
                
                <div style="margin-bottom: 25px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #4a5568;">Pesan *</label>
                    <textarea name="message" rows="5" placeholder="Isi pesan email..." required
                              style="width: 100%; padding: 12px 15px; border: 2px solid #e2e8f0; border-radius: 10px; font-size: 14px; resize: vertical; min-height: 120px;"></textarea>
                </div>
                
                <div style="display: flex; gap: 10px;">
                    <button type="button" onclick="closeEmailModal()" style="flex: 1; padding: 12px; background: #a0aec0; color: white; border: none; border-radius: 10px; font-weight: 600; cursor: pointer;">
                        Batal
                    </button>
                    <button type="submit" style="flex: 1; padding: 12px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 10px; font-weight: 600; cursor: pointer;">
                        <i class='bx bx-paper-plane'></i> Kirim Email
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <style>
        @keyframes modalPop {
            from { transform: scale(0.9); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
        #emailModal input:focus, #emailModal textarea:focus {
            outline: none;
            border-color: #667eea;
        }
    </style>
</body>
</html>