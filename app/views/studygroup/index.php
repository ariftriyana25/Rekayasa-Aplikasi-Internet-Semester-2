<?php
// study-groups.php - Student Study Groups Page
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id'])) {
    header('Location: /Website/login');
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

// Get my groups
$my_groups_query = "SELECT sg.*, u.full_name as creator_name, u.avatar as creator_avatar,
                    c.title as course_title,
                    (SELECT COUNT(*) FROM study_group_members WHERE group_id = sg.id) as member_count,
                    sgm.role as my_role
                    FROM study_group_members sgm
                    JOIN study_groups sg ON sgm.group_id = sg.id
                    JOIN users u ON sg.created_by = u.id
                    LEFT JOIN courses c ON sg.course_id = c.id
                    WHERE sgm.user_id = :user_id
                    ORDER BY sgm.joined_at DESC";
$stmt = $conn->prepare($my_groups_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$my_groups = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available groups (not member)
$available_query = "SELECT sg.*, u.full_name as creator_name, u.avatar as creator_avatar,
                    c.title as course_title,
                    (SELECT COUNT(*) FROM study_group_members WHERE group_id = sg.id) as member_count
                    FROM study_groups sg
                    JOIN users u ON sg.created_by = u.id
                    LEFT JOIN courses c ON sg.course_id = c.id
                    WHERE sg.is_public = 1 AND sg.is_active = 1
                    AND sg.id NOT IN (SELECT group_id FROM study_group_members WHERE user_id = :user_id)
                    ORDER BY sg.created_at DESC";
$stmt = $conn->prepare($available_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$available_groups = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get courses for create form
$courses_query = "SELECT c.id, c.title FROM user_courses uc JOIN courses c ON uc.course_id = c.id WHERE uc.user_id = :user_id";
$stmt = $conn->prepare($courses_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$my_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Study Groups";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Study Groups - SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="/Website/public/css/dashboard.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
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
            box-shadow: 0 5px 20px rgba(78, 115, 223, 0.3);
        }
        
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
            color: var(--primary);
        }
        
        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -12px;
            left: 0;
            width: 100%;
            height: 3px;
            background: var(--primary);
            border-radius: 3px;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .groups-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }
        
        .group-card {
            background: var(--bg-card);
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid var(--border);
            transition: 0.3s;
        }
        
        .group-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .group-header {
            padding: 20px;
            background: var(--primary-gradient);
            color: white;
        }
        
        .group-header h3 {
            font-size: 18px;
            margin-bottom: 5px;
        }
        
        .group-header p {
            font-size: 13px;
            opacity: 0.9;
        }
        
        .group-body {
            padding: 20px;
        }
        
        .group-desc {
            font-size: 14px;
            color: var(--text-sub);
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .group-meta {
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
        
        .meta-item i {
            color: var(--primary);
        }
        
        .group-creator {
            display: flex;
            align-items: center;
            gap: 10px;
            padding-top: 15px;
            border-top: 1px solid var(--border);
        }
        
        .group-creator img {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .group-creator .info {
            flex: 1;
        }
        
        .group-creator .info h4 {
            font-size: 14px;
            color: var(--text-main);
        }
        
        .group-creator .info span {
            font-size: 12px;
            color: var(--text-sub);
        }
        
        .group-links {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .link-btn {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 10px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            transition: 0.3s;
        }
        
        .link-btn.whatsapp {
            background: rgba(37, 211, 102, 0.1);
            color: #25d366;
        }
        
        .link-btn.whatsapp:hover {
            background: #25d366;
            color: white;
        }
        
        .link-btn.discord {
            background: rgba(88, 101, 242, 0.1);
            color: #5865f2;
        }
        
        .link-btn.discord:hover {
            background: #5865f2;
            color: white;
        }
        
        .link-btn.disabled {
            opacity: 0.5;
            cursor: not-allowed;
            pointer-events: none;
        }
        
        .group-footer {
            padding: 15px 20px;
            background: var(--bg-body);
            display: flex;
            gap: 10px;
        }
        
        .btn-action {
            flex: 1;
            padding: 10px 15px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }
        
        .btn-action.primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-action.primary:hover {
            background: #3d5fc4;
        }
        
        .btn-action.danger {
            background: rgba(231, 74, 59, 0.1);
            color: #e74a3b;
        }
        
        .btn-action.danger:hover {
            background: #e74a3b;
            color: white;
        }
        
        .role-badge {
            display: inline-block;
            padding: 3px 10px;
            background: rgba(78, 115, 223, 0.1);
            color: var(--primary);
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .role-badge.leader {
            background: rgba(246, 194, 62, 0.15);
            color: #f6c23e;
        }
        
        /* Create Modal */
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
            max-width: 500px;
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
        
        .modal-header h3 {
            font-size: 18px;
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
            min-height: 80px;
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
            padding: 60px 20px;
            color: var(--text-sub);
        }
        
        .empty-state i {
            font-size: 70px;
            color: var(--border);
            margin-bottom: 15px;
        }
        
        @media (max-width: 768px) {
            .groups-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <?php include ROOT_PATH . 'includes/sidebar.php'; ?>
    
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar.php'; ?>
        
        <div class="content-area">
            <div class="page-header">
                <h1>Study Groups</h1>
                <button class="btn-create" onclick="openCreateModal()">
                    <i class='bx bx-plus'></i> Buat Grup Baru
                </button>
            </div>
            
            <div class="tabs">
                <button class="tab-btn active" data-tab="my-groups">Grup Saya (<?php echo count($my_groups); ?>)</button>
                <button class="tab-btn" data-tab="available">Tersedia (<?php echo count($available_groups); ?>)</button>
            </div>
            
            <!-- My Groups -->
            <div class="tab-content active" id="my-groups">
                <?php if (empty($my_groups)): ?>
                <div class="empty-state">
                    <i class='bx bxs-group'></i>
                    <h3>Belum Ada Grup</h3>
                    <p>Anda belum bergabung dengan grup manapun. Buat atau gabung ke grup yang tersedia!</p>
                </div>
                <?php else: ?>
                <div class="groups-grid">
                    <?php foreach ($my_groups as $group): ?>
                    <div class="group-card">
                        <div class="group-header">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                <div>
                                    <h3><?php echo htmlspecialchars($group['name']); ?></h3>
                                    <p><?php echo htmlspecialchars($group['course_title'] ?? 'Umum'); ?></p>
                                </div>
                                <span class="role-badge <?php echo $group['my_role']; ?>"><?php echo ucfirst($group['my_role']); ?></span>
                            </div>
                        </div>
                        <div class="group-body">
                            <p class="group-desc"><?php echo htmlspecialchars($group['description'] ?? 'Tidak ada deskripsi.'); ?></p>
                            <div class="group-meta">
                                <div class="meta-item">
                                    <i class='bx bx-user'></i> <?php echo $group['member_count']; ?>/<?php echo $group['max_members']; ?> anggota
                                </div>
                            </div>
                            <div class="group-creator">
                                <img src="<?php echo $group['creator_avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($group['creator_name']); ?>" alt="">
                                <div class="info">
                                    <h4><?php echo htmlspecialchars($group['creator_name']); ?></h4>
                                    <span>Pembuat Grup</span>
                                </div>
                            </div>
                            <div class="group-links">
                                <a href="<?php echo $group['whatsapp_link'] ?? '#'; ?>" target="_blank" 
                                   class="link-btn whatsapp <?php echo empty($group['whatsapp_link']) ? 'disabled' : ''; ?>">
                                    <i class='bx bxl-whatsapp'></i> WhatsApp
                                </a>
                                <a href="<?php echo $group['discord_link'] ?? '#'; ?>" target="_blank"
                                   class="link-btn discord <?php echo empty($group['discord_link']) ? 'disabled' : ''; ?>">
                                    <i class='bx bxl-discord-alt'></i> Discord
                                </a>
                            </div>
                        </div>
                        <div class="group-footer">
                            <?php if ($group['my_role'] === 'leader'): ?>
                            <button class="btn-action danger" onclick="deleteGroup(<?php echo $group['id']; ?>)">
                                <i class='bx bx-trash'></i> Hapus
                            </button>
                            <?php else: ?>
                            <button class="btn-action danger" onclick="leaveGroup(<?php echo $group['id']; ?>)">
                                <i class='bx bx-log-out'></i> Keluar
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Available Groups -->
            <div class="tab-content" id="available">
                <?php if (empty($available_groups)): ?>
                <div class="empty-state">
                    <i class='bx bx-search-alt'></i>
                    <h3>Tidak Ada Grup Tersedia</h3>
                    <p>Semua grup sudah Anda ikuti atau belum ada grup publik.</p>
                </div>
                <?php else: ?>
                <div class="groups-grid">
                    <?php foreach ($available_groups as $group): ?>
                    <div class="group-card">
                        <div class="group-header">
                            <h3><?php echo htmlspecialchars($group['name']); ?></h3>
                            <p><?php echo htmlspecialchars($group['course_title'] ?? 'Umum'); ?></p>
                        </div>
                        <div class="group-body">
                            <p class="group-desc"><?php echo htmlspecialchars($group['description'] ?? 'Tidak ada deskripsi.'); ?></p>
                            <div class="group-meta">
                                <div class="meta-item">
                                    <i class='bx bx-user'></i> <?php echo $group['member_count']; ?>/<?php echo $group['max_members']; ?> anggota
                                </div>
                            </div>
                            <div class="group-creator">
                                <img src="<?php echo $group['creator_avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($group['creator_name']); ?>" alt="">
                                <div class="info">
                                    <h4><?php echo htmlspecialchars($group['creator_name']); ?></h4>
                                    <span>Pembuat Grup</span>
                                </div>
                            </div>
                        </div>
                        <div class="group-footer">
                            <button class="btn-action primary" onclick="joinGroup(<?php echo $group['id']; ?>, '<?php echo htmlspecialchars($group['name']); ?>')">
                                <i class='bx bx-plus'></i> Gabung
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    
    <!-- Create Modal -->
    <div class="modal-overlay" id="createModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Buat Study Group Baru</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="createForm">
                    <div class="form-group">
                        <label>Nama Grup *</label>
                        <input type="text" name="name" id="groupName" placeholder="Masukkan nama grup" required>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="description" id="groupDesc" placeholder="Deskripsi singkat tentang grup..."></textarea>
                    </div>
                    <div class="form-group">
                        <label>Kursus Terkait (Opsional)</label>
                        <select name="course_id" id="groupCourse">
                            <option value="">Pilih Kursus</option>
                            <?php foreach ($my_courses as $course): ?>
                            <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Max Anggota</label>
                        <input type="number" name="max_members" id="maxMembers" value="10" min="2" max="50">
                    </div>
                    <div class="form-group">
                        <label>Link WhatsApp Group</label>
                        <input type="url" name="whatsapp_link" id="whatsappLink" placeholder="https://chat.whatsapp.com/...">
                    </div>
                    <div class="form-group">
                        <label>Link Discord Server</label>
                        <input type="url" name="discord_link" id="discordLink" placeholder="https://discord.gg/...">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" onclick="closeModal()">Batal</button>
                <button class="btn-primary" onclick="createGroup()">
                    <i class='bx bx-check'></i> Buat Grup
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
            document.getElementById('createModal').classList.add('active');
        }
        
        function closeModal() {
            document.getElementById('createModal').classList.remove('active');
            document.getElementById('createForm').reset();
        }
        
        function createGroup() {
            const name = document.getElementById('groupName').value.trim();
            if (!name) {
                Swal.fire('Perhatian', 'Nama grup harus diisi', 'warning');
                return;
            }
            
            const data = {
                action: 'create',
                name: name,
                description: document.getElementById('groupDesc').value,
                course_id: document.getElementById('groupCourse').value || null,
                max_members: document.getElementById('maxMembers').value,
                whatsapp_link: document.getElementById('whatsappLink').value || null,
                discord_link: document.getElementById('discordLink').value || null
            };
            
            fetch('/Website/api/study-groups.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Berhasil!', 'Grup berhasil dibuat.', 'success').then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message, 'error');
                }
            });
        }
        
        function joinGroup(groupId, groupName) {
            Swal.fire({
                title: 'Gabung Grup?',
                text: `Apakah Anda ingin bergabung ke grup "${groupName}"?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#4e73df',
                cancelButtonColor: '#858796',
                confirmButtonText: 'Ya, Gabung!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('/Website/api/study-groups.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'join', group_id: groupId })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Berhasil!', 'Anda telah bergabung ke grup.', 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Gagal', data.message, 'error');
                        }
                    });
                }
            });
        }
        
        function leaveGroup(groupId) {
            Swal.fire({
                title: 'Keluar dari Grup?',
                text: 'Anda yakin ingin keluar dari grup ini?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e74a3b',
                cancelButtonColor: '#858796',
                confirmButtonText: 'Ya, Keluar',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('/Website/api/study-groups.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'leave', group_id: groupId })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Berhasil', 'Anda telah keluar dari grup.', 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Gagal', data.message, 'error');
                        }
                    });
                }
            });
        }
        
        function deleteGroup(groupId) {
            Swal.fire({
                title: 'Hapus Grup?',
                text: 'Grup akan dihapus permanen. Tindakan ini tidak dapat dibatalkan!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e74a3b',
                cancelButtonColor: '#858796',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('/Website/api/study-groups.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'delete', group_id: groupId })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Dihapus!', 'Grup berhasil dihapus.', 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Gagal', data.message, 'error');
                        }
                    });
                }
            });
        }
        
        document.getElementById('createModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
    </script>
</body>
</html>