<?php
require 'db.php';

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");

$input = file_get_contents("php://input");
$data = json_decode($input, true);

error_log("Received message data: " . print_r($data, true));

if (!isset($data['channel_id'], $data['student_id'], $data['message'])) {
    echo json_encode(["status" => "error", "message" => "Missing fields"]);
    exit();
}

$channel_id = intval($data['channel_id']);
$student_id = intval($data['student_id']);
$message = trim($data['message']);

error_log("Channel ID: $channel_id, Student ID: $student_id, Message: $message");

if (empty($message)) {
    echo json_encode(["status" => "error", "message" => "Empty message"]);
    exit();
}

try {
    // Check if student is a member of the channel
    $check_member = $conn->prepare("SELECT 1 FROM channel_members WHERE channel_id = ? AND user_id = ?");
    $check_member->bind_param("ii", $channel_id, $student_id);
    $check_member->execute();
    $is_member = $check_member->get_result()->num_rows > 0;
    $check_member->close();
    
    error_log("Is member: " . ($is_member ? "Yes" : "No"));
    
    if (!$is_member) {
        echo json_encode([
            "status" => "error", 
            "message" => "You are not a member of this channel. Ask your teacher to add you."
        ]);
        exit();
    }
    
    // Insert message as student
    $stmt = $conn->prepare("INSERT INTO chat_messages (channel_id, sender_id, message) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $channel_id, $student_id, $message);
    
    if ($stmt->execute()) {
        error_log("Message inserted successfully with ID: " . $stmt->insert_id);
        echo json_encode([
            "status" => "success",
            "message_id" => $stmt->insert_id
        ]);
    } else {
        error_log("Database error: " . $stmt->error);
        echo json_encode([
            "status" => "error",
            "message" => "Database error: " . $stmt->error
        ]);
    }
    
    $stmt->close();
} catch (Exception $e) {
    error_log("Exception: " . $e->getMessage());
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}

$conn->close();
?>