<?php
require 'db.php';

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");

$student_id = $_GET['id'] ?? 0;

if (!$student_id) {
    echo json_encode(["status" => "error", "message" => "Student ID required"]);
    exit();
}

try {
    $stmt = $conn->prepare("SELECT id, full_name, email FROM students WHERE id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $student = $result->fetch_assoc();
        echo json_encode([
            "status" => "success",
            "student" => $student
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Student not found"]);
    }
    
    $stmt->close();
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}

$conn->close();
?>