<!-- Admin Sidebar with Minimize Toggle -->
<?php $theme = $_SESSION['theme'] ?? 'light'; ?>
<aside class="sidebar admin-sidebar" id="admin-sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <a href="/Website/dashboard-admin">
                <img src="/Website/public/images/UCIC L.png" alt="UCIC Logo" class="logo-img">
            </a>
            <span class="logo-text">SmartLearn</span>
        </div>
        <span class="admin-label">ADMIN</span>
    </div>
    
    <nav class="sidebar-nav">
        <a href="/Website/dashboard-admin" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard-admin.php' ? 'active' : ''; ?>">
            <i class='bx bxs-dashboard'></i>
            <span>Dashboard</span>
        </a>
        
        <a href="/Website/users-admin" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'users-admin.php' ? 'active' : ''; ?>">
            <i class='bx bxs-user-account'></i>
            <span>Kelola Pengguna</span>
        </a>
        
        <a href="/Website/logs-admin" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'logs-admin.php' ? 'active' : ''; ?>">
            <i class='bx bx-list-ul'></i>
            <span>Log Aktivitas</span>
        </a>
        
        <a href="/Website/config-admin" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'config-admin.php' ? 'active' : ''; ?>">
            <i class='bx bxs-cog'></i>
            <span>Konfigurasi</span>
        </a>
        
        <a href="/Website/check-email-log" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'check-email-log.php' ? 'active' : ''; ?>">
            <i class='bx bx-mail-send'></i>
            <span>Email Log</span>
        </a>
        
        <div class="nav-divider"></div>
        
        <a href="/Website/logout-admin" class="nav-item logout-item">
            <i class='bx bx-log-out'></i>
            <span>Logout</span>
        </a>
    </nav>
    
    <!-- Minimize Toggle Button -->
    <div class="sidebar-toggle" id="sidebar-toggle">
        <i class='bx bx-chevron-left'></i>
    </div>
</aside>

<style>
    .admin-sidebar {
        width: 260px;
        height: 100vh;
        position: fixed;
        left: 0;
        top: 0;
        background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%);
        padding: 20px 0;
        z-index: 100;
        overflow-y: auto;
        border-right: 1px solid rgba(78, 106, 255, 0.1);
        transition: all 0.3s ease;
    }
    
    .admin-sidebar.minimized {
        width: 80px;
    }
    
    .admin-sidebar.hidden {
        transform: translateX(-100%);
    }
    
    .sidebar-header {
        padding: 10px 25px 30px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        margin-bottom: 20px;
    }
    
    .sidebar-header .logo {
        display: flex;
        align-items: center;
        gap: 12px;
        color: #fff;
        font-size: 20px;
        font-weight: 700;
    }
    
    .sidebar-header .logo a {
        display: flex;
        align-items: center;
    }
    
    .sidebar-header .logo-img {
        width: 40px;
        height: 40px;
        object-fit: contain;
    }
    
    .admin-sidebar.minimized .logo-text,
    .admin-sidebar.minimized .admin-label,
    .admin-sidebar.minimized .nav-item span {
        display: none;
    }
    
    .admin-sidebar.minimized .sidebar-header {
        padding: 10px 15px 30px;
        justify-content: center;
    }
    
    .admin-sidebar.minimized .nav-item {
        justify-content: center;
        padding: 14px;
    }
    
    .admin-label {
        background: linear-gradient(135deg, #4e6aff 0%, #86b0ff 100%);
        color: white;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 600;
        letter-spacing: 1px;
    }
    
    .sidebar-nav {
        padding: 0 15px;
    }
    
    .nav-item {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 14px 20px;
        color: #a0a0b0;
        text-decoration: none;
        border-radius: 12px;
        margin-bottom: 5px;
        transition: all 0.3s;
        font-size: 14px;
        font-weight: 500;
    }
    
    .nav-item i {
        font-size: 20px;
        min-width: 20px;
    }
    
    .nav-item:hover {
        background: rgba(78, 106, 255, 0.1);
        color: #4e6aff;
    }
    
    .nav-item.active {
        background: linear-gradient(135deg, #4e6aff 0%, #86b0ff 100%);
        color: white;
        box-shadow: 0 5px 20px rgba(78, 106, 255, 0.3);
    }
    
    .nav-divider {
        height: 1px;
        background: rgba(255, 255, 255, 0.1);
        margin: 20px 0;
    }
    
    .logout-item:hover {
        background: rgba(231, 74, 59, 0.15);
        color: #e74a3b;
    }
    
    /* Sidebar Toggle Button */
    .sidebar-toggle {
        position: absolute;
        bottom: 15px;
        right: 8px;
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #4e6aff;
        border-radius: 50%;
        cursor: pointer;
        transition: all 0.3s;
        z-index: 100;
    }
    
    .sidebar-toggle:hover {
        background: #5a7aff;
        transform: scale(1.1);
    }
    
    .sidebar-toggle i {
        color: white;
        font-size: 20px;
        transition: transform 0.3s;
    }
    
    .admin-sidebar.minimized .sidebar-toggle {
        right: 50%;
        transform: translateX(50%);
    }
    
    .admin-sidebar.minimized .sidebar-toggle i {
        transform: rotate(180deg);
    }
    
    /* Adjust main section when minimized */
    .main-section {
        transition: margin-left 0.3s ease;
    }
    
    .main-section.expanded {
        margin-left: 80px !important;
    }
    
    .main-section.full {
        margin-left: 0 !important;
    }
    
    .admin-header {
        transition: left 0.3s ease;
    }
    
    .admin-header.expanded {
        left: 80px !important;
    }
    
    .admin-header.full {
        left: 0 !important;
    }
    
    @media (max-width: 992px) {
        .admin-sidebar {
            transform: translateX(-100%);
        }
        .admin-sidebar.show {
            transform: translateX(0);
        }
        .sidebar-toggle {
            display: none;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('admin-sidebar');
    const toggle = document.getElementById('sidebar-toggle');
    const mainSection = document.querySelector('.main-section');
    const header = document.querySelector('.admin-header');
    
    // Load saved state for desktop
    if (window.innerWidth > 992) {
        const isMinimized = localStorage.getItem('admin-sidebar-minimized') === 'true';
        if (isMinimized) {
            sidebar.classList.add('minimized');
            if (mainSection) mainSection.classList.add('expanded');
            if (header) header.classList.add('expanded');
        }
    }
    
    // Toggle for desktop minimize
    if (toggle) {
        toggle.addEventListener('click', function() {
            sidebar.classList.toggle('minimized');
            if (mainSection) mainSection.classList.toggle('expanded');
            if (header) header.classList.toggle('expanded');
            
            // Save state
            localStorage.setItem('admin-sidebar-minimized', sidebar.classList.contains('minimized'));
        });
    }
    
    // Mobile menu button
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', function() {
            sidebar.classList.toggle('show');
        });
    }
    
    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 992) {
            if (!sidebar.contains(e.target) && !e.target.closest('#mobile-menu-btn')) {
                sidebar.classList.remove('show');
            }
        }
    });
});
</script>
