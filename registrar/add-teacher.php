<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'add-teacher';
$page_title = 'Add New Teacher';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idnumber = trim($_POST['idnumber'] ?? '');
    $first = trim($_POST['first'] ?? '');
    $last = trim($_POST['last'] ?? '');
    $middle = trim($_POST['middle'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $contact = trim($_POST['contact_number'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $municipality = trim($_POST['municipality'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $department_id = trim($_POST['department_id'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($idnumber) || empty($first) || empty($last) || empty($email) || empty($username) || empty($password)) {
        $error = 'All required fields must be filled';
    } else {
        $stmt = $conn->prepare("SELECT id FROM Employee WHERE idnumber = ?");
        $stmt->bind_param("s", $idnumber);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'Employee ID already exists';
        } else {
            $stmt = $conn->prepare("INSERT INTO Employee (idnumber, first, last, middle, email, contact_number, address, city, municipality, postal_code, position) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssssss", $idnumber, $first, $last, $middle, $email, $contact, $address, $city, $municipality, $postal_code, $position);
            
            if ($stmt->execute()) {
                $employee_id = $conn->insert_id;
                
                $stmt = $conn->prepare("INSERT INTO Teachers (employee_id, department_id) VALUES (?, ?)");
                $stmt->bind_param("ii", $employee_id, $department_id);
                
                if ($stmt->execute()) {
                    $teacher_id = $conn->insert_id;
                    
                    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $conn->prepare("INSERT INTO UserAccounts (username, password, email, user_type, teacher_id, employee_id) VALUES (?, ?, ?, 'faculty', ?, ?)");
                    $stmt->bind_param("sssii", $username, $hashed_password, $email, $teacher_id, $employee_id);
                    
                    if ($stmt->execute()) {
                        $message = 'Teacher added successfully!';
                    } else {
                        $error = 'Error creating user account: ' . $conn->error;
                    }
                } else {
                    $error = 'Error creating teacher record: ' . $conn->error;
                }
            } else {
                $error = 'Error adding teacher: ' . $conn->error;
            }
        }
    }
}

$departments = $conn->query("SELECT id, name FROM EmployeeDepartments");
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
                <h1 class="h3 mb-1"><i class="bi bi-person-plus"></i> Add New Teacher</h1>
                <p class="text-muted">Register a new teacher in the system</p>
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
                        <h5 class="mb-3">Personal Information</h5>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Employee ID *</label>
                                <input type="text" class="form-control" name="idnumber" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email *</label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label">First Name *</label>
                                <input type="text" class="form-control" name="first" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Middle Name</label>
                                <input type="text" class="form-control" name="middle">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Last Name *</label>
                                <input type="text" class="form-control" name="last" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Position *</label>
                                <input type="text" class="form-control" name="position" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Department *</label>
                                <select class="form-control" name="department_id" required>
                                    <option value="">Select Department</option>
                                    <?php while ($dept = $departments->fetch_assoc()): ?>
                                        <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Contact Number</label>
                                <input type="tel" class="form-control" name="contact_number">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Address</label>
                                <input type="text" class="form-control" name="address">
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-4">
                                <label class="form-label">City</label>
                                <input type="text" class="form-control" name="city">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Municipality</label>
                                <input type="text" class="form-control" name="municipality">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Postal Code</label>
                                <input type="text" class="form-control" name="postal_code">
                            </div>
                        </div>

                        <hr>

                        <h5 class="mb-3">Account Information</h5>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Username *</label>
                                <input type="text" class="form-control" name="username" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Password *</label>
                                <input type="password" class="form-control" name="password" required>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check"></i> Add Teacher
                            </button>
                            <a href="teachers.php" class="btn btn-secondary">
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
