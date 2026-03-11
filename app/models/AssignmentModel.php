<?php
class AssignmentModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getUserAssignments($user_id) {
        $query = "SELECT ca.*, c.title as course_title, ss.id as submission_id, ss.status as submission_status, ss.grade, ss.submitted_at
                  FROM course_assignments ca
                  INNER JOIN courses c ON ca.course_id = c.id
                  INNER JOIN user_courses uc ON c.id = uc.course_id AND uc.user_id = :user_id
                  LEFT JOIN student_submissions ss ON ca.id = ss.course_assignment_id AND ss.user_id = :user_id2
                  WHERE ca.is_published = 1
                  ORDER BY ca.deadline ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':user_id2', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAssignmentById($assignment_id) {
        $query = "SELECT ca.*, c.title as course_title 
                  FROM course_assignments ca 
                  INNER JOIN courses c ON ca.course_id = c.id 
                  WHERE ca.id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $assignment_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function createAssignment($data) {
        $query = "INSERT INTO course_assignments (course_id, dosen_id, title, description, deadline, max_score, is_published, created_at) 
                  VALUES (:course_id, :dosen_id, :title, :description, :deadline, :max_score, :is_published, NOW())";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':course_id', $data['course_id'], PDO::PARAM_INT);
        $stmt->bindParam(':dosen_id', $data['dosen_id'], PDO::PARAM_INT);
        $stmt->bindParam(':title', $data['title']);
        $stmt->bindParam(':description', $data['description']);
        $stmt->bindParam(':deadline', $data['deadline']);
        $stmt->bindParam(':max_score', $data['max_score'], PDO::PARAM_INT);
        $stmt->bindParam(':is_published', $data['is_published'], PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function submitAssignment($data) {
        $query = "INSERT INTO student_submissions (course_assignment_id, user_id, file_path, notes, submitted_at, status) 
                  VALUES (:assignment_id, :user_id, :file_path, :notes, NOW(), 'pending')";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':assignment_id', $data['assignment_id'], PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $data['user_id'], PDO::PARAM_INT);
        $stmt->bindParam(':file_path', $data['file_path']);
        $stmt->bindParam(':notes', $data['notes']);
        return $stmt->execute();
    }

    public function gradeSubmission($submission_id, $grade, $feedback) {
        $query = "UPDATE student_submissions SET grade = :grade, feedback = :feedback, status = 'graded', graded_at = NOW() WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':grade', $grade, PDO::PARAM_INT);
        $stmt->bindParam(':feedback', $feedback);
        $stmt->bindParam(':id', $submission_id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function getSubmissionsByAssignment($assignment_id) {
        $query = "SELECT ss.*, u.full_name, u.email, u.avatar 
                  FROM student_submissions ss
                  INNER JOIN users u ON ss.user_id = u.id
                  WHERE ss.course_assignment_id = :assignment_id
                  ORDER BY ss.submitted_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':assignment_id', $assignment_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>
