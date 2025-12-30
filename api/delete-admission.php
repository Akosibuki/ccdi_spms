<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

if (isset($_POST['id'])) {
    $id = intval($_POST['id']);
    
    $stmt = $conn->prepare("DELETE FROM Admissions WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Admission deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error deleting admission']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}

header('Content-Type: application/json');
exit;
