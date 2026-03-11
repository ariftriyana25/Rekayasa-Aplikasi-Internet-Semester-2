<?php
class AdminModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAllUsers($search = '', $role = '') {
        $query = "SELECT * FROM users WHERE 1=1";
        $params = [];
        if (!empty($search)) {
            $query .= " AND (full_name LIKE :search OR email LIKE :search2)";
            $params[':search'] = "%{$search}%";
            $params[':search2'] = "%{$search}%";
        }
        if (!empty($role)) {
            $query .= " AND role = :role";
            $params[':role'] = $role;
        }
        $query .= " ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getUserById($user_id) {
        $query = "SELECT * FROM users WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function deleteUser($user_id) {
        $query = "DELETE FROM users WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function updateUserRole($user_id, $role) {
        $query = "UPDATE users SET role = :role WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':role', $role);
        $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function getAdminSettings() {
        try {
            $query = "SELECT setting_key, setting_value FROM admin_settings";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $settings = [];
            while ($row = $stmt->fetch()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
            return $settings;
        } catch (PDOException $e) {
            return ['ai_global_enabled' => '1', 'email_notifications' => '1'];
        }
    }

    public function updateAdminSetting($key, $value) {
        try {
            $query = "INSERT INTO admin_settings (setting_key, setting_value) VALUES (:key, :value) 
                      ON DUPLICATE KEY UPDATE setting_value = :value2";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':key', $key);
            $stmt->bindParam(':value', $value);
            $stmt->bindParam(':value2', $value);
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getSystemStats() {
        $stats = [];
        try {
            $stmt = $this->conn->query("SELECT COUNT(*) as count FROM users");
            $stats['total_users'] = $stmt->fetch()['count'];
        } catch (Exception $e) { $stats['total_users'] = 0; }
        try {
            $stmt = $this->conn->query("SELECT COUNT(*) as count FROM courses");
            $stats['total_courses'] = $stmt->fetch()['count'];
        } catch (Exception $e) { $stats['total_courses'] = 0; }
        try {
            $stmt = $this->conn->query("SELECT COUNT(*) as count FROM course_assignments");
            $stats['total_assignments'] = $stmt->fetch()['count'];
        } catch (Exception $e) { $stats['total_assignments'] = 0; }
        try {
            $stmt = $this->conn->query("SELECT COUNT(*) as count FROM materials");
            $stats['total_materials'] = $stmt->fetch()['count'];
        } catch (Exception $e) { $stats['total_materials'] = 0; }
        return $stats;
    }
}
?>
