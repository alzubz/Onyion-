<?php
require 'db.php';

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");

// Test if table exists
$tableCheck = $conn->query("SHOW TABLES LIKE 'direct_messages'");
if ($tableCheck->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'direct_messages table does not exist']);
    exit();
}

// Test database connection
if ($conn->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit();
}



// Test if users table has data
$usersCheck = $conn->query("SELECT COUNT(*) as count FROM users");
$usersCount = $usersCheck->fetch_assoc()['count'];

echo json_encode([
    'status' => 'success',
    'message' => 'DM backend is working',
    'direct_messages_table_exists' => true,
    'users_count' => $usersCount,
    'database' => 'Connected successfully'
]);
?>