<?php
require_once '../config/database.php';
require_once '../config/auth.php';

header('Content-Type: application/json');

requireFaculty();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $teacher_id = $_SESSION['teacher_id'];
    $file = $_FILES['file'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'File upload error']);
        exit;
    }
    
    $file_type = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($file_type, ['csv', 'xlsx', 'xls'])) {
        echo json_encode(['success' => false, 'message' => 'Only CSV and Excel files are allowed']);
        exit;
    }
    
    $data_rows = [];
    
    if ($file_type === 'csv') {
        $handle = fopen($file['tmp_name'], 'r');
        $header = fgetcsv($handle, 1000, ",");
        
        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            if (count($data) >= 6) {
                $data_rows[] = array_combine($header, $data);
            }
        }
        fclose($handle);
    } else {
        // For Excel files, we'll process them as CSV for now
        // In production, use PhpSpreadsheet library
        echo json_encode(['success' => false, 'message' => 'Excel support requires additional setup. Please use CSV format.']);
        exit;
    }
    
    if (empty($data_rows)) {
        echo json_encode(['success' => false, 'message' => 'No valid data found in file']);
        exit;
    }
    
    $conn->begin_transaction();
    
    try {
        $processed = 0;
        $preview = [];
        
        foreach ($data_rows as $row) {
            $student_id = trim($row['Student ID'] ?? $row['idnumber'] ?? '');
            $midterm = floatval($row['Midterm Grade'] ?? $row['midterm_grade'] ?? 0);
            $final = floatval($row['Final Grade'] ?? $row['final_grade'] ?? 0);
            
            if (empty($student_id) || $midterm < 0 || $midterm > 100 || $final < 0 || $final > 100) {
                continue;
            }
            
            $sem_grade = ($midterm + $final) / 2;
            $remarks = $sem_grade >= 75 ? 'Passed' : 'Failed';
            
            // Find the admission subject
            $stmt = $conn->prepare("SELECT asub.id FROM AdmissionSubjects asub 
                JOIN Admissions a ON asub.admissions_id = a.id 
                JOIN Students s ON a.student_id = s.id 
                WHERE s.idnumber = ? AND asub.teacher_id = ? LIMIT 1");
            $stmt->bind_param("si", $student_id, $teacher_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $subject = $result->fetch_assoc();
                $subject_id = $subject['id'];
                
                $update_stmt = $conn->prepare("UPDATE AdmissionSubjects SET midterm_grade = ?, final_grade = ?, sem_grade = ?, remarks = ?, submission_status = 'submitted', submitted_date = NOW() WHERE id = ?");
                $update_stmt->bind_param("dddsi", $midterm, $final, $sem_grade, $remarks, $subject_id);
                $update_stmt->execute();
                
                $processed++;
                
                // Add to preview
                if (count($preview) < 5) {
                    $preview[] = [
                        'Student ID' => $student_id,
                        'Midterm' => number_format($midterm, 2),
                        'Final' => number_format($final, 2),
                        'Semester Grade' => number_format($sem_grade, 2),
                        'Remarks' => $remarks
                    ];
                }
            }
        }
        
        $conn->commit();
        echo json_encode([
            'success' => true, 
            'message' => "Successfully uploaded $processed grades",
            'processed' => $processed,
            'preview' => $preview
        ]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
