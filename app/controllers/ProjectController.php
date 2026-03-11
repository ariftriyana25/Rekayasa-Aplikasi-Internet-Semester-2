<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../config/config.php';

class ProjectController extends Controller {
    public function se() {
        $this->view('project/se_pages');
    }
    public function is() {
        $this->view('project/is_pages');
    }
}
?>
