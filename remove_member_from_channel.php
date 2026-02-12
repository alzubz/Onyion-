<?php
// Enable all error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

header('Content-Type: application/json');

// Get JSON data from request
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid JSON data']);
    exit;
}

$channel_id = isset($data['channel_id']) ? intval($data['channel_id']) : 0;
$member_id = isset($data['member_id']) ? intval($data['member_id']) : 0;
$removed_by = isset($data['removed_by']) ? intval($data['removed_by']) : 0;

if ($channel_id <= 0 || $member_id <= 0 || $removed_by <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid parameters']);
    exit;
}

require_once 'db.php';

try {
    // Check if user is channel creator
    $checkQuery = "SELECT created_by FROM chat_channels WHERE id = ?";
    if ($stmt = $conn->prepare($checkQuery)) {
        $stmt->bind_param("i", $channel_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($channel = $result->fetch_assoc()) {
            if ($channel['created_by'] == $removed_by) {
                // Don't allow removing the creator
                if ($member_id == $channel['created_by']) {
                    echo json_encode(['status' => 'error', 'message' => 'Cannot remove channel creator']);
                    exit;
                }
                
                // Remove member from channel
                $deleteQuery = "DELETE FROM channel_members WHERE channel_id = ? AND user_id = ?";
                if ($stmt2 = $conn->prepare($deleteQuery)) {
                    $stmt2->bind_param("ii", $channel_id, $member_id);
                    
                    if ($stmt2->execute()) {
                        echo json_encode(['status' => 'success', 'message' => 'Member removed from channel']);
                    } else {
                        echo json_encode(['status' => 'error', 'message' => 'Failed to remove member']);
                    }
                    $stmt2->close();
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Failed to prepare delete query']);
                }
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Not authorized to remove members']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Channel not found']);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to prepare check query']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}

$conn->close();
?>