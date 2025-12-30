<?php
require_once '../config/database.php';
require_once '../config/auth.php';

header('Content-Type: application/json');

requireRegistrar();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $subject_id = $data['subject_id'] ?? null;
    $action = $data['action'] ?? null;
    $comments = $data['comments'] ?? '';
    
    if (!$subject_id || !$action) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }
    
    if ($action === 'approve') {
        $stmt = $conn->prepare("UPDATE AdmissionSubjects SET approval_status = 'approved', approved_date = NOW() WHERE id = ?");
    } elseif ($action === 'reject') {
        $stmt = $conn->prepare("UPDATE AdmissionSubjects SET approval_status = 'rejected', submission_status = 'pending' WHERE id = ?");
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit;
    }
    
    $stmt->bind_param("i", $subject_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Grade ' . $action . 'ed successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error updating grade']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
