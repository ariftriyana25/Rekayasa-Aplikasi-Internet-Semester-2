<?php
class LessonModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getCourseLessons($course_id) {
        $query = "SELECT * FROM lessons WHERE course_id = :course_id ORDER BY lesson_order ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getLessonById($lesson_id) {
        $query = "SELECT * FROM lessons WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $lesson_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function createLesson($data) {
        $query = "INSERT INTO lessons (course_id, title, content, lesson_order, created_at)
                  VALUES (:course_id, :title, :content, :lesson_order, NOW())";
        $stmt = $this->conn->prepare($query);
        foreach ($data as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
        }
        return $stmt->execute();
    }

    public function updateLesson($lesson_id, $data) {
        $setClauses = [];
        foreach ($data as $key => $value) {
            $setClauses[] = "{$key} = :{$key}";
        }
        $query = "UPDATE lessons SET " . implode(', ', $setClauses) . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        foreach ($data as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
        }
        $stmt->bindParam(':id', $lesson_id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function deleteLesson($lesson_id) {
        $query = "DELETE FROM lessons WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $lesson_id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function markCompleted($user_id, $lesson_id) {
        $query = "INSERT IGNORE INTO completed_lessons (user_id, lesson_id, completed_at) VALUES (:user_id, :lesson_id, NOW())";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':lesson_id', $lesson_id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>
