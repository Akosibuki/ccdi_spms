<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'reports';
$page_title = 'Reports';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - CCDI SPMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <!-- Removed inline sidebar CSS that conflicted with layout.css -->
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

    <!-- Removed .with-sidebar class logic - now handled by centralized layout.css -->
    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <div class="mb-4">
                <h1 class="h3 mb-1"><i class="bi bi-file-earmark-pdf"></i> Reports</h1>
                <p class="text-muted">Generate academic reports and transcripts</p>
            </div>

            <div class="row mb-4">
                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title"><i class="bi bi-graph-up"></i> Grade Summary Report</h5>
                            <p class="card-text text-muted">View summary of all submitted and approved grades</p>
                            <button class="btn btn-primary btn-sm" onclick="generateGradeSummary()">
                                <i class="bi bi-download"></i> Generate
                            </button>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title"><i class="bi bi-file-text"></i> Student Transcript</h5>
                            <p class="card-text text-muted">Generate official academic transcript for a student</p>
                            <button class="btn btn-primary btn-sm" onclick="generateTranscript()">
                                <i class="bi bi-download"></i> Generate
                            </button>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title"><i class="bi bi-calculator"></i> GWA Report</h5>
                            <p class="card-text text-muted">View General Weighted Average for all students</p>
                            <button class="btn btn-primary btn-sm" onclick="generateGWAReport()">
                                <i class="bi bi-download"></i> Generate
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-table"></i> All Grades</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Student</th>
                                    <th>Course</th>
                                    <th>Midterm</th>
                                    <th>Final</th>
                                    <th>Semester Grade</th>
                                    <th>Remarks</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="allGradesBody">
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        <i class="bi bi-hourglass-split"></i> Loading...
                                    </td>
                                </tr>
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
        async function loadAllGrades() {
            try {
                const response = await fetch('../api/get_all_grades.php');
                const data = await response.json();
                
                if (data.success && data.data.length > 0) {
                    const tbody = document.getElementById('allGradesBody');
                    tbody.innerHTML = '';
                    
                    data.data.forEach(grade => {
                        const row = document.createElement('tr');
                        const statusBadge = grade.approval_status === 'approved' 
                            ? '<span class="badge bg-success">Approved</span>' 
                            : '<span class="badge bg-warning">Pending</span>';
                        row.innerHTML = `
                            <td>${grade.student_first} ${grade.student_last}</td>
                            <td>${grade.course_title}</td>
                            <td>${parseFloat(grade.midterm_grade).toFixed(2)}</td>
                            <td>${parseFloat(grade.final_grade).toFixed(2)}</td>
                            <td><strong>${parseFloat(grade.sem_grade).toFixed(2)}</strong></td>
                            <td>${grade.remarks || 'N/A'}</td>
                            <td>${statusBadge}</td>
                        `;
                        tbody.appendChild(row);
                    });
                } else {
                    document.getElementById('allGradesBody').innerHTML = '<tr><td colspan="7" class="text-center text-muted">No grades available</td></tr>';
                }
            } catch (error) {
                console.error('Error:', error);
            }
        }
        
        function generateGradeSummary() {
            alert('Grade Summary Report feature coming soon!');
        }
        
        function generateTranscript() {
            alert('Student Transcript feature coming soon!');
        }
        
        function generateGWAReport() {
            alert('GWA Report feature coming soon!');
        }
        
        loadAllGrades();
    </script>
</body>
</html>
