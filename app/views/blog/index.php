<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bloggers</title>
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
             <!-- Menu navigasi dengan link ke halaman lain, BLOG aktif -->
            <ul class="navlsit">
                <li><a href="/Website/">HOME</a></li>
                <li><a href="/Website/blog" class="active">BLOG</a></li>
                <li><a href="/Website/course">COURSES</a></li>
                <li><a href="/Website/contact">CONTACT</a></li>
            </ul>
            <!-- Bagian kanan header dengan tombol login dan ikon menu -->
            <div class="right">
                <a href="/Website/login" data-aos="fade-down" data-aos-duration="1500" class="btn">LOG IN</a>
                <div class="bx bx-menu" id="menu-icon"></div>
            </div>
        </header>
        <main>
            <!-- Section utama untuk kontainer blog -->
            <section id="blog-container">
                <!-- Div untuk daftar postingan blog -->
                <div class="blogs">
                    <!-- Postingan blog pertama: Front-End Developer -->
                    <div class="post">
                        <img src="/Website/public/images/blog-Front-End.gif" alt="">
                        <h3>Front-End Developer</h3>
                        <p>Front-end adalah layer presentasi yang berinteraksi langsung dengan user. Setiap elemen yang dilihat, diklik, atau di-scroll di browser adalah tanggung jawab front-end developer.</p>
                        <a href="/Website/blog/01">Read More <i class='bx bx-link-external'></i></a>
                    </div>
                    <!-- Postingan blog kedua: Back-End Developer -->
                    <div class="post">
                        <img src="/Website/public/images/blog-back-end.gif" alt="">
                        <h3>Back-End Developer</h3>
                        <p>Back-end adalah engine yang menggerakkan aplikasi di belakang layar. Setiap logika bisnis, pemrosesan data, dan komunikasi database yang tidak terlihat oleh user adalah tanggung jawab back-end developer. Mereka memastikan data tersimpan aman dan terproses dengan efisien.</p>
                        <a href="/Website/blog/02">Read More <i class='bx bx-link-external'></i></a>
                    </div>
                    <!-- Postingan blog ketiga: Full-Stack Developer -->
                    <div class="post">
                        <img src="/Website/public/images/blog-full-stack.gif" alt="">
                        <h3>Full-Stack Developer</h3>
                        <p>Full-stack adalah integrator yang menguasai kedua sisi pengembangan. Setiap integrasi antara tampilan user interface dan logika server adalah tanggung jawab full-stack developer. Mereka dapat membangun aplikasi lengkap dari database hingga UI.</p>
                        <a href="/Website/blog/03">Read More <i class='bx bx-link-external'></i></a>
                    </div>
                    <!-- Postingan blog keempat: DevOps Engineer -->
                    <div class="post">
                        <img src="/Website/public/images/blog-Dev-ops.gif" alt="">
                        <h3>DevOps Engineer</h3>
                        <p>DevOps adalah otomatisator yang menjembatani development dan operations. Setiap proses deployment, scaling, dan monitoring infrastruktur adalah tanggung jawab DevOps engineer. Mereka memastikan aplikasi dapat di-deliver dengan cepat dan stabil.</p>
                        <a href="/Website/blog/04">Read More <i class='bx bx-link-external'></i></a>
                    </div>
                     <!-- Postingan blog kelima: Data Scientist -->
                    <div class="post">
                        <img src="/Website/public/images/blog-data-sains.gif" alt="">
                        <h3>Data Scientist</h3>
                        <p>Data Scientist adalah penjelajah wawasan dari lautan data. Setiap pola tersembunyi, prediksi trend, dan insight bisnis dari data adalah tanggung jawab data scientist. Mereka mengubah data mentah menjadi rekomendasi strategis.
                        </p>
                        <a href="/Website/blog/05">Read More <i class='bx bx-link-external'></i></a>
                    </div>
                    <!-- Postingan blog keenam: Machine Learning Engineer -->
                    <div class="post">
                        <img src="/Website/public/images/blog-ml.gif" alt="">
                        <h3>Machine Learning Engineer</h3>
                        <p>Machine Learning Engineer adalah penerjemah model AI ke dunia nyata. Setiap pipeline data, training model, dan deployment algoritma ke production adalah tanggung jawab ML engineer. Mereka mengubah prototype menjadi solusi AI yang scalable.
                        </p>
                        <a href="/Website/blog/10">Read More <i class='bx bx-link-external'></i></a>
                    </div>
                    <!-- Postingan blog ketujuh: AI Research Scientist -->
                    <div class="post">
                        <img src="/Website/public/images/blog-ai.gif" alt="">
                        <h3>AI Research Scientist</h3>
                        <p>AI Research Scientist adalah perintis batas kemampuan kecerdasan buatan. Setiap algoritma baru, arsitektur neural network inovatif, dan terobosan teoritis adalah tanggung jawab AI research scientist. Mereka mendorong evolusi teknologi AI.</p>
                        <a href="/Website/blog/06">Read More <i class='bx bx-link-external'></i></a>
                    </div>
                     <!-- Postingan blog kedelapan: Mobile Developer -->
                    <div class="post">
                        <img src="/Website/public/images/blog-mobile.gif" alt="">
                        <h3>Mobile Developer</h3>
                        <p>Mobile Developer adalah pembuat pengalaman digital di genggaman tangan. Setiap aplikasi yang diinstall di smartphone, dari iOS hingga Android, adalah tanggung jawab mobile developer. Mereka mengoptimalkan performa untuk perangkat mobile.</p>
                        <a href="/Website/blog/07">Read More <i class='bx bx-link-external'></i></a>
                    </div>
                    <!-- Postingan blog kesembilan: QA Engineer -->
                    <div class="post">
                        <img src="/Website/public/images/blog-QA.gif" alt="">
                        <h3>QA Engineer</h3>
                        <p>QA Engineer adalah penjaga kualitas software. Setiap testing, bug detection, dan pemastian aplikasi berjalan sempurna adalah tanggung jawab QA engineer. Mereka menjadi quality gate sebelum produk sampai ke user.</p>
                        <a href="/Website/blog/08">Read More <i class='bx bx-link-external'></i></a>
                    </div>
                    <!-- Postingan blog kesepuluh: UX/UI Designer -->
                    <div class="post">
                        <img src="/Website/public/images/blog-ui.gif" alt="">
                        <h3>UX/UI Designer</h3>
                        <p>UX/UI Designer adalah perancang pengalaman pengguna yang intuitif. Setiap alur navigasi, tata letak visual, dan interaksi yang menyenangkan adalah tanggung jawab UX/UI designer. Mereka memastikan produk tidak hanya berfungsi tapi juga enak digunakan.</p>
                        <a href="/Website/blog/09">Read More <i class='bx bx-link-external'></i></a>
                    </div>
            </div>
            <!-- Div untuk kategori blog -->
            <div class="cate">
                <h2>Categories</h2>
                <hr>
                <a href="/Website/blog/01">Front-End Developer</a>
                <hr>
                <a href="/Website/blog/02">Back-End Developer</a>
                <hr>
                <a href="/Website/blog/03">Full-Stack Developer</a>
                <hr>
                <a href="/Website/blog/04">DevOps Engineer</a>
                <hr>
                <a href="/Website/blog/05">Data Scientist</a>
                <hr>
                <a href="/Website/blog/10">Machine Learning Engineer</a>
                <hr>
                <a href="/Website/blog/06">AI Research Scientist</a>
                <hr>
                <a href="/Website/blog/07">Mobile Developer</a>
                <hr>
                <a href="/Website/blog/08">QA Engineerr</a>
                <hr>
                <a href="/Website/blog/09">UX/UI Designer</a>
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