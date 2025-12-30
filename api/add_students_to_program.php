<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['program_code']) || !isset($input['student_ids'])) {
        throw new Exception("Missing required parameters");
    }

    $program_code = $input['program_code'];
    $student_ids = $input['student_ids'];

    // Add students to the program through admissions
    foreach ($student_ids as $student_id) {
        $stmt = $conn->prepare("
            INSERT INTO Admissions (student_id, program, admission_type, academic_year) 
            VALUES (?, ?, 'regular', YEAR(NOW()))
            ON DUPLICATE KEY UPDATE student_id=VALUES(student_id)
        ");
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }

        $stmt->bind_param("is", $student_id, $program_code);
        
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
    }

    echo json_encode(['success' => true, 'message' => 'Students added successfully']);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
