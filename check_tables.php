<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: text/html; charset=utf-8');
echo "<pre>";

require_once 'db_connect.php';

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "Database connected successfully\n\n";

// Check if channels table exists
$result = $conn->query("SHOW TABLES LIKE 'channels'");
if ($result->num_rows > 0) {
    echo "✓ channels table exists\n";
} else {
    echo "✗ channels table does NOT exist\n";
}

// Check if channel_members table exists
$result = $conn->query("SHOW TABLES LIKE 'channel_members'");
if ($result->num_rows > 0) {
    echo "✓ channel_members table exists\n";
    
    // Show table structure
    $result = $conn->query("DESCRIBE channel_members");
    echo "\nchannel_members table structure:\n";
    while($row = $result->fetch_assoc()) {
        echo "{$row['Field']} - {$row['Type']} - {$row['Null']} - {$row['Key']}\n";
    }
} else {
    echo "✗ channel_members table does NOT exist\n";
    
    // Try to create it
    echo "\nAttempting to create channel_members table...\n";
    $sql = "CREATE TABLE channel_members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        channel_id INT NOT NULL,
        user_id INT NOT NULL,
        joined_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (channel_id) REFERENCES channels(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_channel_member (channel_id, user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($conn->query($sql) === TRUE) {
        echo "✓ channel_members table created successfully\n";
    } else {
        echo "✗ Error creating table: " . $conn->error . "\n";
    }
}

// Check if users table exists
$result = $conn->query("SHOW TABLES LIKE 'users'");
if ($result->num_rows > 0) {
    echo "\n✓ users table exists\n";
    
    // Count users
    $result = $conn->query("SELECT COUNT(*) as count FROM users");
    $row = $result->fetch_assoc();
    echo "Total users: {$row['count']}\n";
} else {
    echo "\n✗ users table does NOT exist\n";
}

// List all channels
echo "\nList of all channels:\n";
$result = $conn->query("SELECT id, name, created_by FROM channels ORDER BY id");
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        echo "ID: {$row['id']}, Name: {$row['name']}, Created by: {$row['created_by']}\n";
    }
} else {
    echo "No channels found\n";
}

echo "</pre>";
$conn->close();
?>