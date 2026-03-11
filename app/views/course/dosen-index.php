<?php
// courses-dosen.php - Lecturer Course Management
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
    header('Location: /Website/login-dosen');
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
$user_avatar = $user['avatar'] ?? "https://ui-avatars.com/api/?name=".urlencode($user_name)."&background=6f42c1&color=fff";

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

// Get courses
$courses_query = "SELECT c.*, 
                  (SELECT COUNT(*) FROM user_courses WHERE course_id = c.id) as enrolled_count,
                  (SELECT COUNT(*) FROM course_lessons WHERE course_id = c.id) as lesson_count,
                  (SELECT COUNT(*) FROM assignments WHERE course_id = c.id) as assignment_count
                  FROM courses c
                  WHERE c.instructor_id = :user_id
                  ORDER BY c.created_at DESC";
$stmt = $conn->prepare($courses_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Kelola Kursus";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kursus - SmartLearn Dosen</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --primary: #6f42c1; --primary-gradient: linear-gradient(135deg, #6f42c1 0%, #d63384 100%); }
        
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .page-header h1 { font-size: 28px; }
        
        .btn-create {
            display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px;
            background: var(--primary-gradient); color: white; border: none; border-radius: 12px;
            font-size: 14px; font-weight: 600; cursor: pointer; transition: 0.3s;
        }
        .btn-create:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(111, 66, 193, 0.3); }
        
        .courses-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 25px; }
        
        .course-card {
            background: var(--bg-card); border-radius: 20px; border: 1px solid var(--border);
            overflow: hidden; transition: 0.3s;
        }
        .course-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        
        .course-banner { height: 140px; background: var(--primary-gradient); position: relative; padding: 20px; }
        .course-banner h3 { color: white; font-size: 20px; margin-bottom: 5px; }
        .course-banner p { color: rgba(255,255,255,0.8); font-size: 13px; }
        
        .course-status {
            position: absolute; top: 15px; right: 15px; padding: 5px 12px; border-radius: 20px;
            font-size: 11px; font-weight: 600;
        }
        .course-status.active { background: rgba(28,200,138,0.9); color: white; }
        .course-status.draft { background: rgba(246,194,62,0.9); color: #333; }
        
        .course-body { padding: 20px; }
        
        .course-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 20px; }
        .stat { text-align: center; padding: 15px; background: var(--bg-body); border-radius: 12px; }
        .stat .num { font-size: 24px; font-weight: bold; color: var(--primary); }
        .stat .label { font-size: 11px; color: var(--text-sub); }
        
        .course-actions { display: flex; gap: 10px; }
        .btn-action {
            flex: 1; padding: 10px; border: none; border-radius: 10px; font-size: 13px;
            font-weight: 500; cursor: pointer; transition: 0.3s; display: flex;
            align-items: center; justify-content: center; gap: 5px;
        }
        .btn-edit { background: rgba(78,115,223,0.15); color: #4e73df; }
        .btn-delete { background: rgba(231,74,59,0.15); color: #e74a3b; }
        .btn-view { background: rgba(28,200,138,0.15); color: #1cc88a; }
        
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; }
        .modal-box { background: var(--bg-card); border-radius: 20px; width: 90%; max-width: 550px; max-height: 90vh; overflow-y: auto; }
        .modal-header { padding: 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
        .modal-close { background: none; border: none; font-size: 24px; color: var(--text-sub); cursor: pointer; }
        .modal-body { padding: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 10px;
            background: var(--bg-body); color: var(--text-main); font-size: 14px;
        }
        .form-group textarea { min-height: 100px; resize: vertical; }
        .modal-footer { padding: 20px; border-top: 1px solid var(--border); display: flex; justify-content: flex-end; gap: 10px; }
        
        .empty-state { text-align: center; padding: 60px; color: var(--text-sub); }
        .empty-state i { font-size: 80px; color: var(--border); margin-bottom: 20px; }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar-dosen.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar-dosen.php'; ?>
        
        <div class="content-area">
            <div class="page-header">
                <h1>📚 Kelola Kursus</h1>
                <button class="btn-create" onclick="openCreateModal()">
                    <i class='bx bx-plus'></i> Buat Kursus Baru
                </button>
            </div>
            
            <?php if (empty($courses)): ?>
            <div class="empty-state">
                <i class='bx bxs-book-add'></i>
                <h3>Belum Ada Kursus</h3>
                <p>Buat kursus pertama Anda untuk mulai mengajar.</p>
            </div>
            <?php else: ?>
            <div class="courses-grid">
                <?php foreach ($courses as $course): ?>
                <div class="course-card">
                    <div class="course-banner">
                        <span class="course-status <?php echo ($course['status'] ?? 'active') === 'active' ? 'active' : 'draft'; ?>">
                            <?php echo ($course['status'] ?? 'active') === 'active' ? 'Aktif' : 'Draft'; ?>
                        </span>
                        <h3><?php echo htmlspecialchars($course['title']); ?></h3>
                        <p><?php echo htmlspecialchars($course['category'] ?? 'Umum'); ?></p>
                    </div>
                    <div class="course-body">
                        <div class="course-stats">
                            <div class="stat">
                                <div class="num"><?php echo $course['enrolled_count']; ?></div>
                                <div class="label">Mahasiswa</div>
                            </div>
                            <div class="stat">
                                <div class="num"><?php echo $course['lesson_count']; ?></div>
                                <div class="label">Lesson</div>
                            </div>
                            <div class="stat">
                                <div class="num"><?php echo $course['assignment_count']; ?></div>
                                <div class="label">Tugas</div>
                            </div>
                        </div>
                        <div class="course-actions">
                            <button class="btn-action btn-view" onclick="location.href='course-detail-dosen.php?id=<?php echo $course['id']; ?>'">
                                <i class='bx bx-show'></i> Lihat
                            </button>
                            <button class="btn-action btn-edit" onclick="editCourse(<?php echo $course['id']; ?>)">
                                <i class='bx bx-edit'></i> Edit
                            </button>
                            <button class="btn-action btn-delete" onclick="deleteCourse(<?php echo $course['id']; ?>)">
                                <i class='bx bx-trash'></i>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>
    
    <!-- Create Modal -->
    <div class="modal-overlay" id="createModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Buat Kursus Baru</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="courseForm">
                    <div class="form-group">
                        <label>Judul Kursus *</label>
                        <input type="text" id="courseTitle" placeholder="Contoh: Web Development dengan PHP" required>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea id="courseDesc" placeholder="Deskripsi kursus..."></textarea>
                    </div>
                    <div class="form-group">
                        <label>Kategori</label>
                        <select id="courseCategory">
                            <option value="Programming">Programming</option>
                            <option value="Database">Database</option>
                            <option value="Web Development">Web Development</option>
                            <option value="Mobile Development">Mobile Development</option>
                            <option value="Design">Design</option>
                            <option value="Data Science">Data Science</option>
                            <option value="Other">Lainnya</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" onclick="closeModal()">Batal</button>
                <button class="btn-primary" onclick="createCourse()"><i class='bx bx-check'></i> Simpan</button>
            </div>
        </div>
    </div>
    
    <script src="/Website/public/js/dashboard.js"></script>
    <script>
        function openCreateModal() { document.getElementById('createModal').classList.add('active'); }
        function closeModal() { document.getElementById('createModal').classList.remove('active'); }
        
        function createCourse() {
            const title = document.getElementById('courseTitle').value.trim();
            if (!title) { Swal.fire('Perhatian', 'Judul kursus wajib diisi', 'warning'); return; }
            
            fetch('/Website/api/courses.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'create',
                    title: title,
                    description: document.getElementById('courseDesc').value,
                    category: document.getElementById('courseCategory').value
                })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Berhasil!', 'Kursus berhasil dibuat', 'success').then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message, 'error');
                }
            });
        }
        
        function deleteCourse(id) {
            Swal.fire({
                title: 'Hapus Kursus?',
                text: 'Semua data termasuk lesson dan tugas akan dihapus!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e74a3b',
                confirmButtonText: 'Ya, Hapus'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('/Website/api/courses.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'delete', course_id: id })
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) location.reload();
                        else Swal.fire('Gagal', data.message, 'error');
                    });
                }
            });
        }
        
        document.getElementById('createModal').addEventListener('click', e => { if (e.target === e.currentTarget) closeModal(); });
        
        // Edit course function
        function editCourse(id) {
            // First fetch current course data
            fetch(`api/courses.php?action=detail&course_id=${id}`)
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        const course = data.data;
                        Swal.fire({
                            title: 'Edit Kursus',
                            html: `
                                <div style="text-align: left;">
                                    <div style="margin-bottom: 15px;">
                                        <label style="display: block; margin-bottom: 5px; font-weight: 500;">Judul Kursus *</label>
                                        <input type="text" id="editCourseTitle" value="${course.title}" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 10px;">
                                    </div>
                                    <div style="margin-bottom: 15px;">
                                        <label style="display: block; margin-bottom: 5px; font-weight: 500;">Deskripsi</label>
                                        <textarea id="editCourseDesc" rows="3" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 10px;">${course.description || ''}</textarea>
                                    </div>
                                    <div>
                                        <label style="display: block; margin-bottom: 5px; font-weight: 500;">Kategori</label>
                                        <select id="editCourseCategory" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 10px;">
                                            <option value="Programming" ${course.category === 'Programming' ? 'selected' : ''}>Programming</option>
                                            <option value="Database" ${course.category === 'Database' ? 'selected' : ''}>Database</option>
                                            <option value="Web Development" ${course.category === 'Web Development' ? 'selected' : ''}>Web Development</option>
                                            <option value="Mobile Development" ${course.category === 'Mobile Development' ? 'selected' : ''}>Mobile Development</option>
                                            <option value="Design" ${course.category === 'Design' ? 'selected' : ''}>Design</option>
                                            <option value="Data Science" ${course.category === 'Data Science' ? 'selected' : ''}>Data Science</option>
                                            <option value="Other" ${course.category === 'Other' ? 'selected' : ''}>Lainnya</option>
                                        </select>
                                    </div>
                                </div>
                            `,
                            width: '500px',
                            showCloseButton: true,
                            confirmButtonText: 'Simpan Perubahan',
                            confirmButtonColor: '#6f42c1',
                            showCancelButton: true,
                            cancelButtonText: 'Batal',
                            preConfirm: () => {
                                const title = document.getElementById('editCourseTitle').value.trim();
                                if (!title) {
                                    Swal.showValidationMessage('Judul kursus wajib diisi');
                                    return false;
                                }
                                return {
                                    title: title,
                                    description: document.getElementById('editCourseDesc').value,
                                    category: document.getElementById('editCourseCategory').value
                                };
                            }
                        }).then((result) => {
                            if (result.isConfirmed) {
                                fetch('/Website/api/courses.php', {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json' },
                                    body: JSON.stringify({
                                        action: 'update',
                                        course_id: id,
                                        title: result.value.title,
                                        description: result.value.description,
                                        category: result.value.category
                                    })
                                })
                                .then(r => r.json())
                                .then(data => {
                                    if (data.success) {
                                        Swal.fire('Berhasil!', 'Kursus berhasil diperbarui', 'success').then(() => location.reload());
                                    } else {
                                        Swal.fire('Gagal', data.message || 'Terjadi kesalahan', 'error');
                                    }
                                });
                            }
                        });
                    } else {
                        Swal.fire('Error', 'Gagal memuat data kursus', 'error');
                    }
                });
        }
    </script>
</body>
</html>