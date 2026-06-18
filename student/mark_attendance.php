<?php
// ============================================
// SECTION 1: CHECK USER PERMISSIONS
// ============================================

// Start the session to track logged-in user
session_start();

// Include database connection file
include '../backend/db.php';

// Make sure user is logged in
requireLogin();

// Make sure user is a student (not lecturer or admin)
checkRole('student');

// ============================================
// SECTION 2: GET SUBJECT INFORMATION
// ============================================

// Connect to the database
$database_connection = getDBConnection();

// Get the logged-in student's ID from session
$student_id = $_SESSION['user_id'];

// Get subject code from URL (example: mark_attendance.php?subject_code=CS101)
if (isset($_GET['subject_code'])) {
    $subject_code = $_GET['subject_code'];
} else {
    $subject_code = '';
}

// If no subject code was provided, redirect back to homepage
if (!$subject_code) {
    header("Location: index.php");
    exit();
}

// STEP 1: Find the subject name from database
$subject_query = "SELECT subject_name FROM subjects WHERE subject_code = ?";
$prepared_statement = $database_connection->prepare($subject_query);
$prepared_statement->bind_param("s", $subject_code);
$prepared_statement->execute();
$subject_result = $prepared_statement->get_result();

// Check if subject exists in database
if ($subject_result->num_rows > 0) {
    // Get the subject details
    $subject_data = $subject_result->fetch_assoc();
    $subject_name = $subject_data['subject_name'];
} else {
    // If not found, just use the subject code as the name
    $subject_name = $subject_code;
}

// STEP 2: Check if there is an active session for this subject
$session_query = "SELECT * FROM sessions WHERE subject_code = ? AND status = 'active' LIMIT 1";
$prepared_statement = $database_connection->prepare($session_query);
$prepared_statement->bind_param("s", $subject_code);
$prepared_statement->execute();
$active_session = $prepared_statement->get_result()->fetch_assoc();

// ============================================
// SECTION 3: CALCULATE ATTENDANCE PERCENTAGE
// ============================================

// STEP 3A: Calculate total lecture hours for this subject
// Include both active and ended sessions so percentage updates immediately
$total_hours_query = "SELECT SUM(lecture_hours) as total_hrs FROM sessions WHERE subject_code = ?";
$prepared_statement = $database_connection->prepare($total_hours_query);
$prepared_statement->bind_param("s", $subject_code);
$prepared_statement->execute();
$total_hours_result = $prepared_statement->get_result();
$total_hours_data = $total_hours_result->fetch_assoc();

// Use total hours if found, otherwise use 0
if ($total_hours_data['total_hrs'] != null) {
    $total_hours = $total_hours_data['total_hrs'];
} else {
    $total_hours = 0;
}

// STEP 3B: Calculate hours attended by this student
// Include both active and ended sessions so percentage updates immediately
$attended_hours_query = "SELECT SUM(s.lecture_hours) as attended_hrs 
                         FROM attendance a 
                         JOIN sessions s ON a.session_id = s.id 
                         WHERE a.student_id = ? AND s.subject_code = ?";
$prepared_statement = $database_connection->prepare($attended_hours_query);
$prepared_statement->bind_param("ss", $student_id, $subject_code);
$prepared_statement->execute();
$attended_hours_result = $prepared_statement->get_result();
$attended_hours_data = $attended_hours_result->fetch_assoc();

// Use attended hours if found, otherwise use 0
if ($attended_hours_data['attended_hrs'] != null) {
    $attended_hours = $attended_hours_data['attended_hrs'];
} else {
    $attended_hours = 0;
}

// STEP 3C: Calculate percentage
if ($total_hours > 0) {
    $percentage = round(($attended_hours / $total_hours) * 100, 1);
} else {
    $percentage = 0;
}

// ============================================
// SECTION 4: HANDLE ATTENDANCE MARKING
// ============================================

// Check if form was submitted
$form_was_submitted = ($_SERVER['REQUEST_METHOD'] == 'POST');

// Check if mark present button was clicked
$mark_button_clicked = isset($_POST['mark_present']);

// Check if there is an active session
$session_is_active = ($active_session != null);

// Only process if all conditions are true
if ($form_was_submitted && $mark_button_clicked && $session_is_active) {

    // Get the session ID
    $session_id = $active_session['id'];

    // Double check that session is still active
    $check_query = "SELECT status FROM sessions WHERE id = $session_id";
    $check_result = $database_connection->query($check_query);
    $check_data = $check_result->fetch_assoc();

    // Verify session is active
    if ($check_data && $check_data['status'] == 'active') {

        // Check if student already marked attendance for this session
        $check_attendance_query = "SELECT id FROM attendance WHERE session_id = ? AND student_id = ?";
        $prepared_statement = $database_connection->prepare($check_attendance_query);
        $prepared_statement->bind_param("is", $session_id, $student_id);
        $prepared_statement->execute();
        $attendance_check_result = $prepared_statement->get_result();

        // Check if attendance was already marked
        if ($attendance_check_result->num_rows > 0) {
            // Student already marked attendance
            $msg_type = "warning";
            $msg = "Attendance already marked for this session.";
        } else {
            // Mark attendance - insert into database
            $insert_query = "INSERT INTO attendance (session_id, student_id) VALUES (?, ?)";
            $prepared_statement = $database_connection->prepare($insert_query);
            $prepared_statement->bind_param("is", $session_id, $student_id);

            // Try to insert the attendance record
            if ($prepared_statement->execute()) {
                // Success! Store message in session and redirect
                $_SESSION['success_message'] = "Attendance marked successfully!";
                header("Location: mark_attendance.php?subject_code=" . $subject_code);
                exit();
            } else {
                // Failed to insert
                $msg_type = "danger";
                $msg = "Error marking attendance: " . $database_connection->error;
            }
        }

    } else {
        // Session is no longer active
        $msg_type = "danger";
        $msg = "Session has ended or is invalid.";
        $active_session = null; // Hide the attendance button
    }
}

// Check if there's a success message in session
if (isset($_SESSION['success_message'])) {
    $msg_type = "success";
    $msg = $_SESSION['success_message'];
    // Remove the message from session so it only shows once
    unset($_SESSION['success_message']);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Attendance - SUAMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="css_style.css?v=1.1" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <?php
    // Determine circle color based on percentage
    if ($percentage >= 80) {
        $circle_color = '#28a745'; // Green for >= 80%
    } elseif ($percentage >= 50) {
        $circle_color = '#ffc107'; // Yellow for 50-79%
    } else {
        $circle_color = '#dc3545'; // Red for < 50%
    }
    ?>
    <style>
        /* Progress circle styling with color-coded background */
        .progress-circle {
            width: 150px;
            height: 150px;
            background: conic-gradient(<?php echo $circle_color; ?>
                    <?php echo $percentage; ?>
                    %, #e9ecef 0);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
        }

        .progress-circle span {
            background: white;
            width: 120px;
            height: 120px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: bold;
            color: #2c3e50;
        }
    </style>
</head>

<body class="d-flex flex-column min-vh-100">
    <div class="container mt-5 text-center flex-grow-1">

        <!-- Back button to return to subject list -->
        <a href="index.php" class="btn btn-outline-secondary mb-4">
            <i class="fas fa-arrow-left"></i> Back
        </a>

        <!-- Subject name and code -->
        <h1 class="display-5 mb-2"><?php echo $subject_name; ?></h1>
        <p class="text-muted mb-5"><?php echo $subject_code; ?></p>

        <!-- Attendance Statistics Card -->
        <div class="card stats-card mb-4 mx-auto" style="max-width: 450px;">
            <div class="card-body text-center p-4">
                <h6 class="text-uppercase text-muted fw-bold mb-4">You have attended</h6>

                <!-- Circular progress indicator showing percentage -->
                <div class="progress-circle mb-3">
                    <span><?php echo $percentage; ?>%</span>
                </div>

                <!-- Show hours attended out of total -->
                <p class="text-muted mb-0">
                    <strong><?php echo $attended_hours; ?></strong> hours out of
                    <strong><?php echo $total_hours; ?></strong> total
                </p>
            </div>
        </div>

        <!-- Show success or error message if exists -->
        <?php if (isset($msg)): ?>
            <div class="alert alert-<?php echo $msg_type; ?> mx-auto" style="max-width: 600px;">
                <?php echo $msg; ?>
            </div>
        <?php endif; ?>

        <!-- Mark Attendance Section -->
        <div class="py-4">

            <!-- Check if there is an active session -->
            <?php if ($active_session): ?>
                <!-- Active session found - show attendance button -->
                <div class="card shadow border-success mx-auto" style="max-width: 600px;">
                    <div class="card-header bg-success text-white">
                        <i class="fas fa-broadcast-tower animate-pulse"></i> LIVE SESSION FOUND
                    </div>
                    <div class="card-body">
                        <h4 class="mb-3">Session Active</h4>
                        <p>
                            <strong>Date:</strong>
                            <?php echo date('M d, Y', strtotime($active_session['session_date'])); ?><br>
                            <strong>Started:</strong> <?php echo date('h:i A', strtotime($active_session['start_time'])); ?>
                        </p>

                        <!-- Form to mark attendance -->
                        <form method="POST">
                            <input type="hidden" name="mark_present" value="1">
                            <button type="submit" class="btn btn-primary btn-lg w-100 rounded-pill">
                                <i class="fas fa-hand-paper me-2"></i> Click to Attend
                            </button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <!-- No active session - show waiting message -->
                <div class="text-muted">
                    <i class="fas fa-mug-hot fa-3x mb-3"></i>
                    <h4>No active session</h4>
                    <p>Wait for the lecturer to start a session.</p>
                </div>
            <?php endif; ?>

        </div>

    </div>

    <?php include 'footer.php'; ?>
</body>

</html>