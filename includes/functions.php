<?php
// website/includes/functions.php

// Function to sanitize input
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Function to check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']) || isset($_SESSION['social_id']);
}

// Function to redirect if not logged in
function require_login() {
    if (!is_logged_in()) {
        header("Location: ../index.php");
        exit();
    }
}

// Function to get current user data with OAuth support
function get_current_user_data($conn) {
    // Cek semua kemungkinan session
    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
        $query = "SELECT * FROM users WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(":id", $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    } elseif (isset($_SESSION['social_id'])) {
        $social_id = $_SESSION['social_id'];
        
        // Cek apakah kolom social_id ada
        try {
            $check_query = "SHOW COLUMNS FROM users LIKE 'social_id'";
            $check_result = $conn->query($check_query);
            $column_exists = $check_result->fetch();
            
            if ($column_exists) {
                $provider = $_SESSION['provider'] ?? 'google';
                $query = "SELECT * FROM users WHERE social_id = :social_id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':social_id', $social_id);
                $stmt->execute();
                $user = $stmt->fetch();
                
                if (!$user && isset($_SESSION['email'])) {
                    $email = $_SESSION['email'];
                    $query = "SELECT * FROM users WHERE email = :email";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':email', $email);
                    $stmt->execute();
                    $user = $stmt->fetch();
                }
                
                return $user;
            } else {
                if (isset($_SESSION['email'])) {
                    $email = $_SESSION['email'];
                    $query = "SELECT * FROM users WHERE email = :email";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':email', $email);
                    $stmt->execute();
                    return $stmt->fetch();
                }
            }
        } catch (Exception $e) {
            if (isset($_SESSION['email'])) {
                $email = $_SESSION['email'];
                $query = "SELECT * FROM users WHERE email = :email";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':email', $email);
                $stmt->execute();
                return $stmt->fetch();
            }
        }
    }
    return null;
}

// Function to format date
function format_date($date, $format = 'd F Y') {
    if (empty($date) || $date == '0000-00-00') {
        return '-';
    }
    
    $timestamp = strtotime($date);
    return date($format, $timestamp);
}

// Function to format time ago
function time_ago($datetime) {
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

// Function to get course progress from database
function get_course_progress($conn, $user_id, $course_id) {
    $query = "SELECT progress FROM user_courses WHERE user_id = :user_id AND course_id = :course_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
    $stmt->execute();
    
    $result = $stmt->fetch();
    return $result ? $result['progress'] : 0;
}

// Function to get unread notifications count from database
function get_unread_notifications_count($conn, $user_id) {
    $query = "SELECT COUNT(*) as count FROM notifications WHERE user_id = :user_id AND is_read = 0";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    
    $result = $stmt->fetch();
    return $result ? $result['count'] : 0;
}

// Function to get active assignments from database
function get_active_assignments($conn, $user_id) {
    $query = "SELECT COUNT(*) as count FROM assignments 
              WHERE user_id = :user_id AND status IN ('new', 'pending') 
              AND deadline >= CURDATE()";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    
    $result = $stmt->fetch();
    return $result ? $result['count'] : 0;
}

// Function to handle file upload
function handle_file_upload($file, $upload_dir, $allowed_types = [], $max_size = 10485760) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Error uploading file'];
    }
    
    // Check file size
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'File terlalu besar. Maksimal ' . ($max_size / 1024 / 1024) . 'MB'];
    }
    
    // Check file type
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!empty($allowed_types) && !in_array($file_ext, $allowed_types)) {
        return ['success' => false, 'message' => 'Format file tidak diizinkan. Hanya: ' . implode(', ', $allowed_types)];
    }
    
    // Create upload directory if not exists
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Generate unique filename
    $filename = uniqid() . '_' . time() . '.' . $file_ext;
    $filepath = $upload_dir . '/' . $filename;
    
    // Move uploaded file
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

// Function to get user statistics from database
function get_user_statistics($conn, $user_id) {
    $stats = [];
    
    // Total courses from database
    $query = "SELECT COUNT(*) as total FROM user_courses WHERE user_id = :user_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch();
    $stats['total_courses'] = $result['total'];
    
    // Completed courses from database (progress >= 100)
    $query = "SELECT COUNT(*) as completed FROM user_courses WHERE user_id = :user_id AND progress >= 100";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch();
    $stats['completed_courses'] = $result['completed'];
    
    // Average progress from database
    $query = "SELECT AVG(progress) as avg_progress FROM user_courses WHERE user_id = :user_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch();
    $stats['avg_progress'] = round($result['avg_progress'], 1);
    
    // Total study hours from database
    $query = "SELECT total_hours FROM users WHERE id = :user_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch();
    $stats['total_hours'] = $result['total_hours'] ? $result['total_hours'] : 0;
    
    // Active assignments from database
    $stats['active_assignments'] = get_active_assignments($conn, $user_id);
    
    return $stats;
}

// Function to generate avatar URL
function generate_avatar_url($name, $size = 100, $background = '4e73df') {
    $name_encoded = urlencode($name);
    return "https://ui-avatars.com/api/?name={$name_encoded}&background={$background}&color=fff&size={$size}&bold=true";
}

// Function to check if user has premium access
function has_premium_access($conn, $user_id) {
    $query = "SELECT premium FROM users WHERE id = :user_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    
    $result = $stmt->fetch();
    return $result && $result['premium'] == 1;
}

// Function to log user activity
function log_activity($conn, $user_id, $activity, $details = '') {
    $query = "INSERT INTO user_activity (user_id, activity, details) VALUES (:user_id, :activity, :details)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindParam(':activity', $activity, PDO::PARAM_STR);
    $stmt->bindParam(':details', $details, PDO::PARAM_STR);
    
    return $stmt->execute();
}

// Function to set toast message in session
function set_toast_message_session($message, $type = 'success') {
    $_SESSION['toast'] = [
        'message' => $message,
        'type' => $type
    ];
}

// Function to display toast from session
function display_toast_from_session() {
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

// Function to get all courses for a user from database
function get_user_courses($conn, $user_id) {
    $query = "SELECT c.*, uc.progress, uc.status as user_status 
              FROM courses c 
              INNER JOIN user_courses uc ON c.id = uc.course_id 
              WHERE uc.user_id = :user_id 
              ORDER BY c.id ASC";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

// Function to update course progress in database
function update_course_progress($conn, $user_id, $course_id, $progress) {
    $query = "UPDATE user_courses SET progress = :progress WHERE user_id = :user_id AND course_id = :course_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':progress', $progress, PDO::PARAM_INT);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
    
    return $stmt->execute();
}

// Function to add default courses for new user
function add_default_courses_for_user($conn, $user_id) {
    // Ambil semua kursus yang ada (1-11)
    $query = "SELECT id FROM courses ORDER BY id ASC";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $all_courses = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    
    // Jika tabel kosong, pakai ID hardcode 1-11
    if (empty($all_courses)) {
        $all_courses = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11];
    }

    foreach ($all_courses as $course_id) {
        // Check if already enrolled
        $check_query = "SELECT COUNT(*) as count FROM user_courses WHERE user_id = :user_id AND course_id = :course_id";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $check_stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
        $check_stmt->execute();
        $result = $check_stmt->fetch();
        
        if ($result['count'] == 0) {
            $insert_query = "INSERT IGNORE INTO user_courses (user_id, course_id, progress, status, enrolled_at) 
                            VALUES (:user_id, :course_id, 0, 'enrolled', NOW())";
            $insert_stmt = $conn->prepare($insert_query);
            $insert_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $insert_stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
            $insert_stmt->execute();
        }
    }
}

// ========== CRUD HELPERS (Universal) ==========

function getDataFromDatabase($conn, $table, $conditions = [], $orderBy = null, $limit = null, $single = false) {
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
        
        $stmt = $conn->prepare($query);
        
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

function saveDataToDatabase($conn, $table, $data) {
    try {
        $columns = implode(", ", array_keys($data));
        $placeholders = ":" . implode(", :", array_keys($data));
        
        $query = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        $stmt = $conn->prepare($query);
        
        foreach ($data as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
        }
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("saveDataToDatabase Error: " . $e->getMessage());
        return false;
    }
}

function updateDataInDatabase($conn, $table, $conditions, $data) {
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
        $stmt = $conn->prepare($query);
        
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

// ========== INITIALIZATION & FALLBACK HELPERS (Universal) ==========

function get_current_user_data_fallback($conn) {
    $user = get_current_user_data($conn);
    
    if (!$user) {
        if (isset($_SESSION['email'])) {
            $email = $_SESSION['email'];
            $query = "SELECT * FROM users WHERE email = :email";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            $user = $stmt->fetch();
        }
        
        if (!$user && isset($_SESSION['social_id'])) {
            $name = $_SESSION['user_name'] ?? 'User OAuth';
            $email = $_SESSION['email'] ?? 'oauth@example.com';
            $provider = $_SESSION['provider'] ?? 'google';
            
            $check_query = "SELECT * FROM users WHERE email = :email";
            $check_stmt = $conn->prepare($check_query);
            $check_stmt->bindParam(':email', $email);
            $check_stmt->execute();
            $existing_user = $check_stmt->fetch();
            
            if ($existing_user) {
                $user = $existing_user;
            } else {
                $avatar_url = generate_avatar_url($name, 100);
                $query = "INSERT INTO users (full_name, email, password, provider, avatar, created_at) 
                         VALUES (:full_name, :email, '', :provider, :avatar, NOW())";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':full_name', $name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':provider', $provider);
                $stmt->bindParam(':avatar', $avatar_url);
                
                if ($stmt->execute()) {
                    $user_id = $conn->lastInsertId();
                    initialize_user_data_safe($conn, $user_id);
                    
                    $query = "SELECT * FROM users WHERE id = :id";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':id', $user_id);
                    $stmt->execute();
                    $user = $stmt->fetch();
                }
            }
        }
    }
    
    return $user;
}

function initialize_user_data_safe($conn, $user_id) {
    // Default courses SEMUA KURSUS dari database (1-11)
    try {
        $query = "SELECT id FROM courses ORDER BY id ASC";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $all_courses = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        
        if (empty($all_courses)) {
            $all_courses = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11]; 
        }

        foreach ($all_courses as $course_id) {
            // Cek apakah sudah ada
            $check_query = "SELECT COUNT(*) FROM user_courses WHERE user_id = :user_id AND course_id = :course_id";
            $check_stmt = $conn->prepare($check_query);
            $check_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $check_stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
            $check_stmt->execute();
            
            if ($check_stmt->fetchColumn() == 0) {
                try {
                    $insert_query = "INSERT INTO user_courses (user_id, course_id, progress, status, enrolled_at) 
                                   VALUES (:user_id, :course_id, 0, 'enrolled', NOW())";
                    $insert_stmt = $conn->prepare($insert_query);
                    $insert_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
                    $insert_stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
                    $insert_stmt->execute();
                } catch (Exception $e2) {
                    // Ignore error (duplicate key, etc)
                }
            }
        }
    } catch (Exception $e) {
        error_log("Error getting courses: " . $e->getMessage());
        // Fallback
        $all_courses = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11];
        foreach ($all_courses as $course_id) {
            try {
                $insert_query = "INSERT IGNORE INTO user_courses (user_id, course_id, progress, status, enrolled_at) 
                               VALUES (:user_id, :course_id, 0, 'enrolled', NOW())";
                $insert_stmt = $conn->prepare($insert_query);
                $insert_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
                $insert_stmt->bindParam(':course_id', $course_id, PDO::PARAM_INT);
                $insert_stmt->execute();
            } catch (Exception $e) { /* ignore */ }
        }
    }
    
    // Default settings jika belum ada
    try {
        $check_settings = "SELECT COUNT(*) FROM settings WHERE user_id = :user_id";
        $check_stmt = $conn->prepare($check_settings);
        $check_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $check_stmt->execute();
        
        if ($check_stmt->fetchColumn() == 0) {
            $settings_query = "INSERT INTO settings (user_id, email_notifications, push_notifications, ai_assistant, theme) 
                              VALUES (:user_id, 1, 1, 1, 'light')";
            $settings_stmt = $conn->prepare($settings_query);
            $settings_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $settings_stmt->execute();
        }
    } catch (Exception $e) { /* ignore */ }
}

// ========== DOSEN HELPERS ==========

function getDosenData($conn, $dosen_id) {
    try {
        $query = "SELECT * FROM dosen WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $dosen_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("getDosenData Error: " . $e->getMessage());
        return null;
    }
}

function getDosenCourses($conn, $dosen_id) {
    // Ambil semua kursus (1-11) agar match dengan dashboard mahasiswa
    try {
        $query = "SELECT id FROM courses ORDER BY id ASC";
        $stmt = $conn->prepare($query);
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
        $stmt = $conn->prepare($query);
        $params = array_merge([$dosen_id], $all_courses);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("getDosenCourses Error: " . $e->getMessage());
        return [];
    }
}

function getDosenCourseAssignments($conn, $dosen_id) {
    try {
        $query = "SELECT ca.*, c.title as course_title, 
                         (SELECT COUNT(*) FROM student_submissions ss WHERE ss.course_assignment_id = ca.id) as submission_count,
                         (SELECT COUNT(*) FROM student_submissions ss WHERE ss.course_assignment_id = ca.id AND ss.status = 'pending') as pending_grading
                  FROM course_assignments ca
                  INNER JOIN courses c ON ca.course_id = c.id
                  WHERE ca.dosen_id = :dosen_id
                  ORDER BY ca.deadline DESC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':dosen_id', $dosen_id);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("getDosenCourseAssignments Error: " . $e->getMessage());
        return [];
    }
}

function getDosenStudentSubmissions($conn, $dosen_id) {
    try {
        $query = "SELECT ss.*, ca.title as assignment_title, ca.course_id, ca.max_score, c.title as course_title, u.full_name as student_name, u.email as student_email, u.avatar as student_avatar, u.id as student_id
                  FROM student_submissions ss
                  INNER JOIN course_assignments ca ON ss.course_assignment_id = ca.id
                  INNER JOIN courses c ON ca.course_id = c.id
                  INNER JOIN users u ON ss.user_id = u.id
                  WHERE ca.dosen_id = :dosen_id
                  ORDER BY ss.submitted_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':dosen_id', $dosen_id);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("getDosenStudentSubmissions Error: " . $e->getMessage());
        return [];
    }
}

function getDosenMaterials($conn, $dosen_id) {
    try {
        $query = "SELECT m.*, c.title as course_title
                  FROM materials m
                  INNER JOIN courses c ON m.course_id = c.id
                  WHERE m.dosen_id = :dosen_id
                  ORDER BY m.created_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':dosen_id', $dosen_id);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("getDosenMaterials Error: " . $e->getMessage());
        return [];
    }
}

function getDosenSchedule($conn, $dosen_id) {
    try {
        // Jadwal Global + Jadwal personal dosen
        $query = "SELECT * FROM schedule 
                  WHERE dosen_id = :dosen_id OR user_id = :dosen_id OR instructor = :instructor_name
                  ORDER BY day_of_week ASC, start_time ASC";
        $stmt = $conn->prepare($query);
        $stmt->bindValue(':dosen_id', $dosen_id);
        $stmt->bindValue(':instructor_name', 'Bambang Sugiarto'); // Fallback hardcode karena mungkin error ambil nama dari data
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("getDosenSchedule Error: " . $e->getMessage());
        return [];
    }
}

function getDosenStudentsList($conn, $dosen_id) {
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
        $stmt = $conn->query($query);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("getDosenStudentsList Error: " . $e->getMessage());
        return [];
    }
}

// Function to validate user login
function validate_user_login($conn, $email, $password) {
    $query = "SELECT * FROM users WHERE email = :email AND provider = 'local'";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':email', $email, PDO::PARAM_STR);
    $stmt->execute();
    
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        return $user;
    }
    
    return false;
}

// Function to create OAuth user
function create_oauth_user($conn, $name, $email, $provider) {
    $query = "INSERT INTO users (full_name, email, password, provider, avatar, created_at) 
              VALUES (:full_name, :email, '', :provider, :avatar, NOW())";
    
    $avatar_url = generate_avatar_url($name, 100);
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':full_name', $name, PDO::PARAM_STR);
    $stmt->bindParam(':email', $email, PDO::PARAM_STR);
    $stmt->bindParam(':provider', $provider, PDO::PARAM_STR);
    $stmt->bindParam(':avatar', $avatar_url, PDO::PARAM_STR);
    
    if ($stmt->execute()) {
        $user_id = $conn->lastInsertId();
        
        add_default_courses_for_user($conn, $user_id);
        
        // Create default settings
        $settings_query = "INSERT INTO settings (user_id, email_notifications, push_notifications, ai_assistant, theme) 
                          VALUES (:user_id, 1, 1, 1, 'light')";
        $settings_stmt = $conn->prepare($settings_query);
        $settings_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $settings_stmt->execute();
        
        return $user_id;
    }
    
    return false;
}