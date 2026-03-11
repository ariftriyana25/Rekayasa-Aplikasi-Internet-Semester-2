// ========== COURSE DETAIL MODULE ==========
// File: assets/js/course-detail.js - UPDATED VERSION

// Video data untuk SEMUA KURSUS dengan realtime progress tracking
const courseVideos = {
    1: { // HTML5 Mastery (15 lessons)
        title: 'HTML5 Mastery',
        instructor: 'Bambang Sugiarto',
        videos: [
            { id: 1, title: 'Pengenalan HTML5', duration: '15:30', youtube_id: 'qz0aGYrrlhU', completed: false },
            { id: 2, title: 'Struktur Dokumen HTML5', duration: '18:45', youtube_id: 'qz0aGYrrlhU', completed: false },
            { id: 3, title: 'Semantic Elements', duration: '22:10', youtube_id: 'qz0aGYrrlhU', completed: false },
            { id: 4, title: 'Form dan Validasi', duration: '25:20', youtube_id: 'qz0aGYrrlhU', completed: false },
            { id: 5, title: 'Audio dan Video', duration: '20:15', youtube_id: 'qz0aGYrrlhU', completed: false },
            { id: 6, title: 'Canvas dan SVG', duration: '28:30', youtube_id: 'qz0aGYrrlhU', completed: false },
            { id: 7, title: 'Web Storage', duration: '16:45', youtube_id: 'qz0aGYrrlhU', completed: false },
            { id: 8, title: 'Geolocation API', duration: '19:20', youtube_id: 'qz0aGYrrlhU', completed: false },
            { id: 9, title: 'Drag and Drop', duration: '22:50', youtube_id: 'qz0aGYrrlhU', completed: false },
            { id: 10, title: 'Web Workers', duration: '24:15', youtube_id: 'qz0aGYrrlhU', completed: false },
            { id: 11, title: 'Responsive Design', duration: '26:40', youtube_id: 'qz0aGYrrlhU', completed: false },
            { id: 12, title: 'SEO untuk HTML5', duration: '21:25', youtube_id: 'qz0aGYrrlhU', completed: false },
            { id: 13, title: 'Accessibility', duration: '23:50', youtube_id: 'qz0aGYrrlhU', completed: false },
            { id: 14, title: 'Best Practices', duration: '25:15', youtube_id: 'qz0aGYrrlhU', completed: false },
            { id: 15, title: 'Proyek Akhir', duration: '30:00', youtube_id: 'qz0aGYrrlhU', completed: false }
        ],
        totalLessons: 15
    },
    // ... (data kursus lainnya tetap sama)
};

// Load course progress from API
async function loadCourseProgress(courseId) {
    try {
        const response = await fetch(`api/course-progress.php?course_id=${courseId}`);
        const data = await response.json();
        
        if (data.success) {
            return data.data;
        }
    } catch (error) {
        console.error('Error loading course progress:', error);
    }
    return null;
}

// Update video progress in realtime
function updateVideoProgress(lessonId, courseId, completed = true) {
    const duration = 100; // Simulated duration
    
    fetch('api/course-progress.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'update_progress',
            lesson_id: lessonId,
            course_id: courseId,
            completed: completed,
            watched_duration: duration
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            console.log('Progress updated:', data);
            // Update UI immediately
            updateProgressUI(courseId);
            
            // Show toast notification
            showToast('Progress video telah disimpan', 'success');
        }
    })
    .catch(error => {
        console.error('Error updating progress:', error);
        showToast('Gagal menyimpan progress', 'error');
    });
}

// Update progress UI
function updateProgressUI(courseId) {
    // Update progress bar
    const progressElement = document.querySelector('.course-progress-bar .p-fill');
    if (progressElement) {
        // Recalculate progress
        const videoItems = document.querySelectorAll('.video-list-item');
        const totalVideos = videoItems.length;
        const completedVideos = Array.from(videoItems).filter(item => 
            item.querySelector('.video-checkmark i')?.classList.contains('bxs-check-circle')
        ).length;
        
        const progressPercentage = totalVideos > 0 ? (completedVideos / totalVideos) * 100 : 0;
        progressElement.style.width = `${progressPercentage}%`;
        
        // Update progress text
        const progressText = document.querySelector('.progress-text');
        if (progressText) {
            progressText.textContent = `${Math.round(progressPercentage)}% selesai`;
        }
    }
}

// Mark video as completed
function markVideoAsCompleted(videoId, courseId) {
    const videoItem = document.querySelector(`.video-list-item[data-video-id="${videoId}"]`);
    if (videoItem) {
        const checkmark = videoItem.querySelector('.video-checkmark i');
        if (checkmark) {
            checkmark.classList.remove('bx-play-circle');
            checkmark.classList.add('bxs-check-circle');
            checkmark.style.color = 'var(--secondary)';
            
            // Update local state
            const courseData = courseVideos[courseId];
            if (courseData) {
                const video = courseData.videos.find(v => v.id == videoId);
                if (video) {
                    video.completed = true;
                }
            }
            
            // Update progress in database
            updateVideoProgress(videoId, courseId, true);
        }
    }
}

// Open course detail modal
function openCourseDetail(courseId) {
    const course = window.enrolledCourses ? window.enrolledCourses.find(c => c.id == courseId) : null;
    
    if (!course) {
        showToast('Kursus tidak ditemukan', 'error');
        return;
    }
    
    const courseVideoData = courseVideos[courseId] || {
        title: course.title,
        instructor: course.instructor || 'Instruktur',
        videos: [],
        totalLessons: course.total_lessons || 15
    };
    
    // Load progress data
    loadCourseProgress(courseId).then(progressData => {
        if (progressData && progressData.lessons) {
            // Update video completion status from database
            progressData.lessons.forEach(lesson => {
                if (lesson.completed) {
                    const video = courseVideoData.videos.find(v => v.id == lesson.id);
                    if (video) {
                        video.completed = true;
                    }
                }
            });
        }
        
        const modalHTML = `
            <div class="modal" id="courseDetailModal">
                <div class="modal-content course-page-modal">
                    <span class="close-modal" onclick="closeModal('courseDetailModal')">&times;</span>
                    <div class="course-full-page">
                        <div class="course-header">
                            <div class="course-hero-overlay">
                                <h1>${course.title}</h1>
                                <p>${course.description || 'Belajar ' + course.title + ' dari dasar hingga mahir'}</p>
                                <div class="course-stats">
                                    <span><i class='bx bx-time'></i> ${courseVideoData.totalLessons} Pelajaran</span>
                                    <span><i class='bx bx-video'></i> ${courseVideoData.videos.length} Video</span>
                                    <span><i class='bx bx-bar-chart'></i> ${course.progress || 0}% Selesai</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="course-content">
                            <div class="content-sidebar">
                                <h4>Syllabus</h4>
                                <div class="syllabus-list">
                                    ${courseVideoData.videos.map((video, index) => `
                                        <div class="syllabus-item ${video.completed ? 'completed' : ''}" 
                                             onclick="playVideo(${courseId}, ${video.id})"
                                             data-video-id="${video.id}">
                                            <div class="lesson-number">${index + 1}</div>
                                            <div class="lesson-info">
                                                <div class="lesson-title">${video.title}</div>
                                                <div class="lesson-meta">
                                                    <span>${video.duration}</span>
                                                    ${video.completed ? `
                                                        <span class="completed-badge">
                                                            <i class='bx bxs-check-circle'></i> Selesai
                                                        </span>
                                                    ` : `
                                                        <button class="mark-complete-btn" 
                                                                onclick="event.stopPropagation(); markVideoAsCompleted(${video.id}, ${courseId})">
                                                            Tandai Selesai
                                                        </button>
                                                    `}
                                                </div>
                                            </div>
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                            
                            <div class="content-main">
                                <div class="course-description">
                                    <h3>Tentang Kursus Ini</h3>
                                    <p>${course.description || 'Kursus ini akan mengajarkan Anda ' + course.title + ' dari dasar hingga mahir.'}</p>
                                    
                                    <div class="learning-objectives">
                                        <h4><i class='bx bx-target-lock'></i> Tujuan Pembelajaran</h4>
                                        <ul>
                                            <li><i class='bx bx-check'></i> Memahami konsep dasar ${course.title}</li>
                                            <li><i class='bx bx-check'></i> Mampu mengimplementasikan dalam proyek nyata</li>
                                            <li><i class='bx bx-check'></i> Menguasai best practices</li>
                                        </ul>
                                    </div>
                                </div>
                                
                                <div class="video-section">
                                    <h4>Video Pembelajaran</h4>
                                    <div class="video-grid-full">
                                        ${courseVideoData.videos.map(video => `
                                            <div class="video-thumbnail" onclick="playVideo(${courseId}, ${video.id})">
                                                <div class="thumbnail-img">
                                                    <i class='bx bx-play-circle'></i>
                                                    ${video.completed ? `
                                                        <div class="completed-overlay">
                                                            <i class='bx bx-check'></i>
                                                        </div>
                                                    ` : ''}
                                                </div>
                                                <div class="video-info">
                                                    <h4>${video.title}</h4>
                                                    <p>${video.duration}</p>
                                                    ${video.completed ? `
                                                        <p style="color: var(--secondary); font-size: 11px;">
                                                            <i class='bx bxs-check-circle'></i> Telah ditonton
                                                        </p>
                                                    ` : ''}
                                                </div>
                                            </div>
                                        `).join('')}
                                    </div>
                                </div>
                                
                                <div class="progress-section" style="margin-top: 30px;">
                                    <h4>Progress Belajar</h4>
                                    <div class="card" style="margin-top: 15px;">
                                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                            <span class="progress-text">${course.progress || 0}% selesai</span>
                                            <span>${courseVideoData.videos.filter(v => v.completed).length}/${courseVideoData.videos.length} video</span>
                                        </div>
                                        <div class="p-bg">
                                            <div class="p-fill course-progress-bar" style="width: ${course.progress || 0}%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        const existingModal = document.getElementById('courseDetailModal');
        if (existingModal) {
            existingModal.remove();
        }
        
        document.body.insertAdjacentHTML('beforeend', modalHTML);
        openModal('courseDetailModal');
    });
}

// Play video function
function playVideo(courseId, videoId) {
    const courseVideoData = courseVideos[courseId];
    if (!courseVideoData) return;
    
    const video = courseVideoData.videos.find(v => v.id == videoId);
    if (!video) return;
    
    const modalHTML = `
        <div class="modal" id="videoPlayerModal">
            <div class="modal-content" style="max-width: 900px; padding: 0;">
                <span class="close-modal" onclick="closeModal('videoPlayerModal')">&times;</span>
                <div class="video-wrapper">
                    <iframe src="https://www.youtube.com/embed/${video.youtube_id}" 
                            frameborder="0" 
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                            allowfullscreen>
                    </iframe>
                </div>
                <div style="padding: 20px;">
                    <h3>${video.title}</h3>
                    <p>Durasi: ${video.duration}</p>
                    
                    <div style="display: flex; gap: 15px; margin-top: 20px;">
                        <button class="btn-secondary" onclick="closeModal('videoPlayerModal')">
                            <i class='bx bx-x'></i> Tutup
                        </button>
                        <button class="btn-primary" onclick="markVideoAsCompleted(${videoId}, ${courseId}); closeModal('videoPlayerModal')">
                            <i class='bx bx-check'></i> Tandai Selesai
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    const existingModal = document.getElementById('videoPlayerModal');
    if (existingModal) existingModal.remove();
    
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    openModal('videoPlayerModal');
    
    // Auto-mark as completed after 30 seconds (simulation)
    setTimeout(() => {
        if (!video.completed) {
            // Auto update progress if video is watched for 30 seconds
            updateVideoProgress(videoId, courseId, true);
        }
    }, 30000);
}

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
    
    setTimeout(() => {
        toast.remove();
    }, 3000);
}

// Export functions
window.openCourseDetail = openCourseDetail;
window.playVideo = playVideo;
window.markVideoAsCompleted = markVideoAsCompleted;
window.updateVideoProgress = updateVideoProgress;

// Initialize
(function() {
    console.log('Course Detail Module Loaded');
})();