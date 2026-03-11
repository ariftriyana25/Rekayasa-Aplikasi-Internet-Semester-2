<?php
// courses.php - Student Courses Page (Kursus Saya)
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id'])) {
    header('Location: /Website/login');
    exit();
}

if ($_SESSION['role'] === 'dosen') {
    header('Location: /Website/courses-dosen');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// Get user data
$user_query = "SELECT * FROM users WHERE id = :id";
$stmt = $conn->prepare($user_query);
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$user_name = $user['full_name'];
$user_avatar = $user['avatar'] ?? "https://ui-avatars.com/api/?name=".urlencode($user_name)."&background=4e73df&color=fff";
$role = $user['role'];

// Settings
$settings_query = "SELECT * FROM settings WHERE user_id = :user_id";
$stmt = $conn->prepare($settings_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$settings = $stmt->fetch(PDO::FETCH_ASSOC);
$theme = $settings['theme'] ?? 'light';
$ai_enabled = $settings['ai_assistant_enabled'] ?? 1;

// Notifications count
$notif_query = "SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0";
$stmt = $conn->prepare($notif_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$notification_count = $stmt->fetchColumn() ?: 0;

// Get enrolled courses
$my_courses_query = "SELECT c.*, uc.progress, uc.enrolled_at, u.full_name as instructor_name, u.avatar as instructor_avatar,
                     (SELECT COUNT(*) FROM course_lessons WHERE course_id = c.id) as total_lessons,
                     (SELECT COUNT(*) FROM lesson_progress WHERE course_id = c.id AND user_id = :user_id AND is_completed = 1) as completed_lessons
                     FROM user_courses uc
                     JOIN courses c ON uc.course_id = c.id
                     JOIN users u ON c.instructor_id = u.id
                     WHERE uc.user_id = :user_id
                     ORDER BY uc.enrolled_at DESC";
$stmt = $conn->prepare($my_courses_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$my_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available courses (not enrolled)
$available_query = "SELECT c.*, u.full_name as instructor_name, u.avatar as instructor_avatar,
                    (SELECT COUNT(*) FROM user_courses WHERE course_id = c.id) as enrolled_students
                    FROM courses c
                    JOIN users u ON c.instructor_id = u.id
                    WHERE c.is_active = 1 AND c.is_published = 1
                    AND c.id NOT IN (SELECT course_id FROM user_courses WHERE user_id = :user_id)
                    ORDER BY c.total_students DESC";
$stmt = $conn->prepare($available_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$available_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Kursus Saya";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kursus Saya - SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .page-header h1 {
            font-size: 28px;
            color: var(--text-main);
        }
        
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            border-bottom: 2px solid var(--border);
            padding-bottom: 10px;
        }
        
        .tab-btn {
            padding: 10px 25px;
            background: transparent;
            border: none;
            font-size: 15px;
            font-weight: 500;
            color: var(--text-sub);
            cursor: pointer;
            position: relative;
            transition: 0.3s;
        }
        
        .tab-btn.active {
            color: var(--primary);
        }
        
        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -12px;
            left: 0;
            width: 100%;
            height: 3px;
            background: var(--primary);
            border-radius: 3px;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
        }
        
        .course-card {
            background: var(--bg-card);
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid var(--border);
            transition: all 0.3s ease;
        }
        
        .course-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(78, 115, 223, 0.15);
        }
        
        .course-thumbnail {
            height: 160px;
            background: linear-gradient(135deg, #4e73df 0%, #1cc88a 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        
        .course-thumbnail i {
            font-size: 60px;
            color: rgba(255,255,255,0.9);
        }
        
        .course-progress-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: rgba(0,0,0,0.3);
        }
        
        .course-progress-fill {
            height: 100%;
            background: #1cc88a;
            transition: width 0.5s;
        }
        
        .course-body {
            padding: 20px;
        }
        
        .course-category {
            display: inline-block;
            padding: 4px 12px;
            background: rgba(78, 115, 223, 0.1);
            color: var(--primary);
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            margin-bottom: 10px;
        }
        
        .course-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 10px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .course-instructor {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .course-instructor img {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .course-instructor span {
            font-size: 13px;
            color: var(--text-sub);
        }
        
        .course-stats {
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
        
        .course-footer {
            padding: 15px 20px;
            background: var(--bg-body);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .progress-info {
            font-size: 13px;
            color: var(--text-sub);
        }
        
        .progress-info strong {
            color: var(--primary);
        }
        
        .btn-continue, .btn-enroll {
            padding: 8px 20px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: 0.3s;
        }
        
        .btn-continue {
            background: var(--primary);
            color: white;
        }
        
        .btn-continue:hover {
            background: #3d5fc4;
            transform: translateY(-2px);
        }
        
        .btn-enroll {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
        }
        
        .btn-enroll:hover {
            background: var(--primary);
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-sub);
        }
        
        .empty-state i {
            font-size: 80px;
            color: var(--border);
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            font-size: 20px;
            margin-bottom: 10px;
            color: var(--text-main);
        }
        
        .search-filter {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .search-box {
            flex: 1;
            position: relative;
        }
        
        .search-box input {
            width: 100%;
            padding: 12px 20px 12px 45px;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: var(--bg-card);
            color: var(--text-main);
            font-size: 14px;
        }
        
        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-sub);
        }
        
        .filter-select {
            padding: 12px 20px;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: var(--bg-card);
            color: var(--text-main);
            font-size: 14px;
            min-width: 150px;
        }
        
        @media (max-width: 768px) {
            .courses-grid {
                grid-template-columns: 1fr;
            }
            
            .search-filter {
                flex-direction: column;
            }
        }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar.php'; ?>
        
        <div class="content-area">
            <div class="page-header">
                <h1>Kursus</h1>
            </div>
            
            <div class="tabs">
                <button class="tab-btn active" data-tab="my-courses">Kursus Saya (<?php echo count($my_courses); ?>)</button>
                <button class="tab-btn" data-tab="available">Kursus Tersedia (<?php echo count($available_courses); ?>)</button>
            </div>
            
            <!-- Search & Filter -->
            <div class="search-filter">
                <div class="search-box">
                    <i class='bx bx-search'></i>
                    <input type="text" id="searchInput" placeholder="Cari kursus...">
                </div>
                <select class="filter-select" id="categoryFilter">
                    <option value="">Semua Kategori</option>
                    <option value="Web Development">Web Development</option>
                    <option value="Programming">Programming</option>
                    <option value="Design">Design</option>
                    <option value="Backend">Backend</option>
                    <option value="Frontend">Frontend</option>
                    <option value="Mobile">Mobile</option>
                </select>
            </div>
            
            <!-- My Courses Tab -->
            <div class="tab-content active" id="my-courses">
                <?php if (empty($my_courses)): ?>
                <div class="empty-state">
                    <i class='bx bxs-graduation'></i>
                    <h3>Belum Ada Kursus</h3>
                    <p>Anda belum mengikuti kursus apapun. Jelajahi kursus yang tersedia!</p>
                </div>
                <?php else: ?>
                <div class="courses-grid" id="myCoursesGrid">
                    <?php foreach ($my_courses as $course): ?>
                    <div class="course-card" data-title="<?php echo strtolower($course['title']); ?>" data-category="<?php echo $course['category']; ?>">
                        <div class="course-thumbnail">
                            <i class='<?php echo $course['icon'] ?? 'bx bxs-book'; ?>'></i>
                            <div class="course-progress-overlay">
                                <div class="course-progress-fill" style="width: <?php echo $course['progress']; ?>%"></div>
                            </div>
                        </div>
                        <div class="course-body">
                            <span class="course-category"><?php echo htmlspecialchars($course['category'] ?? 'Umum'); ?></span>
                            <h3 class="course-title"><?php echo htmlspecialchars($course['title']); ?></h3>
                            <div class="course-instructor">
                                <img src="<?php echo $course['instructor_avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($course['instructor_name']); ?>" alt="">
                                <span><?php echo htmlspecialchars($course['instructor_name']); ?></span>
                            </div>
                            <div class="course-stats">
                                <div class="stat"><i class='bx bx-book-open'></i> <?php echo $course['total_lessons']; ?> Materi</div>
                                <div class="stat"><i class='bx bx-check-circle'></i> <?php echo $course['completed_lessons']; ?> Selesai</div>
                            </div>
                        </div>
                        <div class="course-footer">
                            <span class="progress-info"><strong><?php echo $course['progress']; ?>%</strong> Selesai</span>
                            <a href="/Website/course-detail?id=<?php echo $course['id']; ?>" class="btn-continue">Lanjutkan</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Available Courses Tab -->
            <div class="tab-content" id="available">
                <?php if (empty($available_courses)): ?>
                <div class="empty-state">
                    <i class='bx bx-search-alt'></i>
                    <h3>Semua Kursus Sudah Diikuti</h3>
                    <p>Hebat! Anda sudah mengikuti semua kursus yang tersedia.</p>
                </div>
                <?php else: ?>
                <div class="courses-grid" id="availableCoursesGrid">
                    <?php foreach ($available_courses as $course): ?>
                    <div class="course-card" data-title="<?php echo strtolower($course['title']); ?>" data-category="<?php echo $course['category']; ?>">
                        <div class="course-thumbnail">
                            <i class='<?php echo $course['icon'] ?? 'bx bxs-book'; ?>'></i>
                        </div>
                        <div class="course-body">
                            <span class="course-category"><?php echo htmlspecialchars($course['category'] ?? 'Umum'); ?></span>
                            <h3 class="course-title"><?php echo htmlspecialchars($course['title']); ?></h3>
                            <div class="course-instructor">
                                <img src="<?php echo $course['instructor_avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($course['instructor_name']); ?>" alt="">
                                <span><?php echo htmlspecialchars($course['instructor_name']); ?></span>
                            </div>
                            <div class="course-stats">
                                <div class="stat"><i class='bx bx-book-open'></i> <?php echo $course['total_lessons'] ?? 10; ?> Materi</div>
                                <div class="stat"><i class='bx bx-user'></i> <?php echo $course['enrolled_students']; ?> Peserta</div>
                            </div>
                        </div>
                        <div class="course-footer">
                            <span class="progress-info">Belum Diikuti</span>
                            <button class="btn-enroll" onclick="enrollCourse(<?php echo $course['id']; ?>, '<?php echo htmlspecialchars($course['title']); ?>')">
                                <i class='bx bx-plus'></i> Ikuti
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    
    <script src="/Website/public/js/dashboard.js"></script>
    <script>
        // Tabs
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                
                this.classList.add('active');
                document.getElementById(this.dataset.tab).classList.add('active');
            });
        });
        
        // Search & Filter
        const searchInput = document.getElementById('searchInput');
        const categoryFilter = document.getElementById('categoryFilter');
        
        function filterCourses() {
            const search = searchInput.value.toLowerCase();
            const category = categoryFilter.value;
            
            document.querySelectorAll('.course-card').forEach(card => {
                const title = card.dataset.title;
                const cardCategory = card.dataset.category;
                
                const matchesSearch = title.includes(search);
                const matchesCategory = !category || cardCategory === category;
                
                card.style.display = matchesSearch && matchesCategory ? 'block' : 'none';
            });
        }
        
        searchInput.addEventListener('input', filterCourses);
        categoryFilter.addEventListener('change', filterCourses);
        
        // Enroll Course
        function enrollCourse(courseId, courseTitle) {
            Swal.fire({
                title: 'Ikuti Kursus?',
                text: `Apakah Anda yakin ingin mengikuti kursus "${courseTitle}"?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#4e73df',
                cancelButtonColor: '#858796',
                confirmButtonText: 'Ya, Ikuti!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('/Website/api/courses.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'enroll', course_id: courseId })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                title: 'Berhasil!',
                                text: 'Anda telah bergabung ke kursus ini.',
                                icon: 'success',
                                confirmButtonColor: '#4e73df'
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire('Gagal', data.message, 'error');
                        }
                    })
                    .catch(err => {
                        Swal.fire('Error', 'Terjadi kesalahan', 'error');
                    });
                }
            });
        }
    </script>
</body>
</html>