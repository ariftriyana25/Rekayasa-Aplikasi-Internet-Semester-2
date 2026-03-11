<?php
class OAuthModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function findUserBySocialId($social_id) {
        try {
            $query = "SELECT * FROM users WHERE social_id = :social_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':social_id', $social_id);
            $stmt->execute();
            return $stmt->fetch();
        } catch (Exception $e) {
            return null;
        }
    }

    public function findUserByEmail($email) {
        $query = "SELECT * FROM users WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function linkSocialAccount($user_id, $social_id, $provider) {
        try {
            $query = "UPDATE users SET social_id = :social_id, provider = :provider WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':social_id', $social_id);
            $stmt->bindParam(':provider', $provider);
            $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (Exception $e) {
            return false;
        }
    }

    public function createOAuthUser($name, $email, $social_id, $provider, $avatar = '') {
        if (empty($avatar)) {
            $avatar = "https://ui-avatars.com/api/?name=" . urlencode($name) . "&background=4e73df&color=fff&size=100&bold=true";
        }
        $query = "INSERT INTO users (full_name, email, password, social_id, provider, avatar, created_at) 
                  VALUES (:full_name, :email, '', :social_id, :provider, :avatar, NOW())";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':full_name', $name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':social_id', $social_id);
        $stmt->bindParam(':provider', $provider);
        $stmt->bindParam(':avatar', $avatar);
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }
}
?>
