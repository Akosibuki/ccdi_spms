<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $programType = trim($_POST['programType'] ?? '');
    $status = isset($_POST['status']) ? (int)$_POST['status'] : 1;
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;

    // Validate input
    if (empty($programType) || strlen($programType) > 255) {
        $_SESSION['error_message'] = 'Program type is required and must not exceed 255 characters';
        header("Location: ../registrar/program-types.php");
        exit;
    }

    try {
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE ProgramTypes SET programType = ?, status = ? WHERE id = ?");
            $stmt->bind_param('sii', $programType, $status, $id);
            $stmt->execute();
            $_SESSION['success_message'] = 'Program Type updated successfully';
        } else {
            $stmt = $conn->prepare("INSERT INTO ProgramTypes (programType, status) VALUES (?, ?)");
            $stmt->bind_param('si', $programType, $status);
            $stmt->execute();
            $_SESSION['success_message'] = 'Program Type added successfully';
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = 'Database error: ' . $e->getMessage();
    }
}

header("Location: ../registrar/program-types.php");
exit;
?>
