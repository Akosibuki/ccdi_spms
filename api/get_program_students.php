<?php
require_once '../config/database.php';
require_once '../config/auth.php';

header('Content-Type: application/json');

// Get program from query parameter
$program = isset($_GET['program']) ? trim($_GET['program']) : '';

if (empty($program)) {
    echo json_encode(['error' => 'Program not specified']);
    exit();
}

// Fetch students enrolled in the program
$stmt = $conn->prepare("
    SELECT DISTINCT s.id, s.idnumber, s.first, s.last, a.id as admission_id
    FROM Students s
    JOIN Admissions a ON s.id = a.student_id
    WHERE a.program = ?
    ORDER BY s.last, s.first
");
$stmt->bind_param("s", $program);
$stmt->execute();
$result = $stmt->get_result();

$students = [];
while ($row = $result->fetch_assoc()) {
    $students[] = $row;
}

echo json_encode($students);
exit();
?>
