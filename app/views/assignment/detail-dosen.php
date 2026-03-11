<?php
// File: website/assignment-detail-dosen.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once ROOT_PATH . 'config/database2.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? 'student') !== 'dosen') {
    header('Location: /Website/login');
    exit();
}

$assignment_id = $_GET['id'] ?? null;
if (!$assignment_id) {
    header('Location: /Website/assignments-dosen');
    exit();
}

$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// Get assignment details
$assignmentQuery = "SELECT a.*, c.title as course_title, u.full_name as instructor_name
                   FROM assignments a
                   JOIN courses c ON a.course_id = c.id
                   JOIN users u ON a.created_by = u.id
                   WHERE a.id = :id AND a.created_by = :user_id";
$assignmentStmt = $conn->prepare($assignmentQuery);
$assignmentStmt->bindParam(':id', $assignment_id);
$assignmentStmt->bindParam(':user_id', $user_id);
$assignmentStmt->execute();
$assignment = $assignmentStmt->fetch(PDO::FETCH_ASSOC);

if (!$assignment) {
    header('Location: /Website/assignments-dosen');
    exit();
}

// Get all submissions for this assignment
$submissionsQuery = "SELECT s.*, u.full_name, u.email, u.avatar
                    FROM assignment_submissions s
                    JOIN users u ON s.user_id = u.id
                    WHERE s.assignment_id = :assignment_id
                    ORDER BY s.submitted_at DESC";
$submissionsStmt = $conn->prepare($submissionsQuery);
$submissionsStmt->bindParam(':assignment_id', $assignment_id);
$submissionsStmt->execute();
$submissions = $submissionsStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Tugas - Dosen</title>
    <link href="/Website/public/css/dashboard-dosen.css" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
</head>
<body>
    <!-- SIDEBAR -->
    <?php include ROOT_PATH . 'includes/sidebar-dosen.php'; ?>
    
    <div class="main-section">
        <!-- HEADER -->
        <?php 
        $page_title = htmlspecialchars($assignment['title']);
        include ROOT_PATH . 'includes/navbar-dosen.php'; 
        ?>

        <div class="content-area">
            <div class="header-actions" style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
                <button class="btn-dosen-secondary" onclick="window.history.back()">
                    <i class='bx bx-arrow-back'></i> Kembali
                </button>
                <div class="text-muted" style="font-size: 14px;">
                    <?php echo htmlspecialchars($assignment['course_title']); ?>
                </div>
            </div>
            <!-- Assignment Info -->
            <div class="card">
                <h3>Informasi Tugas</h3>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 15px;">
                    <div>
                        <label style="font-size: 12px; color: var(--dosen-text-sub);">Deadline</label>
                        <p style="font-size: 14px; margin-top: 5px;">
                            <i class='bx bx-time'></i> <?php echo date('d M Y H:i', strtotime($assignment['deadline'])); ?>
                        </p>
                    </div>
                    <div>
                        <label style="font-size: 12px; color: var(--dosen-text-sub);">Nilai Maksimal</label>
                        <p style="font-size: 14px; margin-top: 5px;">
                            <i class='bx bx-bar-chart'></i> <?php echo $assignment['max_score']; ?> Poin
                        </p>
                    </div>
                </div>
                
                <div style="margin-top: 15px;">
                    <label style="font-size: 12px; color: var(--dosen-text-sub);">Deskripsi</label>
                    <div style="background: var(--dosen-bg); padding: 15px; border-radius: 10px; margin-top: 5px;">
                        <?php echo nl2br(htmlspecialchars($assignment['description'])); ?>
                    </div>
                </div>
            </div>

            <!-- Submissions -->
            <div class="card" style="margin-top: 25px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3>Pengumpulan Mahasiswa (<?php echo count($submissions); ?>)</h3>
                    <div style="display: flex; gap: 10px;">
                        <button class="btn-dosen-secondary" onclick="exportGrades()">
                            <i class='bx bx-download'></i> Export Nilai
                        </button>
                    </div>
                </div>
                
                <div class="submissions-table">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: var(--dosen-bg);">
                                <th style="padding: 12px; text-align: left;">Mahasiswa</th>
                                <th style="padding: 12px; text-align: left;">Waktu Pengumpulan</th>
                                <th style="padding: 12px; text-align: left;">Status</th>
                                <th style="padding: 12px; text-align: left;">Nilai</th>
                                <th style="padding: 12px; text-align: left;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($submissions as $submission): ?>
                            <tr style="border-bottom: 1px solid var(--dosen-border);">
                                <td style="padding: 12px;">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <img src="<?php echo htmlspecialchars($submission['avatar'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($submission['full_name'])); ?>" 
                                             alt="<?php echo htmlspecialchars($submission['full_name']); ?>" 
                                             style="width: 30px; height: 30px; border-radius: 50%;">
                                        <div>
                                            <div style="font-weight: 600;"><?php echo htmlspecialchars($submission['full_name']); ?></div>
                                            <div style="font-size: 11px; color: var(--dosen-text-sub);"><?php echo htmlspecialchars($submission['email']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td style="padding: 12px;">
                                    <?php echo date('d M Y H:i', strtotime($submission['submitted_at'])); ?>
                                </td>
                                <td style="padding: 12px;">
                                    <span class="status-badge <?php echo $submission['status'] == 'graded' ? 'status-graded' : 'status-pending'; ?>">
                                        <?php echo $submission['status'] == 'graded' ? 'Sudah Dinilai' : 'Perlu Dinilai'; ?>
                                    </span>
                                </td>
                                <td style="padding: 12px;">
                                    <?php if ($submission['status'] == 'graded'): ?>
                                    <div style="font-weight: 600; color: var(--dosen-success);">
                                        <?php echo $submission['score']; ?>/<?php echo $assignment['max_score']; ?>
                                    </div>
                                    <?php else: ?>
                                    <span style="color: var(--dosen-text-sub);">-</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 12px;">
                                    <button class="btn-dosen-secondary" onclick="gradeSubmission(<?php echo $submission['id']; ?>)">
                                        <i class='bx bx-edit'></i> Nilai
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($submissions)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 40px;">
                                    <i class='bx bx-task' style="font-size: 40px; color: var(--dosen-text-sub);"></i>
                                    <p>Belum ada pengumpulan tugas</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Grading Modal -->
    <div class="modal" id="gradingModal" style="display: none;">
        <div class="modal-content" style="max-width: 600px;">
            <span class="close-modal" onclick="closeModal('gradingModal')">&times;</span>
            <h3><i class='bx bx-task'></i> Penilaian Tugas</h3>
            
            <div id="gradingContent">
                <!-- Content will be loaded via AJAX -->
            </div>
        </div>
    </div>

    <script>
    function gradeSubmission(submissionId) {
        // Load submission details via AJAX
        fetch(`api/get-submission.php?id=${submissionId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const submission = data.data;
                    const modalContent = `
                        <div style="margin: 20px 0;">
                            <h4>${submission.assignment_title}</h4>
                            <p>${submission.course_title}</p>
                            <div style="display: flex; align-items: center; gap: 10px; margin-top: 10px;">
                                <img src="${submission.avatar || 'https://ui-avatars.com/api/?name=' + submission.full_name}" 
                                     alt="${submission.full_name}" style="width: 40px; height: 40px; border-radius: 50%;">
                                <span>${submission.full_name}</span>
                            </div>
                        </div>
                        
                        <div style="background: var(--dosen-bg); padding: 15px; border-radius: 10px; margin: 20px 0;">
                            <h5>Pengumpulan Tugas:</h5>
                            <p>${submission.submission_text || 'Tidak ada teks yang dikumpulkan'}</p>
                            ${submission.attachment_path ? `
                                <div style="margin-top: 10px;">
                                    <a href="${submission.attachment_path}" target="_blank" class="btn-dosen-secondary">
                                        <i class='bx bx-download'></i> Download Lampiran
                                    </a>
                                </div>
                            ` : ''}
                        </div>
                        
                        <form id="gradingForm" onsubmit="submitGrade(event, ${submission.id})">
                            <div style="margin-bottom: 20px;">
                                <label class="form-label">Nilai (0-${submission.max_score})</label>
                                <input type="number" id="score" class="form-control" 
                                       min="0" max="${submission.max_score}" 
                                       value="${submission.score || 0}" required>
                            </div>
                            
                            <div style="margin-bottom: 20px;">
                                <label class="form-label">Feedback</label>
                                <textarea id="feedback" class="form-control" rows="4" 
                                          placeholder="Berikan feedback untuk mahasiswa...">${submission.feedback || ''}</textarea>
                            </div>
                            
                            <div style="display: flex; gap: 15px; margin-top: 20px;">
                                <button type="button" class="btn-dosen-secondary" onclick="closeModal('gradingModal')" style="flex: 1;">
                                    Batal
                                </button>
                                <button type="submit" class="btn-dosen-primary" style="flex: 1;">
                                    <i class='bx bx-save'></i> Simpan Nilai
                                </button>
                            </div>
                        </form>
                    `;
                    
                    document.getElementById('gradingContent').innerHTML = modalContent;
                    document.getElementById('gradingModal').style.display = 'block';
                }
            });
    }
    
    function submitGrade(event, submissionId) {
        event.preventDefault();
        
        const score = document.getElementById('score').value;
        const feedback = document.getElementById('feedback').value;
        
        fetch('/Website/api/assignments.php', {
            method: 'POST',
            body: JSON.stringify({
                action: 'grade_assignment',
                submission_id: submissionId,
                score: score,
                feedback: feedback
            }),
            headers: {
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Tugas berhasil dinilai');
                closeModal('gradingModal');
                window.location.reload();
            } else {
                alert('Gagal menilai tugas: ' + data.message);
            }
        });
    }
    
    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }
    
    function exportGrades() {
        // Implement export functionality
        window.location.href = `api/export-grades.php?assignment_id=<?php echo $assignment_id; ?>`;
    }
    </script>
</body>
</html>