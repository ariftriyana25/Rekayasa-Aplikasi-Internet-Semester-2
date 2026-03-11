<?php
// api/library.php - Library E-Books API
// Free resources from freecomputerbooks.com & petanikode.com

header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../config/database2.php';
require_once __DIR__ . '/../includes/admin-settings-helper.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$database = new Database2();
$conn = $database->getConnection();

// GET - List books
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'list';
    
    try {
        switch ($action) {
            case 'list':
                $search = $_GET['search'] ?? '';
                $category = $_GET['category'] ?? '';
                $limit = (int)($_GET['limit'] ?? 20);
                $offset = (int)($_GET['offset'] ?? 0);
                
                $query = "SELECT * FROM library_books WHERE 1=1";
                $params = [];
                
                if (!empty($search)) {
                    $query .= " AND (title LIKE :search OR author LIKE :search2 OR description LIKE :search3)";
                    $searchTerm = "%$search%";
                    $params[':search'] = $searchTerm;
                    $params[':search2'] = $searchTerm;
                    $params[':search3'] = $searchTerm;
                }
                
                if (!empty($category)) {
                    $query .= " AND category = :category";
                    $params[':category'] = $category;
                }
                
                $query .= " ORDER BY is_featured DESC, title ASC LIMIT :limit OFFSET :offset";
                
                $stmt = $conn->prepare($query);
                foreach ($params as $key => $value) {
                    $stmt->bindValue($key, $value);
                }
                $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
                $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                $stmt->execute();
                $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Get total count
                $countQuery = "SELECT COUNT(*) FROM library_books WHERE 1=1";
                if (!empty($search)) {
                    $countQuery .= " AND (title LIKE :search OR author LIKE :search2)";
                }
                if (!empty($category)) {
                    $countQuery .= " AND category = :category";
                }
                $countStmt = $conn->prepare($countQuery);
                if (!empty($search)) {
                    $countStmt->bindValue(':search', $searchTerm);
                    $countStmt->bindValue(':search2', $searchTerm);
                }
                if (!empty($category)) {
                    $countStmt->bindValue(':category', $category);
                }
                $countStmt->execute();
                $total = $countStmt->fetchColumn();
                
                echo json_encode([
                    'success' => true,
                    'data' => $books,
                    'total' => (int)$total,
                    'limit' => $limit,
                    'offset' => $offset
                ]);
                break;
                
            case 'categories':
                $query = "SELECT DISTINCT category, COUNT(*) as count FROM library_books WHERE category IS NOT NULL GROUP BY category ORDER BY category";
                $stmt = $conn->prepare($query);
                $stmt->execute();
                $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $categories]);
                break;
                
            case 'featured':
                $query = "SELECT * FROM library_books WHERE is_featured = 1 ORDER BY title ASC LIMIT 10";
                $stmt = $conn->prepare($query);
                $stmt->execute();
                $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $books]);
                break;
                
            case 'detail':
                $book_id = $_GET['id'] ?? 0;
                
                // Increment view count
                $updateQuery = "UPDATE library_books SET view_count = view_count + 1 WHERE id = :id";
                $updateStmt = $conn->prepare($updateQuery);
                $updateStmt->bindParam(':id', $book_id);
                $updateStmt->execute();
                
                $query = "SELECT lb.*, u.full_name as added_by_name FROM library_books lb LEFT JOIN users u ON lb.added_by = u.id WHERE lb.id = :id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':id', $book_id);
                $stmt->execute();
                $book = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($book) {
                    echo json_encode(['success' => true, 'data' => $book]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Book not found']);
                }
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// POST - Add book (dosen only)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_SESSION['role'] ?? 'student';
    
    if ($role !== 'dosen') {
        echo json_encode(['success' => false, 'message' => 'Only dosen can add books']);
        exit;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) $input = $_POST;
    
    $action = $input['action'] ?? 'add';
    
    try {
        switch ($action) {
            case 'add':
                $title = $input['title'] ?? '';
                $author = $input['author'] ?? '';
                $description = $input['description'] ?? '';
                $category = $input['category'] ?? '';
                $external_url = $input['external_url'] ?? '';
                
                if (empty($title)) {
                    echo json_encode(['success' => false, 'message' => 'Title is required']);
                    exit;
                }
                
                $query = "INSERT INTO library_books (title, author, description, category, external_url, added_by, created_at)
                          VALUES (:title, :author, :description, :category, :url, :added_by, NOW())";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':title', $title);
                $stmt->bindParam(':author', $author);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':category', $category);
                $stmt->bindParam(':url', $external_url);
                $stmt->bindParam(':added_by', $user_id);
                $stmt->execute();
                
                // Log activity
                logActivity($conn, $user_id, 'add_book', 'Menambahkan buku: ' . $title);
                
                echo json_encode(['success' => true, 'id' => $conn->lastInsertId(), 'message' => 'Book added']);
                break;
                
            case 'delete':
                $book_id = $input['book_id'] ?? 0;
                
                $query = "DELETE FROM library_books WHERE id = :id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':id', $book_id);
                $stmt->execute();
                
                // Log activity
                logActivity($conn, $user_id, 'delete_book', 'Hapus buku ID: ' . $book_id);
                
                echo json_encode(['success' => true, 'message' => 'Book deleted']);
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request method']);
?>