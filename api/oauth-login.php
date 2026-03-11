<?php
// website/api/oauth-login.php
session_start();

$config = require_once '../config/oauth-config.php';
$provider = $_GET['provider'] ?? '';

if (!$provider || !isset($config[$provider])) {
    header('Location: ../login.php?error=' . urlencode('Provider tidak valid'));
    exit();
}

// Generate state untuk keamanan CSRF
$state = bin2hex(random_bytes(16));
$_SESSION['oauth_state'] = $state;
$_SESSION['oauth_provider'] = $provider;

if ($provider === 'google') {
    // Google OAuth Params
    $params = [
        'client_id' => $config['google']['client_id'],
        'redirect_uri' => $config['google']['redirect_uri'],
        'response_type' => 'code',
        'scope' => 'email profile',
        'access_type' => 'online',
        'state' => $state
    ];
    $auth_url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    
} elseif ($provider === 'github') {
    // GitHub OAuth Params
    // PENTING: redirect_uri HARUS sama persis dengan yang di GitHub App settings
    $params = [
        'client_id' => $config['github']['client_id'],
        'redirect_uri' => $config['github']['redirect_uri'],
        'scope' => 'user:email read:user',
        'state' => $state,
        'allow_signup' => 'true'
    ];
    $auth_url = 'https://github.com/login/oauth/authorize?' . http_build_query($params);
}

// Redirect user to provider
header("Location: $auth_url");
exit();
?>