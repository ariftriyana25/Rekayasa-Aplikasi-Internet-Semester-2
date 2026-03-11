<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../config/config.php';

class QuizController extends Controller {
    public function index() {
        $this->view('quiz/index');
    }
}
?>
