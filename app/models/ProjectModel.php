<?php
class ProjectModel {
    private $host = 'localhost';
    private $username = 'root';
    private $password = '';
    private $db_name;
    private $conn;

    public function __construct($db_name = 'devproject_hub') {
        $this->db_name = $db_name;
        $this->initializeDatabase();
        $this->conn = new PDO(
            "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4",
            $this->username,
            $this->password
        );
        $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    private function initializeDatabase() {
        $mysqli = new mysqli($this->host, $this->username, $this->password);
        if ($mysqli->connect_error) {
            die("Connection failed: " . $mysqli->connect_error);
        }
        $result = $mysqli->query("SHOW DATABASES LIKE '{$this->db_name}'");
        if ($result->num_rows === 0) {
            $mysqli->query("CREATE DATABASE {$this->db_name} CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
            $mysqli->select_db($this->db_name);
            $mysqli->query("CREATE TABLE IF NOT EXISTS projects (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                group_name VARCHAR(255) NOT NULL,
                description TEXT,
                video_url VARCHAR(500),
                thumbnail_url VARCHAR(500),
                category VARCHAR(100),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )");
            $mysqli->query("CREATE TABLE IF NOT EXISTS comments (
                id INT AUTO_INCREMENT PRIMARY KEY,
                project_id INT NOT NULL,
                user_name VARCHAR(255) NOT NULL,
                comment TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
            )");
        }
        $mysqli->close();
    }

    public function getAllProjects() {
        $query = "SELECT * FROM projects ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getProjectById($id) {
        $query = "SELECT * FROM projects WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function createProject($data) {
        $query = "INSERT INTO projects (title, group_name, description, video_url, thumbnail_url, category) 
                  VALUES (:title, :group_name, :description, :video_url, :thumbnail_url, :category)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':title', $data['title']);
        $stmt->bindParam(':group_name', $data['group_name']);
        $stmt->bindParam(':description', $data['description']);
        $stmt->bindParam(':video_url', $data['video_url']);
        $stmt->bindParam(':thumbnail_url', $data['thumbnail_url']);
        $stmt->bindParam(':category', $data['category']);
        return $stmt->execute();
    }

    public function getComments($project_id) {
        $query = "SELECT * FROM comments WHERE project_id = :project_id ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':project_id', $project_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function addComment($project_id, $user_name, $comment) {
        $query = "INSERT INTO comments (project_id, user_name, comment) VALUES (:project_id, :user_name, :comment)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':project_id', $project_id, PDO::PARAM_INT);
        $stmt->bindParam(':user_name', $user_name);
        $stmt->bindParam(':comment', $comment);
        return $stmt->execute();
    }

    public function deleteProject($id) {
        $query = "DELETE FROM projects WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function handleApiRequest() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, DELETE');
        header('Access-Control-Allow-Headers: Content-Type');
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        $method = $_SERVER['REQUEST_METHOD'];
        $action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');
        switch ($method) {
            case 'GET':
                if ($action === 'get_projects' || empty($action)) {
                    echo json_encode(['success' => true, 'data' => $this->getAllProjects()]);
                } elseif ($action === 'get_comments' && isset($_GET['project_id'])) {
                    echo json_encode(['success' => true, 'data' => $this->getComments($_GET['project_id'])]);
                } else {
                    echo json_encode(['success' => true, 'data' => $this->getAllProjects()]);
                }
                break;
            case 'POST':
                if ($action === 'upload') {
                    $title = $_POST['title'] ?? '';
                    $group_name = $_POST['group_name'] ?? '';
                    $description = $_POST['description'] ?? '';
                    $category = $_POST['category'] ?? '';
                    $video_url = '';
                    $thumbnail_url = '';
                    $upload_dir = ($this->db_name === 'devproject_hub') ? ROOT_PATH . 'config/uploads/' : ROOT_PATH . 'config/uploads_is/';
                    if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }
                    if (isset($_FILES['video']) && $_FILES['video']['error'] === UPLOAD_ERR_OK) {
                        $video_filename = uniqid() . '_' . basename($_FILES['video']['name']);
                        $video_path = $upload_dir . $video_filename;
                        if (move_uploaded_file($_FILES['video']['tmp_name'], $video_path)) {
                            $video_url = (($this->db_name === 'devproject_hub') ? 'config/uploads/' : 'config/uploads_is/') . $video_filename;
                        }
                    }
                    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
                        $thumb_filename = uniqid() . '_' . basename($_FILES['thumbnail']['name']);
                        $thumb_path = $upload_dir . $thumb_filename;
                        if (move_uploaded_file($_FILES['thumbnail']['tmp_name'], $thumb_path)) {
                            $thumbnail_url = (($this->db_name === 'devproject_hub') ? 'config/uploads/' : 'config/uploads_is/') . $thumb_filename;
                        }
                    }
                    $result = $this->createProject([
                        'title' => $title, 'group_name' => $group_name, 'description' => $description,
                        'video_url' => $video_url, 'thumbnail_url' => $thumbnail_url, 'category' => $category
                    ]);
                    echo json_encode(['success' => $result, 'message' => $result ? 'Project uploaded' : 'Upload failed']);
                } elseif ($action === 'add_comment') {
                    $project_id = $_POST['project_id'] ?? 0;
                    $user_name = $_POST['user_name'] ?? 'Anonymous';
                    $comment = $_POST['comment'] ?? '';
                    $result = $this->addComment($project_id, $user_name, $comment);
                    echo json_encode(['success' => $result]);
                }
                break;
            case 'DELETE':
                $id = $_GET['id'] ?? 0;
                $result = $this->deleteProject($id);
                echo json_encode(['success' => $result]);
                break;
        }
    }
}
?>
