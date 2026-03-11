<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact</title>
    <!-- Favicon halaman menggunakan logo UCIC -->
    <link rel="shortcut icon" href="/Website/public/images/UCIC L.png">
    <!-- Link ke file CSS utama untuk styling halaman -->
    <link rel="stylesheet" href="/Website/public/css/style.css">
    <!-- Link ke pustaka ikon Boxicons -->
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <!-- Link ke pustaka ikon Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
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
                <li><a href="course">COURSES</a></li>
                <li><a href="#" class="active">CONTACT</a></li>
            </ul>
            <!-- Bagian kanan header dengan tombol login dan ikon menu -->
            <div class="right">
                <a href="/Website/login" data-aos="fade-down" data-aos-duration="1500" class="btn">LOG IN</a>
                <div class="bx bx-menu" id="menu-icon"></div>
            </div>
        </header>
        <!-- Section utama untuk konten contact -->
        <main>
            <section id='contact'>
                <!-- Bagian informasi kontak dengan deskripsi dan detail -->
                <div class="getin">
                    <h2>Kami Siap Membantu</h2>
                    <p>Punya pertanyaan tentang informasi atau layanan kami? Tim kami siap menjawab dan memberikan
                        solusi terbaik untuk kebutuhan Anda. Jangan ragu untuk kami melalui informasi di bawah ini.</p>
                    <div class="getin-details">
                        <h3>Alamat</h3>
                        <div>
                            <i class='bx bxs-map get'></i>
                            <p> Jl. Kesambi No. 202, Drajat, Kesambi, Cirebon City, West Java 45133</p>
                        </div>
                        <h3>Telepon</h3>
                        <div>
                            <i class='bx bxs-phone get'></i>
                            <p> Telephone: +62 231-200418 <br> PMB Info: +6289512314188</p>
                        </div>
                        <h3>Suport</h3>
                        <div>
                            <i class='bx bxs-message-detail get'></i>
                            <p>Email: info@cic.ac.id</p>
                        </div>
                        <h3>Follow Us</h3>
                        <!-- Ikon sosial media untuk mengikuti UCIC -->
                        <div class="footer-icon">
                            <a href="https://www.facebook.com/share/19rVrFvkq7/"><i
                                    class='bx bxl-facebook-square'></i></a>
                            <a
                                href="https://www.instagram.com/universitas_cic?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw=="><i
                                    class='bx bxl-instagram-alt'></i></a>
                            <a href="https://www.linkedin.com/company/universitas-catur-insan-cendekia/"><i
                                    class='bx bxl-linkedin-square'></i></a>
                            <a href="https://youtube.com/@universitascic?si=lBykQgbTBBMNSChj"><i
                                    class='bx bxl-youtube'></i></a>
                        </div>
                    </div>
                </div>
                <!-- Formulir kontak untuk mengirim pesan -->
                <div class="form">
                    <h4>Hubungi Sobat Catur Insan Cendikia 😉</h4>
                    <p>Punya ide menarik atau ingin berkolaborasi? Hubungi kami!</p>
                    <form id="contactForm" onsubmit="submitContactForm(event)">
                        <div class="form-row">
                            <input type="text" placeholder="Nama Anda" id="contactName" required>
                            <input type="email" placeholder="Email" id="contactEmail" required>
                        </div>
                        <div class="form-col">
                            <input type="text" placeholder="Subjek" id="contactSubject" required>
                        </div>
                        <div class="form-col">
                            <textarea id="contactMessage" col="30" rows="8" placeholder="Apa yang ingin anda sampaikan?"
                                required></textarea>
                        </div>
                        <div class="form-col">
                            <button type="submit" class="black">Kirim Pesan</button>
                            <div class="popup" id="popup">
                                <img src="/Website/public/images/Maskot_great.png" alt="Success Icon">
                                <h2>Terima kasih!</h2>
                                <p>🎊 Woohoo! <br> Data kamu sudah nyampe ke server kami. Kamu keren banget 😎</p>
                                <button type="button" onclick="closePopup()">OK</button>
                            </div>
                        </div>
                    </form>
                </div>
            </section>
        </main>
    </div>

    <!-- Section peta dengan desain baru -->
    <section id="map">
        

        <iframe
            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3962.2951480363135!2d108.55324639999998!3d-6.7338012!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e6f1d8ebc133e3f%3A0x91385801f5822049!2sUniversitas%20Catur%20Insan%20Cendekia%20(CIC)!5e0!3m2!1sid!2sid!4v1760251975269!5m2!1sid!2sid"
            allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">
        </iframe>

        <div class="map-overlay-card">
            <h3>Alamat Kampus Kami</h3>
            <p>Jl. Kesambi No. 202, Drajat, Kesambi,<br>Kota Cirebon, Jawa Barat 45133</p>
            <a href="https://maps.app.goo.gl/9D4EB6RDjRS6iW31A" target="_blank">
                Buka di Google Maps
            </a>
        </div>
    </section>

    <!-- Section footer dengan informasi kampus dan link -->
    <section class="footer">
        <!-- Kolom pertama: logo, copyright, dan ikon sosial media -->
        <div class="sec-1">
            <img src="/Website/public/images/footer logo.png" alt="">
            <p>Copyright &copy; 2025 rights reserved | made by Muhammad Arif Triyana</p>
            <div class="footer-icon">
                <a href="https://www.facebook.com/share/19rVrFvkq7/"><i class='bx bxl-facebook-square'></i></a>
                <a href="https://www.instagram.com/universitas_cic?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw=="
                    class="active"><i class='bx bxl-instagram-alt'></i></a>
                <a href="https://www.linkedin.com/company/universitas-catur-insan-cendekia/"><i
                        class='bx bxl-linkedin-square'></i></a>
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
            <li><a href="https://jad.lldikti4.id/login">Academic Position Information System for Lecturers at LLDikti
                    Refion IV</a></li>
            <hr>
            <li><a href="https://lldikti4.kemdiktisaintek.go.id/">LLDIKTI Region IV - Level IV Educational Service
                    Institution</a></li>
            <hr>
            <li><a href="https://pddikti.kemdiktisaintek.go.id/">Forlap Dikti</a></li>
        </div>
        <!-- Kolom keempat: kontak -->
        <div class="sec-4">
            <h4><i class='bx bxs-contact'></i>Contact Us</h4>
            <li><a href="https://maps.app.goo.gl/9D4EB6RDjRS6iW31A?g_st=aw">Jl. Kesambi No. 202, Drajat, Kesambi,
                    Cirebon City, West Java 45133</a></li>
            <hr>
            <li><a href="#">Telephone: +62 231-200418</li>
            <hr>
            <li><a
                    href="https://api.whatsapp.com/send/?phone=6281216700519&text=Halo+kak%2C+saya+ingin+bertanya+tanya+berkaitan+dengan+UCIC&type=phone_number&app_absent=0">PMB
                    Info: +6289512314188</a></li>
            <hr>
            <li><a href="#">Email: info@cic.ac.id</a></li>
        </div>
    </section>
    <!-- Script JavaScript untuk interaktivitas halaman -->
    <script src="/Website/public/js/java.js"></script>
    <script defer src="/Website/public/js/java2.js"></script>
    <script>
        function submitContactForm(event) {
            event.preventDefault();

            const name = document.getElementById('contactName').value.trim();
            const email = document.getElementById('contactEmail').value.trim();
            const subject = document.getElementById('contactSubject').value.trim();
            const message = document.getElementById('contactMessage').value.trim();

            if (!name || !email || !subject || !message) {
                alert('Semua field wajib diisi!');
                return;
            }

            fetch('/Website/api/contact-form.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'contact',
                    name: name,
                    email: email,
                    subject: subject,
                    message: message
                })
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        openPopup();
                        document.getElementById('contactForm').reset();
                    } else {
                        alert('Gagal: ' + data.message);
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Terjadi kesalahan saat mengirim pesan');
                });
        }
    </script>
</body>

</html>