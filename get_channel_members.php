<?php
// Enable all error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

header('Content-Type: application/json');

// Log the request
error_log("GET get_channel_members.php called with channel_id: " . ($_GET['channel_id'] ?? 'not set'));

// Check if required parameter is set
if (!isset($_GET['channel_id']) || empty($_GET['channel_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Channel ID is required']);
    error_log("Error: Channel ID not provided");
    exit;
}

$channel_id = intval($_GET['channel_id']);
error_log("Channel ID after parsing: $channel_id");

if ($channel_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid channel ID']);
    error_log("Error: Invalid channel ID: $channel_id");
    exit;
}

// Include database connection
require_once 'db.php';

// Check connection
if ($conn->connect_error) {
    $error_msg = "Connection failed: " . $conn->connect_error;
    echo json_encode(['status' => 'error', 'message' => $error_msg]);
    error_log("Database connection error: " . $conn->connect_error);
    exit;
}

error_log("Database connected successfully");

try {
    // First, let's check if the channel exists in chat_channels table
    $check_channel_sql = "SELECT id, name FROM chat_channels WHERE id = ?";
    $check_stmt = $conn->prepare($check_channel_sql);
    
    if (!$check_stmt) {
        $error_msg = "Prepare failed: " . $conn->error;
        echo json_encode(['status' => 'error', 'message' => $error_msg]);
        error_log("Prepare failed for channel check: " . $conn->error);
        exit;
    }
    
    $check_stmt->bind_param("i", $channel_id);
    $check_stmt->execute();
    $channel_result = $check_stmt->get_result();
    
    if ($channel_result->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'Channel not found']);
        error_log("Channel not found with ID: $channel_id");
        $check_stmt->close();
        exit;
    }
    
    $check_stmt->close();
    
    // Now get the channel members - check if channel_members table exists
    // First, let's check if the channel_members table exists
    $check_table_sql = "SHOW TABLES LIKE 'channel_members'";
    $table_result = $conn->query($check_table_sql);
    
    if ($table_result->num_rows === 0) {
        // Table doesn't exist, create it
        error_log("channel_members table doesn't exist. Creating it...");
        
        $create_table_sql = "CREATE TABLE IF NOT EXISTS channel_members (
            id INT AUTO_INCREMENT PRIMARY KEY,
            channel_id INT NOT NULL,
            user_id INT NOT NULL,
            joined_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (channel_id) REFERENCES chat_channels(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE KEY unique_channel_member (channel_id, user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        if ($conn->query($create_table_sql) === TRUE) {
            error_log("channel_members table created successfully");
        } else {
            $error_msg = "Failed to create channel_members table: " . $conn->error;
            echo json_encode(['status' => 'error', 'message' => $error_msg]);
            error_log($error_msg);
            exit;
        }
    }
    
    // Get channel members
    $sql = "SELECT u.id, u.full_name, u.role, u.last_seen 
            FROM users u 
            JOIN channel_members cm ON u.id = cm.user_id 
            WHERE cm.channel_id = ? 
            ORDER BY u.full_name";
    
    error_log("Executing SQL: $sql with channel_id: $channel_id");
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        $error_msg = "Prepare failed: " . $conn->error;
        echo json_encode(['status' => 'error', 'message' => $error_msg]);
        error_log("Prepare failed: " . $conn->error);
        exit;
    }
    
    $stmt->bind_param("i", $channel_id);
    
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
    
    error_log("Processed " . count($members) . " members");
    
    echo json_encode([
        'status' => 'success', 
        'members' => $members,
        'count' => count($members)
    ]);
    
    $stmt->close();
    
} catch (Exception $e) {
    $error_msg = "Exception: " . $e->getMessage();
    echo json_encode(['status' => 'error', 'message' => $error_msg]);
    error_log("Exception in get_channel_members.php: " . $e->getMessage());
}

$conn->close();
?>