<?php
require_once '../../config/database.php';
require_once '../../config/auth.php';
requireRegistrar();

header('Content-Type: application/json');
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['programType'])) {
    echo json_encode(['success'=>false,'message'=>'Invalid input']);
    exit;
}

$programType = trim($input['programType']);
$status = isset($input['status']) ? (int)$input['status'] : 1;
$id = isset($input['id']) ? intval($input['id']) : 0;

if ($programType === '' || strlen($programType) > 255) {
    echo json_encode(['success'=>false,'message'=>'Program type required (max length exceeded)']);
    exit;
}

if ($id > 0) {
    // update
    $stmt = $conn->prepare("UPDATE ProgramTypes SET programType = ?, status = ? WHERE id = ?");
    $stmt->bind_param('sii', $programType, $status, $id);
    if ($stmt->execute()) {
        echo json_encode(['success'=>true,'message'=>'Updated']);
    } else {
        echo json_encode(['success'=>false,'message'=>'Update failed: '.$conn->error]);
    }
} else {
    // create
    $stmt = $conn->prepare("INSERT INTO ProgramTypes (programType, status) VALUES (?, ?)");
    $stmt->bind_param('si', $programType, $status);
    if ($stmt->execute()) {
        echo json_encode(['success'=>true,'message'=>'Created','id'=>$stmt->insert_id]);
    } else {
        echo json_encode(['success'=>false,'message'=>'Insert failed: '.$conn->error]);
    }
}
