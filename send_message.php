<?php
require 'db.php';

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");

$input = file_get_contents("php://input");
$data = json_decode($input, true);

if (!isset($data['channel_id'], $data['sender_id'], $data['message'])) {
    echo json_encode(["status" => "error", "message" => "Missing fields"]);
    exit();
}

$channel_id = intval($data['channel_id']);
$sender_id = intval($data['sender_id']);
$message = trim($data['message']);
$sender_role = isset($data['sender_role']) ? $data['sender_role'] : 'student';

if (empty($message)) {
    echo json_encode(["status" => "error", "message" => "Empty message"]);
    exit();
}

try {
    // Check if user is a member of the channel
    $check_member = $conn->prepare("SELECT 1 FROM channel_members WHERE channel_id = ? AND user_id = ?");
    $check_member->bind_param("ii", $channel_id, $sender_id);
    $check_member->execute();
    $is_member = $check_member->get_result()->num_rows > 0;
    $check_member->close();
    
    if (!$is_member && $sender_role === 'student') {
        echo json_encode([
            "status" => "error", 
            "message" => "You are not a member of this channel. Ask your teacher to add you."
        ]);
        exit();
    }
    
    // Insert message
    $stmt = $conn->prepare("INSERT INTO chat_messages (channel_id, sender_id, message) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $channel_id, $sender_id, $message);
    
    if ($stmt->execute()) {
        echo json_encode([
            "status" => "success",
            "message_id" => $stmt->insert_id
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Database error"
        ]);
    }
    
    $stmt->close();
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}

$conn->close();
?>