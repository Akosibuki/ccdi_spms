<?php
require_once '../config/database.php';
require_once '../config/auth.php';

header('Content-Type: application/json');

requireRegistrar();

// Get all grades
$query = "SELECT 
    s.first as student_first,
    s.last as student_last,
    c.title as course_title,
    asub.midterm_grade,
    asub.final_grade,
    asub.sem_grade,
    asub.remarks,
    asub.approval_status
FROM AdmissionSubjects asub
JOIN Admissions a ON asub.admissions_id = a.id
JOIN Students s ON a.student_id = s.id
JOIN Courses c ON asub.course_id = c.id
ORDER BY s.last ASC, c.title ASC";

$result = $conn->query($query);

$grades = [];
while ($row = $result->fetch_assoc()) {
    $grades[] = $row;
}

echo json_encode(['success' => true, 'data' => $grades]);
?>
