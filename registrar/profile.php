<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'profile';
$page_title = 'My Profile';

$employee_id = $_SESSION['employee_id'];

$stmt = $conn->prepare("SELECT * FROM Employee WHERE id = ?");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$registrar = $stmt->get_result()->fetch_assoc();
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
                <h1 class="h3 mb-1"><i class="bi bi-person"></i> My Profile</h1>
                <p class="text-muted">Registrar information</p>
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
                                <p class="h6"><?php echo htmlspecialchars($registrar['first'] . ' ' . ($registrar['middle'] ? $registrar['middle'] . ' ' : '') . $registrar['last']); ?></p>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Employee ID</label>
                                <p class="h6"><?php echo htmlspecialchars($registrar['idnumber']); ?></p>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Position</label>
                                <p class="h6"><?php echo htmlspecialchars($registrar['position']); ?></p>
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
                                <p class="h6"><?php echo htmlspecialchars($registrar['email']); ?></p>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Contact Number</label>
                                <p class="h6"><?php echo htmlspecialchars($registrar['contact_number'] ?? 'N/A'); ?></p>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Address</label>
                                <p class="h6"><?php echo htmlspecialchars($registrar['address'] ?? 'N/A'); ?></p>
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
