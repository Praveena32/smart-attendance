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
    <title>Attendance Report - SUAMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css_style.css?v=1.1" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Color coding for attendance rows */
        .attendance-high {
            background-color: #d4edda !important;
        }

        .attendance-medium {
            background-color: #fff3cd !important;
        }

        .attendance-low {
            background-color: #f8d7da !important;
        }
    </style>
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

   // check if lecturer owns the subject
    if (!$subject_code) {
        header("Location: index.php");
        exit();
    }

    // verify this subject belongs to this lecturer
    $verify_query = "SELECT s.subject_name 
                     FROM subjects s 
                     JOIN lecturer_subjects ls ON s.subject_code = ls.subject_code 
                     WHERE s.subject_code = ? AND ls.lecturer_id = ?";
    $prepared_statement = $conn->prepare($verify_query);
    $prepared_statement->bind_param("ss", $subject_code, $lecturer_id);
    $prepared_statement->execute();
    $verify_result = $prepared_statement->get_result();

    // check if subject was found
    if ($verify_result->num_rows == 0) {
        echo "<div class='alert alert-danger m-3'>Invalid Subject or Access Denied.</div>";
        exit();
    }

    // get subject name
    $subject_data = $verify_result->fetch_assoc();
    $subject_name = $subject_data['subject_name'];

    // section 2 handle form submissions

    // stop session check
    $total_hours_query = "SELECT SUM(lecture_hours) as total_hrs 
                         FROM sessions 
                         WHERE subject_code = ? AND status = 'ended'";
    $prepared_statement = $conn->prepare($total_hours_query);
    $prepared_statement->bind_param("s", $subject_code);
    $prepared_statement->execute();
    $total_result = $prepared_statement->get_result();
    $total_data = $total_result->fetch_assoc();

    // Use total hours if found, otherwise 0
    if ($total_data['total_hrs'] != null) {
        $total_hours = $total_data['total_hrs'];
    } else {
        $total_hours = 0;
    }

    // section 3 fetch session history
    
    // get all students enrolled in this subject with their attendance
    $students_query = "SELECT 
                        e.student_id,
                        u.name as student_name
                      FROM enrollments e
                      JOIN users u ON e.student_id = u.user_id
                      WHERE e.subject_code = ?
                      ORDER BY u.name ASC";
    $prepared_statement = $conn->prepare($students_query);
    $prepared_statement->bind_param("s", $subject_code);
    $prepared_statement->execute();
    $students_result = $prepared_statement->get_result();

    // store all student data with attendance calculations
    $students_data = [];

    while ($student = $students_result->fetch_assoc()) {
        $student_id = $student['student_id'];

        // calculate hours attended by this student
        $attended_query = "SELECT SUM(s.lecture_hours) as attended_hrs 
                          FROM attendance a 
                          JOIN sessions s ON a.session_id = s.id 
                          WHERE a.student_id = ? AND s.subject_code = ? AND s.status = 'ended'";
        $prepared_statement = $conn->prepare($attended_query);
        $prepared_statement->bind_param("ss", $student_id, $subject_code);
        $prepared_statement->execute();
        $attended_result = $prepared_statement->get_result();
        $attended_data = $attended_result->fetch_assoc();

        // use attended hours if found, otherwise 0
        if ($attended_data['attended_hrs'] != null) {
            $attended_hours = $attended_data['attended_hrs'];
        } else {
            $attended_hours = 0;
        }

        // calculate percentage
        if ($total_hours > 0) {
            $percentage = round(($attended_hours / $total_hours) * 100, 1);
        } else {
            $percentage = 0;
        }

        // determine status and row color
        if ($percentage >= 75) {
            $status = "Pass";
            $status_class = "success";
            $row_class = "attendance-high";
        } elseif ($percentage >= 50) {
            $status = "Warning";
            $status_class = "warning";
            $row_class = "attendance-medium";
        } else {
            $status = "Fail";
            $status_class = "danger";
            $row_class = "attendance-low";
        }

        // add to students array
        $students_data[] = [
            'student_id' => $student_id,
            'student_name' => $student['student_name'],
            'attended_hours' => $attended_hours,
            'percentage' => $percentage,
            'status' => $status,
            'status_class' => $status_class,
            'row_class' => $row_class
        ];
    }
    ?>

    <!-- section 4 display page content -->

    <div class="container-fluid mt-4">

        <!-- page header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="fas fa-chart-bar"></i> Attendance Report</h2>
                <p class="text-muted mb-0">
                    <?php echo $subject_name; ?> (
                    <?php echo $subject_code; ?>)
                </p>
            </div>
            <a href="subject_attendance.php?subject_code=<?php echo $subject_code; ?>"
                class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Back to Subject
            </a>
        </div>

        <!-- summary statistics card -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <h3 class="text-primary">
                            <?php echo count($students_data); ?>
                        </h3>
                        <p class="text-muted mb-0">Total Students</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <h3 class="text-info">
                            <?php echo $total_hours; ?>
                        </h3>
                        <p class="text-muted mb-0">Total Hours</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <?php
                        // count students with >= 75% attendance
                        $pass_count = 0;
                        foreach ($students_data as $student) {
                            if ($student['percentage'] >= 75) {
                                $pass_count++;
                            }
                        }
                        ?>
                        <h3 class="text-success">
                            <?php echo $pass_count; ?>
                        </h3>
                        <p class="text-muted mb-0">Students Passing (≥75%)</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <?php
                        // count students with < 75% attendance
                        $fail_count = count($students_data) - $pass_count;
                        ?>
                        <h3 class="text-danger">
                            <?php echo $fail_count; ?>
                        </h3>
                        <p class="text-muted mb-0">Students Below 75%</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- attendance table card -->
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-table"></i> Student Attendance Details</h5>
            </div>
            <div class="card-body p-0">
                <?php if (count($students_data) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">#</th>
                                    <th>Student ID</th>
                                    <th>Student Name</th>
                                    <th>Total Hours</th>
                                    <th>Hours Attended</th>
                                    <th>Hours Missed</th>
                                    <th>Percentage</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $counter = 1;
                                foreach ($students_data as $student):
                                    $hours_missed = $total_hours - $student['attended_hours'];
                                    ?>
                                    <tr class="<?php echo $student['row_class']; ?>">
                                        <!-- row number -->
                                        <td class="ps-4">
                                            <?php echo $counter; ?>
                                        </td>

                                        <!-- student ID -->
                                        <td class="fw-bold">
                                            <?php echo $student['student_id']; ?>
                                        </td>

                                        <!-- student Name -->
                                        <td>
                                            <?php echo $student['student_name']; ?>
                                        </td>

                                        <!-- total hours -->
                                        <td>
                                            <?php echo $total_hours; ?> hrs
                                        </td>

                                        <!-- hours attended -->
                                        <td class="text-success">
                                            <?php echo $student['attended_hours']; ?> hrs
                                        </td>

                                        <!-- hours missed -->
                                        <td class="text-danger">
                                            <?php echo $hours_missed; ?> hrs
                                        </td>

                                        <!-- percentage -->
                                        <td>
                                            <strong class="text-<?php echo $student['status_class']; ?>">
                                                <?php echo $student['percentage']; ?>%
                                            </strong>
                                        </td>

                                        <!-- status badge -->
                                        <td>
                                            <span class="badge bg-<?php echo $student['status_class']; ?>">
                                                <?php echo $student['status']; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php
                                    $counter++;
                                endforeach;
                                ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <!-- no students enrolled -->
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-users-slash fa-3x mb-3"></i>
                        <p>No students are enrolled in this subject yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- color legend -->
        <div class="card shadow-sm mt-4">
            <div class="card-body">
                <h6 class="mb-3"><i class="fas fa-info-circle"></i> Color Legend</h6>
                <div class="row">
                    <div class="col-md-4">
                        <span class="badge bg-success">Pass (≥75%)</span> - Green background
                    </div>
                    <div class="col-md-4">
                        <span class="badge bg-warning">Warning (50-74%)</span> - Yellow background
                    </div>
                    <div class="col-md-4">
                        <span class="badge bg-danger">Fail (<50%)< /span> - Red background
                    </div>
                </div>
            </div>
        </div>

    </div>

    <?php include 'footer.php'; ?>
</body>

</html>