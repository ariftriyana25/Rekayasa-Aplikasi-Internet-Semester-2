<?php
class CourseModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAllCourses() {
        $query = "SELECT * FROM courses ORDER BY id ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getCourseById($course_id) {
        $query = "SELECT * FROM courses WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $course_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function getUserCourses($user_id) {
        $query = "SELECT c.*, uc.progress, uc.status as enrollment_status, uc.enrolled_at
                  FROM courses c
                  INNER JOIN user_courses uc ON c.id = uc.course_id
                  WHERE uc.user_id = :user_id
                  ORDER BY c.id ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getCourseStudents($course_id) {
        $query = "SELECT u.*, uc.progress, uc.enrolled_at
                  FROM users u
                  INNER JOIN user_courses uc ON u.id = uc.user_id
                  WHERE uc.course_id = :course_id
                  ORDER BY u.full_name ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getCourseMaterials($course_id) {
        $query = "SELECT * FROM materials WHERE course_id = :course_id ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getCourseAssignments($course_id) {
        $query = "SELECT * FROM course_assignments WHERE course_id = :course_id ORDER BY deadline ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getCourseLessons($course_id) {
        $query = "SELECT * FROM lessons WHERE course_id = :course_id ORDER BY lesson_order ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function createCourse($data) {
        $query = "INSERT INTO courses (title, description, instructor, category, level, image, created_at) 
                  VALUES (:title, :description, :instructor, :category, :level, :image, NOW())";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':title', $data['title']);
        $stmt->bindParam(':description', $data['description']);
        $stmt->bindParam(':instructor', $data['instructor']);
        $stmt->bindParam(':category', $data['category']);
        $stmt->bindParam(':level', $data['level']);
        $stmt->bindParam(':image', $data['image']);
        return $stmt->execute();
    }

    public function updateCourse($course_id, $data) {
        $setClauses = [];
        foreach ($data as $key => $value) {
            $setClauses[] = "{$key} = :{$key}";
        }
        $query = "UPDATE courses SET " . implode(', ', $setClauses) . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        foreach ($data as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
        }
        $stmt->bindParam(':id', $course_id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function enrollUser($user_id, $course_id) {
        $query = "INSERT IGNORE INTO user_courses (user_id, course_id, progress, status, enrolled_at)
                  VALUES (:user_id, :course_id, 0, 'enrolled', NOW())";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>
