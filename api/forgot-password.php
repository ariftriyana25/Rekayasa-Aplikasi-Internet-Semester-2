<?php
// api/forgot-password.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Mulai session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/auth.php';
require_once '../includes/encryption.php';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get JSON data
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    // Validate JSON
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo json_encode(["success" => false, "message" => "Data JSON tidak valid"]);
        exit();
    }
    
    // Sanitize input
    $email = trim(filter_var($data['email'] ?? '', FILTER_SANITIZE_EMAIL));
    
    try {
        // Validasi email
        if (empty($email)) {
            echo json_encode(["success" => false, "message" => "Email harus diisi"]);
            exit();
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(["success" => false, "message" => "Format email tidak valid"]);
            exit();
        }
        
        // Cek apakah email terdaftar
        $database = new Database2();
        $conn = $database->getConnection();
        
        $query = "SELECT id, full_name, email FROM users WHERE email = :email";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        
        if($stmt->rowCount() == 0) {
            echo json_encode(["success" => false, "message" => "Email tidak terdaftar dalam sistem"]);
            exit();
        }
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Cek apakah tabel password_resets sudah ada
        $tableExists = false;
        try {
            $stmt = $conn->query("SHOW TABLES LIKE 'password_resets'");
            $tableExists = $stmt->rowCount() > 0;
        } catch(PDOException $e) {
            // Tabel belum ada, kita akan buat
            $tableExists = false;
        }
        
        // Jika tabel belum ada, buat sekarang
        if (!$tableExists) {
            try {
                $sql = "CREATE TABLE IF NOT EXISTS password_resets (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    user_id INT NOT NULL,
                    reset_token VARCHAR(64) UNIQUE NOT NULL,
                    expires_at DATETIME NOT NULL,
                    used TINYINT DEFAULT 0,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                )";
                $conn->exec($sql);
                error_log("Tabel password_resets berhasil dibuat!");
            } catch(PDOException $e) {
                error_log("Gagal membuat tabel password_resets: " . $e->getMessage());
                echo json_encode(["success" => false, "message" => "Sistem sedang dalam perbaikan. Silakan coba lagi nanti."]);
                exit();
            }
        }
        
        // Generate reset token
        $reset_token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour')); // Token berlaku 1 jam
        
        // Simpan token ke database
        $query = "INSERT INTO password_resets (user_id, reset_token, expires_at) 
                  VALUES (:user_id, :token, :expires_at) 
                  ON DUPLICATE KEY UPDATE reset_token = VALUES(reset_token), 
                  expires_at = VALUES(expires_at), created_at = NOW()";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(":user_id", $user['id']);
        $stmt->bindParam(":token", $reset_token);
        $stmt->bindParam(":expires_at", $expires_at);
        $stmt->execute();
        
        // Simpan token di session untuk verifikasi nanti (opsional)
        $_SESSION['reset_email'] = $email;
        $_SESSION['reset_token'] = $reset_token;
        
        // In production, you would send an actual email
        // For demo purposes, we'll just return the reset link
        $reset_link = "http://localhost/website/reset-password.php?token=" . $reset_token . "&email=" . urlencode($email);
        
        // Log untuk debugging
        error_log("Reset password requested for: " . $email);
        error_log("Reset token: " . $reset_token);
        error_log("Reset link: " . $reset_link);
        
        echo json_encode([
            "success" => true, 
            "message" => "Link reset password telah dikirim ke email Anda. Untuk demo, link reset: " . $reset_link,
            "reset_link" => $reset_link, // Hanya untuk debugging/demo
            "token" => $reset_token // Hanya untuk debugging/demo
        ]);
        
    } catch(PDOException $e) {
        error_log("Database error in forgot-password.php: " . $e->getMessage());
        
        // Berikan pesan error yang lebih spesifik
        if (strpos($e->getMessage(), "Table 'login_system.password_resets' doesn't exist") !== false) {
            echo json_encode(["success" => false, "message" => "Sistem sedang dalam perbaikan. Silakan coba lagi nanti."]);
        } else {
            echo json_encode(["success" => false, "message" => "Terjadi kesalahan database. Silakan coba lagi."]);
        }
    } catch(Exception $e) {
        error_log("General error in forgot-password.php: " . $e->getMessage());
        echo json_encode(["success" => false, "message" => "Terjadi kesalahan: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Metode request tidak valid. Gunakan POST."]);
}
?>