<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../config/config.php';

class DashboardController extends Controller {
    public function index() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['user_id'])) {
            header('Location: /Website/login');
            exit();
        }
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'dosen') {
            header('Location: /Website/dashboard-dosen');
            exit();
        }
        require_once ROOT_PATH . 'config/database2.php';
        $db = new Database2();
        $conn = $db->getConnection();
        $user_id = $_SESSION['user_id'];

        $user_query = "SELECT * FROM users WHERE id = :id";
        $stmt = $conn->prepare($user_query);
        $stmt->bindParam(':id', $user_id);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            session_destroy();
            header('Location: /Website/login');
            exit();
        }

        $data = ['user' => $user, 'conn' => $conn];
        $this->view('dashboard/index', $data);
    }
}
?>
