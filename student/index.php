<?php
// ======================================
// STUDENT DASHBOARD - Main Page
// ======================================

// Start session to track logged in user
session_start();

// Include database connection file
include '../backend/db.php';

// Make sure user is logged in
requireLogin();

// Make sure user is a student
checkRole('student');

// Connect to database
$database_connection = getDBConnection();

// Get the logged-in student's ID
$student_id = $_SESSION['user_id'];

// ======================================
// FETCH ENROLLED SUBJECTS FOR STUDENT
// ======================================

// This query gets all subjects the student is enrolled in
// and checks if any of them have active (live) sessions
$subjects_query = "SELECT s.subject_code, s.subject_name,
          (SELECT COUNT(*) FROM sessions WHERE subject_code = s.subject_code AND status='active') as is_live 
          FROM subjects s 
          JOIN enrollments e ON s.subject_code = e.subject_code 
          WHERE e.student_id = ?
          ORDER BY s.subject_name ASC";

// Prepare the query
$prepared_statement = $database_connection->prepare($subjects_query);

// Bind the student ID parameter
$prepared_statement->bind_param("s", $student_id);

// Execute the query
$prepared_statement->execute();

// Get the results
$subjects_result = $prepared_statement->get_result();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - SUAMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="css_style.css?v=1.1" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Styling for subject cards */
        .subject-card {
            transition: transform 0.2s;
            cursor: pointer;
            border-left: 5px solid #6c757d;
        }

        /* Hover effect for cards */
        .subject-card:hover {
            transform: translateY(-5px);
        }

        /* Special styling for live sessions */
        .subject-card.live {
            border-left-color: #198754;
            background-color: #f8fff9;
        }

        /* Position for live badge */
        .live-badge {
            position: absolute;
            top: 10px;
            right: 10px;
        }

        /* Pulse animation for live indicator */
        .pulse {
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {
            0% {
                opacity: 1;
            }

            50% {
                opacity: 0.5;
            }

            100% {
                opacity: 1;
            }
        }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="container mt-4">

        <!-- Welcome message -->
        <h2 class="mb-4">Welcome, <?php echo $_SESSION['name']; ?></h2>
        <p class="text-muted">Select a subject to mark your attendance.</p>

        <!-- Grid of subject cards -->
        <div class="row">

            <!-- Loop through each subject -->
            <?php while ($subject = $subjects_result->fetch_assoc()): ?>
                <div class="col-md-6 col-lg-4 mb-4">

                    <!-- Link to attendance page for this subject -->
                    <a href="mark_attendance.php?subject_code=<?php echo $subject['subject_code']; ?>"
                        class="text-decoration-none text-dark">

                        <!-- Subject card -->
                        <!-- Add 'live pulse' class if there's an active session -->
                        <div class="card h-100 subject-card <?php if ($subject['is_live'] > 0) {
                            echo 'live pulse';
                        } ?>">
                            <div class="card-body position-relative p-4">

                                <!-- Show LIVE badge if session is active -->
                                <?php if ($subject['is_live'] > 0): ?>
                                    <span class="badge bg-success live-badge shadow-sm">
                                        <i class="fas fa-circle fa-xs me-1"></i> LIVE
                                    </span>
                                <?php endif; ?>

                                <!-- Subject icon (first 2 letters of subject name) -->
                                <div class="subject-icon shadow-sm">
                                    <?php echo strtoupper(substr($subject['subject_name'], 0, 2)); ?>
                                </div>

                                <!-- Subject name -->
                                <h5 class="card-title fw-bold mb-1">
                                    <?php echo $subject['subject_name']; ?>
                                </h5>

                                <!-- Subject code -->
                                <p class="text-muted mb-0 small text-uppercase fw-bold tracking-wide">
                                    <?php echo $subject['subject_code']; ?>
                                </p>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endwhile; ?>

        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>

</html>