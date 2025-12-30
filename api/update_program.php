<?php
require_once '../config/database.php';
require_once '../config/auth.php';

header('Content-Type: application/json');

requireRegistrar();

$data = json_decode(file_get_contents('php://input'), true);

$program_code = isset($data['program_code']) ? trim($data['program_code']) : '';
$title = isset($data['title']) ? trim($data['title']) : '';
$description = isset($data['description']) ? trim($data['description']) : '';
$block = isset($data['block']) ? trim($data['block']) : '';

if (empty($program_code) || empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Program code and title are required']);
    exit();
}

// Update the program
$stmt = $conn->prepare("UPDATE Programs SET title = ?, description = ?, block = ? WHERE code = ?");
$stmt->bind_param("ssss", $title, $description, $block, $program_code);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Program updated successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error updating program: ' . $conn->error]);
}
exit();
?>
