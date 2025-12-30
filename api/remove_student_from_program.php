<?php
require_once '../config/database.php';
require_once '../config/auth.php';

header('Content-Type: application/json');

requireRegistrar();

$data = json_decode(file_get_contents('php://input'), true);
$admission_id = isset($data['admission_id']) ? (int)$data['admission_id'] : 0;

if ($admission_id === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid admission ID']);
    exit();
}

// Delete the admission record
$stmt = $conn->prepare("DELETE FROM Admissions WHERE id = ?");
$stmt->bind_param("i", $admission_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Student removed successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error removing student: ' . $conn->error]);
}
exit();
?>
