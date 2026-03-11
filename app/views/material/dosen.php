<?php
// materials-dosen.php - Lecturer Materials Management
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
    header('Location: /Website/login-dosen');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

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

// Get materials
$materials_query = "SELECT m.*, c.title as course_title FROM materials m
                    JOIN courses c ON m.course_id = c.id
                    WHERE m.uploaded_by = :user_id
                    ORDER BY m.created_at DESC";
$stmt = $conn->prepare($materials_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$materials = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get courses for upload
$courses = $conn->prepare("SELECT id, title FROM courses WHERE instructor_id = ?");
$courses->execute([$user_id]);
$my_courses = $courses->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Materi Ajar";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Materi Ajar - SmartLearn Dosen</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --primary: #6f42c1; --primary-gradient: linear-gradient(135deg, #6f42c1 0%, #d63384 100%); }
        
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .page-header h1 { font-size: 28px; }
        
        .btn-upload { display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; background: var(--primary-gradient); color: white; border: none; border-radius: 12px; font-size: 14px; font-weight: 600; cursor: pointer; }
        
        .materials-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
        
        .material-card { background: var(--bg-card); border-radius: 15px; border: 1px solid var(--border); overflow: hidden; transition: 0.3s; }
        .material-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        
        .material-header { padding: 20px; background: var(--primary-gradient); display: flex; align-items: center; gap: 15px; }
        .file-icon { width: 50px; height: 50px; background: rgba(255,255,255,0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 24px; color: white; }
        .file-info { color: white; }
        .file-info h4 { font-size: 14px; margin-bottom: 3px; }
        .file-info span { font-size: 12px; opacity: 0.8; }
        
        .material-body { padding: 20px; }
        .material-title { font-size: 16px; font-weight: 600; color: var(--text-main); margin-bottom: 8px; }
        .material-course { font-size: 13px; color: var(--text-sub); margin-bottom: 10px; display: flex; align-items: center; gap: 5px; }
        .material-stats { display: flex; gap: 15px; font-size: 12px; color: var(--text-sub); margin-bottom: 15px; }
        
        .material-actions { display: flex; gap: 10px; }
        .btn-action { flex: 1; padding: 10px; border: none; border-radius: 8px; font-size: 12px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 5px; }
        .btn-delete { background: rgba(231,74,59,0.15); color: #e74a3b; }
        
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; }
        .modal-box { background: var(--bg-card); border-radius: 20px; width: 90%; max-width: 500px; }
        .modal-header { padding: 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
        .modal-close { background: none; border: none; font-size: 24px; color: var(--text-sub); cursor: pointer; }
        .modal-body { padding: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; }
        .form-group input, .form-group select { width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 10px; background: var(--bg-body); color: var(--text-main); }
        .modal-footer { padding: 20px; border-top: 1px solid var(--border); display: flex; justify-content: flex-end; gap: 10px; }
        
        .upload-zone { border: 2px dashed var(--border); border-radius: 15px; padding: 40px; text-align: center; cursor: pointer; transition: 0.3s; }
        .upload-zone:hover { border-color: var(--primary); background: rgba(111,66,193,0.05); }
        .upload-zone i { font-size: 48px; color: var(--text-sub); margin-bottom: 10px; }
        
        .empty-state { text-align: center; padding: 60px; color: var(--text-sub); }
        .empty-state i { font-size: 70px; color: var(--border); margin-bottom: 15px; }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar-dosen.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar-dosen.php'; ?>
        
        <div class="content-area">
            <div class="page-header">
                <h1>📁 Materi Ajar</h1>
                <button class="btn-upload" onclick="openUploadModal()">
                    <i class='bx bx-upload'></i> Upload Materi
                </button>
            </div>
            
            <?php if (empty($materials)): ?>
            <div class="empty-state">
                <i class='bx bxs-folder-open'></i>
                <h3>Belum Ada Materi</h3>
                <p>Upload materi pembelajaran untuk mahasiswa Anda.</p>
            </div>
            <?php else: ?>
            <div class="materials-grid">
                <?php foreach ($materials as $m): 
                    $ext = strtoupper($m['file_type'] ?? 'FILE');
                    $icon = 'bxs-file';
                    if (in_array($ext, ['PDF'])) $icon = 'bxs-file-pdf';
                    elseif (in_array($ext, ['DOC', 'DOCX'])) $icon = 'bxs-file-doc';
                    elseif (in_array($ext, ['PPT', 'PPTX'])) $icon = 'bxs-slideshow';
                    elseif (in_array($ext, ['MP4', 'AVI'])) $icon = 'bxs-video';
                ?>
                <div class="material-card">
                    <div class="material-header">
                        <div class="file-icon"><i class='bx <?php echo $icon; ?>'></i></div>
                        <div class="file-info">
                            <h4><?php echo $ext; ?></h4>
                            <span><?php echo $m['file_size'] ?? 'Unknown size'; ?></span>
                        </div>
                    </div>
                    <div class="material-body">
                        <h3 class="material-title"><?php echo htmlspecialchars($m['title']); ?></h3>
                        <p class="material-course"><i class='bx bxs-book'></i> <?php echo htmlspecialchars($m['course_title']); ?></p>
                        <div class="material-stats">
                            <span><i class='bx bx-download'></i> <?php echo $m['download_count'] ?? 0; ?> downloads</span>
                            <span><i class='bx bx-calendar'></i> <?php echo date('d M Y', strtotime($m['created_at'])); ?></span>
                        </div>
                        <div class="material-actions">
                            <button class="btn-action btn-delete" onclick="deleteMaterial(<?php echo $m['id']; ?>)">
                                <i class='bx bx-trash'></i> Hapus
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>
    
    <div class="modal-overlay" id="uploadModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Upload Materi Baru</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="uploadForm" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Pilih Kursus *</label>
                        <select id="materialCourse" required>
                            <option value="">-- Pilih Kursus --</option>
                            <?php foreach ($my_courses as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Judul Materi *</label>
                        <input type="text" id="materialTitle" placeholder="Contoh: Modul Bab 1" required>
                    </div>
                    <div class="form-group">
                        <label>File Materi *</label>
                        <div class="upload-zone" onclick="document.getElementById('materialFile').click()">
                            <i class='bx bx-cloud-upload'></i>
                            <p id="fileName">Klik untuk pilih file</p>
                            <input type="file" id="materialFile" style="display:none" accept=".pdf,.doc,.docx,.ppt,.pptx,.zip,.mp4">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" onclick="closeModal()">Batal</button>
                <button class="btn-primary" onclick="uploadMaterial()"><i class='bx bx-upload'></i> Upload</button>
            </div>
        </div>
    </div>
    
    <script src="/Website/public/js/dashboard.js"></script>
    <script>
        document.getElementById('materialFile').addEventListener('change', function() {
            document.getElementById('fileName').textContent = this.files[0]?.name || 'Klik untuk pilih file';
        });
        
        function openUploadModal() { document.getElementById('uploadModal').classList.add('active'); }
        function closeModal() { document.getElementById('uploadModal').classList.remove('active'); }
        
        function uploadMaterial() {
            const form = new FormData();
            form.append('action', 'upload');
            form.append('course_id', document.getElementById('materialCourse').value);
            form.append('title', document.getElementById('materialTitle').value);
            form.append('file', document.getElementById('materialFile').files[0]);
            
            if (!form.get('course_id') || !form.get('title') || !form.get('file').name) {
                Swal.fire('Perhatian', 'Lengkapi semua field', 'warning');
                return;
            }
            
            fetch('/Website/api/materials-action.php', { method: 'POST', body: form })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Berhasil!', 'Materi berhasil diupload', 'success').then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message, 'error');
                }
            });
        }
        
        function deleteMaterial(id) {
            Swal.fire({
                title: 'Hapus Materi?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e74a3b',
                confirmButtonText: 'Ya, Hapus'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('/Website/api/materials-action.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'delete', material_id: id })
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) location.reload();
                        else Swal.fire('Gagal', data.message, 'error');
                    });
                }
            });
        }
        
        document.getElementById('uploadModal').addEventListener('click', e => { if (e.target === e.currentTarget) closeModal(); });
    </script>
</body>
</html>