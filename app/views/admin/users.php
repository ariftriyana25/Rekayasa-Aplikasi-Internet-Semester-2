<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /Website/login-admin');
    exit();
}

require_once ROOT_PATH . 'config/database2.php';
$db = new Database2();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch(PDO::FETCH_ASSOC);
$user_name = $user['full_name'];
$user_avatar = $user['avatar'] ?? "https://ui-avatars.com/api/?name=".urlencode($user_name)."&background=4e6aff&color=fff";

// Get filters
$role_filter = $_GET['role'] ?? '';
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$where_clauses = [];
$params = [];

if ($role_filter) {
    $where_clauses[] = "role = :role";
    $params[':role'] = $role_filter;
}
if ($status_filter !== '') {
    $where_clauses[] = "is_active = :status";
    $params[':status'] = $status_filter;
}
if ($search) {
    $where_clauses[] = "(full_name LIKE :search OR email LIKE :search2)";
    $params[':search'] = "%$search%";
    $params[':search2'] = "%$search%";
}

$where_sql = $where_clauses ? " WHERE " . implode(" AND ", $where_clauses) : "";
$query = "SELECT * FROM users $where_sql ORDER BY created_at DESC";
$stmt = $conn->prepare($query);
foreach($params as $k => $v) { $stmt->bindValue($k, $v); }
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Kelola Pengguna";
$theme = $_SESSION['theme'] ?? 'light';
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengguna - Admin SmartLearn</title>
    <link rel="icon" href="/Website/public/img/UCIC L.png" type="image/png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        
        :root {
            --primary: #4e6aff;
            --primary-light: rgba(78, 106, 255, 0.1);
            --bg-body: #f4f6f9;
            --bg-card: #ffffff;
            --text-primary: #1a1a2e;
            --text-secondary: #666;
            --border-color: rgba(78, 106, 255, 0.15);
        }
        
        [data-theme="dark"] {
            --bg-body: #0f0f1a;
            --bg-card: rgba(26, 26, 46, 0.8);
            --text-primary: #fff;
            --text-secondary: #aaa;
            --border-color: rgba(78, 106, 255, 0.2);
        }
        
        body { background: var(--bg-body); min-height: 100vh; color: var(--text-primary); }
        .main-section { margin-left: 260px; padding: 90px 30px 30px; }
        
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .page-header h1 { font-size: 24px; }
        
        .btn-add {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 12px 24px; background: linear-gradient(135deg, #4e6aff, #86b0ff);
            color: white; border: none; border-radius: 12px; font-weight: 600;
            cursor: pointer; text-decoration: none; font-size: 14px;
        }
        .btn-add:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(78,106,255,0.4); }
        
        .filters {
            display: flex; gap: 15px; margin-bottom: 25px; flex-wrap: wrap;
            background: var(--bg-card); padding: 20px; border-radius: 16px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .filter-group { flex: 1; min-width: 200px; }
        .filter-group label { display: block; color: var(--text-secondary); font-size: 12px; margin-bottom: 5px; }
        .filter-group select, .filter-group input {
            width: 100%; padding: 12px 16px; background: var(--bg-body);
            border: 1px solid var(--border-color); border-radius: 10px;
            color: var(--text-primary); font-size: 14px;
        }
        
        .users-table {
            width: 100%; background: var(--bg-card); border-radius: 16px;
            overflow: hidden; border-collapse: collapse; box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .users-table th, .users-table td { padding: 16px 20px; text-align: left; }
        .users-table th { background: var(--primary-light); color: var(--primary); font-size: 12px; text-transform: uppercase; letter-spacing: 1px; }
        .users-table tr { border-bottom: 1px solid var(--border-color); }
        .users-table tr:hover { background: var(--primary-light); }
        
        .user-cell { display: flex; align-items: center; gap: 12px; }
        .user-cell img { width: 40px; height: 40px; border-radius: 10px; object-fit: cover; }
        .user-cell .name { font-weight: 600; font-size: 14px; }
        .user-cell .email { color: var(--text-secondary); font-size: 12px; }
        
        .role-badge { padding: 5px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .role-badge.student { background: rgba(78,115,223,0.2); color: #4e73df; }
        .role-badge.dosen { background: rgba(111,66,193,0.2); color: #6f42c1; }
        .role-badge.admin { background: var(--primary-light); color: var(--primary); }
        
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 11px; }
        .status-badge.active { background: rgba(28,200,138,0.2); color: #1cc88a; }
        .status-badge.inactive { background: rgba(231,74,59,0.2); color: #e74a3b; }
        
        .action-btns { display: flex; gap: 8px; }
        .action-btn {
            width: 36px; height: 36px; border-radius: 8px; border: none;
            display: flex; align-items: center; justify-content: center; cursor: pointer;
            transition: all 0.3s; font-size: 16px;
        }
        .action-btn.edit { background: rgba(78,115,223,0.2); color: #4e73df; }
        .action-btn.toggle { background: rgba(28,200,138,0.2); color: #1cc88a; }
        .action-btn.delete { background: rgba(231,74,59,0.2); color: #e74a3b; }
        .action-btn:hover { transform: scale(1.1); }
        
        .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center; }
        .modal.active { display: flex; }
        .modal-content { background: var(--bg-card); border-radius: 20px; width: 90%; max-width: 500px; }
        [data-theme="dark"] .modal-content { background: #1a1a2e; }
        .modal-header { padding: 20px 25px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; }
        .modal-header h3 { font-size: 18px; }
        .modal-close { background: none; border: none; color: var(--text-secondary); font-size: 24px; cursor: pointer; }
        .modal-body { padding: 25px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-size: 13px; color: var(--text-secondary); }
        .form-group input, .form-group select { width: 100%; padding: 12px 16px; background: var(--bg-body); border: 1px solid var(--border-color); border-radius: 10px; color: var(--text-primary); }
        .modal-footer { padding: 20px 25px; border-top: 1px solid var(--border-color); display: flex; justify-content: flex-end; gap: 10px; }
        .btn-cancel { padding: 12px 24px; background: transparent; border: 1px solid var(--text-secondary); color: var(--text-secondary); border-radius: 10px; cursor: pointer; }
        .btn-save { padding: 12px 24px; background: linear-gradient(135deg, #4e6aff, #86b0ff); border: none; color: white; border-radius: 10px; cursor: pointer; font-weight: 600; }
        
        @media (max-width: 992px) { .main-section { margin-left: 0; } .users-table { display: block; overflow-x: auto; } }
    </style>
</head>
<body>
    <?php include ROOT_PATH . 'includes/sidebar-admin.php'; ?>
    <section class="main-section">
        <?php include ROOT_PATH . 'includes/navbar-admin.php'; ?>
        
        <div class="page-header">
            <h1>Kelola Pengguna</h1>
            <button class="btn-add" onclick="openModal()"><i class='bx bx-plus'></i> Tambah Pengguna</button>
        </div>
        
        <form class="filters" method="GET">
            <div class="filter-group">
                <label>Cari</label>
                <input type="text" name="search" placeholder="Nama atau email..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="filter-group">
                <label>Role</label>
                <select name="role">
                    <option value="">Semua Role</option>
                    <option value="student" <?php echo $role_filter == 'student' ? 'selected' : ''; ?>>Mahasiswa</option>
                    <option value="dosen" <?php echo $role_filter == 'dosen' ? 'selected' : ''; ?>>Dosen</option>
                    <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>
            <div class="filter-group">
                <label>Status</label>
                <select name="status">
                    <option value="">Semua Status</option>
                    <option value="1" <?php echo $status_filter === '1' ? 'selected' : ''; ?>>Aktif</option>
                    <option value="0" <?php echo $status_filter === '0' ? 'selected' : ''; ?>>Nonaktif</option>
                </select>
            </div>
            <div class="filter-group" style="display: flex; align-items: flex-end;">
                <button type="submit" class="btn-add" style="width:100%;"><i class='bx bx-filter'></i> Filter</button>
            </div>
        </form>
        
        <table class="users-table">
            <thead>
                <tr>
                    <th>Pengguna</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Terdaftar</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $u): ?>
                <tr>
                    <td>
                        <div class="user-cell">
                            <img src="<?php echo $u['avatar'] ?: 'https://ui-avatars.com/api/?name='.urlencode($u['full_name']).'&background=4e6aff&color=fff'; ?>" alt="">
                            <div>
                                <div class="name"><?php echo htmlspecialchars($u['full_name']); ?></div>
                                <div class="email"><?php echo htmlspecialchars($u['email']); ?></div>
                            </div>
                        </div>
                    </td>
                    <td><span class="role-badge <?php echo $u['role']; ?>"><?php echo ucfirst($u['role']); ?></span></td>
                    <td><span class="status-badge <?php echo $u['is_active'] ? 'active' : 'inactive'; ?>"><?php echo $u['is_active'] ? 'Aktif' : 'Nonaktif'; ?></span></td>
                    <td style="color:var(--text-secondary);font-size:13px;"><?php echo date('d M Y', strtotime($u['created_at'])); ?></td>
                    <td>
                        <div class="action-btns">
                            <button class="action-btn edit" onclick="editUser(<?php echo $u['id']; ?>)" title="Edit"><i class='bx bx-edit'></i></button>
                            <button class="action-btn toggle" onclick="toggleUser(<?php echo $u['id']; ?>, <?php echo $u['is_active']; ?>)" title="Toggle Status"><i class='bx bx-power-off'></i></button>
                            <button class="action-btn delete" onclick="deleteUser(<?php echo $u['id']; ?>)" title="Hapus"><i class='bx bx-trash'></i></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    
    <!-- Add/Edit Modal -->
    <div class="modal" id="userModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Tambah Pengguna</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="userForm">
                    <input type="hidden" name="id" id="userId">
                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" name="full_name" id="fullName" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="email" required>
                    </div>
                    <div class="form-group">
                        <label>Password <small style="color:var(--text-secondary)">(kosongkan jika tidak ingin mengubah)</small></label>
                        <input type="password" name="password" id="password">
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <select name="role" id="role" required>
                            <option value="student">Mahasiswa</option>
                            <option value="dosen">Dosen</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn-cancel" onclick="closeModal()">Batal</button>
                <button class="btn-save" onclick="saveUser()">Simpan</button>
            </div>
        </div>
    </div>
    
    <script>
        function openModal() {
            document.getElementById('userModal').classList.add('active');
            document.getElementById('modalTitle').textContent = 'Tambah Pengguna';
            document.getElementById('userForm').reset();
            document.getElementById('userId').value = '';
        }
        
        function closeModal() {
            document.getElementById('userModal').classList.remove('active');
        }
        
        function editUser(id) {
            fetch('/Website/api/admin-users.php?action=get&id=' + id)
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('modalTitle').textContent = 'Edit Pengguna';
                    document.getElementById('userId').value = data.user.id;
                    document.getElementById('fullName').value = data.user.full_name;
                    document.getElementById('email').value = data.user.email;
                    document.getElementById('role').value = data.user.role;
                    document.getElementById('userModal').classList.add('active');
                }
            });
        }
        
        function saveUser() {
            const form = document.getElementById('userForm');
            const formData = new FormData(form);
            formData.append('action', document.getElementById('userId').value ? 'update' : 'create');
            
            fetch('/Website/api/admin-users.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Berhasil!', data.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message, 'error');
                }
            });
        }
        
        function toggleUser(id, currentStatus) {
            Swal.fire({
                title: currentStatus ? 'Nonaktifkan Pengguna?' : 'Aktifkan Pengguna?',
                icon: 'question', showCancelButton: true, confirmButtonColor: '#4e6aff'
            }).then(result => {
                if (result.isConfirmed) {
                    fetch('/Website/api/admin-users.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: 'action=toggle&id=' + id
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) location.reload();
                        else Swal.fire('Gagal', data.message, 'error');
                    });
                }
            });
        }
        
        function deleteUser(id) {
            Swal.fire({
                title: 'Hapus Pengguna?', text: 'Tindakan ini tidak dapat dibatalkan!',
                icon: 'warning', showCancelButton: true, confirmButtonColor: '#e74a3b', confirmButtonText: 'Ya, Hapus!'
            }).then(result => {
                if (result.isConfirmed) {
                    fetch('/Website/api/admin-users.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: 'action=delete&id=' + id
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) location.reload();
                        else Swal.fire('Gagal', data.message, 'error');
                    });
                }
            });
        }
    </script>
</body>
</html>
