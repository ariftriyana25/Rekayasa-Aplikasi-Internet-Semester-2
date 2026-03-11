<!-- HEADER / NAVBAR -->
<?php
// Check admin settings for global feature toggles
if (!function_exists('getAdminSettings')) {
    require_once ROOT_PATH . 'includes/admin-settings-helper.php';
    require_once ROOT_PATH . 'config/database2.php';
    $navDb = new Database2();
    $navConn = $navDb->getConnection();
    $navAdminSettings = getAdminSettings($navConn);
} else {
    $navAdminSettings = isset($admin_settings) ? $admin_settings : ['ai_global_enabled' => '1', 'email_notifications' => '1'];
}
$ai_globally_on = ($navAdminSettings['ai_global_enabled'] ?? '1') === '1';
$push_notifications_enabled = ($settings['push_notifications'] ?? 1);
?>
<header>
    <div class="header-left">
        <button class="mobile-menu-btn" id="mobile-menu-btn">
            <i class='bx bx-menu'></i>
        </button>
        <div>
            <h2><?php echo isset($page_title) ? $page_title : 'Dashboard'; ?></h2>
            <p>Selamat datang, <?php echo htmlspecialchars($user_name ?? 'User'); ?>!</p>
        </div>
    </div>
    
    <div class="header-right">
        <!-- AI Assistant Button - Show only if user enabled AND admin enabled -->
        <?php if (isset($ai_enabled) && $ai_enabled && $ai_globally_on): ?>
        <div class="ai-assistant-btn" id="ai-assistant-btn" title="AI Assistant">
            <i class='bx bx-brain'></i>
            <div class="ai-pulse"></div>
        </div>
        <?php endif; ?>
        
        <!-- Notification Bell - Show only if push notifications enabled -->
        <?php if ($push_notifications_enabled): ?>
        <div class="notification-bell" id="notification-bell" title="Notifikasi">
            <i class='bx bx-bell'></i>
            <?php if (isset($notification_count) && $notification_count > 0): ?>
            <span class="notification-count"><?php echo $notification_count; ?></span>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="notification-bell disabled" title="Notifikasi dinonaktifkan" style="opacity:0.5;cursor:not-allowed;">
            <i class='bx bx-bell-off'></i>
        </div>
        <?php endif; ?>
        
        <!-- Theme Toggle -->
        <div class="theme-toggle" id="theme-toggle" title="Ganti Tema">
            <i class='bx <?php echo (isset($theme) && $theme === 'dark') ? 'bxs-sun' : 'bxs-moon'; ?>'></i>
        </div>
        
        <!-- Profile Box -->
        <div class="profile-box" id="profile-box">
            <img src="<?php echo $user_avatar ?? 'https://ui-avatars.com/api/?name='.urlencode($user_name ?? 'User').'&background=808080&color=fff'; ?>" alt="Profile" class="profile-avatar">
        </div>
    </div>
</header>

<!-- PROFILE POPUP MENU -->
<div class="profile-menu" id="profile-menu">
    <div class="profile-info">
        <img src="<?php echo $user_avatar ?? 'https://ui-avatars.com/api/?name='.urlencode($user_name ?? 'User').'&background=808080&color=fff'; ?>" alt="Profile">
        <div>
            <h4><?php echo htmlspecialchars($user_name ?? 'User'); ?></h4>
            <p><?php echo isset($role) && $role === 'dosen' ? 'Dosen' : 'Mahasiswa'; ?></p>
        </div>
    </div>
    <div class="menu-items">
        <a href="<?php echo isset($role) && $role === 'dosen' ? 'profile-dosen.php' : 'profile.php'; ?>">
            <i class='bx bxs-user'></i> Profil
        </a>
        <a href="<?php echo isset($role) && $role === 'dosen' ? 'settings-dosen.php' : 'settings.php'; ?>">
            <i class='bx bxs-cog'></i> Pengaturan
        </a>
        <a href="#" id="helpProfileBtn">
            <i class='bx bxs-help-circle'></i> Bantuan & Dukungan
        </a>
        <a href="#" id="logoutBtn" class="logout-link">
            <i class='bx bx-log-out'></i> Keluar
        </a>
    </div>
</div>

<!-- HELP MODAL -->
<div class="modal" id="help-modal">
    <div class="modal-content custom-help-modal">
        <span class="close-modal">&times;</span>
        <div style="text-align: center; margin-bottom: 20px;">
            <img src="/Website/public/images/UCIC L.png" alt="UCIC Logo" style="height: 60px; margin-bottom: 15px;">
            <h2>Pusat Bantuan & Dukungan</h2>
            <p style="color: var(--text-sub);">SmartLearn - Sistem Akademik Terintegrasi</p>
        </div>
        
        <div class="help-info-box">
            <h4><i class='bx bxs-info-circle'></i> Tentang SmartLearn</h4>
            <p>SmartLearn adalah platform e-learning terintegrasi yang menghubungkan mahasiswa dan dosen secara real-time. Sistem ini mendukung pembelajaran digital dengan fitur lengkap untuk manajemen kursus, tugas, nilai, dan komunikasi.</p>
        </div>

        <div class="contact-info-box" style="margin-top: 15px;">
            <h4><i class='bx bxs-contact'></i> Hubungi Admin</h4>
            <ul style="list-style: none; padding: 0;">
                <li style="padding: 10px 0; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border);">
                    <i class='bx bxs-envelope' style="color: var(--primary); font-size: 20px;"></i>
                    <a href="mailto:hairift@gmail.com" style="color: var(--text-main); text-decoration: none;">hairift@gmail.com</a>
                </li>
                <li style="padding: 10px 0; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border);">
                    <i class='bx bxs-phone' style="color: var(--primary); font-size: 20px;"></i>
                    <a href="tel:+6289694840943" style="color: var(--text-main); text-decoration: none;">+62 896-9484-0943</a>
                </li>
                <li style="padding: 10px 0; display: flex; align-items: center; gap: 10px;">
                    <i class='bx bxs-map' style="color: var(--primary); font-size: 20px;"></i>
                    <span>Jl. Kesambi No.202, Cirebon</span>
                </li>
            </ul>
        </div>
        
        <div style="margin-top: 20px; text-align: center;">
            <button class="btn-primary" onclick="document.getElementById('help-modal').style.display='none'">
                <i class='bx bx-x'></i> Tutup
            </button>
        </div>
    </div>
</div>

<!-- AI ASSISTANT PANEL -->
<div class="ai-panel" id="ai-assistant">
    <div class="ai-panel-header">
        <div>
            <i class='bx bx-brain'></i>
            <span>Fira AI Assistant</span>
        </div>
        <button class="close-ai" id="close-ai">&times;</button>
    </div>
    <div class="ai-panel-body">
        <div class="ai-chat-area" id="aiConversation">
            <div class="ai-message ai-bot">
                Halo! Saya Fira, asisten AI SmartLearn. 👋<br><br>
                Ada yang bisa saya bantu hari ini? Coba tanyakan tentang:
                <ul style="margin-top: 10px; padding-left: 20px;">
                    <li>📚 Tugas yang harus dikerjakan</li>
                    <li>📅 Jadwal kuliah hari ini</li>
                    <li>📊 Nilai dan progress belajar</li>
                    <li>📖 Materi pembelajaran</li>
                </ul>
            </div>
        </div>
    </div>
    <div class="ai-panel-footer">
        <div class="ai-voice-btn" id="ai-voice-btn" title="Voice Input">
            <i class='bx bx-microphone'></i>
        </div>
        <input type="text" id="aiInput" placeholder="Ketik pesan atau klik mic..." class="ai-input">
        <button class="ai-send-btn" id="ai-send-btn">
            <i class='bx bx-send'></i>
        </button>
    </div>
</div>

<!-- Notification Dropdown -->
<div class="notification-dropdown" id="notification-dropdown" style="display: none;">
    <div class="notif-header">
        <h4>Notifikasi</h4>
        <a href="#" id="markAllRead">Tandai Semua Dibaca</a>
    </div>
    <div class="notif-list" id="notif-list">
        <!-- Notifications will be loaded here -->
    </div>
    <div class="notif-footer">
        <a href="/Website/notifications">Lihat Semua Notifikasi</a>
    </div>
</div>

<style>
    .notification-dropdown {
        position: fixed;
        top: 70px;
        right: 100px;
        width: 350px;
        max-height: 400px;
        background: var(--bg-card);
        border-radius: 15px;
        border: 1px solid var(--border);
        box-shadow: 0 10px 40px rgba(0,0,0,0.15);
        z-index: 1001;
        overflow: hidden;
    }
    
    .notif-header {
        padding: 15px 20px;
        border-bottom: 1px solid var(--border);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .notif-header h4 {
        margin: 0;
        font-size: 16px;
    }
    
    .notif-header a {
        font-size: 12px;
        color: var(--primary);
        text-decoration: none;
    }
    
    .notif-list {
        max-height: 300px;
        overflow-y: auto;
    }
    
    .notif-item {
        padding: 15px 20px;
        border-bottom: 1px solid var(--border);
        cursor: pointer;
        transition: 0.3s;
    }
    
    .notif-item:hover {
        background: var(--bg-body);
    }
    
    .notif-item.unread {
        background: rgba(78, 115, 223, 0.05);
        border-left: 3px solid var(--primary);
    }
    
    .notif-item h5 {
        font-size: 14px;
        margin-bottom: 5px;
    }
    
    .notif-item p {
        font-size: 12px;
        color: var(--text-sub);
        margin-bottom: 5px;
    }
    
    .notif-item .time {
        font-size: 11px;
        color: var(--text-sub);
    }
    
    .notif-footer {
        padding: 15px 20px;
        text-align: center;
        border-top: 1px solid var(--border);
    }
    
    .notif-footer a {
        color: var(--primary);
        text-decoration: none;
        font-size: 13px;
        font-weight: 500;
    }
    
    .help-info-box, .contact-info-box {
        background: var(--bg-body);
        padding: 15px;
        border-radius: 12px;
    }
    
    .help-info-box h4, .contact-info-box h4 {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 10px;
        color: var(--primary);
    }
    
    .logout-link {
        color: #e74a3b !important;
    }
    
    .logout-link:hover {
        background: rgba(231, 74, 59, 0.1) !important;
    }
</style>

<script src="/Website/public/js/ai-dashboard.js"></script>
