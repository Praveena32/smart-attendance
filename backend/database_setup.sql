-- Database Setup Script for SUAMS
-- Run this script in your Database Manager to REFRESH the database

-- 1. Create Database
CREATE DATABASE IF NOT EXISTS `suams_db`;
USE `suams_db`;

-- Drop existing tables if they exist to start fresh
DROP TABLE IF EXISTS `attendance`;
DROP TABLE IF EXISTS `enrollments`;
DROP TABLE IF EXISTS `sessions`;
DROP TABLE IF EXISTS `subjects`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `admin`;

-- 1. Create Users Table (Students & Lecturers Only)
CREATE TABLE `users` (
  `user_id` varchar(50) NOT NULL,         -- Registration Number / Emp ID
  `name` varchar(100) NOT NULL,
  -- email removed as per request
  `password` varchar(255) NOT NULL,       -- Simple text for beginner level
  `role` enum('student','lecturer') NOT NULL, 
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`)
);

-- 2. Create Admin Table
CREATE TABLE `admin` (
  `admin_id` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`admin_id`)
);

-- Insert Default Admins
INSERT INTO `admin` (`admin_id`, `name`, `password`) VALUES
('admin1', 'Admin One', 'admin123'),
('admin2', 'Admin Two', 'admin456'),
('admin3', 'Admin Three', 'admin789');


-- 3. Create Master Subjects Table
CREATE TABLE `subjects` (
  `subject_code` varchar(20) NOT NULL, -- e.g. TICT1234
  `subject_name` varchar(100) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`subject_code`)
);

-- Insert Default ICT Subjects
INSERT INTO `subjects` (`subject_code`, `subject_name`, `status`) VALUES
('TICT1111', 'Programming Fundamentals', 'active'),
('TICT1112', 'Database Systems', 'active'),
('TICT1211', 'Data Structures & Algorithms', 'active'),
('TICT1212', 'Web Development', 'active'),
('TICT1311', 'Computer Networks', 'active');


-- 4. Create Lecturer Subjects Table (Assignments)
CREATE TABLE `lecturer_subjects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `lecturer_id` varchar(50) NOT NULL,
  `subject_code` varchar(20) NOT NULL,
  `assigned_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`lecturer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  FOREIGN KEY (`subject_code`) REFERENCES `subjects` (`subject_code`) ON DELETE CASCADE
);


-- 5. Create Enrollments Table
CREATE TABLE `enrollments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` varchar(50) NOT NULL,
  `subject_code` varchar(20) NOT NULL,
  `enrolled_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`student_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  FOREIGN KEY (`subject_code`) REFERENCES `subjects` (`subject_code`) ON DELETE CASCADE
);


-- 6. Create Sessions Table (For Attendance)
CREATE TABLE `sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subject_code` varchar(20) NOT NULL,
  `lecturer_id` varchar(50) NOT NULL,
  `session_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time DEFAULT NULL,
  `lecture_hours` decimal(4,2) DEFAULT '0.00',
  `status` enum('active','ended') DEFAULT 'active',
  PRIMARY KEY (`id`),
  FOREIGN KEY (`subject_code`) REFERENCES `subjects` (`subject_code`),
  FOREIGN KEY (`lecturer_id`) REFERENCES `users` (`user_id`)
);


-- 7. Create Attendance Table
CREATE TABLE `attendance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `student_id` varchar(50) NOT NULL,
  `scan_time` timestamp DEFAULT CURRENT_TIMESTAMP,
  `status` enum('present','late','absent') DEFAULT 'present',
  PRIMARY KEY (`id`),
  FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`),
  FOREIGN KEY (`student_id`) REFERENCES `users` (`user_id`)
);
