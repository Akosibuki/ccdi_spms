<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireStudent();

$student_id = $_SESSION['student_id'];
$message = '';
$error = '';

// Get current password changed status
$stmt = $conn->prepare("SELECT password_changed FROM UserAccounts WHERE student_id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$password_changed = $user['password_changed'] ?? false;

// Get student info
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

// Handle password and username change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'change_username') {
        $new_username = trim($_POST['new_username'] ?? '');
        $password_for_username = trim($_POST['password_for_username'] ?? '');

        if (empty($new_username) || empty($password_for_username)) {
            $error = 'Username and password are required';
        } elseif (strlen($new_username) < 3) {
            $error = 'Username must be at least 3 characters long';
        } else {
            // Check if username already exists
            $stmt = $conn->prepare("SELECT username FROM UserAccounts WHERE username = ? AND student_id != ?");
            $stmt->bind_param("si", $new_username, $student_id);
            $stmt->execute();
            
            if ($stmt->get_result()->num_rows > 0) {
                $error = 'Username already taken';
            } else {
                // Verify password
                $stmt = $conn->prepare("SELECT password FROM UserAccounts WHERE student_id = ?");
                $stmt->bind_param("i", $student_id);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                
                if (!password_verify($password_for_username, $user['password'])) {
                    $error = 'Password is incorrect';
                } else {
                    // Update username
                    $stmt = $conn->prepare("UPDATE UserAccounts SET username = ? WHERE student_id = ?");
                    $stmt->bind_param("si", $new_username, $student_id);
                    
                    if ($stmt->execute()) {
                        $message = 'Username changed successfully!';
                    } else {
                        $error = 'Error updating username: ' . $conn->error;
                    }
                }
            }
        }
    }
    // Original password change logic
    elseif (isset($_POST['action']) && $_POST['action'] === 'change_password') {
        $current_password = trim($_POST['current_password'] ?? '');
        $new_password = trim($_POST['new_password'] ?? '');
        $confirm_password = trim($_POST['confirm_password'] ?? '');

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'All password fields are required';
        } elseif ($new_password !== $confirm_password) {
            $error = 'New password and confirmation do not match';
        } elseif (strlen($new_password) < 6) {
            $error = 'Password must be at least 6 characters long';
        } else {
            $stmt = $conn->prepare("SELECT password FROM UserAccounts WHERE student_id = ?");
            $stmt->bind_param("i", $student_id);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            
            if (!password_verify($current_password, $user['password'])) {
                $error = 'Current password is incorrect';
            } else {
                $hashed_new_password = password_hash($new_password, PASSWORD_BCRYPT);
                $stmt = $conn->prepare("UPDATE UserAccounts SET password = ?, password_changed = TRUE WHERE student_id = ?");
                $stmt->bind_param("si", $hashed_new_password, $student_id);
                
                if ($stmt->execute()) {
                    $message = 'Password changed successfully!';
                    $_SESSION['password_changed'] = true;
                    header('Location: dashboard.php');
                    exit();
                } else {
                    $error = 'Error updating password: ' . $conn->error;
                }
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
    <title>Manage Account - CCDI SPMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../components/layout.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .container-center {
            max-width: 500px;
            width: 100%;
            padding: 20px;
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }

        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px 15px 0 0;
            border: none;
            padding: 25px;
        }

        .card-header h5 {
            font-size: 1.3rem;
            font-weight: 600;
            margin: 0;
        }

        .card-body {
            padding: 30px;
        }

        .form-label {
            font-weight: 500;
            color: #333;
            margin-bottom: 8px;
        }

        .form-control {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 10px 15px;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .text-muted {
            font-size: 0.85rem;
            margin-top: 5px;
            display: block;
        }

        code {
            background-color: #f5f5f5;
            padding: 4px 8px;
            border-radius: 4px;
            color: #d63384;
            font-size: 0.9rem;
        }

        .alert {
            border-radius: 10px;
            border: none;
            margin-bottom: 20px;
        }

        .alert-warning {
            background-color: #fff3cd;
            color: #856404;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 8px;
            padding: 10px 25px;
            font-weight: 500;
            transition: transform 0.2s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            background: linear-gradient(135deg, #5568d3 0%, #653a91 100%);
        }

        hr {
            margin: 25px 0;
            border-color: #e0e0e0;
        }

        .profile-info {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .profile-info p {
            margin-bottom: 5px;
            font-size: 0.9rem;
        }

        .profile-info strong {
            color: #333;
        }

        /* Added password visibility toggle styling */
        .password-toggle-wrapper {
            position: relative;
        }

        .password-toggle-btn {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #667eea;
            cursor: pointer;
            font-size: 1.1rem;
            padding: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .password-toggle-btn:hover {
            color: #764ba2;
        }

        .form-control-with-toggle {
            padding-right: 40px;
        }

        .nav-tabs {
            border-bottom: 2px solid #e0e0e0;
            margin-bottom: 20px;
        }

        .nav-link {
            color: #667eea;
            border: none;
            font-weight: 500;
        }

        .nav-link.active {
            color: #764ba2;
            border-bottom: 3px solid #667eea;
            background: none;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }
    </style>
</head>
<body>
    <!-- Removed sidebar and navbar, simplified layout -->
    <div class="container-center">
        <div class="card">
            <div class="card-header text-white">
                <h5><i class="bi bi-shield-lock"></i> Manage Account</h5>
            </div>

            <div class="card-body">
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

                <?php if (!$password_changed): ?>
                <div class="alert alert-warning" role="alert">
                    <i class="bi bi-exclamation-triangle"></i>
                    <strong>Welcome!</strong> This is your first login. You must change your password before continuing to use the system.
                </div>
                <?php endif; ?>

                <!-- Profile Overview -->
                <div class="profile-info">
                    <p><strong>Full Name:</strong> <?php echo htmlspecialchars(($student['first'] ?? '') . ' ' . ($student['middle'] ?? '') . ' ' . ($student['last'] ?? '')); ?></p>
                    <p><strong>Student ID:</strong> <?php echo htmlspecialchars($student['idnumber'] ?? 'To be assigned'); ?></p>
                    <p><strong>Account Status:</strong> <span class="badge bg-success">Active</span></p>
                </div>

                <!-- Added tab navigation for username and password change -->
                <ul class="nav-tabs">
                    <li>
                        <button class="nav-link active" type="button" onclick="switchTab('change-password')">
                            <i class="bi bi-key"></i> Change Password
                        </button>
                    </li>
                    <li>
                        <button class="nav-link" type="button" onclick="switchTab('change-username')">
                            <i class="bi bi-person"></i> Change Username
                        </button>
                    </li>
                </ul>

                <!-- Password Change Form -->
                <div id="change-password" class="tab-content active">
                    <form method="POST">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="mb-3">
                            <label class="form-label">Current Password *</label>
                            <div class="password-toggle-wrapper">
                                <input type="password" class="form-control form-control-with-toggle" id="current_password" name="current_password" required>
                                <button type="button" class="password-toggle-btn" onclick="togglePasswordVisibility('current_password')">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <small class="text-muted">Your initial password is: <code>Ccdi_1234</code></small>
                        </div>

                        <hr>

                        <div class="mb-3">
                            <label class="form-label">New Password *</label>
                            <div class="password-toggle-wrapper">
                                <input type="password" class="form-control form-control-with-toggle" id="new_password" name="new_password" required>
                                <button type="button" class="password-toggle-btn" onclick="togglePasswordVisibility('new_password')">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <small class="text-muted">Minimum 6 characters</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Confirm New Password *</label>
                            <div class="password-toggle-wrapper">
                                <input type="password" class="form-control form-control-with-toggle" id="confirm_password" name="confirm_password" required>
                                <button type="button" class="password-toggle-btn" onclick="togglePasswordVisibility('confirm_password')">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check"></i> Change Password
                        </button>
                    </form>
                </div>

                <!-- Added username change form -->
                <div id="change-username" class="tab-content">
                    <form method="POST">
                        <input type="hidden" name="action" value="change_username">
                        
                        <div class="mb-3">
                            <label class="form-label">New Username *</label>
                            <input type="text" class="form-control" name="new_username" required minlength="3" placeholder="Enter your new username">
                            <small class="text-muted">Username must be at least 3 characters long</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Confirm Your Password *</label>
                            <div class="password-toggle-wrapper">
                                <input type="password" class="form-control form-control-with-toggle" id="password_for_username" name="password_for_username" required>
                                <button type="button" class="password-toggle-btn" onclick="togglePasswordVisibility('password_for_username')">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <small class="text-muted">Enter your current password to confirm this change</small>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check"></i> Change Username
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePasswordVisibility(fieldId) {
            const field = document.getElementById(fieldId);
            const button = event.target.closest('.password-toggle-btn');
            const icon = button.querySelector('i');

            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        }

        function switchTab(tabId) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all nav links
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.remove('active');
            });

            // Show selected tab
            document.getElementById(tabId).classList.add('active');

            // Add active class to clicked button
            event.target.closest('.nav-link').classList.add('active');
        }
    </script>
</body>
</html>
