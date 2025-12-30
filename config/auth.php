<?php
session_start();

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Get current user
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    return $_SESSION;
}

// Check user type
function isStudent() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'student';
}

function isFaculty() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'faculty';
}

function isRegistrar() {
    return isset($_SESSION['user_type']) && ($_SESSION['user_type'] === 'registrar' || $_SESSION['user_type'] === 'admin');
}

function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

// Redirect if not student
function requireStudent() {
    requireLogin();
    if (!isStudent()) {
        header('Location: ' . BASE_URL . 'unauthorized.php');
        exit;
    }
}

// Redirect if not faculty
function requireFaculty() {
    requireLogin();
    if (!isFaculty()) {
        header('Location: ' . BASE_URL . 'unauthorized.php');
        exit;
    }
}

// Redirect if not registrar
function requireRegistrar() {
    requireLogin();
    if (!isRegistrar()) {
        header('Location: ' . BASE_URL . 'unauthorized.php');
        exit;
    }
}

// Logout
function logout() {
    session_destroy();
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}
?>
