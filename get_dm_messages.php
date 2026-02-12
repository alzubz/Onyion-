<?php
require 'db.php';

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");

$user1 = isset($_GET['user1']) ? intval($_GET['user1']) : 0;
$user2 = isset($_GET['user2']) ? intval($_GET['user2']) : 0;

if (!$user1 || !$user2) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid user IDs']);
    exit();
}

// Get messages between two users (both directions)
$query = "SELECT dm.*, u.full_name as sender_name 
          FROM direct_messages dm 
          JOIN users u ON dm.sender_id = u.id 
          WHERE (dm.sender_id = ? AND dm.receiver_id = ?) 
             OR (dm.sender_id = ? AND dm.receiver_id = ?) 
          ORDER BY dm.created_at ASC";
          
$stmt = $conn->prepare($query);
$stmt->bind_param("iiii", $user1, $user2, $user2, $user1);
$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while($row = $result->fetch_assoc()) {
    $messages[] = $row;
}

echo json_encode(['status' => 'success', 'messages' => $messages]);

$conn->close();
?>