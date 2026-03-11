<?php
class UserModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function sanitize_input($data) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }

    public function is_logged_in() {
        return isset($_SESSION['user_id']) || isset($_SESSION['social_id']);
    }

    public function require_login() {
        if (!$this->is_logged_in()) {
            header("Location: " . BASE_URL . "login.php");
            exit();
        }
    }

    public function get_current_user_data() {
        if (isset($_SESSION['user_id'])) {
            $user_id = $_SESSION['user_id'];
            $query = "SELECT * FROM users WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $user_id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch();
        } elseif (isset($_SESSION['social_id'])) {
            $social_id = $_SESSION['social_id'];
            try {
                $check_query = "SHOW COLUMNS FROM users LIKE 'social_id'";
                $check_result = $this->conn->query($check_query);
                $column_exists = $check_result->fetch();
                if ($column_exists) {
                    $provider = $_SESSION['provider'] ?? 'google';
                    $query = "SELECT * FROM users WHERE social_id = :social_id";
                    $stmt = $this->conn->prepare($query);
                    $stmt->bindParam(':social_id', $social_id);
                    $stmt->execute();
                    $user = $stmt->fetch();
                    if (!$user && isset($_SESSION['email'])) {
                        $email = $_SESSION['email'];
                        $query = "SELECT * FROM users WHERE email = :email";
                        $stmt = $this->conn->prepare($query);
                        $stmt->bindParam(':email', $email);
                        $stmt->execute();
                        $user = $stmt->fetch();
                    }
                    return $user;
                } else {
                    if (isset($_SESSION['email'])) {
                        $email = $_SESSION['email'];
                        $query = "SELECT * FROM users WHERE email = :email";
                        $stmt = $this->conn->prepare($query);
                        $stmt->bindParam(':email', $email);
                        $stmt->execute();
                        return $stmt->fetch();
                    }
                }
            } catch (Exception $e) {
                if (isset($_SESSION['email'])) {
                    $email = $_SESSION['email'];
                    $query = "SELECT * FROM users WHERE email = :email";
                    $stmt = $this->conn->prepare($query);
                    $stmt->bindParam(':email', $email);
                    $stmt->execute();
                    return $stmt->fetch();
                }
            }
        }
        return null;
    }

    public function format_date($date, $format = 'd F Y') {
        if (empty($date) || $date == '0000-00-00') {
            return '-';
        }
        $timestamp = strtotime($date);
        return date($format, $timestamp);
    }

    public function time_ago($datetime) {
        $time = strtotime($datetime);
        $now = time();
        $diff = $now - $time;
        if ($diff < 60) {
            return 'Baru saja';
        } elseif ($diff < 3600) {
            $minutes = floor($diff / 60);
            return "{$minutes} menit lalu";
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return "{$hours} jam lalu";
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return "{$days} hari lalu";
        } else {
            return date('d M Y', $time);
        }
    }

    public function get_course_progress($user_id, $course_id) {
        $query = "SELECT progress FROM user_courses WHERE user_id = :user_id AND course_id = :course_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result ? $result['progress'] : 0;
    }

    public function get_unread_notifications_count($user_id) {
        $query = "SELECT COUNT(*) as count FROM notifications WHERE user_id = :user_id AND is_read = 0";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result ? $result['count'] : 0;
    }

    public function get_active_assignments($user_id) {
        $query = "SELECT COUNT(*) as count FROM assignments 
                  WHERE user_id = :user_id AND status IN ('new', 'pending') 
                  AND deadline >= CURDATE()";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result ? $result['count'] : 0;
    }

    public function handle_file_upload($file, $upload_dir, $allowed_types = [], $max_size = 10485760) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'Error uploading file'];
        }
        if ($file['size'] > $max_size) {
            return ['success' => false, 'message' => 'File terlalu besar. Maksimal ' . ($max_size / 1024 / 1024) . 'MB'];
        }
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!empty($allowed_types) && !in_array($file_ext, $allowed_types)) {
            return ['success' => false, 'message' => 'Format file tidak diizinkan. Hanya: ' . implode(', ', $allowed_types)];
        }
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $filename = uniqid() . '_' . time() . '.' . $file_ext;
        $filepath = $upload_dir . '/' . $filename;
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            return [
                'success' => true,
                'filename' => $filename,
                'filepath' => $filepath,
                'original_name' => $file['name'],
                'size' => $file['size'],
                'type' => $file_ext
            ];
        } else {
            return ['success' => false, 'message' => 'Gagal menyimpan file'];
        }
    }

    public function get_user_statistics($user_id) {
        $stats = [];
        $query = "SELECT COUNT(*) as total FROM user_courses WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['total_courses'] = $result['total'];

        $query = "SELECT COUNT(*) as completed FROM user_courses WHERE user_id = :user_id AND progress >= 100";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['completed_courses'] = $result['completed'];

        $query = "SELECT AVG(progress) as avg_progress FROM user_courses WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['avg_progress'] = round($result['avg_progress'], 1);

        $query = "SELECT total_hours FROM users WHERE id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['total_hours'] = $result['total_hours'] ? $result['total_hours'] : 0;

        $stats['active_assignments'] = $this->get_active_assignments($user_id);
        return $stats;
    }

    public function generate_avatar_url($name, $size = 100, $background = '4e73df') {
        $name_encoded = urlencode($name);
        return "https://ui-avatars.com/api/?name={$name_encoded}&background={$background}&color=fff&size={$size}&bold=true";
    }

    public function has_premium_access($user_id) {
        $query = "SELECT premium FROM users WHERE id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result && $result['premium'] == 1;
    }

    public function log_activity($user_id, $activity, $details = '') {
        $query = "INSERT INTO user_activity (user_id, activity, details) VALUES (:user_id, :activity, :details)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':activity', $activity, PDO::PARAM_STR);
        $stmt->bindParam(':details', $details, PDO::PARAM_STR);
        return $stmt->execute();
    }

    public function set_toast_message_session($message, $type = 'success') {
        $_SESSION['toast'] = [
            'message' => $message,
            'type' => $type
        ];
    }

    public function display_toast_from_session() {
        if (isset($_SESSION['toast'])) {
            $toast = $_SESSION['toast'];
            $icon = '';
            $bgColor = '';
            switch ($toast['type']) {
                case 'success':
                    $icon = 'bx-check-circle';
                    $bgColor = '#1cc88a';
                    break;
                case 'error':
                    $icon = 'bx-error-circle';
                    $bgColor = '#e74a3b';
                    break;
                case 'warning':
                    $icon = 'bx-error';
                    $bgColor = '#f6c23e';
                    break;
                case 'info':
                    $icon = 'bx-info-circle';
                    $bgColor = '#36b9cc';
                    break;
                default:
                    $icon = 'bx-info-circle';
                    $bgColor = '#36b9cc';
            }
            echo '
            <div id="toast-message" style="position:fixed; top:20px; right:20px; background:' . $bgColor . '; color:white; padding:15px 20px; border-radius:10px; display:flex; align-items:center; gap:10px; z-index:9999; box-shadow:0 4px 12px rgba(0,0,0,0.15);">
                <i class="bx ' . $icon . '" style="font-size:20px;"></i>
                <span>' . htmlspecialchars($toast['message']) . '</span>
            </div>
            <script>
                setTimeout(() => {
                    const toast = document.getElementById("toast-message");
                    if (toast) {
                        toast.style.transition = "all 0.3s ease";
                        toast.style.opacity = "0";
                        setTimeout(() => toast.remove(), 300);
                    }
                }, 3000);
            </script>';
            unset($_SESSION['toast']);
        }
    }

    public function get_user_courses($user_id) {
        $query = "SELECT c.*, uc.progress, uc.status as user_status 
                  FROM courses c 
                  INNER JOIN user_courses uc ON c.id = uc.course_id 
                  WHERE uc.user_id = :user_id 
                  ORDER BY c.id ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function update_course_progress($user_id, $course_id, $progress) {
        $query = "UPDATE user_courses SET progress = :progress WHERE user_id = :user_id AND course_id = :course_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':progress', $progress, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function add_default_courses_for_user($user_id) {
        $query = "SELECT id FROM courses ORDER BY id ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $all_courses = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        if (empty($all_courses)) {
            $all_courses = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11];
        }
        foreach ($all_courses as $course_id) {
            $check_query = "SELECT COUNT(*) as count FROM user_courses WHERE user_id = :user_id AND course_id = :course_id";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $check_stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
            $check_stmt->execute();
            $result = $check_stmt->fetch();
            if ($result['count'] == 0) {
                $insert_query = "INSERT IGNORE INTO user_courses (user_id, course_id, progress, status, enrolled_at) 
                                VALUES (:user_id, :course_id, 0, 'enrolled', NOW())";
                $insert_stmt = $this->conn->prepare($insert_query);
                $insert_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
                $insert_stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
                $insert_stmt->execute();
            }
        }
    }

    public function getDataFromDatabase($table, $conditions = [], $orderBy = null, $limit = null, $single = false) {
        try {
            $query = "SELECT * FROM {$table}";
            if (!empty($conditions)) {
                $whereClause = [];
                foreach ($conditions as $key => $value) {
                    $whereClause[] = "{$key} = :{$key}";
                }
                $query .= " WHERE " . implode(" AND ", $whereClause);
            }
            if ($orderBy) {
                $query .= " ORDER BY {$orderBy}";
            }
            if ($limit) {
                $query .= " LIMIT {$limit}";
            }
            $stmt = $this->conn->prepare($query);
            foreach ($conditions as $key => $value) {
                $stmt->bindValue(":{$key}", $value);
            }
            $stmt->execute();
            if ($single) {
                return $stmt->fetch();
            } else {
                return $stmt->fetchAll();
            }
        } catch (PDOException $e) {
            error_log("getDataFromDatabase Error: " . $e->getMessage());
            return ($single) ? null : [];
        }
    }

    public function saveDataToDatabase($table, $data) {
        try {
            $columns = implode(", ", array_keys($data));
            $placeholders = ":" . implode(", :", array_keys($data));
            $query = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
            $stmt = $this->conn->prepare($query);
            foreach ($data as $key => $value) {
                $stmt->bindValue(":{$key}", $value);
            }
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("saveDataToDatabase Error: " . $e->getMessage());
            return false;
        }
    }

    public function updateDataInDatabase($table, $conditions, $data) {
        try {
            $setClause = [];
            foreach ($data as $key => $value) {
                $setClause[] = "{$key} = :{$key}";
            }
            $setClause = implode(", ", $setClause);
            $whereClause = [];
            foreach ($conditions as $key => $value) {
                $whereClause[] = "{$key} = :where_{$key}";
            }
            $whereClause = implode(" AND ", $whereClause);
            $query = "UPDATE {$table} SET {$setClause} WHERE {$whereClause}";
            $stmt = $this->conn->prepare($query);
            foreach ($data as $key => $value) {
                $stmt->bindValue(":{$key}", $value);
            }
            foreach ($conditions as $key => $value) {
                $stmt->bindValue(":where_{$key}", $value);
            }
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("updateDataInDatabase Error: " . $e->getMessage());
            return false;
        }
    }

    public function get_current_user_data_fallback() {
        $user = $this->get_current_user_data();
        if (!$user) {
            if (isset($_SESSION['email'])) {
                $email = $_SESSION['email'];
                $query = "SELECT * FROM users WHERE email = :email";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':email', $email);
                $stmt->execute();
                $user = $stmt->fetch();
            }
            if (!$user && isset($_SESSION['social_id'])) {
                $name = $_SESSION['user_name'] ?? 'User OAuth';
                $email = $_SESSION['email'] ?? 'oauth@example.com';
                $provider = $_SESSION['provider'] ?? 'google';
                $check_query = "SELECT * FROM users WHERE email = :email";
                $check_stmt = $this->conn->prepare($check_query);
                $check_stmt->bindParam(':email', $email);
                $check_stmt->execute();
                $existing_user = $check_stmt->fetch();
                if ($existing_user) {
                    $user = $existing_user;
                } else {
                    $avatar_url = $this->generate_avatar_url($name, 100);
                    $query = "INSERT INTO users (full_name, email, password, provider, avatar, created_at) 
                             VALUES (:full_name, :email, '', :provider, :avatar, NOW())";
                    $stmt = $this->conn->prepare($query);
                    $stmt->bindParam(':full_name', $name);
                    $stmt->bindParam(':email', $email);
                    $stmt->bindParam(':provider', $provider);
                    $stmt->bindParam(':avatar', $avatar_url);
                    if ($stmt->execute()) {
                        $user_id = $this->conn->lastInsertId();
                        $this->initialize_user_data_safe($user_id);
                        $query = "SELECT * FROM users WHERE id = :id";
                        $stmt = $this->conn->prepare($query);
                        $stmt->bindParam(':id', $user_id);
                        $stmt->execute();
                        $user = $stmt->fetch();
                    }
                }
            }
        }
        return $user;
    }

    public function initialize_user_data_safe($user_id) {
        try {
            $query = "SELECT id FROM courses ORDER BY id ASC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $all_courses = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
            if (empty($all_courses)) {
                $all_courses = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11];
            }
            foreach ($all_courses as $course_id) {
                $check_query = "SELECT COUNT(*) FROM user_courses WHERE user_id = :user_id AND course_id = :course_id";
                $check_stmt = $this->conn->prepare($check_query);
                $check_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
                $check_stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
                $check_stmt->execute();
                if ($check_stmt->fetchColumn() == 0) {
                    try {
                        $insert_query = "INSERT INTO user_courses (user_id, course_id, progress, status, enrolled_at) 
                                       VALUES (:user_id, :course_id, 0, 'enrolled', NOW())";
                        $insert_stmt = $this->conn->prepare($insert_query);
                        $insert_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
                        $insert_stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
                        $insert_stmt->execute();
                    } catch (Exception $e2) {
                    }
                }
            }
        } catch (Exception $e) {
            error_log("Error getting courses: " . $e->getMessage());
            $all_courses = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11];
            foreach ($all_courses as $course_id) {
                try {
                    $insert_query = "INSERT IGNORE INTO user_courses (user_id, course_id, progress, status, enrolled_at) 
                                   VALUES (:user_id, :course_id, 0, 'enrolled', NOW())";
                    $insert_stmt = $this->conn->prepare($insert_query);
                    $insert_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
                    $insert_stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
                    $insert_stmt->execute();
                } catch (Exception $e) {
                }
            }
        }
        try {
            $check_settings = "SELECT COUNT(*) FROM settings WHERE user_id = :user_id";
            $check_stmt = $this->conn->prepare($check_settings);
            $check_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $check_stmt->execute();
            if ($check_stmt->fetchColumn() == 0) {
                $settings_query = "INSERT INTO settings (user_id, email_notifications, push_notifications, ai_assistant, theme) 
                                  VALUES (:user_id, 1, 1, 1, 'light')";
                $settings_stmt = $this->conn->prepare($settings_query);
                $settings_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
                $settings_stmt->execute();
            }
        } catch (Exception $e) {
        }
    }

    public function validate_user_login($email, $password) {
        $query = "SELECT * FROM users WHERE email = :email AND provider = 'local'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->execute();
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        return false;
    }

    public function create_oauth_user($name, $email, $provider) {
        $query = "INSERT INTO users (full_name, email, password, provider, avatar, created_at) 
                  VALUES (:full_name, :email, '', :provider, :avatar, NOW())";
        $avatar_url = $this->generate_avatar_url($name, 100);
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':full_name', $name, PDO::PARAM_STR);
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->bindParam(':provider', $provider, PDO::PARAM_STR);
        $stmt->bindParam(':avatar', $avatar_url, PDO::PARAM_STR);
        if ($stmt->execute()) {
            $user_id = $this->conn->lastInsertId();
            $this->add_default_courses_for_user($user_id);
            $settings_query = "INSERT INTO settings (user_id, email_notifications, push_notifications, ai_assistant, theme) 
                              VALUES (:user_id, 1, 1, 1, 'light')";
            $settings_stmt = $this->conn->prepare($settings_query);
            $settings_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $settings_stmt->execute();
            return $user_id;
        }
        return false;
    }
}
?>
