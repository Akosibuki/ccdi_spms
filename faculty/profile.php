<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireFaculty();

$current_page = 'profile';
$page_title = 'My Profile';

$teacher_id = $_SESSION['teacher_id'];

$stmt = $conn->prepare("SELECT e.* FROM Employee e JOIN Teachers t ON e.id = t.employee_id WHERE t.id = ?");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$teacher = $stmt->get_result()->fetch_assoc();

$stmt = $conn->prepare("SELECT ed.name FROM EmployeeDepartments ed JOIN Teachers t ON ed.id = t.department_id WHERE t.id = ?");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$dept_result = $stmt->get_result()->fetch_assoc();
$department = $dept_result ? $dept_result['name'] : 'N/A';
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
    include '../components/sidebar-faculty.php';
    ?>

    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <div class="mb-4">
                <h1 class="h3 mb-1"><i class="bi bi-person"></i> My Profile</h1>
                <p class="text-muted">Faculty information</p>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bi bi-person-vcard"></i> Personal Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label text-muted">Full Name</label>
                                <p class="h6"><?php echo htmlspecialchars($teacher['first'] . ' ' . ($teacher['middle'] ? $teacher['middle'] . ' ' : '') . $teacher['last']); ?></p>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Employee ID</label>
                                <p class="h6"><?php echo htmlspecialchars($teacher['idnumber']); ?></p>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Position</label>
                                <p class="h6"><?php echo htmlspecialchars($teacher['position']); ?></p>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Department</label>
                                <p class="h6"><?php echo htmlspecialchars($department); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bi bi-telephone"></i> Contact Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label text-muted">Email</label>
                                <p class="h6"><?php echo htmlspecialchars($teacher['email']); ?></p>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Contact Number</label>
                                <p class="h6"><?php echo htmlspecialchars($teacher['contact_number']); ?></p>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Address</label>
                                <p class="h6"><?php echo htmlspecialchars($teacher['address']); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Include shared layout JS -->
    <script src="../components/layout.js"></script>
</body>
</html>
