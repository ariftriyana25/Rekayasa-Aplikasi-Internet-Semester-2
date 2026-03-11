<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../config/config.php';

class ContactController extends Controller {
    public function index() {
        $this->view('contact/index');
    }
}
?>
