const projectsGrid = document.getElementById('projects-grid');
const uploadModal = document.getElementById('upload-modal');
const detailModal = document.getElementById('detail-modal');
const uploadBtn = document.getElementById('upload-btn');
const searchInput = document.getElementById('search');

// PERBAIKAN: API Base URL yang benar
const API_BASE = window.location.origin + '/Website/config/database3.php';
const API_BASE_IS = window.location.origin + '/Website/config/database4.php';

// Deteksi halaman saat ini (SE atau IS)
const isInformationSystemsPage = window.location.pathname.includes('IS_pages') || 
                                 window.location.pathname.includes('InformationSystems') ||
                                 document.title.includes('Information Systems');

// Gunakan API yang sesuai
const CURRENT_API = isInformationSystemsPage ? API_BASE_IS : API_BASE;
const UPLOAD_FOLDER = isInformationSystemsPage ? 'uploads_is' : 'uploads';

console.log('Halaman saat ini:', isInformationSystemsPage ? 'Information Systems' : 'Software Engineering');
console.log('API Base:', CURRENT_API);

// Custom Alert Styles
function showSuccessAlert(message) {
    Swal.fire({
        icon: 'success',
        title: 'Sukses!',
        text: message,
        background: 'rgba(255, 255, 255, 0.95)',
        backdrop: 'rgba(74, 74, 136, 0.4)',
        confirmButtonColor: 'rgb(74, 74, 136)',
        confirmButtonText: 'OK',
        customClass: {
            popup: 'custom-alert-popup',
            title: 'custom-alert-title',
            confirmButton: 'custom-alert-button'
        }
    });
}

function showErrorAlert(message) {
    Swal.fire({
        icon: 'error',
        title: 'Error!',
        html: message,
        background: 'rgba(255, 255, 255, 0.95)',
        backdrop: 'rgba(244, 67, 54, 0.4)',
        confirmButtonColor: '#f44336',
        confirmButtonText: 'OK',
        customClass: {
            popup: 'custom-alert-popup',
            title: 'custom-alert-title',
            confirmButton: 'custom-alert-button'
        }
    });
}

function showWarningAlert(message) {
    Swal.fire({
        icon: 'warning',
        title: 'Peringatan!',
        text: message,
        background: 'rgba(255, 255, 255, 0.95)',
        backdrop: 'rgba(255, 193, 7, 0.4)',
        confirmButtonColor: '#ff9800',
        confirmButtonText: 'OK',
        customClass: {
            popup: 'custom-alert-popup',
            title: 'custom-alert-title',
            confirmButton: 'custom-alert-button'
        }
    });
}

function getBaseUrl() {
    const path = window.location.pathname;
    if (path.toLowerCase().includes('/website/') || path.includes('/Website/')) {
        return window.location.origin + '/Website/';
    }
    return window.location.origin + '/Website/';
}

function fixImagePath(imagePath) {
    if (!imagePath) {
        return 'https://placehold.co/800x600?text=No+Image+Available';
    }
    
    const baseUrl = getBaseUrl();
    
    // Jika path sudah full URL, return as is
    if (imagePath.startsWith('http://') || imagePath.startsWith('https://')) {
        return imagePath;
    }
    
    // PERBAIKAN: Path untuk config/uploads/ atau config/uploads_is/
    if (imagePath.startsWith('config/')) {
        return baseUrl + imagePath;
    }
    
    // Coba tambahkan config/ jika belum ada
    if (imagePath.startsWith('uploads/') || imagePath.startsWith('uploads_is/')) {
        return baseUrl + 'config/' + imagePath;
    }
    
    // Default: tambahkan base URL
    return baseUrl + imagePath;
}

function fixFilePath(filePath) {
    if (!filePath) {
        return null;
    }
    
    const baseUrl = getBaseUrl();
    
    if (filePath.startsWith('http://') || filePath.startsWith('https://')) {
        return filePath;
    }
    
    // PERBAIKAN: Path untuk config/uploads/ atau config/uploads_is/
    if (filePath.startsWith('config/')) {
        return baseUrl + filePath;
    }
    
    if (filePath.startsWith('uploads/') || filePath.startsWith('uploads_is/')) {
        return baseUrl + 'config/' + filePath;
    }
    
    return baseUrl + filePath;
}

async function checkAPI() {
    try {
        const response = await fetch(CURRENT_API + '?action=getProjects');
        if (response.ok) {
            console.log('API ditemukan di:', CURRENT_API);
            return CURRENT_API;
        }
    } catch (error) {
        console.warn('API tidak ditemukan di:', CURRENT_API);
    }
    
    // Coba alternatif path
    const alternativePaths = [
        window.location.origin + '/website/config/database3.php',
        window.location.origin + '/website/config/database4.php',
        window.location.origin + '/config/database3.php',
        window.location.origin + '/config/database4.php'
    ];
    
    for (const path of alternativePaths) {
        try {
            const response = await fetch(path + '?action=getProjects');
            if (response.ok) {
                console.log('API ditemukan di alternatif:', path);
                return path;
            }
        } catch (e) {
            continue;
        }
    }
    
    return false;
}

let projects = [];
let currentAPI = '';

async function fetchProjects(filter = '') {
    console.log('Memulai fetchProjects...');
    
    if (!currentAPI) {
        currentAPI = await checkAPI();
        if (!currentAPI) {
            showError('File database tidak ditemukan. Pastikan file ada di folder config/');
            return;
        }
    }
    
    try {
        let url = `${currentAPI}?action=getProjects`;
        if (filter) {
            url += `&search=${encodeURIComponent(filter)}`;
        }
        
        console.log('Fetching dari:', url);
        
        const response = await fetch(url);
        console.log('Response status:', response.status);
        
        if (response.status === 404) {
            throw new Error('File API tidak ditemukan (404)');
        }
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        console.log('Data response:', data);
        
        if (data.status === 'success') {
            projects = data.data;
            console.log(`Projects loaded: ${projects.length} item`);
            renderProjects(projects);
        } else if (data.status === 'error' && data.message.includes('tabel')) {
            await createTables();
            await fetchProjects(filter);
        } else {
            console.error('Error dari API:', data.message);
            showError(data.message || 'Gagal memuat projects');
        }
    } catch (error) {
        console.error('Error fetching projects:', error);
        
        let errorMessage = 'Gagal memuat projects. ';
        if (error.message.includes('404')) {
            errorMessage = 'File database tidak ditemukan. Pastikan:';
            showError(errorMessage + '<br>1. File database ada di folder config/<br>2. Apache sedang berjalan<br>3. URL benar: ' + currentAPI);
        } else if (error.message.includes('NetworkError') || error.message.includes('Failed to fetch')) {
            errorMessage += 'Periksa koneksi jaringan atau server Apache.';
            showError(errorMessage);
        } else if (error.message.includes('database')) {
            errorMessage += 'Database belum tersedia.';
            showError(errorMessage);
        } else {
            showError(errorMessage + error.message);
        }
    }
}

async function createTables() {
    console.log('Membuat tabel database...');
    try {
        const response = await fetch(currentAPI + '?action=createTables');
        const data = await response.json();
        if (data.status === 'success') {
            console.log('Tabel berhasil dibuat');
        } else {
            console.error('Gagal membuat tabel:', data.message);
        }
    } catch (error) {
        console.error('Error creating tables:', error);
    }
}

function showError(message) {
    projectsGrid.innerHTML = `
        <div class="error">
            <h3><i class="fas fa-exclamation-triangle"></i> Error</h3>
            <p>${message}</p>
            <button onclick="location.reload()" class="retry-btn">
                <i class="fas fa-redo"></i> Coba Lagi
            </button>
            <button onclick="showSetupGuide()" class="setup-btn">
                <i class="fas fa-cog"></i> Panduan Setup
            </button>
        </div>
    `;
}

function showSetupGuide() {
    detailModal.style.display = 'flex';
    document.getElementById('detail-content').innerHTML = `
        <h2><i class="fas fa-cog"></i> Panduan Setup Database</h2>
        <div class="setup-guide">
            <h3>Langkah-langkah:</h3>
            <ol>
                <li><strong>Pastikan XAMPP/WAMPP berjalan:</strong> Apache dan MySQL harus ON</li>
                <li><strong>Buka phpMyAdmin:</strong> http://localhost/phpmyadmin</li>
                <li><strong>Buat database:</strong>
                    <pre>CREATE DATABASE ${isInformationSystemsPage ? 'devproject_hub_is' : 'devproject_hub'};</pre>
                </li>
                <li><strong>Refresh halaman</strong> atau klik tombol Coba Lagi</li>
            </ol>
            <div class="setup-buttons">
                <button onclick="location.reload()" class="submit-btn">
                    <i class="fas fa-redo"></i> Refresh Halaman
                </button>
                <button onclick="detailModal.style.display='none'" class="reset-btn">
                    <i class="fas fa-times"></i> Tutup
                </button>
            </div>
        </div>
    `;
}

function renderProjects(projectsToRender) {
    projectsGrid.innerHTML = '';
    
    if (!projectsToRender || projectsToRender.length === 0) {
        projectsGrid.innerHTML = `
            <div class="no-projects">
                <i class="fas fa-folder-open" style="font-size: 3rem; margin-bottom: 20px; color: rgb(74, 74, 136);"></i>
                <h3>Belum ada project</h3>
                <p>Jadilah yang pertama mengupload project!</p>
                <button onclick="uploadModal.style.display='flex'" class="submit-btn" style="margin-top: 20px;">
                    <i class="fas fa-upload"></i> Upload Project Pertama
                </button>
            </div>
        `;
        return;
    }
    
    projectsToRender.forEach(project => {
        const card = document.createElement('div');
        card.className = 'project-card';
        
        const imagePath = fixImagePath(project.image_path);
        const creatorAvatar = project.creator_avatar || 
            'https://api.dicebear.com/7.x/avataaars/svg?seed=' + encodeURIComponent(project.creator_name);
        
        card.innerHTML = `
            <img src="${imagePath}" 
                 alt="${project.title}" 
                 class="project-image"
                 onerror="this.onerror=null; this.src='https://placehold.co/400x300?text=Image+Not+Found';">
            <div class="card-body">
                <h3>${project.title}</h3>
                <div class="creator">
                    <img src="${creatorAvatar}" 
                         alt="${project.creator_name}"
                         class="creator-avatar"
                         onerror="this.onerror=null; this.src='https://api.dicebear.com/7.x/avataaars/svg?seed=default';">
                    <div>
                        <strong>${project.creator_name}</strong><br>
                        <small>Creator</small>
                    </div>
                </div>
                <p>${project.description.substring(0, 100)}${project.description.length > 100 ? '...' : ''}</p>
                <div class="tags">
                    ${project.tech_stack.split(',').map(t => `<span class="tag">${t.trim()}</span>`).join('')}
                </div>
                ${project.file_path ? '<div class="file-badge"><i class="fas fa-paperclip"></i> File Tersedia</div>' : ''}
            </div>
        `;
        card.onclick = () => showDetail(project.id);
        projectsGrid.appendChild(card);
    });
}

// Fungsi helper untuk format waktu
function formatTime(seconds) {
    if (isNaN(seconds) || seconds === Infinity) return "0:00";
    
    const mins = Math.floor(seconds / 60);
    const secs = Math.floor(seconds % 60);
    return `${mins}:${secs < 10 ? '0' : ''}${secs}`;
}

// PERBAIKAN: Fungsi untuk menginisialisasi video dengan kontrol lengkap
function initializeVideoPlayer(videoId, containerId) {
    const video = document.getElementById(videoId);
    if (!video) return;
    
    const container = document.getElementById(containerId);
    if (!container) return;
    
    // PERBAIKAN: Setup progress bar untuk skipping video - FIXED
    const progress = container.querySelector('.video-progress');
    if (progress) {
        progress.addEventListener('input', function() {
            if (!isNaN(video.duration)) {
                video.currentTime = (this.value / 100) * video.duration;
            }
        });
        
        video.addEventListener('loadedmetadata', function() {
            progress.max = 100;
        });
        
        video.addEventListener('timeupdate', function() {
            if (!isNaN(video.duration)) {
                const percentage = (video.currentTime / video.duration) * 100;
                progress.value = percentage;
                progress.style.setProperty('--progress-percent', `${percentage}%`);
            }
        });
    }
    
    // PERBAIKAN: Setup volume slider dengan posisi thumb yang benar - FIXED
    const volumeSlider = container.querySelector('.volume-slider');
    if (volumeSlider) {
        volumeSlider.style.setProperty('--volume-percent', `${video.volume * 100}%`);
        
        volumeSlider.addEventListener('input', function() {
            const value = this.value;
            video.volume = value / 100;
            video.muted = (value == 0);
            this.style.setProperty('--volume-percent', `${value}%`);
        });
    }
    
    // PERBAIKAN: Event listeners untuk video - FIXED
    video.addEventListener('loadedmetadata', function() {
        const durationSpan = container.querySelector('.video-duration');
        if (durationSpan) {
            durationSpan.textContent = formatTime(video.duration);
        }
    });
    
    video.addEventListener('timeupdate', function() {
        const currentTimeSpan = container.querySelector('.video-current-time');
        if (currentTimeSpan) {
            currentTimeSpan.textContent = formatTime(video.currentTime);
        }
    });
    
    video.addEventListener('play', function() {
        const playBtn = container.querySelector('.video-control-btn.play-btn');
        if (playBtn) {
            playBtn.innerHTML = '<i class="fas fa-pause"></i>';
            playBtn.title = "Pause";
        }
    });
    
    video.addEventListener('pause', function() {
        const playBtn = container.querySelector('.video-control-btn.play-btn');
        if (playBtn) {
            playBtn.innerHTML = '<i class="fas fa-play"></i>';
            playBtn.title = "Play";
        }
    });
    
    video.addEventListener('volumechange', function() {
        const volumeSlider = container.querySelector('.volume-slider');
        if (volumeSlider) {
            const volumePercent = video.volume * 100;
            volumeSlider.value = volumePercent;
            volumeSlider.style.setProperty('--volume-percent', `${volumePercent}%`);
            
            const muteBtn = container.querySelector('.video-control-btn.mute-btn');
            if (muteBtn) {
                if (video.muted || video.volume === 0) {
                    muteBtn.innerHTML = '<i class="fas fa-volume-mute"></i>';
                    muteBtn.title = "Unmute";
                } else {
                    muteBtn.innerHTML = '<i class="fas fa-volume-up"></i>';
                    muteBtn.title = "Mute";
                }
            }
        }
    });
    
    // PERBAIKAN: Setup fullscreen dengan video controls
    const fullscreenBtn = container.querySelector('.video-control-btn.fullscreen-btn');
    if (fullscreenBtn) {
        fullscreenBtn.addEventListener('click', function() {
            toggleVideoFullscreen(videoId);
        });
    }
    
    // Fullscreen change handler
    document.addEventListener('fullscreenchange', function() {
        const isFullscreen = !!document.fullscreenElement;
        const fullscreenBtn = container.querySelector('.video-control-btn.fullscreen-btn');
        if (fullscreenBtn) {
            if (isFullscreen) {
                fullscreenBtn.innerHTML = '<i class="fas fa-compress"></i>';
                fullscreenBtn.title = "Exit Fullscreen";
            } else {
                fullscreenBtn.innerHTML = '<i class="fas fa-expand"></i>';
                fullscreenBtn.title = "Fullscreen";
            }
        }
    });
}

// PERBAIKAN: Video control functions untuk detail view
function toggleVideoPlay(videoId) {
    const video = document.getElementById(videoId);
    if (!video) return;
    
    if (video.paused) {
        video.play();
    } else {
        video.pause();
    }
}

function seekVideoBackward(videoId) {
    const video = document.getElementById(videoId);
    if (!video) return;
    
    video.currentTime = Math.max(0, video.currentTime - 10);
}

function seekVideoForward(videoId) {
    const video = document.getElementById(videoId);
    if (!video) return;
    
    if (!isNaN(video.duration)) {
        video.currentTime = Math.min(video.duration, video.currentTime + 10);
    }
}

function toggleVideoMute(videoId) {
    const video = document.getElementById(videoId);
    if (!video) return;
    
    video.muted = !video.muted;
}

function toggleVideoFullscreen(videoId) {
    const video = document.getElementById(videoId);
    if (!video) return;
    
    if (!document.fullscreenElement) {
        if (video.requestFullscreen) {
            video.requestFullscreen();
        } else if (video.webkitRequestFullscreen) {
            video.webkitRequestFullscreen();
        } else if (video.msRequestFullscreen) {
            video.msRequestFullscreen();
        }
    } else {
        if (document.exitFullscreen) {
            document.exitFullscreen();
        } else if (document.webkitExitFullscreen) {
            document.webkitExitFullscreen();
        } else if (document.msExitFullscreen) {
            document.msExitFullscreen();
        }
    }
}

// PERBAIKAN: Video control functions untuk mini preview
function toggleVideoPlayMini(videoId) {
    const video = document.getElementById(videoId);
    if (!video) return;
    
    if (video.paused) {
        video.play();
    } else {
        video.pause();
    }
}

function seekVideoBackwardMini(videoId) {
    const video = document.getElementById(videoId);
    if (!video) return;
    
    video.currentTime = Math.max(0, video.currentTime - 10);
}

function seekVideoForwardMini(videoId) {
    const video = document.getElementById(videoId);
    if (!video) return;
    
    if (!isNaN(video.duration)) {
        video.currentTime = Math.min(video.duration, video.currentTime + 10);
    }
}

function toggleVideoMuteMini(videoId) {
    const video = document.getElementById(videoId);
    if (!video) return;
    
    video.muted = !video.muted;
}

function toggleVideoFullscreenMini(videoId) {
    const video = document.getElementById(videoId);
    if (!video) return;
    
    if (!document.fullscreenElement) {
        if (video.requestFullscreen) {
            video.requestFullscreen();
        } else if (video.webkitRequestFullscreen) {
            video.webkitRequestFullscreen();
        }
    } else {
        if (document.exitFullscreen) {
            document.exitFullscreen();
        } else if (document.webkitExitFullscreen) {
            document.webkitExitFullscreen();
        }
    }
}

// Inisialisasi video player untuk mini preview - FIXED
function initializeMiniVideoPlayer(videoId, containerId) {
    const video = document.getElementById(videoId);
    if (!video) return;
    
    const container = document.getElementById(containerId);
    if (!container) return;
    
    // PERBAIKAN: Setup progress bar untuk mini video - FIXED
    const progress = container.querySelector('.video-progress-mini');
    if (progress) {
        progress.addEventListener('input', function() {
            if (!isNaN(video.duration)) {
                video.currentTime = (this.value / 100) * video.duration;
            }
        });
        
        video.addEventListener('timeupdate', function() {
            if (!isNaN(video.duration)) {
                const percentage = (video.currentTime / video.duration) * 100;
                progress.value = percentage;
                progress.style.setProperty('--progress-percent', `${percentage}%`);
            }
        });
    }
    
    video.addEventListener('loadedmetadata', function() {
        const durationSpan = container.querySelector('.video-duration-mini');
        if (durationSpan) {
            durationSpan.textContent = formatTime(video.duration);
        }
    });
    
    video.addEventListener('timeupdate', function() {
        const currentTimeSpan = container.querySelector('.video-current-time-mini');
        if (currentTimeSpan) {
            currentTimeSpan.textContent = formatTime(video.currentTime);
        }
    });
    
    video.addEventListener('play', function() {
        const playBtn = container.querySelector('.video-control-btn-mini.play-btn');
        if (playBtn) {
            playBtn.innerHTML = '<i class="fas fa-pause"></i>';
        }
    });
    
    video.addEventListener('pause', function() {
        const playBtn = container.querySelector('.video-control-btn-mini.play-btn');
        if (playBtn) {
            playBtn.innerHTML = '<i class="fas fa-play"></i>';
        }
    });
    
    video.addEventListener('volumechange', function() {
        const volumeSlider = container.querySelector('.volume-slider-mini');
        if (volumeSlider) {
            const volumePercent = video.volume * 100;
            volumeSlider.value = volumePercent;
            volumeSlider.style.setProperty('--volume-percent', `${volumePercent}%`);
            
            const muteBtn = container.querySelector('.video-control-btn-mini.mute-btn');
            if (muteBtn) {
                muteBtn.innerHTML = video.muted || video.volume === 0 ? 
                    '<i class="fas fa-volume-mute"></i>' : 
                    '<i class="fas fa-volume-up"></i>';
            }
        }
    });
    
    // PERBAIKAN: Setup volume slider - FIXED
    const volumeSlider = container.querySelector('.volume-slider-mini');
    if (volumeSlider) {
        volumeSlider.style.setProperty('--volume-percent', `${video.volume * 100}%`);
        
        volumeSlider.addEventListener('input', function() {
            const value = this.value;
            video.volume = value / 100;
            video.muted = (value == 0);
            this.style.setProperty('--volume-percent', `${value}%`);
        });
    }
}

async function showDetail(projectId) {
    try {
        const response = await fetch(`${currentAPI}?action=getProject&id=${projectId}`);
        const data = await response.json();
        
        if (data.status !== 'success') {
            throw new Error(data.message);
        }
        
        const project = data.data;
        
        detailModal.style.display = 'flex';
        
        const imagePathDetail = fixImagePath(project.image_path);
        const fileDownloadPath = fixFilePath(project.file_path);
        
        const creatorAvatar = project.creator_avatar || 
            'https://api.dicebear.com/7.x/avataaars/svg?seed=' + encodeURIComponent(project.creator_name);
        
        // Deteksi tipe file untuk preview
        let filePreview = '';
        const videoContainerId = `video-container-${projectId}`;
        const videoPlayerId = `video-player-${projectId}`;
        
        if (project.file_path) {
            const fileName = project.file_path.split('/').pop();
            const fileExt = fileName.split('.').pop().toLowerCase();
            const isVideo = ['mp4', 'webm', 'ogg', 'mov', 'avi', 'mkv'].includes(fileExt);
            const isImage = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'].includes(fileExt);
            const isPDF = fileExt === 'pdf';
            
            if (isVideo) {
                filePreview = `
                    <div class="file-download-section">
                        <h4><i class="fas fa-paperclip"></i> File Tambahan - Video</h4>
                        <div class="file-preview-large" id="${videoContainerId}">
                            <div class="video-preview">
                                <video class="video-player" id="${videoPlayerId}" preload="metadata">
                                    <source src="${fileDownloadPath}" type="video/mp4">
                                    Browser Anda tidak mendukung tag video.
                                </video>
                                <div class="video-controls">
                                    <div class="controls-left">
                                        <button class="video-control-btn play-btn" onclick="toggleVideoPlay('${videoPlayerId}')" title="Play/Pause">
                                            <i class="fas fa-play"></i>
                                        </button>
                                        <button class="video-nav-btn" onclick="seekVideoBackward('${videoPlayerId}')" title="Backward 10s">
                                            <i class="fas fa-backward"></i>
                                        </button>
                                        <span class="video-time" style="color: #ffffff; font-weight: bold;">
                                            <span class="video-current-time">0:00</span> / 
                                            <span class="video-duration">0:00</span>
                                        </span>
                                        <button class="video-nav-btn" onclick="seekVideoForward('${videoPlayerId}')" title="Forward 10s">
                                            <i class="fas fa-forward"></i>
                                        </button>
                                        <input type="range" class="video-progress" value="0" min="0" max="100" step="0.1" 
                                               style="--progress-percent: 0%;" title="Drag to skip">
                                    </div>
                                    <div class="controls-right">
                                        <button class="video-control-btn mute-btn" onclick="toggleVideoMute('${videoPlayerId}')" title="Mute/Unmute">
                                            <i class="fas fa-volume-up"></i>
                                        </button>
                                        <input type="range" class="volume-slider" value="100" min="0" max="100" 
                                               style="--volume-percent: 100%;" title="Volume">
                                        <button class="video-control-btn fullscreen-btn" onclick="toggleVideoFullscreen('${videoPlayerId}')" title="Fullscreen">
                                            <i class="fas fa-expand"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="file-actions">
                                <a href="${fileDownloadPath}" download class="download-link-large">
                                    <i class="fas fa-download"></i> Download Video
                                </a>
                                <span class="file-info-badge">
                                    <i class="fas fa-info-circle"></i> ${getFileType(fileExt)}
                                </span>
                            </div>
                        </div>
                    </div>
                `;
            } else if (isImage) {
                filePreview = `
                    <div class="file-download-section">
                        <h4><i class="fas fa-paperclip"></i> File Tambahan - Gambar</h4>
                        <div class="file-preview-large">
                            <div class="image-preview-large">
                                <img src="${fileDownloadPath}" alt="${fileName}" class="preview-image-large"
                                     onclick="openFullScreen('${fileDownloadPath}', '${fileName}')">
                            </div>
                            <div class="file-actions">
                                <a href="${fileDownloadPath}" download class="download-link-large">
                                    <i class="fas fa-download"></i> Download Gambar
                                </a>
                                <span class="file-info-badge">
                                    <i class="fas fa-info-circle"></i> ${getFileType(fileExt)}
                                </span>
                            </div>
                        </div>
                    </div>
                `;
            } else if (isPDF) {
                filePreview = `
                    <div class="file-download-section">
                        <h4><i class="fas fa-paperclip"></i> File Tambahan - PDF</h4>
                        <div class="file-preview-large">
                            <div class="pdf-preview">
                                <embed src="${fileDownloadPath}#toolbar=0&navpanes=0&scrollbar=0" 
                                       type="application/pdf" width="100%" height="400px">
                            </div>
                            <div class="file-actions">
                                <a href="${fileDownloadPath}" download class="download-link-large">
                                    <i class="fas fa-download"></i> Download PDF
                                </a>
                                <span class="file-info-badge">
                                    <i class="fas fa-info-circle"></i> ${getFileType(fileExt)}
                                </span>
                            </div>
                        </div>
                    </div>
                `;
            } else {
                filePreview = `
                    <div class="file-download-section">
                        <h4><i class="fas fa-paperclip"></i> File Tambahan</h4>
                        <div class="file-preview-large">
                            <div class="other-file-preview">
                                <i class="fas fa-file fa-4x" style="color: rgb(74, 74, 136);"></i>
                                <p><strong>${fileName}</strong></p>
                                <p>${getFileType(fileExt)}</p>
                            </div>
                            <div class="file-actions">
                                <a href="${fileDownloadPath}" download class="download-link-large">
                                    <i class="fas fa-download"></i> Download File
                                </a>
                                <span class="file-info-badge">
                                    <i class="fas fa-info-circle"></i> ${getFileType(fileExt)}
                                </span>
                            </div>
                        </div>
                    </div>
                `;
            }
        }
        
        document.getElementById('detail-content').innerHTML = `
            <div class="detail-header">
                <h2>${project.title}</h2>
            </div>
            
            <div class="detail-image-container">
                <img src="${imagePathDetail}" 
                     class="detail-main-image"
                     onclick="openFullScreen('${imagePathDetail}', '${project.title}')"
                     onerror="this.onerror=null; this.src='https://placehold.co/800x600?text=Image+Not+Found';">
                <div class="image-actions">
                    <button class="image-action-btn" onclick="openFullScreen('${imagePathDetail}', '${project.title}')">
                        <i class="fas fa-expand"></i> Fullscreen
                    </button>
                </div>
            </div>
            
            <div class="project-details">
                <h3><i class="fas fa-info-circle"></i> Deskripsi</h3>
                <p class="description-text">${project.description}</p>
                
                <h3><i class="fas fa-tools"></i> Tech Stack</h3>
                <div class="tech-stack-container">
                    ${project.tech_stack.split(',').map(t => `<span class="tech-tag">${t.trim()}</span>`).join(' ')}
                </div>
                
                ${filePreview}
                
                <div class="project-links">
                    <h3><i class="fas fa-link"></i> Links</h3>
                    <div class="links-container">
                        ${project.demo_url ? `
                            <a href="${project.demo_url}" target="_blank" class="project-link-large">
                                <i class="fas fa-external-link-alt"></i> Demo Live
                            </a>
                        ` : ''}
                        <a href="${project.github_url}" target="_blank" class="project-link-large">
                            <i class="fab fa-github"></i> Source Code
                        </a>
                    </div>
                </div>
                
                <div class="creator-detail">
                    <h3><i class="fas fa-user"></i> Creator</h3>
                    <div class="creator-info">
                        <img src="${creatorAvatar}" 
                             alt="${project.creator_name}"
                             class="creator-avatar-large"
                             onerror="this.onerror=null; this.src='https://api.dicebear.com/7.x/avataaars/svg?seed=default';">
                        <div>
                            <h4>${project.creator_name}</h4>
                            <p class="upload-date">
                                <i class="fas fa-calendar-alt"></i> 
                                Diupload: ${new Date(project.created_at).toLocaleDateString('id-ID', {
                                    year: 'numeric',
                                    month: 'long',
                                    day: 'numeric',
                                    hour: '2-digit',
                                    minute: '2-digit'
                                })}
                            </p>
                            ${project.creator_avatar ? `
                                <small><i class="fas fa-image"></i> Avatar tersedia</small>
                            ` : ''}
                        </div>
                    </div>
                </div>
            </div>

            <div class="comments-section">
                <h3><i class="fas fa-comments"></i> Komentar & Feedback (${project.comments ? project.comments.length : 0})</h3>
                <div id="comments-list">
                    ${project.comments && project.comments.length > 0 ? 
                        project.comments.map(c => {
                            const commentAvatar = c.avatar || 
                                'https://api.dicebear.com/7.x/avataaars/svg?seed=' + encodeURIComponent(c.name);
                            return `
                                <div class="comment">
                                    <img src="${commentAvatar}" alt="${c.name}"
                                         class="comment-avatar"
                                         onerror="this.onerror=null; this.src='https://api.dicebear.com/7.x/avataaars/svg?seed=default';">
                                    <div class="comment-content">
                                        <div class="comment-header">
                                            <strong>${c.name}</strong> 
                                            <small>${new Date(c.created_at).toLocaleDateString('id-ID', {
                                                year: 'numeric',
                                                month: 'short',
                                                day: 'numeric',
                                                hour: '2-digit',
                                                minute: '2-digit'
                                            })}</small>
                                        </div>
                                        <p class="comment-text">${c.text}</p>
                                    </div>
                                </div>
                            `;
                        }).join('') : 
                        '<p class="no-comments">Belum ada komentar. Jadilah yang pertama berkomentar!</p>'
                    }
                </div>
                <form id="comment-form">
                    <input type="hidden" id="comment-project-id" value="${project.id}">
                    <div class="comment-form-fields">
                        <div class="form-group">
                            <label for="comment-name"><i class="fas fa-user"></i> Nama</label>
                            <input type="text" id="comment-name" placeholder="Nama Anda" required>
                        </div>
                        <div class="form-group">
                            <label for="comment-avatar"><i class="fas fa-image"></i> Avatar (URL) <small>(opsional)</small></label>
                            <input type="url" id="comment-avatar" placeholder="URL Avatar (opsional)">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="comment-text"><i class="fas fa-comment"></i> Komentar</label>
                        <textarea id="comment-text" rows="3" placeholder="Tulis komentar/feedback..." required></textarea>
                    </div>
                    <button type="submit" class="submit-btn">
                        <i class="fas fa-paper-plane"></i> Kirim Komentar
                    </button>
                </form>
            </div>
        `;

        // Event listener untuk form komentar (DIPERBAIKI TOTAL)
        document.getElementById('comment-form').onsubmit = async (e) => {
            e.preventDefault();
            const name = document.getElementById('comment-name').value.trim();
            const avatar = document.getElementById('comment-avatar').value.trim();
            const text = document.getElementById('comment-text').value.trim();
            const projectId = document.getElementById('comment-project-id').value;

            if (!name || !text) {
                showWarningAlert('Harap isi nama dan komentar!');
                return;
            }

            try {
                const formData = new FormData();
                formData.append('action', 'addComment');
                formData.append('project_id', projectId);
                formData.append('name', name);
                formData.append('text', text);
                if (avatar) {
                    formData.append('avatar', avatar);
                }

                console.log('Mengirim komentar:', { projectId, name, text, avatar });

                const response = await fetch(currentAPI, {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();
                console.log('Result comment:', result);
                
                if (result.status === 'success') {
                    // Reset form dengan aman
                    document.getElementById('comment-name').value = '';
                    document.getElementById('comment-avatar').value = '';
                    document.getElementById('comment-text').value = '';
                    
                    showSuccessAlert('Komentar berhasil dikirim!');
                    setTimeout(() => showDetail(projectId), 1500);
                } else {
                    // Debug info
                    console.error('Error response:', result);
                    showErrorAlert('Error: ' + (result.message || 'Gagal mengirim komentar'));
                }
            } catch (error) {
                console.error('Error posting comment:', error);
                showErrorAlert('Gagal mengirim komentar. Periksa koneksi dan coba lagi.');
            }
        };

        // Inisialisasi video controls jika ada video
        if (project.file_path && project.file_path.match(/\.(mp4|webm|ogg|mov|avi|mkv)$/i)) {
            setTimeout(() => {
                initializeVideoPlayer(videoPlayerId, videoContainerId);
            }, 500);
        }
    } catch (error) {
        console.error('Error fetching project detail:', error);
        detailModal.style.display = 'flex';
        document.getElementById('detail-content').innerHTML = `
            <div class="error">
                <h2><i class="fas fa-exclamation-triangle"></i> Error</h2>
                <p>Gagal memuat detail project: ${error.message}</p>
                <button onclick="detailModal.style.display='none'" class="reset-btn">
                    <i class="fas fa-times"></i> Tutup
                </button>
            </div>
        `;
    }
}

// Preview untuk upload gambar
document.getElementById('image-file').addEventListener('change', function(e) {
    const preview = document.getElementById('image-preview');
    preview.innerHTML = '';
    
    if (this.files && this.files[0]) {
        const file = this.files[0];
        const fileSize = (file.size / (1024 * 1024)).toFixed(2);
        
        if (fileSize > 5) {
            showWarningAlert('Ukuran file gambar terlalu besar! Maksimal 5MB');
            this.value = '';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewContainer = document.createElement('div');
            previewContainer.className = 'image-preview-container';
            
            const img = document.createElement('img');
            img.src = e.target.result;
            img.className = 'upload-preview-image-large';
            img.onclick = () => openFullScreen(e.target.result, file.name);
            previewContainer.appendChild(img);
            
            const info = document.createElement('div');
            info.className = 'file-info-detail';
            info.innerHTML = `
                <div class="file-name-large">${file.name}</div>
                <div class="file-size-large">${fileSize} MB</div>
                <div class="file-dimension">${file.type}</div>
            `;
            previewContainer.appendChild(info);
            
            preview.appendChild(previewContainer);
        }
        reader.readAsDataURL(file);
    }
});

// Preview untuk upload file tambahan
document.getElementById('additional-file').addEventListener('change', function(e) {
    const preview = document.getElementById('file-preview');
    preview.innerHTML = '';
    
    if (this.files && this.files[0]) {
        const file = this.files[0];
        const fileSize = (file.size / (1024 * 1024)).toFixed(2);
        
        if (fileSize > 50) {
            showErrorAlert('Ukuran file terlalu besar! Maksimal 50MB');
            this.value = '';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewContainer = document.createElement('div');
            previewContainer.className = 'additional-file-preview';
            
            // Tentukan icon berdasarkan tipe file
            let icon = 'fas fa-file';
            let previewContent = '';
            const uniqueId = 'preview-' + Date.now();
            const miniVideoContainerId = `mini-video-container-${uniqueId}`;
            const miniVideoPlayerId = `mini-video-player-${uniqueId}`;
            
            if (file.type.includes('pdf')) {
                icon = 'fas fa-file-pdf';
                previewContent = `
                    <div class="pdf-preview-mini">
                        <i class="fas fa-file-pdf fa-3x"></i>
                        <p>PDF Document</p>
                    </div>
                `;
            } else if (file.type.includes('image')) {
                icon = 'fas fa-file-image';
                previewContent = `
                    <img src="${e.target.result}" 
                         class="file-image-preview" 
                         alt="${file.name}"
                         onclick="openFullScreen('${e.target.result}', '${file.name}')">
                `;
            } else if (file.type.includes('video')) {
                icon = 'fas fa-file-video';
                previewContent = `
                    <div class="video-preview-mini" id="${miniVideoContainerId}">
                        <video class="video-player-mini" id="${miniVideoPlayerId}" preload="metadata">
                            <source src="${e.target.result}" type="${file.type}">
                            Browser Anda tidak mendukung tag video.
                        </video>
                        <div class="video-controls-mini">
                            <div class="controls-left-mini">
                                <button class="video-control-btn-mini play-btn" 
                                        onclick="toggleVideoPlayMini('${miniVideoPlayerId}')">
                                    <i class="fas fa-play"></i>
                                </button>
                                <button class="video-nav-btn-mini" onclick="seekVideoBackwardMini('${miniVideoPlayerId}')">
                                    <i class="fas fa-backward"></i>
                                </button>
                                <span class="video-time-mini">
                                    <span class="video-current-time-mini">0:00</span> / 
                                    <span class="video-duration-mini">0:00</span>
                                </span>
                                <button class="video-nav-btn-mini" onclick="seekVideoForwardMini('${miniVideoPlayerId}')">
                                    <i class="fas fa-forward"></i>
                                </button>
                                <input type="range" class="video-progress-mini" value="0" min="0" max="100" step="0.1" 
                                       style="--progress-percent: 0%;" title="Drag to skip">
                            </div>
                            <div class="controls-right-mini">
                                <button class="video-control-btn-mini mute-btn" 
                                        onclick="toggleVideoMuteMini('${miniVideoPlayerId}')">
                                    <i class="fas fa-volume-up"></i>
                                </button>
                                <input type="range" class="volume-slider-mini" value="100" min="0" max="100" 
                                       style="--volume-percent: 100%;" title="Volume">
                                <button class="video-control-btn-mini fullscreen-btn" 
                                        onclick="toggleVideoFullscreenMini('${miniVideoPlayerId}')">
                                    <i class="fas fa-expand"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            } else if (file.type.includes('zip') || file.name.endsWith('.zip') || file.name.endsWith('.rar')) {
                icon = 'fas fa-file-archive';
                previewContent = `
                    <div class="archive-preview">
                        <i class="fas fa-file-archive fa-3x"></i>
                        <p>Archive File</p>
                    </div>
                `;
            } else if (file.type.includes('word') || file.type.includes('document')) {
                icon = 'fas fa-file-word';
                previewContent = `
                    <div class="word-preview">
                        <i class="fas fa-file-word fa-3x"></i>
                        <p>Word Document</p>
                    </div>
                `;
            } else if (file.type.includes('powerpoint') || file.type.includes('presentation')) {
                icon = 'fas fa-file-powerpoint';
                previewContent = `
                    <div class="ppt-preview">
                        <i class="fas fa-file-powerpoint fa-3x"></i>
                        <p>PowerPoint Presentation</p>
                    </div>
                `;
            } else {
                previewContent = `
                    <div class="generic-preview">
                        <i class="fas fa-file fa-3x"></i>
                        <p>${file.name.split('.').pop().toUpperCase()} File</p>
                    </div>
                `;
            }
            
            previewContainer.innerHTML = `
                <div class="file-preview-header">
                    <i class="${icon}"></i>
                    <div class="file-info-large">
                        <div class="file-name-large">${file.name}</div>
                        <div class="file-size-large">${fileSize} MB</div>
                        <div class="file-type">${file.type}</div>
                    </div>
                </div>
                <div class="file-preview-content">
                    ${previewContent}
                </div>
                <div class="file-preview-actions">
                    <button class="preview-action-btn" onclick="removeFilePreview(this)">
                        <i class="fas fa-times"></i> Hapus
                    </button>
                </div>
            `;
            
            preview.appendChild(previewContainer);
            
            // Inisialisasi video mini jika ada
            if (file.type.includes('video')) {
                setTimeout(() => {
                    initializeMiniVideoPlayer(miniVideoPlayerId, miniVideoContainerId);
                }, 300);
            }
        };
        
        reader.readAsDataURL(file);
    }
});

// Event listener untuk upload form
document.getElementById('upload-form').onsubmit = async (e) => {
    e.preventDefault();
    
    const title = document.getElementById('title').value.trim();
    const desc = document.getElementById('desc').value.trim();
    const github = document.getElementById('github').value.trim();
    const tech = document.getElementById('tech').value.trim();
    const creatorName = document.getElementById('creator-name').value.trim();
    const imageFile = document.getElementById('image-file').files[0];
    
    if (!title || !desc || !github || !tech || !creatorName) {
        showWarningAlert('Harap lengkapi semua field yang wajib diisi!');
        return;
    }
    
    if (!imageFile) {
        showWarningAlert('Harap pilih gambar utama untuk project!');
        return;
    }
    
    const formData = new FormData(e.target);
    formData.append('action', 'uploadProject');
    
    const submitBtn = e.target.querySelector('.submit-btn');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengupload...';
    submitBtn.disabled = true;
    
    try {
        const response = await fetch(currentAPI, {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.status === 'success') {
            showSuccessAlert('✅ Project berhasil diupload!');
            uploadModal.style.display = 'none';
            e.target.reset();
            document.getElementById('image-preview').innerHTML = '';
            document.getElementById('file-preview').innerHTML = '';
            await fetchProjects();
        } else {
            showErrorAlert('❌ ' + result.message);
        }
    } catch (error) {
        console.error('Upload error:', error);
        showErrorAlert('❌ Gagal upload project. Periksa koneksi dan coba lagi.');
    } finally {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    }
};

// FUNGSI BANTU UNTUK VIDEO CONTROLS
function getFileType(ext) {
    const types = {
        'mp4': 'Video MP4', 'webm': 'Video WebM', 'ogg': 'Video OGG',
        'pdf': 'PDF Document', 'doc': 'Word Document', 'docx': 'Word Document',
        'ppt': 'PowerPoint', 'pptx': 'PowerPoint',
        'jpg': 'Image JPEG', 'jpeg': 'Image JPEG', 'png': 'Image PNG',
        'gif': 'Image GIF', 'zip': 'Archive ZIP', 'rar': 'Archive RAR'
    };
    return types[ext] || ext.toUpperCase() + ' File';
}

// FULLSCREEN IMAGE FUNCTION (DIPERBAIKI TOTAL)
function openFullScreen(imageSrc, imageAlt = 'Image') {
    console.log('Opening fullscreen:', imageSrc);
    
    if (!imageSrc) {
        console.error('Image src tidak ditemukan');
        return;
    }
    
    // Tutup fullscreen yang sudah ada
    closeFullScreen();
    
    const fullscreen = document.createElement('div');
    fullscreen.className = 'fullscreen-overlay';
    fullscreen.id = 'fullscreen-overlay';
    fullscreen.innerHTML = `
        <div class="fullscreen-content">
            <button class="close-fullscreen" onclick="closeFullScreen()">
                <i class="fas fa-times"></i>
            </button>
            <img src="${imageSrc}" class="fullscreen-image" alt="${imageAlt}" id="fullscreen-image">
            <div class="fullscreen-info">
                ${imageAlt}
                <div class="zoom-controls">
                    <button class="zoom-btn" onclick="zoomImage(1.2)">
                        <i class="fas fa-search-plus"></i>
                    </button>
                    <button class="zoom-btn" onclick="zoomImage(1)">
                        <i class="fas fa-search"></i>
                    </button>
                    <button class="zoom-btn" onclick="zoomImage(0.8)">
                        <i class="fas fa-search-minus"></i>
                    </button>
                </div>
            </div>
        </div>
    `;
    document.body.appendChild(fullscreen);
    
    // Inisialisasi zoom
    const fullscreenImage = document.getElementById('fullscreen-image');
    let currentZoom = 1;
    
    // Tambahkan event untuk close dengan ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeFullScreen();
        }
    });
    
    // Tambahkan event untuk zoom dengan mouse wheel
    if (fullscreenImage) {
        fullscreenImage.addEventListener('wheel', function(e) {
            e.preventDefault();
            if (e.deltaY < 0) {
                // Scroll up - zoom in
                currentZoom = Math.min(3, currentZoom * 1.1);
            } else {
                // Scroll down - zoom out
                currentZoom = Math.max(0.5, currentZoom * 0.9);
            }
            this.style.transform = `scale(${currentZoom})`;
        });
    }
}

function zoomImage(scale) {
    const fullscreenImage = document.getElementById('fullscreen-image');
    if (fullscreenImage) {
        fullscreenImage.style.transform = `scale(${scale})`;
    }
}

function closeFullScreen() {
    const fullscreen = document.getElementById('fullscreen-overlay');
    if (fullscreen) {
        fullscreen.remove();
    }
}

function removeFilePreview(btn) {
    const preview = btn.closest('.additional-file-preview');
    if (preview) {
        preview.remove();
    }
    document.getElementById('additional-file').value = '';
}

// Event listeners lainnya
if (uploadBtn) {
    uploadBtn.onclick = () => {
        uploadModal.style.display = 'flex';
    };
}

document.querySelectorAll('.close').forEach(btn => {
    btn.onclick = () => {
        document.querySelector(`#${btn.dataset.modal}`).style.display = 'none';
    };
});

if (searchInput) {
    searchInput.addEventListener('input', (e) => {
        const filter = e.target.value.toLowerCase();
        if (filter.trim() === '') {
            renderProjects(projects);
        } else {
            const filtered = projects.filter(p => 
                p.title.toLowerCase().includes(filter) ||
                p.description.toLowerCase().includes(filter) ||
                p.tech_stack.toLowerCase().includes(filter) ||
                p.creator_name.toLowerCase().includes(filter)
            );
            renderProjects(filtered);
        }
    });
}

window.onclick = (e) => {
    if (e.target.classList.contains('modal')) {
        e.target.style.display = 'none';
    }
};

// Reset form button
document.querySelector('.reset-btn')?.addEventListener('click', function(e) {
    if (e.target.type === 'reset') {
        document.getElementById('image-preview').innerHTML = '';
        document.getElementById('file-preview').innerHTML = '';
    }
});

// Inisialisasi saat halaman dimuat
document.addEventListener('DOMContentLoaded', () => {
    console.log('Halaman dimuat, memulai fetch projects...');
    console.log('Base URL:', getBaseUrl());
    console.log('API Base:', CURRENT_API);
    fetchProjects();
});