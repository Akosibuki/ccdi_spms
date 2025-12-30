<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'admissions';
$message = '';
$error = '';

// Get students
$students = $conn->query("SELECT id, idnumber, first, last, email FROM Students WHERE status = TRUE ORDER BY last, first ASC");

// Get programs
$programs = $conn->query("SELECT code, title FROM Programs WHERE status = TRUE ORDER BY code ASC");

$current_date = date('Y-m-d H:i:s');
$current_year = date('Y');
$next_year = $current_year + 1;
$academic_year_display = $current_year . '-' . $next_year;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admission_type = isset($_POST['admission_type']) ? trim($_POST['admission_type']) : '';
    $semester = isset($_POST['semester']) ? trim($_POST['semester']) : '';
    $academic_year = isset($_POST['academic_year']) ? trim($_POST['academic_year']) : '';
    $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : '';
    $program = isset($_POST['program']) ? trim($_POST['program']) : '';
    $year = isset($_POST['year']) ? intval($_POST['year']) : '';
    $blocking = isset($_POST['blocking']) ? trim($_POST['blocking']) : '';

    // Validation
    if (empty($admission_type) || empty($semester) || empty($academic_year) || 
        empty($student_id) || empty($program) || empty($year)) {
        $error = 'Please fill in all required fields';
    } else {
        // Check if admission already exists for this student in this semester
        $check_stmt = $conn->prepare("SELECT id FROM Admissions WHERE student_id = ? AND semester = ? AND academic_year = ? AND program = ?");
        $check_stmt->bind_param("isss", $student_id, $semester, $academic_year, $program);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $error = 'This student already has an admission record for this program in this semester';
        } else {
            // Get student info for reference
            $student_stmt = $conn->prepare("SELECT idnumber FROM Students WHERE id = ?");
            $student_stmt->bind_param("i", $student_id);
            $student_stmt->execute();
            $student_result = $student_stmt->get_result();

            if ($student_result->num_rows > 0) {
                $stmt = $conn->prepare("INSERT INTO Admissions (admission_type, date, semester, academic_year, student_id, program, year, blocking) 
                                       VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssisss", $admission_type, $current_date, $semester, $academic_year, $student_id, $program, $year, $blocking);

                if ($stmt->execute()) {
                    $message = 'Admission created successfully!';
                    header("Location: admissions.php?success=1");
                    exit();
                } else {
                    $error = 'Error creating admission: ' . $conn->error;
                }
            } else {
                $error = 'Student not found';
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
    <title>Create Admission - CCDI SPMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../components/layout.css">
    <style>
        .form-card {
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-label {
            font-weight: 600;
            color: #333;
            font-size: 0.95rem;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .form-control, .form-select {
            border: 1.5px solid #e0e0e0;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        .required-indicator {
            color: #dc3545;
        }
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
            color: white;
        }
        /* Add styles for searchable dropdown */
        .student-search-container {
            position: relative;
        }
        .student-search-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1.5px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        .student-search-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        .student-dropdown-list {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1.5px solid #e0e0e0;
            border-top: none;
            border-radius: 0 0 8px 8px;
            max-height: 300px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }
        .student-dropdown-list.show {
            display: block;
        }
        .student-dropdown-item {
            padding: 0.75rem 1rem;
            cursor: pointer;
            transition: background 0.2s ease;
            border-bottom: 1px solid #f0f0f0;
        }
        .student-dropdown-item:hover {
            background: #f8f9fa;
        }
        .student-dropdown-item.highlighted {
            background: #667eea;
            color: white;
        }
        .disabled-input {
            background-color: #f8f9fa;
            cursor: not-allowed;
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
            <div class="mb-4">
                <h1 class="h3 mb-1"><i class="bi bi-plus-circle"></i> Create New Admission</h1>
                <p class="text-muted">Register a new student admission record</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle-fill"></i> <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-lg-8">
                    <div class="form-card p-4">
                        <form method="POST" class="needs-validation">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Admission Type <span class="required-indicator">*</span></label>
                                        <select name="admission_type" class="form-select" required>
                                            <option value="">-- Select Type --</option>
                                            <option value="new">New</option>
                                            <option value="returning">Returning</option>
                                            <option value="transferee">Transferee</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Academic Year <span class="required-indicator">*</span></label>
                                        <!-- Disabled academic year field - automatically set to current-next year -->
                                        <input type="text" name="academic_year" class="form-control disabled-input" 
                                               value="<?php echo $academic_year_display; ?>" disabled readonly>
                                        <small class="text-muted">Auto-set to current academic year</small>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Semester <span class="required-indicator">*</span></label>
                                        <select name="semester" class="form-select" required>
                                            <option value="">-- Select Semester --</option>
                                            <option value="1st">1st Semester</option>
                                            <option value="2nd">2nd Semester</option>
                                            <option value="summer">Summer</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <!-- Hidden field to store the disabled academic year value for POST -->
                                    <input type="hidden" name="academic_year" value="<?php echo $academic_year_display; ?>">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label class="form-label">Student <span class="required-indicator">*</span></label>
                                        <!-- Add searchable student dropdown with live search -->
                                        <div class="student-search-container">
                                            <input type="text" class="student-search-input" id="studentSearch" 
                                                   placeholder="Search student by name or ID...">
                                            <div class="student-dropdown-list" id="studentDropdown">
                                                <?php 
                                                // Fetch all students for the dropdown
                                                $students_reset = $conn->query("SELECT id, idnumber, first, last, email FROM Students WHERE status = TRUE ORDER BY last, first ASC");
                                                while ($student = $students_reset->fetch_assoc()): 
                                                ?>
                                                    <div class="student-dropdown-item" data-id="<?php echo $student['id']; ?>" 
                                                         data-name="<?php echo htmlspecialchars($student['last'] . ', ' . $student['first']); ?>">
                                                        <strong><?php echo htmlspecialchars($student['last'] . ', ' . $student['first']); ?></strong><br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($student['idnumber']); ?></small>
                                                    </div>
                                                <?php endwhile; ?>
                                            </div>
                                            <input type="hidden" name="student_id" id="studentIdInput" required>
                                            <small class="text-danger" id="studentError"></small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Program <span class="required-indicator">*</span></label>
                                        <select name="program" class="form-select" required>
                                            <option value="">-- Select Program --</option>
                                            <?php 
                                            // Fetch programs again
                                            $programs_reset = $conn->query("SELECT code, title FROM Programs WHERE status = TRUE ORDER BY code ASC");
                                            while ($prog = $programs_reset->fetch_assoc()): 
                                            ?>
                                                <option value="<?php echo htmlspecialchars($prog['code']); ?>">
                                                    <?php echo htmlspecialchars($prog['code'] . ' - ' . $prog['title']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Year <span class="required-indicator">*</span></label>
                                        <select name="year" class="form-select" required>
                                            <option value="">-- Select Year --</option>
                                            <option value="1">1st Year</option>
                                            <option value="2">2nd Year</option>
                                            <option value="3">3rd Year</option>
                                            <option value="4">4th Year</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Blocking <span class="required-indicator">*</span></label>
                                        <select name="blocking" class="form-select" required>
                                            <option value="">-- Select Blocking --</option>
                                            <option value="A">A</option>
                                            <option value="B">B</option>
                                            <option value="C">C</option>
                                            <option value="D">D</option>
                                            <option value="E">E</option>
                                            <option value="F">F</option>
                                            <option value="G">G</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex gap-2 mt-4">
                                <a href="admissions.php" class="btn btn-secondary">
                                    <i class="bi bi-arrow-left"></i> Back to Admissions
                                </a>
                                <button type="submit" class="btn btn-submit flex-grow-1">
                                    <i class="bi bi-check-circle"></i> Create Admission
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../components/layout.js"></script>
    <script>
        const studentSearch = document.getElementById('studentSearch');
        const studentDropdown = document.getElementById('studentDropdown');
        const studentIdInput = document.getElementById('studentIdInput');
        const studentItems = document.querySelectorAll('.student-dropdown-item');
        let highlightedIndex = -1;

        // Show dropdown when clicking on search input
        studentSearch.addEventListener('focus', () => {
            studentDropdown.classList.add('show');
        });

        // Filter students as user types
        studentSearch.addEventListener('input', (e) => {
            const searchTerm = e.target.value.toLowerCase();
            highlightedIndex = -1;

            studentItems.forEach((item) => {
                const name = item.getAttribute('data-name').toLowerCase();
                const idnumber = item.textContent.toLowerCase();

                if (name.includes(searchTerm) || idnumber.includes(searchTerm) || searchTerm === '') {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });

            studentDropdown.classList.add('show');
        });

        // Click on student to select
        studentItems.forEach((item) => {
            item.addEventListener('click', () => {
                studentIdInput.value = item.getAttribute('data-id');
                studentSearch.value = item.getAttribute('data-name');
                studentDropdown.classList.remove('show');
                studentSearch.focus();
            });
        });

        // Keyboard navigation
        studentSearch.addEventListener('keydown', (e) => {
            const visibleItems = Array.from(studentItems).filter(item => item.style.display !== 'none');

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                highlightedIndex = Math.min(highlightedIndex + 1, visibleItems.length - 1);
                updateHighlight(visibleItems);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                highlightedIndex = Math.max(highlightedIndex - 1, -1);
                updateHighlight(visibleItems);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (highlightedIndex >= 0 && highlightedIndex < visibleItems.length) {
                    visibleItems[highlightedIndex].click();
                }
            } else if (e.key === 'Escape') {
                studentDropdown.classList.remove('show');
            }
        });

        function updateHighlight(visibleItems) {
            visibleItems.forEach((item, index) => {
                item.classList.toggle('highlighted', index === highlightedIndex);
            });
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.student-search-container')) {
                studentDropdown.classList.remove('show');
            }
        });

        // Form validation for student selection
        const form = document.querySelector('form');
        form.addEventListener('submit', (e) => {
            if (!studentIdInput.value) {
                e.preventDefault();
                document.getElementById('studentError').textContent = 'Please select a student';
            }
        });
    </script>
</body>
</html>
