<?php
// delete_channel.php
require 'db.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// CORS headers - MUST be at the top before any output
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
error_log("Received input: " . $input);

$data = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    error_log("JSON decode error: " . json_last_error_msg());
    echo json_encode([
        "status" => "error",
        "message" => "Invalid JSON: " . json_last_error_msg()
    ]);
    exit();
}

if (!isset($data['channel_id'], $data['user_id'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid request: channel_id and user_id required",
        "received_data" => $data
    ]);
    exit();
}

$channel_id = intval($data['channel_id']);
$user_id = intval($data['user_id']);

// Fetch channel
$stmt = $conn->prepare("SELECT id, created_by FROM chat_channels WHERE id = ?");
if (!$stmt) {
    echo json_encode([
        "status" => "error",
        "message" => "Prepare failed: " . $conn->error
    ]);
    exit();
}

$stmt->bind_param("i", $channel_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Channel not found"
    ]);
    exit();
}

$channel = $result->fetch_assoc();

// Authorization check
if (intval($channel['created_by']) !== $user_id) {
    echo json_encode([
        "status" => "error",
        "message" => "Unauthorized: only the creator can delete this channel"
    ]);
    exit();
}

// Delete the channel
$stmt = $conn->prepare("DELETE FROM chat_channels WHERE id = ?");
$stmt->bind_param("i", $channel_id);

if ($stmt->execute()) {
    // Also delete related messages
    $stmt2 = $conn->prepare("DELETE FROM chat_messages WHERE channel_id = ?");
    $stmt2->bind_param("i", $channel_id);
    $stmt2->execute();
    
    echo json_encode([
        "status" => "success",
        "message" => "Channel deleted successfully",
        "channel" => ["id" => $channel_id]
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to delete channel: " . $stmt->error
    ]);
}

$conn->close();
?>