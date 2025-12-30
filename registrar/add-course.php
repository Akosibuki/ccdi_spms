<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'add_course';
$message = '';
$error = '';

// Get program types
$program_types = $conn->query("SELECT * FROM ProgramTypes WHERE status = TRUE ORDER BY programType ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Safe retrieval of POST variables
    $code = isset($_POST['code']) ? trim($_POST['code']) : '';
    $program = isset($_POST['program']) ? trim($_POST['program']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $program_type = isset($_POST['program_type']) ? trim($_POST['program_type']) : '';

    if (empty($code) || empty($program)) {
        $error = 'Please fill in all required fields';
    } else {
        // Check if code already exists
        $stmt = $conn->prepare("SELECT code FROM Programs WHERE code = ?");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = 'Program code already exists';
        } else {
            $program_type = !empty($program_type) ? $program_type : null;

            $stmt = $conn->prepare("INSERT INTO Programs (code, title, description, program_type) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $code, $program, $description, $program_type);

            if ($stmt->execute()) {
                $message = 'Program added successfully!';
                $_POST = []; // Clear form
                header("Location: courses.php");
                exit();
            } else {
                $error = 'Error adding program: ' . $conn->error;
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
<title>Add Program - CCDI SPMS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<link rel="stylesheet" href="../components/layout.css">
<style>
  /* Modern modal styling with glass morphism effects */
  .modal-content {
    border: none;
    border-radius: 12px;
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.12);
  }

  .modal-header {
    border-bottom: 1px solid rgba(0, 0, 0, 0.08);
    padding: 1.5rem;
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-blue-light) 100%);
    border-radius: 12px 12px 0 0;
  }

  .modal-header .modal-title {
    color: white;
    font-weight: 700;
    font-size: 1.25rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
  }

  .modal-header .btn-close {
    filter: brightness(0) invert(1);
    opacity: 0.7;
    transition: opacity 0.3s ease;
  }

  .modal-header .btn-close:hover {
    opacity: 1;
  }

  .modal-body {
    padding: 2rem;
  }

  .form-control {
    border: 1.5px solid #e0e0e0;
    border-radius: 8px;
    padding: 0.75rem 1rem;
    transition: all 0.3s ease;
    font-size: 0.95rem;
    background-color: #fafafa;
  }

  .form-control:focus {
    border-color: var(--primary-blue);
    background-color: white;
    box-shadow: 0 0 0 3px rgba(30, 64, 175, 0.08);
  }

  .form-label {
    font-weight: 600;
    color: var(--gray-700);
    font-size: 0.875rem;
    margin-bottom: 0.5rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }

  .form-group {
    margin-bottom: 1.5rem;
  }

  .modal-footer {
    border-top: 1px solid rgba(0, 0, 0, 0.08);
    padding: 1.5rem;
    background-color: #f8f9fa;
    border-radius: 0 0 12px 12px;
    gap: 1rem;
  }

  .modal-footer .btn {
    font-weight: 600;
    border-radius: 8px;
    padding: 0.75rem 1.5rem;
    transition: all 0.3s ease;
    font-size: 0.9rem;
  }

  .btn-primary {
    background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-blue-light) 100%);
    border: none;
    color: white;
    box-shadow: 0 4px 12px rgba(30, 64, 175, 0.3);
  }

  .btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(30, 64, 175, 0.4);
  }

  .btn-secondary {
    background-color: white;
    border: 1.5px solid #e0e0e0;
    color: var(--gray-700);
  }

  .btn-secondary:hover {
    background-color: #f0f0f0;
    border-color: #d0d0d0;
  }

  .alert {
    border-radius: 10px;
    border: none;
    backdrop-filter: blur(10px);
    animation: slideIn 0.3s ease;
  }

  @keyframes slideIn {
    from {
      opacity: 0;
      transform: translateY(-10px);
    }
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }

  .alert-success {
    background-color: rgba(16, 185, 129, 0.1);
    color: #059669;
    border-left: 4px solid #10b981;
  }

  .alert-danger {
    background-color: rgba(239, 68, 68, 0.1);
    color: #dc2626;
    border-left: 4px solid #ef4444;
  }

  .modal-backdrop {
    background-color: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(2px);
  }

  .required-indicator {
    color: var(--danger);
    margin-left: 0.25rem;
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
        <h1 class="h3 mb-1"><i class="bi bi-plus-circle"></i> Add New Program</h1>
        <p class="text-muted">Create a new academic program with ease</p>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill"></i> <?php echo htmlspecialchars($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-circle-fill"></i> <?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Modal trigger button -->
    <div class="row">
        <div class="col-md-6">
            <button class="btn btn-primary btn-lg w-100" data-bs-toggle="modal" data-bs-target="#addProgramModal">
                <i class="bi bi-plus-circle"></i> Add New Program
            </button>
        </div>
    </div>

    <!-- Modern Modal for adding programs -->
    <div class="modal fade" id="addProgramModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-book"></i> Create New Program
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="programForm">
                    <div class="modal-body">
                        <div class="form-group">
                            <label class="form-label">Program Code <span class="required-indicator">*</span></label>
                            <input type="text" class="form-control" name="code" required placeholder="e.g., BSCS" value="<?php echo isset($_POST['code']) ? htmlspecialchars($_POST['code']) : ''; ?>">
                            <small class="text-muted">Unique identifier for the program</small>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Program Name <span class="required-indicator">*</span></label>
                            <input type="text" class="form-control" name="program" required placeholder="e.g., Bachelor of Science in Computer Science" value="<?php echo isset($_POST['program']) ? htmlspecialchars($_POST['program']) : ''; ?>">
                            <small class="text-muted">Full name of the academic program</small>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Program Type</label>
                            <select class="form-control" name="program_type">
                                <option value="">-- Select Type --</option>
                                <?php 
                                if ($program_types->num_rows > 0) {
                                    $program_types->data_seek(0);
                                    while ($type = $program_types->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $type['id']; ?>" <?php echo (isset($_POST['program_type']) && $_POST['program_type'] == $type['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($type['programType']); ?>
                                    </option>
                                <?php 
                                    endwhile;
                                }
                                ?>
                            </select>
                            <small class="text-muted">Categorize the program type</small>
                        </div>

                        <!-- removed block field from form -->

                        <div class="form-group mb-0">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="4" placeholder="Provide a detailed description of the program..."></textarea>
                            <small class="text-muted">Optional: Add program details and requirements</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a href="courses.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Back to Programs
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle-fill"></i> Create Program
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
  // Auto-open modal on page load
  document.addEventListener('DOMContentLoaded', function() {
    const addProgramModal = new bootstrap.Modal(document.getElementById('addProgramModal'));
    addProgramModal.show();
  });
</script>
</body>
</html>
