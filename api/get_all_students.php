<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

header('Content-Type: application/json');

try {
    $query = "SELECT id, idnumber, first, last, middle, email FROM Students WHERE status = TRUE ORDER BY last, first ASC";
    $result = $conn->query($query);

    if (!$result) {
        throw new Exception("Query failed: " . $conn->error);
    }

    $students = [];
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }

    echo json_encode($students);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
