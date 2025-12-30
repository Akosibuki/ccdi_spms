<?php
require_once '../config/database.php';
require_once '../config/auth.php';

header('Content-Type: application/json');

if (isLoggedIn()) {
    $user = getCurrentUser();
    echo json_encode([
        'success' => true,
        'user_id' => $user['user_id'],
        'username' => $user['username'],
        'user_type' => $user['user_type'],
        'name' => $user['name']
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
}
?>
