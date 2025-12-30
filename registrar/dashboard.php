<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'dashboard';
$page_title = 'Registrar Dashboard';

// Get registrar info
$stmt = $conn->prepare("SELECT * FROM Employee WHERE id = ?");
$stmt->bind_param("i", $_SESSION['employee_id']);
$stmt->execute();
$registrar = $stmt->get_result()->fetch_assoc();

// Get statistics
$stmt = $conn->query("SELECT COUNT(*) as count FROM Students WHERE status = TRUE");
$student_count = $stmt->fetch_assoc()['count'];

$stmt = $conn->query("SELECT COUNT(*) as count FROM AdmissionSubjects WHERE approval_status = 'pending'");
$pending_count = $stmt->fetch_assoc()['count'];

$stmt = $conn->query("SELECT COUNT(*) as count FROM AdmissionSubjects WHERE approval_status = 'approved'");
$approved_count = $stmt->fetch_assoc()['count'];

// Top Performing Students
$top_students_query = "
SELECT s.first, s.last, AVG(a.sem_grade) as avg_gwa, p.title as program
FROM Students s
JOIN Admissions ad ON ad.student_id = s.id
JOIN AdmissionSubjects a ON a.admissions_id = ad.id
JOIN Programs p ON p.code = ad.program
WHERE a.sem_grade IS NOT NULL
GROUP BY s.id
ORDER BY avg_gwa DESC
LIMIT 10";
$top_students = $conn->query($top_students_query)->fetch_all(MYSQLI_ASSOC);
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
    --primary-blue: #1e40af;
    --primary-blue-light: #3b82f6;
    --primary-blue-dark: #1e3a8a;
    --success-green: #10b981;
    --warning-amber: #f59e0b;
}
body {
    background-color: #f8f9fa;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
}
.navbar {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-blue-dark) 100%);
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}
.navbar-brand { font-weight: 700; font-size: 1.5rem; }
.card { border:none; border-radius:10px; box-shadow:0 4px 6px rgba(0,0,0,0.1); margin-bottom:1rem; transition:0.3s; }
.card:hover { transform:translateY(-3px); box-shadow:0 10px 20px rgba(0,0,0,0.15); }
.card-value { font-size:2.5rem; font-weight:700; color:var(--primary-blue); }
.card-text { color:#666; font-size:0.9rem; }
.stat-card-warning .card-value { color:var(--warning-amber); }
.stat-card-success .card-value { color:var(--success-green); }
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

    <!-- Header -->
    <div class="mb-4">
        <h1 class="h3 mb-1"><i class="bi bi-speedometer2"></i> Dashboard</h1>
        <p class="text-muted">Welcome back, <?php echo htmlspecialchars($registrar['first'] . ' ' . $registrar['last']); ?>!</p>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-6 col-lg-4 mb-3">
            <div class="card">
                <div class="card-body d-flex justify-content-between align-items-start">
                    <div>
                        <p class="card-text mb-2">Total Students</p>
                        <div class="card-value"><?php echo $student_count; ?></div>
                    </div>
                    <i class="bi bi-people text-primary" style="font-size:2rem;"></i>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-4 mb-3">
            <div class="card stat-card-warning">
                <div class="card-body d-flex justify-content-between align-items-start">
                    <div>
                        <p class="card-text mb-2">Pending Approvals</p>
                        <div class="card-value"><?php echo $pending_count; ?></div>
                    </div>
                    <i class="bi bi-exclamation-circle text-warning" style="font-size:2rem;"></i>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-4 mb-3">
            <div class="card stat-card-success">
                <div class="card-body d-flex justify-content-between align-items-start">
                    <div>
                        <p class="card-text mb-2">Approved Grades</p>
                        <div class="card-value"><?php echo $approved_count; ?></div>
                    </div>
                    <i class="bi bi-check-circle text-success" style="font-size:2rem;"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Performing Students Table -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-award"></i> Top Performing Students</h5>
        </div>
        <div class="card-body">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Student</th>
                        <th>Program</th>
                        <th>Average GWA</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($top_students as $i => $s): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><?= htmlspecialchars($s['first'].' '.$s['last']) ?></td>
                        <td><?= htmlspecialchars($s['program']) ?></td>
                        <td><?= number_format($s['avg_gwa'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../components/layout.js"></script>

</body>
</html>
