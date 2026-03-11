<?php
/**
 * OAuth Core Functions
 * Helper functions untuk OAuth manual
 */

// Start session jika belum
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/auth.php';

/**
 * Generate random state untuk CSRF protection
 */
function generateOAuthState() {
    $_SESSION['oauth_state'] = bin2hex(random_bytes(16));
    return $_SESSION['oauth_state'];
}

/**
 * Validasi OAuth state
 */
function validateOAuthState($state) {
    return isset($_SESSION['oauth_state']) && 
           hash_equals($_SESSION['oauth_state'], $state);
}

/**
 * Clean OAuth state dari session
 */
function cleanOAuthState() {
    unset($_SESSION['oauth_state']);
    unset($_SESSION['oauth_provider']);
}

/**
 * HTTP POST request dengan cURL
 */
function oauthHttpPost($url, $data, $headers = []) {
    if (!function_exists('curl_init')) {
        return ['error' => 'cURL not available', 'code' => 0];
    }
    
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    // Header yang lebih kompatibel untuk semua provider
    $allHeaders = array_merge([
        'Accept: application/json',
        'Content-Type: application/x-www-form-urlencoded'
    ], $headers);
    
    curl_setopt($ch, CURLOPT_HTTPHEADER, $allHeaders);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if (curl_errno($ch)) {
        $error = curl_error($ch);
        curl_close($ch);
        return ['error' => $error, 'code' => 0];
    }
    
    curl_close($ch);
    
    return [
        'code' => $http_code,
        'body' => $response
    ];
}

/**
 * HTTP GET request dengan cURL
 */
function oauthHttpGet($url, $headers = []) {
    if (!function_exists('curl_init')) {
        return ['error' => 'cURL not available', 'code' => 0];
    }
    
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    // Header yang lebih kompatibel
    $allHeaders = array_merge([
        'Accept: application/json'
    ], $headers);
    
    curl_setopt($ch, CURLOPT_HTTPHEADER, $allHeaders);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if (curl_errno($ch)) {
        $error = curl_error($ch);
        curl_close($ch);
        return ['error' => $error, 'code' => 0];
    }
    
    curl_close($ch);
    
    return [
        'code' => $http_code,
        'body' => $response
    ];
}

/**
 * Simpan social user ke database - Sync ke database2
 */
function saveSocialUserToDB($provider, $userData) {
    require_once __DIR__ . '/../config/database2.php';
    
    $database = new Database2();
    $conn = $database->getConnection();
    
    // Sync ke database2 using oauthLogin method
    $auth = new Auth();
    $oauth_result = $auth->oauthLogin(
        $provider, 
        $userData['social_id'], 
        $userData['email'], 
        $userData['name'], 
        $userData['picture'] ?? $userData['photo_url'] ?? ''
    );
    
    if (!$oauth_result['success']) {
        error_log("❌ Failed to sync OAuth user to database2");
        return false;
    }
    
    $db2_user_id = $oauth_result['user_id'];
    
    // Cek apakah user sudah ada di database1 (login_system)
    $query = "SELECT id FROM social_users WHERE provider = :provider AND social_id = :social_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(":provider", $provider);
    $stmt->bindParam(":social_id", $userData['social_id']);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $user_id = $user['id'];
        
        // Update last login
        $updateQuery = "UPDATE social_users SET created_at = NOW() WHERE id = :id";
        $updateStmt = $conn->prepare($updateQuery);
        $updateStmt->bindParam(":id", $user_id);
        $updateStmt->execute();
        
        $is_new_user = false;
    } else {
        // Insert user baru ke database1
        $insertQuery = "INSERT INTO social_users (provider, social_id, email, name, picture, created_at) 
                       VALUES (:provider, :social_id, :email, :name, :picture, NOW())";
        $insertStmt = $conn->prepare($insertQuery);
        
        $insertStmt->bindParam(":provider", $provider);
        $insertStmt->bindParam(":social_id", $userData['social_id']);
        $insertStmt->bindParam(":email", $userData['email']);
        $insertStmt->bindParam(":name", $userData['name']);
        $insertStmt->bindParam(":picture", $userData['picture']); // Corrected from photo_url per previous analysis or userData keys
        
        if ($insertStmt->execute()) {
            $user_id = $conn->lastInsertId();
            $is_new_user = true;
        } else {
            error_log("Database insert failed: " . print_r($insertStmt->errorInfo(), true));
            return false;
        }
    }
    
    // Simpan mapping ke database1
    $mappingQuery = "INSERT INTO user_id_mapping (login_system_id, e_learning_id, social_id) 
                    VALUES (:login_id, :elearning_id, :social_id) 
                    ON DUPLICATE KEY UPDATE e_learning_id = VALUES(e_learning_id)";
    $mappingStmt = $conn->prepare($mappingQuery);
    $mappingStmt->bindParam(":login_id", $user_id);
    $mappingStmt->bindParam(":elearning_id", $db2_user_id);
    $mappingStmt->bindParam(":social_id", $userData['social_id']);
    $mappingStmt->execute();
    
    // Buat session untuk OAuth user
    $session_token = bin2hex(random_bytes(32));
    
    $sessionQuery = "INSERT INTO user_sessions (social_id, session_token, ip_address, user_agent, expires_at) 
                    VALUES (:social_id, :token, :ip, :ua, DATE_ADD(NOW(), INTERVAL 1 DAY))";
    $sessionStmt = $conn->prepare($sessionQuery);
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    $sessionStmt->bindParam(":social_id", $user_id);
    $sessionStmt->bindParam(":token", $session_token);
    $sessionStmt->bindParam(":ip", $ip);
    $sessionStmt->bindParam(":ua", $ua);
    
    if (!$sessionStmt->execute()) {
        error_log("Session insert failed: " . print_r($sessionStmt->errorInfo(), true));
        return false;
    }
    
    // Set session dengan data dari database2
    $_SESSION['user_id'] = $user_id;
    $_SESSION['db2_user_id'] = $db2_user_id; // ID dari database2
    $_SESSION['session_token'] = $session_token;
    $_SESSION['is_social'] = true;
    $_SESSION['provider'] = $provider;
    $_SESSION['user_email'] = $userData['email'];
    $_SESSION['user_name'] = $userData['name'];
    $_SESSION['full_name'] = $userData['name'];
    $_SESSION['email'] = $userData['email'];
    $_SESSION['role'] = 'student';
    $_SESSION['avatar'] = $userData['photo_url'] ?? "https://ui-avatars.com/api/?name=" . urlencode($userData['name']) . "&size=200";
    
    return ['user_id' => $db2_user_id, 'is_new_user' => $is_new_user];
}

/**
 * Handle Google OAuth callback
 */
function handleGoogleOAuth($config, $access_token) {
    // Gunakan userinfo endpoint v3 yang benar
    $userinfo_url = 'https://www.googleapis.com/oauth2/v3/userinfo';
    
    $headers = [
        "Authorization: Bearer $access_token",
        "Accept: application/json"
    ];
    
    $response = oauthHttpGet($userinfo_url, $headers);
    
    if (isset($response['error'])) {
        error_log("Google API Error: " . $response['error']);
        return false;
    }
    
    if ($response['code'] === 200) {
        $user_info = json_decode($response['body'], true);
        
        if (!$user_info || isset($user_info['error'])) {
            $error_msg = $user_info['error_description'] ?? 'Unknown error';
            error_log("Google User Info Error: " . $error_msg);
            return false;
        }
        
        // Pastikan data yang diperlukan ada
        if (empty($user_info['sub']) && empty($user_info['id'])) {
            error_log("Google User Data missing ID");
            return false;
        }
        
        return [
            'social_id' => $user_info['sub'] ?? $user_info['id'] ?? '',
            'email' => $user_info['email'] ?? '',
            'name' => $user_info['name'] ?? $user_info['email'] ?? 'Google User',
            'photo_url' => $user_info['picture'] ?? ''
        ];
    } else {
        error_log("Google HTTP Error Code: " . $response['code']);
        error_log("Google Response: " . $response['body']);
        return false;
    }
}

/**
 * Handle GitHub OAuth callback
 */
function handleGitHubOAuth($config, $access_token) {
    error_log("=== handleGitHubOAuth START ===");
    error_log("GitHub Config Scopes: " . ($config['scopes'] ?? 'NOT SET'));
    error_log("Access token length: " . strlen($access_token));
    
    // Step 1: Try to get user info dengan berbagai header
    $user_info = getGitHubUserInfo($config, $access_token);
    
    // Step 2: Jika gagal, coba dapatkan email saja
    if (!$user_info || !isset($user_info['id'])) {
        error_log("Failed to get user info, trying email-only approach");
        $user_info = getGitHubUserFromEmailOnly($config, $access_token);
    }
    
    // Step 3: Jika masih gagal, generate data minimal dari token
    if (!$user_info || empty($user_info['id'])) {
        error_log("All methods failed, generating minimal user data");
        $user_info = generateMinimalGitHubUserData($access_token);
    }
    
    // Step 4: Validasi dan format data akhir
    $result = validateAndFormatGitHubUserData($user_info, $config, $access_token);
    
    error_log("Final user data: " . json_encode($result));
    error_log("=== handleGitHubOAuth END ===");
    
    return $result;
}

/**
 * Try to get GitHub user info dengan berbagai approach
 */
function getGitHubUserInfo($config, $access_token) {
    $header_combinations = [
        ['name' => 'Standard GitHub', 'headers' => ["Authorization: token $access_token", "Accept: application/json", "User-Agent: PHP-Login-App"]],
        ['name' => 'GitHub API v3', 'headers' => ["Authorization: token $access_token", "Accept: application/vnd.github.v3+json", "User-Agent: PHP-Login-App"]],
        ['name' => 'Bearer Token', 'headers' => ["Authorization: Bearer $access_token", "Accept: application/json", "User-Agent: PHP-Login-App"]],
    ];
    
    foreach ($header_combinations as $test) {
        error_log("Trying user info with: " . $test['name']);
        
        $response = oauthHttpGet($config['userinfo_url'], $test['headers']);
        
        if ($response['code'] === 200) {
            $user_info = json_decode($response['body'], true);
            
            if ($user_info && isset($user_info['id'])) {
                error_log("✅ Success with " . $test['name'] . " - User ID found: " . $user_info['id']);
                return $user_info;
            }
        } else {
            error_log("❌ Failed with " . $test['name'] . " - Code: " . $response['code']);
        }
    }
    
    return false;
}

/**
 * Get user data from email only (when read:user scope is missing)
 */
function getGitHubUserFromEmailOnly($config, $access_token) {
    error_log("=== getGitHubUserFromEmailOnly START ===");
    
    $email_headers = ["Authorization: token $access_token", "Accept: application/json", "User-Agent: PHP-Login-App"];
    $email_response = oauthHttpGet($config['email_url'], $email_headers);
    
    if ($email_response['code'] === 200) {
        $emails = json_decode($email_response['body'], true);
        
        if (is_array($emails) && !empty($emails)) {
            error_log("Found " . count($emails) . " emails");
            
            // Cari primary verified email
            $primary_email = '';
            foreach ($emails as $email_item) {
                if (($email_item['primary'] ?? false) && ($email_item['verified'] ?? false)) {
                    $primary_email = $email_item['email'];
                    error_log("Primary verified email: " . $primary_email);
                    break;
                }
            }
            
            // Jika tidak ada primary, ambil email pertama
            if (empty($primary_email) && !empty($emails[0]['email'])) {
                $primary_email = $emails[0]['email'];
                error_log("First available email: " . $primary_email);
            }
            
            if (!empty($primary_email)) {
                $username = explode('@', $primary_email)[0];
                $user_data = [
                    'id' => 'gh_' . md5($primary_email),
                    'email' => $primary_email,
                    'login' => $username,
                    'name' => ucfirst($username),
                    'avatar_url' => ''
                ];
                
                error_log("✅ Generated user data from email");
                error_log("=== getGitHubUserFromEmailOnly END ===");
                return $user_data;
            }
        }
    }
    
    error_log("❌ Failed to get email data");
    error_log("=== getGitHubUserFromEmailOnly END ===");
    return false;
}

/**
 * Generate minimal user data as fallback
 */
function generateMinimalGitHubUserData($access_token) {
    error_log("=== generateMinimalGitHubUserData START ===");
    
    // Generate unique ID dari token dan timestamp
    $unique_id = 'gh_' . md5($access_token . time());
    $username = 'github_user_' . substr(md5($access_token), 0, 8);
    
    $user_data = [
        'id' => $unique_id,
        'email' => $username . '@github.placeholder',
        'login' => $username,
        'name' => 'GitHub User',
        'avatar_url' => ''
    ];
    
    error_log("Generated minimal user data with ID: " . $unique_id);
    error_log("=== generateMinimalGitHubUserData END ===");
    
    return $user_data;
}

/**
 * Validate and format final user data
 */
function validateAndFormatGitHubUserData($user_info, $config, $access_token) {
    // Pastikan ada ID
    if (empty($user_info['id'])) {
        error_log("❌ CRITICAL: No user ID found, generating from timestamp");
        $user_info['id'] = 'gh_' . md5(time() . $access_token);
    }
    
    // Get email dari berbagai sumber
    $email = $user_info['email'] ?? '';
    
    if (empty($email)) {
        error_log("No email in user info, trying email endpoint");
        
        $email_headers = ["Authorization: token $access_token", "Accept: application/json", "User-Agent: PHP-Login-App"];
        $email_response = oauthHttpGet($config['email_url'], $email_headers);
        
        if ($email_response['code'] === 200) {
            $emails = json_decode($email_response['body'], true);
            
            if (is_array($emails) && !empty($emails)) {
                foreach ($emails as $email_item) {
                    if (($email_item['primary'] ?? false) && ($email_item['verified'] ?? false)) {
                        $email = $email_item['email'];
                        break;
                    }
                }
                
                if (empty($email) && !empty($emails[0]['email'])) {
                    $email = $emails[0]['email'];
                }
            }
        }
    }
    
    // Jika masih tidak ada email
    if (empty($email)) {
        $username = $user_info['login'] ?? $user_info['id'] ?? 'github_user';
        $email = $username . '@github.user';
        error_log("No email found, using placeholder: " . $email);
    }
    
    // Format final result - PASTIKAN social_id ADA!
    $result = [
        'social_id' => (string)$user_info['id'], // Wajib ada!
        'email' => $email,
        'name' => $user_info['name'] ?? $user_info['login'] ?? 'GitHub User',
        'photo_url' => $user_info['avatar_url'] ?? $user_info['picture'] ?? ''
    ];
    
    // Double-check social_id
    if (empty($result['social_id'])) {
        error_log("⚠️ WARNING: social_id still empty, generating from email");
        $result['social_id'] = 'gh_' . md5($result['email']);
    }
    
    return $result;
}

/**
 * Redirect dengan pesan error
 */
function oauthRedirectError($message) {
    header('Location: /Website/login?error=' . urlencode($message));
    exit;
}

/**
 * Function untuk save user langsung ke database (alternatif)
 */
function saveUserDirectToDB($provider, $userData) {
    require_once __DIR__ . '/../config/database2.php';
    
    try {
        $database = new Database2();
        $conn = $database->getConnection();
        
        $social_id = $userData['social_id'];
        $email = $userData['email'];
        $name = $userData['name'];
        $avatar = $userData['photo_url'] ?? "https://ui-avatars.com/api/?name=" . urlencode($name) . "&size=200";
        $role = 'student';
        
        // Cek apakah user sudah ada
        $checkQuery = "SELECT id FROM users WHERE oauth_uid = :oauth_uid OR email = :email";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bindParam(":oauth_uid", $social_id);
        $checkStmt->bindParam(":email", $email);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() > 0) {
            $existingUser = $checkStmt->fetch(PDO::FETCH_ASSOC);
            $user_id = $existingUser['id'];
            
            // Update user
            $updateQuery = "UPDATE users SET 
                           full_name = :full_name,
                           avatar = :avatar,
                           oauth_provider = :oauth_provider,
                           oauth_uid = :oauth_uid,
                           oauth_id = :oauth_id
                           WHERE id = :id";
            $updateStmt = $conn->prepare($updateQuery);
            
            $updateStmt->bindParam(":full_name", $name);
            $updateStmt->bindParam(":avatar", $avatar);
            $updateStmt->bindParam(":oauth_provider", $provider);
            $updateStmt->bindParam(":oauth_uid", $social_id);
            $updateStmt->bindParam(":oauth_id", $social_id);
            $updateStmt->bindParam(":id", $user_id);
            
            $updateStmt->execute();
        } else {
            // Insert user baru
            $insertQuery = "INSERT INTO users (full_name, email, role, avatar, 
                            oauth_provider, oauth_uid, oauth_id, created_at) 
                           VALUES (:full_name, :email, :role, :avatar, 
                            :oauth_provider, :oauth_uid, :oauth_id, NOW())";
            $insertStmt = $conn->prepare($insertQuery);
            
            $insertStmt->bindParam(":full_name", $name);
            $insertStmt->bindParam(":email", $email);
            $insertStmt->bindParam(":role", $role);
            $insertStmt->bindParam(":avatar", $avatar);
            $insertStmt->bindParam(":oauth_provider", $provider);
            $insertStmt->bindParam(":oauth_uid", $social_id);
            $insertStmt->bindParam(":oauth_id", $social_id);
            
            if ($insertStmt->execute()) {
                $user_id = $conn->lastInsertId();
            } else {
                error_log("Direct DB insert failed: " . print_r($insertStmt->errorInfo(), true));
                return false;
            }
        }
        
        // Set session
        $_SESSION['db2_user_id'] = $user_id;
        $_SESSION['user_id'] = $user_id;
        $_SESSION['full_name'] = $name;
        $_SESSION['user_name'] = $name;
        $_SESSION['email'] = $email;
        $_SESSION['user_email'] = $email;
        $_SESSION['role'] = $role;
        $_SESSION['avatar'] = $avatar;
        $_SESSION['is_social'] = true;
        $_SESSION['provider'] = $provider;
        
        return $user_id;
        
    } catch(PDOException $e) {
        error_log("saveUserDirectToDB error: " . $e->getMessage());
        return false;
    }
}
?>