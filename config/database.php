<?php
class Database {
    private $host = "localhost";
    private $db_name = "login_system";
    private $username = "root";
    private $password = "";
    private $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Buat tabel user_id_mapping jika belum ada
            $this->createMappingTable();
            
        } catch(PDOException $exception) {
            echo "Database Error: Periksa apakah database 'login_system' sudah dibuat di phpMyAdmin";
            exit();
        }
        return $this->conn;
    }
    
    private function createMappingTable() {
        try {
            $sql = "CREATE TABLE IF NOT EXISTS user_id_mapping (
                id INT PRIMARY KEY AUTO_INCREMENT,
                login_system_id INT NOT NULL,
                e_learning_id INT NOT NULL,
                social_id VARCHAR(255),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY unique_mapping (login_system_id, e_learning_id)
            )";
            $this->conn->exec($sql);
        } catch(PDOException $e) {
            error_log("Error creating mapping table: " . $e->getMessage());
        }
    }
}
?>