<?php
class StudyGroupModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getUserStudyGroups($user_id) {
        $query = "SELECT sg.*, 
                         (SELECT COUNT(*) FROM study_group_members sgm WHERE sgm.group_id = sg.id) as member_count
                  FROM study_groups sg
                  INNER JOIN study_group_members sgm ON sg.id = sgm.group_id
                  WHERE sgm.user_id = :user_id
                  ORDER BY sg.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function createStudyGroup($data) {
        $query = "INSERT INTO study_groups (name, description, course_id, created_by, created_at)
                  VALUES (:name, :description, :course_id, :created_by, NOW())";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':description', $data['description']);
        $stmt->bindParam(':course_id', $data['course_id'], PDO::PARAM_INT);
        $stmt->bindParam(':created_by', $data['created_by'], PDO::PARAM_INT);
        if ($stmt->execute()) {
            $group_id = $this->conn->lastInsertId();
            $this->addMember($group_id, $data['created_by']);
            return $group_id;
        }
        return false;
    }

    public function addMember($group_id, $user_id) {
        $query = "INSERT IGNORE INTO study_group_members (group_id, user_id, joined_at) VALUES (:group_id, :user_id, NOW())";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':group_id', $group_id, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function removeMember($group_id, $user_id) {
        $query = "DELETE FROM study_group_members WHERE group_id = :group_id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':group_id', $group_id, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>
