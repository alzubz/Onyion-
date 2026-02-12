<?php
// delete_dm_message.php
require 'db.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// CORS headers
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "status" => "error",
        "message" => "Method not allowed. Use POST."
    ]);
    exit();
}

// Get POSTed JSON
$input = file_get_contents("php://input");
error_log("Received input for delete_dm_message: " . $input);

$data = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    error_log("JSON decode error: " . json_last_error_msg());
    echo json_encode([
        "status" => "error",
        "message" => "Invalid JSON: " . json_last_error_msg()
    ]);
    exit();
}

// Check required parameters
if (!isset($data['message_id']) || !isset($data['user_id'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid request: message_id and user_id required",
        "received_data" => $data
    ]);
    exit();
}

$message_id = intval($data['message_id']);
$user_id = intval($data['user_id']);

// First, get the message to check if user is the sender
$stmt = $conn->prepare("SELECT id, sender_id, receiver_id FROM direct_messages WHERE id = ?");
if (!$stmt) {
    echo json_encode([
        "status" => "error",
        "message" => "Prepare failed: " . $conn->error
    ]);
    exit();
}

$stmt->bind_param("i", $message_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Message not found"
    ]);
    exit();
}

$message = $result->fetch_assoc();

// Check if user is the sender (only sender can delete their message)
if (intval($message['sender_id']) !== $user_id) {
    echo json_encode([
        "status" => "error",
        "message" => "Unauthorized: you can only delete your own messages",
        "sender_id" => $message['sender_id'],
        "user_id" => $user_id
    ]);
    exit();
}

// Delete the message
$stmt = $conn->prepare("DELETE FROM direct_messages WHERE id = ?");
if (!$stmt) {
    echo json_encode([
        "status" => "error",
        "message" => "Prepare failed for delete: " . $conn->error
    ]);
    exit();
}

$stmt->bind_param("i", $message_id);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Message deleted successfully",
        "message_id" => $message_id
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to delete message: " . $stmt->error
    ]);
}

$conn->close();
?>