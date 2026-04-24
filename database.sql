-- -- ============================================================
-- --  Smart Hostel & Campus Facility Management System
-- --  Database Schema — MySQL 8.0
-- --  Run this in phpMyAdmin or: mysql -u root -p < database.sql
-- -- ============================================================

-- CREATE DATABASE IF NOT EXISTS hostel_cms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE hostel_cms;

-- -- 1. Users (all roles)
-- CREATE TABLE users (
--   user_id      INT AUTO_INCREMENT PRIMARY KEY,
--   name         VARCHAR(100) NOT NULL,
--   email        VARCHAR(100) NOT NULL UNIQUE,
--   password_hash VARCHAR(255) NOT NULL,
--   role         ENUM('student','warden','maintenance','admin') NOT NULL DEFAULT 'student',
--   contact_no   VARCHAR(15),
--   is_active    TINYINT(1) DEFAULT 1,
--   created_at   DATETIME DEFAULT CURRENT_TIMESTAMP
-- );

-- -- 2. Students (extends users)
-- CREATE TABLE students (
--   student_id     INT PRIMARY KEY,
--   roll_no        VARCHAR(20) UNIQUE,
--   branch         VARCHAR(50),
--   semester       INT,
--   hostel_block   VARCHAR(5),
--   room_number    VARCHAR(10),
--   admission_year INT,
--   FOREIGN KEY (student_id) REFERENCES users(user_id) ON DELETE CASCADE
-- );

-- -- 3. Hostel Blocks
-- CREATE TABLE hostel_blocks (
--   block_id    INT AUTO_INCREMENT PRIMARY KEY,
--   block_name  VARCHAR(10) NOT NULL,
--   total_floors INT DEFAULT 5,
--   warden_id   INT,
--   created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
--   FOREIGN KEY (warden_id) REFERENCES users(user_id) ON DELETE SET NULL
-- );

-- -- 4. Rooms
-- CREATE TABLE rooms (
--   room_id     INT AUTO_INCREMENT PRIMARY KEY,
--   room_number VARCHAR(10) NOT NULL,
--   floor       INT,
--   block_id    INT NOT NULL,
--   capacity    INT DEFAULT 2,
--   current_occupancy INT DEFAULT 0,
--   type        ENUM('single','double','triple') DEFAULT 'double',
--   status      ENUM('available','occupied','under_maintenance') DEFAULT 'available',
--   FOREIGN KEY (block_id) REFERENCES hostel_blocks(block_id)
-- );

-- -- 5. Assets
-- CREATE TABLE assets (
--   asset_id      INT AUTO_INCREMENT PRIMARY KEY,
--   asset_name    VARCHAR(100) NOT NULL,
--   category      VARCHAR(50),
--   room_id       INT,
--   purchase_date DATE,
--   asset_condition ENUM('good','damaged','missing') DEFAULT 'good',
--   asset_tag     VARCHAR(50) UNIQUE,
--   last_verified DATE,
--   FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE SET NULL
-- );

-- -- 6. Complaints
-- CREATE TABLE complaints (
--   complaint_id      INT AUTO_INCREMENT PRIMARY KEY,
--   title             VARCHAR(200) NOT NULL,
--   description       TEXT,
--   category          VARCHAR(50) DEFAULT 'Uncategorized',
--   priority          ENUM('low','medium','high','critical') DEFAULT 'medium',
--   status            ENUM('open','assigned','in_progress','resolved','closed') DEFAULT 'open',
--   student_id        INT NOT NULL,
--   room_id           INT,
--   asset_id          INT,
--   ai_confidence     DECIMAL(5,2) DEFAULT 0,
--   created_at        DATETIME DEFAULT CURRENT_TIMESTAMP,
--   updated_at        DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
--   FOREIGN KEY (student_id) REFERENCES users(user_id),
--   FOREIGN KEY (room_id)    REFERENCES rooms(room_id) ON DELETE SET NULL,
--   FOREIGN KEY (asset_id)   REFERENCES assets(asset_id) ON DELETE SET NULL,
--   INDEX idx_status   (status),
--   INDEX idx_priority (priority),
--   INDEX idx_student  (student_id)
-- );

-- -- 7. Maintenance Tasks
-- CREATE TABLE maintenance_tasks (
--   task_id             INT AUTO_INCREMENT PRIMARY KEY,
--   complaint_id        INT NOT NULL,
--   assigned_to         INT,
--   assigned_by         INT,
--   assigned_at         DATETIME DEFAULT CURRENT_TIMESTAMP,
--   expected_completion DATETIME,
--   actual_completion   DATETIME,
--   remarks             TEXT,
--   status              ENUM('open','assigned','in_progress','completed','cancelled') DEFAULT 'open',
--   FOREIGN KEY (complaint_id) REFERENCES complaints(complaint_id),
--   FOREIGN KEY (assigned_to)  REFERENCES users(user_id) ON DELETE SET NULL,
--   FOREIGN KEY (assigned_by)  REFERENCES users(user_id) ON DELETE SET NULL
-- );

-- -- 8. Notifications
-- CREATE TABLE notifications (
--   notification_id INT AUTO_INCREMENT PRIMARY KEY,
--   user_id         INT NOT NULL,
--   message         TEXT NOT NULL,
--   type            ENUM('alert','info','escalation') DEFAULT 'info',
--   is_read         TINYINT(1) DEFAULT 0,
--   complaint_id    INT,
--   created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
--   FOREIGN KEY (user_id)      REFERENCES users(user_id) ON DELETE CASCADE,
--   FOREIGN KEY (complaint_id) REFERENCES complaints(complaint_id) ON DELETE SET NULL
-- );

-- -- 9. Feedback
-- CREATE TABLE feedback (
--   feedback_id  INT AUTO_INCREMENT PRIMARY KEY,
--   complaint_id INT NOT NULL UNIQUE,
--   student_id   INT NOT NULL,
--   rating       INT CHECK (rating BETWEEN 1 AND 5),
--   comments     TEXT,
--   submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
--   FOREIGN KEY (complaint_id) REFERENCES complaints(complaint_id),
--   FOREIGN KEY (student_id)   REFERENCES users(user_id)
-- );

-- CREATE TABLE sessions (
--    session_id INT AUTO_INCREMENT PRIMARY KEY,
--    user_id    INT NOT NULL,
--    token      VARCHAR(64) NOT NULL UNIQUE,
--    expires_at DATETIME NOT NULL,
--    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
-- );

-- -- ============================================================
-- --  SEED DATA
-- -- ============================================================

-- -- Users (passwords are all: demo1234)
-- INSERT INTO users (name,email,password_hash,role,contact_no) VALUES
-- ('Keshav Mittal',   'keshav@adgitm.ac.in',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student','9876543210'),
-- ('Mayank Joshi',    'mayank@adgitm.ac.in',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student','9876543211'),
-- ('Mohit Mittal',    'mohit@adgitm.ac.in',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','student','9876543212'),
-- ('Dr. Pinki Nayak', 'warden@adgitm.ac.in',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','warden', '9876543213'),
-- ('Ramesh Kumar',    'ramesh@adgitm.ac.in',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','maintenance','9876543214'),
-- ('Suresh Yadav',    'suresh@adgitm.ac.in',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','maintenance','9876543215'),
-- ('Admin User',      'admin@adgitm.ac.in',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin',  '9876543216');

-- INSERT INTO students VALUES
-- (1,'05815602723','CSE',4,'A','305',2023),
-- (2,'08315602723','CSE',4,'A','210',2023),
-- (3,'08615602723','CSE',4,'B','102',2023);

-- INSERT INTO hostel_blocks (block_name,warden_id) VALUES ('A',4),('B',4),('C',4);

-- INSERT INTO rooms (room_number,floor,block_id,capacity,current_occupancy,type,status) VALUES
-- ('101',1,1,1,0,'single','available'),('102',1,1,2,2,'double','occupied'),
-- ('103',1,1,3,3,'triple','occupied'),('104',1,1,2,1,'double','available'),
-- ('105',1,1,1,0,'single','under_maintenance'),('201',2,1,2,0,'double','available'),
-- ('210',2,1,2,1,'double','occupied'),('305',3,1,2,2,'double','occupied'),
-- ('102',1,2,2,1,'double','occupied'),('204',2,2,2,0,'double','under_maintenance');

-- INSERT INTO assets (asset_name,category,room_id,asset_condition,asset_tag,last_verified) VALUES
-- ('Ceiling Fan','Electrical',8,'damaged','AST-001','2024-04-01'),
-- ('Study Desk','Furniture',8,'good','AST-002','2024-04-01'),
-- ('WiFi Router','Network',1,'good','AST-003','2024-04-10'),
-- ('Bunk Bed','Furniture',8,'good','AST-004','2024-04-01'),
-- ('Power Socket','Electrical',8,'damaged','AST-005','2024-04-01'),
-- ('Water Heater','Electrical',9,'good','AST-006','2024-03-20');

-- INSERT INTO complaints (title,description,category,priority,status,student_id,room_id,asset_id,ai_confidence) VALUES
-- ('Ceiling fan not working','Fan stopped working completely. Very hot in room.','Electrical','critical','open',1,8,1,93.10),
-- ('Bathroom pipe leaking','Water dripping from pipe under sink.','Plumbing','high','in_progress',1,8,NULL,89.20),
-- ('WiFi not working','Cannot connect to hostel WiFi since last night.','Network/IT','medium','resolved',1,8,3,91.50),
-- ('Dustbin not cleaned','Common area dustbin overflowing since 2 days.','Sanitation','low','closed',2,7,NULL,85.00),
-- ('Electrical sparks from socket','Sparks visible when plugging charger. Danger!','Electrical','critical','open',3,9,5,95.00);

INSERT INTO maintenance_tasks (complaint_id,assigned_to,assigned_by,expected_completion,status) VALUES
(1,5,4,DATE_ADD(NOW(),INTERVAL 1 DAY),'assigned'),
(2,6,4,DATE_ADD(NOW(),INTERVAL 2 DAY),'in_progress'),
(3,5,4,DATE_ADD(NOW(),INTERVAL 5 DAY),'completed'),
(5,5,4,NOW(),'open');