<?php
require_once '../config/database.php';
require_once '../config/auth.php';

header('Content-Type: application/json');

requireStudent();

$student_id = $_SESSION['student_id'];

// Get student admissions and grades
$query = "SELECT 
    a.id as admission_id,
    a.academic_year,
    a.semester,
    p.title as program,
    c.code as course_code,
    c.title as course_title,
    c.units,
    asub.midterm_grade,
    asub.final_grade,
    asub.sem_grade,
    asub.remarks,
    asub.approval_status
FROM Admissions a
JOIN Programs p ON a.program = p.code
JOIN AdmissionSubjects asub ON a.id = asub.admissions_id
JOIN Courses c ON asub.course_id = c.id
WHERE a.student_id = ?
ORDER BY a.academic_year DESC, a.semester DESC, c.title ASC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

$grades = [];
while ($row = $result->fetch_assoc()) {
    $grades[] = $row;
}

echo json_encode(['success' => true, 'data' => $grades]);
?>
