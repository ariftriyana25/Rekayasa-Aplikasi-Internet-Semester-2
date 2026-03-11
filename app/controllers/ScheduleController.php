<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../config/config.php';

class ScheduleController extends Controller {
    public function index() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('schedule/index');
    }
    public function dosen() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('schedule/dosen');
    }
}
?>
