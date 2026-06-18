<?php
// start session if not already started
// sessions help store user data between pages
if (!isset($_SESSION)) {
    session_start();
}

// include database connection file
// file contains database connection functions
include_once '../backend/db.php';

// check whether user is logged in
// prevents access without login
requireLogin();

// check whether user role is lecturer
// restricts access to lecturer only pages
checkRole('lecturer');

// get database connection
$conn = getDBConnection();

// get lecturer id from session
// value is set during login
$lecturer_id = $_SESSION['user_id'];

// get lecturer name from session
$lecturer_name = $_SESSION['name'];
?>

<!-- simple top navigation bar -->
<nav
    style="background-color: #87CEEB; padding: 15px 30px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); position: sticky; top: 0; z-index: 1000;">
    <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
        <!-- left side logo and title -->
        <div style="display: flex; align-items: center; color: white; font-size: 24px; font-weight: bold;">
            <i class="fas fa-university" style="margin-right: 10px; font-size: 28px;"></i>
            <span>SUAMS Lecturer</span>
        </div>

        <!-- right side logout button -->
        <div>
            <!-- logout button -->
            <a href="logout.php"
                style="background-color: #dc3545; color: white; padding: 10px 25px; border-radius: 25px; text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; transition: all 0.3s ease;">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
</nav>

<!-- main content wrapper closed in footer file -->
<div class="main-wrapper">