<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireFaculty();

$current_page = 'manage-subjects';
$page_title = 'Subject Details';

$teacher_id = $_SESSION['teacher_id'];
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
$message = '';
$error = '';

// Verify teacher has access to this course
$verify_stmt = $conn->prepare("SELECT c.id, c.code, c.title, c.units FROM Courses c 
    JOIN Course_Teachers ct ON c.id = ct.course_id 
    WHERE c.id = ? AND ct.teacher_id = ?");
$verify_stmt->bind_param("ii", $course_id, $teacher_id);
$verify_stmt->execute();
$course_check = $verify_stmt->get_result();

if ($course_check->num_rows === 0) {
    header('Location: manage-subjects.php');
    exit();
}

$course = $course_check->fetch_assoc();

// Handle adding students
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'add_students') {
        $student_ids = isset($_POST['student_ids']) ? json_decode($_POST['student_ids'], true) : [];
        
        if (empty($student_ids)) {
            $error = 'Please select at least one student';
        } else {
            $added_count = 0;
            $duplicate_count = 0;
            $error_count = 0;

            foreach ($student_ids as $student_id) {
                $student_id = (int)$student_id;
                
                // Get admission record for this student
                $admission_stmt = $conn->prepare("SELECT id FROM Admissions WHERE student_id = ? LIMIT 1");
                $admission_stmt->bind_param("i", $student_id);
                $admission_stmt->execute();
                $admission_result = $admission_stmt->get_result();

                if ($admission_result->num_rows === 0) {
                    $error_count++;
                    continue;
                }

                $admission = $admission_result->fetch_assoc();
                $admission_id = $admission['id'];

                // Check if already enrolled
                $check_stmt = $conn->prepare("SELECT id FROM AdmissionSubjects 
                    WHERE admissions_id = ? AND course_id = ? AND teacher_id = ?");
                $check_stmt->bind_param("iii", $admission_id, $course_id, $teacher_id);
                $check_stmt->execute();

                if ($check_stmt->get_result()->num_rows > 0) {
                    $duplicate_count++;
                    continue;
                }

                // Add enrollment
                $insert_stmt = $conn->prepare("INSERT INTO AdmissionSubjects 
                    (admissions_id, course_id, teacher_id) VALUES (?, ?, ?)");
                $insert_stmt->bind_param("iii", $admission_id, $course_id, $teacher_id);

                if ($insert_stmt->execute()) {
                    $added_count++;
                }
            }

            if ($added_count > 0) {
                $message = "Successfully added $added_count student(s) to the subject.";
                if ($duplicate_count > 0) {
                    $message .= " ($duplicate_count already enrolled)";
                }
            } elseif ($duplicate_count > 0) {
                $error = "All selected students are already enrolled in this subject.";
            } else {
                $error = "Error adding students. Please try again.";
            }
        }
    }
}

// Get enrolled students for this course
$enrolled_query = "SELECT DISTINCT
    s.id,
    s.idnumber,
    s.first,
    s.last,
    a.academic_year,
    a.semester,
    asub.id as enrollment_id
FROM AdmissionSubjects asub
JOIN Admissions a ON asub.admissions_id = a.id
JOIN Students s ON a.student_id = s.id
WHERE asub.course_id = ? AND asub.teacher_id = ?
ORDER BY s.last ASC, s.first ASC";

$stmt = $conn->prepare($enrolled_query);
$stmt->bind_param("ii", $course_id, $teacher_id);
$stmt->execute();
$enrolled_students = $stmt->get_result();

// Get all available students for enrollment
$available_query = "SELECT DISTINCT
    s.id,
    s.idnumber,
    s.first,
    s.last
FROM Students s
WHERE s.status = TRUE 
AND s.id NOT IN (
    SELECT a.student_id FROM Admissions a
    JOIN AdmissionSubjects asub ON a.id = asub.admissions_id
    WHERE asub.course_id = ? AND asub.teacher_id = ?
)
ORDER BY s.last ASC, s.first ASC";

$available_stmt = $conn->prepare($available_query);
$available_stmt->bind_param("ii", $course_id, $teacher_id);
$available_stmt->execute();
$available_students = $available_stmt->get_result();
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
        .course-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
        }

        .course-code {
            font-size: 0.875rem;
            opacity: 0.9;
            letter-spacing: 0.5px;
        }

        .course-title {
            font-size: 2rem;
            font-weight: 700;
            margin: 0.5rem 0;
        }

        .course-meta {
            display: flex;
            gap: 2rem;
            margin-top: 1rem;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .meta-value {
            font-size: 1.25rem;
            font-weight: 600;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .section-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #2c3e50;
        }

        .btn-add-students {
            background-color: #667eea;
            border: none;
            color: white;
        }

        .btn-add-students:hover {
            background-color: #5568d3;
            color: white;
        }

        .student-table {
            font-size: 0.95rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
        }

        .empty-state i {
            font-size: 3rem;
            color: #dee2e6;
            margin-bottom: 1rem;
        }

        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }

        .search-input {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
        }

        .search-input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.1);
        }

        .student-checkbox-item {
            padding: 0.75rem;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            cursor: pointer;
        }

        .student-checkbox-item:hover {
            background-color: #f8f9fa;
        }

        .student-list-container {
            max-height: 400px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <?php
    $user_name = $_SESSION['name'];
    $logout_url = '../api/logout.php';
    include '../components/navbar.php';
    include '../components/sidebar-faculty.php';
    ?>

    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <!-- Back Button -->
            <a href="manage-subjects.php" class="btn btn-light mb-3">
                <i class="bi bi-arrow-left"></i> Back to Subjects
            </a>

            <!-- Course Header -->
            <div class="course-header">
                <div class="course-code"><?php echo htmlspecialchars($course['code']); ?></div>
                <div class="course-title"><?php echo htmlspecialchars($course['title']); ?></div>
                <div class="course-meta">
                    <div class="meta-item">
                        <i class="bi bi-book"></i>
                        <span class="meta-value"><?php echo htmlspecialchars($course['units']); ?></span>
                        <span>Units</span>
                    </div>
                    <div class="meta-item">
                        <i class="bi bi-people"></i>
                        <span class="meta-value"><?php echo $enrolled_students->num_rows; ?></span>
                        <span>Enrolled</span>
                    </div>
                </div>
            </div>

            <!-- Messages -->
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

            <!-- Enrolled Students Section -->
            <div class="card">
                <div class="card-header bg-white border-bottom">
                    <div class="section-header">
                        <h5 class="section-title mb-0"><i class="bi bi-person-check"></i> Enrolled Students</h5>
                        <button class="btn btn-sm btn-add-students" data-bs-toggle="modal" data-bs-target="#addStudentsModal">
                            <i class="bi bi-plus-circle"></i> Add Students
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($enrolled_students->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover student-table mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Student ID</th>
                                        <th>Full Name</th>
                                        <th>Academic Year</th>
                                        <th>Semester</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($student = $enrolled_students->fetch_assoc()): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($student['idnumber']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($student['last'] . ', ' . $student['first']); ?></td>
                                            <td><?php echo htmlspecialchars($student['academic_year'] ?? 'N/A'); ?></td>
                                            <td><span class="badge bg-info"><?php echo htmlspecialchars($student['semester'] ?? 'N/A'); ?></span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <p>No students enrolled in this subject yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Add Students Modal -->
    <div class="modal fade" id="addStudentsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Students to Subject</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="addStudentsForm">
                    <input type="hidden" name="action" value="add_students">
                    <input type="hidden" name="student_ids" id="studentIdsInput" value="">

                    <div class="modal-body">
                        <!-- Search Bar -->
                        <div class="mb-3">
                            <label class="form-label">Search Students</label>
                            <input type="text" class="search-input form-control" id="searchInput" 
                                placeholder="Search by ID, first name, or last name...">
                        </div>

                        <!-- Select All / Deselect All -->
                        <div class="mb-3">
                            <button type="button" class="btn btn-sm btn-outline-primary" id="selectAllBtn">
                                <i class="bi bi-check-all"></i> Select All
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="deselectAllBtn">
                                <i class="bi bi-x-circle"></i> Deselect All
                            </button>
                            <span class="badge bg-primary ms-2">
                                <span id="selectedCount">0</span> selected
                            </span>
                        </div>

                        <!-- Student List -->
                        <div class="student-list-container border rounded">
                            <?php if ($available_students->num_rows > 0): ?>
                                <?php while ($student = $available_students->fetch_assoc()): ?>
                                    <label class="student-checkbox-item">
                                        <input type="checkbox" class="form-check-input student-checkbox" 
                                            value="<?php echo $student['id']; ?>" data-student-name="<?php echo htmlspecialchars($student['last'] . ', ' . $student['first']); ?>">
                                        <div class="flex-grow-1">
                                            <strong><?php echo htmlspecialchars($student['idnumber']); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($student['last'] . ', ' . $student['first']); ?></small>
                                        </div>
                                    </label>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox"></i>
                                    <p>All available students are already enrolled in this subject</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="addStudentsBtn">
                            <i class="bi bi-plus-circle"></i> Add Selected Students
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../components/layout.js"></script>
    <script>
        const searchInput = document.getElementById('searchInput');
        const selectAllBtn = document.getElementById('selectAllBtn');
        const deselectAllBtn = document.getElementById('deselectAllBtn');
        const studentCheckboxes = document.querySelectorAll('.student-checkbox');
        const selectedCountSpan = document.getElementById('selectedCount');
        const studentIdsInput = document.getElementById('studentIdsInput');
        const addStudentsForm = document.getElementById('addStudentsForm');
        const addStudentsBtn = document.getElementById('addStudentsBtn');

        // Search functionality
        searchInput.addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const items = document.querySelectorAll('.student-checkbox-item');
            
            items.forEach(item => {
                const text = item.textContent.toLowerCase();
                item.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

        // Select All
        selectAllBtn.addEventListener('click', function() {
            document.querySelectorAll('.student-checkbox-item:not([style*="display: none"]) .student-checkbox').forEach(checkbox => {
                checkbox.checked = true;
            });
            updateSelectedCount();
        });

        // Deselect All
        deselectAllBtn.addEventListener('click', function() {
            studentCheckboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
            updateSelectedCount();
        });

        // Update selected count
        studentCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', updateSelectedCount);
        });

        function updateSelectedCount() {
            const count = document.querySelectorAll('.student-checkbox:checked').length;
            selectedCountSpan.textContent = count;
            addStudentsBtn.disabled = count === 0;
        }

        // Form submission
        addStudentsForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const selected = Array.from(document.querySelectorAll('.student-checkbox:checked'))
                .map(checkbox => checkbox.value);
            
            if (selected.length === 0) {
                alert('Please select at least one student');
                return;
            }
            
            document.getElementById('studentIdsInput').value = JSON.stringify(selected);
            this.submit();
        });

        // Initialize
        updateSelectedCount();
    </script>
</body>
</html>
