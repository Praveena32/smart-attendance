<?php
include '../backend/db.php';
requireLogin();
checkRole('admin');
$conn = getDBConnection();

$message = '';
$error = '';
$subject = null;

if (!isset($_GET['code'])) {
    header("Location: subjects.php");
    exit();
}

$subject_code = $_GET['code'];

// Fetch Existing Subject Data
$stmt = $conn->prepare("SELECT * FROM subjects WHERE subject_code = ?");
$stmt->bind_param("s", $subject_code);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "Subject not found!";
    exit();
}

$subject = $result->fetch_assoc();

// Handle Update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_name = $_POST['subject_name'];
    $new_lecturer = $_POST['lecturer_id'];

    $update = $conn->prepare("UPDATE subjects SET subject_name = ?, lecturer_id = ? WHERE subject_code = ?");
    $update->bind_param("sss", $new_name, $new_lecturer, $subject_code);

    if ($update->execute()) {
        $message = "Subject updated successfully!";
        // Refresh data
        $subject['subject_name'] = $new_name;
        $subject['lecturer_id'] = $new_lecturer;
    } else {
        $error = "Error updating subject: " . $conn->error;
    }
}

// Fetch Lecturers for Dropdown
$lecturers = $conn->query("SELECT user_id, name FROM users WHERE role = 'lecturer'");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Edit Subject - SUAMS Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css_style.css?v=1.1" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="fas fa-edit"></i> Edit Subject:
                            <?php echo $subject['subject_code']; ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-success">
                                <?php echo $message; ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <?php echo $error; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Subject Name</label>
                                <input type="text" name="subject_name" class="form-control"
                                    value="<?php echo $subject['subject_name']; ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Assign Lecturer</label>
                                <select name="lecturer_id" class="form-select" required>
                                    <option value="">-- Select Lecturer --</option>
                                    <?php
                                    $lecturers->data_seek(0);
                                    while ($lec = $lecturers->fetch_assoc()):
                                        $selected = ($lec['user_id'] == $subject['lecturer_id']) ? 'selected' : '';
                                        ?>
                                        <option value="<?php echo $lec['user_id']; ?>" <?php echo $selected; ?>>
                                            <?php echo $lec['name'] . " (" . $lec['user_id'] . ")"; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="d-flex justify-content-between">
                                <a href="subjects.php" class="btn btn-secondary">Cancel</a>
                                <button type="submit" class="btn btn-primary">Update Subject</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>

</html>