<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php';
header('Content-Type: application/json');

try {
    // Read input JSON
    $input = file_get_contents("php://input");
    $data = json_decode($input, true);

    if (!is_array($data)) {
        throw new Exception("Invalid JSON input: $input");
    }

    // Validate required fields
    if (!isset($data['name']) || !isset($data['created_by'])) {
        throw new Exception("Missing channel name or creator_id");
    }

    $name = trim($data['name']);
    $created_by = intval($data['created_by']);

    if ($name === '') {
        throw new Exception("Channel name cannot be empty");
    }

    // Start transaction
    $conn->begin_transaction();

    try {
        // Insert into chat_channels
        $stmt = $conn->prepare(
            "INSERT INTO chat_channels (name, created_by, created_at)
             VALUES (?, ?, NOW())"
        );
        if (!$stmt) throw new Exception("Prepare failed: " . $conn->error);
        
        $stmt->bind_param("si", $name, $created_by);
        
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        
        $channel_id = $stmt->insert_id;
        $stmt->close();
        
        // Add creator as a member of the channel
        $stmt2 = $conn->prepare(
            "INSERT INTO channel_members (channel_id, user_id, joined_at)
             VALUES (?, ?, NOW())"
        );
        if (!$stmt2) throw new Exception("Prepare failed for channel_members: " . $conn->error);
        
        $stmt2->bind_param("ii", $channel_id, $created_by);
        
        if (!$stmt2->execute()) {
            throw new Exception("Failed to add creator to channel: " . $stmt2->error);
        }
        $stmt2->close();
        
        // Commit transaction
        $conn->commit();
        
        echo json_encode([
            "status" => "success",
            "channel" => [
                "id" => $channel_id,
                "name" => $name,
                "created_by" => $created_by
            ]
        ]);
        
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        throw $e;
    }

} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
    exit;
}
?>