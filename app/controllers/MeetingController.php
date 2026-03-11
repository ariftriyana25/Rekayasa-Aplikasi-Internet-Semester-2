<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../config/config.php';

class MeetingController extends Controller {
    public function index() {
        $this->view('meeting/index');
    }
}
?>
