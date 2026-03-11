<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once ROOT_PATH . 'config/database2.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? 'student') !== 'dosen') {
    header('Location: /Website/login-dosen');
    exit();
}

$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'Dosen';
$user_avatar = $_SESSION['avatar'] ?? 'assets/img/default-profile.png';
$theme = $_SESSION['theme'] ?? 'light';
$ai_enabled = true;

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $category = $_POST['category'];
    $level = $_POST['level'];
    
    // Default image if none uploaded (Simplified for now)
    $thumbnail = 'assets/img/course-default.jpg'; 

    try {
        $query = "INSERT INTO courses (title, description, category, level, instructor_id, thumbnail, created_at) 
                  VALUES (:title, :description, :category, :level, :instructor_id, :thumbnail, NOW())";
        $stmt = $conn->prepare($query);
        $stmt->execute([
            ':title' => $title,
            ':description' => $description,
            ':category' => $category,
            ':level' => $level,
            ':instructor_id' => $user_id,
            ':thumbnail' => $thumbnail
        ]);
        
        header('Location: /Website/courses-dosen?msg=created');
        exit();
    } catch (PDOException $e) {
        $error = "Gagal membuat kursus: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Kursus Baru - SmartLearn</title>
    <link rel="icon" href="/Website/public/images/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard-dosen.css">
</head>
<body class="<?php echo $theme; ?>">
    <!-- SIDEBAR -->
    <?php include ROOT_PATH . 'includes/sidebar-dosen.php'; ?>
    
    <section class="main-section">
        <!-- HEADER -->
        <?php 
        $page_title = 'Buat Kursus Baru';
        include ROOT_PATH . 'includes/navbar-dosen.php'; 
        ?>

        <main>
            <div class="head-title">
                <div class="left">
                    <h1>Buat Kursus Baru</h1>
                    <ul class="breadcrumb">
                        <li><a href="/Website/dashboard-dosen">Dashboard</a></li>
                        <li><i class='bx bx-chevron-right' ></i></li>
                        <li><a href="/Website/courses-dosen">Kursus</a></li>
                        <li><i class='bx bx-chevron-right' ></i></li>
                        <li><a class="active" href="#">Buat Baru</a></li>
                    </ul>
                </div>
            </div>

            <div class="table-data">
                <div class="order">
                    <div class="head">
                        <h3>Informasi Kursus</h3>
                    </div>
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger" style="color: red; margin-bottom: 20px;"><?php echo $error; ?></div>
                    <?php endif; ?>
                    <form action="" method="POST" enctype="multipart/form-data">
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Judul Kursus</label>
                            <input type="text" name="title" required style="width: 100%; padding: 10px; border-radius: 10px; border: 1px solid var(--border-color); background: var(--bg-body); color: var(--text-color);">
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Kategori</label>
                            <select name="category" required style="width: 100%; padding: 10px; border-radius: 10px; border: 1px solid var(--border-color); background: var(--bg-body); color: var(--text-color);">
                                <option value="Programming">Programming</option>
                                <option value="Design">Design</option>
                                <option value="Business">Business</option>
                                <option value="Marketing">Marketing</option>
                            </select>
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Tingkat Kesulitan</label>
                            <select name="level" required style="width: 100%; padding: 10px; border-radius: 10px; border: 1px solid var(--border-color); background: var(--bg-body); color: var(--text-color);">
                                <option value="Beginner">Pemula</option>
                                <option value="Intermediate">Menengah</option>
                                <option value="Advanced">Lanjutan</option>
                            </select>
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Deskripsi</label>
                            <textarea name="description" rows="5" required style="width: 100%; padding: 10px; border-radius: 10px; border: 1px solid var(--border-color); background: var(--bg-body); color: var(--text-color);"></textarea>
                        </div>
                        
                        <div style="display: flex; gap: 10px; justify-content: flex-end;">
                            <a href="/Website/courses-dosen" class="btn-secondary" style="text-decoration: none; padding: 10px 20px; border-radius: 10px; background: var(--dosen-bg); color: var(--dosen-text); border: 1px solid var(--dosen-border);">Batal</a>
                            <button type="submit" class="btn-primary" style="background: var(--dosen-primary); color: white; border: none; padding: 10px 20px; border-radius: 10px; cursor: pointer;">Simpan Kursus</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </section>
    <script src="/Website/public/js/dashboard-dosen.js"></script>
</body>
</html>
