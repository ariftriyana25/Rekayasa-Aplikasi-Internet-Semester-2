<?php
/**
 * OAuth Configuration File
 * Simpan API keys untuk Google, GitHub
 * JANGAN di-commit ke repository!
 */

return [
    // ==================== GOOGLE OAUTH ====================
    'google' => [
        'client_id' => 'GOOGLE_CLIENT_ID',
        'client_secret' => 'YOUR_CLIENT_ID',
        'redirect_uri' => 'http://localhost/website/api/oauth-callback.php?provider=google',
        'auth_url' => 'https://accounts.google.com/o/oauth2/auth',
        'token_url' => 'https://oauth2.googleapis.com/token',
        'userinfo_url' => 'https://www.googleapis.com/oauth2/v3/userinfo',
        'scopes' => 'email profile'
    ],
    
    // ==================== GITHUB OAUTH ====================
    // Update dengan Client ID dan Secret
    'github' => [
        'client_id' => 'GITHUB_CLIENT_ID',
        'client_secret' => 'YOUR_CLIENT_ID',
        'redirect_uri' => 'http://localhost/website/api/oauth-callback.php?provider=github',
        'auth_url' => 'https://github.com/login/oauth/authorize',
        'token_url' => 'https://github.com/login/oauth/access_token',
        'userinfo_url' => 'https://api.github.com/user',
        'email_url' => 'https://api.github.com/user/emails',
        'scopes' => 'user:email read:user'  // PERBAIKAN: Tambah read:user
    ]
];
?>