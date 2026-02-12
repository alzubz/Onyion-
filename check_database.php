<?php
require 'db.php';

echo "<h2>Checking Database Structure</h2>";

// Check if tables exist
$tables = ['chat_channels', 'channel_members', 'students', 'teachers'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows > 0) {
        echo "<p style='color:green'>✓ Table '$table' exists</p>";
    } else {
        echo "<p style='color:red'>✗ Table '$table' does NOT exist</p>";
    }
}

echo "<h3>Checking chat_channels table structure:</h3>";
$result = $conn->query("DESCRIBE chat_channels");
if ($result) {
    echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>$value</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
}

echo "<h3>Checking channel_members table structure:</h3>";
$result = $conn->query("DESCRIBE channel_members");
if ($result) {
    echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>$value</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
}

echo "<h3>Checking if student is in any channels:</h3>";
$student_id = 1; // Change this to test a specific student ID
$result = $conn->query("SELECT * FROM channel_members WHERE user_id = $student_id");
if ($result->num_rows > 0) {
    echo "<p style='color:green'>✓ Student $student_id is in " . $result->num_rows . " channels</p>";
    echo "<table border='1'><tr><th>ID</th><th>Channel ID</th><th>User ID</th><th>Joined At</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['channel_id']}</td>";
        echo "<td>{$row['user_id']}</td>";
        echo "<td>{$row['joined_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color:red'>✗ Student $student_id is NOT in any channels</p>";
}

echo "<h3>Available chat_channels:</h3>";
$result = $conn->query("SELECT id, name, created_by, created_at FROM chat_channels WHERE is_deleted = 0");
if ($result->num_rows > 0) {
    echo "<table border='1'><tr><th>ID</th><th>Name</th><th>Created By</th><th>Created At</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['name']}</td>";
        echo "<td>{$row['created_by']}</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No channels available</p>";
}

$conn->close();
?>