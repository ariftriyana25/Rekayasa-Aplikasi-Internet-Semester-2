// File: website/assets/js/dashboard.js - UPDATED VERSION

// Global variables
let sidebarCollapsed = false;
let profileMenuOpen = false;
let aiAssistantOpen = false;

// Toggle sidebar
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const mainSection = document.querySelector('.main-section');

    sidebarCollapsed = !sidebarCollapsed;
    sidebar.classList.toggle('collapsed');
    document.body.classList.toggle('sidebar-collapsed');

    // Save preference to localStorage
    localStorage.setItem('sidebarCollapsed', sidebarCollapsed);
}

// Toggle mobile menu
function toggleMobileMenu() {
    const sidebar = document.querySelector('.sidebar');
    sidebar.classList.toggle('active');
}

// Toggle profile menu
function toggleProfileMenu() {
    const profileMenu = document.getElementById('profileMenu');
    profileMenuOpen = !profileMenuOpen;
    profileMenu.classList.toggle('active');

    // Close on click outside
    if (profileMenuOpen) {
        document.addEventListener('click', closeProfileMenuOnClickOutside);
    } else {
        document.removeEventListener('click', closeProfileMenuOnClickOutside);
    }
}

function closeProfileMenuOnClickOutside(e) {
    const profileMenu = document.getElementById('profileMenu');
    const profileBox = document.querySelector('.profile-box');

    if (!profileMenu.contains(e.target) && !profileBox.contains(e.target)) {
        profileMenu.classList.remove('active');
        profileMenuOpen = false;
        document.removeEventListener('click', closeProfileMenuOnClickOutside);
    }
}

// Toggle theme
function toggleTheme() {
    const body = document.body;
    const isDark = body.classList.contains('dark');

    if (isDark) {
        body.classList.remove('dark');
        localStorage.setItem('theme', 'light');
    } else {
        body.classList.add('dark');
        localStorage.setItem('theme', 'dark');
    }
}

// Show notifications
function showNotifications() {
    fetch('api/notifications.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const notifications = data.data;
                const modalHTML = `
                    <div class="modal" id="notificationsModal">
                        <div class="modal-content notification-modal">
                            <span class="close-modal" onclick="closeModal('notificationsModal')">&times;</span>
                            <h3><i class='bx bx-bell'></i> Notifikasi</h3>
                            
                            <div class="notification-list">
                                ${notifications.map(notif => `
                                    <div class="notification-item ${notif.is_read ? 'read' : 'unread'}" 
                                         onclick="markNotificationAsRead(${notif.id})">
                                        <i class='bx bx-bell${notif.is_read ? '' : '-ring'}'></i>
                                        <div>
                                            <p>${notif.title}</p>
                                            <p>${notif.message}</p>
                                            <small>${new Date(notif.created_at).toLocaleString('id-ID')}</small>
                                        </div>
                                    </div>
                                `).join('')}
                                
                                ${notifications.length === 0 ? `
                                    <div style="text-align: center; padding: 40px;">
                                        <i class='bx bx-bell-off' style="font-size: 40px; color: var(--text-sub);"></i>
                                        <p>Tidak ada notifikasi</p>
                                    </div>
                                ` : ''}
                            </div>
                            
                            ${notifications.length > 0 ? `
                                <button class="btn-secondary" onclick="markAllNotificationsAsRead()" style="width: 100%; margin-top: 20px;">
                                    Tandai Semua Sudah Dibaca
                                </button>
                            ` : ''}
                        </div>
                    </div>
                `;

                const existingModal = document.getElementById('notificationsModal');
                if (existingModal) existingModal.remove();

                document.body.insertAdjacentHTML('beforeend', modalHTML);
                openModal('notificationsModal');
            }
        });
}

// Mark notification as read
function markNotificationAsRead(notificationId) {
    fetch('api/notifications.php', {
        method: 'POST',
        body: JSON.stringify({ action: 'mark_as_read', id: notificationId }),
        headers: { 'Content-Type': 'application/json' }
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update notification count
                updateNotificationCount();
            }
        });
}

// Mark all notifications as read
function markAllNotificationsAsRead() {
    fetch('api/notifications.php', {
        method: 'POST',
        body: JSON.stringify({ action: 'mark_all_as_read' }),
        headers: { 'Content-Type': 'application/json' }
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                closeModal('notificationsModal');
                updateNotificationCount();
            }
        });
}

// Update notification count
function updateNotificationCount() {
    fetch('api/notifications.php?count=true')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const countElement = document.querySelector('.notification-count');
                if (countElement) {
                    countElement.textContent = data.count;
                    if (data.count == 0) {
                        countElement.style.display = 'none';
                    } else {
                        countElement.style.display = 'flex';
                    }
                }
            }
        });
}

// Toggle AI Assistant
function toggleAIAssistant() {
    const aiPanel = document.getElementById('aiAssistant');
    aiAssistantOpen = !aiAssistantOpen;
    aiPanel.classList.toggle('active');
}

// Ask AI question
function askAI(question) {
    const conversation = document.getElementById('aiConversation');
    const input = document.getElementById('aiInput');

    // Add user message
    const userMessage = document.createElement('div');
    userMessage.className = 'ai-message ai-user';
    userMessage.textContent = question;
    conversation.appendChild(userMessage);

    // Clear input
    input.value = '';

    // Add thinking indicator
    const thinking = document.createElement('div');
    thinking.className = 'ai-message ai-thinking';
    thinking.innerHTML = '<i class="bx bx-loader bx-spin"></i> Memproses pertanyaan...';
    conversation.appendChild(thinking);

    // Scroll to bottom
    conversation.scrollTop = conversation.scrollHeight;

    // Simulate AI response
    setTimeout(() => {
        thinking.remove();

        const aiResponse = document.createElement('div');
        aiResponse.className = 'ai-message ai-bot';

        // Simple AI responses based on question
        let response = '';
        if (question.includes('tugas') || question.includes('submit')) {
            response = 'Untuk submit tugas, klik pada tugas yang ingin dikumpulkan, lalu klik tombol "Kumpulkan Tugas". Upload file atau ketik jawaban Anda di kolom yang tersedia.';
        } else if (question.includes('jadwal') || question.includes('hari ini')) {
            response = 'Jadwal hari ini dapat dilihat di panel sebelah kanan. Untuk melihat jadwal lengkap, klik menu "Jadwal" di sidebar.';
        } else if (question.includes('materi') || question.includes('akses')) {
            response = 'Materi ajar dapat diakses melalui menu "Materi Ajar" di sidebar. Anda juga dapat melihat materi terbaru di dashboard utama.';
        } else if (question.includes('nilai') || question.includes('grade')) {
            response = 'Nilai dapat dilihat di menu "Nilai" di sidebar. Sistem akan menampilkan nilai untuk semua tugas yang telah dinilai.';
        } else {
            response = 'Saya adalah asisten AI untuk platform e-learning. Saya dapat membantu dengan tugas, jadwal, materi, dan pertanyaan lainnya tentang platform ini.';
        }

        aiResponse.textContent = response;
        conversation.appendChild(aiResponse);
        conversation.scrollTop = conversation.scrollHeight;
    }, 1500);
}

// Send AI question from input
function sendAIQuestion() {
    const input = document.getElementById('aiInput');
    const question = input.value.trim();

    if (question) {
        askAI(question);
    }
}

// Enter key support for AI input
document.addEventListener('DOMContentLoaded', function () {
    const aiInput = document.getElementById('aiInput');
    if (aiInput) {
        aiInput.addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                sendAIQuestion();
            }
        });
    }

    // Load saved theme
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme === 'dark') {
        document.body.classList.add('dark');
    }

    // Load saved sidebar state
    const savedSidebarState = localStorage.getItem('sidebarCollapsed');
    if (savedSidebarState === 'true') {
        toggleSidebar();
    }

    // Update notification count on load
    updateNotificationCount();

    // Auto-refresh assignments every 30 seconds
    setInterval(updateAssignments, 30000);
});

// Update assignments dynamically
function updateAssignments() {
    fetch('api/assignments.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.assignments = data.data;
                // Update UI if needed
            }
        });
}

// Navigate function
function navigate(page) {
    switch (page) {
        case 'courses':
            window.location.href = 'courses.php';
            break;
        case 'assignments':
            window.location.href = 'assignments.php';
            break;
        case 'schedule':
            window.location.href = 'schedule.php';
            break;
        case 'grades':
            window.location.href = 'grades.php';
            break;
        case 'progress':
            window.location.href = 'progress.php';
            break;
        case 'materials':
            window.location.href = 'materials.php';
            break;
        case 'library':
            window.location.href = 'library.php';
            break;
        case 'study-groups':
            window.location.href = 'study-groups.php';
            break;
        case 'settings':
            window.location.href = 'settings.php';
            break;
        case 'profile':
            window.location.href = 'profile.php';
            break;
        case 'help':
            window.location.href = 'help.php';
            break;
        default:
            console.log('Navigating to:', page);
    }
}

// Modal functions
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'block';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'none';
    }
}

// Close modals on ESC key
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            if (modal.style.display === 'block') {
                modal.style.display = 'none';
            }
        });
    }
});

// Toast notification
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast ${type}-toast`;
    toast.innerHTML = `
        <i class='bx ${type === 'success' ? 'bx-check-circle' :
            type === 'error' ? 'bx-error-circle' :
                'bx-info-circle'}'></i>
        <span>${message}</span>
    `;

    document.body.appendChild(toast);

    // Remove toast after 3 seconds
    setTimeout(() => {
        toast.remove();
    }, 3000);
}

// Video progress tracking
function updateVideoProgress(lessonId, courseId, duration) {
    fetch('api/course-progress.php', {
        method: 'POST',
        body: JSON.stringify({
            action: 'update_progress',
            lesson_id: lessonId,
            course_id: courseId,
            completed: true,
            watched_duration: duration
        }),
        headers: { 'Content-Type': 'application/json' }
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log('Progress updated');
            }
        });
}

// Logout function for dosen
document.addEventListener('DOMContentLoaded', function () {
    const logoutBtn = document.getElementById('logoutBtn');

    if (logoutBtn) {
        logoutBtn.addEventListener('click', function (e) {
            e.preventDefault();

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Keluar dari SmartLearn?',
                    text: 'Anda yakin ingin logout dari akun ini?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#6f42c1',
                    cancelButtonColor: '#858796',
                    confirmButtonText: 'Ya, Keluar',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'logout.php?redirect=login-dosen.php';
                    }
                });
            } else {
                if (confirm('Anda yakin ingin keluar?')) {
                    window.location.href = 'logout.php?redirect=login-dosen.php';
                }
            }
        });
    }
});