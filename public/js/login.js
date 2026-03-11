// Mendapatkan elemen container yang berisi form login dan registrasi
const container = document.querySelector('.container');
// Mendapatkan tombol register dari panel toggle
const registerBtn = document.querySelector('.register-btn');
// Mendapatkan tombol login dari panel toggle
const loginBtn = document.querySelector('.login-btn');

// Menambahkan event listener untuk tombol register
// Ketika tombol register diklik, tambahkan class 'active' ke container
// Ini akan mengubah tampilan untuk menampilkan form registrasi
registerBtn.addEventListener('click', () => {
    container.classList.add('active');
});
// Menambahkan event listener untuk tombol login
// Ketika tombol login diklik, hapus class 'active' dari container
// Ini akan mengubah tampilan kembali ke form login
loginBtn.addEventListener('click', () => {
    container.classList.remove('active');
});

// =============================
// Utility Functions untuk menampilkan pesan
// =============================
function showMessage(formId, message, type) {
    const messageDiv = document.getElementById(formId + 'Message');
    if (messageDiv) {
        messageDiv.textContent = message;
        messageDiv.className = 'message ' + type;
        messageDiv.style.display = 'block';

        // Sembunyikan pesan setelah 5 detik
        setTimeout(() => {
            messageDiv.style.display = 'none';
        }, 5000);
    } else {
        // Fallback jika message div tidak ditemukan
        alert(message);
    }
}

// =============================
// Validasi email
// =============================
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// =============================
// Inisialisasi saat halaman dimuat
// =============================
document.addEventListener('DOMContentLoaded', function () {
    console.log('Login system initialized successfully');

    // Initialize SweetAlert2 dengan custom settings
    const Toast = Swal.mixin({
        toast: true,
        position: "top-end",
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.onmouseenter = Swal.stopTimer;
            toast.onmouseleave = Swal.resumeTimer;
        }
    });

    // Function untuk menampilkan popup error
    function showErrorPopup(message) {
        Swal.fire({
            title: 'Oops...',
            html: `
                <div style="text-align: center;">
                    <div style="font-size: 60px; color: #f44336; margin-bottom: 20px;">
                        <i class='bx bxs-error-alt'></i>
                    </div>
                    <p style="font-size: 16px;">${message}</p>
                </div>
            `,
            icon: 'error',
            confirmButtonText: 'Mengerti',
            confirmButtonColor: '#f44336',
            background: '#f8f9fa',
            color: '#333'
        });
    }

    // Function untuk menampilkan popup info
    function showInfoPopup(message) {
        Swal.fire({
            title: 'Informasi',
            html: `
                <div style="text-align: center;">
                    <div style="font-size: 60px; color: #2196F3; margin-bottom: 20px;">
                        <i class='bx bxs-info-circle'></i>
                    </div>
                    <p style="font-size: 16px;">${message}</p>
                </div>
            `,
            icon: 'info',
            confirmButtonText: 'Mengerti',
            confirmButtonColor: '#2196F3',
            background: '#f8f9fa',
            color: '#333'
        });
    }

    // Function untuk menampilkan popup success
    function showSuccessPopup(message) {
        Toast.fire({
            icon: 'success',
            title: message
        });
    }

    // Function untuk validasi email
    function isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }

    // =============================
    // Forgot Password Functions
    // =============================

    // Function untuk menampilkan popup lupa password
    function showForgotPassword() {
        Swal.fire({
            title: 'Lupa Password',
            html: `
                <div style="text-align: center;">
                    <div style="font-size: 60px; color: #FF9800; margin-bottom: 20px;">
                        <i class='bx bxs-key'></i>
                    </div>
                    <p style="font-size: 16px; margin-bottom: 20px;">Masukkan email terdaftar Anda untuk reset password</p>
                    <input type="email" id="forgotEmail" class="swal2-input" placeholder="Email Anda" style="width: 80%;">
                    <p style="font-size: 12px; color: #666; margin-top: 10px;">
                        Link reset password akan dikirim ke email Anda.
                    </p>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Kirim Link Reset',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#FF9800',
            background: '#f8f9fa',
            color: '#333',
            preConfirm: () => {
                const email = Swal.getPopup().querySelector('#forgotEmail').value;
                if (!email || !isValidEmail(email)) {
                    Swal.showValidationMessage('Masukkan email yang valid!');
                    return false;
                }
                return { email: email };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // Kirim request reset password
                sendForgotPasswordRequest(result.value.email);
            }
        });
    }

    // Function untuk mengirim request lupa password
    async function sendForgotPasswordRequest(email) {
        // Show loading
        Swal.fire({
            title: 'Mengirim link reset...',
            text: 'Mohon tunggu sebentar',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        try {
            const response = await fetch('api/forgot-password.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    email: email
                })
            });

            const result = await response.json();

            Swal.close();

            if (result.success) {
                showForgotPasswordSuccess(email, result.reset_link);
            } else {
                showErrorPopup(result.message || 'Gagal mengirim link reset');
            }
        } catch (error) {
            Swal.close();
            showErrorPopup('Error: Tidak dapat terhubung ke server');
            console.error('Forgot password error:', error);
        }
    }

    // Function untuk menampilkan popup lupa password berhasil
    function showForgotPasswordSuccess(email, resetLink) {
        // Untuk demo, tampilkan link reset secara langsung
        // Di production, ini tidak ditampilkan
        const isLocalhost = window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';

        let htmlContent = `
            <div style="text-align: center;">
                <div style="font-size: 60px; color: #4CAF50; margin-bottom: 20px;">
                    <i class='bx bxs-envelope'></i>
                </div>
                <p style="font-size: 16px;">Link reset password telah dikirim ke <strong>${email}</strong></p>
                <p style="font-size: 14px; color: #666;">Silakan cek inbox atau spam folder Anda.</p>
        `;

        // Hanya tampilkan link di localhost untuk debugging
        if (isLocalhost && resetLink) {
            htmlContent += `
                <div style="background: #f8f9fa; padding: 15px; border-radius: 10px; margin: 15px 0;">
                    <p style="font-size: 12px; color: #666; margin-bottom: 5px;">
                        <strong>Untuk DEMO di localhost:</strong>
                    </p>
                    <a href="${resetLink}" target="_blank" style="color: #4e6aff; font-size: 12px; word-break: break-all;">
                        ${resetLink}
                    </a>
                    <p style="font-size: 11px; color: #888; margin-top: 5px;">
                        Klik link di atas untuk reset password
                    </p>
                </div>
            `;
        }

        htmlContent += `</div>`;

        Swal.fire({
            title: 'Link Terkirim!',
            html: htmlContent,
            icon: 'success',
            confirmButtonText: 'Mengerti',
            confirmButtonColor: '#4CAF50',
            background: '#f8f9fa',
            color: '#333',
            showCancelButton: isLocalhost && resetLink,
            cancelButtonText: 'Buka Link Reset',
            cancelButtonColor: '#2196F3'
        }).then((result) => {
            if (result.dismiss === Swal.DismissReason.cancel && resetLink) {
                // Buka link reset di tab baru
                window.open(resetLink, '_blank');
            }
        });
    }

    // =============================
    // Login Form Functions
    // =============================

    // Function untuk melakukan login
    async function performLogin() {
        const username = document.getElementById('loginUsername').value;
        const password = document.getElementById('loginPassword').value;

        // Validasi sederhana
        if (!username || !password) {
            showErrorPopup('Silakan isi username dan password!');
            return;
        }

        // Show loading
        Swal.fire({
            title: 'Logging in...',
            text: 'Mohon tunggu sebentar',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        try {
            const response = await fetch('api/login.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    username: username,
                    password: password
                })
            });

            const result = await response.json();

            if (result.success) {
                showLoginSuccess(username);
            } else {
                Swal.close();
                showErrorPopup(result.message || 'Username atau password salah');
            }
        } catch (error) {
            Swal.close();
            showErrorPopup('Error: Tidak dapat terhubung ke server');
            console.error('Login error:', error);
        }
    }

    // Function untuk menampilkan popup login berhasil
    function showLoginSuccess(username) {
        Swal.fire({
            title: 'Login Berhasil!',
            html: `
                <div style="text-align: center;">
                    <div style="font-size: 60px; color: #4CAF50; margin-bottom: 20px;">
                        <i class='bx bxs-check-circle'></i>
                    </div>
                    <p style="font-size: 18px; margin-bottom: 10px;">Selamat datang kembali, <strong>${username}</strong>!</p>
                    <p style="font-size: 14px; color: #666;">Anda akan diarahkan ke dashboard...</p>
                </div>
            `,
            icon: 'success',
            showConfirmButton: false,
            timer: 2000,
            timerProgressBar: true,
            background: '#f8f9fa',
            color: '#333',
            backdrop: 'rgba(0, 0, 0, 0.4)',
            didClose: () => {
                // Redirect to dashboard
                window.location.href = 'dashboard.php';
            }
        });
    }

    // =============================
    // Registration Form Functions
    // =============================

    // Function untuk melakukan registrasi
    async function performRegistration() {
        const fullName = document.getElementById('registerUsername').value;
        const email = document.getElementById('registerEmail').value;
        const password = document.getElementById('registerPassword').value;

        // Validasi sederhana
        if (!fullName || !email || !password) {
            showErrorPopup('Silakan isi semua field!');
            return;
        }

        if (password.length < 6) {
            showErrorPopup('Password minimal 6 karakter!');
            return;
        }

        if (!isValidEmail(email)) {
            showErrorPopup('Format email tidak valid!');
            return;
        }

        // Show loading
        Swal.fire({
            title: 'Membuat akun...',
            text: 'Mohon tunggu sebentar',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        try {
            const response = await fetch('api/register.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    full_name: fullName,
                    email: email,
                    password: password
                })
            });

            const result = await response.json();

            if (result.success) {
                Swal.close();
                // PERBAIKAN: Panggil function baru untuk success
                showRegistrationSuccessNew(fullName, email);
            } else {
                Swal.close();
                // PERBAIKAN: Handle pesan error dengan lebih spesifik
                if (result.message && (result.message.includes('sudah terdaftar') ||
                    result.message.includes('already registered') ||
                    result.message.includes('Duplicate entry'))) {
                    showUserExistsPopup(result.message);
                } else {
                    showErrorPopup(result.message || 'Terjadi kesalahan saat registrasi');
                }
            }
        } catch (error) {
            Swal.close();
            showErrorPopup('Error: Tidak dapat terhubung ke server');
            console.error('Registration error:', error);
        }
    }

    // PERBAIKAN: Function baru untuk menampilkan popup jika user sudah ada
    function showUserExistsPopup(message) {
        Swal.fire({
            title: 'Akun Sudah Terdaftar',
            html: `
                <div style="text-align: center;">
                    <div style="font-size: 60px; color: #FF9800; margin-bottom: 20px;">
                        <i class='bx bxs-user-check'></i>
                    </div>
                    <p style="font-size: 16px; margin-bottom: 10px;">${message}</p>
                    <p style="font-size: 14px; color: #666;">Silakan login dengan akun yang sudah ada.</p>
                </div>
            `,
            icon: 'warning',
            confirmButtonText: 'Ke Halaman Login',
            confirmButtonColor: '#4e6aff',
            background: '#f8f9fa',
            color: '#333',
            showCancelButton: true,
            cancelButtonText: 'Tutup',
            cancelButtonColor: '#6c757d'
        }).then((result) => {
            if (result.isConfirmed) {
                // Switch to login form
                const container = document.querySelector('.container');
                container.classList.remove('active');

                // Set username in login form
                document.getElementById('loginUsername').value = document.getElementById('registerUsername').value;

                // Clear register form
                document.getElementById('registerForm').reset();

                // Show info toast
                Toast.fire({
                    icon: 'info',
                    title: 'Silakan login dengan akun Anda'
                });
            }
        });
    }

    // PERBAIKAN: Function untuk menampilkan popup registrasi berhasil (versi baru)
    function showRegistrationSuccessNew(username, email) {
        Swal.fire({
            title: 'Registrasi Berhasil!',
            html: `
                <div style="text-align: center;">
                    <div style="font-size: 60px; color: #4CAF50; margin-bottom: 20px;">
                        <i class='bx bxs-check-circle'></i>
                    </div>
                    <p style="font-size: 16px; margin-bottom: 10px;">Akun berhasil dibuat dan tersimpan di database!</p>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 10px; margin: 15px 0; text-align: left;">
                        <p style="margin: 8px 0; font-size: 14px;">
                            <strong>Nama:</strong> <span style="color: #4e6aff;">${username}</span>
                        </p>
                        <p style="margin: 8px 0; font-size: 14px;">
                            <strong>Email:</strong> <span style="color: #4e6aff;">${email}</span>
                        </p>
                        <p style="margin: 8px 0; font-size: 14px;">
                            <strong>Status:</strong> <span style="color: #28a745;">✓ Email sudah terdaftar di sistem</span>
                        </p>
                    </div>
                    <p style="font-size: 14px; color: #666;">Silakan login dengan akun baru Anda.</p>
                </div>
            `,
            icon: 'success',
            confirmButtonText: 'Lanjutkan Login',
            confirmButtonColor: '#4e6aff',
            background: '#f8f9fa',
            color: '#333',
            showCancelButton: true,
            cancelButtonText: 'Tutup',
            cancelButtonColor: '#6c757d'
        }).then((result) => {
            if (result.isConfirmed) {
                // Switch to login form
                const container = document.querySelector('.container');
                container.classList.remove('active');

                // Set username in login form
                document.getElementById('loginUsername').value = username;

                // Clear register form
                document.getElementById('registerForm').reset();

                // Show success toast
                Toast.fire({
                    icon: 'info',
                    title: 'Silakan login dengan akun baru Anda'
                });
            }
        });
    }

    // =============================
    // Social Login Functions
    // =============================

    // Function untuk menampilkan popup login sosial
    function showSocialLoginPopup(provider) {
        const providerNames = {
            'google': 'Google',
            'github': 'GitHub'
        };

        const providerIcons = {
            'google': 'bxl-google',
            'github': 'bxl-github'
        };

        const providerColors = {
            'google': '#4285F4',
            'github': '#333'
        };

        Swal.fire({
            title: `Login dengan ${providerNames[provider]}`,
            html: `
                <div style="text-align: center;">
                    <div style="font-size: 60px; color: ${providerColors[provider]}; margin-bottom: 20px;">
                        <i class='bx ${providerIcons[provider]}'></i>
                    </div>
                    <p style="font-size: 16px;">Anda akan dialihkan ke halaman login ${providerNames[provider]}.</p>
                    <p style="font-size: 14px; color: #666;">Pastikan Anda sudah memiliki akun ${providerNames[provider]}.</p>
                </div>
            `,
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: 'Lanjutkan',
            cancelButtonText: 'Batal',
            confirmButtonColor: providerColors[provider],
            background: '#f8f9fa',
            color: '#333',
            backdrop: 'rgba(0, 0, 0, 0.4)'
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading
                Swal.fire({
                    title: 'Mengarahkan...',
                    text: `Membuka ${providerNames[provider]}`,
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                // Redirect to OAuth URL setelah delay singkat
                setTimeout(() => {
                    window.location.href = `api/oauth-login.php?provider=${provider}`;
                }, 1000);
            }
        });
    }

    // =============================
    // Event Listeners Setup
    // =============================

    // Cek jika ada error atau message di URL
    const urlParams = new URLSearchParams(window.location.search);
    const error = urlParams.get('error');
    const message = urlParams.get('message');
    const success = urlParams.get('success');

    if (error) {
        showErrorPopup(decodeURIComponent(error));
    }
    if (message) {
        showInfoPopup(decodeURIComponent(message));
    }
    if (success) {
        showSuccessPopup(decodeURIComponent(success));
    }

    // Handle login form submission
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function (e) {
            e.preventDefault();
            performLogin();
        });
    }

    // Handle register form submission
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function (e) {
            e.preventDefault();
            performRegistration();
        });
    }

    // Add click handler untuk forgot password link
    const forgotLink = document.querySelector('.forgot-link a');
    if (forgotLink) {
        forgotLink.addEventListener('click', function (e) {
            e.preventDefault();
            showForgotPassword();
        });
    }

    // Add click handler untuk social icons
    document.querySelectorAll('.social-icons a').forEach(link => {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            const provider = this.getAttribute('href').split('provider=')[1];
            showSocialLoginPopup(provider);
        });
    });
});