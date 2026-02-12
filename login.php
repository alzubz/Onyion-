<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once "db.php";

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
    echo json_encode(["status" => "error", "message" => "Missing email or password"]);
    exit;
}

$stmt = $conn->prepare("SELECT id, full_name, email, role, password_hash FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    if (password_verify($password, $user['password_hash'])) {

        // Generate token
        $token = bin2hex(random_bytes(16));

        // Store token
        $stmt2 = $conn->prepare("INSERT INTO user_tokens (user_id, token) VALUES (?, ?)");
        $stmt2->bind_param("is", $user['id'], $token);
        $stmt2->execute();

// RETURN CORRECT USER DATA
echo json_encode([
    "status" => "success",
    "user" => [
        "id" => $user['id'],
        "studentID" => $user['role'] === 'student' ? $user['id'] : null, // ADD THIS LINE
        "fullName" => $user['full_name'],
        "email" => $user['email'],
        "role" => $user['role']
    ]
]);
        exit;
    }
}

echo json_encode(["status" => "error", "message" => "Invalid email or password"]);
exit;
?>
