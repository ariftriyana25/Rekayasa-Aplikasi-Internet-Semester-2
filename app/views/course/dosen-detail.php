<?php
// course-detail-dosen.php - Lecturer Course Management Detail
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
    header('Location: /Website/login-dosen');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];
$course_id = $_GET['id'] ?? 0;

if (!$course_id) {
    header('Location: /Website/courses-dosen');
    exit();
}

$user = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user->execute([$user_id]);
$user = $user->fetch(PDO::FETCH_ASSOC);
$user_name = $user['full_name'];
$user_avatar = $user['avatar'] ?? "https://ui-avatars.com/api/?name=".urlencode($user_name)."&background=6f42c1&color=fff";

$settings = $conn->prepare("SELECT * FROM settings WHERE user_id = ?");
$settings->execute([$user_id]);
$settings = $settings->fetch(PDO::FETCH_ASSOC);
$theme = $settings['theme'] ?? 'light';
$ai_enabled = $settings['ai_assistant_enabled'] ?? 1;

$notif = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$notif->execute([$user_id]);
$notification_count = $notif->fetchColumn() ?: 0;

// Get course
$course = $conn->prepare("SELECT * FROM courses WHERE id = ? AND instructor_id = ?");
$course->execute([$course_id, $user_id]);
$course = $course->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    header('Location: /Website/courses-dosen');
    exit();
}

// Get lessons
$lessons = $conn->prepare("SELECT * FROM course_lessons WHERE course_id = ? ORDER BY lesson_order, id");
$lessons->execute([$course_id]);
$lessons = $lessons->fetchAll(PDO::FETCH_ASSOC);

// Get enrolled students
$students = $conn->prepare("SELECT u.*, uc.progress, uc.enrolled_at FROM users u JOIN user_courses uc ON u.id = uc.user_id WHERE uc.course_id = ? ORDER BY u.full_name");
$students->execute([$course_id]);
$students = $students->fetchAll(PDO::FETCH_ASSOC);

// Get assignments
$assignments = $conn->prepare("SELECT a.*, (SELECT COUNT(*) FROM assignment_submissions WHERE assignment_id = a.id) as submission_count FROM assignments a WHERE a.course_id = ? ORDER BY a.created_at DESC");
$assignments->execute([$course_id]);
$assignments = $assignments->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Kelola: " . $course['title'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($course['title']); ?> - SmartLearn Dosen</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --primary: #6f42c1; --primary-gradient: linear-gradient(135deg, #6f42c1 0%, #d63384 100%); }
        
        .course-header { background: var(--primary-gradient); border-radius: 20px; padding: 30px; color: white; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; }
        .course-header h1 { font-size: 26px; margin-bottom: 10px; }
        .course-meta { display: flex; gap: 20px; font-size: 14px; opacity: 0.9; }
        
        .tabs { display: flex; gap: 5px; margin-bottom: 25px; border-bottom: 2px solid var(--border); padding-bottom: 10px; }
        .tab-btn { padding: 10px 25px; background: transparent; border: none; font-size: 15px; font-weight: 500; color: var(--text-sub); cursor: pointer; position: relative; }
        .tab-btn.active { color: var(--primary); }
        .tab-btn.active::after { content: ''; position: absolute; bottom: -12px; left: 0; width: 100%; height: 3px; background: var(--primary); border-radius: 3px; }
        
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        
        .card { background: var(--bg-card); border-radius: 15px; border: 1px solid var(--border); margin-bottom: 20px; }
        .card-header { padding: 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
        .card-body { padding: 20px; }
        
        .lesson-item { display: flex; align-items: center; gap: 15px; padding: 15px; border-bottom: 1px solid var(--border); }
        .lesson-item:last-child { border-bottom: none; }
        .lesson-num { width: 30px; height: 30px; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 13px; }
        .lesson-info { flex: 1; }
        .lesson-info h4 { font-size: 15px; margin-bottom: 3px; }
        .lesson-info p { font-size: 12px; color: var(--text-sub); }
        
        .student-row { display: flex; align-items: center; gap: 15px; padding: 15px; border-bottom: 1px solid var(--border); }
        .student-row:last-child { border-bottom: none; }
        .student-avatar { width: 40px; height: 40px; border-radius: 50%; }
        .student-info { flex: 1; }
        .student-info h4 { font-size: 14px; }
        .student-info p { font-size: 12px; color: var(--text-sub); }
        .student-progress { width: 100px; }
        .progress-bar { height: 8px; background: var(--border); border-radius: 10px; overflow: hidden; }
        .progress-fill { height: 100%; background: var(--primary); }
        
        .btn-add { display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; background: var(--primary); color: white; border: none; border-radius: 10px; font-weight: 500; cursor: pointer; }
        
        .empty-state { text-align: center; padding: 40px; color: var(--text-sub); }
        .empty-state i { font-size: 50px; margin-bottom: 15px; }
        
        /* Modal Overlay Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            backdrop-filter: blur(5px);
        }
        .modal-overlay.active {
            display: flex;
        }
        .modal-box {
            background: var(--bg-card);
            border-radius: 20px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: modalSlideIn 0.3s ease;
        }
        @keyframes modalSlideIn {
            from { transform: translateY(-30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .modal-header {
            padding: 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .modal-header h3 {
            font-size: 18px;
            color: var(--text-main);
        }
        .modal-close {
            width: 35px;
            height: 35px;
            border: none;
            background: var(--bg-body);
            border-radius: 50%;
            font-size: 20px;
            cursor: pointer;
            color: var(--text-sub);
        }
        .modal-close:hover {
            background: #e74a3b;
            color: white;
        }
        .modal-body {
            padding: 20px;
        }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar-dosen.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar-dosen.php'; ?>
        
        <div class="content-area">
            <div class="course-header">
                <div>
                    <h1><?php echo htmlspecialchars($course['title']); ?></h1>
                    <div class="course-meta">
                        <span><i class='bx bx-book'></i> <?php echo count($lessons); ?> Lesson</span>
                        <span><i class='bx bx-group'></i> <?php echo count($students); ?> Mahasiswa</span>
                        <span><i class='bx bx-task'></i> <?php echo count($assignments); ?> Tugas</span>
                    </div>
                </div>
                <a href="/Website/courses-dosen" style="color: white; display: flex; align-items: center; gap: 5px;">
                    <i class='bx bx-arrow-back'></i> Kembali
                </a>
            </div>
            
            <div class="tabs">
                <button class="tab-btn active" data-tab="lessons">Lesson</button>
                <button class="tab-btn" data-tab="students">Mahasiswa</button>
                <button class="tab-btn" data-tab="assignments">Tugas</button>
            </div>
            
            <div class="tab-content active" id="lessons">
                <div class="card">
                    <div class="card-header">
                        <h3>Daftar Lesson</h3>
                        <button class="btn-add" onclick="openLessonModal()">
                            <i class='bx bx-plus'></i> Tambah Lesson
                        </button>
                    </div>
                    <div class="card-body">
                        <?php if (empty($lessons)): ?>
                        <div class="empty-state">
                            <i class='bx bxs-book-content'></i>
                            <h4>Belum Ada Lesson</h4>
                            <p>Tambahkan lesson pertama untuk kursus ini.</p>
                        </div>
                        <?php else: ?>
                            <?php foreach ($lessons as $i => $l): ?>
                            <div class="lesson-item" style="cursor: pointer;" onclick="viewLesson(<?php echo htmlspecialchars(json_encode($l)); ?>)">
                                <div class="lesson-num"><?php echo $i + 1; ?></div>
                                <div class="lesson-info">
                                    <h4><?php echo htmlspecialchars($l['title']); ?></h4>
                                    <p><?php echo $l['duration'] ?? '10'; ?> menit • <?php echo $l['video_url'] ? 'Video' : 'Teks'; ?></p>
                                </div>
                                <div class="lesson-actions" style="display: flex; gap: 8px;" onclick="event.stopPropagation();">
                                    <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($l)); ?>)" style="padding: 8px 12px; background: rgba(111,66,193,0.1); color: #6f42c1; border: none; border-radius: 8px; cursor: pointer;">
                                        <i class='bx bx-edit'></i>
                                    </button>
                                    <button onclick="deleteLesson(<?php echo $l['id']; ?>)" style="padding: 8px 12px; background: rgba(231,74,59,0.1); color: #e74a3b; border: none; border-radius: 8px; cursor: pointer;">
                                        <i class='bx bx-trash'></i>
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="tab-content" id="students">
                <div class="card">
                    <div class="card-header">
                        <h3>Mahasiswa Terdaftar</h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($students)): ?>
                        <div class="empty-state">
                            <i class='bx bxs-user-x'></i>
                            <h4>Belum Ada Mahasiswa</h4>
                        </div>
                        <?php else: ?>
                            <?php foreach ($students as $s): ?>
                            <div class="student-row">
                                <img src="<?php echo $s['avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($s['full_name']); ?>" class="student-avatar">
                                <div class="student-info">
                                    <h4><?php echo htmlspecialchars($s['full_name']); ?></h4>
                                    <p><?php echo htmlspecialchars($s['email']); ?></p>
                                </div>
                                <div class="student-progress">
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $s['progress'] ?? 0; ?>%"></div>
                                    </div>
                                    <p style="font-size: 12px; text-align: center; margin-top: 5px;"><?php echo $s['progress'] ?? 0; ?>%</p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="tab-content" id="assignments">
                <div class="card">
                    <div class="card-header">
                        <h3>Daftar Tugas</h3>
                        <a href="/Website/assignments-dosen" class="btn-add"><i class='bx bx-plus'></i> Buat Tugas</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($assignments)): ?>
                        <div class="empty-state">
                            <i class='bx bxs-file'></i>
                            <h4>Belum Ada Tugas</h4>
                        </div>
                        <?php else: ?>
                            <?php foreach ($assignments as $a): ?>
                            <div class="lesson-item" style="cursor: pointer;" onclick="viewDosenAssignmentDetail(<?php echo htmlspecialchars(json_encode([
                                'id' => $a['id'],
                                'title' => $a['title'],
                                'description' => $a['description'] ?? '',
                                'instructions' => $a['instructions'] ?? '',
                                'course' => $course['title'],
                                'deadline' => date('d M Y, H:i', strtotime($a['deadline'])),
                                'maxScore' => $a['max_score'] ?? 100,
                                'instructionFile' => $a['instruction_file'] ?? null,
                                'instructionFileName' => $a['instruction_file_name'] ?? null,
                                'totalSubmissions' => $a['submission_count'] ?? 0,
                                'pendingCount' => 0,
                                'gradedCount' => 0
                            ], JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8'); ?>)">
                                <div class="lesson-num"><i class='bx bxs-file'></i></div>
                                <div class="lesson-info">
                                    <h4><?php echo htmlspecialchars($a['title']); ?></h4>
                                    <p>Deadline: <?php echo date('d M Y, H:i', strtotime($a['deadline'])); ?> • <?php echo $a['submission_count']; ?> submission</p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Add Lesson Modal -->
    <div class="modal-overlay" id="lessonModal">
        <div class="modal-box" style="max-width: 550px;">
            <div class="modal-header">
                <h3>Tambah Lesson Baru</h3>
                <button class="modal-close" onclick="closeLessonModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="lessonForm">
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 500;">Judul Lesson *</label>
                        <input type="text" id="lessonTitle" placeholder="Contoh: Pengenalan HTML" required
                               style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 10px; background: var(--bg-body); color: var(--text-main);">
                    </div>
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 500;">Deskripsi</label>
                        <textarea id="lessonDesc" placeholder="Deskripsi singkat lesson..." rows="3"
                                  style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 10px; background: var(--bg-body); color: var(--text-main);"></textarea>
                    </div>
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 500;">URL Video (YouTube Embed)</label>
                        <input type="url" id="lessonVideo" placeholder="https://www.youtube.com/embed/..."
                               style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 10px; background: var(--bg-body); color: var(--text-main);">
                        <small style="color: var(--text-sub);">Gunakan format embed: https://www.youtube.com/embed/VIDEO_ID</small>
                    </div>
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 500;">Durasi (menit)</label>
                        <input type="number" id="lessonDuration" value="15" min="1"
                               style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 10px; background: var(--bg-body); color: var(--text-main);">
                    </div>
                    <div class="form-group">
                        <label style="display: block; margin-bottom: 8px; font-weight: 500;">Urutan</label>
                        <input type="number" id="lessonOrder" value="<?php echo count($lessons) + 1; ?>" min="1"
                               style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 10px; background: var(--bg-body); color: var(--text-main);">
                    </div>
                </form>
            </div>
            <div class="modal-footer" style="padding: 20px; border-top: 1px solid var(--border); display: flex; gap: 10px; justify-content: flex-end;">
                <button class="btn-secondary" onclick="closeLessonModal()" style="padding: 10px 20px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-body); cursor: pointer;">Batal</button>
                <button class="btn-add" onclick="createLesson()">
                    <i class='bx bx-check'></i> Simpan Lesson
                </button>
            </div>
        </div>
    </div>
    
    <script src="/Website/public/js/dashboard.js"></script>
    <script>
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                document.getElementById(this.dataset.tab).classList.add('active');
            });
        });
        
        function openLessonModal() {
            document.getElementById('lessonModal').classList.add('active');
        }
        
        function closeLessonModal() {
            document.getElementById('lessonModal').classList.remove('active');
            document.getElementById('lessonForm').reset();
        }
        
        function createLesson() {
            const title = document.getElementById('lessonTitle').value.trim();
            if (!title) {
                Swal.fire('Perhatian', 'Judul lesson harus diisi', 'warning');
                return;
            }
            
            fetch('/Website/api/lessons.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'create',
                    course_id: <?php echo $course_id; ?>,
                    title: title,
                    description: document.getElementById('lessonDesc').value,
                    video_url: document.getElementById('lessonVideo').value,
                    duration: parseInt(document.getElementById('lessonDuration').value) || 15,
                    lesson_order: parseInt(document.getElementById('lessonOrder').value) || 1
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Berhasil!', 'Lesson berhasil ditambahkan', 'success').then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message || 'Terjadi kesalahan', 'error');
                }
        });
        }
        
        function deleteLesson(id) {
            Swal.fire({
                title: 'Hapus Lesson?',
                text: 'Lesson akan dihapus permanen',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e74a3b',
                confirmButtonText: 'Ya, Hapus'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('/Website/api/lessons.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'delete', lesson_id: id })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Terhapus!', 'Lesson berhasil dihapus', 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Gagal', data.message || 'Terjadi kesalahan', 'error');
                        }
                    });
                }
            });
        }
        
        // View lesson detail popup
        function viewLesson(lesson) {
            let videoHtml = '';
            if (lesson.video_url) {
                videoHtml = `<iframe src="${lesson.video_url}" style="width: 100%; height: 250px; border-radius: 10px; margin-top: 15px;" frameborder="0" allowfullscreen></iframe>`;
            }
            
            Swal.fire({
                title: lesson.title,
                html: `
                    <div style="text-align: left;">
                        <p><strong>Deskripsi:</strong></p>
                        <p style="color: #666;">${lesson.description || 'Tidak ada deskripsi'}</p>
                        <p style="margin-top: 10px;"><strong>Durasi:</strong> ${lesson.duration || 10} menit</p>
                        ${videoHtml}
                    </div>
                `,
                width: '600px',
                showCloseButton: true,
                confirmButtonText: 'Edit Lesson',
                confirmButtonColor: '#6f42c1',
                showCancelButton: true,
                cancelButtonText: 'Tutup'
            }).then((result) => {
                if (result.isConfirmed) {
                    openEditModal(lesson);
                }
            });
        }
        
        // Edit modal
        let editingLessonId = null;
        
        function openEditModal(lesson) {
            editingLessonId = lesson.id;
            
            Swal.fire({
                title: 'Edit Lesson',
                html: `
                    <div style="text-align: left;">
                        <div style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 500;">Judul Lesson *</label>
                            <input type="text" id="editTitle" value="${lesson.title}" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 10px;">
                        </div>
                        <div style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 500;">Deskripsi</label>
                            <textarea id="editDesc" rows="3" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 10px;">${lesson.description || ''}</textarea>
                        </div>
                        <div style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 500;">URL Video (YouTube)</label>
                            <input type="url" id="editVideo" value="${lesson.video_url || ''}" placeholder="https://www.youtube.com/embed/..." style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 10px;">
                            <small style="color: #666;">Format: https://youtube.com/watch?v=... atau https://www.youtube.com/embed/...</small>
                        </div>
                    </div>
                `,
                width: '550px',
                showCloseButton: true,
                confirmButtonText: 'Simpan Perubahan',
                confirmButtonColor: '#6f42c1',
                showCancelButton: true,
                cancelButtonText: 'Batal',
                preConfirm: () => {
                    const title = document.getElementById('editTitle').value.trim();
                    if (!title) {
                        Swal.showValidationMessage('Judul lesson harus diisi');
                        return false;
                    }
                    return {
                        title: title,
                        description: document.getElementById('editDesc').value,
                        video_url: document.getElementById('editVideo').value
                    };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    updateLesson(editingLessonId, result.value);
                }
            });
        }
        
        function updateLesson(id, data) {
            fetch('/Website/api/lessons.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'update',
                    lesson_id: id,
                    title: data.title,
                    description: data.description,
                    video_url: data.video_url
                })
            })
            .then(res => res.json())
            .then(result => {
                if (result.success) {
                    Swal.fire('Berhasil!', 'Lesson berhasil diperbarui', 'success').then(() => location.reload());
                } else {
                    Swal.fire('Gagal', result.message || 'Terjadi kesalahan', 'error');
                }
            });
        }
        
        document.getElementById('lessonModal').addEventListener('click', function(e) {
            if (e.target === this) closeLessonModal();
        });
        
        // Preview file in popup
        function previewFile(url) {
            const ext = url.split('.').pop().toLowerCase();
            let content = '';
            if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
                content = `<img src="${url}" style="max-width: 100%; border-radius: 10px;">`;
            } else if (['mp4', 'webm'].includes(ext)) {
                content = `<video controls style="max-width: 100%;"><source src="${url}" type="video/${ext}"></video>`;
            } else if (ext === 'pdf') {
                content = `<iframe src="${url}" style="width: 100%; height: 70vh; border: none;"></iframe>`;
            } else if (['doc', 'docx'].includes(ext)) {
                content = `
                    <div style="text-align: center; padding: 30px;">
                        <i class='bx bxs-file-doc' style="font-size: 80px; color: #6f42c1;"></i>
                        <p style="margin-top: 15px;">File Word tidak dapat ditampilkan di browser.</p>
                        <a href="${url}" download style="display: inline-block; margin-top: 15px; padding: 12px 25px; background: #6f42c1; color: white; border-radius: 10px; text-decoration: none;">
                            <i class='bx bx-download'></i> Download File
                        </a>
                    </div>
                `;
            } else {
                content = `
                    <div style="text-align: center; padding: 30px;">
                        <i class='bx bxs-file' style="font-size: 80px; color: #858796;"></i>
                        <p style="margin-top: 15px;">Preview tidak tersedia untuk file .${ext}</p>
                        <a href="${url}" download style="display: inline-block; margin-top: 15px; padding: 12px 25px; background: #1cc88a; color: white; border-radius: 10px; text-decoration: none;">
                            <i class='bx bx-download'></i> Download File
                        </a>
                    </div>
                `;
            }
            
            Swal.fire({
                title: 'Preview File',
                html: content,
                width: '80%',
                showCloseButton: true,
                showConfirmButton: false
            });
        }
        
        // View dosen assignment detail popup
        function viewDosenAssignmentDetail(data) {
            let instructionFileHtml = '';
            if (data.instructionFile) {
                instructionFileHtml = `
                    <div style="margin-top: 15px; padding: 15px; background: rgba(111,66,193,0.1); border-radius: 12px; border-left: 4px solid #6f42c1;">
                        <p style="font-weight: 600; margin-bottom: 10px; color: #6f42c1;"><i class='bx bx-file'></i> File Instruksi:</p>
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                            <i class='bx bxs-file-pdf' style="font-size: 28px; color: #6f42c1;"></i>
                            <span style="font-size: 13px; color: #555;">${data.instructionFileName || 'File Instruksi'}</span>
                        </div>
                        <div style="display: flex; gap: 10px;">
                            <button onclick="previewFile('${data.instructionFile}')" style="padding: 10px 15px; background: #6f42c1; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 13px;">
                                <i class='bx bx-show'></i> Preview
                            </button>
                            <a href="${data.instructionFile}" download style="padding: 10px 15px; background: #28a745; color: white; border: none; border-radius: 8px; text-decoration: none; font-size: 13px;">
                                <i class='bx bx-download'></i> Download
                            </a>
                        </div>
                    </div>
                `;
            }
            
            Swal.fire({
                title: '',
                html: `
                    <div style="text-align: center; padding: 10px 0;">
                        <div style="width: 70px; height: 70px; background: linear-gradient(135deg, #6f42c1 0%, #4e73df 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                            <i class='bx bx-task' style="font-size: 35px; color: white;"></i>
                        </div>
                        <h2 style="font-size: 20px; margin-bottom: 8px; color: #333;">${data.title}</h2>
                        <span style="display: inline-block; padding: 5px 15px; background: rgba(111,66,193,0.15); color: #6f42c1; border-radius: 20px; font-size: 12px; font-weight: 600;">${data.course}</span>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin: 20px 0; text-align: center;">
                        <div style="padding: 12px; background: #f8f9fa; border-radius: 12px;">
                            <div style="font-size: 20px; font-weight: bold; color: #6f42c1;">${data.totalSubmissions}</div>
                            <div style="font-size: 11px; color: #666;">Dikumpulkan</div>
                        </div>
                        <div style="padding: 12px; background: #f8f9fa; border-radius: 12px;">
                            <div style="font-size: 20px; font-weight: bold; color: #f6c23e;">${data.pendingCount}</div>
                            <div style="font-size: 11px; color: #666;">Pending</div>
                        </div>
                        <div style="padding: 12px; background: #f8f9fa; border-radius: 12px;">
                            <div style="font-size: 20px; font-weight: bold; color: #1cc88a;">${data.gradedCount}</div>
                            <div style="font-size: 11px; color: #666;">Dinilai</div>
                        </div>
                    </div>
                    
                    <div style="text-align: left;">
                        <div style="display: flex; gap: 20px; margin-bottom: 15px; flex-wrap: wrap;">
                            <p><i class='bx bx-calendar'></i> <strong>Deadline:</strong> ${data.deadline}</p>
                            <p><i class='bx bx-star'></i> <strong>Nilai Max:</strong> ${data.maxScore}</p>
                        </div>
                        ${data.description ? `<div style="padding: 12px; background: #f8f9fa; border-radius: 10px; margin-bottom: 15px;"><p style="font-weight: 500; margin-bottom: 5px;">Deskripsi:</p><p style="color: #555;">${data.description}</p></div>` : ''}
                        ${data.instructions ? `<div style="padding: 12px; background: #f8f9fa; border-radius: 10px; margin-bottom: 15px;"><p style="font-weight: 500; margin-bottom: 5px;">Instruksi:</p><p style="color: #555; white-space: pre-wrap;">${data.instructions}</p></div>` : ''}
                        ${instructionFileHtml}
                    </div>
                `,
                width: '550px',
                showCloseButton: true,
                showConfirmButton: false
            });
        }
    </script>
</body>
</html>
