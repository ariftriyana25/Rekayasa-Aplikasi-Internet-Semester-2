<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../config/config.php';

class BlogController extends Controller {
    public function index() {
        $this->view('blog/index');
    }
    public function page($num = '01') {
        $this->view('blog/' . $num);
    }
}
?>
