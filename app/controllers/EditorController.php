<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../config/config.php';

class EditorController extends Controller {
    public function index() {
        $this->view('editor/index');
    }
}
?>
