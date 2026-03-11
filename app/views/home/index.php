<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informatics Engineering</title>
    <link rel="shortcut icon" href="/Website/public/images/UCIC L.png">
    <link rel="stylesheet" href="/Website/public/css/style.css">

    <!--FONTS-->
    <!-- Link untuk font Awesome, digunakan untuk ikon -->
    <link rel="stylesheet"href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
    <!-- Link untuk font Google Fonts, khususnya Open Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300..800&display=swap" rel="stylesheet">
    <!-- Link untuk Material Symbols, digunakan untuk ikon simbol -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <!--ICON-->
    <!-- Link untuk Boxicons, pustaka ikon lainnya -->
    <link rel="stylesheet" href="https://unpkg.com/boxicons@latest/css/boxicons.min.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
</head>
<body>
    <!--HOME-->
    <!-- Bagian utama halaman, berisi header, konten utama, dan gambar latar -->
    <img class="image-gradient" src="/Website/public/images/gradient.png" alt="gradient">
    <div class="layer-blur"></div>
    <div class="container">
        <header>
            <!-- Header halaman dengan logo dan menu navigasi -->
            <a href="#" class="logo"><img src="/Website/public/images/LOGO.png" alt=""></a>
            <ul class="navlsit">
                <li><a href="#" class="active">HOME</a></li>
                <li><a href="/Website/blog">BLOG</a></li>
                <li><a href="/Website/course">COURSES</a></li>
                <li><a href="/Website/contact">CONTACT</a></li>
            </ul>
            <div class="right">
                <a href="/Website/login" class="btn">LOG IN</a>
                <div class="bx bx-menu" id="menu-icon"></div>
            </div>
        </header>
        <main>
            <div class="content">
                <!-- Konten utama dengan tag, judul, deskripsi, dan tombol -->
                <div class="tag-box">
                    <div onclick="window.location.href='/Website/quiz';" class="tag">MULAI KUIS SEKARANG <i class='bx bx-comment-dots'></i></div>
                 </div>
                <!-- Judul dengan animasi typing double line -->
                <h1 id="typing-title">
                    <span id="typing-line1">TEKNIK</span><br>
                    <span id="typing-line2">INFORMATIKA</span>
                </h1>
                <p class="description">
                    Selamat datang di program studi Teknik Informatika <b>Universitas Catur Insan Cendikia</b>, Website ini menyediakan pembelajaran berbasis online learning.
                </p>
                <div class="buttons">
                    <a href="/Website/SE_pages" class="btn-get-started"><i class='bx bxl-c-plus-plus'></i></i>SOFTWARE ENGINEERING</a>
                    <a href="/Website/IS_pages" class="btn-signing-main"><i class='bx bxl-python'></i>INTELLIGENCE SYSTEM</a>
                </div>
            </div>
            <!-- Viewer 3D untuk robot menggunakan Spline -->
            <spline-viewer class="robot-3d" url="https://prod.spline.design/RUnRl2HbC3b6pVmK/scene.splinecode"></spline-viewer>
        </main>
    </div> 
    <!--AI-->
    <!-- Bagian untuk asisten virtual AI bernama Fira -->
    <section id="ai">
        <div class="container-ai">
            <main class="robot-css">
                <div id="sketch-board-con">
                    <div id="sketch-board">
                        <div id="head">
                            <div id="lens">
                                <div id="upper-shadow"></div>
                                <div id="rect"></div>
                                <div id="eyes"></div>
                            </div>
                        </div>

                        <div id="ear">
                            <div id="ear-antenna"></div>
                        </div>

                        <div id="small-cap"></div>

                        <div id="body">
                            <div id="shadow-box"></div>
                            <div id="pocket-area">
                                <div id="pocket"></div>
                            </div>
                        </div>

                        <div id="hands">
                            <div class="hand"></div>
                            <div class="hand"></div>
                        </div>
                    </div>

                    <div id="robot-shadow"></div>
                </div>
            </main>
        
            <!--<img src="/Website/public/images/logo AI.png" alt="Logo-ai" id="logo-ai">-->
            <h1 id="heading-ai">Aku <span id="name">Fira</span>, Asisten  <span id="va">Virtual Anda</span>.</h1>
            <button id="btn3">
                <img src="/Website/public/images/mic.svg" alt="">
                <p id="text">Klik di sini untuk berbicara dengan aku!</p>
            </button>
            <img src="/Website/public/images/voice.gif" alt="voice" id="voice">
        </div>
    </section>
    <!--Chat Bot AI-->
    <!-- Bagian untuk chatbot AI dengan header, body, dan footer -->
    <section id="chatbot">
        <button id="chatbot-toggler">
            <span class="material-symbols-rounded">mode_comment</span>
            <span class="material-symbols-rounded">close</span>  
        </button>

    <div class="chatbot-popup">
        <!-- Chatbot Header -->
        <!-- Header chatbot dengan logo dan tombol tutup -->
        <div class="chat-header">
            <div class="header-info">
                <svg class="chatbot-logo" xmlns="http://www.w3.org/2000/svg" width="50" height="50" viewBox="0 0 1024 1024">
                    <path d="M738.3 287.6H285.7c-59 0-106.8 47.8-106.8 106.8v303.1c0 59 47.8 106.8 106.8 106.8h81.5v111.1c0 .7.8 1.1 1.4.7l166.9-110.6 41.8-.8h117.4l43.6-.4c59 0 106.8-47.8 106.8-106.8V394.5c0-59-47.8-106.9-106.8-106.9zM351.7 448.2c0-29.5 23.9-53.5 53.5-53.5s53.5 23.9 53.5 53.5-23.9 53.5-53.5 53.5-53.5-23.9-53.5-53.5zm157.9 267.1c-67.8 0-123.8-47.5-132.3-109h264.6c-8.6 61.5-64.5 109-132.3 109zm110-213.7c-29.5 0-53.5-23.9-53.5-53.5s23.9-53.5 53.5-53.5 53.5 23.9 53.5 53.5-23.9 53.5-53.5 53.5zM867.2 644.5V453.1h26.5c19.4 0 35.1 15.7 35.1 35.1v121.1c0 19.4-15.7 35.1-35.1 35.1h-26.5zM95.2 609.4V488.2c0-19.4 15.7-35.1 35.1-35.1h26.5v191.3h-26.5c-19.4 0-35.1-15.7-35.1-35.1zM561.5 149.6c0 23.4-15.6 43.3-36.9 49.7v44.9h-30v-44.9c-21.4-6.5-36.9-26.3-36.9-49.7 0-28.6 23.3-51.9 51.9-51.9s51.9 23.3 51.9 51.9z"></path>
                </svg>
                <h2 class="logo-text">Fira Asisten Kamu</h2>   
            </div> 
            <button id="close-chatbot" class="material-symbols-rounded">keyboard_arrow_down</button>   
        </div>

        <!-- Chatbot Body -->
        <!-- Body chatbot dengan pesan awal dari bot -->
        <div class="chat-body">
            <div class="message bot-message">
                <svg class="bot-avatar" xmlns="http://www.w3.org/2000/svg" width="50" height="50" viewBox="0 0 1024 1024">
                    <path d="M738.3 287.6H285.7c-59 0-106.8 47.8-106.8 106.8v303.1c0 59 47.8 106.8 106.8 106.8h81.5v111.1c0 .7.8 1.1 1.4.7l166.9-110.6 41.8-.8h117.4l43.6-.4c59 0 106.8-47.8 106.8-106.8V394.5c0-59-47.8-106.9-106.8-106.9zM351.7 448.2c0-29.5 23.9-53.5 53.5-53.5s53.5 23.9 53.5 53.5-23.9 53.5-53.5 53.5-53.5-23.9-53.5-53.5zm157.9 267.1c-67.8 0-123.8-47.5-132.3-109h264.6c-8.6 61.5-64.5 109-132.3 109zm110-213.7c-29.5 0-53.5-23.9-53.5-53.5s23.9-53.5 53.5-53.5 53.5 23.9 53.5 53.5-23.9 53.5-53.5 53.5zM867.2 644.5V453.1h26.5c19.4 0 35.1 15.7 35.1 35.1v121.1c0 19.4-15.7 35.1-35.1 35.1h-26.5zM95.2 609.4V488.2c0-19.4 15.7-35.1 35.1-35.1h26.5v191.3h-26.5c-19.4 0-35.1-15.7-35.1-35.1zM561.5 149.6c0 23.4-15.6 43.3-36.9 49.7v44.9h-30v-44.9c-21.4-6.5-36.9-26.3-36.9-49.7 0-28.6 23.3-51.9 51.9-51.9s51.9 23.3 51.9 51.9z"></path>
                </svg>
                <div class="message-text">
                    Halo sobat Catur Insan Cendikia 😇😍, Ada yang bisa Fira bantu hari ini?    
                </div>
            </div>
        </div>

        <!-- Chatbot Footer -->
        <!-- Footer chatbot dengan form untuk input pesan -->
        <div class="chat-footer">
            <form action="#" class="chat-form">
                <textarea placeholder="Message..." class="message-input" required></textarea>
                <div class="chat-controls">
                    <button type="button" id="emoji-picker" class="material-symbols-outlined">sentiment_satisfied</button>
                    <div class="file-upload-wrapper">
                        <input type="file" accept="images/*" id="file-input" hidden>
                        <img src="#">
                        <button type="button" id="file-upload" class="material-symbols-rounded">attach_file</button>
                        <button type="button" id="file-cancel" class="material-symbols-rounded">close</button>
                    </div>
                   
                    <button type="submit" id="send-message" 
                    class="material-symbols-rounded">arrow_upward</button> 
                </div>  
            </form>   
        </div>   
    </div>
    </section>
    <!--BLOGER-->
    <!-- Bagian untuk layanan blogger dengan kotak-kotak layanan -->
    <section class="services" id="services">
        <h2 class="heading">Bloggers</h2>
        <hr>
        <div class="services-container">
            <div onclick="window.location.href='/Website/blog/09';" class="service-box">
                <div class="service-info">
                    <i class="bx bxl-figma"></i>
                    <h4>UI/UX Design</h4>
                </div>
            </div>
             <div onclick="window.location.href='/Website/blog/01';" class="service-box">
                <div class="service-info">
                    <i class="bx bx-code"></i>
                    <h4>Frontend Development</h4>
                </div>
            </div>
            <div onclick="window.location.href='/Website/blog/02';" class="service-box">
                <div class="service-info">
                    <i class="bx bx-code-curly"></i>
                    <h4>Backend Development</h4>
                </div>
            </div>
        </div>
    </section>
    <!--CORSES-->
    <!-- Bagian untuk kursus informatika dengan daftar kursus -->
    <section id="course">
        <h2>Informatics <span>Courses</span></h2>
        <hr>
        <p>Pilih pembelajaran yang anda inginkan.</p>
        <div class="course-box">
            <div onclick="window.location.href='/Website/course-page?num=1';" class="courses">
                <img src="/Website/public/images/HTML.png" alt="">
                <div class="details">
                    <span>Update 09/10/2025</span>
                    <h6>HyperText Markup Language</h6>
                    <div class="star">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <span>(5.000)</span>
                    </div>
                </div>
                <div class="cost">
                    <i class='bx bxl-html5' ></i>
                </div>
            </div>
            <div onclick="window.location.href='/Website/course-page?num=2';" class="courses">
                <img src="/Website/public/images/CSS.png" alt="">
                <div class="details">
                    <span>Update 09/10/2025</span>
                    <h6>Cascading Style Sheets</h6>
                    <div class="star">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <span>(4.500)</span>
                    </div>
                </div>
                <div class="cost">
                    <i class='bx bxl-css3' ></i>
                </div>
            </div>
            <div onclick="window.location.href='/Website/course-page?num=3';" class="courses">
                <img src="/Website/public/images/javascript.jpg" alt="">
                <div class="details">
                    <span>Update 09/10/2025</span>
                    <h6>JavaScript</h6>
                    <div class="star">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <span>(1.000)</span>
                    </div>
                </div>
                <div class="cost">
                    <i class='bx bxl-javascript' ></i>
                </div>
            </div>
        </div>
    </section>
     <!-- REGISTRATION-->
    <!-- Bagian untuk pendaftaran dengan pengingat promo dan form -->
    <section id="registration">
        <div class="reminder">
            <p>Promo Gratis Pembelajaran Tahun Baru</p>
            <h1>Daftar Sekarang</h1>
            <div class="time">
                <div class="date" id="days">
                    18 <br> Hari
                </div>
                <div class="date" id="hours">
                    24 <br> Jam
                </div>
                <div class="date" id="minutes">
                    06 <br> Menit
                </div>
                <div class="date" id="seconds">
                    58 <br> Detik
                </div>
            </div>
        </div>
        <div class="form">
            <h3>Buat Akun Sekarang</h3>
            <form id="registrationForm" onsubmit="submitRegistrationForm(event)">
                <input type="text" placeholder="Nama Lengkap" id="regName" required>
                <input type="email" placeholder="Email Address" id="regEmail" required>
                <input type="tel" placeholder="Nomor Telepon" id="regPhone" required>
                <p style="font-size: 12px; color: #888; margin: 10px 0;">* Akun akan dibuat oleh admin setelah pendaftaran diverifikasi.</p>
                <div class="button">
                    <button type="submit" class="black">Kirim Formulir</button>
                    <div class="popup" id="popup">
                        <img src="/Website/public/images/Maskot_great.png" alt="Success Icon">
                        <h2>Terima kasih!</h2>
                        <p>🎊 Woohoo! <br> 
                            Data kamu sudah nyampe ke server kami. Kamu keren banget 😎</p>
                        <button type="button" onclick="closePopup()">OK</button>
                    </div>
                </div>
            </form>
        </div>
    </section>
<!--TESTIMONIAL-->
    <!-- Bagian untuk testimonial dari klien -->
    <section id="testimonials">
       <div class="testimonial-heading">
            <span>Coments</span>
            <h1>Clients Says</h1>
       </div>
       <div class="testimonial-box-container">
           <div class="testimonial-box">
               <div class="box-top">
                   <div class="profile">
                        <div class="profile-img">
                            <img src="/Website/public/images/bill.jpg">
                        </div>
                        <div class="name-user">
                            <strong>Bill</strong>
                            <span>@billgates</span>
                        </div>
                   </div>

                   <div class="reviews">
                       <i class="fas fa-star"></i>
                       <i class="fas fa-star"></i>
                       <i class="fas fa-star"></i>
                       <i class="fas fa-star"></i>
                       <i class="fas fa-star"></i>
                   </div>
               </div>
               <div class="client-comment">
                   <p>Sumber belajar yang sangat efisien dan membantu. Semua materi, tugas, dan resources ada dalam satu platform, yang sangat memudahkan dalam memahami mata kuliah informatika.</p>
               </div>
           </div>
           <div class="testimonial-box">
               <div class="box-top">
                   <div class="profile">
                        <div class="profile-img">
                            <img src="/Website/public/images/Mark.webp">
                        </div>
                        <div class="name-user">
                            <strong>Mark</strong>
                            <span>@zuck</span>
                        </div>
                   </div>

                   <div class="reviews">
                       <i class="fas fa-star"></i>
                       <i class="fas fa-star"></i>
                       <i class="fas fa-star"></i>
                       <i class="fas fa-star"></i>
                       <i class="fas fa-star"></i>
                   </div>
               </div>
               <div class="client-comment">
                   <p>Konten yang selalu terupdate mengikuti perkembangan teknologi. Website ini menjadi jembatan yang tepat antara teori di kampus dengan tren dan kebutuhan industri IT saat ini.</p>
               </div>
           </div>
           <div class="testimonial-box">
               <div class="box-top">
                   <div class="profile">
                        <div class="profile-img">
                            <img src="/Website/public/images/elon-musk.jpg">
                        </div>
                        <div class="name-user">
                            <strong>Elon</strong>
                            <span>@elon</span>
                        </div>
                   </div>

                   <div class="reviews">
                       <i class="fas fa-star"></i>
                       <i class="fas fa-star"></i>
                       <i class="fas fa-star"></i>
                       <i class="fas fa-star"></i>
                       <i class="fas fa-star"></i>
                   </div>
               </div>
               <div class="client-comment">
                   <p>Sangat informatif! Materi pembelajaran informatika disajikan dengan sangat mendalam dan terstruktur, cocok untuk mahasiswa yang ingin menguasai fundamental hingga konsep advanced.</p>
               </div>
           </div>
           <div class="testimonial-box">
               <div class="box-top">
                   <div class="profile">
                        <div class="profile-img">
                            <img src="/Website/public/images/steve-jobs.jpg">
                        </div>
                        <div class="name-user">
                            <strong>Stive</strong>
                            <span>@stevejob</span>
                        </div>
                   </div>

                   <div class="reviews">
                       <i class="fas fa-star"></i>
                       <i class="fas fa-star"></i>
                       <i class="fas fa-star"></i>
                       <i class="fas fa-star"></i>
                       <i class="fas fa-star"></i>
                   </div>
               </div>
               <div class="client-comment">
                   <p>Fitur AI Chatbot-nya sangat membantu dan responsif. Bisa menjawab pertanyaan seputar koding dan teori dengan cepat di luar jam kuliah, sangat meningkatkan efisiensi belajar.</p>
               </div>
           </div>
       </div>
    </section>
    <!--TEAM KELOMPOK 2-->
    <section id="experts">
        <div class="team-top">
            <h4>Our Team</h4>
            <h2>Meet Expert <span>Team.</span></h2>
            <hr>
            <p>Kami adalah tim developer yang bersemangat, berdedikasi untuk menciptakan solusi digital yang elegan dan powerful. Kolaborasi adalah kunci kami dalam mengubah kode menjadi pengalaman yang bermakna.</p>   
        </div>

        <div class="card-list">
            <div class="card-item">
                <img class="user-image1" src="/Website/public/images/pa bambang.png" alt="">
                <h2 class="user-name">BAMBANG SUGIARTO</h2>
                <p class="user-profession"><span>Dosen Pembimbing</span></p>
                <div class="pro-links">
                    <a href="https://github.com/Bambang-Sugiarto"><i class="fab fa-github"></i></a>
                    <a href="https://www.instagram.com/bammss_/?utm_source=ig_web_button_share_sheet"><i class="fab fa-instagram"></i></a>
                    <a href="https://www.linkedin.com/in/bambang-sugiarto-31a334231"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
            <div class="card-item">
                <img class="user-image" src="/Website/public/images/arif.png" alt="">
                <h2 class="user-name">MUHAMMAD ARIF TRIYANA</h2>
                <p class="user-profession">Web Developer</p>
                <div class="pro-links">
                    <a href="https://github.com/ariftriyana25"><i class="fab fa-github"></i></a>
                    <a href="https://www.instagram.com/fira_.0925?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw=="><i class="fab fa-instagram"></i></a>
                    <a href="https://id.linkedin.com/in/muhammad-arif-triyana-3b68aa2b7"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
            <div class="card-item">
                <img class="user-image" src="/Website/public/images/lidya.png" alt="">
                <h2 class="user-name">LIDYA NAULI NAINGGOLAN</h2>
                <p class="user-profession">UI/UX Designer</p>
                <div class="pro-links">
                    <i class="fab fa-facebook-f"></i>
                    <i class="fab fa-instagram"></i>
                    <i class="fab fa-linkedin-in"></i>
                </div>
            </div>
            <div class="card-item">
                <img class="user-image" src="/Website/public/images/abraham.png" alt="">
                <h2 class="user-name">ABRAHAM BANYU PRADIPTA</h2>
                <p class="user-profession">UI/UX Designer</p>
                <div class="pro-links">
                    <i class="fab fa-facebook-f"></i>
                    <i class="fab fa-instagram"></i>
                    <i class="fab fa-linkedin-in"></i>
                </div>
            </div>
            <div class="card-item">
                <img class="user-image" src="/Website/public/images/aduy.png" alt="">
                <h2 class="user-name">NUR HUDA TRIAWINATA</h2>
                <p class="user-profession">QA Tester</p>
                <div class="pro-links">
                    <i class="fab fa-facebook-f"></i>
                    <i class="fab fa-instagram"></i>
                    <i class="fab fa-linkedin-in"></i>
                </div>
            </div>
            <div class="card-item">
                <img class="user-image" src="/Website/public/images/fathul.png" alt="">
                <h2 class="user-name">MUHAMMAD FATHUL HIDAYAT</h2>
                <p class="user-profession">IT Support</p>
                <div class="pro-links">
                    <i class="fab fa-facebook-f"></i>
                    <i class="fab fa-instagram"></i>
                    <i class="fab fa-linkedin-in"></i>
                </div>
            </div>
            <div class="card-item">
                <img class="user-image" src="/Website/public/images/andika.png" alt="">
                <h2 class="user-name">ANDHIKA NOWRIZAL SUNARA</h2>
                <p class="user-profession">Project Manager</p>
                <div class="pro-links">
                    <i class="fab fa-facebook-f"></i>
                    <i class="fab fa-instagram"></i>
                    <i class="fab fa-linkedin-in"></i>
                </div>
            </div>
            <div class="card-item">
                <img class="user-image" src="/Website/public/images/Kelompok 2.png" alt="">
                <h2 class="user-name">KELOMPOK 2</h2>
                <p class="user-profession">👇 Download 👇</p>
                <!-- download makalah --> 
                <a href="https://drive.google.com/file/d/1YxvEfkWXDe9zkjndvmo6ajRMKOnEs-w2/view?usp=drive_link">
                <button class="download-button">
                    <div class="docs">
                        <svg
                        viewBox="0 0 24 24"
                        width="20"
                        height="20"
                        stroke="currentColor"
                        stroke-width="2"
                        fill="none"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        class="css-i6dzq1"
                    >
                    <path
                        d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                    <polyline points="10 9 9 9 8 9"></polyline>
                    </svg>
                    Makalah
                    </div>
                    <div class="download">
                        <svg
                        viewBox="0 0 24 24"
                        width="24"
                        height="24"
                        stroke="currentColor"
                        stroke-width="2"
                        fill="none"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        class="css-i6dzq1"
                    >
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                    </div>
                </button>
                </a>
            </div>
        </div>
    </section>
    <!--FOOTER-->
    <section class="footer">
        <div class="sec-1">
            <img src="/Website/public/images/footer logo.png" alt="">
            <p>Copyright &copy; 2025 rights reserved | made by Muhammad Arif Triyana</p>
            
            <div class="footer-icon">
                <a href="https://www.facebook.com/share/19rVrFvkq7/"><i class='bx bxl-facebook-square'></i></box-icon></a>
                <a href="https://www.instagram.com/universitas_cic?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==" class="active"><i class='bx bxl-instagram-alt'></i></box-icon></a>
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
    <!--SCRIPT-->
    <script src="/Website/public/js/jam.js"></script>
    <script type="module" src="https://unpkg.com/@splinetool/viewer@1.12.39/build/spline-viewer.js"></script>
    <script src="/Website/public/js/java.js"></script>
    <script defer src="/Website/public/js/java2.js"></script>
    <script src="/Website/public/js/ai.js"></script>
    <script>
    // Pasangan kata: baris atas dan baris bawah
    const phrases = [
        { top: "TEKNIK",       bottom: "INFORMATIKA" },
        { top: "INFORMATICS",  bottom: "ENGINEERING" },
        { top: "INFORMATION",  bottom: "TECHNOLOGY" },
        { top: "SOFTWARE",     bottom: "ENGINEERING" },
        { top: "INTELLIGENCE", bottom: "SYSTEM" }
    ];

    let phraseIndex = 0;
    let charIndex = 0;
    let isDeleting = false;
    let isTypingTop = true; // true = typing baris atas, false = typing baris bawah

    const line1 = document.getElementById("typing-line1");
    const line2 = document.getElementById("typing-line2");

    function type() {
        const current = phrases[phraseIndex];

        // Tentukan kata target saat ini
        const targetText = isTypingTop ? current.top : current.bottom;
        const element = isTypingTop ? line1 : line2;

        if (!isDeleting) {
            // Mengetik
            element.textContent = targetText.substring(0, charIndex + 1);
            charIndex++;

            if (charIndex === targetText.length) {
                // Selesai mengetik satu baris
                if (isTypingTop) {
                    // Lanjut ke baris bawah
                    isTypingTop = false;
                    charIndex = 0;
                    setTimeout(type, 300); // Delay kecil sebelum mulai baris bawah
                } else {
                    // Selesai kedua baris → pause lalu mulai hapus
                    isDeleting = true;
                    setTimeout(type, 2000); // Pause 2 detik sebelum menghapus
                }
                return;
            }
        } else {
            // Menghapus
            element.textContent = targetText.substring(0, charIndex - 1);
            charIndex--;

            if (charIndex === 0) {
                // Selesai menghapus satu baris
                if (!isTypingTop) {
                    // Selesai hapus baris bawah → lanjut hapus baris atas
                    isTypingTop = true;
                    charIndex = phrases[phraseIndex].top.length;
                } else {
                    // Selesai hapus kedua baris → ganti ke phrase berikutnya
                    isDeleting = false;
                    isTypingTop = true;
                    phraseIndex = (phraseIndex + 1) % phrases.length;
                    charIndex = 0;
                }
            }
        }

        // Kecepatan animasi
        const speed = isDeleting ? 50 : 80;
        setTimeout(type, speed);
    }

    // Mulai animasi setelah halaman loaded
    document.addEventListener("DOMContentLoaded", () => {
        setTimeout(type, 1000);
    });
    </script>
    <script>
        // Registration Form Submission
        function submitRegistrationForm(event) {
            event.preventDefault();
            
            const name = document.getElementById('regName').value.trim();
            const email = document.getElementById('regEmail').value.trim();
            const phone = document.getElementById('regPhone').value.trim();
            
            if (!name || !email || !phone) {
                alert('Semua field wajib diisi!');
                return;
            }
            
            fetch('/Website/api/contact-form.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'registration',
                    name: name,
                    email: email,
                    phone: phone
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    openPopup();
                    document.getElementById('registrationForm').reset();
                } else {
                    alert('Gagal: ' + data.message);
                }
            })
            .catch(err => {
                console.error(err);
                alert('Terjadi kesalahan saat mengirim pendaftaran');
            });
        }
    </script>
    <!--CHAT BOT AI-->
    <!-- EMOJI PICKER -->
    <script src="https://cdn.jsdelivr.net/npm/emoji-mart@latest/dist/browser.js"></script>
    <script src="/Website/public/js/ChatBot.js"></script> 
</body>
</html>