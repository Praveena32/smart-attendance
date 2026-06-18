<?php
// lecturer subject attendance management
// page lets lecturers start stop and view session history

// header starts session checks auth and provides conn and lecturer id
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Attendance - SUAMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css_style.css?v=1.1" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <?php include 'header.php'; ?>

    <?php
    // section 1 verify subject access

    // get subject code from url
    if (isset($_GET['subject_code'])) {
        $subject_code = $_GET['subject_code'];
    } else {
        $subject_code = '';
    }

    $subject_name = "Unknown Subject";

    // to verify this subject belongs to this lecturer
    if ($subject_code) {
        // check if lecturer owns the subject
        $check_query = "SELECT s.subject_name 
                        FROM subjects s 
                        JOIN lecturer_subjects ls ON s.subject_code = ls.subject_code 
                        WHERE s.subject_code = ? AND ls.lecturer_id = ?";

        $prepared_statement = $conn->prepare($check_query);
        $prepared_statement->bind_param("ss", $subject_code, $lecturer_id);
        $prepared_statement->execute();
        $check_result = $prepared_statement->get_result();

        // check if we found the subject
        if ($check_result->num_rows > 0) {
            // subject found - get the name
            $subject_data = $check_result->fetch_assoc();
            $subject_name = $subject_data['subject_name'];
        } else {
            // subject not found or lecturer doesn't have access
            echo "<div class='alert alert-danger m-3'>Invalid Subject or Access Denied.</div>";
            exit();
        }
    } else {
        // no subject code provided - redirect to home
        header("Location: index.php");
        exit();
    }

    // section 2 handle form submissions

    // stop session check
    $form_submitted = ($_SERVER['REQUEST_METHOD'] == 'POST');
    $stop_button_clicked = isset($_POST['stop_session_id']);

    if ($form_submitted && $stop_button_clicked) {
        // get the session ID to stop
        $session_id = $_POST['stop_session_id'];

        // update session status to 'ended'
        $stop_query = "UPDATE sessions SET status = 'ended' WHERE id = ? AND lecturer_id = ?";
        $prepared_statement = $conn->prepare($stop_query);
        $prepared_statement->bind_param("is", $session_id, $lecturer_id);

        // try to stop the session
        if ($prepared_statement->execute()) {
            $success_msg = "Session stopped successfully. Students can no longer attend.";
        }
    }

  // start session check
    $start_button_clicked = isset($_POST['start_session']);

    if ($form_submitted && $start_button_clicked) {
        // first, check if there is already an active session
        $check_active_query = "SELECT id FROM sessions WHERE subject_code = ? AND status = 'active'";
        $prepared_statement = $conn->prepare($check_active_query);
        $prepared_statement->bind_param("s", $subject_code);
        $prepared_statement->execute();
        $active_check_result = $prepared_statement->get_result();

        // check if an active session already exists
        if ($active_check_result->num_rows > 0) {
            // already have an active session - show error
            $error_msg = "There is already an active session for this subject! Please stop it first.";
        } else {
            // no active session - proceed to create one
    
            // get form data
            $session_date = $_POST['session_date'];
            $start_time = $_POST['start_time'];
            $end_time = $_POST['end_time'];
            $lecture_hours = $_POST['lecture_hours'];

            // insert new session into database
            $insert_query = "INSERT INTO sessions (subject_code, lecturer_id, session_date, start_time, end_time, lecture_hours, status) 
                            VALUES (?, ?, ?, ?, ?, ?, 'active')";
            $prepared_statement = $conn->prepare($insert_query);
            $prepared_statement->bind_param("ssssss", $subject_code, $lecturer_id, $session_date, $start_time, $end_time, $lecture_hours);

            // try to insert the session
            if ($prepared_statement->execute()) {
                $success_msg = "Class Started! Students can now mark their attendance.";
            } else {
                $error_msg = "Error starting session: " . $conn->error;
            }
        }
    }

	// section 3 fetch session history
	
    // get all sessions for this subject (newest first)
    $history_query = "SELECT * FROM sessions WHERE subject_code = ? ORDER BY session_date DESC, start_time DESC";
    $prepared_statement = $conn->prepare($history_query);
    $prepared_statement->bind_param("s", $subject_code);
    $prepared_statement->execute();
    $history_result = $prepared_statement->get_result();

    // loop through results to find active session and store all data
    $active_session = null;
    $history_data = [];

    while ($row = $history_result->fetch_assoc()) {
        // check if this is an active session
        if ($row['status'] == 'active') {
            $active_session = $row;
        }
        // add to history array
        $history_data[] = $row;
    }
    ?>

  <!-- section 4 display page content -->

    <div class="container-fluid">

        <!-- back button -->
        <div
            class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2"><?php echo $subject_name; ?> <small
                    class="text-muted h6"><?php echo $subject_code; ?></small></h1>

            <!-- view Attendance Report button -->
            <a href="subject_attendance_report.php?subject_code=<?php echo $subject_code; ?>" class="btn btn-info">
                <i class="fas fa-users"></i> View Attendance Report
            </a>
        </div>

        <!-- success message (if exists) -->
        <?php if (isset($success_msg)): ?>
            <div class="alert alert-success"><?php echo $success_msg; ?></div>
        <?php endif; ?>

        <!-- error message (if exists) -->
        <?php if (isset($error_msg)): ?>
            <div class="alert alert-danger"><?php echo $error_msg; ?></div>
        <?php endif; ?>

        <!-- session Control Card -->
        <div class="card mb-4 shadow-sm border-primary">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-clock"></i> Session Control</h5>
            </div>
            <div class="card-body">

                <!-- check if there is an active session -->
                <?php if ($active_session): ?>
                    <!-- active session exists - show STOP button -->
                    <div class="text-center py-3">
                        <h3 class="text-success animate-pulse"><i class="fas fa-circle"></i> Class is LIVE</h3>
                        <p class="lead">Started at <?php echo date('h:i A', strtotime($active_session['start_time'])); ?>
                        </p>

                        <!-- form to stop the session -->
                        <form method="POST">
                            <input type="hidden" name="stop_session_id" value="<?php echo $active_session['id']; ?>">
                            <button type="submit" class="btn btn-danger btn-lg px-5">
                                <i class="fas fa-stop-circle"></i> STOP ATTENDANCE
                            </button>
                        </form>
                    </div>

                <?php else: ?>
                    <!-- no active session - show START form -->
                    <form method="POST" class="row g-3">
                        <input type="hidden" name="start_session" value="1">

                        <!-- date field -->
                        <div class="col-md-3">
                            <label class="form-label">Date</label>
                            <input type="date" name="session_date" class="form-control" value="<?php echo date('Y-m-d'); ?>"
                                required>
                        </div>

                        <!-- start time field -->
                        <div class="col-md-3">
                            <label class="form-label">Start Time</label>
                            <input type="time" name="start_time" class="form-control" value="<?php echo date('H:i'); ?>"
                                required>
                        </div>

                        <!-- end time field -->
                        <div class="col-md-3">
                            <label class="form-label">End Time</label>
                            <input type="time" name="end_time" class="form-control" required>
                        </div>

                        <!-- lecture hours field -->
                        <div class="col-md-3">
                            <label class="form-label">Hours</label>
                            <input type="number" step="0.5" name="lecture_hours" class="form-control" placeholder="e.g. 2.0"
                                required>
                        </div>

                        <!-- submit button -->
                        <div class="col-12 text-end">
                            <button type="submit" class="btn btn-success px-4">
                                <i class="fas fa-play"></i> Activate Session
                            </button>
                        </div>
                    </form>
                <?php endif; ?>

            </div>
        </div>

        <!-- session history table -->
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-history"></i> Attendance History</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Date</th>
                                <th>Period</th>
                                <th>Hours</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- check if we have any history -->
                            <?php if (count($history_data) > 0): ?>
                                <!-- loop through each session -->
                                <?php foreach ($history_data as $row): ?>
                                    <tr>
                                        <!-- session date -->
                                        <td class="ps-4 fw-bold"><?php echo date('M d, Y', strtotime($row['session_date'])); ?>
                                        </td>

                                        <!-- time period -->
                                        <td>
                                            <?php echo date('h:i A', strtotime($row['start_time'])); ?> -
                                            <?php
                                            if ($row['end_time']) {
                                                echo date('h:i A', strtotime($row['end_time']));
                                            } else {
                                                echo '...';
                                            }
                                            ?>
                                        </td>

                                        <!-- lecture hours -->
                                        <td><?php echo $row['lecture_hours']; ?> hrs</td>

                                        <!-- Status badge -->
                                        <td>
                                            <?php if ($row['status'] == 'active'): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Ended</span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- view details button -->
                                        <td class="text-end pe-4">
                                            <a href="view_session.php?session_id=<?php echo $row['id']; ?>"
                                                class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-list"></i> View List
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <!-- no sessions found -->
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">No previous sessions found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>

</html>