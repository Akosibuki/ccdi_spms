<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'approve';
$page_title = 'Approve Grades';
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
    <!-- Include navbar component -->
    <?php
    $user_name = $_SESSION['name'];
    $logout_url = '../api/logout.php';
    include '../components/navbar.php';
    ?>

    <!-- Include sidebar component -->
    <?php include '../components/sidebar-registrar.php'; ?>

    <!-- Main Content -->
    <!-- Removed inline sidebar CSS that conflicted with layout.css and removed .with-sidebar logic -->
    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <!-- Header -->
            <div class="mb-4">
                <h1 class="h3 mb-1"><i class="bi bi-check-circle"></i> Approve Grades</h1>
                <p class="text-muted">Review and approve submitted grades from faculty</p>
            </div>

            <!-- Filter Section -->
            <div class="filter-section">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Filter by Status</label>
                        <select class="form-select" id="statusFilter">
                            <option value="">All Statuses</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Filter by Semester</label>
                        <select class="form-select" id="semesterFilter">
                            <option value="">All Semesters</option>
                            <option value="1st">1st Semester</option>
                            <option value="2nd">2nd Semester</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Search Student</label>
                        <input type="text" class="form-control" id="searchInput" placeholder="Enter student name or ID">
                    </div>
                </div>
            </div>

            <!-- Grades Table -->
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-table"></i> Pending Grade Approvals</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Student</th>
                                    <th>Teacher</th>
                                    <th>Course</th>
                                    <th>Midterm</th>
                                    <th>Final</th>
                                    <th>Semester Grade</th>
                                    <th>Remarks</th>
                                    <th>Submitted</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="gradesBody">
                                <tr>
                                    <td colspan="10" class="text-center text-muted py-4">
                                        <i class="bi bi-hourglass-split"></i> Loading grades...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Approval Modal -->
    <div class="modal fade" id="approvalModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Grade Approval</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="approvalDetails"></div>
                    <div class="mt-3">
                        <label class="form-label">Comments (Optional)</label>
                        <textarea class="form-control" id="approvalComments" rows="3" placeholder="Add any comments..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success" id="confirmApproveBtn">Approve</button>
                    <button type="button" class="btn btn-danger" id="confirmRejectBtn">Reject</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Include shared layout JS -->
    <script src="../components/layout.js"></script>
    <script>
        let allGrades = [];
        let currentGradeId = null;
        const approvalModal = new bootstrap.Modal(document.getElementById('approvalModal'));

        async function loadPendingGrades() {
            try {
                const response = await fetch('../api/get_pending_grades.php');
                const data = await response.json();
                
                if (data.success && data.data.length > 0) {
                    allGrades = data.data;
                    renderGrades(allGrades);
                } else {
                    document.getElementById('gradesBody').innerHTML = '<tr><td colspan="10" class="text-center text-muted">No pending grades</td></tr>';
                }
            } catch (error) {
                console.error('Error:', error);
            }
        }

        function renderGrades(grades) {
            const tbody = document.getElementById('gradesBody');
            tbody.innerHTML = '';
            
            if (grades.length === 0) {
                tbody.innerHTML = '<tr><td colspan="10" class="text-center text-muted">No grades match your filters</td></tr>';
                return;
            }
            
            grades.forEach(grade => {
                const row = document.createElement('tr');
                const submittedDate = new Date(grade.submitted_date).toLocaleDateString();
                const statusBadge = grade.approval_status === 'approved' ? 'bg-success' : 
                                   grade.approval_status === 'rejected' ? 'bg-danger' : 'bg-warning';
                
                row.innerHTML = `
                    <td>${grade.student_first} ${grade.student_last}</td>
                    <td>${grade.teacher_first} ${grade.teacher_last}</td>
                    <td>${grade.course_title}</td>
                    <td>${parseFloat(grade.midterm_grade).toFixed(2)}</td>
                    <td>${parseFloat(grade.final_grade).toFixed(2)}</td>
                    <td><strong>${parseFloat(grade.sem_grade).toFixed(2)}</strong></td>
                    <td>${grade.remarks || '-'}</td>
                    <td>${submittedDate}</td>
                    <td><span class="badge ${statusBadge} status-badge">${grade.approval_status || 'pending'}</span></td>
                    <td>
                        <button class="btn btn-sm btn-primary" onclick="openApprovalModal(${grade.id}, '${grade.student_first} ${grade.student_last}', '${grade.course_title}')">
                            <i class="bi bi-pencil"></i> Review
                        </button>
                    </td>
                `;
                tbody.appendChild(row);
            });
        }

        function openApprovalModal(gradeId, studentName, courseName) {
            currentGradeId = gradeId;
            document.getElementById('approvalDetails').innerHTML = `
                <p><strong>Student:</strong> ${studentName}</p>
                <p><strong>Course:</strong> ${courseName}</p>
            `;
            document.getElementById('approvalComments').value = '';
            approvalModal.show();
        }

        document.getElementById('confirmApproveBtn').addEventListener('click', async () => {
            await submitApproval('approve');
        });

        document.getElementById('confirmRejectBtn').addEventListener('click', async () => {
            await submitApproval('reject');
        });

        async function submitApproval(action) {
            const comments = document.getElementById('approvalComments').value;
            
            try {
                const response = await fetch('../api/approve_grades.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        subject_id: currentGradeId,
                        action: action,
                        comments: comments
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert(`Grade ${action}ed successfully!`);
                    approvalModal.hide();
                    loadPendingGrades();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred');
            }
        }

        document.getElementById('statusFilter').addEventListener('change', filterGrades);
        document.getElementById('semesterFilter').addEventListener('change', filterGrades);
        document.getElementById('searchInput').addEventListener('keyup', filterGrades);

        function filterGrades() {
            const statusFilter = document.getElementById('statusFilter').value;
            const semesterFilter = document.getElementById('semesterFilter').value;
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();

            const filtered = allGrades.filter(grade => {
                const matchStatus = !statusFilter || grade.approval_status === statusFilter;
                const matchSemester = !semesterFilter || grade.semester === semesterFilter;
                const matchSearch = !searchTerm || 
                    grade.student_first.toLowerCase().includes(searchTerm) ||
                    grade.student_last.toLowerCase().includes(searchTerm) ||
                    (grade.student_id && grade.student_id.toLowerCase().includes(searchTerm));
                
                return matchStatus && matchSemester && matchSearch;
            });

            renderGrades(filtered);
        }
        
        loadPendingGrades();
    </script>
</body>
</html>
