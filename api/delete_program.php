<?php
require_once '../config/database.php';
require_once '../config/auth.php';

header('Content-Type: application/json');

requireRegistrar();

$data = json_decode(file_get_contents('php://input'), true);
$program_code = isset($data['program_code']) ? trim($data['program_code']) : '';

if (empty($program_code)) {
    echo json_encode(['success' => false, 'message' => 'Program code is required']);
    exit();
}

// Check if program has enrolled students
$check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM Admissions WHERE program = ?");
$check_stmt->bind_param("s", $program_code);
$check_stmt->execute();
$result = $check_stmt->get_result();
$row = $result->fetch_assoc();

if ($row['count'] > 0) {
    echo json_encode(['success' => false, 'message' => 'Cannot delete program with enrolled students. Remove students first.']);
    exit();
}

// Soft delete the program
$stmt = $conn->prepare("UPDATE Programs SET status = FALSE WHERE code = ?");
$stmt->bind_param("s", $program_code);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Program deleted successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error deleting program: ' . $conn->error]);
}
exit();
?>
