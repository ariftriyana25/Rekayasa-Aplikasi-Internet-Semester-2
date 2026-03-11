<?php
// website/api/get-book.php
header('Content-Type: application/json');
require_once '../config/database2.php';

session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$book_id = $_GET['id'] ?? null;
if (!$book_id) {
    echo json_encode(['success' => false, 'message' => 'Book ID tidak ditemukan']);
    exit();
}

$db = new Database2();
$conn = $db->getConnection();

$query = "SELECT l.*, u.full_name as uploader_name,
         (SELECT COUNT(*) FROM book_downloads WHERE book_id = l.id) as download_count,
         (SELECT COUNT(*) FROM book_favorites WHERE book_id = l.id) as favorite_count
         FROM library l
         JOIN users u ON l.uploader_id = u.id
         WHERE l.id = :id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id', $book_id);
$stmt->execute();

$book = $stmt->fetch(PDO::FETCH_ASSOC);

if ($book) {
    echo json_encode(['success' => true, 'data' => $book]);
} else {
    echo json_encode(['success' => false, 'message' => 'Buku tidak ditemukan']);
}
?>