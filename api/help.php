<?php
// website/api/help.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database2.php';

session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$db = new Database2();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $helpData = [
        'faqs' => [
            [
                'question' => 'Bagaimana cara membuat kursus baru?',
                'answer' => 'Klik tombol "Buat Kursus Baru" di halaman Kursus Saya, isi formulir, dan simpan.'
            ],
            [
                'question' => 'Bagaimana cara menilai tugas?',
                'answer' => 'Pergi ke halaman Tugas & Penilaian, klik tugas yang ingin dinilai, lalu berikan nilai dan feedback.'
            ],
            // Add more FAQs
        ],
        'guides' => [
            // Add guides
        ],
        'contact' => [
            'email' => 'support@ucic.ac.id',
            'phone' => '(021) 12345678',
            'hours' => 'Senin-Jumat: 08:00-17:00'
        ]
    ];
    
    echo json_encode([
        'success' => true,
        'data' => $helpData
    ]);
}
?>