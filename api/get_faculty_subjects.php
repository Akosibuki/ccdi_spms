<?php
require_once '../config/database.php';
require_once '../config/auth.php';

header('Content-Type: application/json');

requireFaculty();

$teacher_id = $_SESSION['teacher_id'];

// Get subjects assigned to faculty
$query = "SELECT DISTINCT
    a.id as admission_id,
    a.academic_year,
    a.semester,
    s.idnumber as student_id,
    s.first,
    s.last,
    c.code as course_code,
    c.title as course_title,
    c.units,
    asub.id as subject_id,
    asub.midterm_grade,
    asub.final_grade,
    asub.sem_grade,
    asub.remarks,
    asub.submission_status,
    asub.approval_status
FROM AdmissionSubjects asub
JOIN Admissions a ON asub.admissions_id = a.id
JOIN Students s ON a.student_id = s.id
JOIN Courses c ON asub.course_id = c.id
WHERE asub.teacher_id = ?
ORDER BY a.academic_year DESC, a.semester DESC, s.last ASC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

$subjects = [];
while ($row = $result->fetch_assoc()) {
    $subjects[] = $row;
}

echo json_encode(['success' => true, 'data' => $subjects]);
?>
