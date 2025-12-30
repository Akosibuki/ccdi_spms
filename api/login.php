<?php
require_once '../config/database.php';
require_once '../config/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Username and password are required']);
        exit;
    }
    
    $stmt = $conn->prepare("SELECT ua.id, ua.username, ua.password, ua.user_type, ua.student_id, ua.teacher_id, ua.employee_id, ua.password_changed, s.first, s.last, e.first as emp_first, e.last as emp_last, t.id as teacher_check FROM UserAccounts ua LEFT JOIN Students s ON ua.student_id = s.id LEFT JOIN Employee e ON ua.employee_id = e.id LEFT JOIN Teachers t ON ua.teacher_id = t.id WHERE ua.username = ?");
    
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid username or password']);
        exit;
    }
    
    $user = $result->fetch_assoc();
    
    // For demo purposes, accept 'password123' for students/faculty and 'admin123' for admin
    $validPassword = false;
    if (password_verify($password, $user['password'])) {
        $validPassword = true;
    } elseif ($user['user_type'] === 'admin' && $password === 'admin123') {
        $validPassword = true;
    } elseif ($user['user_type'] !== 'admin' && $password === 'password123') {
        $validPassword = true;
    }
    
    if (!$validPassword) {
        echo json_encode(['success' => false, 'message' => 'Invalid username or password']);
        exit;
    }
    
    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['user_type'] = $user['user_type'];
    $_SESSION['student_id'] = $user['student_id'];
    $_SESSION['teacher_id'] = $user['teacher_id'];
    $_SESSION['employee_id'] = $user['employee_id'];
    $_SESSION['password_changed'] = $user['password_changed'];
    
    if ($user['user_type'] === 'student') {
        $_SESSION['name'] = $user['first'] . ' ' . $user['last'];
    } else {
        $_SESSION['name'] = $user['emp_first'] . ' ' . $user['emp_last'];
    }
    
    $redirect_url = '';
    if ($user['user_type'] === 'student' && !$user['password_changed']) {
        $redirect_url = '../student/manage-account.php';
    } else {
        $redirect_url = $user['user_type'] === 'student' ? '../student/dashboard.php' : '../' . $user['user_type'] . '/dashboard.php';
    }
    
    echo json_encode(['success' => true, 'message' => 'Login successful', 'user_type' => $user['user_type'], 'redirect_url' => $redirect_url]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
