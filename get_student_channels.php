<?php
require 'db.php';

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");

$student_id = $_GET['student_id'] ?? 0;

if (!$student_id) {
    echo json_encode(["status" => "error", "message" => "Student ID required"]);
    exit();
}

try {
    // First check if student exists in users table
    $check_stmt = $conn->prepare("SELECT id, full_name FROM users WHERE id = ? AND role = 'student'");
    $check_stmt->bind_param("i", $student_id);
    $check_stmt->execute();
    $student_result = $check_stmt->get_result();
    
    if ($student_result->num_rows === 0) {
        echo json_encode([
            "status" => "error", 
            "message" => "Student not found with ID: " . $student_id
        ]);
        exit();
    }
    
    $student = $student_result->fetch_assoc();
    
    // Get channels where student is a member
    $stmt = $conn->prepare("
        SELECT DISTINCT cc.* 
        FROM chat_channels cc
        INNER JOIN channel_members cm ON cc.id = cm.channel_id
        WHERE cm.user_id = ? 
        AND cc.is_deleted = 0
        ORDER BY cc.created_at DESC
    ");
    
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $channels = [];
    while($row = $result->fetch_assoc()) {
        $channels[] = $row;
    }
    
    echo json_encode([
        "status" => "success",
        "channels" => $channels,
        "count" => count($channels),
        "debug" => [
            "student_id" => $student_id,
            "student_name" => $student['full_name']
        ]
    ]);
    
    $stmt->close();
    
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}

$conn->close();
?>