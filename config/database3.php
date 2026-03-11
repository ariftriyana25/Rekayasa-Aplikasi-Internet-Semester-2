<?php
// database3.php - Database Software Engineering
// Simpan di: website/config/database3.php

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json; charset=utf-8');

// ========== KONFIGURASI DATABASE ==========
$host = 'localhost';
$dbname = 'devproject_hub';  
$username = 'root';      
$password = '';          

// ========== OTOMATIS BUAT DATABASE & TABEL ==========
function initializeDatabase() {
    global $host, $username, $password, $dbname;
    
    try {
        // Koneksi ke MySQL tanpa database
        $conn = new mysqli($host, $username, $password);
        
        if ($conn->connect_error) {
            return ['status' => 'error', 'message' => 'Koneksi MySQL gagal: ' . $conn->connect_error];
        }
        
        // Buat database jika belum ada
        $conn->query("CREATE DATABASE IF NOT EXISTS $dbname CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
        $conn->select_db($dbname);
        
        // Buat tabel projects
        $sql_projects = "CREATE TABLE IF NOT EXISTS projects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT NOT NULL,
            image_path VARCHAR(500) NOT NULL,
            file_path VARCHAR(500) NULL,
            demo_url VARCHAR(500) NULL,
            github_url VARCHAR(500) NOT NULL,
            tech_stack TEXT NOT NULL,
            creator_name VARCHAR(100) NOT NULL,
            creator_avatar VARCHAR(500) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        $conn->query($sql_projects);
        
        // Buat tabel comments
        $sql_comments = "CREATE TABLE IF NOT EXISTS comments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            name VARCHAR(100) NOT NULL,
            avatar VARCHAR(500) NULL,
            text TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        $conn->query($sql_comments);
        
        $conn->close();
        return ['status' => 'success', 'message' => 'Database dan tabel berhasil dibuat'];
        
    } catch(Exception $e) {
        return ['status' => 'error', 'message' => 'Inisialisasi database gagal: ' . $e->getMessage()];
    }
}

// ========== KONEKSI DATABASE ==========
function getConnection() {
    global $host, $dbname, $username, $password;
    
    // Inisialisasi database terlebih dahulu
    $init = initializeDatabase();
    if ($init['status'] === 'error') {
        return ['status' => 'error', 'message' => $init['message']];
    }
    
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return ['status' => 'success', 'pdo' => $pdo];
    } catch(PDOException $e) {
        return ['status' => 'error', 'message' => 'Koneksi database gagal: ' . $e->getMessage()];
    }
}

// ========== HANDLE REQUEST ==========
$action = $_GET['action'] ?? $_POST['action'] ?? '';

if (empty($action)) {
    echo json_encode([
        'status' => 'success',
        'message' => 'Software Engineering - DevProject Hub API',
        'database' => 'devproject_hub',
        'endpoints' => [
            'GET projects' => '?action=getProjects',
            'GET project detail' => '?action=getProject&id=1',
            'POST upload' => '?action=uploadProject',
            'POST comment' => '?action=addComment',
            'Setup tables' => '?action=createTables',
            'Check connection' => '?action=checkConnection'
        ]
    ]);
    exit;
}

// Routing berdasarkan action
switch ($action) {
    case 'getProjects':
        handleGetProjects();
        break;
    case 'getProject':
        handleGetProject();
        break;
    case 'uploadProject':
        handleUploadProject();
        break;
    case 'addComment':
        handleAddComment();
        break;
    case 'createTables':
        handleCreateTables();
        break;
    case 'checkConnection':
        handleCheckConnection();
        break;
    default:
        echo json_encode(['status' => 'error', 'message' => 'Action tidak valid: ' . $action]);
        break;
}

// ========== FUNGSI HANDLER ==========

function handleGetProjects() {
    $conn = getConnection();
    if ($conn['status'] === 'error') {
        echo json_encode($conn);
        return;
    }
    
    $pdo = $conn['pdo'];
    $search = isset($_GET['search']) ? "%" . $_GET['search'] . "%" : "%";
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM projects 
                               WHERE title LIKE ? OR description LIKE ? OR tech_stack LIKE ? OR creator_name LIKE ?
                               ORDER BY created_at DESC");
        $stmt->execute([$search, $search, $search, $search]);
        $projects = $stmt->fetchAll();
        
        // Perbaikan path untuk frontend
        foreach ($projects as &$project) {
            if ($project['image_path'] && strpos($project['image_path'], 'uploads/') === 0) {
                $project['image_path'] = 'config/' . $project['image_path'];
            }
            if ($project['file_path'] && strpos($project['file_path'], 'uploads/') === 0) {
                $project['file_path'] = 'config/' . $project['file_path'];
            }
        }
        
        echo json_encode(['status' => 'success', 'data' => $projects]);
    } catch(PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Gagal mengambil data: ' . $e->getMessage()]);
    }
}

function handleGetProject() {
    $id = $_GET['id'] ?? 0;
    
    if (!$id || !is_numeric($id)) {
        echo json_encode(['status' => 'error', 'message' => 'ID tidak valid']);
        return;
    }
    
    $conn = getConnection();
    if ($conn['status'] === 'error') {
        echo json_encode($conn);
        return;
    }
    
    $pdo = $conn['pdo'];
    
    try {
        // Get project
        $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        $project = $stmt->fetch();
        
        if (!$project) {
            echo json_encode(['status' => 'error', 'message' => 'Project tidak ditemukan']);
            return;
        }
        
        // Perbaikan path
        if ($project['image_path'] && strpos($project['image_path'], 'uploads/') === 0) {
            $project['image_path'] = 'config/' . $project['image_path'];
        }
        if ($project['file_path'] && strpos($project['file_path'], 'uploads/') === 0) {
            $project['file_path'] = 'config/' . $project['file_path'];
        }
        
        // Get comments
        $stmt = $pdo->prepare("SELECT * FROM comments WHERE project_id = ? ORDER BY created_at DESC");
        $stmt->execute([$id]);
        $comments = $stmt->fetchAll();
        
        $project['comments'] = $comments;
        
        echo json_encode(['status' => 'success', 'data' => $project]);
    } catch(PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Gagal mengambil detail: ' . $e->getMessage()]);
    }
}

function handleUploadProject() {
    // Cek folder uploads
    $uploadDir = __DIR__ . '/uploads/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Validasi data wajib
    $required = ['title', 'desc', 'github', 'tech', 'creator-name'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            echo json_encode(['status' => 'error', 'message' => "Field '$field' wajib diisi"]);
            return;
        }
    }
    
    // Cek file gambar
    if (!isset($_FILES['image-file']) || $_FILES['image-file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['status' => 'error', 'message' => 'Gambar utama wajib diupload']);
        return;
    }
    
    $imageFile = $_FILES['image-file'];
    $allowedImageTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    
    // Validasi tipe gambar
    if (!in_array($imageFile['type'], $allowedImageTypes)) {
        echo json_encode(['status' => 'error', 'message' => 'Format gambar tidak didukung. Gunakan JPG, PNG, GIF, atau WebP']);
        return;
    }
    
    // Validasi ukuran (max 5MB)
    if ($imageFile['size'] > 5 * 1024 * 1024) {
        echo json_encode(['status' => 'error', 'message' => 'Ukuran gambar maksimal 5MB']);
        return;
    }
    
    // Generate nama file unik
    $imageExt = pathinfo($imageFile['name'], PATHINFO_EXTENSION);
    $imageName = 'se_img_' . time() . '_' . uniqid() . '.' . $imageExt;
    $imagePath = 'uploads/' . $imageName;
    
    // Upload gambar
    if (!move_uploaded_file($imageFile['tmp_name'], __DIR__ . '/' . $imagePath)) {
        echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan gambar']);
        return;
    }
    
    // Upload file tambahan (opsional)
    $filePath = '';
    if (isset($_FILES['additional-file']) && $_FILES['additional-file']['error'] === UPLOAD_ERR_OK) {
        $additionalFile = $_FILES['additional-file'];
        $allowedFileTypes = [
            'application/pdf', 'application/zip', 
            'video/mp4', 'video/mpeg', 'video/quicktime', 'video/x-msvideo', 'video/x-matroska',
            'application/msword', 
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation'
        ];
        
        if (in_array($additionalFile['type'], $allowedFileTypes) && $additionalFile['size'] <= 50 * 1024 * 1024) {
            $fileExt = pathinfo($additionalFile['name'], PATHINFO_EXTENSION);
            $fileName = 'se_file_' . time() . '_' . uniqid() . '.' . $fileExt;
            $filePath = 'uploads/' . $fileName;
            
            move_uploaded_file($additionalFile['tmp_name'], __DIR__ . '/' . $filePath);
        }
    }
    
    // Simpan ke database
    $conn = getConnection();
    if ($conn['status'] === 'error') {
        // Hapus file yang sudah diupload
        if (file_exists(__DIR__ . '/' . $imagePath)) {
            unlink(__DIR__ . '/' . $imagePath);
        }
        if ($filePath && file_exists(__DIR__ . '/' . $filePath)) {
            unlink(__DIR__ . '/' . $filePath);
        }
        
        echo json_encode($conn);
        return;
    }
    
    $pdo = $conn['pdo'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO projects 
                              (title, description, image_path, file_path, demo_url, github_url, tech_stack, creator_name, creator_avatar) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            htmlspecialchars($_POST['title']),
            htmlspecialchars($_POST['desc']),
            $imagePath,
            $filePath,
            $_POST['demo'] ?? null,
            htmlspecialchars($_POST['github']),
            htmlspecialchars($_POST['tech']),
            htmlspecialchars($_POST['creator-name']),
            $_POST['creator-avatar'] ?? null
        ]);
        
        $projectId = $pdo->lastInsertId();
        
        echo json_encode([
            'status' => 'success',
            'message' => 'Project berhasil diupload',
            'id' => $projectId,
            'image_path' => 'config/' . $imagePath,
            'file_path' => $filePath ? 'config/' . $filePath : null
        ]);
    } catch(PDOException $e) {
        // Hapus file jika database error
        if (file_exists(__DIR__ . '/' . $imagePath)) {
            unlink(__DIR__ . '/' . $imagePath);
        }
        if ($filePath && file_exists(__DIR__ . '/' . $filePath)) {
            unlink(__DIR__ . '/' . $filePath);
        }
        
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function handleAddComment() {
    // PERBAIKAN: Baca dari POST atau php://input
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['project_id'])) {
        // Data dari FormData
        $project_id = $_POST['project_id'] ?? '';
        $name = $_POST['name'] ?? '';
        $avatar = $_POST['avatar'] ?? '';
        $text = $_POST['text'] ?? '';
    } else {
        // Coba dari JSON (untuk kompatibilitas)
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        $project_id = $data['project_id'] ?? '';
        $name = $data['name'] ?? '';
        $avatar = $data['avatar'] ?? '';
        $text = $data['text'] ?? '';
    }
    
    if (!$project_id || !$name || !$text) {
        echo json_encode([
            'status' => 'error', 
            'message' => 'Data tidak lengkap. Required: project_id, name, text',
            'received' => ['project_id' => $project_id, 'name' => $name, 'text' => $text]
        ]);
        return;
    }
    
    $conn = getConnection();
    if ($conn['status'] === 'error') {
        echo json_encode($conn);
        return;
    }
    
    $pdo = $conn['pdo'];
    
    try {
        // Cek apakah project exists
        $stmt = $pdo->prepare("SELECT id FROM projects WHERE id = ?");
        $stmt->execute([$project_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Project tidak ditemukan']);
            return;
        }
        
        $stmt = $pdo->prepare("INSERT INTO comments (project_id, name, avatar, text) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            intval($project_id),
            htmlspecialchars($name),
            !empty($avatar) ? htmlspecialchars($avatar) : null,
            htmlspecialchars($text)
        ]);
        
        $commentId = $pdo->lastInsertId();
        
        echo json_encode([
            'status' => 'success', 
            'message' => 'Komentar berhasil dikirim',
            'id' => $commentId,
            'data' => [
                'project_id' => $project_id,
                'name' => $name,
                'avatar' => $avatar,
                'text' => $text
            ]
        ]);
    } catch(PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function handleCreateTables() {
    $result = initializeDatabase();
    echo json_encode($result);
}

function handleCheckConnection() {
    $conn = getConnection();
    
    if ($conn['status'] === 'success') {
        $pdo = $conn['pdo'];
        
        try {
            // Cek tabel
            $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            $projectsCount = $pdo->query("SELECT COUNT(*) as count FROM projects")->fetch()['count'];
            $commentsCount = $pdo->query("SELECT COUNT(*) as count FROM comments")->fetch()['count'];
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Koneksi database berhasil',
                'database' => 'devproject_hub',
                'tables' => $tables,
                'counts' => [
                    'projects' => $projectsCount,
                    'comments' => $commentsCount
                ]
            ]);
        } catch(PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => 'Error cek database: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode($conn);
    }
}

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}
?>