<?php
require 'db.php';

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");

// Get parameters from GET request (not POST)
$channel_id = isset($_GET['channel_id']) ? intval($_GET['channel_id']) : 0;
$student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;

if (!$channel_id || !$student_id) {
    echo json_encode(["status" => "error", "message" => "Channel ID and Student ID required"]);
    exit();
}

try {
    // First check if student is a member of the channel
    $check_stmt = $conn->prepare("SELECT 1 FROM channel_members WHERE channel_id = ? AND user_id = ?");
    $check_stmt->bind_param("ii", $channel_id, $student_id);
    $check_stmt->execute();
    $is_member = $check_stmt->get_result()->num_rows > 0;
    $check_stmt->close();
    
    if (!$is_member) {
        echo json_encode([
            "status" => "error", 
            "message" => "You are not a member of this channel. Ask your teacher to add you."
        ]);
        exit();
    }
    
    // Get messages for the channel with sender information
    $stmt = $conn->prepare("
        SELECT 
            m.id,
            m.channel_id,
            m.sender_id,
            m.message,
            m.created_at,
            u.full_name,
            u.role
        FROM chat_messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.channel_id = ?
        ORDER BY m.created_at ASC
    ");
    
    $stmt->bind_param("i", $channel_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $messages = [];
    while($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
    
    echo json_encode([
        "status" => "success",
        "messages" => $messages,
        "count" => count($messages)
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