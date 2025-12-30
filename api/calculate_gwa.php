<?php
require_once '../config/database.php';
require_once '../config/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $student_id = $data['student_id'] ?? null;
    $admission_id = $data['admission_id'] ?? null;
    
    if (!$student_id || !$admission_id) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }
    
    // Calculate GWA
    $query = "SELECT 
        SUM(asub.sem_grade * c.units) / SUM(c.units) as gwa
    FROM AdmissionSubjects asub
    JOIN Courses c ON asub.course_id = c.id
    WHERE asub.admissions_id = ? AND asub.approval_status = 'approved'";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $admission_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    $gwa = $row['gwa'] ? round($row['gwa'], 2) : 0;
    
    echo json_encode(['success' => true, 'gwa' => $gwa]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
