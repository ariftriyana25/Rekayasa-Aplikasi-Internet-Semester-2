<?php
class MaterialModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getUserMaterials($user_id) {
        $query = "SELECT m.*, c.title as course_title
                  FROM materials m
                  INNER JOIN courses c ON m.course_id = c.id
                  INNER JOIN user_courses uc ON c.id = uc.course_id AND uc.user_id = :user_id
                  ORDER BY m.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getMaterialById($material_id) {
        $query = "SELECT m.*, c.title as course_title FROM materials m INNER JOIN courses c ON m.course_id = c.id WHERE m.id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $material_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function createMaterial($data) {
        $query = "INSERT INTO materials (course_id, dosen_id, title, description, file_path, file_type, created_at) 
                  VALUES (:course_id, :dosen_id, :title, :description, :file_path, :file_type, NOW())";
        $stmt = $this->conn->prepare($query);
        foreach ($data as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
        }
        return $stmt->execute();
    }

    public function deleteMaterial($material_id) {
        $query = "DELETE FROM materials WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $material_id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>
