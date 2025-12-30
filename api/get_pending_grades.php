<?php
require_once '../config/database.php';
require_once '../config/auth.php';

header('Content-Type: application/json');

requireRegistrar();

// Get pending grade submissions
$query = "SELECT 
    asub.id,
    a.academic_year,
    a.semester,
    s.idnumber as student_id,
    s.first as student_first,
    s.last as student_last,
    e.first as teacher_first,
    e.last as teacher_last,
    c.code as course_code,
    c.title as course_title,
    asub.midterm_grade,
    asub.final_grade,
    asub.sem_grade,
    asub.remarks,
    asub.submission_status,
    asub.approval_status,
    asub.submitted_date
FROM AdmissionSubjects asub
JOIN Admissions a ON asub.admissions_id = a.id
JOIN Students s ON a.student_id = s.id
JOIN Courses c ON asub.course_id = c.id
JOIN Teachers t ON asub.teacher_id = t.id
JOIN Employee e ON t.employee_id = e.id
WHERE asub.submission_status = 'submitted' AND asub.approval_status = 'pending'
ORDER BY asub.submitted_date ASC";

$result = $conn->query($query);

$grades = [];
while ($row = $result->fetch_assoc()) {
    $grades[] = $row;
}

echo json_encode(['success' => true, 'data' => $grades]);
?>
