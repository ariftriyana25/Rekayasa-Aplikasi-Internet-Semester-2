<!-- Admin Navbar -->
<?php $theme = $_SESSION['theme'] ?? 'light'; ?>
<header class="admin-header">
    <div class="header-left">
        <button class="mobile-menu-btn" id="mobile-menu-btn" type="button">
            <i class='bx bx-menu'></i>
        </button>
        <div>
            <h2><?php echo isset($page_title) ? $page_title : 'Admin Dashboard'; ?></h2>
            <p>Administrator Panel</p>
        </div>
    </div>
    
    <div class="header-right">
        <!-- Theme Toggle -->
        <div class="theme-toggle" id="theme-toggle" title="Ganti Tema">
            <i class='bx <?php echo $theme === 'dark' ? 'bxs-sun' : 'bxs-moon'; ?>'></i>
        </div>
        
        <!-- Profile Box -->
        <div class="profile-box" id="profile-box">
            <img src="<?php echo $user_avatar ?? 'https://ui-avatars.com/api/?name=Admin&background=4e6aff&color=fff'; ?>" alt="Profile" class="profile-avatar">
            <div class="profile-info-header">
                <span class="profile-name"><?php echo htmlspecialchars($user_name ?? 'Administrator'); ?></span>
                <span class="profile-role">Admin</span>
            </div>
            <i class='bx bx-chevron-down'></i>
        </div>
    </div>
</header>

<!-- Profile Menu Dropdown -->
<div class="profile-menu" id="profile-menu">
    <div class="profile-info">
        <img src="<?php echo $user_avatar ?? 'https://ui-avatars.com/api/?name=Admin&background=4e6aff&color=fff'; ?>" alt="Profile">
        <div>
            <h4><?php echo htmlspecialchars($user_name ?? 'Administrator'); ?></h4>
            <p>System Administrator</p>
        </div>
    </div>
    <div class="profile-menu-items">
        <a href="/Website/config-admin"><i class='bx bx-cog'></i> Pengaturan</a>
        <a href="/Website/logout-admin" class="logout-link"><i class='bx bx-log-out'></i> Keluar</a>
    </div>
</div>

<style>
    .admin-header {
        position: fixed;
        top: 0;
        left: 260px;
        right: 0;
        height: 70px;
        background: var(--bg-card, #fff);
        backdrop-filter: blur(10px);
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0 30px;
        z-index: 99;
        border-bottom: 1px solid var(--border-color, rgba(78,106,255,0.1));
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        transition: left 0.3s ease;
    }
    
    [data-theme="dark"] .admin-header {
        background: rgba(26, 26, 46, 0.95);
    }
    
    .header-left {
        display: flex;
        align-items: center;
        gap: 20px;
    }
    
    .header-left h2 {
        font-size: 20px;
        font-weight: 600;
        color: var(--text-primary, #1a1a2e);
    }
    
    .header-left p {
        font-size: 12px;
        color: #4e6aff;
    }
    
    .mobile-menu-btn {
        display: none;
        background: var(--primary-light, rgba(78,106,255,0.1));
        border: none;
        color: var(--primary, #4e6aff);
        font-size: 24px;
        cursor: pointer;
        width: 44px;
        height: 44px;
        border-radius: 12px;
        align-items: center;
        justify-content: center;
        transition: all 0.3s;
    }
    
    .mobile-menu-btn:hover {
        background: rgba(78,106,255,0.2);
    }
    
    .header-right {
        display: flex;
        align-items: center;
        gap: 20px;
    }
    
    .theme-toggle {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: rgba(78, 106, 255, 0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        color: #4e6aff;
        font-size: 18px;
        transition: all 0.3s;
    }
    
    .theme-toggle:hover {
        background: rgba(78, 106, 255, 0.2);
    }
    
    .profile-box {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 8px 16px;
        background: rgba(78, 106, 255, 0.05);
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .profile-box:hover {
        background: rgba(78, 106, 255, 0.1);
    }
    
    .profile-avatar {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        object-fit: cover;
        border: 2px solid #4e6aff;
    }
    
    .profile-info-header {
        display: flex;
        flex-direction: column;
    }
    
    .profile-name {
        font-size: 13px;
        font-weight: 600;
        color: var(--text-primary, #1a1a2e);
    }
    
    .profile-role {
        font-size: 11px;
        color: #4e6aff;
    }
    
    .profile-box > i {
        color: var(--text-secondary, #888);
    }
    
    .profile-menu {
        position: fixed;
        top: 75px;
        right: 30px;
        width: 260px;
        background: var(--bg-card, #fff);
        border-radius: 16px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.15);
        z-index: 200;
        display: none;
        border: 1px solid var(--border-color, rgba(78,106,255,0.2));
    }
    
    [data-theme="dark"] .profile-menu {
        background: #1a1a2e;
    }
    
    .profile-menu.active {
        display: block;
    }
    
    .profile-menu .profile-info {
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 12px;
        border-bottom: 1px solid var(--border-color);
    }
    
    .profile-menu .profile-info img {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        object-fit: cover;
    }
    
    .profile-menu .profile-info h4 {
        color: var(--text-primary);
        font-size: 14px;
        font-weight: 600;
    }
    
    .profile-menu .profile-info p {
        color: var(--text-secondary);
        font-size: 12px;
    }
    
    .profile-menu-items {
        padding: 10px;
    }
    
    .profile-menu-items a {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 15px;
        color: var(--text-primary);
        text-decoration: none;
        border-radius: 10px;
        transition: all 0.3s;
        font-size: 14px;
    }
    
    .profile-menu-items a:hover {
        background: rgba(78, 106, 255, 0.1);
        color: #4e6aff;
    }
    
    .profile-menu-items .logout-link:hover {
        background: rgba(231, 74, 59, 0.15);
        color: #e74a3b;
    }
    
    @media (max-width: 992px) {
        .admin-header {
            left: 0;
        }
        .mobile-menu-btn {
            display: flex;
        }
        .profile-info-header {
            display: none;
        }
        .profile-box > i.bx-chevron-down {
            display: none;
        }
    }
</style>

<script>
    // Profile menu toggle
    document.getElementById('profile-box').addEventListener('click', function() {
        document.getElementById('profile-menu').classList.toggle('active');
    });
    
    document.addEventListener('click', function(e) {
        if (!e.target.closest('#profile-box') && !e.target.closest('#profile-menu')) {
            document.getElementById('profile-menu').classList.remove('active');
        }
    });
    
    // Theme toggle
    document.getElementById('theme-toggle').addEventListener('click', function() {
        const html = document.documentElement;
        const currentTheme = html.getAttribute('data-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        html.setAttribute('data-theme', newTheme);
        
        // Update icon
        const icon = this.querySelector('i');
        icon.className = 'bx ' + (newTheme === 'dark' ? 'bxs-sun' : 'bxs-moon');
        
        // Save to session via AJAX
        fetch('/Website/api/save-theme.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'theme=' + newTheme
        });
    });
</script>
