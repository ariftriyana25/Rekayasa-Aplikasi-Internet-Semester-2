<?php
require_once __DIR__ . '/../config/config.php';

class Database {
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $conn;

    public function __construct($db = 'db1') {
        switch ($db) {
            case 'db1':
                $this->host = DB1_HOST;
                $this->db_name = DB1_NAME;
                $this->username = DB1_USER;
                $this->password = DB1_PASS;
                break;
            case 'db2':
                $this->host = DB2_HOST;
                $this->db_name = DB2_NAME;
                $this->username = DB2_USER;
                $this->password = DB2_PASS;
                break;
            case 'db3':
                $this->host = DB3_HOST;
                $this->db_name = DB3_NAME;
                $this->username = DB3_USER;
                $this->password = DB3_PASS;
                break;
            case 'db4':
                $this->host = DB4_HOST;
                $this->db_name = DB4_NAME;
                $this->username = DB4_USER;
                $this->password = DB4_PASS;
                break;
        }
    }

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            error_log("Database connection error: " . $exception->getMessage());
        }
        return $this->conn;
    }

    public function getHost() {
        return $this->host;
    }

    public function getDbName() {
        return $this->db_name;
    }

    public function getUsername() {
        return $this->username;
    }

    public function getPassword() {
        return $this->password;
    }
}
?>
