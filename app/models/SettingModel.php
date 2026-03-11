<?php
class SettingModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getUserSettings($user_id) {
        $query = "SELECT * FROM settings WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function updateSettings($user_id, $data) {
        $setClauses = [];
        foreach ($data as $key => $value) {
            $setClauses[] = "{$key} = :{$key}";
        }
        $query = "UPDATE settings SET " . implode(', ', $setClauses) . " WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        foreach ($data as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
        }
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function createDefaultSettings($user_id) {
        $query = "INSERT IGNORE INTO settings (user_id, email_notifications, push_notifications, ai_assistant, theme) 
                  VALUES (:user_id, 1, 1, 1, 'light')";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>
