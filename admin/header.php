<?php
if (!isset($_SESSION)) {
    session_start();
}
// Get current page name for active state
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Sidebar Navigation -->
<div class="sidebar">
    <div class="sidebar-header">
        <h3><i class="fas fa-user-shield"></i> Admin</h3>
    </div>

    <ul class="sidebar-menu">
        <li>
            <a href="dashboard.php" class="menu-item <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i> <span class="menu-text">Dashboard</span>
            </a>
        </li>
        <li>
            <a href="register.php" class="menu-item <?php echo ($current_page == 'register.php') ? 'active' : ''; ?>">
                <i class="fas fa-user-plus"></i> <span class="menu-text">Register</span>
            </a>
        </li>
        <li>
            <a href="enroll_students.php"
                class="menu-item <?php echo ($current_page == 'enroll_students.php') ? 'active' : ''; ?>">
                <i class="fas fa-user-graduate"></i> <span class="menu-text">Enroll Students</span>
            </a>
        </li>
        <li>
            <a href="subjects.php" class="menu-item <?php echo ($current_page == 'subjects.php') ? 'active' : ''; ?>">
                <i class="fas fa-book"></i> <span class="menu-text">Subjects</span>
            </a>
        </li>
    </ul>

    <div class="logout-container">
        <a href="logout.php" class="btn-logout">
            <i class="fas fa-sign-out-alt"></i> <span class="menu-text">Logout</span>
        </a>
    </div>
</div>

<!-- Main Content Wrapper Start (Closed in Footer or each page) -->
<div class="main-content">