<?php
require_once "../config/database.php";

echo "--- DETAILED USER CHECK ---\n";

$result = $conn->query("SELECT id, first_name, last_name, email, role, is_verified, created_at FROM users ORDER BY id");
$userCount = 0;

while ($row = $result->fetch_assoc()) {
    $userCount++;
    echo "\n--- USER #$userCount ---\n";
    echo "ID: " . $row['id'] . "\n";
    echo "Name: " . $row['first_name'] . " " . $row['last_name'] . "\n";
    echo "Email: " . $row['email'] . "\n";
    echo "Role: " . $row['role'] . "\n";
    echo "Verified: " . ($row['is_verified'] ? 'Yes' : 'No') . "\n";
    echo "Created: " . $row['created_at'] . "\n";
}

echo "\n--- SUMMARY ---\n";
echo "Total users: $userCount\n";

if ($userCount == 0) {
    echo "No users found in database.\n";
}

$conn->close();
?>