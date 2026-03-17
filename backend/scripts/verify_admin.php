<?php
require_once "../config/database.php";

echo "--- CHECKING ADMIN USER ---\n";

$result = $conn->query('SELECT id, first_name, last_name, email, role, is_verified FROM users');
while ($row = $result->fetch_assoc()) {
    echo "ID: " . $row['id'] . "\n";
    echo "Name: " . $row['first_name'] . " " . $row['last_name'] . "\n";
    echo "Email: " . $row['email'] . "\n";
    echo "Role: " . $row['role'] . "\n";
    echo "Verified: " . ($row['is_verified'] ? 'Yes' : 'No') . "\n";
    echo "---\n";
}

$conn->close();
?>