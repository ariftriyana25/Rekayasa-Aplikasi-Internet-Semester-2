<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../config/config.php';

class CourseDosenController extends Controller {
    public function index() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('course/dosen-index');
    }
    public function detail() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('course/dosen-detail');
    }
    public function create() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('course/create');
    }
    public function content() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('course/content');
    }
    public function materials() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('course/course-materials');
    }
    public function students() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('course/course-students');
    }
    public function grades() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $this->view('course/course-grades');
    }
}
?>
