<?php
require_once '../config/database.php';
require_once '../config/auth.php';

header('Content-Type: application/json');

requireFaculty();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teacher_id = $_SESSION['teacher_id'];
    $grades = json_decode(file_get_contents('php://input'), true);
    
    if (!$grades || !is_array($grades)) {
        echo json_encode(['success' => false, 'message' => 'Invalid grade data']);
        exit;
    }
    
    $conn->begin_transaction();
    
    try {
        foreach ($grades as $grade) {
            $subject_id = $grade['subject_id'];
            $midterm = $grade['midterm_grade'];
            $final = $grade['final_grade'];
            $sem_grade = ($midterm + $final) / 2;
            $remarks = $sem_grade >= 75 ? 'Passed' : 'Failed';
            
            $stmt = $conn->prepare("UPDATE AdmissionSubjects SET midterm_grade = ?, final_grade = ?, sem_grade = ?, remarks = ?, submission_status = 'submitted', submitted_date = NOW() WHERE id = ? AND teacher_id = ?");
            $stmt->bind_param("dddsii", $midterm, $final, $sem_grade, $remarks, $subject_id, $teacher_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Error updating grades");
            }
        }
        
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Grades submitted successfully']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
