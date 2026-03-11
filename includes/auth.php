<?php
// includes/auth.php

// Cek session status
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/encryption.php';
require_once __DIR__ . '/../config/database2.php';

class Auth {
    private $conn;
    private $encryption;
    
    public function __construct() {
        $database = new Database2();
        $this->conn = $database->getConnection();
        $this->encryption = new Encryption();
    }
    
    public function register($full_name, $email, $password) {
        try {
            // Validasi input
            if (empty($full_name) || empty($email) || empty($password)) {
                return ["success" => false, "message" => "Semua field harus diisi"];
            }
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return ["success" => false, "message" => "Email tidak valid"];
            }
            
            if (strlen($password) < 6) {
                return ["success" => false, "message" => "Password minimal 6 karakter"];
            }
            
            // Cek apakah email sudah terdaftar
            $query = "SELECT id FROM users WHERE email = :email";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":email", $email);
            $stmt->execute();
            
            if($stmt->rowCount() > 0) {
                return ["success" => false, "message" => "Email '$email' sudah terdaftar"];
            }
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Generate Avatar default
            $avatar_url = "https://ui-avatars.com/api/?name=" . urlencode($full_name) . "&size=200&background=random";
            
            // Insert user baru
            $query = "INSERT INTO users (full_name, email, password, role, avatar, is_active) VALUES (:full_name, :email, :password, 'student', :avatar, 1)";
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(":full_name", $full_name);
            $stmt->bindParam(":email", $email);
            $stmt->bindParam(":password", $hashed_password);
            $stmt->bindParam(":avatar", $avatar_url);
            
            if($stmt->execute()) {
                $user_id = $this->conn->lastInsertId();
                
                // Buat settings default
                $settings_query = "INSERT INTO settings (user_id, theme, ai_assistant_enabled, notifications_enabled, push_notifications, navbar_enabled) 
                                 VALUES (:user_id, 'light', 1, 1, 1, 1)";
                $settings_stmt = $this->conn->prepare($settings_query);
                $settings_stmt->bindParam(":user_id", $user_id);
                $settings_stmt->execute();
                
                error_log("✅ User registered successfully - Email: $email");
                return ["success" => true, "message" => "Registrasi berhasil! Silakan login."];
            }
            return ["success" => false, "message" => "Gagal menyimpan data ke database"];
            
        } catch(PDOException $e) {
            error_log("Auth::register() PDO Error: " . $e->getMessage());
            return ["success" => false, "message" => "System error: " . $e->getMessage()];
        }
    }
    
    public function login($credential, $password) {
        try {
            // Bisa login pakai email atau username (jika ada) - di sini pakai email saja sesuai schema
            // Tapi untuk backward compatibility dengan form input "Username atau Email"
            // Kita anggap input credential adalah email untuk pencarian awal
            
            $query = "SELECT * FROM users WHERE email = :email";
            $stmt = $this->conn->prepare($query);
            
            // Jika credential tidak terlihat seperti email, mungkin full_name? (kurang ideal, tapi ok)
            // Tapi schema baru hanya wajib unik di email. Username dihapus dari schema baru? 
            // Oh, schema baru uses `full_name`. Jadi login pakai email.
            // Tapi agar robust jika user input nama, kita bisa coba cari by full_name (tapi full_name tidak unique).
            // Better stick to email OR check if 'credential' matches email format.
            
            $stmt->bindParam(":email", $credential);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                return ["success" => false, "message" => "Email tidak ditemukan"];
            }
            
            if (!$user['is_active']) {
                return ["success" => false, "message" => "Akun dinonaktifkan"];
            }
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                
                // Buat session token
                $session_token = bin2hex(random_bytes(32));
                $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
                $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
                $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
                
                // Simpan session ke database
                $session_query = "INSERT INTO sessions (user_id, session_token, ip_address, user_agent, expires_at) 
                                 VALUES (:user_id, :token, :ip, :ua, :expires)";
                $session_stmt = $this->conn->prepare($session_query);
                $session_stmt->bindParam(":user_id", $user['id']);
                $session_stmt->bindParam(":token", $session_token);
                $session_stmt->bindParam(":ip", $ip_address);
                $session_stmt->bindParam(":ua", $user_agent);
                $session_stmt->bindParam(":expires", $expires_at);
                $session_stmt->execute();
                
                // Set PHP session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['avatar'] = $user['avatar'];
                $_SESSION['token'] = $session_token;
                
                // Get user theme
                $theme_query = "SELECT theme FROM settings WHERE user_id = :user_id";
                $theme_stmt = $this->conn->prepare($theme_query);
                $theme_stmt->bindParam(":user_id", $user['id']);
                $theme_stmt->execute();
                $settings = $theme_stmt->fetch(PDO::FETCH_ASSOC);
                $_SESSION['theme'] = $settings['theme'] ?? 'light';
                
                return [
                    "success" => true, 
                    "message" => "Login berhasil",
                    "user_id" => $user['id'],
                    "role" => $user['role'],
                    "full_name" => $user['full_name']
                ];
            } else {
                return ["success" => false, "message" => "Password salah"];
            }
            
        } catch(PDOException $e) {
            error_log("Auth::login() Error: " . $e->getMessage());
            return ["success" => false, "message" => "System error"];
        }
    }
    
    // OAuth Login Handler
    public function oauthLogin($provider, $oauth_id, $email, $full_name, $avatar) {
        try {
            // Ensure connection exists
            if ($this->conn === null) {
                return ["success" => false, "message" => "Database connection failed"];
            }
            
            // Cek apakah user sudah ada berdasarkan oauth_id
            $query = "SELECT * FROM users WHERE oauth_provider = :provider AND oauth_id = :oauth_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":provider", $provider);
            $stmt->bindParam(":oauth_id", $oauth_id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                // User existing via OAuth
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                $user_id = $user['id'];
                
                // Update info jika berubah
                $update = "UPDATE users SET full_name = :full_name, avatar = :avatar, updated_at = NOW() WHERE id = :id";
                $up_stmt = $this->conn->prepare($update);
                $up_stmt->bindParam(":full_name", $full_name);
                $up_stmt->bindParam(":avatar", $avatar);
                $up_stmt->bindParam(":id", $user_id);
                $up_stmt->execute();
                
            } else {
                // Cek apakah email sudah ada (mungkin daftar manual sebelumnya)
                $email_query = "SELECT * FROM users WHERE email = :email";
                $email_stmt = $this->conn->prepare($email_query);
                $email_stmt->bindParam(":email", $email);
                $email_stmt->execute();
                
                if ($email_stmt->rowCount() > 0) {
                    // Link existing email to OAuth
                    $user = $email_stmt->fetch(PDO::FETCH_ASSOC);
                    $user_id = $user['id'];
                    
                    $link = "UPDATE users SET oauth_provider = :provider, oauth_id = :oauth_id, avatar = :avatar WHERE id = :id";
                    $link_stmt = $this->conn->prepare($link);
                    $link_stmt->bindParam(":provider", $provider);
                    $link_stmt->bindParam(":oauth_id", $oauth_id);
                    $link_stmt->bindParam(":avatar", $avatar);
                    $link_stmt->bindParam(":id", $user_id);
                    $link_stmt->execute();
                } else {
                    // Register new user via OAuth
                    $insert = "INSERT INTO users (full_name, email, oauth_provider, oauth_id, role, avatar, is_active) 
                              VALUES (:full_name, :email, :provider, :oauth_id, 'student', :avatar, 1)";
                    $in_stmt = $this->conn->prepare($insert);
                    $in_stmt->bindParam(":full_name", $full_name);
                    $in_stmt->bindParam(":email", $email);
                    $in_stmt->bindParam(":provider", $provider);
                    $in_stmt->bindParam(":oauth_id", $oauth_id);
                    $in_stmt->bindParam(":avatar", $avatar);
                    $in_stmt->execute();
                    
                    $user_id = $this->conn->lastInsertId();
                    
                    // Default settings
                    $settings = "INSERT INTO settings (user_id, theme, ai_assistant_enabled, notifications_enabled, push_notifications, navbar_enabled) 
                                 VALUES (:user_id, 'light', 1, 1, 1, 1)";
                    $set_stmt = $this->conn->prepare($settings);
                    $set_stmt->bindParam(":user_id", $user_id);
                    $set_stmt->execute();
                    
                    // Fetch newly created user to get default data
                    $user_query = "SELECT * FROM users WHERE id = :id";
                    $u_stmt = $this->conn->prepare($user_query);
                    $u_stmt->bindParam(":id", $user_id);
                    $u_stmt->execute();
                    $user = $u_stmt->fetch(PDO::FETCH_ASSOC);
                }
            }
            
            // Create Session
            $_SESSION['user_id'] = $user_id;
            $_SESSION['email'] = $user['email'] ?? $email;
            $_SESSION['full_name'] = $user['full_name'] ?? $full_name;
            $_SESSION['role'] = $user['role'] ?? 'student';
            $_SESSION['avatar'] = $user['avatar'] ?? $avatar;
            
            // Get user theme
            $theme_query = "SELECT theme FROM settings WHERE user_id = :user_id";
            $theme_stmt = $this->conn->prepare($theme_query);
            $theme_stmt->bindParam(":user_id", $user_id);
            $theme_stmt->execute();
            $settings = $theme_stmt->fetch(PDO::FETCH_ASSOC);
            $_SESSION['theme'] = $settings['theme'] ?? 'light';
            
            return ["success" => true, "user_id" => $user_id, "role" => $user['role'] ?? 'student'];
            
        } catch(PDOException $e) {
            error_log("Auth::oauthLogin() PDO Error: " . $e->getMessage());
            return ["success" => false, "message" => "Database error: " . $e->getMessage()];
        } catch(Exception $e) {
            error_log("Auth::oauthLogin() General Error: " . $e->getMessage());
            return ["success" => false, "message" => "System error: " . $e->getMessage()];
        }
    }
}
?>