<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireFaculty();

$current_page = 'submit';
$page_title = 'Submit Grades';

$teacher_id = $_SESSION['teacher_id'];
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
        }

        body {
            background-color: #f8f9fa;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }

        .navbar {
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-blue-dark) 100%);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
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
        }

        .btn-toggle-sidebar {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
        }

        .form-control {
            border-radius: 8px;
            border: 1px solid #e0e0e0;
        }

        .form-control:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(30, 64, 175, 0.1);
        }

        .input-group-text {
            background-color: #f8f9fa;
            border: 1px solid #e0e0e0;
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
                <h1 class="h3 mb-1"><i class="bi bi-file-earmark-text"></i> Submit Grades</h1>
                <p class="text-muted">Enter and submit student grades for your classes</p>
            </div>

            <!-- Submission Methods -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="bi bi-pencil-square" style="font-size: 2rem; color: var(--primary-blue);"></i>
                            <h5 class="mt-3">Manual Entry</h5>
                            <p class="text-muted small">Enter grades directly in the form below</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="bi bi-file-earmark-excel" style="font-size: 2rem; color: #10b981;"></i>
                            <h5 class="mt-3">Upload Excel</h5>
                            <p class="text-muted small"><a href="upload-grades.php">Upload grades from Excel file</a></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Grades Table -->
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-table"></i> Student Grades</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Student Name</th>
                                    <th>Student ID</th>
                                    <th>Course</th>
                                    <th>Midterm Grade</th>
                                    <th>Final Grade</th>
                                    <th>Semester Grade</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="gradesBody">
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        <i class="bi bi-hourglass-split"></i> Loading classes...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary" id="submitBtn">
                    <i class="bi bi-check-circle"></i> Submit All Grades
                </button>
                <a href="download-template.php" class="btn btn-outline-primary">
                    <i class="bi bi-download"></i> Download Template
                </a>
            </div>
        </div>
    </main>

    <!-- Edit Grade Modal -->
    <div class="modal fade" id="editGradeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Grade</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Midterm Grade</label>
                        <input type="number" class="form-control" id="editMidterm" min="0" max="100" step="0.5">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Final Grade</label>
                        <input type="number" class="form-control" id="editFinal" min="0" max="100" step="0.5">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Semester Grade</label>
                        <input type="text" class="form-control" id="editSemGrade" readonly>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveGradeBtn">Save Changes</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Include shared layout JS -->
    <script src="../components/layout.js"></script>
    <script>
        let allSubjects = [];
        let editingIndex = -1;

        async function loadFacultySubjects() {
            try {
                const response = await fetch('../api/get_faculty_subjects.php');
                const data = await response.json();
                
                if (data.success && data.data.length > 0) {
                    allSubjects = data.data;
                    const tbody = document.getElementById('gradesBody');
                    tbody.innerHTML = '';
                    
                    data.data.forEach((subject, index) => {
                        const row = document.createElement('tr');
                        const statusBadge = subject.submission_status === 'submitted' 
                            ? '<span class="badge bg-success">Submitted</span>' 
                            : '<span class="badge bg-warning">Pending</span>';
                        
                        row.innerHTML = `
                            <td>${subject.first} ${subject.last}</td>
                            <td>${subject.idnumber}</td>
                            <td>${subject.course_title}</td>
                            <td><input type="number" class="form-control form-control-sm midterm" data-index="${index}" value="${subject.midterm_grade || ''}" min="0" max="100" step="0.5"></td>
                            <td><input type="number" class="form-control form-control-sm final" data-index="${index}" value="${subject.final_grade || ''}" min="0" max="100" step="0.5"></td>
                            <td><span class="sem-grade" data-index="${index}">${subject.sem_grade || '-'}</span></td>
                            <td>${statusBadge}</td>
                        `;
                        tbody.appendChild(row);
                    });
                    
                    document.querySelectorAll('.midterm, .final').forEach(input => {
                        input.addEventListener('change', calculateSemGrade);
                    });
                } else {
                    document.getElementById('gradesBody').innerHTML = '<tr><td colspan="7" class="text-center text-muted">No classes assigned</td></tr>';
                }
            } catch (error) {
                console.error('Error:', error);
            }
        }
        
        function calculateSemGrade(e) {
            const index = e.target.dataset.index;
            const midterm = parseFloat(document.querySelector(`.midterm[data-index="${index}"]`).value) || 0;
            const final = parseFloat(document.querySelector(`.final[data-index="${index}"]`).value) || 0;
            const semGrade = (midterm + final) / 2;
            document.querySelector(`.sem-grade[data-index="${index}"]`).textContent = semGrade > 0 ? semGrade.toFixed(2) : '-';
        }
        
        document.getElementById('submitBtn').addEventListener('click', async () => {
            const grades = [];
            
            document.querySelectorAll('.midterm').forEach((input, index) => {
                const midterm = parseFloat(input.value);
                const final = parseFloat(document.querySelector(`.final[data-index="${index}"]`).value);
                
                if (!isNaN(midterm) && !isNaN(final)) {
                    grades.push({
                        subject_id: allSubjects[index].subject_id,
                        midterm_grade: midterm,
                        final_grade: final
                    });
                }
            });
            
            if (grades.length === 0) {
                alert('Please enter grades for at least one subject');
                return;
            }
            
            try {
                const response = await fetch('../api/submit_grades.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(grades)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert('Grades submitted successfully!');
                    loadFacultySubjects();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred while submitting grades');
            }
        });
        
        loadFacultySubjects();
    </script>
</body>
</html>
