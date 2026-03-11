<?php
/**
 * OAuth Callback Handler
 * Handle callback dari provider OAuth
 */

session_start();

// Debug mode
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load OAuth core functions
require_once '../includes/oauth-core.php';

// Ambil provider dari session atau parameter
$provider = $_SESSION['oauth_provider'] ?? strtolower($_GET['provider'] ?? '');

// Ambil parameter dari callback
$code = $_GET['code'] ?? '';
$state = $_GET['state'] ?? '';
$error = $_GET['error'] ?? '';

// LOG KRITIS - untuk debugging authorization success
error_log("=== OAUTH CALLBACK START ===");
error_log("Provider: " . $provider);
error_log("Code received: " . (!empty($code) ? 'YES' : 'NO'));
error_log("State received: " . ($state ?: 'NOT SET'));
error_log("Error received: " . ($error ?: 'NO'));
error_log("Session ID: " . session_id());

// Handle error dari provider
if (!empty($error)) {
    $error_desc = $_GET['error_description'] ?? 'Unknown error';
    oauthRedirectError("OAuth Error: $error - $error_desc");
}

// Validasi parameter
if (empty($provider)) {
    error_log("ERROR: Provider empty in callback");
    oauthRedirectError("Provider tidak diketahui. Session mungkin expired. Coba login lagi.");
}

if (empty($code)) {
    error_log("ERROR: Code empty in callback");
    
    // Cek jika ini mode demo
    $demo_mode = isset($_SESSION['oauth_demo_mode']) || isset($_GET['demo']);
    if ($demo_mode) {
        error_log("DEMO MODE detected, using demo data");
        
        // Bersihkan session demo
        unset($_SESSION['oauth_demo_mode']);
        
        // Redirect ke dashboard langsung dengan data demo
        $_SESSION['oauth_provider'] = $provider;
        header('Location: oauth-demo-handler.php?provider=' . $provider);
        exit;
    }
    
    oauthRedirectError("Authorization code tidak diterima dari $provider.");
}

if (empty($state)) {
    error_log("ERROR: State empty in callback");
    oauthRedirectError("State parameter tidak diterima dari $provider.");
}

// Validasi state (CSRF protection)
if (!validateOAuthState($state)) {
    error_log("ERROR: State validation failed");
    error_log("Session state: " . ($_SESSION['oauth_state'] ?? 'NOT SET'));
    error_log("Received state: $state");
    
    // Untuk development, kita bisa bypass state validation jika diperlukan
    if (isset($_GET['bypass_state']) && $_GET['bypass_state'] === 'dev') {
        error_log("WARNING: Bypassing state validation for development");
    } else {
        oauthRedirectError("Invalid OAuth state. Possible CSRF attack atau session expired.");
    }
}

// Load config OAuth
$config_file = '../config/oauth-config.php';
if (!file_exists($config_file)) {
    // Jika config tidak ada, gunakan mode demo
    error_log("OAuth config not found, using DEMO mode");
    
    $_SESSION['oauth_demo_mode'] = true;
    header('Location: oauth-demo-handler.php?provider=' . $provider);
    exit;
}

$config = include($config_file);

if (!isset($config[$provider])) {
    error_log("ERROR: Config for $provider not found");
    oauthRedirectError("Konfigurasi untuk " . ucfirst($provider) . " tidak ditemukan");
}

// Cek jika API keys masih default/demo
if (strpos($config[$provider]['client_id'] ?? '', 'YOUR_') === 0 || 
    strpos($config[$provider]['client_id'] ?? '', 'PASTE_') === 0 ||
    empty($config[$provider]['client_id'])) {
    
    error_log("Using DEMO mode - API keys not configured");
    $_SESSION['oauth_demo_mode'] = true;
    header('Location: oauth-demo-handler.php?provider=' . $provider);
    exit;
}

try {
    // STEP 1: Exchange authorization code for access token
    $token_data = [
        'client_id' => $config[$provider]['client_id'],
        'client_secret' => $config[$provider]['client_secret'] ?? '',
        'code' => $code,
        'redirect_uri' => $config[$provider]['redirect_uri'],
        'grant_type' => 'authorization_code'
    ];
    
    error_log("Token Request for $provider");
    error_log("Client ID: " . $config[$provider]['client_id']);
    error_log("Redirect URI: " . $config[$provider]['redirect_uri']);
    
    // Header khusus untuk setiap provider
    $headers = [];
    if ($provider === 'github') {
        $headers = ['Accept: application/json'];
    }
    
    // Request access token
    error_log("Requesting token from: " . ($config[$provider]['token_url'] ?? 'Not set'));
    $token_response = oauthHttpPost($config[$provider]['token_url'] ?? '', $token_data, $headers);
    
    if (isset($token_response['error'])) {
        error_log("cURL Error: " . $token_response['error']);
        throw new Exception("Failed to get access token: " . $token_response['error']);
    }
    
    error_log("Token response code: " . $token_response['code']);
    error_log("Token response body (first 300 chars): " . substr($token_response['body'], 0, 300));
    
    $token_result = json_decode($token_response['body'], true);
    
    if (!$token_result) {
        // Coba parse sebagai query string (format lama)
        parse_str($token_response['body'], $token_result);
        error_log("Parsed as query string instead of JSON");
    }
    
    if (!$token_result) {
        error_log("Invalid response. Raw: " . $token_response['body']);
        throw new Exception("Invalid token response from $provider");
    }
    
    if (isset($token_result['error'])) {
        $error_msg = $token_result['error_description'] ?? $token_result['error'] ?? 'Unknown error';
        error_log("Token error from $provider: $error_msg");
        
        // Handle specific errors
        if ($token_result['error'] === 'bad_verification_code') {
            $error_msg .= ". Code sudah expired atau sudah digunakan.";
        }
        
        throw new Exception("Token error from $provider: $error_msg");
    }
    
    // Get access token based on provider response format
    $access_token = '';
    if ($provider === 'github') {
        $access_token = $token_result['access_token'] ?? '';
    } elseif ($provider === 'google') {
        $access_token = $token_result['access_token'] ?? '';
    }
    
    if (empty($access_token)) {
        error_log("No access token in response. Full response: " . json_encode($token_result));
        
        // Fallback ke demo mode jika tidak ada access token
        error_log("Falling back to DEMO mode");
        $_SESSION['oauth_demo_mode'] = true;
        header('Location: oauth-demo-handler.php?provider=' . $provider);
        exit;
    }
    
    error_log("✅ Access token received! Length: " . strlen($access_token));
    
    // STEP 2: Get user info dengan access token
    $user_data = null;
    
    switch ($provider) {
        case 'google':
            $user_data = handleGoogleOAuth($config[$provider], $access_token);
            break;
            
        case 'github':
            $user_data = handleGitHubOAuth($config[$provider], $access_token);
            break;
            
        default:
            throw new Exception("Provider $provider tidak didukung");
    }
    
    if (!$user_data || empty($user_data['social_id'])) {
        error_log("❌ Failed to get user data from $provider");
        error_log("User data: " . json_encode($user_data));
        
        // Fallback ke demo mode
        error_log("Falling back to DEMO mode");
        $_SESSION['oauth_demo_mode'] = true;
        header('Location: oauth-demo-handler.php?provider=' . $provider);
        exit;
    }
    
    error_log("✅ User data retrieved successfully!");
    error_log("User ID: " . $user_data['social_id']);
    error_log("User Email: " . $user_data['email']);
    
    // STEP 3: Simpan user ke database
    $save_result = saveSocialUserToDB($provider, $user_data);
    
    if (!$save_result) {
        error_log("❌ Failed to save user to database");
        
        // Coba cara alternatif langsung ke database
        error_log("Trying alternative database save method");
        $alt_result = saveUserDirectToDB($provider, $user_data);
        
        if (!$alt_result) {
            error_log("❌ Alternative save also failed");
            
            // Redirect dengan error tetapi tetap set session minimal
            $_SESSION['user_id'] = $user_data['social_id'];
            $_SESSION['user_name'] = $user_data['name'];
            $_SESSION['full_name'] = $user_data['name'];
            $_SESSION['user_email'] = $user_data['email'];
            $_SESSION['email'] = $user_data['email'];
            $_SESSION['avatar'] = $user_data['avatar'] ?? 'assets/img/default-avatar.png';
            $_SESSION['role'] = 'student';
            
            cleanOAuthState();
            
            error_log("⚠️ Set session without database, redirecting to dashboard");
            header('Location: ../dashboard.php');
            exit;
        }
        
        $save_result = $alt_result;
    }
    
    error_log("✅ User saved to database successfully!");
    
    // Bersihkan OAuth state
    cleanOAuthState();
    
    // Redirect ke dashboard
    header('Location: ../dashboard.php');
    exit;
    
} catch (Exception $e) {
    error_log("❌ OAuth Callback Error: " . $e->getMessage());
    
    // Bersihkan OAuth state
    cleanOAuthState();
    
    // Redirect dengan error
    oauthRedirectError($e->getMessage());
}
?>