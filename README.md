# SUAMS — Smart University Attendance Management System
> **Advanced Web Programming Course Project**  
> A premium, fully responsive, and highly secure web-based attendance management system built using PHP, MySQL/TiDB Cloud, and custom glassmorphism styling.

---

## 📖 Table of Contents
1. [Overview](#-overview)
2. [✨ Key Features](#-key-features)
3. [💻 Tech Stack](#-tech-stack)
4. [📂 Project Structure](#-project-structure)
5. [⚙️ Installation & Configuration](#%EF%B8%8F-installation--configuration)
6. [🗄️ Database Setup](#%EF%B8%8F-database-setup)
7. [🤝 Group Details & Contributors](#-group-details--contributors)

---

## 🌟 Overview
**SUAMS** (Smart University Attendance Management System) is designed to streamline the attendance tracking process for universities. By utilizing a three-tier portal architecture (Admin, Lecturer, and Student), SUAMS replaces traditional paper-based roll calls with live, one-click attendance logging, real-time statistics generation, and student attendance percentage analytics.

---

## ✨ Key Features

### 👤 Student Portal
* **One-Click Attendance Logging**: Students can mark themselves present with a single click once a lecture session is set "LIVE" by their lecturer.
* **Attendance Percentage Tracker**: A dynamic progress dial shows real-time attendance percentage with safety alerts based on course limits.
* **Responsive Layout**: Designed for mobile and desktop screens, allowing students to check in using their phones.

### 🧑‍🏫 Lecturer Portal
* **Session Controls**: Activate new classes with date, start/end times, and lecture hours, or stop attendance instantly.
* **Live Class Monitor**: Visual pulses indicate active classes.
* **Student Attendance Reports**: Access a color-coded details grid indicating Pass (≥75%), Warning (50-74%), or Fail (<50%) attendance states.
* **Session Logs**: View historic details and previous student attendance logs.

### 🔑 Admin Portal
* **Unified Dashboard**: View metrics on total active students, lecturers, courses, and sessions.
* **User Management**: Register and configure new student and lecturer accounts.
* **Subject Assignment & Enrollment**: Add courses, allocate them to lecturers, and enroll students.

---

## 💻 Tech Stack
* **Frontend**: HTML5, Vanilla JavaScript, CSS3 (Custom Glassmorphism), Bootstrap 5.1.3, Font-Awesome Icons.
* **Backend**: PHP 8.x (Session management, secure parameterized prepared statements).
* **Database**: TiDB Cloud (MySQL-compatible online database) with SSL connection support.

---

## 📂 Project Structure
```text
smart attendence/
├── admin/                         # Admin Portal Files
│   ├── css_style.css              # Custom styling for admin dashboard
│   ├── dashboard.php              # Admin overview metrics page
│   ├── enroll_students.php        # Student course enrollment controller
│   ├── subjects.php               # Course manager page
│   ├── register.php               # User registration portal
│   └── login.php                  # Admin login panel
├── lecturer/                      # Lecturer Portal Files
│   ├── css_style.css              # Custom styling for lecturer dashboard
│   ├── index.php                  # Lecturer portal homepage
│   ├── subject_attendance.php     # Activate/stop live attendance sessions
│   ├── subject_attendance_report.php # Detailed student records and logs
│   └── login.php                  # Lecturer login panel
├── student/                       # Student Portal Files
│   ├── css_style.css              # Custom styling for student portal
│   ├── index.php                  # Student course navigation portal
│   ├── mark_attendance.php        # Dynamic check-in and progress dial page
│   └── login.php                  # Student login panel
├── backend/                       # Database and Utility Layer
│   ├── db.php                     # Central db connector with TiDB SSL configurations
│   └── database_setup.sql         # SQL database schema and mock dataset
└── README.md                      # Project documentation
```

---

## ⚙️ Installation & Configuration

### Prerequisites
* **XAMPP** (with Apache and PHP modules active)
* **Git** installed on your system

### 1. Project Deployment
Move the project folder directly to your local server's document root:
* **Windows (XAMPP)**: `C:\xampp\htdocs\smart attendence\` or `D:\xampp\htdocs\smart attendence\`

### 2. Database Connection Configuration
The database configurations are defined in `backend/db.php`. Ensure the parameters match your environment details:
```php
define('DB_HOST', 'your-database-host');
define('DB_USER', 'your-database-username');
define('DB_PASS', 'your-database-password');
define('DB_NAME', 'suams_db');
define('DB_PORT', '3306');
```

---

## 🗄️ Database Setup
Initialize the database structure by running the `backend/database_setup.sql` script in your local phpMyAdmin or remote database editor. It will create:
1. `admin` (Default: `admin1`, pass: `admin123`)
2. `users` (For Students & Lecturers)
3. `subjects`
4. `lecturer_subjects`
5. `enrollments`
6. `sessions`
7. `attendance`

---

## 🤝 Group Details & Contributors
* **Course**: Advanced Web Programming
* **Project Type**: Group Project / University Submission
* **Redesign Upgrades**: Implemented responsive glassmorphic interfaces and unified styling across all panels.

---
*Developed by Group 02 — © 2026. All rights reserved.*
