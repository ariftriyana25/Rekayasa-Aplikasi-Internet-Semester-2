<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../config/config.php';

class AuthController extends Controller {
    public function login() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (isset($_SESSION['user_id']) || isset($_SESSION['social_id'])) {
            header('Location: /Website/dashboard');
            exit();
        }
        $this->view('auth/login');
    }

    public function loginDosen() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->view('auth/login-dosen');
    }

    public function loginAdmin() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->view('auth/login-admin');
    }

    public function logout() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $redirect = '/Website/login';
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'dosen') {
            $redirect = '/Website/login-dosen';
        }
        $_SESSION = array();
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        header('Location: ' . $redirect);
        exit();
    }

    public function registerDosen() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->view('auth/register-dosen');
    }

    public function resetPassword() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->view('auth/reset-password');
    }

    public function resetPasswordDosen() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->view('auth/reset-password-dosen');
    }
}
?>
