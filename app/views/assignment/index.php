<?php
// assignments.php - Student Assignments Page
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id'])) {
    header('Location: /Website/login');
    exit();
}

if ($_SESSION['role'] === 'dosen') {
    header('Location: /Website/assignments-dosen');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// Get user data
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

// Get all assignments
$query = "SELECT a.*, c.title as course_title, c.icon as course_icon, u.full_name as instructor_name,
          (SELECT id FROM assignment_submissions WHERE assignment_id = a.id AND user_id = :user_id LIMIT 1) as submission_id,
          (SELECT status FROM assignment_submissions WHERE assignment_id = a.id AND user_id = :user_id LIMIT 1) as submission_status,
          (SELECT grade FROM assignment_submissions WHERE assignment_id = a.id AND user_id = :user_id LIMIT 1) as grade,
          (SELECT feedback FROM assignment_submissions WHERE assignment_id = a.id AND user_id = :user_id LIMIT 1) as feedback,
          (SELECT submission_text FROM assignment_submissions WHERE assignment_id = a.id AND user_id = :user_id LIMIT 1) as my_submission,
          (SELECT file_path FROM assignment_submissions WHERE assignment_id = a.id AND user_id = :user_id LIMIT 1) as my_file,
          CASE WHEN a.deadline < NOW() THEN 1 ELSE 0 END as is_overdue
          FROM assignments a
          JOIN user_courses uc ON a.course_id = uc.course_id
          JOIN courses c ON a.course_id = c.id
          JOIN users u ON c.instructor_id = u.id
          WHERE uc.user_id = :user_id AND a.is_published = 1
          ORDER BY 
            CASE WHEN (SELECT id FROM assignment_submissions WHERE assignment_id = a.id AND user_id = :user_id) IS NULL THEN 0 ELSE 1 END,
            a.deadline ASC";
$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count stats
$pending = 0; $submitted = 0; $graded = 0;
foreach ($assignments as $a) {
    if ($a['submission_status'] === null && !$a['is_overdue']) $pending++;
    elseif ($a['submission_status'] === 'submitted') $submitted++;
    elseif ($a['grade'] !== null) $graded++;
}

$page_title = "Tugas";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tugas - SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .stats-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: var(--bg-card);
            border-radius: 15px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            border: 1px solid var(--border);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        
        .stat-icon.pending { background: linear-gradient(135deg, #f6c23e, #fd7e14); }
        .stat-icon.submitted { background: linear-gradient(135deg, #36b9cc, #4e73df); }
        .stat-icon.graded { background: linear-gradient(135deg, #1cc88a, #169b6b); }
        
        .stat-info h3 { font-size: 28px; color: var(--text-main); }
        .stat-info p { font-size: 13px; color: var(--text-sub); }
        
        .filter-tabs {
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
        
        .filter-btn.active, .filter-btn:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .assignments-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .assignment-card {
            background: var(--bg-card);
            border-radius: 15px;
            padding: 20px;
            border: 1px solid var(--border);
            display: flex;
            gap: 20px;
            transition: 0.3s;
        }
        
        .assignment-card:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .assignment-card.overdue { border-left: 4px solid #e74a3b; }
        .assignment-card.pending { border-left: 4px solid #f6c23e; }
        .assignment-card.submitted { border-left: 4px solid #36b9cc; }
        .assignment-card.graded { border-left: 4px solid #1cc88a; }
        
        .assign-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: white;
            flex-shrink: 0;
        }
        
        .assign-icon.pending { background: linear-gradient(135deg, #f6c23e, #fd7e14); }
        .assign-icon.submitted { background: linear-gradient(135deg, #36b9cc, #4e73df); }
        .assign-icon.graded { background: linear-gradient(135deg, #1cc88a, #169b6b); }
        .assign-icon.overdue { background: linear-gradient(135deg, #e74a3b, #be2617); }
        
        .assign-content { flex: 1; }
        
        .assign-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        
        .assign-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 5px;
        }
        
        .assign-course {
            font-size: 13px;
            color: var(--text-sub);
        }
        
        .assign-status {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .assign-status.pending { background: rgba(246, 194, 62, 0.15); color: #f6c23e; }
        .assign-status.submitted { background: rgba(54, 185, 204, 0.15); color: #36b9cc; }
        .assign-status.graded { background: rgba(28, 200, 138, 0.15); color: #1cc88a; }
        .assign-status.overdue { background: rgba(231, 74, 59, 0.15); color: #e74a3b; }
        
        .assign-meta {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 13px;
            color: var(--text-sub);
        }
        
        .meta-item i { color: var(--primary); }
        
        .assign-desc {
            font-size: 14px;
            color: var(--text-sub);
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .assign-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-action {
            padding: 8px 20px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            border: none;
        }
        
        .btn-action.primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-action.primary:hover {
            background: #3d5fc4;
        }
        
        .btn-action.secondary {
            background: var(--bg-body);
            color: var(--text-main);
            border: 1px solid var(--border);
        }
        
        .grade-display {
            font-size: 24px;
            font-weight: bold;
            color: var(--primary);
        }
        
        /* Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-overlay.active { display: flex; }
        
        .modal-box {
            background: var(--bg-card);
            border-radius: 20px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            padding: 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h3 { font-size: 18px; color: var(--text-main); }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            color: var(--text-sub);
            cursor: pointer;
        }
        
        .modal-body { padding: 20px; }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-main);
        }
        
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--bg-body);
            color: var(--text-main);
            font-size: 14px;
            resize: vertical;
            min-height: 120px;
        }
        
        .form-group input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 2px dashed var(--border);
            border-radius: 10px;
            background: var(--bg-body);
            color: var(--text-main);
        }
        
        .modal-footer {
            padding: 20px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        
        @media (max-width: 768px) {
            .stats-row { grid-template-columns: 1fr; }
            .assignment-card { flex-direction: column; }
        }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar.php'; ?>
        
        <div class="content-area">
            <h1 style="margin-bottom: 25px; font-size: 28px;">Tugas Saya</h1>
            
            <!-- Stats -->
            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-icon pending"><i class='bx bx-time'></i></div>
                    <div class="stat-info">
                        <h3><?php echo $pending; ?></h3>
                        <p>Menunggu Dikerjakan</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon submitted"><i class='bx bx-upload'></i></div>
                    <div class="stat-info">
                        <h3><?php echo $submitted; ?></h3>
                        <p>Sudah Dikumpulkan</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon graded"><i class='bx bx-check-double'></i></div>
                    <div class="stat-info">
                        <h3><?php echo $graded; ?></h3>
                        <p>Sudah Dinilai</p>
                    </div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="filter-tabs">
                <button class="filter-btn active" data-filter="all">Semua</button>
                <button class="filter-btn" data-filter="pending">Belum Dikerjakan</button>
                <button class="filter-btn" data-filter="submitted">Dikumpulkan</button>
                <button class="filter-btn" data-filter="graded">Dinilai</button>
                <button class="filter-btn" data-filter="overdue">Terlambat</button>
            </div>
            
            <!-- Assignments List -->
            <div class="assignments-list" id="assignmentsList">
                <?php if (empty($assignments)): ?>
                <div class="empty-state" style="text-align:center; padding: 60px; color: var(--text-sub);">
                    <i class='bx bx-task' style="font-size: 60px; color: var(--border);"></i>
                    <h3 style="margin-top: 15px;">Tidak Ada Tugas</h3>
                    <p>Anda belum memiliki tugas dari dosen.</p>
                </div>
                <?php else: ?>
                    <?php foreach ($assignments as $assign): 
                        $status = 'pending';
                        $statusText = 'Belum Dikerjakan';
                        if ($assign['is_overdue'] && $assign['submission_id'] === null) {
                            $status = 'overdue';
                            $statusText = 'Terlambat';
                        } elseif ($assign['grade'] !== null) {
                            $status = 'graded';
                            $statusText = 'Dinilai';
                        } elseif ($assign['submission_id'] !== null) {
                            $status = 'submitted';
                            $statusText = 'Dikumpulkan';
                        }
                    ?>
                    <div class="assignment-card <?php echo $status; ?>" data-status="<?php echo $status; ?>">
                        <div class="assign-icon <?php echo $status; ?>">
                            <i class='bx <?php echo $status === 'graded' ? 'bxs-award' : 'bxs-file'; ?>'></i>
                        </div>
                        <div class="assign-content">
                            <div class="assign-header">
                                <div>
                                    <h3 class="assign-title"><?php echo htmlspecialchars($assign['title']); ?></h3>
                                    <p class="assign-course"><?php echo htmlspecialchars($assign['course_title']); ?> • <?php echo htmlspecialchars($assign['instructor_name']); ?></p>
                                </div>
                                <span class="assign-status <?php echo $status; ?>"><?php echo $statusText; ?></span>
                            </div>
                            <div class="assign-meta">
                                <div class="meta-item">
                                    <i class='bx bx-calendar'></i>
                                    Deadline: <?php echo date('d M Y, H:i', strtotime($assign['deadline'])); ?>
                                </div>
                                <div class="meta-item">
                                    <i class='bx bx-star'></i>
                                    Nilai Max: <?php echo $assign['max_score']; ?>
                                </div>
                            </div>
                            <?php if ($assign['description']): ?>
                            <p class="assign-desc"><?php echo htmlspecialchars($assign['description']); ?></p>
                            <?php endif; ?>
                            <div class="assign-actions">
                                <button class="btn-action secondary" onclick="viewAssignmentDetail(<?php echo htmlspecialchars(json_encode([
                                    'id' => $assign['id'],
                                    'title' => $assign['title'],
                                    'desc' => $assign['description'],
                                    'instructions' => $assign['instructions'] ?? '',
                                    'course' => $assign['course_title'],
                                    'instructor' => $assign['instructor_name'],
                                    'deadline' => date('d M Y, H:i', strtotime($assign['deadline'])),
                                    'maxScore' => $assign['max_score'],
                                    'status' => $statusText,
                                    'submission' => $assign['my_submission'],
                                    'file' => $assign['my_file'],
                                    'grade' => $assign['grade'],
                                    'feedback' => $assign['feedback'],
                                    'instructionFile' => $assign['instruction_file'] ?? null,
                                    'instructionFileName' => $assign['instruction_file_name'] ?? null
                                ], JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8'); ?>)">
                                    <i class='bx bx-info-circle'></i> Detail
                                </button>
                                <?php if ($status === 'graded'): ?>
                                    <span class="grade-display"><?php echo $assign['grade']; ?>/<?php echo $assign['max_score']; ?></span>
                                    <button class="btn-action secondary" onclick='viewFeedback(<?php echo json_encode($assign["feedback"] ?? "Tidak ada feedback"); ?>)'>
                                        <i class='bx bx-message-detail'></i> Feedback
                                    </button>
                                <?php elseif ($status === 'submitted'): ?>
                                    <span style="color: var(--text-sub);">Menunggu penilaian...</span>
                                <?php elseif ($status !== 'overdue'): ?>
                                    <button class="btn-action primary" onclick="openSubmitModal(<?php echo $assign['id']; ?>, '<?php echo htmlspecialchars($assign['title']); ?>')">
                                        <i class='bx bx-upload'></i> Kumpulkan
                                    </button>
                                <?php else: ?>
                                    <span style="color: #e74a3b;">Batas waktu telah lewat</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>
    
    <!-- Submit Modal -->
    <div class="modal-overlay" id="submitModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3 id="modalTitle">Kumpulkan Tugas</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="submitForm">
                    <input type="hidden" id="assignmentId" name="assignment_id">
                    <div class="form-group">
                        <label>Jawaban / Catatan</label>
                        <textarea name="submission_text" id="submissionText" placeholder="Tulis jawaban atau catatan Anda di sini..."></textarea>
                    </div>
                    <div class="form-group">
                        <label>Upload File (Opsional)</label>
                        <input type="file" name="file" id="submissionFile">
                        <small style="color: var(--text-sub); margin-top: 5px; display: block;">Format: PDF, DOC, DOCX, ZIP (Max 10MB)</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn-action secondary" onclick="closeModal()">Batal</button>
                <button class="btn-action primary" onclick="submitAssignment()">
                    <i class='bx bx-send'></i> Kirim Tugas
                </button>
            </div>
        </div>
    </div>
    
    <script src="/Website/public/js/dashboard.js"></script>
    <script>
        // Filter
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const filter = this.dataset.filter;
                document.querySelectorAll('.assignment-card').forEach(card => {
                    if (filter === 'all' || card.dataset.status === filter) {
                        card.style.display = 'flex';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });
        });
        
        // Modal functions
        function openSubmitModal(id, title) {
            document.getElementById('assignmentId').value = id;
            document.getElementById('modalTitle').textContent = 'Kumpulkan: ' + title;
            document.getElementById('submitModal').classList.add('active');
        }
        
        function closeModal() {
            document.getElementById('submitModal').classList.remove('active');
            document.getElementById('submitForm').reset();
        }
        
        function submitAssignment() {
            const assignmentId = document.getElementById('assignmentId').value;
            const submissionText = document.getElementById('submissionText').value;
            const fileInput = document.getElementById('submissionFile');
            const file = fileInput.files[0];
            
            if (!submissionText.trim() && !file) {
                Swal.fire('Perhatian', 'Harap isi jawaban atau upload file.', 'warning');
                return;
            }
            
            // Show loading
            Swal.fire({
                title: 'Mengunggah...',
                html: 'Mohon tunggu...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });
            
            const formData = new FormData();
            formData.append('action', 'submit');
            formData.append('assignment_id', assignmentId);
            formData.append('submission_text', submissionText);
            if (file) {
                formData.append('file', file);
            }
            
            fetch('/Website/api/assignment-submit.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Berhasil!',
                        text: 'Tugas berhasil dikumpulkan.',
                        icon: 'success',
                        confirmButtonColor: '#4e73df'
                    }).then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message, 'error');
                }
            })
            .catch(err => Swal.fire('Error', 'Terjadi kesalahan', 'error'));
        }
        
        function viewFeedback(feedback) {
            Swal.fire({
                title: '',
                html: `
                    <div style="text-align: center; padding: 15px 0;">
                        <div style="width: 70px; height: 70px; background: linear-gradient(135deg, #4e73df 0%, #1cc88a 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                            <i class='bx bx-message-detail' style="font-size: 35px; color: white;"></i>
                        </div>
                        <h2 style="font-size: 20px; margin-bottom: 5px; color: #333;">Feedback dari Dosen</h2>
                        <div style="margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 15px; border-left: 4px solid #4e73df; text-align: left;">
                            <p style="font-size: 15px; color: #444; line-height: 1.6;">${feedback}</p>
                        </div>
                    </div>
                `,
                width: '500px',
                showCloseButton: true,
                confirmButtonText: '<i class="bx bx-check"></i> Mengerti',
                confirmButtonColor: '#4e73df'
            });
        }
        
        // Close modal on overlay click
        document.getElementById('submitModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
        
        // View assignment detail popup
        function viewAssignmentDetail(data) {
            let submissionHtml = '';
            if (data.submission) {
                submissionHtml = `
                    <div style="margin-top: 15px; padding: 15px; background: rgba(78,115,223,0.1); border-radius: 12px; border-left: 4px solid #4e73df;">
                        <p style="font-weight: 600; margin-bottom: 8px;"><i class='bx bx-edit'></i> Jawaban Anda:</p>
                        <p style="white-space: pre-wrap; color: #555;">${data.submission}</p>
                    </div>
                `;
            }
            
            let gradeHtml = '';
            if (data.grade !== null && data.grade !== undefined) {
                const gradePercent = (data.grade / data.maxScore) * 100;
                let gradeColor = '#e74a3b';
                if (gradePercent >= 85) gradeColor = '#1cc88a';
                else if (gradePercent >= 70) gradeColor = '#36b9cc';
                else if (gradePercent >= 55) gradeColor = '#f6c23e';
                
                gradeHtml = `
                    <div style="margin-top: 15px; padding: 20px; background: linear-gradient(135deg, ${gradeColor}20 0%, ${gradeColor}10 100%); border-radius: 12px; text-align: center;">
                        <div style="font-size: 48px; font-weight: bold; color: ${gradeColor};">${data.grade}</div>
                        <div style="font-size: 14px; color: #666;">dari ${data.maxScore} poin</div>
                        ${data.feedback ? `<div style="margin-top: 15px; padding: 12px; background: white; border-radius: 8px; text-align: left;"><p style="font-weight: 500; margin-bottom: 5px;"><i class='bx bx-message-detail'></i> Feedback:</p><p style="color: #555;">${data.feedback}</p></div>` : ''}
                    </div>
                `;
            }
            
            const statusColors = {
                'Belum dikerjakan': '#f6c23e',
                'Dikumpulkan': '#4e73df',
                'Dinilai': '#1cc88a',
                'Terlambat': '#e74a3b'
            };
            const statusColor = statusColors[data.status] || '#858796';
            
            Swal.fire({
                title: '',
                html: `
                    <div style="text-align: center; padding: 10px 0;">
                        <div style="width: 70px; height: 70px; background: linear-gradient(135deg, #4e73df 0%, #1cc88a 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                            <i class='bx bx-task' style="font-size: 35px; color: white;"></i>
                        </div>
                        <h2 style="font-size: 20px; margin-bottom: 8px; color: #333;">${data.title}</h2>
                        <span style="display: inline-block; padding: 5px 15px; background: ${statusColor}20; color: ${statusColor}; border-radius: 20px; font-size: 12px; font-weight: 600;">${data.status}</span>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin: 20px 0; text-align: center;">
                        <div style="padding: 15px; background: #f8f9fa; border-radius: 12px;">
                            <i class='bx bx-book' style="font-size: 24px; color: #4e73df;"></i>
                            <div style="font-size: 12px; color: #666; margin-top: 5px;">Kursus</div>
                            <div style="font-weight: 600; color: #333;">${data.course}</div>
                        </div>
                        <div style="padding: 15px; background: #f8f9fa; border-radius: 12px;">
                            <i class='bx bx-calendar' style="font-size: 24px; color: #e74a3b;"></i>
                            <div style="font-size: 12px; color: #666; margin-top: 5px;">Deadline</div>
                            <div style="font-weight: 600; color: #333;">${data.deadline}</div>
                        </div>
                    </div>
                    
                    <div style="text-align: left;">
                        <div style="display: flex; gap: 20px; margin-bottom: 15px;">
                            <p><i class='bx bx-user'></i> <strong>Dosen:</strong> ${data.instructor}</p>
                            <p><i class='bx bx-star'></i> <strong>Nilai Max:</strong> ${data.maxScore}</p>
                        </div>
                        ${data.desc ? `<div style="padding: 12px; background: #f8f9fa; border-radius: 10px; margin-bottom: 15px;"><p style="font-weight: 500; margin-bottom: 5px;">Deskripsi:</p><p style="color: #555;">${data.desc}</p></div>` : ''}
                        ${data.instructions ? `<div style="padding: 12px; background: #f8f9fa; border-radius: 10px; margin-bottom: 15px;"><p style="font-weight: 500; margin-bottom: 5px;">Instruksi:</p><p style="color: #555; white-space: pre-wrap;">${data.instructions}</p></div>` : ''}
                        ${data.instructionFile ? `
                        <div style="margin-top: 15px; padding: 15px; background: rgba(111,66,193,0.1); border-radius: 12px; border-left: 4px solid #6f42c1;">
                            <p style="font-weight: 600; margin-bottom: 10px; color: #6f42c1;"><i class='bx bx-book-content'></i> File Instruksi dari Dosen:</p>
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
                        ` : ''}
                        ${submissionHtml}
                        ${data.file ? `
                        <div style="margin-top: 15px; padding: 15px; background: rgba(28,200,138,0.1); border-radius: 12px; border-left: 4px solid #1cc88a;">
                            <p style="font-weight: 600; margin-bottom: 10px; color: #1cc88a;"><i class='bx bx-file'></i> File Jawaban Anda:</p>
                            <div style="display: flex; gap: 10px;">
                                <button onclick="previewFile('${data.file}')" style="padding: 10px 15px; background: #4e73df; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 13px;">
                                    <i class='bx bx-show'></i> Preview
                                </button>
                                <a href="${data.file}" download style="padding: 10px 15px; background: #1cc88a; color: white; border: none; border-radius: 8px; text-decoration: none; font-size: 13px;">
                                    <i class='bx bx-download'></i> Download
                                </a>
                            </div>
                        </div>
                        ` : ''}
                        ${gradeHtml}
                    </div>
                `,
                width: '550px',
                showCloseButton: true,
                showConfirmButton: false
            });
        }
        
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
                        <i class='bx bxs-file-doc' style="font-size: 80px; color: #4e73df;"></i>
                        <p style="margin-top: 15px;">File Word tidak dapat ditampilkan di browser.</p>
                        <a href="${url}" download style="display: inline-block; margin-top: 15px; padding: 12px 25px; background: #4e73df; color: white; border-radius: 10px; text-decoration: none;">
                            <i class='bx bx-download'></i> Download File
                        </a>
                    </div>
                `;
            } else if (ext === 'zip') {
                content = `
                    <div style="text-align: center; padding: 30px;">
                        <i class='bx bxs-file-archive' style="font-size: 80px; color: #f6c23e;"></i>
                        <p style="margin-top: 15px;">File ZIP tidak dapat ditampilkan di browser.</p>
                        <a href="${url}" download style="display: inline-block; margin-top: 15px; padding: 12px 25px; background: #f6c23e; color: white; border-radius: 10px; text-decoration: none;">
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
    </script>
</body>
</html>