<!-- SIDEBAR MAHASISWA -->
<?php $current_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH); ?>
<nav class="sidebar <?php echo isset($theme) ? $theme : ''; ?>" id="sidebar">
    <div class="logo-details">
        <a href="/Website/dashboard">
            <img src="/Website/public/images/UCIC L.png" alt="UCIC Logo" class="logo-img">
        </a>
    </div>
    
    <ul class="nav-links">
        <li class="section-title">UTAMA</li>
        <li>
            <a href="/Website/dashboard" class="<?php echo $current_path == '/Website/dashboard' ? 'active' : ''; ?>">
                <i class='bx bxs-dashboard'></i><span>Dashboard</span>
            </a>
        </li>
        <li>
            <a href="/Website/courses" class="<?php echo $current_path == '/Website/courses' || $current_path == '/Website/course-detail' ? 'active' : ''; ?>">
                <i class='bx bxs-book'></i><span>Kursus Saya</span>
            </a>
        </li>
        <li>
            <a href="/Website/assignments" class="<?php echo $current_path == '/Website/assignments' ? 'active' : ''; ?>">
                <i class='bx bxs-file'></i><span>Tugas</span>
            </a>
        </li>
        <li>
            <a href="/Website/schedule" class="<?php echo $current_path == '/Website/schedule' ? 'active' : ''; ?>">
                <i class='bx bxs-calendar'></i><span>Jadwal</span>
            </a>
        </li>
        
        <li class="section-title">AKADEMIK</li>
        <li>
            <a href="/Website/grades" class="<?php echo $current_path == '/Website/grades' ? 'active' : ''; ?>">
                <i class='bx bxs-award'></i><span>Nilai</span>
            </a>
        </li>
        <li>
            <a href="/Website/progress" class="<?php echo $current_path == '/Website/progress' ? 'active' : ''; ?>">
                <i class='bx bx-line-chart'></i><span>Progres</span>
            </a>
        </li>
        <li>
            <a href="/Website/materials" class="<?php echo $current_path == '/Website/materials' ? 'active' : ''; ?>">
                <i class='bx bxs-book-open'></i><span>Materi</span>
            </a>
        </li>
        <li>
            <a href="/Website/library" class="<?php echo $current_path == '/Website/library' ? 'active' : ''; ?>">
                <i class='bx bxs-book-bookmark'></i><span>Library</span>
            </a>
        </li>
        
        <li class="section-title">SOSIAL</li>
        <li>
            <a href="/Website/study-groups" class="<?php echo $current_path == '/Website/study-groups' ? 'active' : ''; ?>">
                <i class='bx bxs-group'></i><span>Study Groups</span>
            </a>
        </li>
        <li>
            <a href="/Website/notifications" class="<?php echo $current_path == '/Website/notifications' ? 'active' : ''; ?>">
                <i class='bx bxs-bell'></i><span>Notifikasi</span>
            </a>
        </li>
        
        <li class="section-title">PENGATURAN</li>
        <li>
            <a href="/Website/profile" class="<?php echo $current_path == '/Website/profile' ? 'active' : ''; ?>">
                <i class='bx bxs-user'></i><span>Profil</span>
            </a>
        </li>
        <li>
            <a href="/Website/settings" class="<?php echo $current_path == '/Website/settings' ? 'active' : ''; ?>">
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
