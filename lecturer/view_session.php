<?php
// subject attendance report page

// header.php starts session checks authentication and gives $conn and $lecturer_id
?>
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session Details - SUAMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css_style.css?v=1.1" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <?php include 'header.php'; ?>

    <?php

    //section 1 - handle delete confirmation

    
    // check if user clicked delete link (2-step process)
    $delete_requested = isset($_GET['confirm_delete']);
    $session_id_provided = isset($_GET['session_id']);

    if ($delete_requested && $session_id_provided) {
        // user clicked delete - show confirmation
        $attendance_id = intval($_GET['confirm_delete']);
        $session_id_check = intval($_GET['session_id']);
        ?>
        <!-- confirmation message box -->
        <div class="container-fluid mt-3">
            <div class="alert alert-warning">
                <h5><i class="fas fa-exclamation-triangle"></i> Confirm Deletion</h5>
                <p>Are you sure you want to delete this attendance record?</p>

                <!-- form to actually delete -->
                <form method="POST" class="d-inline">
                    <input type="hidden" name="delete_attendance_id" value="<?php echo $attendance_id; ?>">
                    <button type="submit" class="btn btn-danger">Yes, Delete</button>
                    <a href="view_session.php?session_id=<?php echo $session_id_check; ?>"
                        class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
        <?php
    }

    // section 2 - process delete account
    
    // check if delete form was submitted
    $form_submitted = ($_SERVER['REQUEST_METHOD'] == 'POST');
    $delete_confirmed = isset($_POST['delete_attendance_id']);

    if ($form_submitted && $delete_confirmed) {
        // user confirmed deletion
        $attendance_id = intval($_POST['delete_attendance_id']);

        // step 1: verify this lecturer owns this session
        $verify_query = "SELECT a.id FROM attendance a 
                        JOIN sessions s ON a.session_id = s.id 
                        WHERE a.id = ? AND s.lecturer_id = ?";
        $prepared_statement = $conn->prepare($verify_query);
        $prepared_statement->bind_param("is", $attendance_id, $lecturer_id);
        $prepared_statement->execute();
        $verify_result = $prepared_statement->get_result();

        // check if lecturer has permission
        if ($verify_result->num_rows > 0) {
            // step 2: lecturer owns it - proceed with deletion
            $delete_query = "DELETE FROM attendance WHERE id = ?";
            $prepared_statement = $conn->prepare($delete_query);
            $prepared_statement->bind_param("i", $attendance_id);

            // try to delete
            if ($prepared_statement->execute()) {
                $success_msg = "Attendance record deleted successfully.";
            } else {
                $error_msg = "Error deleting attendance.";
            }
        } else {
            // lecturer doesn't own this session
            $error_msg = "Unauthorized action.";
        }
    }
    ?>

    <?php
	
    // Ssection 3 -get session information
  
    // get session ID from url
    if (isset($_GET['session_id'])) {
        $session_id = intval($_GET['session_id']);
    } else {
        $session_id = 0;
    }

    // check if session ID was provided
    if (!$session_id) {
        echo "<div class='alert alert-danger m-3'>";
        echo "Error: Invalid Session ID. Please go back and try again.";
        echo "</div>";
        exit();
    }

    // fetch session details and verify lecturer owns it
    $session_query = "SELECT s.*, sub.subject_name, sub.subject_code 
                     FROM sessions s 
                     JOIN subjects sub ON s.subject_code = sub.subject_code 
                     WHERE s.id = ? AND s.lecturer_id = ?";
    $prepared_statement = $conn->prepare($session_query);
    $prepared_statement->bind_param("is", $session_id, $lecturer_id);
    $prepared_statement->execute();
    $session_result = $prepared_statement->get_result();

    // check if session was found
    if ($session_result->num_rows == 0) {
        echo "<div class='alert alert-danger m-3'>";
        echo "Error: Session not found or access denied.";
        echo "</div>";
        exit();
    }

    // get the session data
    $session = $session_result->fetch_assoc();

    // section 4 - get attendance list
    
    // fetch all students who attended this session
    $attendance_query = "SELECT a.id, a.student_id, u.name as student_name 
                        FROM attendance a 
                        JOIN users u ON a.student_id = u.user_id 
                        WHERE a.session_id = ? 
                        ORDER BY u.name ASC";
    $prepared_statement = $conn->prepare($attendance_query);
    $prepared_statement->bind_param("i", $session_id);
    $prepared_statement->execute();
    $attendance_list = $prepared_statement->get_result();
    ?>
	
    <!-- section 5 - display page content -->

    <div class="container-fluid">

        <!-- back button to return to subject page -->
        <div class="mt-3">
            <a href="subject_attendance.php?subject_code=<?php echo $session['subject_code']; ?>"
                class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Back to Attendance History
            </a>
        </div>

        <!-- success message (if exists) -->
        <?php if (isset($success_msg)): ?>
            <div class="alert alert-success mt-3"><?php echo $success_msg; ?></div>
        <?php endif; ?>

        <!-- error message (if exists) -->
        <?php if (isset($error_msg)): ?>
            <div class="alert alert-danger mt-3"><?php echo $error_msg; ?></div>
        <?php endif; ?>

        <!-- session Details Card -->
        <div class="card shadow-sm mt-4 mb-4">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="fas fa-calendar-check"></i> Session Details</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <!-- subject information -->
                        <p><strong>Subject:</strong>
                            <?php echo $session['subject_name']; ?> (
                            <?php echo $session['subject_code']; ?>)
                        </p>

                        <!-- session date -->
                        <p><strong>Date:</strong>
                            <?php echo date('l, F j, Y', strtotime($session['session_date'])); ?>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <!-- session time -->
                        <p><strong>Time:</strong>
                            <?php echo date('h:i A', strtotime($session['start_time'])); ?> -
                            <?php
                            if ($session['end_time']) {
                                echo date('h:i A', strtotime($session['end_time']));
                            } else {
                                echo 'Ongoing';
                            }
                            ?>
                        </p>

                        <!-- lecture hours -->
                        <p><strong>Lecture Hours:</strong>
                            <?php echo $session['lecture_hours']; ?> hrs
                        </p>

                        <!-- session status -->
                        <p><strong>Status:</strong>
                            <?php if ($session['status'] == 'active'): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Ended</span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- attendance list card -->
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="fas fa-users"></i> Students Who Attended (<?php echo $attendance_list->num_rows; ?>)
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">#</th>
                                <th>Student ID</th>
                                <th>Student Name</th>
                                <th class="text-end pe-4">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- check if any students attended -->
                            <?php if ($attendance_list->num_rows > 0): ?>
                                <?php
                                // counter for row numbers
                                $counter = 1;
                                ?>

                                <!-- loop through each student -->
                                <?php while ($student = $attendance_list->fetch_assoc()): ?>
                                    <tr>
                                        <!-- row number -->
                                        <td class="ps-4">
                                            <?php echo $counter; ?>
                                        </td>

                                        <!-- student ID -->
                                        <td class="fw-bold">
                                            <?php echo $student['student_id']; ?>
                                        </td>

                                        <!-- student name -->
                                        <td>
                                            <?php echo $student['student_name']; ?>
                                        </td>

                                        <!-- delete button -->
                                        <td class="text-end pe-4">
                                            <a href="?session_id=<?php echo $session_id; ?>&confirm_delete=<?php echo $student['id']; ?>"
                                                class="btn btn-sm btn-outline-danger">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        </td>
                                    </tr>

                                    <?php
                                    // increment counter
                                    $counter++;
                                    ?>
                                <?php endwhile; ?>

                            <?php else: ?>
                                <!-- no students attended -->
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        <i class="fas fa-inbox fa-3x mb-2"></i>
                                        <p>No students have marked attendance for this session yet.</p>
                                    </td>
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