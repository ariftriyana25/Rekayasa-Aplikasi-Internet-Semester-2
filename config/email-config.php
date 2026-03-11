<?php
// Konfigurasi Email untuk SmartLearn

// Mode pengiriman email
// 'smtp' untuk production, 'file' untuk testing di localhost
define('EMAIL_MODE', 'file'); // Ganti jadi 'smtp' di production

// Konfigurasi SMTP (untuk production)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'hairift@gmail.com');
define('SMTP_PASSWORD', ''); // Isi dengan App Password nanti
define('SMTP_SECURE', 'tls');
define('EMAIL_FROM', 'hairift@gmail.com');
define('EMAIL_FROM_NAME', 'SmartLearn System');

// File log untuk mode testing - use absolute path from root
define('EMAIL_LOG_FILE', __DIR__ . '/../email_log.txt');

// Status
define('EMAIL_STATUS', (EMAIL_MODE === 'file') ? 'Testing Mode' : 'Production Mode');
?>