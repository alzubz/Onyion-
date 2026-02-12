<?php
require 'db.php';

$student_id = 1; // Change this to the actual student ID

echo "<h2>Debug Student Channels for Student ID: $student_id</h2>";

// Check student exists
$result = $conn->query("SELECT * FROM students WHERE id = $student_id");
if ($result->num_rows > 0) {
    $student = $result->fetch_assoc();
    echo "<p style='color:green'>✓ Student found: {$student['full_name']}</p>";
} else {
    echo "<p style='color:red'>✗ Student not found</p>";
    exit;
}

// Check channel_members entries
echo "<h3>Checking channel_members table:</h3>";
$result = $conn->query("SELECT * FROM channel_members WHERE user_id = $student_id");
if ($result->num_rows > 0) {
    echo "<p style='color:green'>✓ Student is in " . $result->num_rows . " channels</p>";
    echo "<table border='1'>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr><td>Channel ID: {$row['channel_id']}</td><td>Joined: {$row['joined_at']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color:red'>✗ Student not found in channel_members table</p>";
}

// Check chat_channels directly
echo "<h3>Available chat_channels:</h3>";
$result = $conn->query("SELECT * FROM chat_channels WHERE is_deleted = 0");
if ($result->num_rows > 0) {
    echo "<table border='1'><tr><th>ID</th><th>Name</th><th>Created By</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['name']}</td>";
        echo "<td>{$row['created_by']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No channels available</p>";
}

// Show table structure
echo "<h3>Table Structure for channel_members:</h3>";
$result = $conn->query("DESCRIBE channel_members");
echo "<table border='1'>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    foreach ($row as $value) {
        echo "<td>$value</td>";
    }
    echo "</tr>";
}
echo "</table>";

$conn->close();
?>