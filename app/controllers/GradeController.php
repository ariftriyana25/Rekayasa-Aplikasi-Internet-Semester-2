<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../config/config.php';

class GradeController extends Controller {
    public function index() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('grade/index');
    }
    public function dosen() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('grade/dosen');
    }
    public function grading() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('grade/grading');
    }
}
?>
