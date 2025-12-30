<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'admission-subjects';
$message = '';
$error = '';

// Fetch all admissions
$admissions_query = "SELECT a.id, s.first, s.last, a.program, p.title as program_title FROM Admissions a
                    JOIN Students s ON a.student_id = s.id
                    JOIN Programs p ON a.program = p.code
                    ORDER BY s.last, s.first";
$admissions_result = $conn->query($admissions_query);

// Fetch all courses
$courses_query = "SELECT id, code, title FROM Courses WHERE status = TRUE ORDER BY code";
$courses_result = $conn->query($courses_query);

// Fetch all rooms
$rooms_query = "SELECT id, name FROM Rooms ORDER BY name";
$rooms_result = $conn->query($rooms_query);

// Fetch all teachers
$teachers_query = "SELECT t.id, e.first, e.last FROM Teachers t
                  JOIN Employee e ON t.employee_id = e.id
                  ORDER BY e.last, e.first";
$teachers_result = $conn->query($teachers_query);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admissions_id = intval($_POST['admissions_id'] ?? 0);
    $course_id = intval($_POST['course_id'] ?? 0);
    $day = trim($_POST['day'] ?? '');
    $time_from = trim($_POST['time_from'] ?? '');
    $time_to = trim($_POST['time_to'] ?? '');
    $room_id = !empty($_POST['room_id']) ? intval($_POST['room_id']) : null;
    $block = trim($_POST['block'] ?? '');
    $teacher_id = intval($_POST['teacher_id'] ?? 0);

    if (empty($admissions_id) || empty($course_id) || empty($teacher_id)) {
        $error = 'Admission, Course, and Teacher are required';
    } else {
        // Check for duplicate entry
        $check_stmt = $conn->prepare("SELECT id FROM AdmissionSubjects 
                                     WHERE admissions_id = ? AND course_id = ? AND teacher_id = ?");
        $check_stmt->bind_param("iii", $admissions_id, $course_id, $teacher_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $error = 'This subject is already assigned to this admission';
        } else {
            $stmt = $conn->prepare("INSERT INTO AdmissionSubjects 
                                   (admissions_id, course_id, day, time_from, time_to, room_id, block, teacher_id, submission_status, approval_status)
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending')");
            $stmt->bind_param("iisssisi", $admissions_id, $course_id, $day, $time_from, $time_to, $room_id, $block, $teacher_id);

            if ($stmt->execute()) {
                $message = 'Subject assigned to admission successfully!';
                $_POST = [];
            } else {
                $error = 'Error assigning subject: ' . $conn->error;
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
    <title>Assign Subject - CCDI SPMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../components/layout.css">
    <style>
        :root {
            --primary: #667eea;
            --primary-light: #764ba2;
            --secondary: #64748b;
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
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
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
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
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
            border-left: 4px solid #10b981;
        }

        .alert-danger {
            background-color: #fef2f2;
            color: #7f1d1d;
            border-left: 4px solid #ef4444;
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
            <div class="page-header">
                <h1><i class="bi bi-plus-circle"></i> Assign Subject to Admission</h1>
                <p class="text-muted mb-0">Create a new subject assignment for an admission record</p>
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
                <div class="col-lg-8 mx-auto">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="bi bi-book-half"></i> Subject Assignment Details</h5>
                        </div>
                        <div class="card-body p-4">
                            <form method="POST">
                                <div class="form-section">
                                    <div class="form-section-title">Basic Information</div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Select Admission *</label>
                                        <select class="form-select" name="admissions_id" required>
                                            <option value="">-- Choose Admission --</option>
                                            <?php 
                                            if ($admissions_result && $admissions_result->num_rows > 0) {
                                                while ($admission = $admissions_result->fetch_assoc()): 
                                            ?>
                                                <option value="<?php echo htmlspecialchars($admission['id']); ?>">
                                                    ADM <?php echo htmlspecialchars($admission['id']); ?> - <?php echo htmlspecialchars($admission['last'] . ', ' . $admission['first']); ?> (<?php echo htmlspecialchars($admission['program']); ?>)
                                                </option>
                                            <?php 
                                                endwhile;
                                            }
                                            ?>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Select Course/Subject *</label>
                                        <select class="form-select" name="course_id" required>
                                            <option value="">-- Choose Course --</option>
                                            <?php 
                                            if ($courses_result && $courses_result->num_rows > 0) {
                                                $courses_result->data_seek(0);
                                                while ($course = $courses_result->fetch_assoc()): 
                                            ?>
                                                <option value="<?php echo htmlspecialchars($course['id']); ?>">
                                                    <?php echo htmlspecialchars($course['code'] . ' - ' . $course['title']); ?>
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
                                                    <?php echo htmlspecialchars($teacher['last'] . ', ' . $teacher['first']); ?>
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
                                            <label class="form-label">Day</label>
                                            <input type="text" class="form-control" name="day" placeholder="e.g., MWF">
                                        </div>

                                        <div>
                                            <label class="form-label">Time From</label>
                                            <input type="time" class="form-control" name="time_from">
                                        </div>

                                        <div>
                                            <label class="form-label">Time To</label>
                                            <input type="time" class="form-control" name="time_to">
                                        </div>
                                    </div>

                                    <div class="form-row-custom">
                                        <div>
                                            <label class="form-label">Room</label>
                                            <select class="form-select" name="room_id">
                                                <option value="">-- No Room --</option>
                                                <?php 
                                                if ($rooms_result && $rooms_result->num_rows > 0) {
                                                    $rooms_result->data_seek(0);
                                                    while ($room = $rooms_result->fetch_assoc()): 
                                                ?>
                                                    <option value="<?php echo htmlspecialchars($room['id']); ?>">
                                                        <?php echo htmlspecialchars($room['name']); ?>
                                                    </option>
                                                <?php 
                                                    endwhile;
                                                }
                                                ?>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="form-label">Block</label>
                                            <input type="text" class="form-control" name="block" placeholder="e.g., A, B, C">
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle"></i> Assign Subject
                                    </button>
                                    <a href="admission-subjects.php" class="btn btn-secondary">
                                        <i class="bi bi-x-circle"></i> Cancel
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../components/layout.js"></script>
</body>
</html>
