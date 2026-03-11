<?php
// website/api/oauth-callback.php
session_start();

// Error logging function
function logOAuthError($message) {
    error_log("[OAuth Error] " . date('Y-m-d H:i:s') . " - " . $message);
}

// Config
$config = require_once '../config/oauth-config.php';

// Get provider from query or session
$provider = $_GET['provider'] ?? $_SESSION['oauth_provider'] ?? '';
$code = $_GET['code'] ?? '';
$error = $_GET['error'] ?? '';
$state = $_GET['state'] ?? '';

// Debug mode - uncomment untuk debug
// error_log("OAuth Callback: provider=$provider, code=" . substr($code, 0, 10) . "..., state=$state");

// Check for GitHub error
if ($error) {
    logOAuthError("GitHub returned error: " . $error . " - " . ($_GET['error_description'] ?? ''));
    header('Location: ../login.php?error=' . urlencode('GitHub: ' . $error));
    exit();
}

if (!$code) {
    logOAuthError("No authorization code received");
    header('Location: ../login.php?error=' . urlencode('No authorization code'));
    exit();
}

if (!$provider) {
    logOAuthError("No provider specified");
    header('Location: ../login.php?error=' . urlencode('Provider not specified'));
    exit();
}

// Verify state (CSRF protection) - optional untuk debugging
// if ($state !== ($_SESSION['oauth_state'] ?? '')) {
//     logOAuthError("State mismatch - possible CSRF attack");
//     header('Location: ../login.php?error=' . urlencode('Invalid state'));
//     exit();
// }

require_once '../includes/auth.php';

// 1. Exchange Code for Access Token
$token_url = '';
$params = [];
$headers = [];

if ($provider === 'google') {
    $token_url = 'https://oauth2.googleapis.com/token';
    $params = [
        'client_id' => $config['google']['client_id'],
        'client_secret' => $config['google']['client_secret'],
        'code' => $code,
        'grant_type' => 'authorization_code',
        'redirect_uri' => $config['google']['redirect_uri']
    ];
} elseif ($provider === 'github') {
    $token_url = 'https://github.com/login/oauth/access_token';
    $params = [
        'client_id' => $config['github']['client_id'],
        'client_secret' => $config['github']['client_secret'],
        'code' => $code,
        'redirect_uri' => $config['github']['redirect_uri']
    ];
    $headers = ['Accept: application/json'];
}

// cURL Request untuk Token
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $token_url);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
if (!empty($headers)) {
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
}
$response = curl_exec($ch);
$curl_error = curl_error($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($curl_error) {
    logOAuthError("cURL error during token exchange: " . $curl_error);
    header('Location: ../login.php?error=' . urlencode('Connection error'));
    exit();
}

$data = json_decode($response, true);

// GitHub might return error in JSON
if (isset($data['error'])) {
    logOAuthError("Token error: " . $data['error'] . " - " . ($data['error_description'] ?? ''));
    header('Location: ../login.php?error=' . urlencode('GitHub: ' . ($data['error_description'] ?? $data['error'])));
    exit();
}

$access_token = $data['access_token'] ?? '';

if (!$access_token) {
    logOAuthError("No access token received. Response: " . substr($response, 0, 200));
    header('Location: ../login.php?error=' . urlencode('Token error'));
    exit();
}

// 2. Get User Profile
$user_info = [];

if ($provider === 'google') {
    $info_url = 'https://www.googleapis.com/oauth2/v2/userinfo';
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $info_url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Bearer $access_token"]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    
    $profile = json_decode($response, true);
    $user_info = [
        'id' => $profile['id'] ?? '',
        'name' => $profile['name'] ?? '',
        'email' => $profile['email'] ?? '',
        'avatar' => $profile['picture'] ?? ''
    ];
    
} elseif ($provider === 'github') {
    // Get User Profile
    $info_url = 'https://api.github.com/user';
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $info_url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $access_token",
        "User-Agent: SmartLearn-OAuth-App",
        "Accept: application/vnd.github.v3+json"
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    $profile = json_decode($response, true);
    
    if (!$profile || isset($profile['message'])) {
        logOAuthError("GitHub profile error: " . ($profile['message'] ?? 'Unknown'));
        header('Location: ../login.php?error=' . urlencode('Profile error'));
        exit();
    }
    
    // Get Email (might be private)
    $email = $profile['email'] ?? '';
    if (empty($email)) {
        $email_url = 'https://api.github.com/user/emails';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $email_url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer $access_token",
            "User-Agent: SmartLearn-OAuth-App",
            "Accept: application/vnd.github.v3+json"
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $email_resp = curl_exec($ch);
        curl_close($ch);
        $emails = json_decode($email_resp, true);
        
        if (is_array($emails)) {
            foreach ($emails as $em) {
                if (isset($em['primary']) && $em['primary'] && isset($em['verified']) && $em['verified']) {
                    $email = $em['email'];
                    break;
                }
            }
            // If no primary, get first verified
            if (empty($email)) {
                foreach ($emails as $em) {
                    if (isset($em['verified']) && $em['verified']) {
                        $email = $em['email'];
                        break;
                    }
                }
            }
        }
    }
    
    $user_info = [
        'id' => (string)($profile['id'] ?? ''),
        'name' => $profile['name'] ?? $profile['login'] ?? 'GitHub User',
        'email' => $email,
        'avatar' => $profile['avatar_url'] ?? ''
    ];
}

// 3. Login/Register via Auth Class
if (!empty($user_info['email'])) {
    $auth = new Auth();
    $result = $auth->oauthLogin(
        $provider, 
        $user_info['id'], 
        $user_info['email'], 
        $user_info['name'], 
        $user_info['avatar']
    );
    
    // Clean up session state
    unset($_SESSION['oauth_state']);
    unset($_SESSION['oauth_provider']);
    
    if ($result['success']) {
        // Log OAuth login activity
        try {
            require_once __DIR__ . '/../includes/admin-settings-helper.php';
            require_once __DIR__ . '/../config/database2.php';
            $db = new Database2();
            $conn = $db->getConnection();
            $provider_name = ucfirst($provider);
            logActivity($conn, $_SESSION['user_id'], 'login', 'OAuth login via ' . $provider_name . ': ' . $user_info['name']);
        } catch (Exception $e) {
            // Continue even if logging fails
        }
        
        // Redirect based on role
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'dosen') {
            header('Location: ../dashboard-dosen.php');
        } else {
            header('Location: ../dashboard.php');
        }
        exit();
    } else {
        $error_msg = $result['message'] ?? 'Unknown error';
        logOAuthError("Auth failed: " . $error_msg);
        header('Location: ../login.php?error=' . urlencode('Login failed: ' . $error_msg));
    }
} else {
    logOAuthError("No email received from $provider");
    header('Location: ../login.php?error=' . urlencode('No email access - please allow email permission'));
}
?>