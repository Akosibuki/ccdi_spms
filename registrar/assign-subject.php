<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teacher_id = trim($_POST['teacher_id'] ?? '');
    $course_id = trim($_POST['course_id'] ?? '');
    $program_code = trim($_POST['program_code'] ?? '');
    $semester = trim($_POST['semester'] ?? '1st');
    $academic_year = trim($_POST['academic_year'] ?? '');
    $block = trim($_POST['block'] ?? '');

    if (empty($teacher_id) || empty($course_id) || empty($program_code)) {
        $error = 'Please select teacher, subject, and program';
    } elseif (empty($academic_year)) {
        $error = 'Please enter academic year';
    } else {
        $teacher_id = intval($teacher_id);
        $course_id = intval($course_id);

        // Check if assignment already exists
        $stmt = $conn->prepare("SELECT * FROM Course_Teachers WHERE course_id = ? AND teacher_id = ? AND semester = ? AND academic_year = ?");
        if (!$stmt) {
            $error = 'Database error: ' . $conn->error;
        } else {
            $stmt->bind_param("iiss", $course_id, $teacher_id, $semester, $academic_year);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $error = 'This subject is already assigned to this teacher for this semester and academic year';
            } else {
                // Get units from course
                $course_stmt = $conn->prepare("SELECT units FROM Courses WHERE id = ?");
                if (!$course_stmt) {
                    $error = 'Database error: ' . $conn->error;
                } else {
                    $course_stmt->bind_param("i", $course_id);
                    $course_stmt->execute();
                    $course_result = $course_stmt->get_result();
                    if ($course_result->num_rows === 0) {
                        $error = 'Course not found';
                    } else {
                        $course_row = $course_result->fetch_assoc();
                        $units = intval($course_row['units']);

                        $insert_stmt = $conn->prepare("INSERT INTO Course_Teachers (course_id, teacher_id, semester, academic_year, units, program, block) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        if (!$insert_stmt) {
                            $error = 'Database error: ' . $conn->error;
                        } else {
                            $insert_stmt->bind_param("iissiis", $course_id, $teacher_id, $semester, $academic_year, $units, $program_code, $block);
                            
                            if ($insert_stmt->execute()) {
                                $message = 'Subject assigned to teacher successfully! The teacher can now enroll students in this subject.';
                            } else {
                                $error = 'Error assigning subject: ' . $conn->error;
                            }
                        }
                    }
                }
            }
        }
    }
}

$teachers_result = $conn->query("SELECT t.id, e.first, e.last, e.idnumber FROM Teachers t JOIN Employee e ON t.employee_id = e.id WHERE e.status = TRUE ORDER BY e.last, e.first");
$programs_result = $conn->query("SELECT * FROM Programs WHERE status = TRUE ORDER BY code ASC");
$courses_result = $conn->query("SELECT * FROM Courses WHERE status = TRUE ORDER BY code ASC");

if (!$teachers_result || !$programs_result || !$courses_result) {
    $error = 'Database error loading data: ' . $conn->error;
}

$assigned_query = "SELECT 
    ct.course_id,
    ct.teacher_id,
    c.code as course_code,
    c.title as course_title,
    c.units as course_units,
    e.first,
    e.last,
    e.idnumber as emp_id,
    ct.semester,
    ct.academic_year,
    ct.program,
    ct.block,
    p.title as program_title
FROM Course_Teachers ct
JOIN Courses c ON ct.course_id = c.id
JOIN Teachers t ON ct.teacher_id = t.id
JOIN Employee e ON t.employee_id = e.id
LEFT JOIN Programs p ON ct.program = p.code
ORDER BY e.last, e.first, c.code";

$assignments = $conn->query($assigned_query);
if (!$assignments) {
    $error = 'Database error loading assignments: ' . $conn->error;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Subject to Teacher - CCDI SPMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../components/layout.css">
    <style>
        /* Modern UI/UX Enhancements */
        :root {
            --primary: #2563eb;
            --primary-light: #3b82f6;
            --secondary: #64748b;
            --success: #10b981;
            --border-color: #e2e8f0;
            --bg-light: #f8fafc;
            --text-dark: #1e293b;
        }

        body {
            background-color: var(--bg-light);
        }

        .page-header {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid var(--border-color);
        }

        .page-header h1 {
            color: var(--text-dark);
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .card {
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            border-radius: 0.75rem;
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            border-bottom: none;
            border-radius: 0.75rem 0.75rem 0 0;
            padding: 1.25rem;
            color: white;
        }

        .card-header h5 {
            margin: 0;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: white;
        }

        .form-label {
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .form-control, .form-select {
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            padding: 0.65rem 0.875rem;
            font-size: 0.95rem;
            transition: all 0.2s;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            border: none;
            border-radius: 0.5rem;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            transition: all 0.2s;
        }

        .btn-primary:hover {
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
            transform: translateY(-1px);
        }

        .alert {
            border: none;
            border-radius: 0.75rem;
            padding: 1rem 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .alert-success {
            background-color: #ecfdf5;
            color: #065f46;
            border-left: 4px solid var(--success);
        }

        .alert-danger {
            background-color: #fef2f2;
            color: #7f1d1d;
            border-left: 4px solid #ef4444;
        }

        .table {
            font-size: 0.95rem;
        }

        .table thead th {
            background-color: var(--bg-light);
            color: var(--text-dark);
            font-weight: 600;
            border-bottom: 2px solid var(--border-color);
            padding: 1rem 0.875rem;
        }

        .table tbody td {
            padding: 0.875rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background-color: var(--bg-light);
        }

        .badge {
            padding: 0.35rem 0.6rem;
            border-radius: 0.375rem;
            font-weight: 600;
            font-size: 0.8rem;
        }

        .course-info {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .course-code {
            font-weight: 700;
            color: var(--primary);
        }

        .course-title {
            color: var(--secondary);
            font-size: 0.9rem;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .info-item {
            background-color: var(--bg-light);
            padding: 0.5rem 0.75rem;
            border-radius: 0.375rem;
            font-size: 0.85rem;
        }

        .info-item-label {
            color: var(--secondary);
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
        }

        .info-item-value {
            color: var(--text-dark);
            font-weight: 600;
            margin-top: 0.25rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--secondary);
        }

        .empty-state i {
            font-size: 2.5rem;
            margin-bottom: 0.75rem;
            opacity: 0.5;
        }

        .form-section {
            margin-bottom: 1.5rem;
        }

        .form-section-title {
            font-size: 0.85rem;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--secondary);
            margin-bottom: 0.75rem;
            letter-spacing: 0.5px;
        }

        .form-row-custom {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }

        @media (max-width: 768px) {
            .form-row-custom {
                grid-template-columns: 1fr;
            }
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .btn-sm {
            padding: 0.4rem 0.7rem;
            font-size: 0.85rem;
            border-radius: 0.375rem;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
        }

        .btn-edit {
            background-color: #3b82f6;
            color: white;
        }

        .btn-edit:hover {
            background-color: #2563eb;
            transform: scale(1.05);
        }

        .btn-delete {
            background-color: #ef4444;
            color: white;
        }

        .btn-delete:hover {
            background-color: #dc2626;
            transform: scale(1.05);
        }

        .modal-content {
            border: 1px solid var(--border-color);
            border-radius: 0.75rem;
            box-shadow: 0 20px 25px rgba(0, 0, 0, 0.15);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            border-bottom: none;
            border-radius: 0.75rem 0.75rem 0 0;
            padding: 1.5rem;
            color: white;
        }

        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }

        .modal-title {
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: white;
        }

        .modal-body {
            padding: 1.75rem;
        }

        .modal-footer {
            background-color: var(--bg-light);
            border-top: 1px solid var(--border-color);
            padding: 1.25rem;
            border-radius: 0 0 0.75rem 0.75rem;
        }

        .assignment-info {
            background-color: var(--bg-light);
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--primary);
        }

        .assignment-info-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            font-size: 0.95rem;
        }

        .assignment-info-label {
            color: var(--secondary);
            font-weight: 600;
        }

        .assignment-info-value {
            color: var(--text-dark);
            font-weight: 700;
        }
    </style>
</head>
<body>
    <?php
    $user_name = $_SESSION['name'] ?? 'User';
    $logout_url = '../api/logout.php';
    include '../components/navbar.php';
    include '../components/sidebar-registrar.php';
    ?>

    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <div class="page-header">
                <h1><i class="bi bi-person-check"></i> Assign Subject to Teacher</h1>
                <p class="text-muted mb-0">Manage teacher subject assignments with semester and academic year tracking</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill"></i>
                    <span><?php echo htmlspecialchars($message); ?></span>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-lg-5">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="bi bi-plus-circle"></i> Assign Subject</h5>
                        </div>
                        <div class="card-body p-4">
                            <form method="POST">
                                <div class="form-section">
                                    <div class="form-section-title">Selection</div>
                                    <div class="mb-3">
                                        <label class="form-label">Select Program *</label>
                                        <select class="form-select" name="program_code" id="programSelect" required>
                                            <option value="">-- Choose Program --</option>
                                            <?php 
                                            if ($programs_result && $programs_result->num_rows > 0) {
                                                $programs_result->data_seek(0);
                                                while ($program = $programs_result->fetch_assoc()): 
                                            ?>
                                                <option value="<?php echo htmlspecialchars($program['code']); ?>">
                                                    <?php echo htmlspecialchars($program['code'] . ' - ' . $program['title']); ?>
                                                </option>
                                            <?php 
                                                endwhile;
                                            }
                                            ?>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Select Teacher *</label>
                                        <select class="form-select" name="teacher_id" required>
                                            <option value="">-- Choose Teacher --</option>
                                            <?php 
                                            if ($teachers_result && $teachers_result->num_rows > 0) {
                                                $teachers_result->data_seek(0);
                                                while ($teacher = $teachers_result->fetch_assoc()): 
                                            ?>
                                                <option value="<?php echo htmlspecialchars($teacher['id']); ?>">
                                                    <?php echo htmlspecialchars($teacher['last'] . ', ' . $teacher['first'] . ' (' . $teacher['idnumber'] . ')'); ?>
                                                </option>
                                            <?php 
                                                endwhile;
                                            }
                                            ?>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Select Subject *</label>
                                        <select class="form-select" name="course_id" required>
                                            <option value="">-- Choose Subject --</option>
                                            <?php 
                                            if ($courses_result && $courses_result->num_rows > 0) {
                                                $courses_result->data_seek(0);
                                                while ($course = $courses_result->fetch_assoc()): 
                                            ?>
                                                <option value="<?php echo htmlspecialchars($course['id']); ?>">
                                                    <?php echo htmlspecialchars($course['code'] . ' - ' . $course['title'] . ' (' . $course['units'] . ' units)'); ?>
                                                </option>
                                            <?php 
                                                endwhile;
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <div class="form-section-title">Schedule Information</div>
                                    <div class="form-row-custom">
                                        <div>
                                            <label class="form-label">Semester *</label>
                                            <select class="form-select" name="semester" required>
                                                <option value="1st" selected>1st Semester</option>
                                                <option value="2nd">2nd Semester</option>
                                                <option value="summer">Summer</option>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="form-label">Academic Year *</label>
                                            <input type="text" class="form-control" name="academic_year" placeholder="e.g., 2024-2025" required>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Block (Optional)</label>
                                        <input type="text" class="form-control" name="block" placeholder="e.g., Block A, A1, etc.">
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-primary w-100 py-2">
                                    <i class="bi bi-check-circle"></i> Assign Subject
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="bi bi-list-check"></i> Teacher Subject Assignments</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Teacher</th>
                                            <th>Subject</th>
                                            <th>Program & Details</th>
                                            <th style="width: 150px;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($assignments && $assignments->num_rows > 0): ?>
                                            <?php while ($assignment = $assignments->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($assignment['last'] . ', ' . $assignment['first']); ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($assignment['emp_id']); ?></small>
                                                    </td>
                                                    <td>
                                                        <div class="course-info">
                                                            <span class="course-code"><?php echo htmlspecialchars($assignment['course_code']); ?></span>
                                                            <span class="course-title"><?php echo htmlspecialchars($assignment['course_title']); ?></span>
                                                            <div class="info-grid">
                                                                <div class="info-item">
                                                                    <div class="info-item-label">Units</div>
                                                                    <div class="info-item-value"><?php echo htmlspecialchars($assignment['course_units']); ?></div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="info-grid">
                                                            <div class="info-item">
                                                                <div class="info-item-label">Program</div>
                                                                <div class="info-item-value"><?php echo htmlspecialchars($assignment['program'] ?? 'N/A'); ?></div>
                                                            </div>
                                                            <div class="info-item">
                                                                <div class="info-item-label">Semester</div>
                                                                <div class="info-item-value"><?php echo htmlspecialchars($assignment['semester']); ?></div>
                                                            </div>
                                                            <div class="info-item">
                                                                <div class="info-item-label">Academic Year</div>
                                                                <div class="info-item-value"><?php echo htmlspecialchars($assignment['academic_year'] ?? 'N/A'); ?></div>
                                                            </div>
                                                            <?php if (!empty($assignment['block'])): ?>
                                                            <div class="info-item">
                                                                <div class="info-item-label">Block</div>
                                                                <div class="info-item-value"><?php echo htmlspecialchars($assignment['block']); ?></div>
                                                            </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="action-buttons">
                                                            <button type="button" class="btn btn-sm btn-edit" 
                                                                onclick="openEditModal(<?php echo intval($assignment['course_id']); ?>, <?php echo intval($assignment['teacher_id']); ?>, '<?php echo htmlspecialchars($assignment['semester']); ?>', '<?php echo htmlspecialchars($assignment['academic_year']); ?>')">
                                                                <i class="bi bi-pencil"></i> Edit
                                                            </button>
                                                            <button type="button" class="btn btn-sm btn-delete" 
                                                                onclick="if(confirm('Delete this assignment?')) deleteAssignment(<?php echo intval($assignment['course_id']); ?>, <?php echo intval($assignment['teacher_id']); ?>, '<?php echo htmlspecialchars($assignment['semester']); ?>', '<?php echo htmlspecialchars($assignment['academic_year']); ?>')">
                                                                <i class="bi bi-trash"></i> Delete
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4">
                                                    <div class="empty-state">
                                                        <i class="bi bi-inbox"></i>
                                                        <p class="mb-0">No assignments yet</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Edit Assignment Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-pencil-square"></i> Manage Assignment
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="assignment-info" id="assignmentInfo">
                        <!-- Assignment details will be populated here -->
                    </div>

                    <form id="editForm">
                        <input type="hidden" id="editCourseId">
                        <input type="hidden" id="editTeacherId">
                        <input type="hidden" id="editSemester">
                        <input type="hidden" id="editAcademicYear">

                        <div class="mb-3">
                            <label for="editProgram" class="form-label">Program *</label>
                            <select class="form-select" id="editProgram" required>
                                <option value="">-- Select Program --</option>
                                <?php 
                                if ($programs_result) {
                                    $programs_result->data_seek(0);
                                    while ($program = $programs_result->fetch_assoc()): 
                                    ?>
                                        <option value="<?php echo htmlspecialchars($program['code']); ?>">
                                            <?php echo htmlspecialchars($program['code'] . ' - ' . $program['title']); ?>
                                        </option>
                                    <?php 
                                    endwhile;
                                }
                                ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="editBlock" class="form-label">Block (Optional)</label>
                            <input type="text" class="form-control" id="editBlock" placeholder="e.g., Block A, A1, etc.">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Cancel
                    </button>
                    <button type="button" class="btn btn-primary" onclick="saveAssignment()">
                        <i class="bi bi-check-circle"></i> Save Changes
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../components/layout.js"></script>

    <!-- JavaScript functions for modal management -->
    <script>
        const editModal = new bootstrap.Modal(document.getElementById('editModal'));

        function openEditModal(courseId, teacherId, semester, academicYear) {
            // Store the original values
            document.getElementById('editCourseId').value = courseId;
            document.getElementById('editTeacherId').value = teacherId;
            document.getElementById('editSemester').value = semester;
            document.getElementById('editAcademicYear').value = academicYear;

            // Fetch assignment details
            fetch(`../api/manage_assignment.php?action=get&course_id=${courseId}&teacher_id=${teacherId}&semester=${encodeURIComponent(semester)}&academic_year=${encodeURIComponent(academicYear)}`)
                .then(response => {
                    if (!response.ok) throw new Error('Network response was not ok');
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        const assignment = data.data;
                        
                        // Display assignment information
                        document.getElementById('assignmentInfo').innerHTML = `
                            <div class="assignment-info-item">
                                <span class="assignment-info-label">Teacher:</span>
                                <span class="assignment-info-value">${escapeHtml(assignment.last)}, ${escapeHtml(assignment.first)}</span>
                            </div>
                            <div class="assignment-info-item">
                                <span class="assignment-info-label">Subject:</span>
                                <span class="assignment-info-value">${escapeHtml(assignment.course_code)} - ${escapeHtml(assignment.course_title)}</span>
                            </div>
                            <div class="assignment-info-item">
                                <span class="assignment-info-label">Semester:</span>
                                <span class="assignment-info-value">${escapeHtml(assignment.semester)}</span>
                            </div>
                            <div class="assignment-info-item">
                                <span class="assignment-info-label">Academic Year:</span>
                                <span class="assignment-info-value">${escapeHtml(assignment.academic_year)}</span>
                            </div>
                            <div class="assignment-info-item">
                                <span class="assignment-info-label">Units:</span>
                                <span class="assignment-info-value">${escapeHtml(assignment.units)}</span>
                            </div>
                        `;

                        // Populate form fields
                        document.getElementById('editProgram').value = assignment.program || '';
                        document.getElementById('editBlock').value = assignment.block || '';

                        // Show modal
                        editModal.show();
                    } else {
                        alert('Error loading assignment: ' + (data.message || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading assignment. Please try again.');
                });
        }

        function saveAssignment() {
            const courseId = document.getElementById('editCourseId').value;
            const teacherId = document.getElementById('editTeacherId').value;
            const semester = document.getElementById('editSemester').value;
            const academicYear = document.getElementById('editAcademicYear').value;
            const program = document.getElementById('editProgram').value;
            const block = document.getElementById('editBlock').value;

            if (!program) {
                alert('Please select a program');
                return;
            }

            fetch('../api/manage_assignment.php?action=update', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    course_id: parseInt(courseId),
                    teacher_id: parseInt(teacherId),
                    semester: semester,
                    academic_year: academicYear,
                    program: program,
                    block: block
                })
            })
            .then(response => {
                if (!response.ok) throw new Error('Network response was not ok');
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    alert('Assignment updated successfully!');
                    editModal.hide();
                    location.reload();
                } else {
                    alert('Error: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error updating assignment. Please try again.');
            });
        }

        function deleteAssignment(courseId, teacherId, semester, academicYear) {
            fetch(`../api/manage_assignment.php?action=delete&course_id=${courseId}&teacher_id=${teacherId}&semester=${encodeURIComponent(semester)}&academic_year=${encodeURIComponent(academicYear)}`)
                .then(response => {
                    if (!response.ok) throw new Error('Network response was not ok');
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        alert('Assignment deleted successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error deleting assignment. Please try again.');
                });
        }

        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, m => map[m]);
        }
    </script>
</body>
</html>
