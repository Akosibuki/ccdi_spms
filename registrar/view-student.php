<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'students';
$page_title = 'Student Details';

// Get student ID from URL
$student_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$student_id) {
    header("Location: students.php");
    exit();
}

// Fetch student details
$student_query = $conn->prepare("
    SELECT *
    FROM Students
    WHERE id = ? AND status = TRUE
");
$student_query->bind_param("i", $student_id);
$student_query->execute();
$student_result = $student_query->get_result();

if ($student_result->num_rows === 0) {
    header("Location: students.php");
    exit();
}

$student = $student_result->fetch_assoc();

// Define photo path
$photo_path = !empty($student['photo'])
    ? '../uploads/student_photos/' . htmlspecialchars($student['photo'])
    : '../assets/default-avatar.png';

// Fetch admission records
$admission_query = $conn->prepare("
    SELECT a.*, p.title AS program_title
    FROM Admissions a
    LEFT JOIN Programs p ON a.program = p.code
    WHERE a.student_id = ?
    ORDER BY a.date DESC
");
$admission_query->bind_param("i", $student_id);
$admission_query->execute();
$admissions_result = $admission_query->get_result();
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
        :root {
            --primary: #0d6efd;
            --secondary: #6c757d;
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

        .photo-wrapper {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            overflow: hidden;
            border: 4px solid var(--primary);
            box-shadow: var(--card-shadow);
            flex-shrink: 0;
        }

        .photo-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .page-header-content h1 {
            font-size: 1.9rem;
            font-weight: 700;
            color: #212529;
            margin-bottom: 0.3rem;
        }

        .page-header-content p {
            color: #6c757d;
            margin: 0;
            font-size: 0.95rem;
        }

        .student-card {
            background: white;
            border-radius: 12px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
            margin-bottom: 2rem;
            border: none;
        }

        .student-card .card-header {
            background: linear-gradient(135deg, var(--primary) 0%, #0a58ca 100%);
            color: white;
            padding: 1.2rem 1.5rem;
            border: none;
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
            margin-bottom: 0.5rem;
        }

        .info-value {
            font-size: 1.1rem;
            color: #212529;
            font-weight: 500;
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

        .subjects-table {
            margin-top: 1rem;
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
            <a href="students.php" class="back-button">
                <i class="bi bi-arrow-left"></i> Back to Students
            </a>

            <div class="page-header">
                <div class="photo-wrapper">
                    <img src="<?php echo $photo_path; ?>" alt="Student Photo">
                </div>
                <div class="page-header-content">
                    <h1><?php echo htmlspecialchars($student['last'] . ', ' . $student['first']); ?></h1>
                    <p><?php echo htmlspecialchars($student['idnumber']); ?></p>
                </div>
            </div>

            <div class="student-card">
                <div class="card-header">
                    <h5><i class="bi bi-person-circle"></i> Personal Information</h5>
                </div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Email</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['email']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Contact</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['contact_number'] ?? 'N/A'); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Address</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['address'] ?? 'N/A'); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">City</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['city'] ?? 'N/A'); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Guardian</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['guardian'] ?? 'N/A'); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Guardian Contact</div>
                        <div class="info-value"><?php echo htmlspecialchars($student['guardian_contact_number'] ?? 'N/A'); ?></div>
                    </div>
                </div>
            </div>

            <div class="student-card">
                <div class="card-header">
                    <h5><i class="bi bi-journal-bookmark"></i> Enrollment Records</h5>
                </div>
                <div class="p-4">
                    <?php if ($admissions_result->num_rows > 0): ?>
                        <?php while ($adm = $admissions_result->fetch_assoc()): ?>
                            <div class="mb-4">
                                <h6 class="fw-bold text-primary">
                                    <?php echo htmlspecialchars($adm['academic_year'] . ' - ' . ucfirst($adm['semester'])); ?>
                                </h6>
                                <p class="text-muted mb-1">
                                    <i class="bi bi-book"></i> Program: <?php echo htmlspecialchars($adm['program_title'] ?? 'N/A'); ?>
                                </p>
                                <p class="text-muted mb-1">
                                    <i class="bi bi-calendar"></i> Year Level: <?php echo htmlspecialchars($adm['year'] ?? 'N/A'); ?>
                                </p>
                                <p class="text-muted mb-3">
                                    <i class="bi bi-cash-stack"></i> Balance: ₱<?php echo number_format($adm['balance'], 2); ?>
                                </p>

                                <?php
                                $subjects = $conn->prepare("
                                    SELECT c.code, c.title, c.units, asub.midterm_grade, asub.final_grade, asub.sem_grade
                                    FROM AdmissionSubjects asub
                                    JOIN Courses c ON asub.course_id = c.id
                                    WHERE asub.admissions_id = ?
                                ");
                                $subjects->bind_param("i", $adm['id']);
                                $subjects->execute();
                                $sub_result = $subjects->get_result();
                                ?>

                                <?php if ($sub_result->num_rows > 0): ?>
                                    <div class="table-responsive subjects-table">
                                        <table class="table table-sm table-hover align-middle">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Code</th>
                                                    <th>Title</th>
                                                    <th>Units</th>
                                                    <th>Midterm</th>
                                                    <th>Final</th>
                                                    <th>Sem Grade</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while ($sub = $sub_result->fetch_assoc()): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($sub['code']); ?></td>
                                                        <td><?php echo htmlspecialchars($sub['title']); ?></td>
                                                        <td><?php echo htmlspecialchars($sub['units']); ?></td>
                                                        <td><?php echo htmlspecialchars($sub['midterm_grade'] ?? '-'); ?></td>
                                                        <td><?php echo htmlspecialchars($sub['final_grade'] ?? '-'); ?></td>
                                                        <td><?php echo htmlspecialchars($sub['sem_grade'] ?? '-'); ?></td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted fst-italic">No subjects found for this term.</p>
                                <?php endif; ?>
                            </div>
                            <hr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-inbox fs-1 mb-2"></i>
                            <p>No enrollment records found.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="action-buttons">
                <a href="students.php" class="btn btn-modern btn-secondary-modern">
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
