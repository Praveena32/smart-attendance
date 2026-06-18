<?php
include '../backend/db.php';
requireLogin();
checkRole('admin');
$conn = getDBConnection();

// Simple Stats Queries
$total_students = $conn->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetch_row()[0];
$total_lecturers = $conn->query("SELECT COUNT(*) FROM users WHERE role='lecturer'")->fetch_row()[0];
$total_subjects = $conn->query("SELECT COUNT(*) FROM subjects")->fetch_row()[0];
$total_sessions = $conn->query("SELECT COUNT(*) FROM sessions")->fetch_row()[0];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - SUAMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css_style.css?v=1.1" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Dashboard Overview</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <div class="btn-group me-2">
                <button type="button" class="btn btn-sm btn-outline-secondary">Export Report</button>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white stats-card shadow">
                <div class="card-body text-center">
                    <i class="fas fa-user-graduate fa-3x mb-2"></i>
                    <h3><?php echo $total_students; ?></h3>
                    <p>Total Students</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white stats-card shadow">
                <div class="card-body text-center">
                    <i class="fas fa-chalkboard-teacher fa-3x mb-2"></i>
                    <h3><?php echo $total_lecturers; ?></h3>
                    <p>Total Lecturers</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark stats-card shadow">
                <div class="card-body text-center">
                    <i class="fas fa-book fa-3x mb-2"></i>
                    <h3><?php echo $total_subjects; ?></h3>
                    <p>Active Subjects</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white stats-card shadow">
                <div class="card-body text-center">
                    <i class="fas fa-clock fa-3x mb-2"></i>
                    <h3><?php echo $total_sessions; ?></h3>
                    <p>Total Sessions</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity / Quick Actions -->
    <div class="row">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h5 class="mb-0">System Status</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <strong>System is running smoothly.</strong> All database connections are active.
                    </div>
                    <p>Welcome to the new Admin Panel. You can use the sidebar to navigate to different sections.</p>
                    <ul>
                        <li><strong>Register:</strong> Add new students or lecturers to the system.</li>
                        <li><strong>Subjects:</strong> Create new subjects and assign them to lecturers.</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h5 class="mb-0">Quick Actions</h5>
                </div>
                <div class="card-body d-grid gap-2">
                    <a href="register.php" class="btn btn-outline-primary"><i class="fas fa-user-plus"></i> Add New User</a>
                    <a href="subjects.php" class="btn btn-outline-success"><i class="fas fa-book-medical"></i> Add New Subject</a>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>