<?php
include '../backend/db.php';
requireLogin();
checkRole('admin');
$conn = getDBConnection();

$message = '';
$error = '';

// --- Handle Master Subject Actions ---

// Create Subject
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_subject'])) {
    $subject_code = $_POST['subject_code'];
    $subject_name = $_POST['subject_name'];

    $check = $conn->prepare("SELECT subject_code FROM subjects WHERE subject_code = ?");
    $check->bind_param("s", $subject_code);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $error = "Subject Code already exists!";
    } else {
        $stmt = $conn->prepare("INSERT INTO subjects (subject_code, subject_name) VALUES (?, ?)");
        $stmt->bind_param("ss", $subject_code, $subject_name);
        if ($stmt->execute()) {
            $message = "Subject created successfully!";
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}

// Delete Subject
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_subject'])) {
    $del_code = $_POST['delete_code'];
    // Check dependencies (sessions, lecturer_subjects, enrollments) - cascade will handle some, but good to check
    // Actually, Foreign Keys are set to CASCADE or RESTRICT.
    // Let's assume safely deleting from Subjects will cascade or fail if strict.
    // But logically, we might want to prevent accidental delete if active.
    
    $del = $conn->prepare("DELETE FROM subjects WHERE subject_code = ?");
    $del->bind_param("s", $del_code);
    if ($del->execute()) {
         $message = "Subject deleted!";
    } else {
         $error = "Error deleting: " . $conn->error;
    }
}


// --- Handle Lecturer Assignment Actions ---

// Assign Subject
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_subject'])) {
    $lecturer_id = $_POST['assign_lecturer_id'];
    $subject_code = $_POST['assign_subject_code'];

    // Check if assignments exists
    $check_assign = $conn->prepare("SELECT id FROM lecturer_subjects WHERE lecturer_id = ? AND subject_code = ?");
    $check_assign->bind_param("ss", $lecturer_id, $subject_code);
    $check_assign->execute();
    if ($check_assign->get_result()->num_rows > 0) {
        $error = "Lecturer is already assigned to this subject!";
    } else {
        $stmt = $conn->prepare("INSERT INTO lecturer_subjects (lecturer_id, subject_code) VALUES (?, ?)");
        $stmt->bind_param("ss", $lecturer_id, $subject_code);
        if ($stmt->execute()) {
            $message = "Lecturer assigned successfully!";
        } else {
            $error = "Error assigning: " . $conn->error;
        }
    }
}

// Remove Assignment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['remove_assignment'])) {
    $assign_id = $_POST['assignment_id'];
    $stmt = $conn->prepare("DELETE FROM lecturer_subjects WHERE id = ?");
    $stmt->bind_param("i", $assign_id);
    if ($stmt->execute()) {
        $message = "Assignment removed!";
    } else {
        $error = "Error: " . $conn->error;
    }
}


// Fetch Data
$subjects = $conn->query("SELECT * FROM subjects ORDER BY subject_code ASC");
$lecturers = $conn->query("SELECT user_id, name FROM users WHERE role = 'lecturer'");
$assignments = $conn->query("SELECT ls.id, ls.subject_code, s.subject_name, u.name as lecturer_name 
                           FROM lecturer_subjects ls 
                           JOIN subjects s ON ls.subject_code = s.subject_code 
                           JOIN users u ON ls.lecturer_id = u.user_id 
                           ORDER BY ls.assigned_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Subjects - SUAMS Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css_style.css?v=1.1" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container-fluid">
        <h1 class="h2 mt-3 mb-3 border-bottom pb-2">Subject Management</h1>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Tabs -->
        <ul class="nav nav-tabs mb-4" id="myTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="home-tab" data-bs-toggle="tab" data-bs-target="#master-list" type="button" role="tab">Master Subject List</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="profile-tab" data-bs-toggle="tab" data-bs-target="#assignments" type="button" role="tab">Lecturer Assignments</button>
            </li>
        </ul>

        <div class="tab-content" id="myTabContent">
            
            <!-- MASTER SUBJECT LIST TAB -->
            <div class="tab-pane fade show active" id="master-list" role="tabpanel">
                <div class="row">
                    <!-- Create Form -->
                    <div class="col-md-4">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-primary text-white">New Subject</div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="create_subject" value="1">
                                    <div class="mb-3">
                                        <label>Subject Code</label>
                                        <input type="text" name="subject_code" class="form-control" placeholder="TICT1234" required>
                                    </div>
                                    <div class="mb-3">
                                        <label>Subject Name</label>
                                        <input type="text" name="subject_name" class="form-control" required>
                                    </div>
                                    <button type="submit" class="btn btn-success w-100">Add Subject</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- List Table -->
                    <div class="col-md-8">
                        <div class="card shadow-sm">
                            <div class="card-header bg-secondary text-white">All Subjects</div>
                            <div class="card-body p-0">
                                <table class="table table-hover mb-0">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Code</th>
                                            <th>Name</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $subjects->data_seek(0);
                                        while($row = $subjects->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $row['subject_code']; ?></td>
                                                <td><?php echo $row['subject_name']; ?></td>
                                                <td>
                                                    <a href="edit_subject.php?code=<?php echo $row['subject_code']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                                                    
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this subject?');">
                                                        <input type="hidden" name="delete_subject" value="1">
                                                        <input type="hidden" name="delete_code" value="<?php echo $row['subject_code']; ?>">
                                                        <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- LECTURER ASSIGNMENTS TAB -->
            <div class="tab-pane fade" id="assignments" role="tabpanel">
                <div class="row">
                    <!-- Assign Form -->
                    <div class="col-md-4">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-info text-white">Assign Lecturer</div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="assign_subject" value="1">
                                    <div class="mb-3">
                                        <label>Select Subject</label>
                                        <select name="assign_subject_code" class="form-select" required>
                                            <option value="">-- Select Subject --</option>
                                            <?php 
                                            $subjects->data_seek(0);
                                            while($sub = $subjects->fetch_assoc()): 
                                            ?>
                                                <option value="<?php echo $sub['subject_code']; ?>"><?php echo $sub['subject_code'] . " - " . $sub['subject_name']; ?></option>
                                            <?php 
                                            endwhile; 
                                            ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label>Select Lecturer</label>
                                        <select name="assign_lecturer_id" class="form-select" required>
                                            <option value="">-- Select Lecturer --</option>
                                            <?php 
                                            $lecturers->data_seek(0);
                                            while($lec = $lecturers->fetch_assoc()): ?>
                                                <option value="<?php echo $lec['user_id']; ?>"><?php echo $lec['name']; ?></option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                    <button type="submit" class="btn btn-info w-100 text-white">Assign</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Assignments List -->
                    <div class="col-md-8">
                         <div class="card shadow-sm">
                            <div class="card-header bg-secondary text-white">Current Assignments</div>
                            <div class="card-body p-0">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Subject</th>
                                            <th>Lecturer</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($assignments->num_rows > 0): ?>
                                            <?php while($row = $assignments->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo $row['subject_code']; ?></strong><br>
                                                        <small class="text-muted"><?php echo $row['subject_name']; ?></small>
                                                    </td>
                                                    <td><?php echo $row['lecturer_name']; ?></td>
                                                    <td>
                                                        <form method="POST" onsubmit="return confirm('Remove this assignment?');">
                                                            <input type="hidden" name="remove_assignment" value="1">
                                                            <input type="hidden" name="assignment_id" value="<?php echo $row['id']; ?>">
                                                            <button class="btn btn-sm btn-danger">Remove</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr><td colspan="3" class="text-center text-muted">No assignments yet.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div> <!-- End Tab Content -->

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php include 'footer.php'; ?>
</body>
</html>
