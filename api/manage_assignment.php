<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

try {
    if ($action === 'get') {
        // Get assignment details
        $course_id = intval($_GET['course_id'] ?? 0);
        $teacher_id = intval($_GET['teacher_id'] ?? 0);
        $semester = $_GET['semester'] ?? '';
        $academic_year = $_GET['academic_year'] ?? '';

        if (!$course_id || !$teacher_id || !$semester || !$academic_year) {
            echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
            exit;
        }

        $stmt = $conn->prepare("
            SELECT ct.course_id, ct.teacher_id, ct.semester, ct.academic_year, 
                   ct.units, ct.program, ct.block,
                   c.code as course_code, c.title as course_title,
                   e.first, e.last
            FROM Course_Teachers ct
            JOIN Courses c ON ct.course_id = c.id
            JOIN Teachers t ON ct.teacher_id = t.id
            JOIN Employee e ON t.employee_id = e.id
            WHERE ct.course_id = ? AND ct.teacher_id = ? 
            AND ct.semester = ? AND ct.academic_year = ?
        ");
        
        if (!$stmt) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
            exit;
        }

        $stmt->bind_param("iiss", $course_id, $teacher_id, $semester, $academic_year);
        
        if (!$stmt->execute()) {
            echo json_encode(['success' => false, 'message' => 'Execute error: ' . $stmt->error]);
            exit;
        }

        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $assignment = $result->fetch_assoc();
            echo json_encode(['success' => true, 'data' => $assignment]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Assignment not found']);
        }
        
    } elseif ($action === 'update') {
        // Update assignment
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
            exit;
        }

        $course_id = intval($input['course_id'] ?? 0);
        $teacher_id = intval($input['teacher_id'] ?? 0);
        $semester = $input['semester'] ?? '';
        $academic_year = $input['academic_year'] ?? '';
        $program = $input['program'] ?? '';
        $block = $input['block'] ?? '';

        if (!$course_id || !$teacher_id || !$semester || !$academic_year) {
            echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
            exit;
        }

        $stmt = $conn->prepare("
            UPDATE Course_Teachers 
            SET program = ?, block = ?
            WHERE course_id = ? AND teacher_id = ? 
            AND semester = ? AND academic_year = ?
        ");
        
        if (!$stmt) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
            exit;
        }

        $stmt->bind_param("ssiiss", $program, $block, $course_id, $teacher_id, $semester, $academic_year);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Assignment updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => $conn->error]);
        }
        
    } elseif ($action === 'delete') {
        // Delete assignment
        $course_id = intval($_GET['course_id'] ?? 0);
        $teacher_id = intval($_GET['teacher_id'] ?? 0);
        $semester = $_GET['semester'] ?? '';
        $academic_year = $_GET['academic_year'] ?? '';

        if (!$course_id || !$teacher_id || !$semester || !$academic_year) {
            echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
            exit;
        }

        $stmt = $conn->prepare("
            DELETE FROM Course_Teachers 
            WHERE course_id = ? AND teacher_id = ? 
            AND semester = ? AND academic_year = ?
        ");
        
        if (!$stmt) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
            exit;
        }

        $stmt->bind_param("iiss", $course_id, $teacher_id, $semester, $academic_year);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Assignment deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => $conn->error]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Exception: ' . $e->getMessage()]);
}
?>
