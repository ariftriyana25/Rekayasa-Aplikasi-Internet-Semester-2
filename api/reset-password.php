<?php
// api/reset-password.php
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
    $token = trim($data['token'] ?? '');
    $email = trim(filter_var($data['email'] ?? '', FILTER_SANITIZE_EMAIL));
    $password = $data['password'] ?? '';
    $confirm_password = $data['confirm_password'] ?? '';
    
    try {
        // Validasi input
        if (empty($token) || empty($email) || empty($password) || empty($confirm_password)) {
            echo json_encode(["success" => false, "message" => "Semua field harus diisi"]);
            exit();
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(["success" => false, "message" => "Format email tidak valid"]);
            exit();
        }
        
        if (strlen($password) < 6) {
            echo json_encode(["success" => false, "message" => "Password minimal 6 karakter"]);
            exit();
        }
        
        if ($password !== $confirm_password) {
            echo json_encode(["success" => false, "message" => "Password dan konfirmasi password tidak cocok"]);
            exit();
        }
        
        // Validasi token
        $database = new Database2();
        $conn = $database->getConnection();
        
        // Cek apakah tabel password_resets sudah ada
        $tableExists = false;
        try {
            $stmt = $conn->query("SHOW TABLES LIKE 'password_resets'");
            $tableExists = $stmt->rowCount() > 0;
        } catch(PDOException $e) {
            $tableExists = false;
        }
        
        if (!$tableExists) {
            echo json_encode(["success" => false, "message" => "Token reset password tidak valid atau sudah expired"]);
            exit();
        }
        
        // Cek token di database
        $query = "SELECT pr.*, u.id as user_id, u.email 
                  FROM password_resets pr 
                  JOIN users u ON pr.user_id = u.id 
                  WHERE pr.reset_token = :token 
                  AND u.email = :email 
                  AND pr.expires_at > NOW()";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(":token", $token);
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        
        if($stmt->rowCount() == 0) {
            echo json_encode(["success" => false, "message" => "Token reset password tidak valid atau sudah expired"]);
            exit();
        }
        
        $reset_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Update password user
        $encryption = new Encryption();
        $hashed_password = $encryption->hashPassword($password);
        
        $query = "UPDATE users SET password = :password WHERE id = :user_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(":password", $hashed_password);
        $stmt->bindParam(":user_id", $reset_data['user_id']);
        
        if($stmt->execute()) {
            // Hapus token yang sudah digunakan
            $query = "DELETE FROM password_resets WHERE user_id = :user_id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(":user_id", $reset_data['user_id']);
            $stmt->execute();
            
            // Clear session reset data
            unset($_SESSION['reset_email']);
            unset($_SESSION['reset_token']);
            
            echo json_encode([
                "success" => true, 
                "message" => "Password berhasil direset! Silakan login dengan password baru Anda."
            ]);
        } else {
            echo json_encode(["success" => false, "message" => "Gagal mereset password"]);
        }
        
    } catch(PDOException $e) {
        error_log("Database error in reset-password.php: " . $e->getMessage());
        
        // Berikan pesan error yang lebih spesifik
        if (strpos($e->getMessage(), "Table 'login_system.password_resets' doesn't exist") !== false) {
            echo json_encode(["success" => false, "message" => "Token reset password tidak valid atau sudah expired"]);
        } else {
            echo json_encode(["success" => false, "message" => "Terjadi kesalahan database. Silakan coba lagi."]);
        }
    } catch(Exception $e) {
        error_log("General error in reset-password.php: " . $e->getMessage());
        echo json_encode(["success" => false, "message" => "Terjadi kesalahan: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Metode request tidak valid. Gunakan POST."]);
}
?>