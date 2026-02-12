<?php
require 'db.php';

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");

$exclude_id = isset($_GET['exclude_id']) ? intval($_GET['exclude_id']) : 0;

// Get all users except the excluded one
$query = "SELECT id, full_name, email, role, last_seen FROM users WHERE id != ? ORDER BY full_name ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $exclude_id);
$stmt->execute();
$result = $stmt->get_result();

$users = [];
while($row = $result->fetch_assoc()) {
    $users[] = $row;
}

if (count($users) > 0) {
    echo json_encode(['status' => 'success', 'users' => $users]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'No users found']);
}

$conn->close();
?>