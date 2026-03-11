<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../config/config.php';

class AssignmentController extends Controller {
    public function index() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('assignment/index');
    }
    public function dosen() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('assignment/dosen');
    }
    public function detailDosen() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('assignment/detail-dosen');
    }
}
?>
