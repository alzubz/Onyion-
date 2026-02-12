<?php
require 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

$stmt = $conn->prepare("UPDATE chat_channels SET name=?, updated_at=NOW() WHERE id=?");
$stmt->bind_param("si", $data['name'], $data['channel_id']);
$stmt->execute();

echo json_encode(["status" => "success"]);
