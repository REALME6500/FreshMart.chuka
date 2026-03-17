<?php
require_once "../config/database.php";

echo "--- CHECKING ADMIN USERS ---\n";

$sql = "SELECT id, first_name, last_name, email, role FROM users";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    echo "ID | Name | Email | Role\n";
    echo "---------------------------\n";
    while ($row = $result->fetch_assoc()) {
        echo $row['id'] . " | " . $row['first_name'] . " " . $row['last_name'] . " | " . $row['email'] . " | " . $row['role'] . "\n";
    }
} else {
    echo "No users found in database.\n";
}

$conn->close();
?>