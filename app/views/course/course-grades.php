<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once ROOT_PATH . 'config/database2.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? 'student') !== 'dosen') {
    header('Location: /Website/login-dosen');
    exit();
}

$course_id = $_GET['id'] ?? null;
if (!$course_id) {
    header('Location: /Website/grades-dosen');
    exit();
}

$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'Dosen';
$user_avatar = $_SESSION['avatar'] ?? 'assets/img/default-profile.png';
$theme = $_SESSION['theme'] ?? 'light';

// Fetch Course Info
$course_stmt = $conn->prepare("SELECT * FROM courses WHERE id = :id AND instructor_id = :uid");
$course_stmt->execute([':id' => $course_id, ':uid' => $user_id]);
$course = $course_stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    echo "Kursus tidak ditemukan atau akses ditolak.";
    exit();
}

// Fetch Assignments in this Course
$assign_stmt = $conn->prepare("SELECT * FROM assignments WHERE course_id = :cid");
$assign_stmt->execute([':cid' => $course_id]);
$assignments = $assign_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Students enrolled
$students_stmt = $conn->prepare("
    SELECT u.id, u.full_name, u.email 
    FROM user_courses uc 
    JOIN users u ON uc.user_id = u.id 
    WHERE uc.course_id = :cid
");
$students_stmt->execute([':cid' => $course_id]);
$students = $students_stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penilaian: <?php echo htmlspecialchars($course['title']); ?></title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="/Website/public/css/dashboard-dosen.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .grade-input { width: 60px; padding: 5px; border: 1px solid var(--dosen-border); border-radius: 5px; text-align: center; }
        .feedback-input { width: 150px; padding: 5px; border: 1px solid var(--dosen-border); border-radius: 5px; }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <!-- SIDEBAR -->
    <?php include ROOT_PATH . 'includes/sidebar-dosen.php'; ?>

    <section class="main-section">
        <!-- HEADER -->
        <?php 
        $page_title = 'Detail Penilaian';
        include ROOT_PATH . 'includes/navbar-dosen.php'; 
        ?>

        <main>
            <div class="head-title">
                <div class="left">
                    <h1>Penilaian: <?php echo htmlspecialchars($course['title']); ?></h1>
                    <ul class="breadcrumb">
                        <li><a href="/Website/dashboard-dosen">Dashboard</a></li>
                        <li><i class='bx bx-chevron-right' ></i></li>
                        <li><a href="/Website/grades-dosen">Nilai</a></li>
                        <li><i class='bx bx-chevron-right' ></i></li>
                        <li><a class="active" href="#">Detail</a></li>
                    </ul>
                </div>
            </div>

            <div class="table-data">
                <div class="order">
                    <div class="head">
                        <h3>Daftar Mahasiswa & Nilai</h3>
                    </div>
                    <?php if (empty($students)): ?>
                        <p style="padding: 20px;">Belum ada mahasiswa yang mengambil kursus ini.</p>
                    <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Mahasiswa</th>
                                    <?php foreach ($assignments as $task): ?>
                                        <th><?php echo htmlspecialchars($task['title']); ?></th>
                                    <?php endforeach; ?>
                                    <th>Rata-rata</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $student): 
                                    $total_grade = 0;
                                    $count_graded = 0;
                                ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <div style="background: var(--dosen-bg); width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                                <i class='bx bxs-user'></i>
                                            </div>
                                            <div>
                                                <p style="font-weight: 600;"><?php echo htmlspecialchars($student['full_name']); ?></p>
                                                <small><?php echo htmlspecialchars($student['email']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <?php foreach ($assignments as $task): 
                                        // Get submission for this student & task
                                        $sub_stmt = $conn->prepare("SELECT id, grade, status FROM submissions WHERE assignment_id = :aid AND user_id = :uid");
                                        $sub_stmt->execute([':aid' => $task['id'], ':uid' => $student['id']]);
                                        $submission = $sub_stmt->fetch(PDO::FETCH_ASSOC);
                                        
                                        $grade_val = $submission['grade'] ?? '-';
                                        if ($grade_val !== '-') {
                                            $total_grade += $grade_val;
                                            $count_graded++;
                                        }
                                        $sub_id = $submission['id'] ?? 0;
                                    ?>
                                        <td>
                                            <?php if ($submission): ?>
                                            <div style="display: flex; gap: 5px; align-items: center;">
                                                <input type="number" class="grade-input" value="<?php echo $submission['grade']; ?>" 
                                                       onchange="updateGrade(<?php echo $sub_id; ?>, this.value)">
                                                <button class="btn-sm" onclick="showFeedbackModal(<?php echo $sub_id; ?>)" title="Beri Feedback">
                                                    <i class='bx bx-message-square-detail'></i>
                                                </button>
                                            </div>
                                            <?php else: ?>
                                                <span style="color: var(--dosen-text-sub); font-style: italic;">Belum kumpul</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <td>
                                        <strong>
                                            <?php echo $count_graded > 0 ? round($total_grade / $count_graded, 1) : '-'; ?>
                                        </strong>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </section>

    <!-- Feedback Modal -->
    <script>
    function updateGrade(submissionId, grade) {
        if (!submissionId || submissionId == 0) return;
        
        const formData = new FormData();
        formData.append('action', 'save_grade');
        formData.append('submission_id', submissionId);
        formData.append('grade', grade);
        
        fetch('/Website/api/grades-action.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 2000
                });
                Toast.fire({ icon: 'success', title: 'Nilai tersimpan' });
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        });
    }

    function showFeedbackModal(submissionId) {
        Swal.fire({
            title: 'Berikan Feedback',
            input: 'textarea',
            inputLabel: 'Catatan untuk mahasiswa',
            inputPlaceholder: 'Tulis feedback disini...',
            showCancelButton: true,
            confirmButtonText: 'Simpan',
            showLoaderOnConfirm: true,
            preConfirm: (feedback) => {
                const formData = new FormData();
                formData.append('action', 'save_grade'); // Reusing same action but updating feedback
                formData.append('submission_id', submissionId);
                // We need to pass current grade too or fix API to handle partial updates.
                // For simplicity let's assume API handles partial or we fetch grade first. 
                // Actually safer to create a separate feedback action or just pass current grade from DOM? 
                // Let's modify api/grades-action to handle partial updates or just update query.
                // The current API updates grade AND feedback.
                // A quick hack: pass a dummy grade or fetching it. 
                // Better: Update API to allow updating fields individually or handle 'feedback_only'.
                // For now, let's just make sure API doesn't overwrite grade with null if not provided?
                // The API code I wrote rewrites both.
                // Creating a specific 'save_feedback' action is better.
                formData.append('feedback', feedback);
                formData.append('action', 'save_feedback'); // I will update PHP to handle this
                // I need to update PHP first.
                return fetch('/Website/api/grades-action.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(response.statusText)
                    }
                    return response.json()
                })
                .catch(error => {
                    Swal.showValidationMessage(
                        `Request failed: ${error}`
                    )
                })
            },
            allowOutsideClick: () => !Swal.isLoading()
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire('Tersimpan!', 'Feedback berhasil dikirim.', 'success')
            }
        })
    }
    </script>
</body>
</html>
