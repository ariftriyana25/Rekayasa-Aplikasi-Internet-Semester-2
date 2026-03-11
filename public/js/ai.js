// Seleksi elemen DOM untuk tombol, konten teks, dan gambar voice
let btn = document.querySelector("#btn3");
let content = document.querySelector("#text");
let voice = document.querySelector("#voice");

// Tambahan: Indikator status
let statusIndicator = document.createElement("div");
statusIndicator.id = "status-indicator";
statusIndicator.style.cssText = "display:none; position:fixed; top:20px; right:20px; background:#4CAF50; color:white; padding:10px; border-radius:5px; z-index:1000; font-size:14px;";
document.body.appendChild(statusIndicator);

// Variabel untuk melacak status
let isSpeaking = false;
let isListening = false;

// Variabel untuk suara perempuan Indonesia
let femaleVoiceId = null;

// Fungsi untuk mencari dan set suara perempuan Indonesia
function setupFemaleVoice() {
    const voices = window.speechSynthesis.getVoices();
    
    // Prioritas suara perempuan Indonesia
    const preferredVoices = [
        // Suara Google Indonesia (perempuan)
        { name: 'Google bahasa Indonesia', lang: 'id-ID' },
        { name: 'Microsoft Elsa - Indonesian (Indonesia)', lang: 'id-ID' },
        { name: 'Microsoft Zira - Indonesian', lang: 'id-ID' },
        { name: 'Google Indonesian Female', lang: 'id-ID' },
        { name: 'id-id-x-isf-network', lang: 'id-ID' }, // ElevenLabs voice
        // Suara perempuan lainnya
        { name: 'female', lang: 'en-US' },
        { name: 'Google UK English Female', lang: 'en-GB' },
        { name: 'Microsoft Zira Desktop', lang: 'en-US' }
    ];
    
    // Cari suara yang sesuai
    for (const prefVoice of preferredVoices) {
        const found = voices.find(voice => 
            voice.name.toLowerCase().includes(prefVoice.name.toLowerCase()) && 
            voice.lang.includes(prefVoice.lang)
        );
        if (found) {
            femaleVoiceId = found;
            console.log("Suara perempuan ditemukan:", found.name, found.lang);
            return found;
        }
    }
    
    // Fallback: cari suara Indonesia
    const indonesianVoice = voices.find(voice => voice.lang === 'id-ID' || voice.lang === 'id');
    if (indonesianVoice) {
        femaleVoiceId = indonesianVoice;
        console.log("Suara Indonesia ditemukan:", indonesianVoice.name);
        return indonesianVoice;
    }
    
    // Fallback: cari suara perempuan
    const anyFemale = voices.find(voice => 
        voice.name.toLowerCase().includes('female') || 
        voice.name.toLowerCase().includes('perempuan') ||
        voice.name.toLowerCase().includes('zira') ||
        voice.gender === 'female'
    );
    
    if (anyFemale) {
        femaleVoiceId = anyFemale;
        console.log("Suara perempuan ditemukan:", anyFemale.name);
        return anyFemale;
    }
    
    console.warn("Tidak ditemukan suara perempuan, menggunakan default");
    return null;
}

// Fungsi untuk menampilkan status
function showStatus(message, type = 'info') {
    statusIndicator.textContent = message;
    statusIndicator.style.display = "block";
    statusIndicator.style.background = type === 'error' ? '#f44336' : 
                                      type === 'success' ? '#4CAF50' : '#2196F3';
    
    clearTimeout(window.statusTimeout);
    window.statusTimeout = setTimeout(() => {
        statusIndicator.style.display = "none";
    }, 2000);
}

// Fungsi untuk membuat browser berbicara dengan suara perempuan Indonesia
function speak(text) {
    return new Promise((resolve, reject) => {
        // Hentikan speech yang sedang berjalan jika ada
        if (window.speechSynthesis.speaking) {
            window.speechSynthesis.cancel();
        }
        
        let text_speak = new SpeechSynthesisUtterance(text);
        
        // Setel bahasa Indonesia
        text_speak.lang = 'id-ID';
        
        // Setel parameter suara untuk perempuan Indonesia
        text_speak.rate = 1.0; // Kecepatan normal untuk kejelasan
        text_speak.volume = 1.0; // Volume maksimal
        text_speak.pitch = 1.3; // Pitch tinggi untuk suara perempuan
        
        // Gunakan suara perempuan jika sudah disetup
        if (femaleVoiceId) {
            text_speak.voice = femaleVoiceId;
        } else {
            // Coba setup suara lagi
            const voice = setupFemaleVoice();
            if (voice) {
                text_speak.voice = voice;
            }
        }
        
        // Event handlers
        text_speak.onstart = function() {
            isSpeaking = true;
            showStatus("Sedang berbicara...", 'info');
        };
        
        text_speak.onend = function() {
            isSpeaking = false;
            setTimeout(() => {
                resolve();
            }, 300);
        };
        
        text_speak.onerror = function(event) {
            isSpeaking = false;
            console.error("Error speech synthesis:", event);
            reject(event);
        };
        
        // Speak
        window.speechSynthesis.speak(text_speak);
    });
}

// Fungsi untuk menyapa pengguna
function wishme() {
    let days = new Date();
    let hours = days.getHours();
    let greeting = "";
    
    if (hours >= 0 && hours < 12) {
        greeting = "Selamat pagi";
    } else if (hours >= 12 && hours < 16) {
        greeting = "Selamat siang";
    } else {
        greeting = "Selamat malam";
    }
    
    greeting += " semuanya. Perkenalkan, nama saya Fira, asisten virtual Universitas Catur Insan Cendekia. Saya dibuat oleh Muhammad Arif Triyana.";
    
    return speak(greeting);
}

// Inisialisasi speech recognition
let SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
let recognition = null;

if (SpeechRecognition) {
    recognition = new SpeechRecognition();
    recognition.continuous = false;
    recognition.interimResults = false;
    recognition.lang = 'id-ID'; // Bahasa Indonesia
    recognition.maxAlternatives = 1;
} else {
    console.error("Speech Recognition tidak didukung");
    showStatus("Browser tidak mendukung voice recognition", 'error');
}

// Event handler untuk speech recognition
if (recognition) {
    recognition.onresult = (event) => {
        let currentIndex = event.resultIndex;
        let transcript = event.results[currentIndex][0].transcript;
        
        content.innerText = transcript;
        takeCommand(transcript.toLowerCase());
    };

    recognition.onerror = (event) => {
        console.error("Recognition error:", event.error);
        
        btn.style.display = "flex";
        voice.style.display = "none";
        isListening = false;
        
        let errorMsg = "Maaf, ada masalah dengan mikrofon.";
        if (event.error === 'no-speech') {
            errorMsg = "Tidak ada suara yang terdeteksi.";
        } else if (event.error === 'audio-capture') {
            errorMsg = "Mikrofon tidak terdeteksi.";
        } else if (event.error === 'not-allowed') {
            errorMsg = "Izin mikrofon ditolak.";
        }
        
        showStatus(errorMsg, 'error');
    };

    recognition.onend = () => {
        btn.style.display = "flex";
        voice.style.display = "none";
        isListening = false;
    };
}

// Event listener untuk tombol klik
btn.addEventListener("click", async () => {
    if (isListening) {
        recognition.stop();
        return;
    }
    
    if (isSpeaking) {
        window.speechSynthesis.cancel();
        isSpeaking = false;
        return;
    }
    
    btn.style.display = "none";
    voice.style.display = "block";
    isListening = true;
    
    showStatus("Silakan berbicara sekarang...", 'info');
    
    setTimeout(() => {
        if (recognition) {
            try {
                recognition.start();
            } catch (error) {
                console.error("Error starting recognition:", error);
                btn.style.display = "flex";
                voice.style.display = "none";
                isListening = false;
                showStatus("Gagal memulai voice recognition", 'error');
            }
        }
    }, 400);
});

// ========== FUNGSI BANTUAN ==========
function guessCurhatIssue(message) {
    if (message.includes("pacar") || message.includes("mantan")) {
        return "Masalah percintaan ya? Jangan khawatir, masih banyak orang baik di luar sana.";
    } else if (message.includes("keluarga")) {
        return "Masalah keluarga memang rumit. Coba komunikasikan dengan baik-baik.";
    } else if (message.includes("kerja") || message.includes("kuliah")) {
        return "Stres pekerjaan atau kuliah? Istirahat yang cukup ya.";
    } else {
        return "Aku di sini untuk mendengarkan. Ceritakan lebih detail lagi.";
    }
}

function getMotivation() {
    const motivations = [
        "Jangan pernah menyerah! Setiap hari adalah kesempatan baru.",
        "Kamu lebih kuat dari yang kamu kira. Percayalah!",
        "Masalah itu sementara, tapi pengalaman akan tetap selamanya.",
        "Teruslah bergerak maju, jangan pernah berhenti berusaha.",
        "Kegagalan adalah batu loncatan menuju kesuksesan."
    ];
    return motivations[Math.floor(Math.random() * motivations.length)];
}

// ========== FUNGSI PROSES PERINTAH ==========
async function takeCommand(message) {
    btn.style.display = "flex";
    voice.style.display = "none";
    
    if (!message || message.trim().length === 0) {
        await speak("Maaf, suara Anda tidak terdengar. Coba lagi ya.");
        return;
    }
    
    try {
        // ========== SAPAAN ==========
        if (message.includes("hello") || message.includes("hai") || message.includes("halo") || 
            message.includes("hei") || message.includes("hi ") || message.includes("perkenalkan")) {
            
            await wishme();
            await speak("Ada yang bisa saya bantu hari ini?");
        
        // ========== WEBSITE ==========
        } else if (message.includes("buka youtube")) {
            await speak("Membuka YouTube untuk Anda.");
            window.open("https://www.youtube.com/", "_blank");
        
        } else if (message.includes("buka facebook")) {
            await speak("Membuka Facebook sekarang.");
            window.open("https://www.facebook.com/", "_blank");
        
        } else if (message.includes("buka instagram")) {
            await speak("Membuka Instagram, tunggu sebentar.");
            window.open("https://www.instagram.com/", "_blank");
        
        } else if (message.includes("buka spotify")) {
            await speak("Membuka Spotify, siapkan musik favorit Anda.");
            window.open("https://www.spotify.com/", "_blank");
        
        } else if (message.includes("buka kalkulator")) {
            await speak("Membuka kalkulator untuk perhitungan.");
            try { window.open("calculator://"); } catch {}
        
        } else if (message.includes("buka whatsapp")) {
            await speak("Membuka WhatsApp, cek pesan Anda.");
            try { window.open("whatsapp://"); } catch {}
        
        // ========== WAKTU ==========
        } else if (message.includes("jam berapa") || message.includes("jam sekarang")) {
            let time = new Date().toLocaleTimeString('id-ID', { 
                hour: '2-digit', 
                minute: '2-digit',
                hour12: false 
            });
            await speak(`Sekarang pukul ${time}`);
        
        } else if (message.includes("tanggal berapa") || message.includes("tanggal sekarang")) {
            let date = new Date().toLocaleDateString('id-ID', { 
                weekday: 'long',
                day: 'numeric', 
                month: 'long', 
                year: 'numeric' 
            });
            await speak(`Hari ini ${date}`);
        
        // ========== APLIKASI ==========
        } else if (message.includes("coding") || message.includes("ngoding")) {
            await speak("Membuka text editor untuk programming.");
            setTimeout(() => window.location.href = "editor.html", 800);
        
        } else if (message.includes("musik galau") || message.includes("lagu galau")) {
            await speak("Ini lagu galau rekomendasi untuk Anda.");
            setTimeout(() => window.open("https://youtu.be/Zj4liOF8LpU", "_blank"), 800);
        
        } else if (message.includes("musik dj") || message.includes("lagu dj")) {
            await speak("Siap-siap joget! Musik DJ akan diputar.");
            setTimeout(() => window.open("https://youtu.be/Wscix--hwkA", "_blank"), 800);
        
        } else if (message.includes("berita")) {
            await speak("Membuka berita terkini dari Google News.");
            window.open("https://news.google.com/", "_blank");
        
        } else if (message.includes("mau belajar") || message.includes("kursus")) {
            await speak("Mari belajar bersama di halaman kursus kami.");
            setTimeout(() => window.location.href = "course.html", 800);
        
        } else if (message.includes("blogger") || message.includes("artikel")) {
            await speak("Membuka halaman blog untuk artikel informatif.");
            setTimeout(() => window.location.href = "blog.html", 800);
        
        } else if (message.includes("makalah")) {
            await speak("Ini adalah makalah kelompok kami. Silakan dibaca.");
            window.open("https://drive.google.com/file/d/1YxvEfkWXDe9zkjndvmo6ajRMKOnEs-w2/view", "_blank");
        
        // ========== TENTANG UCIC ==========
        // 1. PENGERTIAN UCIC
        } else if (
            (message.includes("apa itu universitas catur insan cendikia") ||
            message.includes("apa itu universitas catur insan cendekia") ||
            message.includes("apa itu ucic") ||
            message.includes("apa itu cic") ||
            message.includes("jelaskan universitas catur insan cendikia") ||
            message.includes("jelaskan universitas catur insan cendekia") ||
            message.includes("jelaskan ucic") ||
            message.includes("jelaskan cic")) &&
            !message.includes("logo") &&
            !message.includes("rektor") &&
            !message.includes("jurusan") &&
            !message.includes("lokasi") &&
            !message.includes("visi")
        ) {
            await speak("Universitas Catur Insan Cendekia adalah perguruan tinggi di Cirebon.");
            setTimeout(async () => {
                await speak("Berdiri sejak tahun 1999 dengan fokus pada teknologi dan kewirausahaan.");
            }, 1500);
        
        // 2. LOKASI UCIC
        } else if (
            message.includes("lokasi universitas catur insan cendikia") ||
            message.includes("lokasi universitas catur insan cendekia") ||
            message.includes("lokasi ucic") ||
            message.includes("lokasi cic") ||
            message.includes("alamat universitas catur insan cendikia") ||
            message.includes("alamat universitas catur insan cendekia") ||
            message.includes("alamat ucic") ||
            message.includes("alamat cic")
        ) {
            await speak("Universitas Catur Insan Cendekia berada di Jalan Kesambi Nomor 202.");
            setTimeout(async () => {
                await speak("Tepatnya di Kelurahan Drajat, Kecamatan Kesambi, Kota Cirebon.");
            }, 1500);
        
        // 3. JURUSAN UCIC
        } else if (
            message.includes("jurusan universitas catur insan cendikia") ||
            message.includes("jurusan universitas catur insan cendekia") ||
            message.includes("jurusan ucic") ||
            message.includes("jurusan cic") ||
            message.includes("program studi universitas catur insan cendikia") ||
            message.includes("program studi universitas catur insan cendekia") ||
            message.includes("program studi ucic") ||
            message.includes("program studi cic")
        ) {
            await speak("UCIC memiliki tiga fakultas utama.");
            setTimeout(async () => {
                await speak("Fakultas Ekonomi dan Bisnis, Fakultas Teknologi Informasi, dan Fakultas Pendidikan dan Sains.");
            }, 1500);
        
        // 4. VISI MISI UCIC
        } else if (
            message.includes("visi universitas catur insan cendikia") ||
            message.includes("visi universitas catur insan cendekia") ||
            message.includes("visi ucic") ||
            message.includes("visi cic") ||
            message.includes("misi universitas catur insan cendikia") ||
            message.includes("misi universitas catur insan cendekia") ||
            message.includes("misi ucic") ||
            message.includes("misi cic")
        ) {
            await speak("Visi UCIC adalah menjadi universitas unggul di bidang teknologi dan kewirausahaan.");
            setTimeout(async () => {
                await speak("Misi UCIC menghasilkan lulusan yang mampu beradaptasi dengan perkembangan zaman.");
            }, 1500);
        
        // 5. CIC GREAT
        } else if (
            message.includes("cic great") ||
            message.includes("jelaskan cic great") ||
            message.includes("apa itu cic great")
        ) {
            await speak("CIC GREAT adalah nilai-nilai inti Universitas Catur Insan Cendekia.");
            setTimeout(async () => {
                await speak("Singkatan dari Creativity, Initiative, Critical Thinking, Grit, Respectful, Entrepreneurship, Accountable, dan Teamwork.");
            }, 1500);
        
        // 6. REKTOR UCIC - JAWABAN SPESIFIK
        } else if (
            message.includes("rektor universitas catur insan cendikia") ||
            message.includes("rektor universitas catur insan cendekia") ||
            message.includes("rektor ucic") ||
            message.includes("rektor cic") ||
            message.includes("nama rektor universitas catur insan cendikia") ||
            message.includes("nama rektor universitas catur insan cendekia") ||
            message.includes("nama rektor ucic") ||
            message.includes("nama rektor cic")
        ) {
            await speak("Rektor Universitas Catur Insan Cendekia adalah Association Professor Doktor Chandra Lukita.");
            setTimeout(async () => {
                await speak("Beliau memiliki latar belakang pendidikan di bidang ekonomi, manajemen, dan teknologi informasi.");
            }, 1500);
        
        // 7. LOGO UCIC - JAWABAN SPESIFIK
        } else if (
            message.includes("logo universitas catur insan cendikia") ||
            message.includes("logo universitas catur insan cendekia") ||
            message.includes("logo ucic") ||
            message.includes("logo cic") ||
            message.includes("makna logo universitas catur insan cendikia") ||
            message.includes("makna logo universitas catur insan cendekia") ||
            message.includes("makna logo ucic") ||
            message.includes("makna logo cic")
        ) {
            await speak("Logo Universitas Catur Insan Cendekia berbentuk perisai dengan warna biru dan emas.");
            setTimeout(async () => {
                await speak("Perisai melambangkan perlindungan dan kestabilan institusi pendidikan.");
            }, 1500);
            setTimeout(async () => {
                await speak("Warna biru berarti kepercayaan dan profesionalisme, emas berarti keunggulan.");
            }, 3000);
        
        // ========== DOSEN ==========
        } else if (
            message.includes("profil instagram pak bambang") ||
            message.includes("instagram pak bambang") ||
            message.includes("dosen bambang")
        ) {
            await speak("Berikut profil Instagram Pak Bambang, dosen pemrograman internet UCIC.");
            window.open("https://www.instagram.com/bammss_/", "_blank");
        
        // ========== HUMOR ==========
        } else if (
            message.includes("orang terganteng") ||
            message.includes("paling ganteng")
        ) {
            await speak("Tentu saja yang paling ganteng adalah Muhammad Arif Triyana, pembuat saya!");
        
        // ========== PENUTUP ==========
        } else if (
            message.includes("selesai presentasi") ||
            message.includes("penutup")
        ) {
            await speak("Terima kasih banyak atas perhatiannya.");
            setTimeout(async () => {
                await speak("Wassalamualaikum warohmatullahi wabarokatuh.");
            }, 1500);
        
        // ========== CURHAT ==========
        } else if (message.includes("curhat") || message.includes("sedih")) {
            let response = guessCurhatIssue(message);
            await speak(response);
        
        // ========== UMUM ==========
        } else if (message.includes("motivasi")) {
            await speak(getMotivation());
        
        } else if (message.includes("fakta menarik")) {
            await speak("Fakta menarik: Indonesia memiliki lebih dari 17.000 pulau.");
        
        } else if (message.includes("terima kasih")) {
            await speak("Sama-sama, senang bisa membantu Anda.");
        
        } else if (message.includes("siapa kamu")) {
            await speak("Saya Fira, asisten virtual perempuan dari Universitas Catur Insan Cendekia.");
        
        // ========== DEFAULT ==========
        } else {
            await speak(`Saya akan mencari informasi tentang "${message}" di internet.`);
            setTimeout(() => {
                window.open(`https://www.google.com/search?q=${encodeURIComponent(message)}`, "_blank");
            }, 800);
        }
    } catch (error) {
        console.error("Error processing command:", error);
        await speak("Maaf, terjadi kesalahan. Silakan coba lagi.");
    }
}

// ========== INISIALISASI ==========
window.addEventListener('load', function() {
    console.log("Asisten Virtual Fira siap membantu!");
    showStatus("Klik tombol mikrofon untuk mulai berbicara", 'info');
    
    // Setup suara perempuan
    setupFemaleVoice();
    
    // Coba load voices jika belum
    if (window.speechSynthesis.getVoices().length === 0) {
        window.speechSynthesis.addEventListener('voiceschanged', function() {
            setupFemaleVoice();
        });
    }
});

// Fungsi untuk menghentikan pembicaraan
function stopSpeaking() {
    if (window.speechSynthesis.speaking) {
        window.speechSynthesis.cancel();
        isSpeaking = false;
        showStatus("Pembicaraan dihentikan", 'info');
    }
}

// Shortcut keyboard
document.addEventListener('keydown', function(event) {
    // Space untuk mikrofon
    if (event.code === 'Space' && !event.target.matches('input, textarea')) {
        event.preventDefault();
        btn.click();
    }
    
    // Escape untuk berhenti
    if (event.code === 'Escape') {
        stopSpeaking();
        if (recognition && isListening) {
            recognition.stop();
        }
    }
});

// CSS untuk tampilan
const style = document.createElement('style');
style.textContent = `
    @keyframes voice-pulse {
        0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(33, 150, 243, 0.7); }
        70% { transform: scale(1.05); box-shadow: 0 0 0 10px rgba(33, 150, 243, 0); }
        100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(33, 150, 243, 0); }
    }
    
    #voice {
        animation: voice-pulse 2s infinite;
        border-radius: 50%;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .listening #voice {
        animation: voice-pulse 1s infinite;
        background-color: #2196F3;
    }
    
    #status-indicator {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        font-weight: 500;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
`;
document.head.appendChild(style);