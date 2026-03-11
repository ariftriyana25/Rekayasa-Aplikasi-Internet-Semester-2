<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../config/config.php';

class CoursePageController extends Controller {
    public function index() {
        $num = isset($_GET['num']) ? $_GET['num'] : null;
        if ($num) {
            $this->view('coursepage/' . $num . 'course');
        } else {
            $this->view('coursepage/index');
        }
    }
}
?>
