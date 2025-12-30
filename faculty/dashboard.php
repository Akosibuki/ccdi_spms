<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireFaculty();

$current_page = 'dashboard';
$page_title = 'Faculty Dashboard';

$teacher_id = $_SESSION['teacher_id'];

// Get teacher info
$stmt = $conn->prepare("SELECT e.* FROM Employee e JOIN Teachers t ON e.id = t.employee_id WHERE t.id = ?");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$teacher = $stmt->get_result()->fetch_assoc();

$assigned_subjects_query = "SELECT DISTINCT 
    c.id as course_id,
    c.code as course_code,
    c.title as course_title,
    c.units,
    COUNT(DISTINCT a.id) as student_count
FROM Course_Teachers ct
JOIN Courses c ON ct.course_id = c.id
LEFT JOIN AdmissionSubjects asub ON asub.course_id = c.id AND asub.teacher_id = ct.teacher_id
LEFT JOIN Admissions a ON asub.admissions_id = a.id
WHERE ct.teacher_id = ?
GROUP BY c.id, c.code, c.title, c.units
ORDER BY c.code ASC";

$stmt = $conn->prepare($assigned_subjects_query);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$assigned_subjects = $stmt->get_result();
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
    <style>
        :root {
            --primary-blue: #1e40af;
            --primary-blue-light: #3b82f6;
            --primary-blue-dark: #1e3a8a;
            --success-green: #10b981;
            --warning-amber: #f59e0b;
        }

        body {
            background-color: #f8f9fa;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }

        .navbar {
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-blue-dark) 100%);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }

        .sidebar {
            background: #2d3748;
            min-height: calc(100vh - 60px);
            position: fixed;
            left: -250px;
            top: 60px;
            width: 250px;
            transition: left 0.3s ease;
            z-index: 999;
            overflow-y: auto;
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
            margin-left: 0;
            padding: 30px 20px;
            transition: margin-left 0.3s ease;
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

        .action-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .action-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        .action-icon {
            font-size: 2.5rem;
            color: var(--primary-blue);
            margin-bottom: 15px;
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
    <!-- Include navbar and sidebar components -->
    <?php
    $user_name = $_SESSION['name'];
    $logout_url = '../api/logout.php';
    include '../components/navbar.php';
    include '../components/sidebar-faculty.php';
    ?>

    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <!-- Header -->
            <div class="mb-4">
                <h1 class="h3 mb-1"><i class="bi bi-speedometer2"></i> Dashboard</h1>
                <p class="text-muted">Welcome back, <?php echo htmlspecialchars($teacher['first'] . ' ' . $teacher['last']); ?>!</p>
            </div>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="card-text mb-2">Assigned Subjects</p>
                                    <div class="card-value" id="subjectCount">0</div>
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
                                    <p class="card-text mb-2">Total Students</p>
                                    <div class="card-value" id="totalStudentCount">0</div>
                                </div>
                                <i class="bi bi-people text-info" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="card-text mb-2">Pending Submissions</p>
                                    <div class="card-value" id="pendingCount" style="color: #f59e0b;">0</div>
                                </div>
                                <i class="bi bi-exclamation-circle text-warning" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="card-text mb-2">Submitted Grades</p>
                                    <div class="card-value" id="submittedCount" style="color: #10b981;">0</div>
                                </div>
                                <i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="row mb-4">
                <div class="col-md-6 col-lg-3 mb-3">
                    <a href="manage-subjects.php" class="text-decoration-none">
                        <div class="card" style="text-align: center; cursor: pointer;">
                            <div class="card-body">
                                <i class="bi bi-book-half" style="font-size: 2.5rem; color: var(--primary-blue); margin-bottom: 15px; display: block;"></i>
                                <h5>Manage Subjects</h5>
                                <p class="text-muted small">Manage and add students</p>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-6 col-lg-3 mb-3">
                    <a href="submit-grades.php" class="text-decoration-none">
                        <div class="card" style="text-align: center; cursor: pointer;">
                            <div class="card-body">
                                <i class="bi bi-pencil-square" style="font-size: 2.5rem; color: var(--primary-blue); margin-bottom: 15px; display: block;"></i>
                                <h5>Submit Grades</h5>
                                <p class="text-muted small">Enter grades manually</p>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-6 col-lg-3 mb-3">
                    <a href="download-template.php" class="text-decoration-none">
                        <div class="card" style="text-align: center; cursor: pointer;">
                            <div class="card-body">
                                <i class="bi bi-download" style="font-size: 2.5rem; color: var(--primary-blue); margin-bottom: 15px; display: block;"></i>
                                <h5>Download Template</h5>
                                <p class="text-muted small">Get Excel template</p>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-6 col-lg-3 mb-3">
                    <a href="profile.php" class="text-decoration-none">
                        <div class="card" style="text-align: center; cursor: pointer;">
                            <div class="card-body">
                                <i class="bi bi-person" style="font-size: 2.5rem; color: var(--primary-blue); margin-bottom: 15px; display: block;"></i>
                                <h5>My Profile</h5>
                                <p class="text-muted small">View profile</p>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- New section: Assigned Subjects display -->
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-book-half"></i> Your Assigned Subjects</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Subject Code</th>
                                    <th>Subject Title</th>
                                    <th>Units</th>
                                    <th>Enrolled Students</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($assigned_subjects->num_rows > 0): ?>
                                    <?php while ($subject = $assigned_subjects->fetch_assoc()): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($subject['course_code']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($subject['course_title']); ?></td>
                                            <td><?php echo htmlspecialchars($subject['units']); ?></td>
                                            <td><span class="badge bg-info"><?php echo $subject['student_count']; ?></span></td>
                                            <td>
                                                <a href="manage-subjects.php" class="btn btn-sm btn-primary">
                                                    <i class="bi bi-pencil"></i> Manage
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            <i class="bi bi-inbox"></i> No subjects assigned yet
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Include shared layout JS -->
    <script src="../components/layout.js"></script>
    <script>
        async function loadFacultySubjects() {
            try {
                const response = await fetch('../api/get_faculty_subjects.php');
                const data = await response.json();
                
                if (data.success && data.data.length > 0) {
                    const tbody = document.getElementById('classesBody');
                    tbody.innerHTML = '';
                    
                    const uniqueClasses = new Set();
                    let pendingCount = 0;
                    let submittedCount = 0;
                    let approvedCount = 0;
                    
                    data.data.forEach(subject => {
                        uniqueClasses.add(subject.course_title);
                        
                        if (subject.submission_status !== 'submitted') {
                            pendingCount++;
                        } else {
                            submittedCount++;
                        }
                        
                        if (subject.approval_status === 'approved') {
                            approvedCount++;
                        }
                        
                        const row = document.createElement('tr');
                        const statusBadge = subject.submission_status === 'submitted' 
                            ? '<span class="badge bg-success">Submitted</span>' 
                            : '<span class="badge bg-warning">Pending</span>';
                        
                        row.innerHTML = `
                            <td>${subject.first} ${subject.last}</td>
                            <td>${subject.course_title}</td>
                            <td>${subject.midterm_grade ? parseFloat(subject.midterm_grade).toFixed(2) : '-'}</td>
                            <td>${subject.final_grade ? parseFloat(subject.final_grade).toFixed(2) : '-'}</td>
                            <td>${subject.sem_grade ? parseFloat(subject.sem_grade).toFixed(2) : '-'}</td>
                            <td>${statusBadge}</td>
                        `;
                        tbody.appendChild(row);
                    });
                    
                    document.getElementById('classCount').textContent = uniqueClasses.size;
                    document.getElementById('pendingCount').textContent = pendingCount;
                    document.getElementById('submittedCount').textContent = submittedCount;
                    document.getElementById('approvedCount').textContent = approvedCount;
                } else {
                    document.getElementById('classesBody').innerHTML = '<tr><td colspan="6" class="text-center text-muted">No classes assigned</td></tr>';
                }
            } catch (error) {
                console.error('Error:', error);
            }
        }
        
        loadFacultySubjects();
    </script>
</body>
</html>
