// ========== COURSE DETAIL MODULE FOR DOSEN ==========
// File: assets/js/course-detail-dosen.js - UPDATED VERSION

// Load student progress for dosen
async function loadStudentProgress(courseId) {
    try {
        const response = await fetch(`api/course-progress.php?course_id=${courseId}`);
        const data = await response.json();
        
        if (data.success) {
            return data.data; // Array of student progress
        }
    } catch (error) {
        console.error('Error loading student progress:', error);
    }
    return [];
}

// Load course assignments
async function loadCourseAssignments(courseId) {
    try {
        const response = await fetch(`api/assignments.php?course_id=${courseId}`);
        const data = await response.json();
        
        if (data.success) {
            return data.data;
        }
    } catch (error) {
        console.error('Error loading assignments:', error);
    }
    return [];
}

// Load course students
async function loadCourseStudents(courseId) {
    try {
        const response = await fetch(`api/students.php?course_id=${courseId}`);
        const data = await response.json();
        
        if (data.success) {
            return data.data;
        }
    } catch (error) {
        console.error('Error loading students:', error);
    }
    return [];
}

// Main function to open course detail for dosen
async function openCourseDetailDosen(courseId) {
    const course = window.dosenCourses ? window.dosenCourses.find(c => c.id == courseId) : getCourseFromListDosen(courseId);
    
    if (!course) {
        showToastDosen('Kursus tidak ditemukan', 'error');
        return;
    }
    
    // Load realtime data
    const [studentProgress, assignments, students] = await Promise.all([
        loadStudentProgress(courseId),
        loadCourseAssignments(courseId),
        loadCourseStudents(courseId)
    ]);
    
    // Calculate statistics from realtime data
    const totalStudents = students.length;
    const avgProgress = totalStudents > 0 ? 
        students.reduce((sum, student) => sum + (student.progress || 0), 0) / totalStudents : 0;
    
    const totalAssignments = assignments.length;
    const gradedAssignments = assignments.filter(a => a.graded_count > 0).length;
    
    const modalHTML = `
        <div class="modal" id="courseDetailDosenModal">
            <div class="modal-content course-dosen-modal">
                <span class="close-modal" onclick="closeModal('courseDetailDosenModal')">&times;</span>
                <div class="course-dosen-page">
                    <div class="course-dosen-header">
                        <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 25px;">
                            <div class="course-icon-dosen">
                                <i class='bx bx-book-open'></i>
                            </div>
                            <div class="course-header-info">
                                <h2>${course.title}</h2>
                                <p>${course.description || 'Belajar ' + course.title + ' dari dasar hingga mahir'}</p>
                                <div class="course-stats-header">
                                    <span><i class='bx bx-group'></i> ${totalStudents} Mahasiswa</span>
                                    <span><i class='bx bx-task'></i> ${totalAssignments} Tugas</span>
                                    <span><i class='bx bx-bar-chart'></i> Rata-rata: ${avgProgress.toFixed(1)}%</span>
                                    <span><i class='bx bx-trending-up'></i> Dinilai: ${gradedAssignments}/${totalAssignments}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="course-dosen-content">
                        <div class="dosen-actions-section">
                            <h4>Aksi Cepat</h4>
                            <div class="action-buttons">
                                <button class="btn-dosen-primary" onclick="openCreateAssignmentModal(${courseId})">
                                    <i class='bx bx-plus-circle'></i> Buat Tugas
                                </button>
                                <button class="btn-dosen-secondary" onclick="openUploadMaterialModal(${courseId})">
                                    <i class='bx bx-upload'></i> Upload Materi
                                </button>
                                <button class="btn-dosen-secondary" onclick="window.location.href='assignments-dosen.php?course=${courseId}'">
                                    <i class='bx bx-task'></i> Lihat Tugas
                                </button>
                                <button class="btn-dosen-secondary" onclick="window.location.href='students-dosen.php?course=${courseId}'">
                                    <i class='bx bx-group'></i> Lihat Mahasiswa
                                </button>
                            </div>
                        </div>
                        
                        <div class="stats-video-container">
                            <div class="card">
                                <h4>Statistik Kursus Realtime</h4>
                                <div class="course-stats-dosen-grid">
                                    <div class="stat-item-dosen">
                                        <div class="stat-value-dosen">${totalStudents}</div>
                                        <div class="stat-label-dosen">Total Mahasiswa</div>
                                    </div>
                                    <div class="stat-item-dosen">
                                        <div class="stat-value-dosen">${totalAssignments}</div>
                                        <div class="stat-label-dosen">Total Tugas</div>
                                    </div>
                                    <div class="stat-item-dosen">
                                        <div class="stat-value-dosen">${avgProgress.toFixed(1)}%</div>
                                        <div class="stat-label-dosen">Rata-rata Progress</div>
                                    </div>
                                    <div class="stat-item-dosen">
                                        <div class="stat-value-dosen">${gradedAssignments}</div>
                                        <div class="stat-label-dosen">Tugas Dinilai</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card">
                                <h4>Progress Mahasiswa</h4>
                                <div class="student-progress-chart">
                                    ${studentProgress.slice(0, 5).map(student => `
                                        <div class="progress-item" style="margin-bottom: 10px;">
                                            <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                                <span>${student.student_info.full_name}</span>
                                                <span>${student.progress_percentage.toFixed(1)}%</span>
                                            </div>
                                            <div style="height: 6px; background: var(--dosen-bg); border-radius: 3px; overflow: hidden;">
                                                <div style="width: ${student.progress_percentage}%; height: 100%; background: var(--dosen-secondary);"></div>
                                            </div>
                                        </div>
                                    `).join('')}
                                    
                                    ${studentProgress.length === 0 ? `
                                        <p style="text-align: center; color: var(--dosen-text-sub);">Belum ada data progress</p>
                                    ` : ''}
                                </div>
                            </div>
                        </div>
                        
                        <div class="recent-activity-section">
                            <div class="card">
                                <h4>Aktivitas Terbaru</h4>
                                <div class="activity-list">
                                    ${getRecentActivity(courseId, studentProgress, assignments).map(activity => `
                                        <div class="activity-item-dosen">
                                            <div class="activity-icon">
                                                <i class='bx ${activity.icon}'></i>
                                            </div>
                                            <div class="activity-content">
                                                <p>${activity.message}</p>
                                                <small>${activity.time}</small>
                                            </div>
                                        </div>
                                    `).join('')}
                                    
                                    ${getRecentActivity(courseId, studentProgress, assignments).length === 0 ? `
                                        <p style="text-align: center; color: var(--dosen-text-sub);">Belum ada aktivitas</p>
                                    ` : ''}
                                </div>
                            </div>
                        </div>
                        
                        <div class="students-assignments-container">
                            <div class="card">
                                <h4>Mahasiswa dengan Progress Tertinggi</h4>
                                <div class="top-students-list">
                                    ${students
                                        .sort((a, b) => (b.progress || 0) - (a.progress || 0))
                                        .slice(0, 5)
                                        .map(student => `
                                        <div class="recent-student-item">
                                            <img src="${student.avatar || 'https://ui-avatars.com/api/?name=' + student.full_name + '&background=3498db&color=ffffff'}" 
                                                 alt="${student.full_name}" class="student-avatar-small">
                                            <div class="student-info-small">
                                                <h5>${student.full_name}</h5>
                                                <p>${student.email}</p>
                                            </div>
                                            <span class="student-progress-badge">${student.progress || 0}%</span>
                                        </div>
                                    `).join('')}
                                    
                                    ${students.length === 0 ? `
                                        <p style="text-align: center; color: var(--dosen-text-sub);">Belum ada mahasiswa</p>
                                    ` : ''}
                                </div>
                            </div>
                            
                            <div class="card">
                                <h4>Tugas Terbaru</h4>
                                <div class="recent-assignments-list">
                                    ${assignments.slice(0, 5).map(assignment => `
                                        <div class="recent-assignment-item" onclick="window.location.href='assignment-detail-dosen.php?id=${assignment.id}'">
                                            <h5>${assignment.title}</h5>
                                            <div class="assignment-status-grade">
                                                <span class="assignment-status-small ${assignment.submission_count > 0 ? 'status-graded' : 'status-pending'}">
                                                    ${assignment.submission_count} Pengumpulan
                                                </span>
                                                <span class="grade-badge-small">${assignment.graded_count} Dinilai</span>
                                            </div>
                                            <small>Deadline: ${new Date(assignment.deadline).toLocaleDateString('id-ID')}</small>
                                        </div>
                                    `).join('')}
                                    
                                    ${assignments.length === 0 ? `
                                        <p style="text-align: center; color: var(--dosen-text-sub);">Belum ada tugas</p>
                                    ` : ''}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    const existingModal = document.getElementById('courseDetailDosenModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    openModal('courseDetailDosenModal');
}

// Helper function to get recent activity
function getRecentActivity(courseId, studentProgress, assignments) {
    const activities = [];
    
    // Add student progress activities
    studentProgress.forEach(student => {
        if (student.progress_percentage > 0) {
            activities.push({
                icon: 'bx-trending-up',
                message: `${student.student_info.full_name} telah mencapai ${student.progress_percentage.toFixed(1)}% progress`,
                time: 'Baru saja'
            });
        }
    });
    
    // Add assignment submission activities
    assignments.forEach(assignment => {
        if (assignment.submission_count > 0) {
            activities.push({
                icon: 'bx-task',
                message: `${assignment.submission_count} mahasiswa telah mengumpulkan "${assignment.title}"`,
                time: 'Hari ini'
            });
        }
    });
    
    // Sort by time (most recent first)
    return activities.slice(0, 5);
}

// Helper function to get course data
function getCourseFromListDosen(courseId) {
    if (window.dosenCourses) {
        return window.dosenCourses.find(c => c.id == courseId);
    }
    
    return {
        id: courseId,
        title: 'Kursus ' + courseId,
        description: 'Deskripsi kursus',
        student_count: 25,
        avg_progress: 85,
        total_lessons: 15
    };
}

// Open create assignment modal
function openCreateAssignmentModal(courseId) {
    const modalHTML = `
        <div class="modal" id="createAssignmentModal">
            <div class="modal-content" style="max-width: 600px;">
                <span class="close-modal" onclick="closeModal('createAssignmentModal')">&times;</span>
                <h3><i class='bx bx-plus-circle'></i> Buat Tugas Baru</h3>
                
                <form id="createAssignmentForm" onsubmit="submitAssignment(event, ${courseId})">
                    <div style="margin-bottom: 20px;">
                        <label class="form-label">Judul Tugas</label>
                        <input type="text" class="form-control" placeholder="Contoh: Tugas HTML5 - Semantic Layout" required>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" rows="4" placeholder="Deskripsi tugas..." required></textarea>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                        <div>
                            <label class="form-label">Deadline</label>
                            <input type="datetime-local" class="form-control" required>
                        </div>
                        <div>
                            <label class="form-label">Nilai Maksimal</label>
                            <input type="number" class="form-control" value="100" min="1" max="1000" required>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 15px; margin-top: 20px;">
                        <button type="button" class="btn-dosen-secondary" onclick="closeModal('createAssignmentModal')" style="flex: 1;">
                            Batal
                        </button>
                        <button type="submit" class="btn-dosen-primary" style="flex: 1;">
                            <i class='bx bx-save'></i> Buat Tugas
                        </button>
                    </div>
                </form>
            </div>
        </div>
    `;
    
    const existingModal = document.getElementById('createAssignmentModal');
    if (existingModal) existingModal.remove();
    
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    openModal('createAssignmentModal');
}

// Submit assignment
function submitAssignment(event, courseId) {
    event.preventDefault();
    const form = event.target;
    const formData = new FormData(form);
    const data = Object.fromEntries(formData);
    
    fetch('api/assignments.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'create_assignment',
            course_id: courseId,
            title: data[0],
            description: data[1],
            deadline: data[2],
            max_score: data[3]
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToastDosen('Tugas berhasil dibuat', 'success');
            closeModal('createAssignmentModal');
            // Refresh the course detail view
            setTimeout(() => {
                openCourseDetailDosen(courseId);
            }, 1000);
        } else {
            showToastDosen('Gagal membuat tugas: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToastDosen('Terjadi kesalahan', 'error');
    });
}

// Open upload material modal
function openUploadMaterialModal(courseId) {
    const modalHTML = `
        <div class="modal" id="uploadMaterialModal">
            <div class="modal-content" style="max-width: 600px;">
                <span class="close-modal" onclick="closeModal('uploadMaterialModal')">&times;</span>
                <h3><i class='bx bx-upload'></i> Upload Materi Ajar</h3>
                
                <form id="uploadMaterialForm" onsubmit="submitMaterial(event, ${courseId})">
                    <div style="margin-bottom: 20px;">
                        <label class="form-label">Judul Materi</label>
                        <input type="text" class="form-control" placeholder="Contoh: Slide HTML5" required>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" rows="3" placeholder="Deskripsi materi..."></textarea>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label class="form-label">Jenis File</label>
                        <select class="form-control" required>
                            <option value="pdf">PDF</option>
                            <option value="ppt">PowerPoint</option>
                            <option value="doc">Word Document</option>
                            <option value="video">Video</option>
                            <option value="other">Lainnya</option>
                        </select>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label class="form-label">File Materi</label>
                        <div class="custom-file-input">
                            <input type="file" class="form-control" required>
                            <div class="custom-file-label">
                                <i class='bx bx-cloud-upload'></i>
                                <span>Upload file materi</span>
                                <div class="file-info">PDF, PPT, DOC, MP4 (Max: 50MB)</div>
                            </div>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 15px; margin-top: 20px;">
                        <button type="button" class="btn-dosen-secondary" onclick="closeModal('uploadMaterialModal')" style="flex: 1;">
                            Batal
                        </button>
                        <button type="submit" class="btn-dosen-primary" style="flex: 1;">
                            <i class='bx bx-upload'></i> Upload Materi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    `;
    
    const existingModal = document.getElementById('uploadMaterialModal');
    if (existingModal) existingModal.remove();
    
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    openModal('uploadMaterialModal');
}

// Submit material
function submitMaterial(event, courseId) {
    event.preventDefault();
    // In a real implementation, you would upload the file first
    // Then submit the form data to the API
    
    // For now, simulate success
    showToastDosen('Materi berhasil diupload (simulasi)', 'success');
    closeModal('uploadMaterialModal');
}

// Toast notification for dosen
function showToastDosen(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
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
window.openCourseDetailDosen = openCourseDetailDosen;
window.openCreateAssignmentModal = openCreateAssignmentModal;
window.openUploadMaterialModal = openUploadMaterialModal;

// Initialize
(function() {
    console.log('Course Detail Module for Dosen Loaded');
})();