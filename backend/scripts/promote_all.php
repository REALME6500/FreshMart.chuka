<?php
require_once "../config/database.php";

echo "--- PROMOTING ALL USERS TO ADMIN FOR TESTING ---\n";

$sql = "UPDATE users SET role = 'admin'";

if ($conn->query($sql)) {
    echo "SUCCESS: All users are now admins.\n";
} else {
    echo "ERROR: " . $conn->error . "\n";
}

$conn->close();
?>