<?php
require_once 'config/database.php';
require_once 'config/auth.php';

if (isLoggedIn()) {
    $user_type = $_SESSION['user_type'];
    
    if ($user_type === 'student') {
        header('Location: student/dashboard.php');
    } elseif ($user_type === 'faculty') {
        header('Location: faculty/dashboard.php');
    } elseif ($user_type === 'registrar' || $user_type === 'admin') {
        header('Location: registrar/dashboard.php');
    }
    exit;
}

header('Location: login.php');
?>
