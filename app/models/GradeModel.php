<?php
class GradeModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getUserGrades($user_id) {
        $query = "SELECT ss.*, ca.title as assignment_title, ca.max_score, c.title as course_title
                  FROM student_submissions ss
                  INNER JOIN course_assignments ca ON ss.course_assignment_id = ca.id
                  INNER JOIN courses c ON ca.course_id = c.id
                  WHERE ss.user_id = :user_id AND ss.status = 'graded'
                  ORDER BY ss.graded_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAverageGrade($user_id) {
        $query = "SELECT AVG(grade) as avg_grade FROM student_submissions WHERE user_id = :user_id AND status = 'graded'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result ? round($result['avg_grade'], 1) : 0;
    }

    public function getCourseGrades($course_id) {
        $query = "SELECT ss.*, u.full_name, u.email, u.avatar, ca.title as assignment_title, ca.max_score
                  FROM student_submissions ss
                  INNER JOIN users u ON ss.user_id = u.id
                  INNER JOIN course_assignments ca ON ss.course_assignment_id = ca.id
                  WHERE ca.course_id = :course_id
                  ORDER BY u.full_name ASC, ca.title ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>
