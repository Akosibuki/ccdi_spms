<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireFaculty();

$current_page = 'manage-subjects';
$page_title = 'Manage Subjects';

$teacher_id = $_SESSION['teacher_id'];
$message = '';
$error = '';

function getAcademicYear() {
    $currentMonth = date('m');
    $currentYear = date('Y');
    
    // Academic year starts in June (month 06)
    // If current month is June or later, academic year is currentYear - (currentYear+1)
    // If current month is before June, academic year is (currentYear-1) - currentYear
    if ($currentMonth >= 6) {
        return $currentYear . '-' . ($currentYear + 1);
    } else {
        return ($currentYear - 1) . '-' . $currentYear;
    }
}

// Handle adding student to subject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'add_student') {
        $student_id = trim($_POST['student_id'] ?? '');
        $admission_id = trim($_POST['admission_id'] ?? '');
        $course_id = trim($_POST['course_id'] ?? '');
        $room_id = trim($_POST['room_id'] ?? '') ?: null;
        $semester = trim($_POST['semester'] ?? '1st');
        $academic_year = getAcademicYear();

        if (empty($student_id) || empty($course_id) || empty($admission_id)) {
            $error = 'Please select student, admission record, and course';
        } else {
            // Check if student is already enrolled
            $stmt = $conn->prepare("SELECT * FROM AdmissionSubjects WHERE admissions_id = ? AND course_id = ? AND teacher_id = ?");
            $stmt->bind_param("iii", $admission_id, $course_id, $teacher_id);
            $stmt->execute();
            
            if ($stmt->get_result()->num_rows > 0) {
                $error = 'Student is already enrolled in this subject';
            } else {
                $stmt = $conn->prepare("INSERT INTO AdmissionSubjects (admissions_id, course_id, teacher_id, room_id) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("iiii", $admission_id, $course_id, $teacher_id, $room_id);
                
                if ($stmt->execute()) {
                    $update_stmt = $conn->prepare("UPDATE Admissions SET semester = ?, academic_year = ? WHERE id = ?");
                    $update_stmt->bind_param("ssi", $semester, $academic_year, $admission_id);
                    $update_stmt->execute();
                    
                    $message = 'Student enrolled in subject successfully! (Semester: ' . htmlspecialchars($semester) . ', Academic Year: ' . htmlspecialchars($academic_year) . ')';
                } else {
                    $error = 'Error enrolling student: ' . $conn->error;
                }
            }
        }
    }
}

// Get subjects assigned to this teacher
$subjects_query = "SELECT DISTINCT c.id, c.code, c.title, c.units
FROM Course_Teachers ct
JOIN Courses c ON ct.course_id = c.id
WHERE ct.teacher_id = ?
ORDER BY c.code ASC";

$stmt = $conn->prepare($subjects_query);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$assigned_subjects = $stmt->get_result();

// Get students enrolled in teacher's subjects
$enrolled_query = "SELECT DISTINCT
    asub.id as enrollment_id,
    s.idnumber as student_id,
    s.first,
    s.last,
    c.code as course_code,
    c.title as course_title,
    a.academic_year,
    a.semester
FROM AdmissionSubjects asub
JOIN Admissions a ON asub.admissions_id = a.id
JOIN Students s ON a.student_id = s.id
JOIN Courses c ON asub.course_id = c.id
WHERE asub.teacher_id = ?
ORDER BY c.code ASC, s.last ASC, s.first ASC";

$stmt = $conn->prepare($enrolled_query);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$enrolled_students = $stmt->get_result();

// Get all available students (for enrollment modal)
$all_students_query = "SELECT DISTINCT a.id as admission_id, s.id as student_id, s.idnumber, s.first, s.last
FROM Admissions a
JOIN Students s ON a.student_id = s.id
WHERE s.status = TRUE
ORDER BY s.last ASC, s.first ASC";

$all_students = $conn->query($all_students_query);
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
        .subject-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .subject-card:hover {
            box-shadow: 0 8px 16px rgba(0,0,0,0.15);
            transform: translateY(-4px);
        }
        
        .subject-card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px 12px 0 0;
            padding: 1.5rem;
        }
        
        .subject-code {
            font-size: 0.875rem;
            font-weight: 600;
            opacity: 0.9;
            letter-spacing: 0.5px;
        }
        
        .subject-title {
            font-size: 1.25rem;
            font-weight: 700;
            margin: 0.5rem 0 0 0;
        }
        
        .subject-card-body {
            padding: 1.5rem;
        }
        
        .subject-stat {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
            gap: 0.75rem;
        }
        
        .subject-stat-label {
            color: #6c757d;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .subject-stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: #667eea;
        }
        
        .subject-stat-unit {
            color: #6c757d;
            font-size: 0.875rem;
            margin-left: 0.25rem;
        }
        
        .card-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e9ecef;
        }
        
        .btn-view {
            flex: 1;
            background-color: #667eea;
            border: none;
            color: white;
        }
        
        .btn-view:hover {
            background-color: #5568d3;
            color: white;
        }
        
        .enrolled-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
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

        .empty-state p {
            color: #6c757d;
            font-size: 1rem;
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
            <div class="mb-4">
                <h1 class="h3 mb-1"><i class="bi bi-book-half"></i> Manage Subjects</h1>
                <p class="text-muted">View and manage your subjects and enrolled students</p>
            </div>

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

            <!-- Convert subjects to card layout -->
            <div class="row g-4">
                <?php if ($assigned_subjects->num_rows > 0): ?>
                    <?php 
                    while ($subject = $assigned_subjects->fetch_assoc()):
                        // Count students for this subject
                        $count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM AdmissionSubjects WHERE course_id = ? AND teacher_id = ?");
                        $count_stmt->bind_param("ii", $subject['id'], $teacher_id);
                        $count_stmt->execute();
                        $count_result = $count_stmt->get_result()->fetch_assoc();
                    ?>
                        <div class="col-lg-4 col-md-6">
                            <div class="card subject-card">
                                <div class="subject-card-header">
                                    <div class="subject-code"><?php echo htmlspecialchars($subject['code']); ?></div>
                                    <div class="subject-title"><?php echo htmlspecialchars($subject['title']); ?></div>
                                </div>
                                <div class="subject-card-body">
                                    <div class="subject-stat">
                                        <i class="bi bi-book text-primary" style="font-size: 1.5rem;"></i>
                                        <div>
                                            <div class="subject-stat-label">Units</div>
                                            <div class="subject-stat-value"><?php echo htmlspecialchars($subject['units']); ?></div>
                                        </div>
                                    </div>
                                    
                                    <div class="subject-stat">
                                        <i class="bi bi-people text-success" style="font-size: 1.5rem;"></i>
                                        <div>
                                            <div class="subject-stat-label">Enrolled Students</div>
                                            <div class="subject-stat-value"><?php echo $count_result['count']; ?></div>
                                        </div>
                                    </div>

                                    <div class="card-actions">
                                        <a href="subject-details.php?course_id=<?php echo $subject['id']; ?>" class="btn btn-view btn-sm">
                                            <i class="bi bi-eye"></i> View Details
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="card">
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <p>No subjects assigned yet</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Enrolled Students -->
            <div class="card mt-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-people"></i> Enrolled Students</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Student ID</th>
                                    <th>Name</th>
                                    <th>Subject</th>
                                    <th>Academic Year</th>
                                    <th>Semester</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($enrolled_students->num_rows > 0): ?>
                                    <?php while ($student = $enrolled_students->fetch_assoc()): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($student['student_id']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($student['last'] . ', ' . $student['first']); ?></td>
                                            <td><?php echo htmlspecialchars($student['course_code'] . ' - ' . $student['course_title']); ?></td>
                                            <td><?php echo htmlspecialchars($student['academic_year']); ?></td>
                                            <td><?php echo htmlspecialchars($student['semester']); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            <i class="bi bi-inbox"></i> No students enrolled yet
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Enroll Student Modal -->
    <div class="modal fade" id="enrollModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Student to Subject</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_student">
                        <input type="hidden" name="course_id" id="modalCourseId" value="">

                        <div class="mb-3">
                            <label class="form-label">Select Student *</label>
                            <select class="form-control" id="studentSelect" name="student_id" required onchange="updateAdmissionId()">
                                <option value="">-- Choose Student --</option>
                                <?php 
                                if ($all_students->num_rows > 0) {
                                    $all_students->data_seek(0);
                                    while ($student = $all_students->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $student['student_id']; ?>" data-admission="<?php echo $student['admission_id']; ?>">
                                        <?php echo htmlspecialchars($student['idnumber'] . ' - ' . $student['last'] . ', ' . $student['first']); ?>
                                    </option>
                                <?php 
                                    endwhile;
                                }
                                ?>
                            </select>
                        </div>

                        <input type="hidden" name="admission_id" id="modalAdmissionId" value="">

                        <!-- Added semester selector -->
                        <div class="mb-3">
                            <label class="form-label">Select Semester *</label>
                            <select class="form-control" name="semester" required>
                                <option value="">-- Choose Semester --</option>
                                <option value="1st">1st Semester</option>
                                <option value="2nd">2nd Semester</option>
                                <option value="Summer">Summer</option>
                            </select>
                        </div>

                        <!-- Display academic year automatically calculated -->
                        <div class="mb-3">
                            <label class="form-label">Academic Year (Auto)</label>
                            <input type="text" class="form-control" id="academicYearDisplay" disabled>
                            <small class="text-muted">This will be automatically calculated based on current date</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Room (Optional)</label>
                            <select class="form-control" name="room_id">
                                <option value="">-- No Room --</option>
                                <?php 
                                $rooms = $conn->query("SELECT * FROM Rooms ORDER BY name ASC");
                                while ($room = $rooms->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $room['id']; ?>">
                                        <?php echo htmlspecialchars($room['name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Enroll Student
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../components/layout.js"></script>
    <script>
        function getAcademicYear() {
            const currentDate = new Date();
            const currentMonth = currentDate.getMonth() + 1; // getMonth() returns 0-11
            const currentYear = currentDate.getFullYear();
            
            // Academic year starts in June (month 06)
            if (currentMonth >= 6) {
                return currentYear + '-' + (currentYear + 1);
            } else {
                return (currentYear - 1) + '-' + currentYear;
            }
        }

        function setCourseId(courseId, courseTitle) {
            document.getElementById('modalCourseId').value = courseId;
            document.getElementById('academicYearDisplay').value = getAcademicYear();
        }

        function updateAdmissionId() {
            const select = document.getElementById('studentSelect');
            const admission_id = select.options[select.selectedIndex].getAttribute('data-admission');
            document.getElementById('modalAdmissionId').value = admission_id;
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('academicYearDisplay').value = getAcademicYear();
        });
    </script>
</body>
</html>
