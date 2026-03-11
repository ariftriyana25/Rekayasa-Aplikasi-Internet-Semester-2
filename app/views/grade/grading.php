<?php
// grading.php - Penilaian Tugas Mahasiswa
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_GET['id']) || !isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
    header('Location: /Website/login-dosen');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];
$submission_id = $_GET['id'];

// User data
$userQuery = $conn->prepare("SELECT * FROM users WHERE id = ?");
$userQuery->execute([$user_id]);
$user = $userQuery->fetch(PDO::FETCH_ASSOC);
$user_name = $user['full_name'];
$user_avatar = $user['avatar'] ?? "https://ui-avatars.com/api/?name=".urlencode($user_name)."&background=6f42c1&color=fff";

// Settings
$settingsQuery = $conn->prepare("SELECT * FROM settings WHERE user_id = ?");
$settingsQuery->execute([$user_id]);
$settings = $settingsQuery->fetch(PDO::FETCH_ASSOC);
$theme = $settings['theme'] ?? 'light';
$ai_enabled = $settings['ai_assistant_enabled'] ?? 1;

// Notification count
$notifQuery = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$notifQuery->execute([$user_id]);
$notification_count = $notifQuery->fetchColumn() ?: 0;

// Get Submission Details
$query = "SELECT s.*, 
          a.title as assignment_title, a.description as assignment_desc, a.max_score, a.deadline,
          u.full_name as student_name, u.avatar as student_avatar, u.email as student_email,
          c.title as course_title, c.icon as course_icon
          FROM assignment_submissions s
          JOIN assignments a ON s.assignment_id = a.id
          JOIN courses c ON a.course_id = c.id
          JOIN users u ON s.user_id = u.id
          WHERE s.id = :sid AND c.instructor_id = :uid";
$stmt = $conn->prepare($query);
$stmt->bindParam(':sid', $submission_id);
$stmt->bindParam(':uid', $user_id);
$stmt->execute();
$submission = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$submission) {
    die("Submission tidak ditemukan atau Anda tidak memiliki akses.");
}

// Safe access to attachment
$attachment_url = $submission['file_path'] ?? null;
$file_extension = $attachment_url ? strtolower(pathinfo($attachment_url, PATHINFO_EXTENSION)) : '';

$page_title = "Penilaian Tugas";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penilaian - SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .grading-layout {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
        }
        
        .card {
            background: var(--bg-card);
            border-radius: 15px;
            border: 1px solid var(--border);
            padding: 25px;
            margin-bottom: 25px;
        }
        
        .card-header {
            display: flex;
            align-items: center;
            gap: 15px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border);
            margin-bottom: 20px;
        }
        
        .student-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #6f42c1;
        }
        
        .student-info h3 {
            font-size: 18px;
            color: var(--text-main);
            margin-bottom: 5px;
        }
        
        .student-info p {
            font-size: 13px;
            color: var(--text-sub);
        }
        
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .meta-item {
            background: var(--bg-body);
            padding: 15px;
            border-radius: 12px;
            text-align: center;
        }
        
        .meta-item .label {
            font-size: 12px;
            color: var(--text-sub);
            margin-bottom: 5px;
        }
        
        .meta-item .value {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-main);
        }
        
        .submission-content {
            background: var(--bg-body);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .submission-content h4 {
            font-size: 14px;
            color: var(--text-sub);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .submission-text {
            font-size: 15px;
            line-height: 1.8;
            color: var(--text-main);
            white-space: pre-wrap;
        }
        
        .attachment-section {
            margin-top: 20px;
        }
        
        .attachment-card {
            background: linear-gradient(135deg, #6f42c1 0%, #e74a8c 100%);
            border-radius: 12px;
            padding: 20px;
            color: white;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .attachment-icon {
            width: 50px;
            height: 50px;
            background: rgba(255,255,255,0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .attachment-info h5 {
            font-size: 16px;
            margin-bottom: 5px;
        }
        
        .attachment-info p {
            font-size: 12px;
            opacity: 0.9;
        }
        
        .attachment-actions {
            margin-left: auto;
            display: flex;
            gap: 10px;
        }
        
        .btn-attachment {
            padding: 10px 15px;
            background: rgba(255,255,255,0.2);
            border: none;
            border-radius: 8px;
            color: white;
            font-size: 13px;
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-attachment:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .grading-card h3 {
            font-size: 18px;
            color: var(--text-main);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .grading-card h3 i {
            color: #6f42c1;
        }
        
        .score-input-wrapper {
            text-align: center;
            margin-bottom: 25px;
        }
        
        .score-display {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 48px;
            font-weight: 700;
            color: #6f42c1;
        }
        
        .score-display input {
            width: 120px;
            font-size: 48px;
            font-weight: 700;
            text-align: center;
            border: none;
            background: transparent;
            color: #6f42c1;
            border-bottom: 3px solid #6f42c1;
        }
        
        .score-display input:focus {
            outline: none;
        }
        
        .score-display .max-score {
            color: var(--text-sub);
            font-size: 24px;
        }
        
        .score-slider {
            width: 100%;
            margin-top: 15px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-main);
            margin-bottom: 10px;
        }
        
        .form-group textarea {
            width: 100%;
            padding: 15px;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: var(--bg-body);
            color: var(--text-main);
            font-size: 14px;
            min-height: 150px;
            resize: vertical;
        }
        
        .form-group textarea:focus {
            outline: none;
            border-color: #6f42c1;
        }
        
        .btn-grade {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #6f42c1 0%, #e74a8c 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-grade:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(111, 66, 193, 0.3);
        }
        
        .quick-feedback {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .quick-btn {
            padding: 8px 15px;
            background: var(--bg-body);
            border: 1px solid var(--border);
            border-radius: 20px;
            font-size: 12px;
            color: var(--text-sub);
            cursor: pointer;
            transition: 0.3s;
        }
        
        .quick-btn:hover {
            border-color: #6f42c1;
            color: #6f42c1;
        }
        
        .preview-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.8);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        
        .preview-modal.active {
            display: flex;
        }
        
        .preview-content {
            background: white;
            border-radius: 15px;
            width: 90%;
            max-width: 1000px;
            max-height: 90vh;
            overflow: hidden;
        }
        
        .preview-header {
            padding: 20px;
            background: linear-gradient(135deg, #6f42c1 0%, #e74a8c 100%);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .preview-body {
            padding: 20px;
            max-height: 70vh;
            overflow: auto;
        }
        
        .preview-body iframe,
        .preview-body img,
        .preview-body video {
            width: 100%;
            border-radius: 10px;
        }
        
        @media (max-width: 1024px) {
            .grading-layout {
                grid-template-columns: 1fr;
            }
            
            .meta-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar-dosen.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar-dosen.php'; ?>
        
        <div class="content-area">
            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 25px;">
                <a href="/Website/assignments-dosen" style="color: var(--text-sub); font-size: 24px;">
                    <i class='bx bx-arrow-back'></i>
                </a>
                <h1 style="font-size: 24px;">Penilaian Tugas</h1>
            </div>
            
            <div class="grading-layout">
                <!-- Left: Submission Details -->
                <div>
                    <div class="card">
                        <div class="card-header">
                            <img src="<?php echo $submission['student_avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($submission['student_name']).'&background=4e73df&color=fff'; ?>" 
                                 alt="" class="student-avatar">
                            <div class="student-info">
                                <h3><?php echo htmlspecialchars($submission['student_name']); ?></h3>
                                <p><?php echo htmlspecialchars($submission['student_email']); ?></p>
                            </div>
                        </div>
                        
                        <div class="meta-grid">
                            <div class="meta-item">
                                <div class="label">Kursus</div>
                                <div class="value"><?php echo htmlspecialchars($submission['course_title']); ?></div>
                            </div>
                            <div class="meta-item">
                                <div class="label">Tugas</div>
                                <div class="value"><?php echo htmlspecialchars($submission['assignment_title']); ?></div>
                            </div>
                            <div class="meta-item">
                                <div class="label">Dikumpulkan</div>
                                <div class="value"><?php echo date('d M Y, H:i', strtotime($submission['submitted_at'] ?? $submission['created_at'])); ?></div>
                            </div>
                        </div>
                        
                        <div class="submission-content">
                            <h4><i class='bx bx-file-blank'></i> Jawaban Mahasiswa</h4>
                            <div class="submission-text"><?php echo nl2br(htmlspecialchars(trim($submission['submission_text'] ?? 'Tidak ada teks jawaban.'))); ?></div>
                        </div>
                        
                        <?php if($attachment_url): ?>
                        <div class="attachment-section">
                            <div class="attachment-card">
                                <div class="attachment-icon">
                                    <?php
                                    $iconClass = 'bx-file';
                                    if (in_array($file_extension, ['pdf'])) $iconClass = 'bxs-file-pdf';
                                    elseif (in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif'])) $iconClass = 'bxs-image';
                                    elseif (in_array($file_extension, ['mp4', 'webm', 'avi'])) $iconClass = 'bxs-video';
                                    elseif (in_array($file_extension, ['doc', 'docx'])) $iconClass = 'bxs-file-doc';
                                    elseif (in_array($file_extension, ['zip', 'rar'])) $iconClass = 'bxs-file-archive';
                                    ?>
                                    <i class='bx <?php echo $iconClass; ?>'></i>
                                </div>
                                <div class="attachment-info">
                                    <h5>File Lampiran</h5>
                                    <p><?php echo strtoupper($file_extension); ?> File</p>
                                </div>
                                <div class="attachment-actions">
                                    <button class="btn-attachment" onclick="previewFile('<?php echo $attachment_url; ?>', '<?php echo $file_extension; ?>')">
                                        <i class='bx bx-show'></i> Preview
                                    </button>
                                    <a href="<?php echo $attachment_url; ?>" download class="btn-attachment">
                                        <i class='bx bx-download'></i> Download
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Right: Grading Form -->
                <div>
                    <div class="card grading-card">
                        <h3><i class='bx bx-edit'></i> Berikan Nilai</h3>
                        
                        <form id="gradingForm">
                            <input type="hidden" name="action" value="save_grade">
                            <input type="hidden" name="submission_id" value="<?php echo $submission_id; ?>">
                            
                            <div class="score-input-wrapper">
                                <div class="score-display">
                                    <input type="number" name="score" id="scoreInput" 
                                           min="0" max="<?php echo $submission['max_score']; ?>" 
                                           value="<?php echo $submission['grade'] ?? '0'; ?>" required>
                                    <span class="max-score">/ <?php echo $submission['max_score']; ?></span>
                                </div>
                                <input type="range" class="score-slider" id="scoreSlider"
                                       min="0" max="<?php echo $submission['max_score']; ?>" 
                                       value="<?php echo $submission['grade'] ?? '0'; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label>Feedback Cepat</label>
                                <div class="quick-feedback">
                                    <button type="button" class="quick-btn" onclick="addFeedback('Bagus sekali! Pertahankan!')">👏 Bagus</button>
                                    <button type="button" class="quick-btn" onclick="addFeedback('Jawaban sudah benar, tapi bisa lebih detail.')">📝 Perlu Detail</button>
                                    <button type="button" class="quick-btn" onclick="addFeedback('Masih perlu perbaikan. Mohon review materi.')">⚠️ Perbaiki</button>
                                    <button type="button" class="quick-btn" onclick="addFeedback('Tugas tidak lengkap.')">❌ Tidak Lengkap</button>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Feedback / Komentar</label>
                                <textarea name="feedback" id="feedbackText" placeholder="Berikan masukan kepada mahasiswa..."><?php echo htmlspecialchars($submission['feedback'] ?? ''); ?></textarea>
                            </div>
                            
                            <button type="submit" class="btn-grade">
                                <i class='bx bx-save'></i> Simpan Nilai
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Preview Modal -->
    <div class="preview-modal" id="previewModal">
        <div class="preview-content">
            <div class="preview-header">
                <h3>Preview File</h3>
                <button onclick="closePreview()" style="background: none; border: none; color: white; font-size: 24px; cursor: pointer;">
                    <i class='bx bx-x'></i>
                </button>
            </div>
            <div class="preview-body" id="previewBody">
                <!-- Content loaded dynamically -->
            </div>
        </div>
    </div>
    
    <script src="/Website/public/js/dashboard.js"></script>
    <script>
        // Sync slider and input
        const scoreInput = document.getElementById('scoreInput');
        const scoreSlider = document.getElementById('scoreSlider');
        
        scoreInput.addEventListener('input', () => scoreSlider.value = scoreInput.value);
        scoreSlider.addEventListener('input', () => scoreInput.value = scoreSlider.value);
        
        // Quick feedback
        function addFeedback(text) {
            const textarea = document.getElementById('feedbackText');
            textarea.value = textarea.value ? textarea.value + '\n' + text : text;
        }
        
        // Preview file
        function previewFile(url, ext) {
            const body = document.getElementById('previewBody');
            
            if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
                body.innerHTML = `<img src="${url}" alt="Preview" style="max-width: 100%; border-radius: 10px;">`;
            } else if (['mp4', 'webm'].includes(ext)) {
                body.innerHTML = `<video controls style="max-width: 100%;"><source src="${url}" type="video/${ext}"></video>`;
            } else if (ext === 'pdf') {
                body.innerHTML = `<iframe src="${url}" style="width: 100%; height: 70vh; border: none;"></iframe>`;
            } else if (['doc', 'docx'].includes(ext)) {
                body.innerHTML = `
                    <div style="text-align: center; padding: 40px;">
                        <i class='bx bxs-file-doc' style="font-size: 80px; color: #6f42c1;"></i>
                        <p style="margin-top: 15px; color: var(--text-sub);">File Word tidak dapat ditampilkan di browser.</p>
                        <a href="${url}" download style="display: inline-block; margin-top: 15px; padding: 12px 25px; background: #6f42c1; color: white; border-radius: 10px; text-decoration: none;">
                            <i class='bx bx-download'></i> Download File
                        </a>
                    </div>
                `;
            } else if (['zip', 'rar'].includes(ext)) {
                body.innerHTML = `
                    <div style="text-align: center; padding: 40px;">
                        <i class='bx bxs-file-archive' style="font-size: 80px; color: #f6c23e;"></i>
                        <p style="margin-top: 15px; color: var(--text-sub);">File ZIP tidak dapat ditampilkan di browser.</p>
                        <a href="${url}" download style="display: inline-block; margin-top: 15px; padding: 12px 25px; background: #f6c23e; color: #333; border-radius: 10px; text-decoration: none;">
                            <i class='bx bx-download'></i> Download File
                        </a>
                    </div>
                `;
            } else {
                body.innerHTML = `
                    <div style="text-align: center; padding: 40px;">
                        <i class='bx bxs-file' style="font-size: 80px; color: #858796;"></i>
                        <p style="margin-top: 15px; color: var(--text-sub);">Preview tidak tersedia untuk file .${ext}</p>
                        <a href="${url}" download style="display: inline-block; margin-top: 15px; padding: 12px 25px; background: #1cc88a; color: white; border-radius: 10px; text-decoration: none;">
                            <i class='bx bx-download'></i> Download File
                        </a>
                    </div>
                `;
            }
            
            document.getElementById('previewModal').classList.add('active');
        }
        
        function closePreview() {
            document.getElementById('previewModal').classList.remove('active');
        }
        
        // Close on outside click
        document.getElementById('previewModal').addEventListener('click', function(e) {
            if (e.target === this) closePreview();
        });
        
        // Submit form
        $('#gradingForm').submit(function(e) {
            e.preventDefault();
            const formData = $(this).serialize();
            
            $.ajax({
                url: 'api/lecturer-action.php',
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if(response.success) {
                        Swal.fire({
                            title: 'Berhasil!',
                            text: 'Nilai berhasil disimpan!',
                            icon: 'success',
                            confirmButtonColor: '#6f42c1'
                        }).then(() => window.location.href = 'assignments-dosen.php');
                    } else {
                        Swal.fire('Gagal', response.message || 'Terjadi kesalahan', 'error');
                    }
                },
                error: function(xhr, status, error) {
                    console.log('Error:', xhr.responseText);
                    Swal.fire('Error', 'Gagal menghubungi server: ' + error, 'error');
                }
            });
        });
    </script>
</body>
</html>
