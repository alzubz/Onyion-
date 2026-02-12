<?php
header('Content-Type: application/json');
require_once "db.php"; // your DB connection

$userId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$userId) {
    echo json_encode(['status' => 'error', 'message' => 'No teacher ID provided']);
    exit;
}

$conn = new mysqli("localhost", "root", "", "oniyon");
if ($conn->connect_error) {
    echo json_encode(['status' => 'error', 'message' => $conn->connect_error]);
    exit;
}

$stmt = $conn->prepare("SELECT full_name FROM users WHERE id=? AND role='teacher'");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo json_encode([
        'status' => 'success',
        'teacher' => [
            'full_name' => $row['full_name']   // Use full_name instead
        ]
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Teacher not found']);
}

$stmt->close();
$conn->close();
