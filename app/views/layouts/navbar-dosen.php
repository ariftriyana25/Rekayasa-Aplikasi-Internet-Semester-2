<!-- HEADER DOSEN -->
<?php
// Check admin settings for global feature toggles
if (!function_exists('getAdminSettings')) {
    require_once ROOT_PATH . 'includes/admin-settings-helper.php';
    require_once ROOT_PATH . 'config/database2.php';
    $navDb = new Database2();
    $navConn = $navDb->getConnection();
    $navAdminSettings = getAdminSettings($navConn);
} else {
    $navAdminSettings = isset($admin_settings) ? $admin_settings : ['ai_global_enabled' => '1'];
}
$ai_globally_on = ($navAdminSettings['ai_global_enabled'] ?? '1') === '1';
$push_enabled = ($settings['push_notifications'] ?? 1);
?>
<header>
    <div class="header-left">
        <button class="mobile-menu-btn" id="mobile-menu-btn">
            <i class='bx bx-menu'></i>
        </button>
        <div>
            <h2><?php echo isset($page_title) ? $page_title : 'Dashboard Dosen'; ?></h2>
            <p>Selamat mengajar, <?php echo htmlspecialchars($user_name ?? 'Dosen'); ?>!</p>
        </div>
    </div>
    
    <div class="header-right">
        <!-- AI Assistant Button - Show only if user enabled AND admin enabled -->
        <?php if (isset($ai_enabled) && $ai_enabled && $ai_globally_on): ?>
        <div class="ai-assistant-btn" id="ai-assistant-btn">
            <i class='bx bx-brain'></i>
            <div class="ai-pulse"></div>
        </div>
        <?php endif; ?>
        
        <!-- Notification Bell - Show only if push notifications enabled -->
        <?php if ($push_enabled): ?>
        <div class="notification-bell" id="notification-bell">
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
        
        <!-- Profile Box - SAMA dengan dashboard-dosen.php -->
        <div class="profile-box" id="profile-box">
            <img src="<?php echo $user_avatar ?? 'https://ui-avatars.com/api/?name='.urlencode($user_name ?? 'Dosen').'&size=200&background=6f42c1&color=fff'; ?>" alt="Profile" class="profile-avatar">
        </div>
    </div>
</header>

<!-- PROFILE MENU - Link ke versi dosen -->
<div class="profile-menu" id="profile-menu">
    <div class="profile-info">
        <img src="<?php echo $user_avatar ?? 'https://ui-avatars.com/api/?name='.urlencode($user_name ?? 'Dosen').'&size=200&background=6f42c1&color=fff'; ?>" alt="Profile">
        <div>
            <h4><?php echo htmlspecialchars($user_name ?? 'Dosen'); ?></h4>
            <p>Dosen Pengajar</p>
        </div>
    </div>
    <div class="menu-items">
        <a href="/Website/profile-dosen"><i class='bx bxs-user'></i> Profil Dosen</a>
        <a href="/Website/settings-dosen"><i class='bx bxs-cog'></i> Pengaturan</a>
        <a href="#" id="helpProfileBtn"><i class='bx bxs-help-circle'></i> Bantuan & Dukungan</a>
        <a href="#" id="logoutBtn" class="logout-link"><i class='bx bx-log-out'></i> Keluar</a>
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
        <a href="/Website/notifications-dosen">Lihat Semua Notifikasi</a>
    </div>
</div>

<!-- Help Modal -->
<div class="modal" id="help-modal">
    <div class="modal-content custom-help-modal">
        <span class="close-modal">&times;</span>
        <div style="text-align: center; margin-bottom: 20px;">
            <img src="/Website/public/images/UCIC L.png" alt="UCIC Logo" style="height: 60px; margin-bottom: 15px;">
            <h2>Pusat Bantuan Dosen</h2>
        </div>
        <div class="help-info-box" style="background: var(--bg-body); padding: 15px; border-radius: 12px; margin-bottom: 15px;">
            <h4 style="color: var(--primary); margin-bottom: 10px;"><i class='bx bxs-info-circle'></i> Tentang Dashboard Dosen</h4>
            <p style="font-size: 14px;">Dashboard ini dirancang khusus untuk memfasilitasi kegiatan pengajaran Anda. Fitur utama meliputi pengelolaan kursus, tugas, materi, dan penilaian mahasiswa.</p>
        </div>
        <div class="contact-info-box" style="background: var(--bg-body); padding: 15px; border-radius: 12px;">
            <h4 style="color: var(--primary); margin-bottom: 10px;"><i class='bx bxs-phone'></i> Kontak Support</h4>
            <p style="font-size: 14px;">Email: support@ucic.ac.id</p>
            <p style="font-size: 14px;">WhatsApp: +62 812-3456-7890</p>
        </div>
    </div>
</div>

<!-- Logout Modal -->
<div class="modal" id="logout-modal">
    <div class="modal-content custom-alert-modal">
        <span class="close-modal">&times;</span>
        <h3><i class='bx bx-log-out'></i> Konfirmasi Keluar</h3>
        <p>Apakah Anda yakin ingin keluar dari sistem?</p>
        <div style="display: flex; gap: 10px; justify-content: center; margin-top: 20px;">
            <button class="btn-secondary" id="cancel-logout">Batal</button>
            <button class="btn-danger" id="confirm-logout">Ya, Keluar</button>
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
                    <li>📚 Manajemen kursus</li>
                    <li>📅 Jadwal mengajar</li>
                    <li>📊 Penilaian mahasiswa</li>
                    <li>📖 Materi ajar</li>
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
    
    .notif-list, .notif-body {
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
        background: rgba(111, 66, 193, 0.05);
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
    
    .logout-link { color: #e74a3b !important; }
    .logout-link:hover { background: rgba(231, 74, 59, 0.1) !important; }
</style>

<script src="/Website/public/js/ai-dashboard.js"></script>
