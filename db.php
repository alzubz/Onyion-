<?php
ob_start();          // start output buffering
ini_set('display_errors', 0); // hide PHP warnings/notices
error_reporting(E_ALL);


$host = "localhost";   // usually localhost
$user = "root";        // your MySQL user
$pass = "";            // your MySQL password
$db   = "oniyon";      // your database name

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die(json_encode(["status"=>"error","message"=>"Database connection failed: " . $conn->connect_error]));
}
?>
