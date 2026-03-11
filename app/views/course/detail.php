<?php
// course-detail.php - Student Course Detail with Lessons
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id'])) {
    header('Location: /Website/login');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];
$course_id = $_GET['id'] ?? 0;

if (!$course_id) {
    header('Location: /Website/courses');
    exit();
}

// User data
$user = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user->execute([$user_id]);
$user = $user->fetch(PDO::FETCH_ASSOC);
$user_name = $user['full_name'];
$user_avatar = $user['avatar'] ?? "https://ui-avatars.com/api/?name=".urlencode($user_name)."&background=4e73df&color=fff";

$settings = $conn->prepare("SELECT * FROM settings WHERE user_id = ?");
$settings->execute([$user_id]);
$settings = $settings->fetch(PDO::FETCH_ASSOC);
$theme = $settings['theme'] ?? 'light';
$ai_enabled = $settings['ai_assistant_enabled'] ?? 1;

$notif = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$notif->execute([$user_id]);
$notification_count = $notif->fetchColumn() ?: 0;

// Get course
$course = $conn->prepare("SELECT c.*, u.full_name as instructor_name FROM courses c JOIN users u ON c.instructor_id = u.id WHERE c.id = ?");
$course->execute([$course_id]);
$course = $course->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    header('Location: /Website/courses');
    exit();
}

// Check enrollment
$enrolled = $conn->prepare("SELECT * FROM user_courses WHERE user_id = ? AND course_id = ?");
$enrolled->execute([$user_id, $course_id]);
$enrollment = $enrolled->fetch(PDO::FETCH_ASSOC);

// Get lessons
$lessons = $conn->prepare("SELECT cl.*, 
    (SELECT is_completed FROM lesson_progress WHERE user_id = ? AND lesson_id = cl.id) as completed
    FROM course_lessons cl WHERE cl.course_id = ? ORDER BY cl.lesson_order, cl.id");
$lessons->execute([$user_id, $course_id]);
$lessons = $lessons->fetchAll(PDO::FETCH_ASSOC);

// Calculate progress
$total_lessons = count($lessons);
$completed_lessons = count(array_filter($lessons, fn($l) => $l['completed']));
$progress = $total_lessons > 0 ? round(($completed_lessons / $total_lessons) * 100) : 0;

$page_title = $course['title'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($course['title']); ?> - SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .course-header { background: var(--primary-gradient); border-radius: 20px; padding: 30px; color: white; margin-bottom: 30px; }
        .course-header h1 { font-size: 28px; margin-bottom: 10px; }
        .course-meta { display: flex; gap: 20px; font-size: 14px; opacity: 0.9; margin-bottom: 20px; }
        .course-meta span { display: flex; align-items: center; gap: 5px; }
        
        .progress-section { background: rgba(255,255,255,0.15); border-radius: 15px; padding: 20px; }
        .progress-bar { height: 12px; background: rgba(255,255,255,0.3); border-radius: 10px; overflow: hidden; margin: 10px 0; }
        .progress-fill { height: 100%; background: white; border-radius: 10px; transition: width 0.5s; }
        .progress-text { font-size: 14px; }
        
        .content-layout { display: grid; grid-template-columns: 350px 1fr; gap: 30px; }
        
        .lessons-list { background: var(--bg-card); border-radius: 15px; border: 1px solid var(--border); overflow: hidden; }
        .lessons-header { padding: 20px; border-bottom: 1px solid var(--border); }
        .lessons-header h3 { font-size: 18px; }
        
        .lesson-item { display: flex; align-items: center; gap: 15px; padding: 15px 20px; border-bottom: 1px solid var(--border); cursor: pointer; transition: 0.3s; }
        .lesson-item:hover, .lesson-item.active { background: var(--bg-body); }
        .lesson-item:last-child { border-bottom: none; }
        
        .lesson-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; }
        .lesson-icon.video { background: rgba(78,115,223,0.15); color: #4e73df; }
        .lesson-icon.doc { background: rgba(28,200,138,0.15); color: #1cc88a; }
        .lesson-icon.completed { background: #1cc88a; color: white; }
        
        .lesson-info { flex: 1; }
        .lesson-info h4 { font-size: 14px; color: var(--text-main); margin-bottom: 3px; }
        .lesson-info p { font-size: 12px; color: var(--text-sub); }
        
        .lesson-status { font-size: 20px; }
        .lesson-status.done { color: #1cc88a; }
        .lesson-status.pending { color: var(--border); }
        
        .video-player { background: var(--bg-card); border-radius: 15px; border: 1px solid var(--border); overflow: hidden; }
        .video-container { aspect-ratio: 16/9; background: #000; display: flex; align-items: center; justify-content: center; }
        .video-container iframe { width: 100%; height: 100%; }
        .video-placeholder { text-align: center; color: #666; }
        .video-placeholder i { font-size: 60px; margin-bottom: 15px; }
        
        .lesson-content { padding: 25px; }
        .lesson-content h2 { font-size: 22px; margin-bottom: 15px; }
        .lesson-content p { color: var(--text-sub); line-height: 1.8; }
        
        .btn-complete { display: inline-flex; align-items: center; gap: 8px; padding: 12px 25px; background: #1cc88a; color: white; border: none; border-radius: 10px; font-weight: 600; cursor: pointer; margin-top: 20px; }
        
        @media (max-width: 1024px) { .content-layout { grid-template-columns: 1fr; } }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar.php'; ?>
        
        <div class="content-area">
            <div class="course-header">
                <h1><?php echo htmlspecialchars($course['title']); ?></h1>
                <div class="course-meta">
                    <span><i class='bx bx-user'></i> <?php echo htmlspecialchars($course['instructor_name']); ?></span>
                    <span><i class='bx bx-book'></i> <?php echo $total_lessons; ?> Lesson</span>
                    <span><i class='bx bx-category'></i> <?php echo htmlspecialchars($course['category'] ?? 'Umum'); ?></span>
                </div>
                <div class="progress-section">
                    <div class="progress-text"><?php echo $completed_lessons; ?> dari <?php echo $total_lessons; ?> lesson selesai</div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $progress; ?>%"></div>
                    </div>
                    <div class="progress-text"><strong><?php echo $progress; ?>%</strong> Progress</div>
                </div>
            </div>
            
            <div class="content-layout">
                <div class="lessons-list">
                    <div class="lessons-header">
                        <h3>Daftar Lesson</h3>
                    </div>
                    <?php if (empty($lessons)): ?>
                    <div style="padding: 30px; text-align: center; color: var(--text-sub);">
                        <i class='bx bxs-book-content' style="font-size: 40px;"></i>
                        <p>Belum ada lesson</p>
                    </div>
                    <?php else: ?>
                        <?php foreach ($lessons as $i => $lesson): ?>
                        <div class="lesson-item <?php echo $i === 0 ? 'active' : ''; ?>" data-id="<?php echo $lesson['id']; ?>" onclick="selectLesson(<?php echo $lesson['id']; ?>, this)">
                            <div class="lesson-icon <?php echo $lesson['completed'] ? 'completed' : ($lesson['type'] ?? 'video'); ?>">
                                <i class='bx <?php echo $lesson['completed'] ? 'bx-check' : 'bxs-video'; ?>'></i>
                            </div>
                            <div class="lesson-info">
                                <h4><?php echo htmlspecialchars($lesson['title']); ?></h4>
                                <p><?php echo $lesson['duration'] ?? '10 menit'; ?></p>
                            </div>
                            <div class="lesson-status <?php echo $lesson['completed'] ? 'done' : 'pending'; ?>">
                                <i class='bx <?php echo $lesson['completed'] ? 'bxs-check-circle' : 'bx-circle'; ?>'></i>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <div class="video-player">
                    <div class="video-container" id="videoContainer">
                        <div class="video-placeholder">
                            <i class='bx bxs-video'></i>
                            <p>Pilih lesson untuk memulai</p>
                        </div>
                    </div>
                    <div class="lesson-content" id="lessonContent">
                        <h2 id="lessonTitle">Selamat Datang</h2>
                        <p id="lessonDesc"><?php echo htmlspecialchars($course['description'] ?? 'Pilih lesson dari daftar di samping untuk mulai belajar.'); ?></p>
                        <button class="btn-complete" id="btnComplete" style="display: none;" onclick="markComplete()">
                            <i class='bx bx-check'></i> Tandai Selesai
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <script src="/Website/public/js/dashboard.js"></script>
    <script>
        let currentLessonId = null;
        const lessons = <?php echo json_encode($lessons); ?>;
        
        function selectLesson(id, el) {
            currentLessonId = id;
            document.querySelectorAll('.lesson-item').forEach(i => i.classList.remove('active'));
            el.classList.add('active');
            
            const lesson = lessons.find(l => l.id == id);
            if (lesson) {
                document.getElementById('lessonTitle').textContent = lesson.title;
                document.getElementById('lessonDesc').textContent = lesson.description || 'Deskripsi tidak tersedia.';
                document.getElementById('btnComplete').style.display = lesson.completed ? 'none' : 'inline-flex';
                
                if (lesson.video_url) {
                    document.getElementById('videoContainer').innerHTML = `<iframe src="${lesson.video_url}" frameborder="0" allowfullscreen></iframe>`;
                } else {
                    document.getElementById('videoContainer').innerHTML = `<div class="video-placeholder"><i class='bx bxs-file-doc'></i><p>Materi Teks</p></div>`;
                }
            }
        }
        
        function markComplete() {
            if (!currentLessonId) return;
            
            fetch('/Website/api/course-progress.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'complete_lesson', lesson_id: currentLessonId })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({ title: 'Lesson Selesai!', icon: 'success', timer: 1500, showConfirmButton: false })
                        .then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message || 'Terjadi kesalahan', 'error');
                }
            })
            .catch(err => {
                Swal.fire('Error', 'Gagal menghubungi server', 'error');
            });
        }
        
        // Auto-select first lesson
        <?php if (!empty($lessons)): ?>
        document.querySelector('.lesson-item')?.click();
        <?php endif; ?>
    </script>
</body>
</html>
