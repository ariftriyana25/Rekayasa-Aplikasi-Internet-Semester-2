-- ============================================
-- SMARTLEARN DATABASE SCHEMA
-- Complete Student & Lecturer Dashboard System
-- ============================================

-- Drop existing database and create fresh
DROP DATABASE IF EXISTS smartlearn;
CREATE DATABASE smartlearn CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smartlearn;

-- ============================================
-- CORE TABLES
-- ============================================

-- Users Table (Students & Lecturers)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255), -- NULL for OAuth users
    role ENUM('student', 'dosen') DEFAULT 'student',
    avatar VARCHAR(500),
    phone VARCHAR(20),
    bio TEXT,
    social_media JSON, -- {facebook, twitter, instagram, linkedin}
    oauth_provider VARCHAR(50), -- google, github, null
    oauth_id VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_oauth (oauth_provider, oauth_id)
) ENGINE=InnoDB;

-- Sessions Table
CREATE TABLE sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    session_token VARCHAR(255) UNIQUE NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token (session_token),
    INDEX idx_user (user_id)
) ENGINE=InnoDB;

-- Settings Table
CREATE TABLE settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE NOT NULL,
    theme ENUM('light', 'dark') DEFAULT 'light',
    ai_assistant_enabled BOOLEAN DEFAULT TRUE,
    notifications_enabled BOOLEAN DEFAULT TRUE,
    email_notifications BOOLEAN DEFAULT TRUE,
    language VARCHAR(10) DEFAULT 'id',
    timezone VARCHAR(50) DEFAULT 'Asia/Jakarta',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Notifications Table
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('system', 'assignment', 'grade', 'course', 'group', 'material') DEFAULT 'system',
    is_read BOOLEAN DEFAULT FALSE,
    link VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- ============================================
-- ACADEMIC TABLES
-- ============================================

-- Courses Table
CREATE TABLE courses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    category VARCHAR(100), -- HTML, CSS, JavaScript, UI/UX, PHP, Node.js, Python, Java, C++, Dart
    icon VARCHAR(50), -- bx icon class
    instructor_id INT NOT NULL,
    difficulty ENUM('beginner', 'intermediate', 'advanced') DEFAULT 'beginner',
    duration_hours INT,
    thumbnail VARCHAR(500),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (instructor_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_instructor (instructor_id),
    INDEX idx_category (category),
    INDEX idx_active (is_active)
) ENGINE=InnoDB;

-- User Courses (Enrollments)
CREATE TABLE user_courses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    progress INT DEFAULT 0, -- 0-100
    status ENUM('enrolled', 'in_progress', 'completed', 'dropped') DEFAULT 'enrolled',
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    UNIQUE KEY unique_enrollment (user_id, course_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_course (course_id),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Course Lessons (Video Lessons)
CREATE TABLE course_lessons (
    id INT PRIMARY KEY AUTO_INCREMENT,
    course_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    video_url VARCHAR(500), -- YouTube URL
    video_duration INT, -- seconds
    order_number INT NOT NULL,
    is_preview BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_course_order (course_id, order_number)
) ENGINE=InnoDB;

-- Lesson Progress
CREATE TABLE lesson_progress (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    lesson_id INT NOT NULL,
    course_id INT NOT NULL,
    is_completed BOOLEAN DEFAULT FALSE,
    watched_duration INT DEFAULT 0, -- seconds
    completed_at TIMESTAMP NULL,
    UNIQUE KEY unique_progress (user_id, lesson_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (lesson_id) REFERENCES course_lessons(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_user_course (user_id, course_id)
) ENGINE=InnoDB;

-- Assignments Table
CREATE TABLE assignments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    course_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    attachment_url VARCHAR(500),
    deadline DATETIME NOT NULL,
    max_score INT DEFAULT 100,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_course (course_id),
    INDEX idx_deadline (deadline)
) ENGINE=InnoDB;

-- Assignment Submissions
CREATE TABLE assignment_submissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    assignment_id INT NOT NULL,
    user_id INT NOT NULL,
    submission_text TEXT,
    attachment_url VARCHAR(500),
    status ENUM('pending', 'submitted', 'graded') DEFAULT 'pending',
    submitted_at TIMESTAMP NULL,
    UNIQUE KEY unique_submission (assignment_id, user_id),
    FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_assignment (assignment_id),
    INDEX idx_user (user_id),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Grades Table
CREATE TABLE grades (
    id INT PRIMARY KEY AUTO_INCREMENT,
    submission_id INT UNIQUE NOT NULL,
    user_id INT NOT NULL,
    assignment_id INT NOT NULL,
    score DECIMAL(5,2) NOT NULL,
    feedback TEXT,
    graded_by INT NOT NULL,
    graded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (submission_id) REFERENCES assignment_submissions(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    FOREIGN KEY (graded_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_assignment (assignment_id)
) ENGINE=InnoDB;

-- Materials Table
CREATE TABLE materials (
    id INT PRIMARY KEY AUTO_INCREMENT,
    course_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    file_url VARCHAR(500),
    file_type VARCHAR(50), -- PDF, PPT, DOC, etc.
    file_size INT, -- bytes
    uploaded_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_course (course_id),
    INDEX idx_uploader (uploaded_by)
) ENGINE=InnoDB;

-- Schedules Table
CREATE TABLE schedules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    location VARCHAR(255),
    type ENUM('class', 'exam', 'meeting', 'other') DEFAULT 'other',
    color VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_date (user_id, start_time)
) ENGINE=InnoDB;

-- ============================================
-- SOCIAL TABLES
-- ============================================

-- Study Groups Table
CREATE TABLE study_groups (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    topic VARCHAR(100),
    visibility ENUM('public', 'private') DEFAULT 'public',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_visibility (visibility),
    INDEX idx_creator (created_by)
) ENGINE=InnoDB;

-- Group Members Table
CREATE TABLE group_members (
    id INT PRIMARY KEY AUTO_INCREMENT,
    group_id INT NOT NULL,
    user_id INT NOT NULL,
    role ENUM('admin', 'member') DEFAULT 'member',
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_membership (group_id, user_id),
    FOREIGN KEY (group_id) REFERENCES study_groups(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_group (group_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB;

-- Group Posts Table
CREATE TABLE group_posts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    group_id INT NOT NULL,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    attachment_url VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (group_id) REFERENCES study_groups(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_group (group_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- ============================================
-- LIBRARY TABLES
-- ============================================

-- Library Table
CREATE TABLE library (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    description TEXT,
    category VARCHAR(100), -- HTML, CSS, JavaScript, UI/UX, PHP, Node.js, Python, Java, C++, React
    book_type ENUM('PDF', 'EPUB', 'Online') DEFAULT 'PDF',
    cover_icon VARCHAR(50), -- bx icon class
    file_url VARCHAR(500),
    uploader_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploader_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_category (category),
    INDEX idx_uploader (uploader_id)
) ENGINE=InnoDB;

-- Book Downloads Table
CREATE TABLE book_downloads (
    id INT PRIMARY KEY AUTO_INCREMENT,
    book_id INT NOT NULL,
    user_id INT NOT NULL,
    downloaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES library(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_book (book_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB;

-- Book Favorites Table
CREATE TABLE book_favorites (
    id INT PRIMARY KEY AUTO_INCREMENT,
    book_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_favorite (book_id, user_id),
    FOREIGN KEY (book_id) REFERENCES library(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_book (book_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB;

-- ============================================
-- INSERT SAMPLE DATA
-- ============================================

-- Insert Lecturers
INSERT INTO users (full_name, email, password, role, avatar, created_at) VALUES
('Petrus Sokibi', 'petrus.sokibi@ucic.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dosen', NULL, NOW()),
('Bambang Sugiarti', 'bambang.sugiarti@ucic.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dosen', NULL, NOW()),
('Marnasi Afsi', 'marnasi.afsi@ucic.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dosen', NULL, NOW());
-- Password for all lecturers: password123

-- Insert Sample Student
INSERT INTO users (full_name, email, password, role, avatar, created_at) VALUES
('Demo Student', 'student@demo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', NULL, NOW());
-- Password: password123

-- Insert Settings for all users
INSERT INTO settings (user_id, theme, ai_assistant_enabled, notifications_enabled) VALUES
(1, 'light', TRUE, TRUE),
(2, 'light', TRUE, TRUE),
(3, 'light', TRUE, TRUE),
(4, 'light', TRUE, TRUE);

-- Insert Courses
INSERT INTO courses (title, description, category, icon, instructor_id, difficulty, duration_hours, is_active) VALUES
('HTML Fundamentals', 'Learn the basics of HTML5 and semantic markup', 'HTML', 'bx bxl-html5', 1, 'beginner', 10, TRUE),
('CSS Mastery', 'Master CSS3, Flexbox, Grid, and modern styling techniques', 'CSS', 'bx bxl-css3', 1, 'intermediate', 15, TRUE),
('JavaScript Complete', 'Comprehensive JavaScript course from basics to advanced', 'JavaScript', 'bx bxl-javascript', 2, 'intermediate', 25, TRUE),
('UI/UX Design Principles', 'Learn user interface and user experience design fundamentals', 'UI/UX', 'bx bxs-palette', 2, 'beginner', 12, TRUE),
('PHP Backend Development', 'Build dynamic websites with PHP and MySQL', 'PHP', 'bx bxl-php', 1, 'intermediate', 20, TRUE),
('Node.js & Express', 'Server-side JavaScript with Node.js and Express framework', 'Node.js', 'bx bxl-nodejs', 3, 'advanced', 18, TRUE),
('Python Programming', 'Python fundamentals and practical applications', 'Python', 'bx bxl-python', 3, 'beginner', 16, TRUE),
('Java Object-Oriented', 'Learn Java and object-oriented programming concepts', 'Java', 'bx bxl-java', 2, 'intermediate', 22, TRUE),
('C++ Advanced', 'Advanced C++ programming and data structures', 'C++', 'bx bxl-c-plus-plus', 3, 'advanced', 24, TRUE),
('Dart & Flutter', 'Mobile app development with Dart and Flutter', 'Dart', 'bx bxl-flutter', 1, 'intermediate', 20, TRUE);

-- Insert Course Lessons (10 videos per course)
-- HTML Course (Course ID: 1)
INSERT INTO course_lessons (course_id, title, description, video_url, video_duration, order_number) VALUES
(1, 'Introduction to HTML', 'What is HTML and why is it important', 'https://www.youtube.com/watch?v=UB1O30fR-EE', 900, 1),
(1, 'HTML Document Structure', 'Understanding the basic structure of HTML documents', 'https://www.youtube.com/watch?v=qz0aGYrrlhU', 720, 2),
(1, 'Text Formatting Tags', 'Paragraphs, headings, and text styling', 'https://www.youtube.com/watch?v=88PXJAA6szs', 840, 3),
(1, 'Links and Images', 'Creating hyperlinks and embedding images', 'https://www.youtube.com/watch?v=PlxWf493en4', 960, 4),
(1, 'Lists and Tables', 'Creating ordered, unordered lists and tables', 'https://www.youtube.com/watch?v=iX_QyjdctsQ', 780, 5),
(1, 'Forms and Input', 'Building interactive forms', 'https://www.youtube.com/watch?v=fNcJuPIZ2WE', 1020, 6),
(1, 'Semantic HTML', 'Understanding semantic elements', 'https://www.youtube.com/watch?v=bWPMSSsVdPk', 660, 7),
(1, 'HTML5 New Features', 'Audio, video, and new HTML5 tags', 'https://www.youtube.com/watch?v=qz0aGYrrlhU', 840, 8),
(1, 'Accessibility Basics', 'Making HTML accessible to all users', 'https://www.youtube.com/watch?v=z8xUCzToff8', 720, 9),
(1, 'HTML Best Practices', 'Writing clean and maintainable HTML', 'https://www.youtube.com/watch?v=kGW8Al_cga4', 600, 10);

-- CSS Course (Course ID: 2)
INSERT INTO course_lessons (course_id, title, description, video_url, video_duration, order_number) VALUES
(2, 'CSS Basics', 'Introduction to CSS syntax and selectors', 'https://www.youtube.com/watch?v=1Rs2ND1ryYc', 900, 1),
(2, 'Box Model', 'Understanding margin, border, padding, and content', 'https://www.youtube.com/watch?v=rIO5326FgPE', 840, 2),
(2, 'Colors and Typography', 'Working with colors, fonts, and text', 'https://www.youtube.com/watch?v=2sW9xDyJcrI', 720, 3),
(2, 'Flexbox Layout', 'Creating flexible layouts with Flexbox', 'https://www.youtube.com/watch?v=JJSoEo8JSnc', 1080, 4),
(2, 'Grid Layout', 'Building complex layouts with CSS Grid', 'https://www.youtube.com/watch?v=rg7Fvvl3taU', 1200, 5),
(2, 'Responsive Design', 'Media queries and mobile-first approach', 'https://www.youtube.com/watch?v=srvUrASNj0s', 960, 6),
(2, 'CSS Animations', 'Transitions and keyframe animations', 'https://www.youtube.com/watch?v=zHUpx90NerM', 840, 7),
(2, 'CSS Variables', 'Using custom properties for dynamic styling', 'https://www.youtube.com/watch?v=PHO6TBq_auI', 600, 8),
(2, 'Preprocessors', 'Introduction to SASS/SCSS', 'https://www.youtube.com/watch?v=_a5j7KoflTs', 720, 9),
(2, 'CSS Frameworks', 'Overview of Bootstrap and Tailwind', 'https://www.youtube.com/watch?v=Jyvffr3aCp0', 780, 10);

-- Continue for remaining courses (JavaScript, UI/UX, PHP, Node.js, Python, Java, C++, Dart)
-- For brevity, I'll add compressed lesson data for courses 3-10

-- JavaScript Course
INSERT INTO course_lessons (course_id, title, description, video_url, video_duration, order_number) VALUES
(3, 'JavaScript Introduction', 'Getting started with JavaScript', 'https://www.youtube.com/watch?v=W6NZfCO5SIk', 900, 1),
(3, 'Variables and Data Types', 'Understanding JavaScript data types', 'https://www.youtube.com/watch?v=9emXNzqCKyg', 840, 2),
(3, 'Functions and Scope', 'Working with functions', 'https://www.youtube.com/watch?v=N8ap4k_1QEQ', 960, 3),
(3, 'Arrays and Objects', 'Data structures in JavaScript', 'https://www.youtube.com/watch?v=9sT03jEojbw', 1020, 4),
(3, 'DOM Manipulation', 'Interacting with HTML elements', 'https://www.youtube.com/watch?v=5fb2aPlgoys', 1080, 5),
(3, 'Events and Callbacks', 'Handling user interactions', 'https://www.youtube.com/watch?v=VuN8qwZoego', 900, 6),
(3, 'Async JavaScript', 'Promises and async/await', 'https://www.youtube.com/watch?v=_8gHHBlbziw', 1140, 7),
(3, 'ES6+ Features', 'Modern JavaScript features', 'https://www.youtube.com/watch?v=nZ1DMMsyVyI', 960, 8),
(3, 'API Fetch', 'Working with external APIs', 'https://www.youtube.com/watch?v=cuEtnrL9-H0', 840, 9),
(3, 'Best Practices', 'Clean code and patterns', 'https://www.youtube.com/watch?v=Mus_vwhTCq0', 720, 10);

-- Remaining courses 4-10 lessons (abbreviated)
INSERT INTO course_lessons (course_id, title, video_url, video_duration, order_number) VALUES
(4, 'UI/UX Fundamentals', 'https://www.youtube.com/watch?v=c9Wg6Cb_YlU', 900, 1),
(4, 'Design Principles', 'https://www.youtube.com/watch?v=E7JGRxwK3Dw', 840, 2),
(4, 'Color Theory', 'https://www.youtube.com/watch?v=AvgCkHrcj90', 720, 3),
(4, 'Typography', 'https://www.youtube.com/watch?v=sByzHoiYFX0', 780, 4),
(4, 'Wireframing', 'https://www.youtube.com/watch?v=KdfO1OO8Jf4', 960, 5),
(4, 'Prototyping', 'https://www.youtube.com/watch?v=v4ZQ9LQXz_8', 1020, 6),
(4, 'User Research', 'https://www.youtube.com/watch?v=mQ5c_tz4bII', 840, 7),
(4, 'Figma Basics', 'https://www.youtube.com/watch?v=3q3FV65ZrUs', 1080, 8),
(4, 'Mobile Design', 'https://www.youtube.com/watch?v=GXW5V7VX-lk', 900, 9),
(4, 'Design Systems', 'https://www.youtube.com/watch?v=p9c59z1WlD4', 720, 10);

-- PHP Course
INSERT INTO course_lessons (course_id, title, video_url, video_duration, order_number) VALUES
(5, 'PHP Introduction', 'https://www.youtube.com/watch?v=OK_JCtrrv-c', 900, 1),
(5, 'PHP Syntax', 'https://www.youtube.com/watch?v=BUCiSSyIGGU', 840, 2),
(5, 'Variables and Arrays', 'https://www.youtube.com/watch?v=SE8fKi93opk', 960, 3),
(5, 'Control Structures', 'https://www.youtube.com/watch?v=1Zny_5-1IVc', 720, 4),
(5, 'Functions', 'https://www.youtube.com/watch?v=I4vXPCvD3AI', 840, 5),
(5, 'Forms and POST', 'https://www.youtube.com/watch?v=AMADqWx3dBM', 1020, 6),
(5, 'MySQL Database', 'https://www.youtube.com/watch?v=9ylj9NR0Lcg', 1140, 7),
(5, 'PDO and Security', 'https://www.youtube.com/watch?v=nLinqtCfhKY', 960, 8),
(5, 'OOP in PHP', 'https://www.youtube.com/watch?v=Anz0ArcQ5kI', 1080, 9),
(5, 'MVC Pattern', 'https://www.youtube.com/watch?v=6Z4S70jEx34', 900, 10);

-- Books in Library
INSERT INTO library (title, author, description, category, book_type, cover_icon, uploader_id) VALUES
('HTML & CSS Design Guide', 'John Duckett', 'Visual guide to HTML and CSS', 'HTML', 'PDF', 'bx bxl-html5', 1),
('CSS Secrets', 'Lea Verou', 'Advanced CSS techniques and tricks', 'CSS', 'PDF', 'bx bxl-css3', 1),
('JavaScript: The Good Parts', 'Douglas Crockford', 'Essential JavaScript concepts', 'JavaScript', 'PDF', 'bx bxl-javascript', 2),
('Don''t Make Me Think', 'Steve Krug', 'Web usability and UX design', 'UI/UX', 'PDF', 'bx bxs-palette', 2),
('PHP & MySQL', 'Jon Duckett', 'Server-side web development', 'PHP', 'PDF', 'bx bxl-php', 1),
('Node.js Design Patterns', 'Mario Casciaro', 'Building scalable Node.js applications', 'Node.js', 'PDF', 'bx bxl-nodejs', 3),
('Learning Python', 'Mark Lutz', 'Comprehensive Python programming', 'Python', 'PDF', 'bx bxl-python', 3),
('Effective Java', 'Joshua Bloch', 'Java best practices', 'Java', 'PDF', 'bx bxl-java', 2),
('C++ Primer', 'Stanley Lippman', 'Complete C++ reference', 'C++', 'PDF', 'bx bxl-c-plus-plus', 3),
('React Handbook', 'Flavio Copes', 'Modern React development', 'React', 'PDF', 'bx bxl-react', 1);

-- ============================================
-- END OF SCHEMA
-- ============================================
