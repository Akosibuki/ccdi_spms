<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $units = trim($_POST['units'] ?? '');
    $lab_units = trim($_POST['lab_units'] ?? '0');
    $lec_units = trim($_POST['lec_units'] ?? '0');

    if (empty($code) || empty($title) || empty($units)) {
        $error = 'Subject Code, Title, and Units are required';
    } else {
        // Check if course code already exists
        $stmt = $conn->prepare("SELECT id FROM Courses WHERE code = ?");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'Subject Code already exists';
        } else {
            // Insert course
            $stmt = $conn->prepare("INSERT INTO Courses (code, title, description, units, lab_units, lec_units) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssiii", $code, $title, $description, $units, $lab_units, $lec_units);
            
            if ($stmt->execute()) {
                $message = 'Subject added successfully!';
                // Clear form
                $code = $title = $description = $units = $lab_units = $lec_units = '';
            } else {
                $error = 'Error adding subject: ' . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Subject - CCDI SPMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-blue: #1e40af;
            --primary-blue-light: #3b82f6;
            --primary-blue-dark: #1e3a8a;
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
            width: 100%;
            z-index: 1000;
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }

        .sidebar {
            background: #2d3748;
            height: calc(100vh - 60px);
            position: fixed;
            left: -250px;
            top: 60px;
            width: 250px;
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

        .main-content {
            margin-top: 60px;
            padding: 30px 20px;
            transition: margin-left 0.3s ease;
        }

        .main-content.with-sidebar {
            margin-left: 250px;
        }

        .btn-toggle-sidebar {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
        }

        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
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
                <i class="bi bi-mortarboard"></i> CCDI SPMS - Registrar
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
            <li><a href="students.php"><i class="bi bi-people"></i> Students</a></li>
            <li><a href="add-student.php"><i class="bi bi-person-plus"></i> Add Student</a></li>
            <li><a href="teachers.php"><i class="bi bi-person-chalkboard"></i> Teachers</a></li>
            <li><a href="add-teacher.php"><i class="bi bi-person-plus"></i> Add Teacher</a></li>
            <!-- Added subject management links -->
            <li><a href="subjects.php"><i class="bi bi-book"></i> Subjects</a></li>
            <li><a href="add-subject.php" class="active"><i class="bi bi-book-plus"></i> Add Subject</a></li>
            <li><a href="assign-subject.php"><i class="bi bi-person-check"></i> Assign Subject</a></li>
            <!-- End subject links -->
            <li><a href="approve-grades.php"><i class="bi bi-check-circle"></i> Approve Grades</a></li>
            <li><a href="reports.php"><i class="bi bi-file-earmark-pdf"></i> Reports</a></li>
            <li><a href="profile.php"><i class="bi bi-person"></i> My Profile</a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <div class="mb-4">
                <h1 class="h3 mb-1"><i class="bi bi-book-plus"></i> Add New Subject</h1>
                <p class="text-muted">Add a new subject/course to the system</p>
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
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Subject Code *</label>
                                <input type="text" class="form-control" name="code" value="<?php echo isset($code) ? htmlspecialchars($code) : ''; ?>" required>
                                <small class="text-muted">e.g., CS101, MATH201</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Total Units *</label>
                                <input type="number" class="form-control" name="units" value="<?php echo isset($units) ? htmlspecialchars($units) : ''; ?>" min="1" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Subject Title *</label>
                            <input type="text" class="form-control" name="title" value="<?php echo isset($title) ? htmlspecialchars($title) : ''; ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"><?php echo isset($description) ? htmlspecialchars($description) : ''; ?></textarea>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="form-label">Lecture Units</label>
                                <input type="number" class="form-control" name="lec_units" value="<?php echo isset($lec_units) ? htmlspecialchars($lec_units) : '0'; ?>" min="0">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Lab Units</label>
                                <input type="number" class="form-control" name="lab_units" value="<?php echo isset($lab_units) ? htmlspecialchars($lab_units) : '0'; ?>" min="0">
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check"></i> Add Subject
                            </button>
                            <a href="subjects.php" class="btn btn-secondary">
                                <i class="bi bi-x"></i> Cancel
                            </a>
                        </div>
                    </form>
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
    </script>
</body>
</html>
