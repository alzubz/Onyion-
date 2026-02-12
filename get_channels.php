<?php
require 'db.php';

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");

$user_id = $_GET['user_id'] ?? 0;
$user_role = $_GET['user_role'] ?? 'teacher'; // Default to teacher

try {
    if ($user_role === 'teacher') {
        // Teachers see all channels
        $stmt = $conn->prepare("
            SELECT * FROM chat_channels 
            WHERE is_deleted = 0 
            ORDER BY created_at DESC
        ");
        $stmt->execute();
    } else {
        // Students only see channels they're members of
        $stmt = $conn->prepare("
            SELECT DISTINCT cc.* 
            FROM chat_channels cc
            INNER JOIN channel_members cm ON cc.id = cm.channel_id
            WHERE cc.is_deleted = 0 
            AND cm.user_id = ?
            ORDER BY cc.created_at DESC
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
    }
    
    $result = $stmt->get_result();
    $channels = [];
    
    while($row = $result->fetch_assoc()) {
        $channels[] = $row;
    }
    
    echo json_encode([
        "status" => "success",
        "channels" => $channels,
        "count" => count($channels)
    ]);
    
    $stmt->close();
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}

$conn->close();
?>