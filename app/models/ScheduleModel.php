<?php
class ScheduleModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getUserSchedule($user_id) {
        $query = "SELECT s.*, c.title as course_title
                  FROM schedule s
                  LEFT JOIN courses c ON s.course_id = c.id
                  WHERE s.user_id = :user_id
                  ORDER BY s.day_of_week ASC, s.start_time ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getTodaySchedule($user_id) {
        $today = date('l');
        $dayMap = ['Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu','Sunday'=>'Minggu'];
        $hariIni = $dayMap[$today] ?? $today;
        $query = "SELECT s.*, c.title as course_title
                  FROM schedule s
                  LEFT JOIN courses c ON s.course_id = c.id
                  WHERE s.user_id = :user_id AND (s.day_of_week = :day OR s.day_of_week = :day_en)
                  ORDER BY s.start_time ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':day', $hariIni);
        $stmt->bindParam(':day_en', $today);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function createSchedule($data) {
        $query = "INSERT INTO schedule (user_id, course_id, title, day_of_week, start_time, end_time, room, instructor, type) 
                  VALUES (:user_id, :course_id, :title, :day_of_week, :start_time, :end_time, :room, :instructor, :type)";
        $stmt = $this->conn->prepare($query);
        foreach ($data as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
        }
        return $stmt->execute();
    }

    public function deleteSchedule($schedule_id, $user_id) {
        $query = "DELETE FROM schedule WHERE id = :id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $schedule_id, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>
