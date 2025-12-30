<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireFaculty();

$teacher_id = $_SESSION['teacher_id'];

// Get teacher's subjects
$stmt = $conn->prepare("SELECT DISTINCT
    a.academic_year,
    a.semester,
    s.idnumber,
    s.first,
    s.last,
    c.code as course_code,
    c.title as course_title,
    c.units
FROM AdmissionSubjects asub
JOIN Admissions a ON asub.admissions_id = a.id
JOIN Students s ON a.student_id = s.id
JOIN Courses c ON asub.course_id = c.id
WHERE asub.teacher_id = ?
ORDER BY a.academic_year DESC, a.semester DESC, s.last ASC");

$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

// Create CSV content
$csv = "CCDI - Grade Submission Template\n";
$csv .= "Faculty: " . htmlspecialchars($_SESSION['name']) . "\n";
$csv .= "Date: " . date('Y-m-d H:i:s') . "\n";
$csv .= "Instructions: Fill in the Midterm Grade and Final Grade columns. Semester Grade will be calculated automatically.\n\n";

$csv .= "Student ID,First Name,Last Name,Course Code,Course Title,Units,Midterm Grade,Final Grade,Remarks\n";

while ($row = $result->fetch_assoc()) {
    $csv .= $row['idnumber'] . ",";
    $csv .= $row['first'] . ",";
    $csv .= $row['last'] . ",";
    $csv .= $row['course_code'] . ",";
    $csv .= $row['course_title'] . ",";
    $csv .= $row['units'] . ",";
    $csv .= ",,\n";
}

// Send as download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="grade_template_' . date('Y-m-d_His') . '.csv"');
header('Pragma: no-cache');
header('Expires: 0');
echo $csv;
exit;
?>
