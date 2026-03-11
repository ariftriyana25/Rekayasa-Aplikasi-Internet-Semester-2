<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Intelligence Systems</title>
    <link rel="shortcut icon" href="/Website/public/images/UCIC L.png">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/boxicons@latest/css/boxicons.min.css">
    <link rel="stylesheet" href="/Website/public/css/SE_and_IS.css">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <img class="image-gradient" src="/Website/public/images/gradient.png" alt="gradient">
    <div class="layer-blur"></div>

    <div class="container">
        <header>
            <a href="#" class="logo"><img src="/Website/public/images/LOGO.png" alt=""></a>
            <ul class="navlsit">
                <li><a href="/Website/" class="active">HOME</a></li>
                <li><a href="/Website/blog">BLOG</a></li>
                <li><a href="course">COURSES</a></li>
                <li><a href="/Website/contact">CONTACT</a></li>
            </ul>
            <div class="right">
                <a href="/Website/login" class="btn">LOG IN</a>
                <div class="bx bx-menu" id="menu-icon"></div>
            </div>
        </header>

        <main>
            <section class="devproject-section">
                <div class="hub-header">
                    <h1>Intelligence Systems - Projects</h1>
                    <p>Silakan Upload Karya Anda Disini</p>
                </div>

                <div class="hub-controls">
                    <input type="text" id="search" placeholder="Cari project...">
                    <button id="upload-btn">Upload Project</button>
                </div>

                <div class="projects-grid" id="projects-grid">
                    <div class="loading">Memuat projects Information Systems...</div>
                </div>
            </section>
        </main>
    </div>

    <section class="footer">
        <div class="sec-1">
            <img src="/Website/public/images/footer logo.png" alt="">
            <p>Copyright &copy; 2025 rights reserved | made by Muhammad Arif Triyana</p>         
            <div class="footer-icon">
                <a href="https://www.facebook.com/share/19rVrFvkq7/"><i class='bx bxl-facebook-square'></i></a>
                <a href="https://www.instagram.com/universitas_cic?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==" class="active"><i class='bx bxl-instagram-alt'></i></a>
                <a href="https://www.linkedin.com/company/universitas-catur-insan-cendekia/"><i class='bx bxl-linkedin-square' ></i></a>
                <a href="https://youtube.com/@universitascic?si=lBykQgbTBBMNSChj"><i class='bx bxl-youtube'></i></a>
            </div>
        </div>
        <div class="sec-2">
            <h4><i class='bx bxs-graduation'></i>Campus Aplication</h4>
            <li><a href="https://my.cic.ac.id/portal/mahasiswa/">Student Academic System (MyCIC)</a></li>
            <hr>
            <li><a href="https://simantu.cic.ac.id/">Quality Management System (SiMANTU UCIC)</a></li>
            <hr>
            <li><a href="https://pustaka.cic.ac.id/">CIC Library (E-Library)</a></li>
            <hr>
            <li><a href="https://ebook.cic.ac.id/">UCIC eBook Repository System (MYeBook)</a></li>
        </div>
        <div class="sec-3">
            <h4><i class='bx bx-link'></i>Related Links</h4>
            <li><a href="https://jad.lldikti4.id/login">Academic Position Information System for Lecturers at LLDikti Refion IV</a></li>
            <hr>
            <li><a href="https://lldikti4.kemdiktisaintek.go.id/">LLDIKTI Region IV - Level IV Educational Service Institution</a></li>
            <hr>
            <li><a href="https://pddikti.kemdiktisaintek.go.id/">Forlap Dikti</a></li>
        </div>
        <div class="sec-4">
            <h4><i class='bx bxs-contact'></i>Contact Us</h4>
            <li><a href="https://maps.app.goo.gl/9D4EB6RDjRS6iW31A?g_st=aw">Jl. Kesambi No. 202, Drajat, Kesambi, Cirebon City, West Java 45133</a></li>
            <hr>
            <li><a href="#">Telephone: +62 231-200418</li>
            <hr>
            <li><a href="https://api.whatsapp.com/send/?phone=6281216700519&text=Halo+kak%2C+saya+ingin+bertanya+tanya+berkaitan+dengan+UCIC&type=phone_number&app_absent=0">PMB Info: +6289512314188</a></li>
            <hr>
            <li><a href="#">Email: info@cic.ac.id</a></li>
        </div>
    </section>

    <!-- Modal Upload -->
    <div class="modal" id="upload-modal">
        <div class="modal-content">
            <span class="close" data-modal="upload-modal">&times;</span>
            <h2><i class="fas fa-cloud-upload-alt"></i> Upload Project Baru - Information Systems</h2>
            <form id="upload-form" enctype="multipart/form-data">
                <input type="text" name="title" id="title" placeholder="Judul Project" required>
                <textarea name="desc" id="desc" rows="4" placeholder="Deskripsi Project" required></textarea>
                
                <div class="upload-section">
                    <label for="image-file" class="upload-label">
                        <i class="fas fa-image"></i> Upload Gambar Utama <span class="required-star">*</span>
                    </label>
                    <p class="upload-info">Format: JPG, PNG, GIF, WebP (Maksimal 5MB)</p>
                    <div class="file-input-container">
                        <input type="file" name="image-file" id="image-file" accept="image/*" required>
                        <label for="image-file" class="custom-file-btn">
                            <i class="fas fa-folder-open"></i> Pilih Gambar
                        </label>
                    </div>
                    <div id="image-preview" class="preview-container"></div>
                </div>
                
                <div class="upload-section">
                    <label for="additional-file" class="upload-label">
                        <i class="fas fa-file"></i> Upload File Tambahan (Opsional)
                    </label>
                    <p class="upload-info">Format: PDF, ZIP, Video (MP4, WebM), Dokumen (DOC, DOCX, PPT, PPTX) - Maksimal 50MB</p>
                    <div class="file-input-container">
                        <input type="file" name="additional-file" id="additional-file" 
                               accept=".pdf,.zip,.mp4,.webm,.avi,.mov,.mkv,.doc,.docx,.ppt,.pptx">
                        <label for="additional-file" class="custom-file-btn">
                            <i class="fas fa-folder-open"></i> Pilih File
                        </label>
                    </div>
                    <div id="file-preview" class="preview-container"></div>
                </div>
                
                <input type="url" name="demo" id="demo" placeholder="🌐 URL Demo (opsional)">
                <input type="url" name="github" id="github" placeholder="💻 URL GitHub/Source Code" required>
                <input type="text" name="tech" id="tech" placeholder="🛠 Tech Stack (pisah dengan koma, ex: Flutter, Firebase)" required>
                <input type="text" name="creator-name" id="creator-name" placeholder="👤 Nama Creator" required>
                <input type="url" name="creator-avatar" id="creator-avatar" placeholder="🖼 URL Avatar Creator (opsional)">
                
                <div class="form-buttons">
                    <button type="submit" class="submit-btn">
                        <i class="fas fa-upload"></i> Upload Project
                    </button>
                    <button type="reset" class="reset-btn">
                        <i class="fas fa-redo"></i> Reset Form
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Detail -->
    <div class="modal" id="detail-modal">
        <div class="modal-content">
            <span class="close" data-modal="detail-modal">&times;</span>
            <div id="detail-content"></div>
        </div>
    </div>

    <script>
        // Pastikan java.js tidak bertabrakan dengan script inline
        window.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                const menuIcon = document.getElementById('menu-icon');
                const navlist = document.querySelector('.navlsit');
                
                if (menuIcon && !menuIcon.hasAttribute('data-event-bound')) {
                    menuIcon.onclick = function() {
                        menuIcon.classList.toggle('bx-x');
                        if (navlist) {
                            navlist.classList.toggle('open');
                        }
                    };
                    menuIcon.setAttribute('data-event-bound', 'true');
                }
            }, 100);
        });
    </script>
    
    <!-- Gunakan SE_and_IS.js yang sudah diperbaiki -->
    <script src="/Website/public/js/SE_and_IS.js"></script>
</body>
</html>