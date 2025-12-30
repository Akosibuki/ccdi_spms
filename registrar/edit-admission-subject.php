<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'admission-subjects';
$message = '';
$error = '';

$subject_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($subject_id === 0) {
    header('Location: admission-subjects.php');
    exit;
}

// Fetch the admission subject record
$stmt = $conn->prepare("SELECT * FROM AdmissionSubjects WHERE id = ?");
$stmt->bind_param("i", $subject_id);
$stmt->execute();
$result = $stmt->get_result();
$subject = $result->fetch_assoc();

if (!$subject) {
    header('Location: admission-subjects.php');
    exit;
}

// Fetch all admissions
$admissions_query = "SELECT a.id, s.first, s.last, a.program FROM Admissions a
                    JOIN Students s ON a.student_id = s.id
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
    $day = trim($_POST['day'] ?? '');
    $time_from = trim($_POST['time_from'] ?? '');
    $time_to = trim($_POST['time_to'] ?? '');
    $room_id = !empty($_POST['room_id']) ? intval($_POST['room_id']) : null;
    $block = trim($_POST['block'] ?? '');
    $teacher_id = intval($_POST['teacher_id'] ?? 0);
    $midterm_grade = !empty($_POST['midterm_grade']) ? floatval($_POST['midterm_grade']) : null;
    $final_grade = !empty($_POST['final_grade']) ? floatval($_POST['final_grade']) : null;
    $sem_grade = !empty($_POST['sem_grade']) ? floatval($_POST['sem_grade']) : null;
    $marks = !empty($_POST['marks']) ? floatval($_POST['marks']) : null;
    $approval_status = trim($_POST['approval_status'] ?? 'pending');

    if (empty($teacher_id)) {
        $error = 'Teacher is required';
    } else {
        $update_stmt = $conn->prepare("UPDATE AdmissionSubjects 
                                      SET day = ?, time_from = ?, time_to = ?, room_id = ?, block = ?, teacher_id = ?,
                                          midterm_grade = ?, final_grade = ?, sem_grade = ?, marks = ?, approval_status = ?
                                      WHERE id = ?");
        $update_stmt->bind_param("sssissffffs i", $day, $time_from, $time_to, $room_id, $block, $teacher_id,
                                $midterm_grade, $final_grade, $sem_grade, $marks, $approval_status, $subject_id);

        if ($update_stmt->execute()) {
            $message = 'Subject record updated successfully!';
            // Refresh the subject data
            $stmt = $conn->prepare("SELECT * FROM AdmissionSubjects WHERE id = ?");
            $stmt->bind_param("i", $subject_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $subject = $result->fetch_assoc();
        } else {
            $error = 'Error updating subject: ' . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Admission Subject - CCDI SPMS</title>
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

        .info-card {
            background-color: var(--bg-light);
            border: 1px solid var(--border-color);
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
        }

        .info-card-title {
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--border-color);
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            color: var(--secondary);
            font-weight: 600;
            font-size: 0.9rem;
        }

        .info-value {
            color: var(--text-dark);
            font-weight: 700;
            font-size: 0.9rem;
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
                <h1><i class="bi bi-pencil-square"></i> Edit Admission Subject</h1>
                <p class="text-muted mb-0">Update subject assignment and grades</p>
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
                            <h5><i class="bi bi-book-half"></i> Subject Details</h5>
                        </div>
                        <div class="card-body p-4">
                            <form method="POST">
                                <div class="form-section">
                                    <div class="form-section-title">Schedule Information</div>
                                    
                                    <div class="form-row-custom">
                                        <div>
                                            <label class="form-label">Day</label>
                                            <input type="text" class="form-control" name="day" value="<?php echo htmlspecialchars($subject['day'] ?? ''); ?>" placeholder="e.g., MWF">
                                        </div>

                                        <div>
                                            <label class="form-label">Time From</label>
                                            <input type="time" class="form-control" name="time_from" value="<?php echo htmlspecialchars($subject['time_from'] ?? ''); ?>">
                                        </div>

                                        <div>
                                            <label class="form-label">Time To</label>
                                            <input type="time" class="form-control" name="time_to" value="<?php echo htmlspecialchars($subject['time_to'] ?? ''); ?>">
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
                                                    <option value="<?php echo htmlspecialchars($room['id']); ?>" <?php echo $subject['room_id'] == $room['id'] ? 'selected' : ''; ?>>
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
                                            <input type="text" class="form-control" name="block" value="<?php echo htmlspecialchars($subject['block'] ?? ''); ?>" placeholder="e.g., A, B, C">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <div class="form-section-title">Teacher & Grades</div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Teacher *</label>
                                        <select class="form-select" name="teacher_id" required>
                                            <option value="">-- Choose Teacher --</option>
                                            <?php 
                                            if ($teachers_result && $teachers_result->num_rows > 0) {
                                                $teachers_result->data_seek(0);
                                                while ($teacher = $teachers_result->fetch_assoc()): 
                                            ?>
                                                <option value="<?php echo htmlspecialchars($teacher['id']); ?>" <?php echo $subject['teacher_id'] == $teacher['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($teacher['last'] . ', ' . $teacher['first']); ?>
                                                </option>
                                            <?php 
                                                endwhile;
                                            }
                                            ?>
                                        </select>
                                    </div>

                                    <div class="form-row-custom">
                                        <div>
                                            <label class="form-label">Midterm Grade</label>
                                            <input type="number" step="0.01" class="form-control" name="midterm_grade" value="<?php echo $subject['midterm_grade'] ?? ''; ?>" placeholder="0.00">
                                        </div>

                                        <div>
                                            <label class="form-label">Final Grade</label>
                                            <input type="number" step="0.01" class="form-control" name="final_grade" value="<?php echo $subject['final_grade'] ?? ''; ?>" placeholder="0.00">
                                        </div>

                                        <div>
                                            <label class="form-label">Semester Grade</label>
                                            <input type="number" step="0.01" class="form-control" name="sem_grade" value="<?php echo $subject['sem_grade'] ?? ''; ?>" placeholder="0.00">
                                        </div>
                                    </div>

                                    <div class="form-row-custom">
                                        <div>
                                            <label class="form-label">Marks</label>
                                            <input type="number" step="0.01" class="form-control" name="marks" value="<?php echo $subject['marks'] ?? ''; ?>" placeholder="0.00">
                                        </div>

                                        <div>
                                            <label class="form-label">Approval Status</label>
                                            <select class="form-select" name="approval_status">
                                                <option value="pending" <?php echo $subject['approval_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="approved" <?php echo $subject['approval_status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                                <option value="rejected" <?php echo $subject['approval_status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle"></i> Save Changes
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
