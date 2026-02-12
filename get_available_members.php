<?php
// Enable all error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

header('Content-Type: application/json');

// Log the request
error_log("GET get_available_members.php called with channel_id: " . ($_GET['channel_id'] ?? 'not set') . 
          ", exclude_id: " . ($_GET['exclude_id'] ?? 'not set'));

// Check required parameters
if (!isset($_GET['channel_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Channel ID is required']);
    exit;
}

$channel_id = intval($_GET['channel_id']);
$exclude_id = isset($_GET['exclude_id']) ? intval($_GET['exclude_id']) : 0;

if ($channel_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid channel ID']);
    exit;
}

require_once 'db.php';

// Check connection
if ($conn->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

try {
    // First, check if channel_members table exists
    $check_table_sql = "SHOW TABLES LIKE 'channel_members'";
    $table_result = $conn->query($check_table_sql);
    
    if ($table_result->num_rows === 0) {
        // If no members in channel yet, return all users except current user
        $sql = "SELECT u.id, u.full_name, u.role, u.last_seen 
                FROM users u 
                WHERE u.id != ? 
                ORDER BY u.full_name";
        
        error_log("channel_members table doesn't exist. Using fallback query.");
        
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("i", $exclude_id);
        }
    } else {
        // Query to get members not in the channel
        $sql = "SELECT u.id, u.full_name, u.role, u.last_seen 
                FROM users u 
                WHERE u.id != ? 
                AND u.id NOT IN (
                    SELECT user_id FROM channel_members WHERE channel_id = ?
                )
                ORDER BY u.full_name";
        
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("ii", $exclude_id, $channel_id);
        }
    }
    
    if (!$stmt) {
        $error_msg = "Prepare failed: " . $conn->error;
        echo json_encode(['status' => 'error', 'message' => $error_msg]);
        error_log("Prepare failed: " . $conn->error);
        exit;
    }
    
    if (!$stmt->execute()) {
        $error_msg = "Execute failed: " . $stmt->error;
        echo json_encode(['status' => 'error', 'message' => $error_msg]);
        error_log("Execute failed: " . $stmt->error);
        $stmt->close();
        exit;
    }
    
    $result = $stmt->get_result();
    error_log("Query executed successfully. Found " . $result->num_rows . " rows");
    
    $members = [];
    while($row = $result->fetch_assoc()) {
        // Check if last_seen is set and valid
        $online = false;
        if (isset($row['last_seen']) && !empty($row['last_seen'])) {
            $last_seen_timestamp = strtotime($row['last_seen']);
            $current_time = time();
            $online = ($current_time - $last_seen_timestamp) < 300; // 5 minutes
        }
        $row['online'] = $online;
        $members[] = $row;
    }
    
    error_log("Processed " . count($members) . " available members");
    
    echo json_encode([
        'status' => 'success', 
        'members' => $members,
        'count' => count($members)
    ]);
    
    $stmt->close();
    
} catch (Exception $e) {
    $error_msg = "Exception: " . $e->getMessage();
    echo json_encode(['status' => 'error', 'message' => $error_msg]);
    error_log("Exception in get_available_members.php: " . $e->getMessage());
}

$conn->close();
?>