<?php
include '../backend/db.php';
requireLogin();
checkRole('admin');
$conn = getDBConnection();

$message = '';
$error = '';

// Handle Delete
if (isset($_POST['delete_user_id'])) {
    $delete_id = $_POST['delete_user_id'];
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->bind_param("s", $delete_id);
    if ($stmt->execute()) {
        $message = "User deleted successfully!";
    } else {
        $error = "Error deleting user: " . $conn->error;
    }
}

// Handle Add / Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $user_id = $_POST['user_id']; // This is the ID to be inserted or updated reference
    $original_user_id = isset($_POST['original_user_id']) ? $_POST['original_user_id'] : $user_id;
    $name = $_POST['name'];
    $password = $_POST['password']; 
    $role = $_POST['role'];

    if ($action == 'add') {
        // Check if ID exists
        $check = $conn->prepare("SELECT user_id FROM users WHERE user_id = ?");
        $check->bind_param("s", $user_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = "User ID already exists!";
        } else {
            $stmt = $conn->prepare("INSERT INTO users (user_id, name, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $user_id, $name, $password, $role);
            if ($stmt->execute()) {
                $message = "User registered successfully!";
            } else {
                $error = "Error: " . $conn->error;
            }
        }
    } elseif ($action == 'update') {
        // Update user
        // Note: We generally don't change the primary key (user_id) but if needed, we'd need to handle FK constraints.
        // For simplicity allow updating name, password, role.
        $stmt = $conn->prepare("UPDATE users SET name = ?, password = ?, role = ? WHERE user_id = ?");
        $stmt->bind_param("ssss", $name, $password, $role, $original_user_id);
        if ($stmt->execute()) {
            $message = "User updated successfully!";
            // Redirect to clear edit mode
            header("Location: register.php");
            exit;
        } else {
            $error = "Error updating user: " . $conn->error;
        }
    }
}

// Handle Edit Mode (Fetch Data)
$edit_user = null;
if (isset($_GET['edit_id'])) {
    $edit_id = $_GET['edit_id'];
    $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->bind_param("s", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $edit_user = $result->fetch_assoc();
    }
}

// Handle Filter/Search
$search = isset($_GET['search']) ? $_GET['search'] : '';
$sql = "SELECT * FROM users";
if ($search) {
    $sql .= " WHERE user_id LIKE '%$search%' OR name LIKE '%$search%'";
}
$sql .= " ORDER BY created_at DESC";
$users = $conn->query($sql);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Users - SUAMS Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css_style.css?v=1.1" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom container">
        <h1 class="h2">Manage Users</h1>
    </div>

    <div class="container">
        <!-- Registration/Edit Form -->
        <div class="card mb-4 shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas <?php echo $edit_user ? 'fa-edit' : 'fa-user-plus'; ?>"></i> 
                    <?php echo $edit_user ? 'Edit User' : 'New User Form'; ?>
                </h5>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-success"><?php echo $message; ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" action="register.php">
                    <input type="hidden" name="action" value="<?php echo $edit_user ? 'update' : 'add'; ?>">
                    <?php if ($edit_user): ?>
                        <input type="hidden" name="original_user_id" value="<?php echo $edit_user['user_id']; ?>">
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">User ID (e.g., STU001)</label>
                            <input type="text" name="user_id" class="form-control" required placeholder="Unique ID" 
                                value="<?php echo $edit_user ? $edit_user['user_id'] : ''; ?>" 
                                <?php echo $edit_user ? 'readonly' : ''; ?>>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="name" class="form-control" required placeholder="John Doe" 
                                value="<?php echo $edit_user ? $edit_user['name'] : ''; ?>">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Password</label>
                            <input type="text" name="password" class="form-control" required 
                                value="<?php echo $edit_user ? $edit_user['password'] : '123456'; ?>">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Role</label>
                            <select name="role" class="form-select">
                                <option value="student" <?php echo ($edit_user && $edit_user['role'] == 'student') ? 'selected' : ''; ?>>Student</option>
                                <option value="lecturer" <?php echo ($edit_user && $edit_user['role'] == 'lecturer') ? 'selected' : ''; ?>>Lecturer</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-<?php echo $edit_user ? 'warning' : 'success'; ?> w-100">
                                <i class="fas fa-save"></i> <?php echo $edit_user ? 'Update User' : 'Register User'; ?>
                            </button>
                            <?php if ($edit_user): ?>
                                <a href="register.php" class="btn btn-secondary ms-2">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Filter & Table -->
        <div class="card shadow-sm">
            <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-users"></i> Registered Users</h5>
                <form class="d-flex" method="GET" action="register.php">
                    <input class="form-control me-2" type="search" name="search" placeholder="Search ID or Name" value="<?php echo htmlspecialchars($search); ?>">
                    <button class="btn btn-light" type="submit">Search</button>
                    <?php if($search): ?>
                        <a href="register.php" class="btn btn-outline-light ms-2">Clear</a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>User ID</th>
                                <th>Name</th>
                                <th>Role</th>
                                <th>Registered At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($users->num_rows > 0): ?>
                                <?php while ($row = $users->fetch_assoc()): ?>
                                    <tr>
                                        <td><span class="badge bg-light text-dark border"><?php echo $row['user_id']; ?></span></td>
                                        <td><?php echo $row['name']; ?></td>
                                        <td>
                                            <?php if ($row['role'] == 'student'): ?>
                                                <span class="badge bg-info">Student</span>
                                            <?php elseif ($row['role'] == 'lecturer'): ?>
                                                <span class="badge bg-warning text-dark">Lecturer</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                        <td>
                                            <a href="register.php?edit_id=<?php echo $row['user_id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <form method="POST" action="register.php" style="display:inline-block;" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                                <input type="hidden" name="delete_user_id" value="<?php echo $row['user_id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">No users found.</td>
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