<?php
require 'db.php';

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");

// Get POST data
$input = file_get_contents("php://input");
$data = json_decode($input, true);

if (!isset($data['sender_id'], $data['receiver_id'], $data['message'])) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
    exit();
}

$sender_id = intval($data['sender_id']);
$receiver_id = intval($data['receiver_id']);
$message = $conn->real_escape_string(trim($data['message']));

if (empty($message)) {
    echo json_encode(['status' => 'error', 'message' => 'Message cannot be empty']);
    exit();
}

// Check if direct_messages table exists, create if not
$conn->query("CREATE TABLE IF NOT EXISTS direct_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id),
    FOREIGN KEY (receiver_id) REFERENCES users(id)
)");

// Insert message
$stmt = $conn->prepare("INSERT INTO direct_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $sender_id, $receiver_id, $message);

if ($stmt->execute()) {
    echo json_encode([
        'status' => 'success', 
        'message_id' => $stmt->insert_id,
        'message' => 'Message sent successfully'
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to send message']);
}

$conn->close();
?>