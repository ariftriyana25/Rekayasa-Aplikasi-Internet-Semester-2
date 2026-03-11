<?php
// api/contact-form.php - Handle contact and registration form submissions
header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../config/database2.php';
require_once __DIR__ . '/../includes/email-functions.php';

// Handle JSON or POST input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = $_POST;

$action = $input['action'] ?? 'contact';

try {
    if ($action === 'contact') {
        // Contact form submission
        $nama = $input['name'] ?? '';
        $email = $input['email'] ?? '';
        $subjek = $input['subject'] ?? 'Pesan dari Contact Form';
        $pesan = $input['message'] ?? '';
        
        if (empty($nama) || empty($email) || empty($pesan)) {
            echo json_encode(['success' => false, 'message' => 'Semua field wajib diisi']);
            exit;
        }
        
        // Format and save to log
        $full_message = format_admin_contact_email($nama, $email, $subjek, $pesan);
        $result = save_email_to_log('admin@smartlearn.edu', $subjek, $full_message);
        
        if ($result['success']) {
            echo json_encode([
                'success' => true,
                'message' => 'Pesan berhasil dikirim! Terima kasih telah menghubungi kami.'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan pesan']);
        }
        
    } elseif ($action === 'registration') {
        // Registration form submission
        $name = $input['name'] ?? '';
        $email = $input['email'] ?? '';
        $phone = $input['phone'] ?? '';
        
        if (empty($name) || empty($email) || empty($phone)) {
            echo json_encode(['success' => false, 'message' => 'Semua field wajib diisi']);
            exit;
        }
        
        // Format registration message
        $message = "=== PENDAFTARAN AKUN BARU ===\n\n";
        $message .= "Nama: " . $name . "\n";
        $message .= "Email: " . $email . "\n";
        $message .= "No. Telepon: " . $phone . "\n\n";
        $message .= "Dikirim pada: " . date('Y-m-d H:i:s') . "\n";
        $message .= "Dari IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown') . "\n\n";
        $message .= "Status: Menunggu pembuatan akun di dashboard.\n";
        $message .= "Catatan: Silakan buat akun untuk user ini di halaman administrator.\n\n";
        $message .= "Salam,\nSistem SmartLearn";
        
        $result = save_email_to_log('admin@smartlearn.edu', 'Pendaftaran Baru: ' . $name, $message);
        
        if ($result['success']) {
            echo json_encode([
                'success' => true,
                'message' => 'Pendaftaran berhasil! Kami akan menghubungi Anda untuk pembuatan akun.'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan pendaftaran']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Action tidak valid']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
