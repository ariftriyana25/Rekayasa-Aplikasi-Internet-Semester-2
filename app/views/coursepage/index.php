<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courses</title>
    <!-- Favicon halaman menggunakan logo UCIC -->
    <link rel="shortcut icon" href="/Website/public/images/UCIC L.png">
    <!-- Link ke file CSS utama untuk styling halaman -->
    <link rel="stylesheet" href="/Website/public/css/style.css">
    <!-- Link ke pustaka ikon Boxicons -->
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <!-- Link ke pustaka ikon Font Awesome -->
    <link rel="stylesheet"href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
     <!-- Preconnect untuk font Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <!-- Link ke font Open Sans dari Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300..800&display=swap" rel="stylesheet">
    <!-- Link tambahan ke Boxicons -->
    <link rel="stylesheet" href="https://unpkg.com/boxicons@latest/css/boxicons.min.css">
</head>
<body>
    <!-- Bagian home dengan gambar latar dan header -->
    <img class="image-gradient" src="/Website/public/images/gradient.png" alt="gradient">
    <div class="layer-blur"></div>
    <div class="container">
        <header>
            <!-- Logo -->
            <a href="#" class="logo"><img src="/Website/public/images/LOGO.png" alt=""></a>
            <!-- Menu navigasi dengan link ke halaman lain -->
            <ul class="navlsit">
                <li><a href="/Website/">HOME</a></li>
                <li><a href="/Website/blog">BLOG</a></li>
                <li><a href="#" class="active">COURSES</a></li>
                <li><a href="/Website/contact">CONTACT</a></li>
            </ul>
            <!-- Bagian kanan header dengan tombol login dan ikon menu -->
            <div class="right">
                <a href="/Website/login" class="btn">LOG IN</a>
                <div class="bx bx-menu" id="menu-icon"></div>
            </div>
        </header>
        <main>
        <!-- Section untuk daftar kursus informatika -->
            <section id="course">
                <h2>Informatics <span>Courses</span></h2>
                <hr>
                <!--btn-txt-editor-->
                <div onclick="window.location.href='/Website/editor';" class="btn-txt-editor">
                    <button>
                        <span class="text"><i class='bx bx-code-alt'></i> Buka Text-Editor</span>
                    </button>
                </div>
                <!-- Kontainer untuk kotak-kotak kursus -->
                <div class="course-box">
                     <!-- Kursus pertama: HTML, dengan klik untuk redirect ke halaman detail -->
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
                    <!-- Kursus kedua: CSS -->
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
                    <!-- Kursus ketiga: JavaScript -->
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
                     <!-- Kursus keempat: Adobe XD and Figma -->
                    <div onclick="window.location.href='/Website/course-page?num=4';" class="courses">
                        <img src="/Website/public/images/ui.ux.png" alt="">
                        <div class="details">
                            <span>Update 09/10/2025</span>
                            <h6>Adobe XD and Figma</h6>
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
                            <i class='bx bxl-adobe' ></i>
                        </div>
                    </div>
                     <!-- Kursus kelima: Node.js -->
                    <div onclick="window.location.href='/Website/course-page?num=5';" class="courses">
                        <img src="/Website/public/images/Node.webp" alt="">
                        <div class="details">
                            <span>Update 09/10/2025</span>
                            <h6>Node.js®</h6>
                            <div class="star">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="far fa-star"></i>
                                <span>(500)</span>
                            </div>
                        </div>
                        <div class="cost">
                            <i class='bx bxl-nodejs' ></i>
                        </div>
                    </div>
                    <!-- Kursus keenam: PHP -->
                    <div onclick="window.location.href='/Website/course-page?num=6';" class="courses">
                        <img src="/Website/public/images/PHP.jpg" alt="">
                        <div class="details">
                            <span>Update 09/10/2025</span>
                            <h6>PHP</h6>
                            <div class="star">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <span>(1.200)</span>
                            </div>
                        </div>
                        <div class="cost">
                            <i class='bx bxl-php' ></i>
                        </div>
                    </div>
                    <!-- Kursus ketujuh: Python -->
                    <div onclick="window.location.href='/Website/course-page?num=7';" class="courses">
                        <img src="/Website/public/images/py.webp" alt="">
                        <div class="details">
                            <span>Update 09/10/2025</span>
                            <h6>Python</h6>
                            <div class="star">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <span>(2.000)</span>
                            </div>
                        </div>
                        <div class="cost">
                            <i class='bx bxl-python' ></i>
                        </div>
                    </div>
                    <!-- Kursus kedelapan: C++ -->
                    <div onclick="window.location.href='/Website/course-page?num=8';" class="courses">
                        <img src="/Website/public/images/C++.webp" alt="">
                        <div class="details">
                            <span>Update 09/10/2025</span>
                            <h6>C++</h6>
                            <div class="star">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <span>(3.000)</span>
                            </div>
                        </div>
                        <div class="cost">
                            <i class='bx bxl-c-plus-plus' ></i>
                        </div>
                    </div>
                    <!-- Kursus kesembilan: Java -->
                    <div onclick="window.location.href='/Website/course-page?num=9';" class="courses">
                        <img src="/Website/public/images/java.jpg" alt="">
                        <div class="details">
                            <span>Update 09/10/2025</span>
                            <h6>Java</h6>
                            <div class="star">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <span>(6.000)</span>
                            </div>
                        </div>
                        <div class="cost">
                            <i class='bx bxl-java' ></i>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div> 
    <!-- Section footer dengan informasi kampus dan link -->
    <section class="footer">
         <!-- Kolom pertama: logo, copyright, dan ikon sosial media -->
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
        <!-- Kolom kedua: aplikasi kampus -->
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
         <!-- Kolom ketiga: link terkait -->
        <div class="sec-3">
            <h4><i class='bx bx-link'></i>Related Links</h4>
            <li><a href="https://jad.lldikti4.id/login">Academic Position Information System for Lecturers at LLDikti Refion IV</a></li>
            <hr>
            <li><a href="https://lldikti4.kemdiktisaintek.go.id/">LLDIKTI Region IV - Level IV Educational Service Institution</a></li>
            <hr>
            <li><a href="https://pddikti.kemdiktisaintek.go.id/">Forlap Dikti</a></li>
        </div>
        <!-- Kolom keempat: kontak -->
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
    <!-- Script JavaScript untuk interaktivitas halaman -->
    <script src="/Website/public/js/java.js"></script>
</body>
</html>