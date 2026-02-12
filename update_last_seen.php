<?php
header('Content-Type: application/json');

$conn = new mysqli("localhost", "root", "", "oniyon");
if ($conn->connect_error) {
    echo json_encode(['status'=>'error','message'=>$conn->connect_error]);
    exit;
}

if (!isset($_GET['user_id'])) {
    echo json_encode(['status'=>'error','message'=>'Missing user_id']);
    exit;
}

$userId = intval($_GET['user_id']);

$stmt = $conn->prepare("UPDATE users SET last_seen = NOW() WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();

echo json_encode(['status'=>'success','updated'=> $stmt->affected_rows]);

$stmt->close();
$conn->close();
