<!-- SIDEBAR DOSEN -->
<?php $current_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH); ?>
<nav class="sidebar dosen-sidebar <?php echo isset($theme) ? $theme : ''; ?>" id="sidebar">
    <div class="logo-details">
        <a href="/Website/dashboard-dosen">
            <img src="/Website/public/images/UCIC L.png" alt="UCIC Logo" class="logo-img">
        </a>
    </div>
    
    <ul class="nav-links">
        <li class="section-title">UTAMA</li>
        <li>
            <a href="/Website/dashboard-dosen" class="<?php echo $current_path == '/Website/dashboard-dosen' ? 'active' : ''; ?>">
                <i class='bx bxs-dashboard'></i><span>Dashboard</span>
            </a>
        </li>
        <li>
            <a href="/Website/courses-dosen" class="<?php echo $current_path == '/Website/courses-dosen' || $current_path == '/Website/course-detail-dosen' ? 'active' : ''; ?>">
                <i class='bx bxs-book'></i><span>Kursus Saya</span>
            </a>
        </li>
        <li>
            <a href="/Website/assignments-dosen" class="<?php echo $current_path == '/Website/assignments-dosen' || $current_path == '/Website/assignment-detail-dosen' ? 'active' : ''; ?>">
                <i class='bx bxs-file'></i><span>Tugas Mahasiswa</span>
            </a>
        </li>
        <li>
            <a href="/Website/schedule-dosen" class="<?php echo $current_path == '/Website/schedule-dosen' ? 'active' : ''; ?>">
                <i class='bx bxs-calendar'></i><span>Jadwal Mengajar</span>
            </a>
        </li>
        
        <li class="section-title">MANAJEMEN</li>
        <li>
            <a href="/Website/students-dosen" class="<?php echo $current_path == '/Website/students-dosen' ? 'active' : ''; ?>">
                <i class='bx bxs-user-detail'></i><span>Mahasiswa</span>
            </a>
        </li>
        <li>
            <a href="/Website/materials-dosen" class="<?php echo $current_path == '/Website/materials-dosen' ? 'active' : ''; ?>">
                <i class='bx bxs-book-content'></i><span>Materi Ajar</span>
            </a>
        </li>
        <li>
            <a href="/Website/grades-dosen" class="<?php echo $current_path == '/Website/grades-dosen' || $current_path == '/Website/grading' ? 'active' : ''; ?>">
                <i class='bx bxs-report'></i><span>Nilai Mahasiswa</span>
            </a>
        </li>
        <li>
            <a href="/Website/notifications-dosen" class="<?php echo $current_path == '/Website/notifications-dosen' ? 'active' : ''; ?>">
                <i class='bx bxs-bell'></i><span>Notifikasi</span>
            </a>
        </li>
        
        <li class="section-title">PENGATURAN</li>
        <li>
            <a href="/Website/profile-dosen" class="<?php echo $current_path == '/Website/profile-dosen' ? 'active' : ''; ?>">
                <i class='bx bxs-user-circle'></i><span>Profil</span>
            </a>
        </li>
        <li>
            <a href="/Website/settings-dosen" class="<?php echo $current_path == '/Website/settings-dosen' ? 'active' : ''; ?>">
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
