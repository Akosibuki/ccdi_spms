<?php
require_once '../config/database.php';
require_once '../config/auth.php';
requireRegistrar();

if (isset($_POST['id'])) {
    $id = $_POST['id'];
    $type = $_POST['programType'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE ProgramTypes SET programType=?, status=? WHERE id=?");
    $stmt->bind_param("sii", $type, $status, $id);
    $stmt->execute();
}

header("Location: ../registrar/program-types.php");
exit;
