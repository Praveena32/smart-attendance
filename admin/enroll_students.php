<?php
// Note: header.php handles session start and auth check
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Enroll Students - SUAMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css_style.css?v=1.1" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- DataTables for better list management -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
</head>

<body>
    <?php include 'header.php'; ?>
    <?php
    include '../backend/db.php';
    requireLogin();
    checkRole('admin');
    $conn = getDBConnection();

    // Ensure admin is logged in
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        header("Location: ../index.php");
        exit();
    }

    $subject_code = isset($_GET['subject_code']) ? $_GET['subject_code'] : '';
    $message = '';
    $error = '';

    // Fetch ALL Subjects for Dropdown (Admin can enroll for any subject)
    $all_subjects = $conn->query("SELECT subject_code, subject_name FROM subjects ORDER BY subject_name ASC");

    // Verify if current $subject_code (if set) is valid
    $subject_name = "";
    $valid_subject = false;

    if ($subject_code) {
        $check_subject = $conn->prepare("SELECT subject_name FROM subjects WHERE subject_code = ?");
        $check_subject->bind_param("s", $subject_code);
        $check_subject->execute();
        $res = $check_subject->get_result();

        if ($res->num_rows > 0) {
            $subject_name = $res->fetch_assoc()['subject_name'];
            $valid_subject = true;
        } else {
            $error = "Invalid Subject.";
            $subject_code = ''; // Reset if invalid
        }
    }

    // Handle Bulk Enrollment
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_enroll']) && $valid_subject) {
        if (!empty($_POST['student_ids'])) {
            $count = 0;
            $stmt = $conn->prepare("INSERT INTO enrollments (student_id, subject_code) VALUES (?, ?)");

            foreach ($_POST['student_ids'] as $sid) {
                $stmt->bind_param("ss", $sid, $subject_code);
                if ($stmt->execute()) {
                    $count++;
                }
            }
            $message = "$count student(s) enrolled successfully!";
        } else {
            $error = "No students selected!";
        }
    }

    // Handle Un-Enrollment
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['remove_student']) && $valid_subject) {
        $enroll_id = $_POST['enroll_id'];
        $unenroll = $conn->prepare("DELETE FROM enrollments WHERE id = ?");
        $unenroll->bind_param("i", $enroll_id);
        if ($unenroll->execute()) {
            $message = "Student removed from subject.";
        } else {
            $error = "Error: " . $conn->error;
        }
    }

    // Fetch Enrolled Students (if subject selected)
    $enrolled_students = [];
    $available_students = [];

    if ($valid_subject) {
        // Enrolled
        $enrolled_q = $conn->prepare("SELECT e.id, e.student_id, u.name, e.enrolled_at 
                                    FROM enrollments e 
                                    JOIN users u ON e.student_id = u.user_id 
                                    WHERE e.subject_code = ? 
                                    ORDER BY e.enrolled_at DESC");
        $enrolled_q->bind_param("s", $subject_code);
        $enrolled_q->execute();
        $enrolled_res = $enrolled_q->get_result();
        while ($row = $enrolled_res->fetch_assoc()) {
            $enrolled_students[] = $row;
        }

        // Available (Students NOT in enrolled list)
        $avail_q = $conn->prepare("SELECT user_id, name FROM users 
                                 WHERE role = 'student' 
                                 AND user_id NOT IN (SELECT student_id FROM enrollments WHERE subject_code = ?)
                                 ORDER BY user_id ASC");
        $avail_q->bind_param("s", $subject_code);
        $avail_q->execute();
        $avail_res = $avail_q->get_result();
        while ($row = $avail_res->fetch_assoc()) {
            $available_students[] = $row;
        }
    }
    ?>

    <div class="container-fluid mb-5">
        <div
            class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2">Enroll Students</h1>
            <a href="dashboard.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back to
                Dashboard</a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo $message; ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo $error; ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Subject Selection -->
        <div class="card shadow-sm mb-4">
            <div class="card-body bg-light">
                <form method="GET" class="row align-items-center g-3">
                    <div class="col-auto">
                        <label class="col-form-label fw-bold">Select Subject:</label>
                    </div>
                    <div class="col-md-4">
                        <select name="subject_code" class="form-select" onchange="this.form.submit()">
                            <option value="">-- Choose Subject --</option>
                            <?php
                            $all_subjects->data_seek(0);
                            while ($sub = $all_subjects->fetch_assoc()):
                                $sel = ($sub['subject_code'] == $subject_code) ? 'selected' : '';
                                ?>
                                <option value="<?php echo $sub['subject_code']; ?>" <?php echo $sel; ?>>
                                    <?php echo $sub['subject_code'] . " - " . $sub['subject_name']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-auto">
                        <?php if ($valid_subject): ?>
                            <span class="badge bg-primary">Active Subject:
                                <?php echo $subject_name; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($valid_subject): ?>
            <div class="row">
                <!-- Available Students List (Bulk Enroll) -->
                <div class="col-md-6">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-user-plus"></i> Bulk Enroll</h5>
                            <small>Select students to add</small>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="bulk_enroll" value="1">

                                <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                                    <table class="table table-sm table-hover" id="availableTable">
                                        <thead class="table-light sticky-top">
                                            <tr>
                                                <th style="width: 40px;"><input type="checkbox" id="selectAll"></th>
                                                <th>Student ID</th>
                                                <th>Name</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (count($available_students) > 0): ?>
                                                <?php foreach ($available_students as $st): ?>
                                                    <tr>
                                                        <td><input type="checkbox" name="student_ids[]"
                                                                value="<?php echo $st['user_id']; ?>" class="student-check"></td>
                                                        <td><code><?php echo $st['user_id']; ?></code></td>
                                                        <td>
                                                            <?php echo $st['name']; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="3" class="text-center text-muted py-3">No students available
                                                        (or all enrolled).</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="d-grid mt-3">
                                    <button type="submit" class="btn btn-success" <?php echo (count($available_students) == 0) ? 'disabled' : ''; ?>>
                                        <i class="fas fa-check-circle"></i> Enroll Selected Students
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Enrolled Students List -->
                <div class="col-md-6">
                    <div class="card shadow-sm">
                        <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-users"></i> Enrolled Students</h5>
                            <span class="badge bg-light text-dark">
                                <?php echo count($enrolled_students); ?>
                            </span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                                <table class="table table-hover mb-0" id="enrolledTable">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th class="text-end">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($enrolled_students) > 0): ?>
                                            <?php foreach ($enrolled_students as $est): ?>
                                                <tr>
                                                    <td><strong>
                                                            <?php echo $est['student_id']; ?>
                                                        </strong></td>
                                                    <td>
                                                        <?php echo $est['name']; ?>
                                                    </td>
                                                    <td class="text-end">
                                                        <form method="POST"
                                                            onsubmit="return confirm('Remove <?php echo $est['name']; ?> from subject?');">
                                                            <input type="hidden" name="remove_student" value="1">
                                                            <input type="hidden" name="enroll_id" value="<?php echo $est['id']; ?>">
                                                            <button class="btn btn-sm btn-outline-danger py-0" title="Remove"><i
                                                                    class="fas fa-times"></i></button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="3" class="text-center text-muted py-5">No students currently
                                                    enrolled.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php elseif ($subject_code): ?>
            <!-- Error Message already shown above -->
        <?php else: ?>
            <div class="text-center text-muted mt-5">
                <i class="fas fa-arrow-up fa-3x mb-3"></i>
                <h3>Please select a subject above to manage enrollments.</h3>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'footer.php'; ?>

    <!-- Scripts for Checkbox Logic -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('selectAll')?.addEventListener('change', function () {
            const checkboxes = document.querySelectorAll('.student-check');
            checkboxes.forEach(cb => cb.checked = this.checked);
        });
    </script>
</body>

</html>