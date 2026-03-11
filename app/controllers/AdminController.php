<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../config/config.php';

class AdminController extends Controller {
    public function index() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('admin/dashboard');
    }
    public function config() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('admin/config');
    }
    public function setup() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('admin/setup');
    }
    public function users() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('admin/users');
    }
    public function logs() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('admin/logs');
    }
    public function logout() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('admin/logout');
    }
    public function checkEmailLog() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('admin/check-email-log');
    }
    public function clearEmailLog() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('admin/clear-email-log');
    }
}
?>
