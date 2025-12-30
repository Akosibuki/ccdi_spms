<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'add-enrolled-students';
$page_title = 'Add Enrolled Students to Program';

// Get program code from query parameter
$program_code = isset($_GET['program']) ? trim($_GET['program']) : '';

if (empty($program_code)) {
    header('Location: courses.php');
    exit();
}

// Fetch program details
$stmt = $conn->prepare("SELECT * FROM Programs WHERE code = ?");
$stmt->bind_param("s", $program_code);
$stmt->execute();
$program_result = $stmt->get_result();

if ($program_result->num_rows === 0) {
    header('Location: courses.php');
    exit();
}

$program = $program_result->fetch_assoc();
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
        .student-list { max-height: 500px; overflow-y: auto; }
        .student-item { padding: 12px; border-bottom: 1px solid #e0e0e0; }
        .student-item:hover { background-color: #f5f5f5; }
        .students-counter {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .counter-number {
            font-size: 2.5rem;
            font-weight: bold;
            display: block;
        }
        .counter-label {
            font-size: 0.95rem;
            opacity: 0.9;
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
            <!-- Header with back button -->
            <div class="mb-4 d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-1">
                        <i class="bi bi-person-plus-fill"></i> Add Enrolled Students
                    </h1>
                    <p class="text-muted">
                        Program: <strong><?php echo htmlspecialchars($program['title']); ?></strong>
                        <?php if (!empty($program['block'])): ?>
                            | Block: <strong><?php echo htmlspecialchars($program['block']); ?></strong>
                        <?php endif; ?>
                    </p>
                </div>
                <a href="courses.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Programs
                </a>
            </div>

            <!-- Students Added Counter -->
            <div class="students-counter">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="counter-label">Students Added to Program:</span>
                        <span class="counter-number" id="addedCount">0</span>
                    </div>
                    <i class="bi bi-people-fill" style="font-size: 3rem; opacity: 0.3;"></i>
                </div>
            </div>

            <!-- Main Content -->
            <div class="row">
                <!-- Search and Selection Column -->
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="mb-0"><i class="bi bi-search"></i> Search and Select Students</h5>
                        </div>
                        <div class="card-body">
                            <!-- Search Input -->
                            <div class="mb-3">
                                <label class="form-label fw-bold">Search Students</label>
                                <input type="text" class="form-control form-control-lg" id="studentSearch" 
                                       placeholder="Search by first name, last name, or ID...">
                                <small class="text-muted">Type to filter available students</small>
                            </div>

                            <!-- Select All Checkbox -->
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="selectAllCheckbox" 
                                       onchange="toggleSelectAll()">
                                <label class="form-check-label fw-bold" for="selectAllCheckbox">
                                    <i class="bi bi-check-square"></i> Select All Visible Students
                                </label>
                            </div>

                            <hr>

                            <!-- Student List -->
                            <div class="student-list" id="studentList">
                                <div class="text-center text-muted py-5">
                                    <i class="bi bi-hourglass-split" style="font-size: 2rem;"></i>
                                    <p class="mt-3">Loading students...</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer bg-light">
                            <button type="button" class="btn btn-primary btn-lg w-100" onclick="addSelectedStudents()">
                                <i class="bi bi-plus-circle"></i> Add Selected Students to Program
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Enrolled Students Column -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="mb-0"><i class="bi bi-people-fill"></i> Enrolled Students</h5>
                        </div>
                        <div class="card-body" style="max-height: 650px; overflow-y: auto;">
                            <div id="enrolledStudentsList">
                                <div class="text-center text-muted py-4">
                                    <i class="bi bi-hourglass-split"></i>
                                    <p class="mt-2">Loading enrolled students...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../components/layout.js"></script>

    <script>
        const programCode = '<?php echo htmlspecialchars($program_code); ?>';
        let allStudents = [];
        let enrolledStudentIds = new Set();

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            loadAllStudents();
            loadEnrolledStudents();
        });

        function loadAllStudents() {
            fetch('../api/get_all_students.php')
                .then(response => response.json())
                .then(data => {
                    allStudents = data;
                    displayStudents(allStudents);
                })
                .catch(error => {
                    console.error('Error loading students:', error);
                    document.getElementById('studentList').innerHTML = '<div class="alert alert-danger">Error loading students</div>';
                });
        }

        function loadEnrolledStudents() {
            fetch(`../api/get_program_students.php?program=${encodeURIComponent(programCode)}`)
                .then(response => response.json())
                .then(data => {
                    const studentList = document.getElementById('enrolledStudentsList');
                    
                    // Track enrolled student IDs
                    enrolledStudentIds.clear();
                    data.forEach(student => enrolledStudentIds.add(student.id));
                    
                    // Update counter
                    document.getElementById('addedCount').textContent = data.length;

                    if (data.length === 0) {
                        studentList.innerHTML = '<div class="text-center text-muted py-4"><i class="bi bi-inbox"></i><p class="mt-2">No students enrolled yet</p></div>';
                        return;
                    }

                    let html = '<div class="list-group">';
                    data.forEach(student => {
                        html += `
                            <div class="list-group-item d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-1">${escapeHtml(student.first)} ${escapeHtml(student.last)}</h6>
                                    <small class="text-muted">ID: ${escapeHtml(student.idnumber)}</small>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeStudentFromProgram(${student.admission_id})">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        `;
                    });
                    html += '</div>';
                    studentList.innerHTML = html;
                })
                .catch(error => {
                    console.error('Error loading enrolled students:', error);
                    document.getElementById('enrolledStudentsList').innerHTML = '<div class="alert alert-danger">Error loading enrolled students</div>';
                });
        }

        function displayStudents(students) {
            const studentList = document.getElementById('studentList');
            
            if (students.length === 0) {
                studentList.innerHTML = '<div class="text-center text-muted py-4"><i class="bi bi-inbox"></i><p class="mt-2">No students found</p></div>';
                return;
            }

            let html = '';
            students.forEach(student => {
                const isEnrolled = enrolledStudentIds.has(student.id);
                html += `
                    <div class="student-item">
                        <div class="form-check">
                            <input class="form-check-input student-checkbox" type="checkbox" 
                                   value="${student.id}" id="student_${student.id}" 
                                   ${isEnrolled ? 'disabled' : ''}>
                            <label class="form-check-label w-100" for="student_${student.id}">
                                <strong>${escapeHtml(student.first)} ${escapeHtml(student.last)}</strong>
                                <br>
                                <small class="text-muted">ID: ${escapeHtml(student.idnumber)}</small>
                                ${isEnrolled ? '<br><small class="text-success"><i class="bi bi-check-circle"></i> Already enrolled</small>' : ''}
                            </label>
                        </div>
                    </div>
                `;
            });
            
            studentList.innerHTML = html;

            // Add search event listener
            document.getElementById('studentSearch').addEventListener('input', filterStudents);
        }

        function filterStudents() {
            const searchTerm = document.getElementById('studentSearch').value.toLowerCase();
            const filtered = allStudents.filter(student => 
                student.first.toLowerCase().includes(searchTerm) ||
                student.last.toLowerCase().includes(searchTerm) ||
                student.idnumber.toLowerCase().includes(searchTerm)
            );
            document.getElementById('selectAllCheckbox').checked = false;
            displayStudents(filtered);
        }

        function toggleSelectAll() {
            const isChecked = document.getElementById('selectAllCheckbox').checked;
            const checkboxes = document.querySelectorAll('.student-checkbox:not(:disabled)');
            checkboxes.forEach(checkbox => {
                checkbox.checked = isChecked;
            });
        }

        function addSelectedStudents() {
            const checkboxes = document.querySelectorAll('.student-checkbox:checked');
            const selectedStudentIds = Array.from(checkboxes).map(cb => parseInt(cb.value));

            if (selectedStudentIds.length === 0) {
                alert('Please select at least one student');
                return;
            }

            const button = event.target;
            button.disabled = true;
            button.innerHTML = '<i class="bi bi-hourglass-split"></i> Adding students...';

            fetch('../api/add_students_to_program.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    program_code: programCode,
                    student_ids: selectedStudentIds
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Students added successfully!');
                    document.getElementById('selectAllCheckbox').checked = false;
                    loadAllStudents();
                    loadEnrolledStudents();
                } else {
                    alert('Error: ' + (data.message || 'Failed to add students'));
                }
                button.disabled = false;
                button.innerHTML = '<i class="bi bi-plus-circle"></i> Add Selected Students to Program';
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error adding students');
                button.disabled = false;
                button.innerHTML = '<i class="bi bi-plus-circle"></i> Add Selected Students to Program';
            });
        }

        function removeStudentFromProgram(admissionId) {
            if (!confirm('Are you sure you want to remove this student from the program?')) return;

            fetch('../api/remove_student_from_program.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    admission_id: admissionId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Student removed successfully!');
                    loadAllStudents();
                    loadEnrolledStudents();
                } else {
                    alert('Error: ' + (data.message || 'Failed to remove student'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error removing student');
            });
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>
</html>
