<?php
// get_members.php - Get all users except the current user
require 'db.php';

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");

$exclude_id = isset($_GET['exclude_id']) ? intval($_GET['exclude_id']) : 0;
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';

// Get online users (users active in last 5 minutes)
$online_threshold = date('Y-m-d H:i:s', strtotime('-5 minutes'));

$query = "SELECT id, full_name, email, role, last_seen, 
          CASE WHEN last_seen >= '$online_threshold' THEN 1 ELSE 0 END as online 
          FROM users WHERE id != ?";

if (!empty($search)) {
    $query .= " AND (full_name LIKE '%$search%' OR email LIKE '%$search%' OR role LIKE '%$search%')";
}

$query .= " ORDER BY online DESC, full_name ASC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $exclude_id);
$stmt->execute();
$result = $stmt->get_result();

$members = [];
while($row = $result->fetch_assoc()) {
    $members[] = $row;
}

if (count($members) > 0) {
    echo json_encode(['status' => 'success', 'members' => $members]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'No members found']);
}

$conn->close();
?>