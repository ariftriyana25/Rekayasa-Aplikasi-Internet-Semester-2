<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../config/config.php';

class SettingController extends Controller {
    public function index() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('setting/index');
    }
    public function dosen() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('setting/dosen');
    }
}
?>
