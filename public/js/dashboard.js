/**
 * SmartLearn Dashboard JavaScript
 * Integrated Academic System
 * Mahasiswa ⇄ Dosen Realtime
 */

// Prevent multiple execution
if (window._dashboardJsLoaded) {
    // Already loaded, skip
} else {
    window._dashboardJsLoaded = true;

    document.addEventListener('DOMContentLoaded', function () {
        initSidebar();
        initProfileMenu();
        initThemeToggle();
        initNotifications();
        initAIAssistant();
        initModals();
        initLogout();
    });

    // ========== SIDEBAR ==========
    function initSidebar() {
        const sidebar = document.getElementById('sidebar');
        const sidebarToggle = document.getElementById('sidebar-toggle');
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');

        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function () {
                sidebar.classList.toggle('collapsed');
                // Save state
                localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));

                // Rotate icon
                const icon = this.querySelector('i');
                if (sidebar.classList.contains('collapsed')) {
                    icon.className = 'bx bx-chevron-right';
                } else {
                    icon.className = 'bx bx-chevron-left';
                }
            });
        }

        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', function () {
                sidebar.classList.toggle('mobile-active');
            });
        }

        // Restore sidebar state
        if (localStorage.getItem('sidebarCollapsed') === 'true') {
            sidebar?.classList.add('collapsed');
            if (sidebarToggle) {
                sidebarToggle.querySelector('i').className = 'bx bx-chevron-right';
            }
        }

        // Close sidebar on outside click (mobile)
        document.addEventListener('click', function (e) {
            if (window.innerWidth <= 1024 && sidebar && !sidebar.contains(e.target) && !mobileMenuBtn?.contains(e.target)) {
                sidebar.classList.remove('mobile-active');
            }
        });
    }

    // ========== PROFILE MENU ==========
    function initProfileMenu() {
        const profileBox = document.getElementById('profile-box');
        const profileMenu = document.getElementById('profile-menu');

        if (profileBox && profileMenu) {
            profileBox.addEventListener('click', function (e) {
                e.stopPropagation();
                profileMenu.classList.toggle('active');
            });

            document.addEventListener('click', function (e) {
                if (!profileMenu.contains(e.target) && !profileBox.contains(e.target)) {
                    profileMenu.classList.remove('active');
                }
            });
        }

        // Help button in profile menu
        const helpBtn = document.getElementById('helpProfileBtn');
        const helpModal = document.getElementById('help-modal');

        if (helpBtn && helpModal) {
            helpBtn.addEventListener('click', function (e) {
                e.preventDefault();
                profileMenu?.classList.remove('active');
                helpModal.style.display = 'flex';
            });
        }
    }

    // ========== THEME TOGGLE ==========
    function initThemeToggle() {
        const themeToggle = document.getElementById('theme-toggle');

        if (themeToggle) {
            themeToggle.addEventListener('click', function () {
                const body = document.body;
                const isDark = body.classList.contains('dark');
                const newTheme = isDark ? 'light' : 'dark';

                body.classList.toggle('dark');

                // Update icon
                const icon = this.querySelector('i');
                icon.className = newTheme === 'dark' ? 'bx bxs-sun' : 'bx bxs-moon';

                // Save to database
                fetch('api/settings.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'update_theme', theme: newTheme })
                }).catch(err => console.log('Theme sync failed'));

                // Save to localStorage as backup
                localStorage.setItem('theme', newTheme);
            });
        }
    }

    // ========== NOTIFICATIONS ==========
    function initNotifications() {
        const notificationBell = document.getElementById('notification-bell');
        const notificationDropdown = document.getElementById('notification-dropdown');

        if (notificationBell && notificationDropdown) {
            notificationBell.addEventListener('click', function (e) {
                e.stopPropagation();
                notificationDropdown.style.display = notificationDropdown.style.display === 'none' ? 'block' : 'none';

                if (notificationDropdown.style.display === 'block') {
                    loadNotifications();
                }
            });

            document.addEventListener('click', function (e) {
                if (!notificationDropdown.contains(e.target) && !notificationBell.contains(e.target)) {
                    notificationDropdown.style.display = 'none';
                }
            });
        }

        // Mark all as read
        const markAllRead = document.getElementById('markAllRead');
        if (markAllRead) {
            markAllRead.addEventListener('click', function (e) {
                e.preventDefault();
                fetch('api/notifications.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'mark_all_as_read' })
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            document.querySelectorAll('.notif-item.unread').forEach(item => {
                                item.classList.remove('unread');
                            });
                            const badge = document.querySelector('.notification-count');
                            if (badge) badge.style.display = 'none';
                            showToast('Semua notifikasi ditandai dibaca', 'success');
                        }
                    });
            });
        }

        // Realtime notification check
        setInterval(checkNewNotifications, 30000);
    }

    function loadNotifications() {
        const notifList = document.getElementById('notif-list');
        if (!notifList) return;

        notifList.innerHTML = '<div style="text-align:center;padding:20px;color:var(--text-sub)">Memuat...</div>';

        fetch('api/notifications.php?limit=5')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data.length > 0) {
                    notifList.innerHTML = data.data.map(notif => `
                    <div class="notif-item ${notif.is_read == 0 ? 'unread' : ''}" onclick="handleNotifClick(${notif.id}, '${notif.link || ''}')">
                        <h5>${escapeHtml(notif.title)}</h5>
                        <p>${escapeHtml(notif.message)}</p>
                        <span class="time">${formatTimeAgo(notif.created_at)}</span>
                    </div>
                `).join('');
                } else {
                    notifList.innerHTML = '<div style="text-align:center;padding:30px;color:var(--text-sub)">Tidak ada notifikasi</div>';
                }
            })
            .catch(err => {
                notifList.innerHTML = '<div style="text-align:center;padding:20px;color:var(--text-sub)">Gagal memuat</div>';
            });
    }

    function checkNewNotifications() {
        fetch('api/notifications.php?count=true')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const badge = document.querySelector('.notification-count');
                    if (badge) {
                        badge.textContent = data.count;
                        badge.style.display = data.count > 0 ? 'flex' : 'none';
                    }
                }
            })
            .catch(err => console.log('Notification check failed'));
    }

    function handleNotifClick(id, link) {
        // Mark as read
        fetch('api/notifications.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'mark_as_read', id: id })
        }).then(() => {
            if (link) {
                window.location.href = link;
            }
        });
    }

    // ========== AI ASSISTANT ==========
    function initAIAssistant() {
        const aiBtn = document.getElementById('ai-assistant-btn');
        const aiPanel = document.getElementById('ai-assistant');
        const closeAI = document.getElementById('close-ai');
        const aiInput = document.getElementById('aiInput');
        const aiSendBtn = document.getElementById('ai-send-btn');
        const aiVoiceBtn = document.getElementById('ai-voice-btn');
        const aiConversation = document.getElementById('aiConversation');

        if (aiBtn && aiPanel) {
            aiBtn.addEventListener('click', function () {
                aiPanel.classList.add('active');
            });
        }

        if (closeAI) {
            closeAI.addEventListener('click', function () {
                aiPanel.classList.remove('active');
            });
        }

        if (aiSendBtn && aiInput) {
            aiSendBtn.addEventListener('click', sendAIMessage);
            aiInput.addEventListener('keypress', function (e) {
                if (e.key === 'Enter') sendAIMessage();
            });
        }

        function sendAIMessage() {
            const message = aiInput.value.trim();
            if (!message) return;

            // Add user message
            aiConversation.innerHTML += `<div class="ai-message ai-user">${escapeHtml(message)}</div>`;
            aiInput.value = '';

            // Scroll to bottom
            aiConversation.scrollTop = aiConversation.scrollHeight;

            // Simulate AI response (replace with actual AI API later)
            setTimeout(() => {
                const responses = [
                    'Saya sedang memproses permintaan Anda...',
                    'Berdasarkan data Anda, saya sarankan untuk fokus pada tugas yang deadline-nya paling dekat.',
                    'Anda memiliki beberapa materi baru yang belum dipelajari. Ingin saya tunjukkan?',
                    'Progress belajar Anda minggu ini meningkat 15%! Terus semangat! 💪'
                ];
                const response = responses[Math.floor(Math.random() * responses.length)];
                aiConversation.innerHTML += `<div class="ai-message ai-bot">${response}</div>`;
                aiConversation.scrollTop = aiConversation.scrollHeight;
            }, 1000);
        }

        // Voice input (Web Speech API)
        if (aiVoiceBtn && 'webkitSpeechRecognition' in window) {
            const recognition = new webkitSpeechRecognition();
            recognition.lang = 'id-ID';
            recognition.continuous = false;

            aiVoiceBtn.addEventListener('click', function () {
                this.classList.toggle('active');
                if (this.classList.contains('active')) {
                    recognition.start();
                    this.style.background = 'var(--primary)';
                    this.style.color = 'white';
                } else {
                    recognition.stop();
                    this.style.background = '';
                    this.style.color = '';
                }
            });

            recognition.onresult = function (event) {
                const transcript = event.results[0][0].transcript;
                aiInput.value = transcript;
                aiVoiceBtn.classList.remove('active');
                aiVoiceBtn.style.background = '';
                aiVoiceBtn.style.color = '';
            };

            recognition.onerror = function () {
                aiVoiceBtn.classList.remove('active');
                aiVoiceBtn.style.background = '';
                aiVoiceBtn.style.color = '';
            };
        }
    }

    // ========== MODALS ==========
    function initModals() {
        // Close modal on X click
        document.querySelectorAll('.close-modal').forEach(btn => {
            btn.addEventListener('click', function () {
                this.closest('.modal').style.display = 'none';
            });
        });

        // Close modal on outside click
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function (e) {
                if (e.target === this) {
                    this.style.display = 'none';
                }
            });
        });
    }

    // ========== LOGOUT ==========
    function initLogout() {
        const logoutBtn = document.getElementById('logoutBtn');

        if (logoutBtn) {
            logoutBtn.addEventListener('click', function (e) {
                e.preventDefault();

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Keluar?',
                        text: 'Apakah Anda yakin ingin keluar dari sistem?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#e74a3b',
                        cancelButtonColor: '#858796',
                        confirmButtonText: 'Ya, Keluar',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = 'api/logout.php';
                        }
                    });
                } else {
                    if (confirm('Apakah Anda yakin ingin keluar?')) {
                        window.location.href = 'api/logout.php';
                    }
                }
            });
        }
    }

    // ========== TOAST NOTIFICATIONS ==========
    function showToast(message, type = 'info') {
        let container = document.querySelector('.toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'toast-container';
            document.body.appendChild(container);
        }

        const icons = {
            success: 'bx-check-circle',
            error: 'bx-x-circle',
            warning: 'bx-error',
            info: 'bx-info-circle'
        };

        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerHTML = `
        <i class='bx ${icons[type]}'></i>
        <span>${message}</span>
    `;

        container.appendChild(toast);

        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease forwards';
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    }

    // Add slideOut animation
    const style = document.createElement('style');
    style.textContent = `
    @keyframes slideOut {
        to { transform: translateX(100%); opacity: 0; }
    }
`;
    document.head.appendChild(style);

    // ========== MODALS ==========
    function initModals() {
        // Close modals on outside click
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function (e) {
                if (e.target === this) {
                    this.style.display = 'none';
                }
            });
        });

        // Close buttons
        document.querySelectorAll('.close-modal').forEach(btn => {
            btn.addEventListener('click', function () {
                const modal = this.closest('.modal');
                if (modal) modal.style.display = 'none';
            });
        });
    }

    // ========== LOGOUT ==========
    function initLogout() {
        const logoutBtn = document.getElementById('logoutBtn');

        if (logoutBtn) {
            logoutBtn.addEventListener('click', function (e) {
                e.preventDefault();

                // Detect if this is a dosen page
                const isDosenPage = window.location.pathname.includes('-dosen') ||
                    document.querySelector('.sidebar-dosen') !== null ||
                    document.querySelector('[href*="dashboard-dosen"]') !== null;

                // Choose appropriate color based on user type
                const confirmColor = isDosenPage ? '#6f42c1' : '#4e73df';

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Keluar dari SmartLearn?',
                        text: 'Anda yakin ingin logout dari akun ini?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: confirmColor,
                        cancelButtonColor: '#858796',
                        confirmButtonText: 'Ya, Keluar',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Redirect to appropriate logout page
                            if (isDosenPage) {
                                window.location.href = 'logout.php?redirect=login-dosen.php';
                            } else {
                                window.location.href = 'logout.php';
                            }
                        }
                    });
                } else {
                    if (confirm('Anda yakin ingin keluar?')) {
                        if (isDosenPage) {
                            window.location.href = 'logout.php?redirect=login-dosen.php';
                        } else {
                            window.location.href = 'logout.php';
                        }
                    }
                }
            });
        }
    }

    // ========== UTILITY FUNCTIONS ==========
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function formatTimeAgo(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diff = Math.floor((now - date) / 1000);

        if (diff < 60) return 'Baru saja';
        if (diff < 3600) return `${Math.floor(diff / 60)} menit lalu`;
        if (diff < 86400) return `${Math.floor(diff / 3600)} jam lalu`;
        if (diff < 604800) return `${Math.floor(diff / 86400)} hari lalu`;
        return date.toLocaleDateString('id-ID');
    }

    // ========== LOADING OVERLAY ==========
    function showLoading() {
        let overlay = document.querySelector('.loading-overlay');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.className = 'loading-overlay';
            overlay.innerHTML = '<div class="spinner"></div>';
            document.body.appendChild(overlay);
        }
        overlay.style.display = 'flex';
    }

    function hideLoading() {
        const overlay = document.querySelector('.loading-overlay');
        if (overlay) {
            overlay.style.display = 'none';
        }
    }

    // ========== CONFIRM DIALOG ==========
    function confirmAction(title, text, callback) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: title,
                text: text,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#4e73df',
                cancelButtonColor: '#858796',
                confirmButtonText: 'Ya',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed && callback) {
                    callback();
                }
            });
        } else {
            if (confirm(`${title}\n${text}`)) {
                if (callback) callback();
            }
        }
    }

    // ========== VIDEO PROGRESS TRACKING ==========
    function markLessonComplete(lessonId, courseId) {
        fetch('api/course-progress.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'mark_complete',
                lesson_id: lessonId,
                course_id: courseId
            })
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Materi ditandai selesai!', 'success');
                    // Update UI
                    const progressBar = document.querySelector(`[data-course="${courseId}"] .progress-fill`);
                    if (progressBar) {
                        progressBar.style.width = data.progress + '%';
                    }
                    const progressText = document.querySelector(`[data-course="${courseId}"] .progress-text`);
                    if (progressText) {
                        progressText.textContent = data.progress + '% Selesai';
                    }
                }
            })
            .catch(err => showToast('Gagal menyimpan progress', 'error'));
    }

    // Export functions for global use
    window.showToast = showToast;
    window.showLoading = showLoading;
    window.hideLoading = hideLoading;
    window.confirmAction = confirmAction;
    window.markLessonComplete = markLessonComplete;

} // End of guard block