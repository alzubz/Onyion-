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
$added_by = isset($data['added_by']) ? intval($data['added_by']) : 0;

if ($channel_id <= 0 || $member_id <= 0 || $added_by <= 0) {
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
            if ($channel['created_by'] == $added_by) {
                // Check if member is already in the channel
                $checkMemberQuery = "SELECT id FROM channel_members WHERE channel_id = ? AND user_id = ?";
                if ($stmt2 = $conn->prepare($checkMemberQuery)) {
                    $stmt2->bind_param("ii", $channel_id, $member_id);
                    $stmt2->execute();
                    $result2 = $stmt2->get_result();
                    
                    if ($result2->num_rows > 0) {
                        echo json_encode(['status' => 'error', 'message' => 'Member already in channel']);
                        $stmt2->close();
                        exit;
                    }
                    $stmt2->close();
                }
                
                // Add member to channel
                $insertQuery = "INSERT INTO channel_members (channel_id, user_id, joined_at) VALUES (?, ?, NOW())";
                if ($stmt3 = $conn->prepare($insertQuery)) {
                    $stmt3->bind_param("ii", $channel_id, $member_id);
                    
                    if ($stmt3->execute()) {
                        echo json_encode(['status' => 'success', 'message' => 'Member added to channel']);
                    } else {
                        echo json_encode(['status' => 'error', 'message' => 'Failed to add member']);
                    }
                    $stmt3->close();
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Failed to prepare insert query']);
                }
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Not authorized to add members']);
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