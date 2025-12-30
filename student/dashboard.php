<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireStudent();

$student_id = $_SESSION['student_id'];
$stmt = $conn->prepare("SELECT password_changed FROM UserAccounts WHERE student_id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!($user['password_changed'] ?? false)) {
    header('Location: manage-account.php');
    exit;
}

// Get student info
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

// Get admissions count
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM admissions WHERE student_id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$admissions_count = $stmt->get_result()->fetch_assoc()['count'];

// Get current semester grades
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM admissionsubjects asub JOIN admissions a ON asub.admissions_id = a.id WHERE a.student_id = ? AND asub.approval_status = 'approved'");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$approved_grades = $stmt->get_result()->fetch_assoc()['count'];

$stmt = $conn->prepare("
    SELECT AVG(asub.sem_grade) as gwa 
    FROM admissionsubjects asub 
    JOIN admissions a ON asub.admissions_id = a.id 
    WHERE a.student_id = ? AND asub.approval_status = 'approved' AND asub.sem_grade IS NOT NULL
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$gwa_result = $stmt->get_result()->fetch_assoc();
$gwa = $gwa_result['gwa'] ?? 'N/A';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - CCDI SPMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-blue: #1e40af;
            --primary-blue-light: #3b82f6;
            --primary-blue-dark: #1e3a8a;
            --success-green: #10b981;
            --warning-amber: #f59e0b;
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

        /* Fixed sidebar positioning - no longer scrolls with body */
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

        .sidebar-menu li {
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

        /* Main content now accounts for fixed navbar and sidebar */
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
            transition: all 0.3s ease;
        }

        .card:hover {
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
            transform: translateY(-4px);
        }

        .card-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-blue);
        }

        .card-text {
            color: #666;
            font-size: 0.9rem;
        }

        .btn-toggle-sidebar {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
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

            .card-value {
                font-size: 1.8rem;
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
            <li><a href="dashboard.php" class="active"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="grades.php"><i class="bi bi-file-earmark-text"></i> My Grades</a></li>
            <li><a href="profile.php"><i class="bi bi-person"></i> Profile</a></li>
            <li><a href="manage-account.php"><i class="bi bi-shield-lock"></i> Manage Account</a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <!-- Header -->
            <div class="mb-4">
                <h1 class="h3 mb-1"><i class="bi bi-speedometer2"></i> Dashboard</h1>
                <p class="text-muted">Welcome back, <?php echo htmlspecialchars($student['first'] ?? 'Student'); ?>!</p>
            </div>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="card-text mb-2">Enrolled Courses</p>
                                    <div class="card-value"><?php echo $admissions_count; ?></div>
                                </div>
                                <i class="bi bi-book text-primary" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="card-text mb-2">Approved Grades</p>
                                    <div class="card-value"><?php echo $approved_grades; ?></div>
                                </div>
                                <i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="card-text mb-2">GWA</p>
                                    <div class="card-value" style="font-size: 1.8rem;"><?php echo is_numeric($gwa) ? number_format($gwa, 2) : $gwa; ?></div>
                                </div>
                                <i class="bi bi-graph-up text-info" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="card-text mb-2">Status</p>
                                    <div class="card-value" style="font-size: 1.2rem;">
                                        <span class="badge bg-success">Active</span>
                                    </div>
                                </div>
                                <i class="bi bi-check-lg text-success" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Student Info -->
            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bi bi-person-vcard"></i> Personal Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">Full Name</label>
                                    <p class="mb-0"><strong><?php echo htmlspecialchars(($student['first'] ?? '') . ' ' . ($student['last'] ?? '')); ?></strong></p>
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
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">Address</label>
                                    <p class="mb-0"><?php echo htmlspecialchars($student['address'] ?? 'N/A'); ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">City/Municipality</label>
                                    <p class="mb-0"><?php echo htmlspecialchars($student['city'] ?? $student['municipality'] ?? 'N/A'); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="bi bi-info-circle"></i> Quick Links</h5>
                        </div>
                        <div class="card-body">
                            <a href="grades.php" class="btn btn-primary w-100 mb-2">
                                <i class="bi bi-file-earmark-text"></i> View My Grades
                            </a>
                            <a href="profile.php" class="btn btn-outline-primary w-100 mb-2">
                                <i class="bi bi-person"></i> Edit Profile
                            </a>
                            <a href="manage-account.php" class="btn btn-outline-primary w-100">
                                <i class="bi bi-shield-lock"></i> Manage Account
                            </a>
                        </div>
                    </div>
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

        // Close sidebar when clicking on a link
        document.querySelectorAll('.sidebar-menu a').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    sidebar.classList.remove('show');
                    mainContent.classList.remove('with-sidebar');
                }
            });
        });

        // Mark active menu item
        const currentPage = window.location.pathname.split('/').pop();
        document.querySelectorAll('.sidebar-menu a').forEach(link => {
            if (link.getAttribute('href') === currentPage) {
                link.classList.add('active');
            }
        });
    </script>
</body>
</html>
