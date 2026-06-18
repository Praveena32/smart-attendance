<?php
if (!isset($_SESSION)) {
    session_start();
}
?>
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-user-graduate"></i> Smart Attendance
        </a>

        <div class="ms-auto">
            <?php if (isset($_SESSION['user_id'])): ?>
                <!-- Desktop Logout Button -->
                <a href="logout.php" class="btn btn-light text-danger fw-bold d-none d-md-inline-block shadow-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>

                <!-- Mobile Logout Icon -->
                <a href="logout.php" class="text-white d-md-none fs-4">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            <?php else: ?>
                <a href="login.php" class="btn btn-light text-primary fw-bold">Login</a>
            <?php endif; ?>
        </div>
    </div>
</nav>