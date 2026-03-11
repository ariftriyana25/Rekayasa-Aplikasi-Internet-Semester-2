<?php
// website/course-content.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
    header('Location: /Website/login');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

$course_id = $_GET['id'] ?? 0;

// Verify ownership
$check = $conn->prepare("SELECT * FROM courses WHERE id = :cid AND instructor_id = :uid");
$check->execute([':cid' => $course_id, ':uid' => $user_id]);
$course = $check->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    echo "Akses ditolak atau kursus tidak ditemukan.";
    exit();
}

// Get Theme
$settings_query = "SELECT theme FROM settings WHERE user_id = :id";
$stmt = $conn->prepare($settings_query);
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$theme = $stmt->fetchColumn() ?: 'light';

// Get Lessons
$l_query = "SELECT * FROM course_lessons WHERE course_id = :cid ORDER BY order_number ASC";
$stmt = $conn->prepare($l_query);
$stmt->bindParam(':cid', $course_id);
$stmt->execute();
$lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Kelola Konten: " . $course['title'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Materi - SmartLearn</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <link rel="stylesheet" href="/Website/public/css/dashboard-dosen.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar-dosen.php'; ?>
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar.php'; ?>
        
        <div class="content-area">
            <div class="page-header-row">
                <div style="display: flex; align-items: center; gap: 15px;">
                    <a href="/Website/courses-dosen" class="back-link"><i class='bx bx-arrow-back'></i></a>
                    <h3>Modul Video: <?php echo htmlspecialchars($course['title']); ?></h3>
                </div>
                <button class="btn-primary" onclick="openModal('addLessonModal')">
                    <i class='bx bx-plus'></i> Tambah Modul
                </button>
            </div>

            <div class="lesson-management-list">
                <?php if (empty($lessons)): ?>
                    <div class="empty-state">
                        <i class='bx bx-play-circle'></i>
                        <p>Belum ada modul video untuk kursus ini.</p>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Judul Modul</th>
                                        <th>Video URL</th>
                                        <th>Durasi</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($lessons as $l): ?>
                                    <tr>
                                        <td><?php echo $l['order_number']; ?></td>
                                        <td>
                                            <div style="font-weight: 600;"><?php echo htmlspecialchars($l['title']); ?></div>
                                            <div style="font-size: 11px; color: var(--text-muted);"><?php echo htmlspecialchars(substr($l['description'], 0, 50)); ?>...</div>
                                        </td>
                                        <td><a href="<?php echo $l['video_url']; ?>" target="_blank" class="text-primary"><?php echo parse_url($l['video_url'], PHP_URL_HOST); ?></a></td>
                                        <td><?php echo floor($l['video_duration'] / 60); ?>m</td>
                                        <td>
                                            <div style="display: flex; gap: 10px;">
                                                <button class="action-btn" onclick="deleteLesson(<?php echo $l['id']; ?>)">
                                                    <i class='bx bx-trash text-danger'></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Add Lesson Modal -->
    <div id="addLessonModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('addLessonModal')">&times;</span>
            <h3>Tambah Modul Video Baru</h3>
            <form id="lessonForm">
                <input type="hidden" name="action" value="add_lesson">
                <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
                
                <div class="form-group">
                    <label>Judul Modul</label>
                    <input type="text" name="title" placeholder="Contoh: Pengenalan HTML" required>
                </div>
                
                <div class="form-group">
                    <label>Video URL (YouTube)</label>
                    <input type="url" name="video_url" placeholder="https://www.youtube.com/watch?v=..." required>
                </div>

                <div class="row">
                    <div class="col">
                        <div class="form-group">
                            <label>Nomor Urut</label>
                            <input type="number" name="order_number" value="<?php echo count($lessons) + 1; ?>" required>
                        </div>
                    </div>
                    <div class="col">
                        <div class="form-group">
                            <label>Durasi (Detik)</label>
                            <input type="number" name="video_duration" placeholder="Contoh: 600" required>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Deskripsi Singkat</label>
                    <textarea name="description" rows="2"></textarea>
                </div>
                
                <button type="submit" class="btn-primary" style="width: 100%;">Simpan Modul</button>
            </form>
        </div>
    </div>

    <script src="/Website/public/js/dashboard.js"></script>
    <script>
        $('#lessonForm').submit(function(e) {
            e.preventDefault();
            const formData = $(this).serialize();
            
            $.ajax({
                url: 'api/lecturer-action.php',
                type: 'POST',
                data: formData,
                success: function(response) {
                    if(response.success) {
                        Swal.fire('Berhasil', 'Modul berhasil ditambahkan', 'success')
                            .then(() => location.reload());
                    } else {
                        Swal.fire('Gagal', response.message, 'error');
                    }
                }
            });
        });

        function deleteLesson(id) {
            Swal.fire({
                title: 'Hapus Modul?',
                text: "Modul akan dihapus permanen!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Hapus'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.post('api/lecturer-action.php', {action: 'delete_lesson', id: id}, function(res) {
                        if(res.success) location.reload();
                    });
                }
            });
        }
    </script>
    <style>
        .back-link {
            font-size: 24px;
            color: var(--text-color);
            display: flex;
            align-items: center;
        }
    </style>
</body>
</html>
