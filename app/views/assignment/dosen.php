<?php
// assignments-dosen.php - Lecturer Assignments Management
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id'])) {
    header('Location: /Website/login-dosen');
    exit();
}

if ($_SESSION['role'] !== 'dosen') {
    header('Location: /Website/dashboard');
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

// Get dosen's courses
$courses_query = "SELECT * FROM courses WHERE instructor_id = :user_id ORDER BY title";
$stmt = $conn->prepare($courses_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$my_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get assignments
$assignments_query = "SELECT a.*, c.title as course_title,
                      (SELECT COUNT(*) FROM assignment_submissions WHERE assignment_id = a.id) as total_submissions,
                      (SELECT COUNT(*) FROM assignment_submissions WHERE assignment_id = a.id AND grade IS NULL) as pending_count,
                      (SELECT COUNT(*) FROM assignment_submissions WHERE assignment_id = a.id AND grade IS NOT NULL) as graded_count
                      FROM assignments a
                      JOIN courses c ON a.course_id = c.id
                      WHERE a.created_by = :user_id
                      ORDER BY a.created_at DESC";
$stmt = $conn->prepare($assignments_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get pending submissions
$pending_query = "SELECT s.*, s.file_path, a.title as assignment_title, a.max_score, a.deadline, c.title as course_title,
                  u.full_name as student_name, u.avatar as student_avatar, u.email as student_email,
                  CASE WHEN s.submitted_at > a.deadline THEN 1 ELSE 0 END as is_late
                  FROM assignment_submissions s
                  JOIN assignments a ON s.assignment_id = a.id
                  JOIN courses c ON a.course_id = c.id
                  JOIN users u ON s.user_id = u.id
                  WHERE c.instructor_id = :user_id AND s.grade IS NULL
                  ORDER BY s.submitted_at ASC";
$stmt = $conn->prepare($pending_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$pending_submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Tugas Mahasiswa";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tugas Mahasiswa - SmartLearn Dosen</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary: #6f42c1;
            --primary-gradient: linear-gradient(135deg, #6f42c1 0%, #d63384 100%);
        }
        
        .nav-links li a:hover,
        .nav-links li a.active {
            background: var(--primary);
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .page-header h1 {
            font-size: 28px;
        }
        
        .btn-create {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: var(--primary-gradient);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }
        
        .btn-create:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(111, 66, 193, 0.3);
        }
        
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
        
        .stat-icon.total { background: linear-gradient(135deg, #6f42c1, #d63384); }
        .stat-icon.pending { background: linear-gradient(135deg, #f6c23e, #fd7e14); }
        .stat-icon.graded { background: linear-gradient(135deg, #1cc88a, #169b6b); }
        
        .stat-info h3 { font-size: 28px; color: var(--text-main); }
        .stat-info p { font-size: 13px; color: var(--text-sub); }
        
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
            color: #6f42c1;
        }
        
        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -12px;
            left: 0;
            width: 100%;
            height: 3px;
            background: #6f42c1;
            border-radius: 3px;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        /* Cards */
        .card {
            background: var(--bg-card);
            border-radius: 15px;
            border: 1px solid var(--border);
            overflow: hidden;
        }
        
        .card-header {
            padding: 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header h3 {
            font-size: 18px;
        }
        
        /* Assignments list */
        .assignments-list {
            display: flex;
            flex-direction: column;
        }
        
        .assignment-item {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 20px;
            border-bottom: 1px solid var(--border);
            transition: 0.3s;
        }
        
        .assignment-item:hover {
            background: var(--bg-body);
        }
        
        .assignment-item:last-child {
            border-bottom: none;
        }
        
        .assign-icon {
            width: 50px;
            height: 50px;
            background: var(--primary-gradient);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 22px;
        }
        
        .assign-info {
            flex: 1;
        }
        
        .assign-info h4 {
            font-size: 16px;
            color: var(--text-main);
            margin-bottom: 5px;
        }
        
        .assign-info p {
            font-size: 13px;
            color: var(--text-sub);
        }
        
        .assign-stats {
            display: flex;
            gap: 20px;
        }
        
        .assign-stat {
            text-align: center;
        }
        
        .assign-stat .num {
            font-size: 20px;
            font-weight: bold;
            color: var(--text-main);
        }
        
        .assign-stat .label {
            font-size: 11px;
            color: var(--text-sub);
        }
        
        .assign-stat .num.pending {
            color: #f6c23e;
        }
        
        /* Submission cards */
        .submission-card {
            display: flex;
            gap: 15px;
            padding: 20px;
            border-bottom: 1px solid var(--border);
        }
        
        .submission-card:hover {
            background: var(--bg-body);
        }
        
        .student-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .submission-info {
            flex: 1;
        }
        
        .submission-info h4 {
            font-size: 15px;
            color: var(--text-main);
            margin-bottom: 5px;
        }
        
        .submission-info p {
            font-size: 13px;
            color: var(--text-sub);
        }
        
        .submission-text {
            background: var(--bg-body);
            padding: 12px;
            border-radius: 10px;
            margin-top: 10px;
            font-size: 13px;
            color: var(--text-main);
        }
        
        .grade-form {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            align-items: center;
        }
        
        .grade-input {
            width: 80px;
            padding: 10px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: var(--bg-body);
            color: var(--text-main);
            font-size: 16px;
            font-weight: bold;
            text-align: center;
        }
        
        .feedback-input {
            flex: 1;
            padding: 10px 15px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: var(--bg-body);
            color: var(--text-main);
            font-size: 14px;
        }
        
        .btn-grade {
            padding: 10px 20px;
            background: #1cc88a;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }
        
        .btn-grade:hover {
            background: #169b6b;
        }
        
        .late-badge {
            display: inline-block;
            padding: 3px 10px;
            background: rgba(231, 74, 59, 0.15);
            color: #e74a3b;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 10px;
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
        
        .modal-overlay.active {
            display: flex;
        }
        
        .modal-box {
            background: var(--bg-card);
            border-radius: 20px;
            width: 90%;
            max-width: 550px;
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
        
        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            color: var(--text-sub);
            cursor: pointer;
        }
        
        .modal-body {
            padding: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--bg-body);
            color: var(--text-main);
            font-size: 14px;
        }
        
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .modal-footer {
            padding: 20px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        
        .empty-state {
            text-align: center;
            padding: 50px;
            color: var(--text-sub);
        }
        
        .empty-state i {
            font-size: 60px;
            color: var(--border);
            margin-bottom: 15px;
        }
        
        /* File Upload */
        .file-upload-area {
            border: 2px dashed var(--border);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: 0.3s;
        }
        
        .file-upload-area:hover {
            border-color: var(--primary);
            background: rgba(111, 66, 193, 0.05);
        }
        
        .file-upload-area i {
            font-size: 36px;
            color: var(--primary);
            margin-bottom: 10px;
        }
        
        .file-upload-area p {
            font-size: 14px;
            color: var(--text-sub);
        }
        
        .file-preview {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px;
            background: var(--bg-body);
            border-radius: 10px;
            margin-top: 10px;
        }
        
        .file-preview i {
            font-size: 24px;
            color: var(--primary);
        }
        
        .file-preview-info {
            flex: 1;
        }
        
        .file-preview-name {
            font-size: 14px;
            font-weight: 500;
            color: var(--text-main);
        }
        
        .file-preview-size {
            font-size: 12px;
            color: var(--text-sub);
        }
        
        .file-remove {
            background: #e74a3b;
            color: white;
            border: none;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 16px;
        }
        
        @media (max-width: 768px) {
            .stats-row { grid-template-columns: 1fr; }
            .assign-stats { flex-wrap: wrap; gap: 10px; }
        }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar-dosen.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar-dosen.php'; ?>
        
        <div class="content-area">
            <div class="page-header">
                <h1>Kelola Tugas</h1>
                <button class="btn-create" onclick="openCreateModal()">
                    <i class='bx bx-plus'></i> Buat Tugas Baru
                </button>
            </div>
            
            <!-- Stats -->
            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-icon total"><i class='bx bx-task'></i></div>
                    <div class="stat-info">
                        <h3><?php echo count($assignments); ?></h3>
                        <p>Total Tugas</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon pending"><i class='bx bx-time'></i></div>
                    <div class="stat-info">
                        <h3><?php echo count($pending_submissions); ?></h3>
                        <p>Menunggu Dinilai</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon graded"><i class='bx bx-check-double'></i></div>
                    <div class="stat-info">
                        <h3><?php echo array_sum(array_column($assignments, 'graded_count')); ?></h3>
                        <p>Sudah Dinilai</p>
                    </div>
                </div>
            </div>
            
            <!-- Tabs -->
            <div class="tabs">
                <button class="tab-btn active" data-tab="pending">Perlu Dinilai (<?php echo count($pending_submissions); ?>)</button>
                <button class="tab-btn" data-tab="all">Semua Tugas (<?php echo count($assignments); ?>)</button>
            </div>
            
            <!-- Pending Submissions -->
            <div class="tab-content active" id="pending">
                <div class="card">
                    <?php if (empty($pending_submissions)): ?>
                    <div class="empty-state">
                        <i class='bx bx-check-circle'></i>
                        <h3>Semua Sudah Dinilai 🎉</h3>
                        <p>Tidak ada pengumpulan tugas yang menunggu penilaian.</p>
                    </div>
                    <?php else: ?>
                    <div class="assignments-list">
                        <?php foreach ($pending_submissions as $sub): ?>
                        <div class="submission-card">
                            <img src="<?php echo $sub['student_avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($sub['student_name']); ?>" 
                                 alt="" class="student-avatar">
                            <div class="submission-info">
                                <h4>
                                    <?php echo htmlspecialchars($sub['student_name']); ?>
                                    <?php if ($sub['is_late']): ?>
                                    <span class="late-badge">Terlambat</span>
                                    <?php endif; ?>
                                </h4>
                                <p><?php echo htmlspecialchars($sub['assignment_title']); ?> • <?php echo htmlspecialchars($sub['course_title']); ?></p>
                                <p style="font-size: 12px; margin-top: 5px;">
                                    Dikumpulkan: <?php echo date('d M Y, H:i', strtotime($sub['submitted_at'])); ?>
                                </p>
                                
                                <?php if (!empty($sub['submission_text'])): ?>
                                <div class="submission-text">
                                    <?php echo nl2br(htmlspecialchars(substr($sub['submission_text'], 0, 300))); ?>
                                    <?php if (strlen($sub['submission_text']) > 300) echo '...'; ?>
                                </div>
                                <?php endif; ?>
                                
                                <div style="display: flex; gap: 10px; margin: 10px 0;">
                                    <button type="button" class="btn-secondary" onclick='viewSubmissionDetail(<?php echo json_encode([
                                        "id" => $sub["id"],
                                        "student" => $sub["student_name"],
                                        "email" => $sub["student_email"],
                                        "assignment" => $sub["assignment_title"],
                                        "course" => $sub["course_title"],
                                        "submittedAt" => date("d M Y, H:i", strtotime($sub["submitted_at"])),
                                        "text" => $sub["submission_text"],
                                        "file" => $sub["file_path"] ?? null,
                                        "maxScore" => $sub["max_score"],
                                        "isLate" => $sub["is_late"]
                                    ]); ?>)' style="padding: 8px 15px; border-radius: 8px; cursor: pointer;">
                                        <i class='bx bx-show'></i> Lihat Detail
                                    </button>
                                </div>
                                
                                <form class="grade-form" onsubmit="gradeSubmission(event, <?php echo $sub['id']; ?>)">
                                    <input type="number" class="grade-input" id="grade-<?php echo $sub['id']; ?>" 
                                           placeholder="0" min="0" max="<?php echo $sub['max_score']; ?>" required>
                                    <span style="color: var(--text-sub);">/ <?php echo $sub['max_score']; ?></span>
                                    <input type="text" class="feedback-input" id="feedback-<?php echo $sub['id']; ?>" 
                                           placeholder="Feedback (opsional)">
                                    <button type="submit" class="btn-grade">
                                        <i class='bx bx-check'></i> Nilai
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- All Assignments -->
            <div class="tab-content" id="all">
                <div class="card">
                    <?php if (empty($assignments)): ?>
                    <div class="empty-state">
                        <i class='bx bx-task'></i>
                        <h3>Belum Ada Tugas</h3>
                        <p>Buat tugas pertama Anda untuk mahasiswa.</p>
                    </div>
                    <?php else: ?>
                    <div class="assignments-list">
                        <?php foreach ($assignments as $assign): ?>
                        <div class="assignment-item" style="cursor: pointer;" onclick="viewDosenAssignmentDetail(<?php echo htmlspecialchars(json_encode([
                            'id' => $assign['id'],
                            'title' => $assign['title'],
                            'description' => $assign['description'] ?? '',
                            'instructions' => $assign['instructions'] ?? '',
                            'course' => $assign['course_title'],
                            'deadline' => date('d M Y, H:i', strtotime($assign['deadline'])),
                            'maxScore' => $assign['max_score'],
                            'instructionFile' => $assign['instruction_file'] ?? null,
                            'instructionFileName' => $assign['instruction_file_name'] ?? null,
                            'totalSubmissions' => $assign['total_submissions'],
                            'pendingCount' => $assign['pending_count'],
                            'gradedCount' => $assign['graded_count']
                        ], JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8'); ?>)">
                            <div class="assign-icon"><i class='bx bxs-file'></i></div>
                            <div class="assign-info">
                                <h4><?php echo htmlspecialchars($assign['title']); ?></h4>
                                <p><?php echo htmlspecialchars($assign['course_title']); ?> • Deadline: <?php echo date('d M Y, H:i', strtotime($assign['deadline'])); ?></p>
                            </div>
                            <div class="assign-stats">
                                <div class="assign-stat">
                                    <div class="num"><?php echo $assign['total_submissions']; ?></div>
                                    <div class="label">Dikumpul</div>
                                </div>
                                <div class="assign-stat">
                                    <div class="num pending"><?php echo $assign['pending_count']; ?></div>
                                    <div class="label">Pending</div>
                                </div>
                                <div class="assign-stat">
                                    <div class="num" style="color: #1cc88a;"><?php echo $assign['graded_count']; ?></div>
                                    <div class="label">Dinilai</div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Create Assignment Modal -->
    <div class="modal-overlay" id="createModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Buat Tugas Baru</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="createForm">
                    <div class="form-group">
                        <label>Kursus *</label>
                        <select name="course_id" id="courseSelect" required>
                            <option value="">Pilih Kursus</option>
                            <?php foreach ($my_courses as $course): ?>
                            <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Judul Tugas *</label>
                        <input type="text" name="title" id="assignTitle" placeholder="Contoh: Tugas 1 - Membuat Halaman HTML" required>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="description" id="assignDesc" placeholder="Deskripsi tugas..."></textarea>
                    </div>
                    <div class="form-group">
                        <label>Instruksi</label>
                        <textarea name="instructions" id="assignInstructions" placeholder="Instruksi pengerjaan..."></textarea>
                    </div>
                    <div class="form-group">
                        <label>Deadline *</label>
                        <input type="datetime-local" name="deadline" id="assignDeadline" required>
                    </div>
                    <div class="form-group">
                        <label>Nilai Maksimal</label>
                        <input type="number" name="max_score" id="maxScore" value="100" min="1" max="1000">
                    </div>
                    <div class="form-group">
                        <label>File Instruksi (Opsional)</label>
                        <div class="file-upload-area" id="instructionUploadArea" onclick="document.getElementById('instructionFile').click()">
                            <i class='bx bx-cloud-upload'></i>
                            <p>Klik untuk upload file instruksi (PDF, DOC, PPT, dll)</p>
                            <input type="file" id="instructionFile" name="instruction_file" style="display:none" onchange="handleInstructionFile(this)">
                        </div>
                        <div id="instructionPreview" style="display:none"></div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" onclick="closeModal()">Batal</button>
                <button class="btn-primary" onclick="createAssignment()">
                    <i class='bx bx-check'></i> Buat Tugas
                </button>
            </div>
        </div>
    </div>
    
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
        
        function openCreateModal() {
            // Set default deadline to 7 days from now
            const deadline = new Date();
            deadline.setDate(deadline.getDate() + 7);
            document.getElementById('assignDeadline').value = deadline.toISOString().slice(0, 16);
            
            document.getElementById('createModal').classList.add('active');
        }
        
        function closeModal() {
            document.getElementById('createModal').classList.remove('active');
            document.getElementById('createForm').reset();
        }
        
        function createAssignment() {
            const courseId = document.getElementById('courseSelect').value;
            const title = document.getElementById('assignTitle').value.trim();
            const deadline = document.getElementById('assignDeadline').value;
            
            if (!courseId || !title || !deadline) {
                Swal.fire('Perhatian', 'Mohon isi semua field yang wajib', 'warning');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'create');
            formData.append('course_id', courseId);
            formData.append('title', title);
            formData.append('description', document.getElementById('assignDesc').value);
            formData.append('instructions', document.getElementById('assignInstructions').value);
            formData.append('deadline', deadline);
            formData.append('max_score', document.getElementById('maxScore').value || 100);
            
            // Add instruction file if exists
            const instructionFile = document.getElementById('instructionFile').files[0];
            if (instructionFile) {
                formData.append('instruction_file', instructionFile);
            }
            
            fetch('/Website/api/assignments-action.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Berhasil!', 'Tugas berhasil dibuat dan notifikasi dikirim ke mahasiswa.', 'success')
                        .then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message, 'error');
                }
            });
        }
        
        // Handle instruction file selection
        function handleInstructionFile(input) {
            const preview = document.getElementById('instructionPreview');
            const uploadArea = document.getElementById('instructionUploadArea');
            
            if (input.files && input.files[0]) {
                const file = input.files[0];
                const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
                
                // Get file icon based on type
                let icon = 'bx bxs-file';
                if (file.type.includes('pdf')) icon = 'bx bxs-file-pdf';
                else if (file.type.includes('word') || file.name.endsWith('.doc') || file.name.endsWith('.docx')) icon = 'bx bxs-file-doc';
                else if (file.type.includes('excel') || file.name.endsWith('.xls') || file.name.endsWith('.xlsx')) icon = 'bx bxs-spreadsheet';
                else if (file.type.includes('powerpoint') || file.name.endsWith('.ppt') || file.name.endsWith('.pptx')) icon = 'bx bxs-slideshow';
                else if (file.type.includes('image')) icon = 'bx bxs-image';
                else if (file.type.includes('zip') || file.type.includes('rar')) icon = 'bx bxs-file-archive';
                
                preview.innerHTML = `
                    <div class="file-preview">
                        <i class='${icon}'></i>
                        <div class="file-preview-info">
                            <div class="file-preview-name">${file.name}</div>
                            <div class="file-preview-size">${sizeMB} MB</div>
                        </div>
                        <button type="button" class="file-remove" onclick="removeInstructionFile()">&times;</button>
                    </div>
                `;
                preview.style.display = 'block';
                uploadArea.style.display = 'none';
            }
        }
        
        function removeInstructionFile() {
            document.getElementById('instructionFile').value = '';
            document.getElementById('instructionPreview').style.display = 'none';
            document.getElementById('instructionUploadArea').style.display = 'block';
        }
        
        function gradeSubmission(event, submissionId) {
            event.preventDefault();
            
            const grade = document.getElementById('grade-' + submissionId).value;
            const feedback = document.getElementById('feedback-' + submissionId).value;
            
            if (!grade) {
                Swal.fire('Perhatian', 'Masukkan nilai', 'warning');
                return;
            }
            
            fetch('/Website/api/assignments.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'grade',
                    submission_id: submissionId,
                    grade: parseInt(grade),
                    feedback: feedback
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Berhasil!',
                        text: 'Nilai berhasil disimpan dan notifikasi dikirim ke mahasiswa.',
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message, 'error');
                }
            });
        }
        
        document.getElementById('createModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
        
        // View submission detail popup
        function viewSubmissionDetail(data) {
            let fileHtml = '';
            if (data.file) {
                const ext = data.file.split('.').pop().toLowerCase();
                fileHtml = `
                    <div style="margin-top: 15px; padding: 15px; background: rgba(111,66,193,0.1); border-radius: 10px;">
                        <p><strong>File Lampiran:</strong></p>
                        <div style="display: flex; gap: 10px; margin-top: 10px;">
                            <button onclick="previewFile('${data.file}')" style="padding: 10px 20px; background: #6f42c1; color: white; border: none; border-radius: 8px; cursor: pointer;">
                                <i class='bx bx-show'></i> Preview
                            </button>
                            <a href="${data.file}" download style="padding: 10px 20px; background: #1cc88a; color: white; border: none; border-radius: 8px; text-decoration: none;">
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
                        <div style="width: 70px; height: 70px; background: linear-gradient(135deg, #6f42c1 0%, #d63384 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                            <i class='bx bx-file' style="font-size: 35px; color: white;"></i>
                        </div>
                        <h2 style="font-size: 18px; margin-bottom: 5px; color: #333;">${data.assignment}</h2>
                        ${data.isLate ? '<span style="display: inline-block; padding: 4px 12px; background: #e74a3b20; color: #e74a3b; border-radius: 15px; font-size: 11px; font-weight: 600;">TERLAMBAT</span>' : '<span style="display: inline-block; padding: 4px 12px; background: #1cc88a20; color: #1cc88a; border-radius: 15px; font-size: 11px; font-weight: 600;">TEPAT WAKTU</span>'}
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 20px 0; text-align: center;">
                        <div style="padding: 12px; background: #f8f9fa; border-radius: 12px;">
                            <i class='bx bx-user' style="font-size: 20px; color: #6f42c1;"></i>
                            <div style="font-size: 11px; color: #666; margin-top: 4px;">Mahasiswa</div>
                            <div style="font-weight: 600; color: #333; font-size: 13px;">${data.student}</div>
                        </div>
                        <div style="padding: 12px; background: #f8f9fa; border-radius: 12px;">
                            <i class='bx bx-time-five' style="font-size: 20px; color: #e74a3b;"></i>
                            <div style="font-size: 11px; color: #666; margin-top: 4px;">Dikumpulkan</div>
                            <div style="font-weight: 600; color: #333; font-size: 13px;">${data.submittedAt}</div>
                        </div>
                    </div>
                    
                    <div style="text-align: left; font-size: 13px;">
                        <p style="margin-bottom: 8px;"><i class='bx bx-book'></i> <strong>Kursus:</strong> ${data.course}</p>
                        <p><i class='bx bx-star'></i> <strong>Nilai Max:</strong> ${data.maxScore}</p>
                        
                        ${data.text ? `
                        <div style="margin-top: 15px; padding: 15px; background: rgba(111,66,193,0.08); border-radius: 12px; border-left: 4px solid #6f42c1; max-height: 150px; overflow-y: auto;">
                            <p style="font-weight: 600; margin-bottom: 8px;"><i class='bx bx-edit'></i> Jawaban:</p>
                            <p style="white-space: pre-wrap; color: #444; line-height: 1.6;">${data.text}</p>
                        </div>
                        ` : '<p style="margin-top: 15px; color: #888; font-style: italic;"><i class="bx bx-info-circle"></i> Tidak ada teks jawaban</p>'}
                        
                        ${fileHtml}
                    </div>
                `,
                width: '550px',
                showCloseButton: true,
                showConfirmButton: true,
                confirmButtonText: '<i class="bx bx-edit"></i> Nilai Sekarang',
                confirmButtonColor: '#6f42c1'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Scroll to the grading form
                    document.getElementById('grade-' + data.id)?.focus();
                }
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
                        <i class='bx bxs-file-doc' style="font-size: 80px; color: #6f42c1;"></i>
                        <p style="margin-top: 15px;">File Word tidak dapat ditampilkan di browser.</p>
                        <a href="${url}" download style="display: inline-block; margin-top: 15px; padding: 12px 25px; background: #6f42c1; color: white; border-radius: 10px; text-decoration: none;">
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