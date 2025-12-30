<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'add-student';
$page_title = 'Add New Student';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first = trim($_POST['first'] ?? '');
    $middle = trim($_POST['middle'] ?? '');
    $last = trim($_POST['last'] ?? '');

    if (empty($first) || empty($last)) {
        $error = 'First Name and Last Name are required';
    } else {
        $today_year = date('Y-m'); // Format: YYYY-MM (2025-12)
        
        // Get the last student count for today's year
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM UserAccounts 
            WHERE username LIKE ? AND user_type = 'student'");
        $search_pattern = "Ccdi_" . str_replace('-', '', $today_year) . "%";
        $stmt->bind_param("s", $search_pattern);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['count'];
        $next_number = str_pad($count + 1, 2, '0', STR_PAD_LEFT);
        
        $auto_username = "Ccdi_" . str_replace('-', '', $today_year) . "-" . $next_number;
        $auto_password = "Ccdi_1234";
        $hashed_password = password_hash($auto_password, PASSWORD_BCRYPT);

        $student_id_number = $today_year . "-" . str_pad($count + 1, 3, '0', STR_PAD_LEFT);

        // Insert student record with auto-generated ID number
        $stmt = $conn->prepare("INSERT INTO Students (idnumber, first, last, middle, status, created_date) VALUES (?, ?, ?, ?, TRUE, CURRENT_TIMESTAMP)");
        $stmt->bind_param("ssss", $student_id_number, $first, $last, $middle);
        
        if ($stmt->execute()) {
            $student_id = $conn->insert_id;
            
            // Create user account with generated credentials
            $stmt = $conn->prepare("INSERT INTO UserAccounts (username, password, user_type, student_id, status, created_date, password_changed) VALUES (?, ?, 'student', ?, TRUE, CURRENT_TIMESTAMP, FALSE)");
            $stmt->bind_param("ssi", $auto_username, $hashed_password, $student_id);
            
            if ($stmt->execute()) {
                $message = 'Student added successfully! Student ID: ' . $student_id_number . ' | Username: ' . $auto_username . ' | Password: ' . $auto_password;
            } else {
                $error = 'Error creating user account: ' . $conn->error;
                // Delete student if account creation failed
                $stmt = $conn->prepare("DELETE FROM Students WHERE id = ?");
                $stmt->bind_param("i", $student_id);
                $stmt->execute();
            }
        } else {
            $error = 'Error adding student: ' . $conn->error;
        }
    }
}

$today_year = date('Y-m');
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM UserAccounts 
    WHERE username LIKE ? AND user_type = 'student'");
$search_pattern = "Ccdi_" . str_replace('-', '', $today_year) . "%";
$stmt->bind_param("s", $search_pattern);
$stmt->execute();
$result = $stmt->get_result();
$count = $result->fetch_assoc()['count'];
$next_number = str_pad($count + 1, 2, '0', STR_PAD_LEFT);
$preview_username = "Ccdi_" . str_replace('-', '', $today_year) . "-" . $next_number;
$preview_password = "Ccdi_1234";
$preview_student_id = $today_year . "-" . str_pad($count + 1, 3, '0', STR_PAD_LEFT);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - CCDI SPMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <!-- Import shared layout CSS -->
    <link rel="stylesheet" href="../components/layout.css">
</head>
<body>
    <!-- Include navbar and sidebar components -->
    <?php
    $user_name = $_SESSION['name'];
    $logout_url = '../api/logout.php';
    include '../components/navbar.php';
    include '../components/sidebar-registrar.php';
    ?>

    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <div class="mb-4">
                <h1 class="h3 mb-1"><i class="bi bi-person-plus"></i> Add New Student</h1>
                <p class="text-muted">Register a new student in the system</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-body p-4">
                    <form method="POST">
                        <h5 class="mb-3">Student Information</h5>

                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label">First Name *</label>
                                <input type="text" class="form-control" name="first" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Middle Initial</label>
                                <input type="text" class="form-control" name="middle">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Last Name *</label>
                                <input type="text" class="form-control" name="last" required>
                            </div>
                        </div>

                        <!-- Added visible disabled field for auto-generated Student ID -->
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <label class="form-label">Student ID *</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($preview_student_id); ?>" disabled>
                                <small class="text-muted d-block mt-1">Auto-generated</small>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Username *</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($preview_username); ?>" disabled>
                                <small class="text-muted d-block mt-1">Auto-generated</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Password *</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($preview_password); ?>" disabled>
                                <small class="text-muted d-block mt-1">Auto-generated (Student must change on first login)</small>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check"></i> Add Student
                            </button>
                            <a href="students.php" class="btn btn-secondary">
                                <i class="bi bi-x"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Include shared layout JS -->
    <script src="../components/layout.js"></script>
</body>
</html>
