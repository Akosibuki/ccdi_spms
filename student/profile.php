<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireStudent();

$student_id = $_SESSION['student_id'];
$message = '';
$error = '';
$edit_mode = isset($_GET['edit']) && $_GET['edit'] === 'true';

// Handle photo upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photo'])) {
    $file = $_FILES['photo'];
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $max_size = 5 * 1024 * 1024; // 5MB

    if (!in_array($file['type'], $allowed_types)) {
        $error = 'Only JPEG, PNG, and GIF files are allowed.';
    } elseif ($file['size'] > $max_size) {
        $error = 'File size must not exceed 5MB.';
    } elseif ($file['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/student_photos/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $filename = 'student_' . $student_id . '_' . time() . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
        $filepath = $upload_dir . $filename;

        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            $stmt = $conn->prepare("UPDATE students SET photo = ? WHERE id = ?");
            $stmt->bind_param("si", $filename, $student_id);
            if ($stmt->execute()) {
                $message = 'Photo uploaded successfully!';
            } else {
                $error = 'Failed to update photo in database.';
            }
        } else {
            $error = 'Failed to upload file.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_credentials'])) {
    $first = trim($_POST['first'] ?? '');
    $middle = trim($_POST['middle'] ?? '');
    $last = trim($_POST['last'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $municipality = trim($_POST['municipality'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $guardian = trim($_POST['guardian'] ?? '');
    $guardian_contact_number = trim($_POST['guardian_contact_number'] ?? '');

    if (empty($first) || empty($last)) {
        $error = 'First name and last name are required.';
    } else {
        $stmt = $conn->prepare("UPDATE students SET first = ?, middle = ?, last = ?, email = ?, contact_number = ?, address = ?, city = ?, municipality = ?, postal_code = ?, guardian = ?, guardian_contact_number = ? WHERE id = ?");
        $stmt->bind_param("sssssssssssi", $first, $middle, $last, $email, $contact_number, $address, $city, $municipality, $postal_code, $guardian, $guardian_contact_number, $student_id);
        
        if ($stmt->execute()) {
            $message = 'All information updated successfully!';
            $edit_mode = false;
            // Refresh student data
            $stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
            $stmt->bind_param("i", $student_id);
            $stmt->execute();
            $student = $stmt->get_result()->fetch_assoc();
        } else {
            $error = 'Failed to update information: ' . $conn->error;
        }
    }
}

// Get student info
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

// Get current admission
$stmt = $conn->prepare("SELECT a.*, p.title as program_title FROM admissions a JOIN programs p ON a.program = p.code WHERE a.student_id = ? ORDER BY a.date DESC LIMIT 1");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$admission = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - CCDI SPMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-blue: #1e40af;
            --primary-blue-light: #3b82f6;
            --primary-blue-dark: #1e3a8a;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: #f8f9fa;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }

        .navbar {
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-blue-dark) 100%);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1030;
            height: 60px;
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }

        /* Fixed sidebar positioning */
        .sidebar {
            background: #2d3748;
            position: fixed;
            left: -250px;
            top: 60px;
            width: 250px;
            height: calc(100vh - 60px);
            transition: left 0.3s ease;
            z-index: 999;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .sidebar.show {
            left: 0;
        }

        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
            margin: 0;
        }

        .sidebar-menu a {
            display: block;
            padding: 12px 20px;
            color: #cbd5e0;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background-color: var(--primary-blue);
            color: white;
            border-left-color: var(--primary-blue-light);
        }

        .main-content {
            margin-top: 60px;
            margin-left: 0;
            padding: 30px 20px;
            transition: margin-left 0.3s ease;
            min-height: calc(100vh - 60px);
        }

        .main-content.with-sidebar {
            margin-left: 250px;
        }

        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .btn-toggle-sidebar {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
        }

        /* Photo upload styling */
        .photo-section {
            text-align: center;
            padding: 20px;
        }

        .student-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--primary-blue);
            margin-bottom: 15px;
        }

        .photo-placeholder {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background-color: #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            border: 4px solid var(--primary-blue);
        }

        .photo-placeholder i {
            font-size: 3rem;
            color: #999;
        }

        @media (max-width: 768px) {
            .main-content.with-sidebar {
                margin-left: 0;
            }

            .sidebar {
                width: 100%;
                left: -100%;
            }

            .sidebar.show {
                left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <button class="btn-toggle-sidebar" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            <a class="navbar-brand ms-2" href="dashboard.php">
                <i class="bi bi-mortarboard"></i> CCDI SPMS
            </a>
            <div class="ms-auto d-flex align-items-center gap-3">
                <span class="text-white">
                    <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($_SESSION['name']); ?>
                </span>
                <a href="../api/logout.php" class="btn btn-sm btn-outline-light">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="grades.php"><i class="bi bi-file-earmark-text"></i> My Grades</a></li>
            <li><a href="profile.php" class="active"><i class="bi bi-person"></i> Profile</a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <!-- Header -->
            <div class="mb-4 d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-1"><i class="bi bi-person"></i> My Profile</h1>
                    <p class="text-muted">Personal and academic information</p>
                </div>
                <!-- Edit button -->
                <?php if (!$edit_mode): ?>
                <a href="profile.php?edit=true" class="btn btn-primary">
                    <i class="bi bi-pencil"></i> Edit Credentials
                </a>
                <?php else: ?>
                <a href="profile.php" class="btn btn-secondary">
                    <i class="bi bi-x"></i> Cancel
                </a>
                <?php endif; ?>
            </div>

            <!-- Messages -->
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

            <div class="row">
                <!-- Photo Section -->
                <div class="col-lg-4 mb-4">
                    <div class="card">
                        <div class="card-body photo-section">
                            <?php if ($student['photo']): ?>
                                <img src="../uploads/student_photos/<?php echo htmlspecialchars($student['photo']); ?>" alt="Student Photo" class="student-photo">
                            <?php else: ?>
                                <div class="photo-placeholder">
                                    <i class="bi bi-person"></i>
                                </div>
                            <?php endif; ?>
                            <h5><?php echo htmlspecialchars($student['first'] . ' ' . $student['last']); ?></h5>
                            <p class="text-muted small"><?php echo htmlspecialchars($student['idnumber']); ?></p>
                            
                            <!-- Photo Upload Form -->
                            <form method="POST" enctype="multipart/form-data" class="mt-3">
                                <div class="mb-2">
                                    <input type="file" name="photo" class="form-control form-control-sm" accept="image/*" required>
                                    <small class="text-muted d-block mt-1">Max 5MB (JPEG, PNG, GIF)</small>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm w-100">
                                    <i class="bi bi-upload"></i> Upload Photo
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Personal Information -->
                <div class="col-lg-8">
                    <!-- Personal info edit form -->
                    <?php if ($edit_mode): ?>
                    <div class="card mb-4">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0"><i class="bi bi-pencil-square"></i> Edit Profile Information</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <!-- Personal Information Section -->
                                <h6 class="mb-3 text-primary"><i class="bi bi-person-vcard"></i> Personal Information</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">First Name *</label>
                                        <input type="text" name="first" class="form-control" value="<?php echo htmlspecialchars($student['first'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Middle Name</label>
                                        <input type="text" name="middle" class="form-control" value="<?php echo htmlspecialchars($student['middle'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Last Name *</label>
                                        <input type="text" name="last" class="form-control" value="<?php echo htmlspecialchars($student['last'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($student['email'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Contact Number</label>
                                        <input type="text" name="contact_number" class="form-control" value="<?php echo htmlspecialchars($student['contact_number'] ?? ''); ?>">
                                    </div>
                                </div>

                                <hr>

                                <!-- Address Information Section -->
                                <h6 class="mb-3 text-info"><i class="bi bi-geo-alt"></i> Address Information</h6>
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">Address</label>
                                        <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($student['address'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">City</label>
                                        <input type="text" name="city" class="form-control" value="<?php echo htmlspecialchars($student['city'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Municipality</label>
                                        <input type="text" name="municipality" class="form-control" value="<?php echo htmlspecialchars($student['municipality'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Postal Code</label>
                                        <input type="text" name="postal_code" class="form-control" value="<?php echo htmlspecialchars($student['postal_code'] ?? ''); ?>">
                                    </div>
                                </div>

                                <hr>

                                <!-- Guardian Information Section -->
                                <h6 class="mb-3 text-warning"><i class="bi bi-shield-person"></i> Guardian Information</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Guardian Name</label>
                                        <input type="text" name="guardian" class="form-control" value="<?php echo htmlspecialchars($student['guardian'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Guardian Contact Number</label>
                                        <input type="text" name="guardian_contact_number" class="form-control" value="<?php echo htmlspecialchars($student['guardian_contact_number'] ?? ''); ?>">
                                    </div>
                                </div>

                                <hr>

                                <div class="d-flex gap-2">
                                    <button type="submit" name="update_credentials" value="1" class="btn btn-success">
                                        <i class="bi bi-check"></i> Save All Changes
                                    </button>
                                    <a href="profile.php" class="btn btn-secondary">
                                        <i class="bi bi-x"></i> Cancel
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bi bi-person-vcard"></i> Personal Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">First Name</label>
                                    <p class="mb-0"><strong><?php echo htmlspecialchars($student['first'] ?? 'N/A'); ?></strong></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">Last Name</label>
                                    <p class="mb-0"><strong><?php echo htmlspecialchars($student['last'] ?? 'N/A'); ?></strong></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">Middle Name</label>
                                    <p class="mb-0"><?php echo htmlspecialchars($student['middle'] ?? 'N/A'); ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">Student ID</label>
                                    <p class="mb-0"><strong><?php echo htmlspecialchars($student['idnumber'] ?? 'N/A'); ?></strong></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">Email</label>
                                    <p class="mb-0"><?php echo htmlspecialchars($student['email'] ?? 'N/A'); ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">Contact Number</label>
                                    <p class="mb-0"><?php echo htmlspecialchars($student['contact_number'] ?? 'N/A'); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Address Information -->
                    <div class="card mb-4">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="bi bi-geo-alt"></i> Address Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label class="text-muted small">Address</label>
                                    <p class="mb-0"><?php echo htmlspecialchars($student['address'] ?? 'N/A'); ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">City</label>
                                    <p class="mb-0"><?php echo htmlspecialchars($student['city'] ?? 'N/A'); ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">Municipality</label>
                                    <p class="mb-0"><?php echo htmlspecialchars($student['municipality'] ?? 'N/A'); ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">Postal Code</label>
                                    <p class="mb-0"><?php echo htmlspecialchars($student['postal_code'] ?? 'N/A'); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Guardian Information -->
                    <div class="card mb-4">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0"><i class="bi bi-shield-person"></i> Guardian Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">Guardian Name</label>
                                    <p class="mb-0"><?php echo htmlspecialchars($student['guardian'] ?? 'N/A'); ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">Guardian Contact</label>
                                    <p class="mb-0"><?php echo htmlspecialchars($student['guardian_contact_number'] ?? 'N/A'); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Current Enrollment -->
                    <?php if ($admission): ?>
                    <div class="card">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="bi bi-book-half"></i> Current Enrollment</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">Program</label>
                                    <p class="mb-0"><strong><?php echo htmlspecialchars($admission['program_title'] ?? 'N/A'); ?></strong></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">Academic Year</label>
                                    <p class="mb-0"><?php echo htmlspecialchars($admission['academic_year'] ?? 'N/A'); ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">Semester</label>
                                    <p class="mb-0"><?php echo htmlspecialchars($admission['semester'] ?? 'N/A'); ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">Year Level</label>
                                    <p class="mb-0">Year <?php echo htmlspecialchars($admission['year'] ?? 'N/A'); ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">Total Units</label>
                                    <p class="mb-0"><?php echo htmlspecialchars($admission['total_units'] ?? 'N/A'); ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">Admission Type</label>
                                    <p class="mb-0"><span class="badge bg-secondary"><?php echo htmlspecialchars(ucfirst($admission['admission_type'] ?? 'N/A')); ?></span></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');

        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('show');
            mainContent.classList.toggle('with-sidebar');
        });

        document.querySelectorAll('.sidebar-menu a').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    sidebar.classList.remove('show');
                    mainContent.classList.remove('with-sidebar');
                }
            });
        });

        const currentPage = window.location.pathname.split('/').pop();
        document.querySelectorAll('.sidebar-menu a').forEach(link => {
            if (link.getAttribute('href') === currentPage) {
                link.classList.add('active');
            }
        });
    </script>
</body>
</html>
