<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../config/config.php';

class CourseController extends Controller {
    public function index() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->view('course/index');
    }

    public function detail() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->view('course/detail');
    }
}
?>
