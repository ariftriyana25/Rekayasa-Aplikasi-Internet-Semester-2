<?php
/**
 * OAuth Core Functions
 * Helper functions untuk OAuth manual
 */

// Start session jika belum
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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
    
    // PERBAIKAN: Header yang lebih kompatibel untuk semua provider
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
 * HTTP GET request dengan cURL -  untuk GitHub
 */
function oauthHttpGet($url, $headers = []) {
    if (!function_exists('curl_init')) {
        return ['error' => 'cURL not available', 'code' => 0];
    }
    
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    // PERBAIKAN: Header yang lebih kompatibel dengan GitHub
    $allHeaders = array_merge([
        'Accept: application/json',
        'User-Agent: PHP-Login-System'  // GitHub REQUIRE User-Agent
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
 * Simpan social user ke database
 */
function saveSocialUserToDB($provider, $userData) {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../includes/encryption.php';
    
    $database = new Database2();
    $conn = $database->getConnection();
    
    // Cek apakah user sudah ada
    $query = "SELECT id FROM social_users WHERE provider = :provider AND social_id = :social_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(":provider", $provider);
    $stmt->bindParam(":social_id", $userData['social_id']);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $user_id = $user['id'];
        
        // Gunakan created_at sebagai last_login jika kolom last_login tidak ada
        $updateQuery = "UPDATE social_users SET created_at = NOW() WHERE id = :id";
        $updateStmt = $conn->prepare($updateQuery);
        $updateStmt->bindParam(":id", $user_id);
        $updateStmt->execute();
        
        $is_new_user = false;
    } else {
        $insertQuery = "INSERT INTO social_users (provider, social_id, email, name, picture, created_at) 
                       VALUES (:provider, :social_id, :email, :name, :picture, NOW())";
        $insertStmt = $conn->prepare($insertQuery);
        
        $insertStmt->bindParam(":provider", $provider);
        $insertStmt->bindParam(":social_id", $userData['social_id']);
        $insertStmt->bindParam(":email", $userData['email']);
        $insertStmt->bindParam(":name", $userData['name']);
        $insertStmt->bindParam(":picture", $userData['photo_url']);
        
        if ($insertStmt->execute()) {
            $user_id = $conn->lastInsertId();
            $is_new_user = true;
        } else {
            return false;
        }
    }
    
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
        return false;
    }
    
    $_SESSION['social_id'] = $user_id;
    $_SESSION['session_token'] = $session_token;
    $_SESSION['is_social'] = true;
    $_SESSION['provider'] = $provider;
    $_SESSION['user_email'] = $userData['email'];
    $_SESSION['user_name'] = $userData['name'];
    $_SESSION['user_photo'] = $userData['photo_url'] ?? '';
    
    return ['user_id' => $user_id, 'is_new_user' => $is_new_user];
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
            'name' => $user_info['name'] ?? '',
            'photo_url' => $user_info['picture'] ?? ''
        ];
    } else {
        error_log("Google HTTP Error Code: " . $response['code']);
        error_log("Google Response: " . $response['body']);
        return false;
    }
}

/**
 * Handle GitHub OAuth callback - dengan pendekatan yang berbeda
 */
function handleGitHubOAuth($config, $access_token) {
    // LOG untuk debugging
    error_log("GitHub OAuth Processing - Access Token: " . substr($access_token, 0, 20) . "...");
    
    // Coba berbagai format header
    $header_formats = [
        [
            'name' => 'Format 1: token + User-Agent',
            'headers' => ["Authorization: token $access_token", "Accept: application/json", "User-Agent: PHP-OAuth-Login"]
        ],
        [
            'name' => 'Format 2: Bearer + User-Agent', 
            'headers' => ["Authorization: Bearer $access_token", "Accept: application/json", "User-Agent: PHP-OAuth-Login"]
        ],
        [
            'name' => 'Format 3: token + v3 API',
            'headers' => ["Authorization: token $access_token", "Accept: application/vnd.github.v3+json", "User-Agent: PHP-OAuth-Login"]
        ]
    ];
    
    $user_info = null;
    
    foreach ($header_formats as $format) {
        error_log("Trying GitHub API with: " . $format['name']);
        
        $response = oauthHttpGet($config['userinfo_url'], $format['headers']);
        
        error_log("GitHub API Response Code: " . $response['code']);
        
        if ($response['code'] === 200) {
            $user_info = json_decode($response['body'], true);
            
            if ($user_info && isset($user_info['id'])) {
                error_log("GitHub API Success with format: " . $format['name']);
                break;
            } else {
                error_log("GitHub API returned invalid data");
            }
        } else {
            error_log("GitHub API Error: " . $response['body']);
        }
    }
    
    // Jika semua gagal, coba pendekatan langsung
    if (!$user_info || !isset($user_info['id'])) {
        error_log("All header formats failed, trying direct approach");
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://api.github.com/user');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: token $access_token",
            "Accept: application/json",
            "User-Agent: PHP-Direct-Call"
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $direct_response = curl_exec($ch);
        $direct_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($direct_code === 200) {
            $user_info = json_decode($direct_response, true);
            error_log("Direct call successful");
        } else {
            error_log("Direct call failed with code: $direct_code");
            error_log("Response: " . $direct_response);
            return false;
        }
    }
    
    if (!$user_info || !isset($user_info['id'])) {
        error_log("GitHub: No user ID received");
        error_log("User info received: " . json_encode($user_info));
        return false;
    }
    
    // Get email
    $email = $user_info['email'] ?? '';
    
    // Jika tidak ada email, coba ambil dari email endpoint
    if (empty($email)) {
        error_log("No email in user info, trying email endpoint");
        
        $email_headers = ["Authorization: token $access_token", "Accept: application/json", "User-Agent: PHP-OAuth-Login"];
        $email_response = oauthHttpGet($config['email_url'], $email_headers);
        
        if ($email_response['code'] === 200) {
            $emails = json_decode($email_response['body'], true);
            
            if (is_array($emails) && !empty($emails)) {
                error_log("Found " . count($emails) . " emails");
                
                // Cari primary verified email
                foreach ($emails as $email_item) {
                    if (($email_item['primary'] ?? false) && ($email_item['verified'] ?? false)) {
                        $email = $email_item['email'];
                        error_log("Using primary verified email: " . $email);
                        break;
                    }
                }
                
                // Jika tidak ada, ambil email pertama
                if (empty($email)) {
                    $email = $emails[0]['email'] ?? '';
                    error_log("Using first available email: " . $email);
                }
            }
        } else {
            error_log("Email endpoint failed with code: " . $email_response['code']);
        }
    }
    
    // Jika masih tidak ada email, buat placeholder
    if (empty($email)) {
        $username = $user_info['login'] ?? 'user';
        $email = $username . '@github.user';
        error_log("No email found, using placeholder: " . $email);
    }
    
    // Prepare result
    $result = [
        'social_id' => (string)$user_info['id'],
        'email' => $email,
        'name' => $user_info['name'] ?? $user_info['login'] ?? 'GitHub User',
        'photo_url' => $user_info['avatar_url'] ?? ''
    ];
    
    error_log("GitHub OAuth Success: " . json_encode($result));
    
    return $result;
}

/**
 * Handle Twitter OAuth callback - DIPERBAIKI mengikuti pola Google
 */
function handleTwitterOAuth($config, $access_token) {
    // PERBAIKAN: Gunakan pola yang sama seperti Google
    $headers = [
        "Authorization: Bearer $access_token",
        "Accept: application/json"
    ];
    
    $userinfo_url = $config['userinfo_url'] . '?user.fields=id,name,username,profile_image_url';
    $response = oauthHttpGet($userinfo_url, $headers);
    
    if (isset($response['error'])) {
        error_log("Twitter API Error: " . $response['error']);
        return false;
    }
    
    if ($response['code'] === 200) {
        $user_info = json_decode($response['body'], true);
        
        if (!$user_info || isset($user_info['errors'])) {
            $error_msg = $user_info['errors'][0]['message'] ?? 'Unknown error';
            error_log("Twitter User Info Error: " . $error_msg);
            return false;
        }
        
        if (isset($user_info['data'])) {
            $user = $user_info['data'];
            
            // PERBAIKAN: Twitter tidak memberikan email, jadi buat placeholder
            $email = $user['username'] . '@twitter.user';
            
            return [
                'social_id' => $user['id'] ?? '',
                'email' => $email,
                'name' => $user['name'] ?? $user['username'] ?? '',
                'username' => $user['username'] ?? '',
                'photo_url' => $user['profile_image_url'] ?? ''
            ];
        }
    } else {
        error_log("Twitter HTTP Error Code: " . $response['code']);
        error_log("Twitter Response: " . $response['body']);
        return false;
    }
    
    return false;
}

/**
 * Handle Discord OAuth callback - DIPERBAIKI mengikuti pola Google
 */
function handleDiscordOAuth($config, $access_token) {
    // PERBAIKAN: Gunakan pola yang sama seperti Google
    $headers = [
        "Authorization: Bearer $access_token",
        "Accept: application/json"
    ];
    
    $response = oauthHttpGet($config['userinfo_url'], $headers);
    
    if (isset($response['error'])) {
        error_log("Discord API Error: " . $response['error']);
        return false;
    }
    
    if ($response['code'] === 200) {
        $user_info = json_decode($response['body'], true);
        
        if (!$user_info || isset($user_info['message'])) {
            $error_msg = $user_info['message'] ?? 'Unknown error';
            error_log("Discord User Info Error: " . $error_msg);
            return false;
        }
        
        // Pastikan data yang diperlukan ada
        if (empty($user_info['id'])) {
            error_log("Discord User Data missing ID");
            return false;
        }
        
        $avatar_url = '';
        if (isset($user_info['avatar']) && $user_info['avatar']) {
            $avatar_url = "https://cdn.discordapp.com/avatars/{$user_info['id']}/{$user_info['avatar']}.png?size=256";
        }
        
        return [
            'social_id' => $user_info['id'] ?? '',
            'email' => $user_info['email'] ?? '',
            'name' => $user_info['global_name'] ?? $user_info['username'] ?? '',
            'username' => $user_info['username'] ?? '',
            'photo_url' => $avatar_url,
            'discriminator' => $user_info['discriminator'] ?? ''
        ];
    } else {
        error_log("Discord HTTP Error Code: " . $response['code']);
        error_log("Discord Response: " . $response['body']);
        return false;
    }
}

/**
 * Redirect dengan pesan error
 */
function oauthRedirectError($message) {
    header('Location: /Website/login?error=' . urlencode($message));
    exit;
}

/**
 * Redirect dengan pesan sukses
 */
function oauthRedirectSuccess($message) {
    header('Location: /Website/dashboard?message=' . urlencode($message));
    exit;
}
?>