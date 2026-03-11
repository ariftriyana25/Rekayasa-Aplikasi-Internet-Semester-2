<!-- SIDEBAR DOSEN -->
<nav class="sidebar dosen-sidebar <?php echo isset($theme) ? $theme : ''; ?>" id="sidebar">
    <div class="logo-details">
        <a href="/Website/dashboard-dosen">
            <img src="/Website/public/images/UCIC L.png" alt="UCIC Logo" class="logo-img">
        </a>
    </div>
    
    <ul class="nav-links">
        <li class="section-title">UTAMA</li>
        <li>
            <a href="/Website/dashboard-dosen" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard-dosen.php' ? 'active' : ''; ?>">
                <i class='bx bxs-dashboard'></i><span>Dashboard</span>
            </a>
        </li>
        <li>
            <a href="/Website/courses-dosen" class="<?php echo basename($_SERVER['PHP_SELF']) == 'courses-dosen.php' || basename($_SERVER['PHP_SELF']) == 'course-detail-dosen.php' ? 'active' : ''; ?>">
                <i class='bx bxs-book'></i><span>Kursus Saya</span>
            </a>
        </li>
        <li>
            <a href="/Website/assignments-dosen" class="<?php echo basename($_SERVER['PHP_SELF']) == 'assignments-dosen.php' || basename($_SERVER['PHP_SELF']) == 'assignment-detail-dosen.php' ? 'active' : ''; ?>">
                <i class='bx bxs-file'></i><span>Tugas Mahasiswa</span>
            </a>
        </li>
        <li>
            <a href="/Website/schedule-dosen" class="<?php echo basename($_SERVER['PHP_SELF']) == 'schedule-dosen.php' ? 'active' : ''; ?>">
                <i class='bx bxs-calendar'></i><span>Jadwal Mengajar</span>
            </a>
        </li>
        
        <li class="section-title">MANAJEMEN</li>
        <li>
            <a href="/Website/students-dosen" class="<?php echo basename($_SERVER['PHP_SELF']) == 'students-dosen.php' ? 'active' : ''; ?>">
                <i class='bx bxs-user-detail'></i><span>Mahasiswa</span>
            </a>
        </li>
        <li>
            <a href="/Website/materials-dosen" class="<?php echo basename($_SERVER['PHP_SELF']) == 'materials-dosen.php' ? 'active' : ''; ?>">
                <i class='bx bxs-book-content'></i><span>Materi Ajar</span>
            </a>
        </li>
        <li>
            <a href="/Website/grades-dosen" class="<?php echo basename($_SERVER['PHP_SELF']) == 'grades-dosen.php' || basename($_SERVER['PHP_SELF']) == 'grading.php' ? 'active' : ''; ?>">
                <i class='bx bxs-report'></i><span>Nilai Mahasiswa</span>
            </a>
        </li>
        <li>
            <a href="/Website/notifications-dosen" class="<?php echo basename($_SERVER['PHP_SELF']) == 'notifications-dosen.php' ? 'active' : ''; ?>">
                <i class='bx bxs-bell'></i><span>Notifikasi</span>
            </a>
        </li>
        
        <li class="section-title">PENGATURAN</li>
        <li>
            <a href="/Website/profile-dosen" class="<?php echo basename($_SERVER['PHP_SELF']) == 'profile-dosen.php' ? 'active' : ''; ?>">
                <i class='bx bxs-user-circle'></i><span>Profil</span>
            </a>
        </li>
        <li>
            <a href="/Website/settings-dosen" class="<?php echo basename($_SERVER['PHP_SELF']) == 'settings-dosen.php' ? 'active' : ''; ?>">
                <i class='bx bxs-cog'></i><span>Pengaturan</span>
            </a>
        </li>
    </ul>
    
    <!-- SIDEBAR TOGGLE - PALING BAWAH, KANAN, BACKGROUND BIRU, ICON PUTIH -->
    <div class="sidebar-toggle" id="sidebar-toggle">
        <i class='bx bx-chevron-left'></i>
    </div>
</nav>

<style>
    /* Dosen Sidebar Purple Theme */
    .dosen-sidebar .nav-links li a:hover,
    .dosen-sidebar .nav-links li a.active {
        background: linear-gradient(135deg, #6f42c1 0%, #e74a8c 100%);
        color: white;
        box-shadow: 0 4px 12px rgba(111, 66, 193, 0.3);
    }
    
    /* Sidebar Toggle - PALING BAWAH, KANAN, BIRU, ICON PUTIH */
    .sidebar .sidebar-toggle {
        position: absolute;
        bottom: 15px;
        right: 8px;
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #4e73df;
        border-radius: 50%;
        cursor: pointer;
        transition: 0.3s;
        z-index: 100;
    }
    
    .sidebar .sidebar-toggle i {
        color: white;
        font-size: 20px;
        transition: 0.3s;
    }
    
    .sidebar .sidebar-toggle:hover {
        background: #2e59d9;
        transform: scale(1.05);
    }
    
    .sidebar.collapsed .sidebar-toggle i {
        transform: rotate(180deg);
    }
</style>
