<?php
// ============================================
// SIMPLE EMAIL FUNCTIONS FOR LOCALHOST TESTING
// ============================================

// Include konfigurasi
if (file_exists(__DIR__ . '/../config/email-config.php')) {
    require_once __DIR__ . '/../config/email-config.php';
} else {
    // Default config jika file tidak ada
    define('EMAIL_MODE', 'file');
    define('EMAIL_LOG_FILE', 'email_log.txt');
    define('EMAIL_STATUS', 'Testing Mode');
}

/**
 * Simpan email ke file log untuk testing
 */
function save_email_to_log($to, $subject, $message) {
    $log_file = defined('EMAIL_LOG_FILE') ? EMAIL_LOG_FILE : 'email_log.txt';
    
    $log_entry = "==========================================\n";
    $log_entry .= "WAKTU: " . date('Y-m-d H:i:s') . "\n";
    $log_entry .= "KEPADA: " . $to . "\n";
    $log_entry .= "SUBJEK: " . $subject . "\n";
    $log_entry .= "PESAN:\n" . $message . "\n";
    $log_entry .= "==========================================\n\n";
    
    // Buat folder jika belum ada
    $log_dir = dirname($log_file);
    if ($log_dir && !is_dir($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    // Simpan ke file log
    if (file_put_contents($log_file, $log_entry, FILE_APPEND) !== false) {
        // Juga simpan ke session untuk ditampilkan
        $_SESSION['last_email'] = [
            'to' => $to,
            'subject' => $subject,
            'message' => $message,
            'time' => date('Y-m-d H:i:s'),
            'mode' => 'testing'
        ];
        
        return [
            'success' => true,
            'message' => 'Email disimpan ke file log',
            'log_file' => $log_file
        ];
    }
    
    return [
        'success' => false,
        'message' => 'Gagal menyimpan email ke file log'
    ];
}

/**
 * Fungsi utama untuk mengirim email
 */
function send_email($to, $subject, $message, $to_name = '') {
    $mode = defined('EMAIL_MODE') ? EMAIL_MODE : 'file';
    
    if ($mode === 'file') {
        // Mode testing - simpan ke file
        return save_email_to_log($to, $subject, $message);
    } else {
        // Mode production - coba kirim via PHP mail()
        $headers = "From: no-reply@smartlearn.edu\r\n" .
                  "Reply-To: no-reply@smartlearn.edu\r\n" .
                  "X-Mailer: PHP/" . phpversion();
        
        if (@mail($to, $subject, $message, $headers)) {
            // Juga simpan ke log untuk record
            save_email_to_log($to, $subject, $message);
            return [
                'success' => true,
                'message' => 'Email berhasil dikirim'
            ];
        } else {
            // Fallback ke mode file jika gagal
            $result = save_email_to_log($to, $subject, $message);
            $result['message'] = 'Gagal mengirim email, disimpan ke log';
            return $result;
        }
    }
}

/**
 * Tampilkan preview email
 */
function display_email_preview($to, $subject, $message, $mode = null) {
    if ($mode === null) {
        $mode = defined('EMAIL_MODE') ? EMAIL_MODE : 'file';
    }
    
    $mode_text = ($mode === 'file') ? 'Testing Mode' : 'Production Mode';
    $mode_color = ($mode === 'file') ? '#d69e2e' : '#38a169';
    
    $html = '<div style="background: #f8f9fa; border: 2px dashed ' . $mode_color . '; border-radius: 10px; padding: 15px; margin: 15px 0;">';
    $html .= '<h4 style="color: ' . $mode_color . '; margin-top: 0; display: flex; align-items: center; gap: 8px;">';
    $html .= '<i class="bx bx-envelope"></i> PREVIEW EMAIL (' . $mode_text . ')</h4>';
    $html .= '<div style="background: white; padding: 15px; border-radius: 8px; font-size: 13px;">';
    $html .= '<div style="margin-bottom: 10px;"><strong style="color: #4a5568;">Kepada:</strong> ' . htmlspecialchars($to) . '</div>';
    $html .= '<div style="margin-bottom: 10px;"><strong style="color: #4a5568;">Subjek:</strong> ' . htmlspecialchars($subject) . '</div>';
    $html .= '<div style="margin-bottom: 10px;"><strong style="color: #4a5568;">Isi Pesan:</strong></div>';
    $html .= '<div style="white-space: pre-wrap; background: #f1f5f9; padding: 10px; border-radius: 5px; font-family: monospace; font-size: 12px; line-height: 1.5;">';
    $html .= htmlspecialchars($message) . '</div>';
    
    if ($mode === 'file') {
        $log_file = defined('EMAIL_LOG_FILE') ? EMAIL_LOG_FILE : 'email_log.txt';
        $html .= '<div style="margin-top: 10px; padding: 10px; background: #feebc8; border-radius: 5px; font-size: 12px; color: #744210;">';
        $html .= '<strong><i class="bx bx-info-circle"></i> Mode Testing:</strong> ';
        $html .= 'Email disimpan di file <code>' . $log_file . '</code>. Di server production, email akan benar-benar dikirim ke penerima.';
        $html .= '</div>';
        
        // Link untuk melihat log
        $html .= '<div style="margin-top: 10px;">';
        $html .= '<a href="/Website/check-email-log" style="color: #d69e2e; text-decoration: none; font-size: 12px; display: inline-flex; align-items: center; gap: 5px;">';
        $html .= '<i class="bx bx-file"></i> Lihat Log Email';
        $html .= '</a>';
        $html .= '</div>';
    }
    
    $html .= '</div></div>';
    
    return $html;
}

/**
 * Format email untuk pesan hubungi admin
 */
function format_admin_contact_email($nama, $email, $subjek, $pesan) {
    $message = "Halo Admin SmartLearn,\n\n";
    $message .= "Anda menerima pesan baru dari pengguna:\n\n";
    $message .= "Nama: " . $nama . "\n";
    $message .= "Email: " . $email . "\n";
    $message .= "Subjek: " . $subjek . "\n";
    $message .= "Pesan:\n" . $pesan . "\n\n";
    $message .= "Dikirim pada: " . date('Y-m-d H:i:s') . "\n";
    $message .= "Dari IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown') . "\n\n";
    $message .= "Silakan balas pesan ini dalam waktu 1x24 jam.\n\n";
    $message .= "Salam,\nSistem SmartLearn";
    
    return $message;
}

/**
 * Format email untuk konfirmasi ke pengguna
 */
function format_user_confirmation_email($nama, $email, $subjek, $pesan) {
    $message = "Halo " . $nama . ",\n\n";
    $message .= "Terima kasih telah menghubungi administrator SmartLearn.\n\n";
    $message .= "Pesan Anda telah kami terima dengan detail:\n";
    $message .= "Subjek: " . $subjek . "\n";
    $message .= "Pesan: " . $pesan . "\n\n";
    $message .= "Administrator akan menghubungi Anda dalam waktu 1x24 jam melalui email ini.\n\n";
    $message .= "Jika Anda memiliki pertanyaan mendesak, silakan hubungi:\n";
    $message .= "Muhammad Arif Triyana\n";
    $message .= "WhatsApp: +62 896-9484-0943\n";
    $message .= "Email: hairift@gmail.com\n\n";
    $message .= "Salam,\nTim SmartLearn";
    
    return $message;
}

/**
 * Format email untuk reset password
 */
function format_reset_password_email($email, $reset_link) {
    $message = "Halo,\n\n";
    $message .= "Anda menerima email ini karena meminta reset password untuk akun dosen SmartLearn.\n\n";
    $message .= "Email: " . $email . "\n";
    $message .= "Link Reset Password:\n" . $reset_link . "\n\n";
    $message .= "Link ini berlaku selama 1 jam.\n\n";
    $message .= "Jika Anda tidak meminta reset password, abaikan email ini.\n";
    $message .= "Untuk keamanan, jangan bagikan link ini kepada siapapun.\n\n";
    $message .= "Salam,\nTim SmartLearn";
    
    return $message;
}

/**
 * Format email untuk notifikasi reset password berhasil
 */
function format_password_reset_success_email($email) {
    $message = "Halo,\n\n";
    $message .= "Password akun dosen Anda telah berhasil direset.\n\n";
    $message .= "Email: " . $email . "\n";
    $message .= "Waktu reset: " . date('Y-m-d H:i:s') . "\n\n";
    $message .= "Jika Anda tidak melakukan reset password, segera hubungi administrator.\n\n";
    $message .= "Salam,\nTim SmartLearn";
    
    return $message;
}

/**
 * Baca log email
 */
function read_email_log() {
    $log_file = defined('EMAIL_LOG_FILE') ? EMAIL_LOG_FILE : 'email_log.txt';
    
    if (file_exists($log_file) && filesize($log_file) > 0) {
        return file_get_contents($log_file);
    }
    
    return '';
}

/**
 * Hitung jumlah email dalam log
 */
function count_email_log() {
    $log_file = defined('EMAIL_LOG_FILE') ? EMAIL_LOG_FILE : 'email_log.txt';
    
    if (file_exists($log_file)) {
        $content = file_get_contents($log_file);
        return substr_count($content, 'KEPADA:');
    }
    
    return 0;
}

/**
 * Hapus log email
 */
function clear_email_log() {
    $log_file = defined('EMAIL_LOG_FILE') ? EMAIL_LOG_FILE : 'email_log.txt';
    
    if (file_exists($log_file)) {
        return unlink($log_file);
    }
    
    return false;
}
?>