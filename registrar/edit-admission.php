<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'admissions';
$message = '';
$error = '';
$admission_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($admission_id === 0) {
    header("Location: admissions.php");
    exit();
}

// Get admission data
$admission_stmt = $conn->prepare("SELECT a.*, s.id as student_id, s.first, s.last, s.idnumber 
                                   FROM Admissions a 
                                   JOIN Students s ON a.student_id = s.id 
                                   WHERE a.id = ?");
$admission_stmt->bind_param("i", $admission_id);
$admission_stmt->execute();
$admission_result = $admission_stmt->get_result();

if ($admission_result->num_rows === 0) {
    header("Location: admissions.php");
    exit();
}

$admission = $admission_result->fetch_assoc();

// Get students
$students = $conn->query("SELECT id, idnumber, first, last, email FROM Students WHERE status = TRUE ORDER BY last, first ASC");

// Get programs
$programs = $conn->query("SELECT code, title FROM Programs WHERE status = TRUE ORDER BY code ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admission_type = isset($_POST['admission_type']) ? trim($_POST['admission_type']) : '';
    $date = isset($_POST['date']) ? trim($_POST['date']) : '';
    $semester = isset($_POST['semester']) ? trim($_POST['semester']) : '';
    $academic_year = isset($_POST['academic_year']) ? trim($_POST['academic_year']) : '';
    $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : '';
    $program = isset($_POST['program']) ? trim($_POST['program']) : '';
    $year = isset($_POST['year']) ? intval($_POST['year']) : '';
    $blocking = isset($_POST['blocking']) ? trim($_POST['blocking']) : '';

    if (empty($admission_type) || empty($date) || empty($semester) || empty($academic_year) || 
        empty($student_id) || empty($program) || empty($year)) {
        $error = 'Please fill in all required fields';
    } else {
        $update_stmt = $conn->prepare("UPDATE Admissions SET admission_type = ?, date = ?, semester = ?, academic_year = ?, 
                                       student_id = ?, program = ?, year = ?, blocking = ? WHERE id = ?");
        $update_stmt->bind_param("ssssissi", $admission_type, $date, $semester, $academic_year, $student_id, $program, $year, $blocking, $admission_id);

        if ($update_stmt->execute()) {
            header("Location: admissions.php?success=updated");
            exit();
        } else {
            $error = 'Error updating admission: ' . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Admission - CCDI SPMS</title>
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
        .student-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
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
                <h1 class="h3 mb-1"><i class="bi bi-pencil-square"></i> Edit Admission</h1>
                <p class="text-muted">Update admission record information</p>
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
                        <div class="student-info">
                            <h5 class="mb-0"><i class="bi bi-person"></i> <?php echo htmlspecialchars($admission['last'] . ', ' . $admission['first']); ?></h5>
                            <small>ID: <?php echo htmlspecialchars($admission['idnumber']); ?></small>
                        </div>

                        <form method="POST" class="needs-validation">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Admission Type <span class="required-indicator">*</span></label>
                                        <select name="admission_type" class="form-select" required>
                                            <option value="new" <?php echo $admission['admission_type'] === 'new' ? 'selected' : ''; ?>>New</option>
                                            <option value="returning" <?php echo $admission['admission_type'] === 'returning' ? 'selected' : ''; ?>>Returning</option>
                                            <option value="transferee" <?php echo $admission['admission_type'] === 'transferee' ? 'selected' : ''; ?>>Transferee</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Date <span class="required-indicator">*</span></label>
                                        <input type="datetime-local" name="date" class="form-control" value="<?php echo htmlspecialchars(str_replace(' ', 'T', $admission['date'])); ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Semester <span class="required-indicator">*</span></label>
                                        <select name="semester" class="form-select" required>
                                            <option value="1st" <?php echo $admission['semester'] === '1st' ? 'selected' : ''; ?>>1st Semester</option>
                                            <option value="2nd" <?php echo $admission['semester'] === '2nd' ? 'selected' : ''; ?>>2nd Semester</option>
                                            <option value="summer" <?php echo $admission['semester'] === 'summer' ? 'selected' : ''; ?>>Summer</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Academic Year <span class="required-indicator">*</span></label>
                                        <input type="text" name="academic_year" class="form-control" placeholder="e.g., 2024-2025" value="<?php echo htmlspecialchars($admission['academic_year']); ?>" required>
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
                                            $programs->data_seek(0);
                                            while ($prog = $programs->fetch_assoc()): 
                                            ?>
                                                <option value="<?php echo htmlspecialchars($prog['code']); ?>" <?php echo $admission['program'] === $prog['code'] ? 'selected' : ''; ?>>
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
                                            <option value="1" <?php echo $admission['year'] == 1 ? 'selected' : ''; ?>>1st Year</option>
                                            <option value="2" <?php echo $admission['year'] == 2 ? 'selected' : ''; ?>>2nd Year</option>
                                            <option value="3" <?php echo $admission['year'] == 3 ? 'selected' : ''; ?>>3rd Year</option>
                                            <option value="4" <?php echo $admission['year'] == 4 ? 'selected' : ''; ?>>4th Year</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Blocking <span class="required-indicator">*</span></label>
                                <select name="blocking" class="form-select" required>
                                    <option value="A" <?php echo $admission['blocking'] === 'A' ? 'selected' : ''; ?>>A</option>
                                    <option value="B" <?php echo $admission['blocking'] === 'B' ? 'selected' : ''; ?>>B</option>
                                    <option value="C" <?php echo $admission['blocking'] === 'C' ? 'selected' : ''; ?>>C</option>
                                    <option value="D" <?php echo $admission['blocking'] === 'D' ? 'selected' : ''; ?>>D</option>
                                    <option value="E" <?php echo $admission['blocking'] === 'E' ? 'selected' : ''; ?>>E</option>
                                    <option value="F" <?php echo $admission['blocking'] === 'F' ? 'selected' : ''; ?>>F</option>
                                    <option value="G" <?php echo $admission['blocking'] === 'G' ? 'selected' : ''; ?>>G</option>
                                </select>
                            </div>

                            <div class="d-flex gap-2 mt-4">
                                <a href="admissions.php" class="btn btn-secondary">
                                    <i class="bi bi-arrow-left"></i> Back to Admissions
                                </a>
                                <button type="submit" class="btn btn-submit flex-grow-1">
                                    <i class="bi bi-check-circle"></i> Update Admission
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
</body>
</html>
