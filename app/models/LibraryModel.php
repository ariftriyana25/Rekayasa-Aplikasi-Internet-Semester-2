<?php
class LibraryModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAllBooks($search = '', $category = '') {
        $query = "SELECT * FROM library WHERE 1=1";
        $params = [];
        if (!empty($search)) {
            $query .= " AND (title LIKE :search OR author LIKE :search2)";
            $params[':search'] = "%{$search}%";
            $params[':search2'] = "%{$search}%";
        }
        if (!empty($category)) {
            $query .= " AND category = :category";
            $params[':category'] = $category;
        }
        $query .= " ORDER BY title ASC";
        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getBookById($book_id) {
        $query = "SELECT * FROM library WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $book_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function addBook($data) {
        $query = "INSERT INTO library (title, author, description, file_path, cover_image, category, created_at) 
                  VALUES (:title, :author, :description, :file_path, :cover_image, :category, NOW())";
        $stmt = $this->conn->prepare($query);
        foreach ($data as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
        }
        return $stmt->execute();
    }
}
?>
