<?php
// library.php - E-Library Page
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id'])) {
    header('Location: /Website/login');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// User data
$user = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user->execute([$user_id]);
$user = $user->fetch(PDO::FETCH_ASSOC);
$user_name = $user['full_name'];
$user_avatar = $user['avatar'] ?? "https://ui-avatars.com/api/?name=".urlencode($user_name)."&background=4e73df&color=fff";
$role = $user['role'];

// Settings
$settings = $conn->prepare("SELECT * FROM settings WHERE user_id = ?");
$settings->execute([$user_id]);
$settings = $settings->fetch(PDO::FETCH_ASSOC);
$theme = $settings['theme'] ?? 'light';
$ai_enabled = $settings['ai_assistant_enabled'] ?? 1;

// Notifications
$notif = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$notif->execute([$user_id]);
$notification_count = $notif->fetchColumn() ?: 0;

// Get books
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

$query = "SELECT * FROM library_books WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (title LIKE :search OR author LIKE :search2 OR description LIKE :search3)";
    $params[':search'] = "%$search%";
    $params[':search2'] = "%$search%";
    $params[':search3'] = "%$search%";
}

if (!empty($category)) {
    $query .= " AND category = :category";
    $params[':category'] = $category;
}

$query .= " ORDER BY is_featured DESC, title ASC";
$stmt = $conn->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories
$cat_query = "SELECT DISTINCT category FROM library_books WHERE category IS NOT NULL ORDER BY category";
$categories = $conn->query($cat_query)->fetchAll(PDO::FETCH_COLUMN);

$page_title = "Library";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Library - SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .library-header {
            background: var(--primary-gradient);
            border-radius: 25px;
            padding: 40px;
            color: white;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .library-header h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .library-header p {
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto 25px;
        }
        
        .search-box {
            display: flex;
            gap: 10px;
            max-width: 500px;
            margin: 0 auto;
        }
        
        .search-box input {
            flex: 1;
            padding: 15px 20px;
            border: none;
            border-radius: 30px;
            font-size: 14px;
            background: rgba(255,255,255,0.95);
            color: #333;
        }
        
        .search-box button {
            padding: 15px 25px;
            background: white;
            border: none;
            border-radius: 30px;
            font-weight: 600;
            color: var(--primary);
            cursor: pointer;
            transition: 0.3s;
        }
        
        .search-box button:hover {
            transform: scale(1.05);
        }
        
        .filter-row {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 10px 20px;
            border: 1px solid var(--border);
            background: var(--bg-card);
            border-radius: 25px;
            font-size: 13px;
            color: var(--text-sub);
            cursor: pointer;
            transition: 0.3s;
        }
        
        .filter-btn:hover, .filter-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .books-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
        }
        
        .book-card {
            background: var(--bg-card);
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid var(--border);
            transition: 0.3s;
        }
        
        .book-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(78, 115, 223, 0.15);
        }
        
        .book-cover {
            height: 180px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        
        .book-cover i {
            font-size: 70px;
            color: rgba(255,255,255,0.8);
        }
        
        .book-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .featured-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #f6c23e;
            color: #333;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .book-body {
            padding: 20px;
        }
        
        .book-category {
            display: inline-block;
            padding: 4px 12px;
            background: rgba(78, 115, 223, 0.1);
            color: var(--primary);
            border-radius: 15px;
            font-size: 11px;
            font-weight: 500;
            margin-bottom: 10px;
        }
        
        .book-title {
            font-size: 17px;
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 8px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .book-author {
            font-size: 13px;
            color: var(--text-sub);
            margin-bottom: 10px;
        }
        
        .book-desc {
            font-size: 13px;
            color: var(--text-sub);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            margin-bottom: 15px;
        }
        
        .book-stats {
            display: flex;
            gap: 15px;
            padding-top: 15px;
            border-top: 1px solid var(--border);
        }
        
        .stat {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            color: var(--text-sub);
        }
        
        .stat i {
            color: var(--primary);
        }
        
        .book-footer {
            padding: 15px 20px;
            background: var(--bg-body);
        }
        
        .btn-read {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 12px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            text-decoration: none;
        }
        
        .btn-read:hover {
            background: #3d5fc4;
            transform: translateY(-2px);
        }
        
        .empty-state {
            text-align: center;
            padding: 60px;
            color: var(--text-sub);
        }
        
        .empty-state i {
            font-size: 80px;
            color: var(--border);
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .library-header {
                padding: 30px 20px;
            }
            
            .library-header h1 {
                font-size: 24px;
            }
            
            .search-box {
                flex-direction: column;
            }
            
            .books-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar.php'; ?>
        
        <div class="content-area">
            <!-- Library Header -->
            <div class="library-header">
                <h1>📚 E-Library SmartLearn</h1>
                <p>Akses ribuan buku dan resource gratis untuk meningkatkan kemampuan programming dan desain Anda.</p>
                <form method="GET" class="search-box">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Cari buku atau materi...">
                    <button type="submit"><i class='bx bx-search'></i> Cari</button>
                </form>
            </div>
            
            <!-- Category Filter -->
            <div class="filter-row">
                <a href="/Website/library" class="filter-btn <?php echo empty($category) ? 'active' : ''; ?>">Semua</a>
                <?php foreach ($categories as $cat): ?>
                <a href="library.php?category=<?php echo urlencode($cat); ?>" class="filter-btn <?php echo $category === $cat ? 'active' : ''; ?>">
                    <?php echo htmlspecialchars($cat); ?>
                </a>
                <?php endforeach; ?>
            </div>
            
            <!-- Books Grid -->
            <?php if (empty($books)): ?>
            <div class="empty-state">
                <i class='bx bxs-book-open'></i>
                <h3>Tidak Ada Buku Ditemukan</h3>
                <p>Coba ubah filter atau kata kunci pencarian Anda.</p>
            </div>
            <?php else: ?>
            <div class="books-grid">
                <?php foreach ($books as $book): ?>
                <div class="book-card">
                    <div class="book-cover">
                        <?php if ($book['cover_image']): ?>
                        <img src="<?php echo htmlspecialchars($book['cover_image']); ?>" alt="">
                        <?php else: ?>
                        <i class='bx bxs-book-reader'></i>
                        <?php endif; ?>
                        <?php if ($book['is_featured']): ?>
                        <span class="featured-badge">⭐ Featured</span>
                        <?php endif; ?>
                    </div>
                    <div class="book-body">
                        <span class="book-category"><?php echo htmlspecialchars($book['category'] ?? 'General'); ?></span>
                        <h3 class="book-title"><?php echo htmlspecialchars($book['title']); ?></h3>
                        <p class="book-author">oleh <?php echo htmlspecialchars($book['author'] ?? 'Unknown'); ?></p>
                        <?php if ($book['description']): ?>
                        <p class="book-desc"><?php echo htmlspecialchars($book['description']); ?></p>
                        <?php endif; ?>
                        <div class="book-stats">
                            <div class="stat"><i class='bx bx-show'></i> <?php echo $book['view_count'] ?? 0; ?> views</div>
                            <div class="stat"><i class='bx bx-download'></i> <?php echo $book['download_count'] ?? 0; ?> downloads</div>
                        </div>
                    </div>
                    <div class="book-footer">
                        <a href="<?php echo htmlspecialchars($book['external_url'] ?? '#'); ?>" target="_blank" class="btn-read">
                            <i class='bx bx-link-external'></i> Baca / Download
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>
    
    <script src="/Website/public/js/dashboard.js"></script>
</body>
</html>