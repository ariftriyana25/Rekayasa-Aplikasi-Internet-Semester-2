<?php
class DosenModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getDosenData($dosen_id) {
        try {
            $query = "SELECT * FROM dosen WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $dosen_id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("getDosenData Error: " . $e->getMessage());
            return null;
        }
    }

    public function getDosenCourses($dosen_id) {
        try {
            $query = "SELECT id FROM courses ORDER BY id ASC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $all_courses = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
            if (empty($all_courses)) {
                $all_courses = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11];
            }
            $placeholders = implode(',', array_fill(0, count($all_courses), '?'));
            $query = "SELECT c.*, 
                             (SELECT COUNT(*) FROM user_courses uc WHERE uc.course_id = c.id) as student_count,
                             (SELECT COUNT(*) FROM student_submissions ss 
                              JOIN course_assignments ca ON ss.course_assignment_id = ca.id 
                              WHERE ca.course_id = c.id AND ss.status = 'pending') as assignment_count,
                             (SELECT AVG(ss.grade) FROM student_submissions ss 
                              JOIN course_assignments ca ON ss.course_assignment_id = ca.id 
                              WHERE ca.course_id = c.id AND ss.status = 'graded') as average_grade,
                             (SELECT AVG(uc.progress) FROM user_courses uc WHERE uc.course_id = c.id) as average_progress
                      FROM courses c 
                      LEFT JOIN dosen_courses dc ON c.id = dc.course_id AND dc.dosen_id = :dosen_id
                      WHERE c.id IN ($placeholders)
                      ORDER BY c.id ASC";
            $stmt = $this->conn->prepare($query);
            $params = array_merge([$dosen_id], $all_courses);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("getDosenCourses Error: " . $e->getMessage());
            return [];
        }
    }

    public function getDosenCourseAssignments($dosen_id) {
        try {
            $query = "SELECT ca.*, c.title as course_title, 
                             (SELECT COUNT(*) FROM student_submissions ss WHERE ss.course_assignment_id = ca.id) as submission_count,
                             (SELECT COUNT(*) FROM student_submissions ss WHERE ss.course_assignment_id = ca.id AND ss.status = 'pending') as pending_grading
                      FROM course_assignments ca
                      INNER JOIN courses c ON ca.course_id = c.id
                      WHERE ca.dosen_id = :dosen_id
                      ORDER BY ca.deadline DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':dosen_id', $dosen_id);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("getDosenCourseAssignments Error: " . $e->getMessage());
            return [];
        }
    }

    public function getDosenStudentSubmissions($dosen_id) {
        try {
            $query = "SELECT ss.*, ca.title as assignment_title, ca.course_id, ca.max_score, c.title as course_title, u.full_name as student_name, u.email as student_email, u.avatar as student_avatar, u.id as student_id
                      FROM student_submissions ss
                      INNER JOIN course_assignments ca ON ss.course_assignment_id = ca.id
                      INNER JOIN courses c ON ca.course_id = c.id
                      INNER JOIN users u ON ss.user_id = u.id
                      WHERE ca.dosen_id = :dosen_id
                      ORDER BY ss.submitted_at DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':dosen_id', $dosen_id);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("getDosenStudentSubmissions Error: " . $e->getMessage());
            return [];
        }
    }

    public function getDosenMaterials($dosen_id) {
        try {
            $query = "SELECT m.*, c.title as course_title
                      FROM materials m
                      INNER JOIN courses c ON m.course_id = c.id
                      WHERE m.dosen_id = :dosen_id
                      ORDER BY m.created_at DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':dosen_id', $dosen_id);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("getDosenMaterials Error: " . $e->getMessage());
            return [];
        }
    }

    public function getDosenSchedule($dosen_id) {
        try {
            $query = "SELECT * FROM schedule 
                      WHERE dosen_id = :dosen_id OR user_id = :dosen_id OR instructor = :instructor_name
                      ORDER BY day_of_week ASC, start_time ASC";
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':dosen_id', $dosen_id);
            $stmt->bindValue(':instructor_name', 'Bambang Sugiarto');
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("getDosenSchedule Error: " . $e->getMessage());
            return [];
        }
    }

    public function getDosenStudentsList($dosen_id) {
        try {
            $query = "SELECT u.id, u.full_name, u.email, u.avatar, u.created_at,
                             GROUP_CONCAT(DISTINCT c.title ORDER BY c.title SEPARATOR ', ') as courses_list,
                             COUNT(DISTINCT uc.course_id) as total_courses,
                             ROUND(AVG(uc.progress), 1) as avg_progress,
                             ROUND(AVG(ss.grade), 1) as avg_grade
                      FROM users u
                      LEFT JOIN user_courses uc ON u.id = uc.user_id
                      LEFT JOIN courses c ON uc.course_id = c.id
                      LEFT JOIN student_submissions ss ON u.id = ss.user_id
                      GROUP BY u.id
                      ORDER BY u.full_name ASC";
            $stmt = $this->conn->query($query);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("getDosenStudentsList Error: " . $e->getMessage());
            return [];
        }
    }
}
?>
