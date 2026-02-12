<?php

header("Access-Control-Allow-Headers: Content-Type, X-Requested-With, Authorization");


ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

/* CORS */
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

/* Preflight check */
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once "db.php";

if (!$conn) {
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit;
}

/* Log POST data for debugging */
file_put_contents("debug.log", "POST: ".print_r($_POST,true)."\n", FILE_APPEND);

/* Collect POST data */
$fullName = trim($_POST["fullName"] ?? "");
$email    = trim($_POST["email"] ?? "");
$role     = trim($_POST["role"] ?? "");
$password = $_POST["password"] ?? "";
$adminKeyInput = $_POST["adminKey"] ?? "";

$REAL_ADMIN_KEY = "121212";

/* Validation */
if ($fullName === "" || $email === "" || $role === "" || $password === "") {
    echo json_encode(["status" => "error", "message" => "Missing required fields"]);
    exit;
}

if ($role === "admin" && $adminKeyInput !== $REAL_ADMIN_KEY) {
    echo json_encode(["status" => "error", "message" => "Invalid admin key"]);
    exit;
}

/* Hash password */
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

/* Check email */
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
if (!$stmt) {
    echo json_encode(["status" => "error", "message" => "Prepare failed: ".$conn->error]);
    exit;
}
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Email already registered"]);
    exit;
}
$stmt->close();

/* Insert user */
$stmt = $conn->prepare("INSERT INTO users (full_name,email,password_hash,role,created_at) VALUES (?,?,?,?,NOW())");
if (!$stmt) {
    echo json_encode(["status" => "error", "message" => "Prepare failed: ".$conn->error]);
    exit;
}

$stmt->bind_param("ssss", $fullName, $email, $passwordHash, $role);
if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Registration successful"]);
} else {
    echo json_encode(["status" => "error", "message" => "Execute failed: ".$stmt->error]);
}

$stmt->close();
$conn->close();
?>
