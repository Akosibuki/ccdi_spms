<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'teachers';
$page_title = 'Teacher Details';

// Get teacher ID from URL
$teacher_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$teacher_id) {
    header("Location: teachers.php");
    exit();
}

// Fetch teacher details with subjects
$teacher_query = $conn->prepare("
    SELECT e.*, d.name as department 
    FROM Employee e 
    LEFT JOIN Teachers t ON e.id = t.employee_id 
    LEFT JOIN EmployeeDepartments d ON t.department_id = d.id 
    WHERE e.id = ? AND e.status = TRUE
");
$teacher_query->bind_param("i", $teacher_id);
$teacher_query->execute();
$teacher_result = $teacher_query->get_result();

if ($teacher_result->num_rows === 0) {
    header("Location: teachers.php");
    exit();
}

$teacher = $teacher_result->fetch_assoc();

// Fetch assigned subjects
$subjects_query = $conn->prepare("
    SELECT c.id, c.code, c.title, c.units
    FROM Course_Teachers ct
    JOIN Courses c ON ct.course_id = c.id
    JOIN Teachers t ON ct.teacher_id = t.id
    WHERE t.employee_id = ?
    ORDER BY c.code ASC
");
$subjects_query->bind_param("i", $teacher_id);
$subjects_query->execute();
$subjects_result = $subjects_query->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - CCDI SPMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../components/layout.css">
    <style>
        /* Modern UI styling for teacher detail view */
        :root {
            --primary: #0d6efd;
            --secondary: #6c757d;
            --success: #198754;
            --info: #0dcaf0;
            --danger: #dc3545;
            --light-bg: #f8f9fa;
            --card-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.08);
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
            min-height: 100vh;
        }

        .main-content {
            padding: 2rem 1rem;
        }

        .page-header {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .page-header-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary) 0%, #0a58ca 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.75rem;
        }

        .page-header-content h1 {
            font-size: 2rem;
            font-weight: 700;
            color: #212529;
            margin-bottom: 0.25rem;
        }

        .page-header-content p {
            color: #6c757d;
            margin: 0;
            font-size: 0.95rem;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            margin-bottom: 1.5rem;
        }

        .back-button:hover {
            color: #0a58ca;
            transform: translateX(-2px);
        }

        .teacher-card {
            background: white;
            border-radius: 12px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
            margin-bottom: 2rem;
            border: none;
        }

        .teacher-card .card-header {
            background: linear-gradient(135deg, var(--primary) 0%, #0a58ca 100%);
            color: white;
            padding: 1.5rem;
            border: none;
        }

        .teacher-card .card-header h5 {
            margin: 0;
            font-weight: 600;
            font-size: 1.15rem;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            padding: 2rem;
        }

        .info-item {
            border-left: 4px solid var(--primary);
            padding-left: 1rem;
        }

        .info-label {
            font-size: 0.85rem;
            color: #6c757d;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
        }

        .info-value {
            font-size: 1.1rem;
            color: #212529;
            font-weight: 500;
        }

        .info-value.text-muted {
            color: #6c757d !important;
        }

        .badge-custom {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.9rem;
        }

        .badge-active {
            background-color: #d1e7dd;
            color: #0f5132;
        }

        .subjects-section {
            padding: 2rem;
            border-top: 1px solid #e9ecef;
        }

        .subjects-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #212529;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .subjects-title i {
            color: var(--primary);
            font-size: 1.5rem;
        }

        .subject-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem;
            background: var(--light-bg);
            border-radius: 8px;
            margin-bottom: 0.75rem;
            border-left: 4px solid var(--info);
            transition: all 0.3s ease;
        }

        .subject-item:hover {
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transform: translateX(4px);
        }

        .subject-info {
            flex-grow: 1;
        }

        .subject-code {
            font-weight: 600;
            color: #212529;
            font-size: 0.95rem;
        }

        .subject-title {
            color: #6c757d;
            font-size: 0.9rem;
            margin-top: 0.25rem;
        }

        .subject-units {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--primary);
            font-weight: 500;
            font-size: 0.9rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 3rem;
            color: #dee2e6;
            margin-bottom: 1rem;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-top: 2rem;
            padding: 2rem;
            border-top: 1px solid #e9ecef;
        }

        .btn-modern {
            padding: 0.65rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            border: none;
            transition: all 0.3s ease;
        }

        .btn-primary-modern {
            background: var(--primary);
            color: white;
        }

        .btn-primary-modern:hover {
            background: #0a58ca;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(13, 110, 253, 0.3);
        }

        .btn-secondary-modern {
            background: var(--light-bg);
            color: var(--secondary);
            border: 1px solid #dee2e6;
        }

        .btn-secondary-modern:hover {
            background: white;
            border-color: var(--secondary);
        }

        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                text-align: center;
            }

            .page-header-icon {
                margin-left: auto;
                margin-right: auto;
            }

            .info-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
                padding: 1.5rem;
            }

            .subject-item {
                flex-direction: column;
                align-items: flex-start;
            }

            .subject-units {
                margin-top: 0.75rem;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn-modern {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <?php
    $user_name = $_SESSION['name'];
    $logout_url = '../api/logout.php';
    include '../components/navbar.php';
    include '../components/sidebar-registrar.php';
    ?>

    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <!-- Back Button -->
            <a href="teachers.php" class="back-button">
                <i class="bi bi-arrow-left"></i> Back to Teachers
            </a>

            <!-- Page Header -->
            <div class="page-header">
                <div class="page-header-icon">
                    <i class="bi bi-person-check"></i>
                </div>
                <div class="page-header-content">
                    <h1><?php echo htmlspecialchars($teacher['last'] . ', ' . $teacher['first']); ?></h1>
                    <p><?php echo htmlspecialchars($teacher['position'] ?? 'Teacher'); ?></p>
                </div>
            </div>

            <!-- Teacher Information Card -->
            <div class="teacher-card">
                <div class="card-header">
                    <h5><i class="bi bi-person-circle"></i> Personal Information</h5>
                </div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Employee ID</div>
                        <div class="info-value"><?php echo htmlspecialchars($teacher['idnumber']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email</div>
                        <div class="info-value"><?php echo htmlspecialchars($teacher['email']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Contact Number</div>
                        <div class="info-value"><?php echo htmlspecialchars($teacher['contact_number'] ?? 'N/A'); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Position</div>
                        <div class="info-value"><?php echo htmlspecialchars($teacher['position']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Department</div>
                        <div class="info-value"><?php echo htmlspecialchars($teacher['department'] ?? 'N/A'); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Status</div>
                        <div class="info-value">
                            <span class="badge-custom badge-active">
                                <i class="bi bi-check-circle"></i> Active
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Assigned Subjects Card -->
            <div class="teacher-card">
                <div class="card-header">
                    <h5><i class="bi bi-book"></i> Assigned Subjects</h5>
                </div>
                <div class="subjects-section">
                    <?php if ($subjects_result->num_rows > 0): ?>
                        <div class="subjects-title">
                            <i class="bi bi-list-ul"></i>
                            <?php echo $subjects_result->num_rows; ?> Subject<?php echo $subjects_result->num_rows !== 1 ? 's' : ''; ?>
                        </div>
                        <?php while ($subject = $subjects_result->fetch_assoc()): ?>
                            <div class="subject-item">
                                <div class="subject-info">
                                    <div class="subject-code"><?php echo htmlspecialchars($subject['code']); ?></div>
                                    <div class="subject-title"><?php echo htmlspecialchars($subject['title']); ?></div>
                                </div>
                                <div class="subject-units">
                                    <i class="bi bi-calculator"></i>
                                    <?php echo htmlspecialchars($subject['units']); ?> units
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <p>No subjects assigned yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <a href="teachers.php" class="btn btn-modern btn-secondary-modern">
                    <i class="bi bi-arrow-left"></i> Back to List
                </a>
                <button class="btn btn-modern btn-primary-modern" onclick="window.print()">
                    <i class="bi bi-printer"></i> Print Details
                </button>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../components/layout.js"></script>
</body>
</html>
