<?php
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'ccdi_spms';

// Create connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8
$conn->set_charset("utf8");

// Define base URL
define('BASE_URL', 'http://localhost/ccdi-spms/');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');

// Create uploads directory if it doesn't exist
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// Session configuration
ini_set('session.gc_maxlifetime', 3600);
session_set_cookie_params(3600);
?>
