<?php
// get_messages.php - Updated for Teachers
require 'db.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// CORS headers
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Get channel_id from query string
$channel_id = isset($_GET['channel_id']) ? intval($_GET['channel_id']) : 0;
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

error_log("Getting messages for channel_id: $channel_id, user_id: $user_id");

if ($channel_id <= 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid channel ID"
    ]);
    exit();
}

try {
    // Check if the channel exists
    $check_channel_stmt = $conn->prepare("SELECT id, created_by FROM chat_channels WHERE id = ?");
    $check_channel_stmt->bind_param("i", $channel_id);
    $check_channel_stmt->execute();
    $channel_result = $check_channel_stmt->get_result();
    
    if ($channel_result->num_rows === 0) {
        echo json_encode([
            "status" => "error",
            "message" => "Channel not found"
        ]);
        exit();
    }
    
    $channel_data = $channel_result->fetch_assoc();
    $channel_creator_id = $channel_data['created_by'];
    $check_channel_stmt->close();
    
    // For teachers: if they created the channel, they can see all messages
    // Otherwise, check if they're a member
    $is_creator = ($user_id > 0 && $user_id == $channel_creator_id);
    
    if ($user_id > 0 && !$is_creator) {
        // Check if user is a member of the channel
        $check_member_stmt = $conn->prepare("SELECT 1 FROM channel_members WHERE channel_id = ? AND user_id = ?");
        $check_member_stmt->bind_param("ii", $channel_id, $user_id);
        $check_member_stmt->execute();
        $is_member = $check_member_stmt->get_result()->num_rows > 0;
        $check_member_stmt->close();
        
        if (!$is_member) {
            echo json_encode([
                "status" => "error",
                "message" => "You are not a member of this channel."
            ]);
            exit();
        }
    }
    
    // Get messages for the channel with sender information from users table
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
        LEFT JOIN users u ON m.sender_id = u.id
        WHERE m.channel_id = ?
        ORDER BY m.created_at ASC
    ");
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("i", $channel_id);
    
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    $messages = [];
    
    while($row = $result->fetch_assoc()) {
        $messages[] = [
            'id' => $row['id'],
            'channel_id' => $row['channel_id'],
            'sender_id' => $row['sender_id'],
            'message' => $row['message'],
            'created_at' => $row['created_at'],
            'full_name' => $row['full_name'] ?: 'Unknown User',
            'role' => $row['role'] ?: 'unknown'
        ];
    }
    
    echo json_encode([
        "status" => "success",
        "messages" => $messages,
        "count" => count($messages)
    ]);
    
    $stmt->close();
    
} catch (Exception $e) {
    error_log("Error in get_messages.php: " . $e->getMessage());
    
    echo json_encode([
        "status" => "error",
        "message" => "Failed to get messages: " . $e->getMessage()
    ]);
}

$conn->close();
?>