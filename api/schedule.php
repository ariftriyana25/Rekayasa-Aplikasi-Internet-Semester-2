<?php
// website/api/schedule.php - UPDATED VERSION
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database2.php';

session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$db = new Database2();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user_id = $_SESSION['user_id'];
    $week = $_GET['week'] ?? null;
    
    // Get all schedules for user
    $query = "SELECT * FROM schedule WHERE user_id = :user_id";
    
    if ($week) {
        // Get specific week's schedule
        $query .= " AND day_of_week BETWEEN :start_day AND :end_day";
    }
    
    $query .= " ORDER BY day_of_week ASC, start_time ASC";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    
    if ($week) {
        $start_day = ($week - 1) * 7 + 1;
        $end_day = $start_day + 6;
        $stmt->bindParam(':start_day', $start_day);
        $stmt->bindParam(':end_day', $end_day);
    }
    
    $stmt->execute();
    $schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $schedule
    ]);
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $user_id = $_SESSION['user_id'];
    
    if (isset($data['action'])) {
        switch ($data['action']) {
            case 'add_event':
                // Check for duplicate
                $checkQuery = "SELECT id FROM schedule 
                              WHERE user_id = :user_id 
                              AND title = :title 
                              AND day_of_week = :day_of_week 
                              AND start_time = :start_time 
                              AND end_time = :end_time";
                $checkStmt = $conn->prepare($checkQuery);
                $checkStmt->bindParam(':user_id', $user_id);
                $checkStmt->bindParam(':title', $data['title']);
                $checkStmt->bindParam(':day_of_week', $data['day_of_week']);
                $checkStmt->bindParam(':start_time', $data['start_time']);
                $checkStmt->bindParam(':end_time', $data['end_time']);
                $checkStmt->execute();
                
                if ($checkStmt->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'Jadwal sudah ada']);
                    break;
                }
                
                $query = "INSERT INTO schedule (user_id, title, description, day_of_week, 
                          start_time, end_time, color, event_type, location) 
                          VALUES (:user_id, :title, :description, :day_of_week, 
                          :start_time, :end_time, :color, :event_type, :location)";
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':title', $data['title']);
                $stmt->bindParam(':description', $data['description']);
                $stmt->bindParam(':day_of_week', $data['day_of_week']);
                $stmt->bindParam(':start_time', $data['start_time']);
                $stmt->bindParam(':end_time', $data['end_time']);
                $stmt->bindParam(':color', $data['color']);
                $stmt->bindParam(':event_type', $data['event_type']);
                $stmt->bindParam(':location', $data['location']);
                
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'message' => 'Acara berhasil ditambahkan']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Gagal menambahkan acara']);
                }
                break;
                
            case 'update_event':
                $query = "UPDATE schedule SET 
                          title = :title, 
                          description = :description, 
                          day_of_week = :day_of_week, 
                          start_time = :start_time, 
                          end_time = :end_time, 
                          color = :color, 
                          event_type = :event_type, 
                          location = :location 
                          WHERE id = :id AND user_id = :user_id";
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':id', $data['id']);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':title', $data['title']);
                $stmt->bindParam(':description', $data['description']);
                $stmt->bindParam(':day_of_week', $data['day_of_week']);
                $stmt->bindParam(':start_time', $data['start_time']);
                $stmt->bindParam(':end_time', $data['end_time']);
                $stmt->bindParam(':color', $data['color']);
                $stmt->bindParam(':event_type', $data['event_type']);
                $stmt->bindParam(':location', $data['location']);
                
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'message' => 'Acara berhasil diupdate']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Gagal update acara']);
                }
                break;
                
            case 'delete_event':
                $query = "DELETE FROM schedule WHERE id = :id AND user_id = :user_id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':id', $data['id']);
                $stmt->bindParam(':user_id', $user_id);
                
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'message' => 'Acara berhasil dihapus']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Gagal menghapus acara']);
                }
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Action tidak valid']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Action tidak ditemukan']);
    }
}
?>