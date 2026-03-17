<?php
require_once "../config/database.php";

echo "--- UPDATING USERS TABLE FOR ADMIN ROLE ---\n";

$sql_alter = "ALTER TABLE users 
    ADD COLUMN IF NOT EXISTS role ENUM('user', 'admin') DEFAULT 'user' AFTER password";

try {
    if ($conn->query($sql_alter)) {
        echo "SUCCESS: Users table updated with role column!\n";

        // Check if we have any users, if so, make the first one an admin for testing if no admin exists
        $check_admin = "SELECT id FROM users WHERE role = 'admin' LIMIT 1";
        $result = $conn->query($check_admin);

        if ($result && $result->num_rows == 0) {
            $promote_sql = "UPDATE users SET role = 'admin' ORDER BY id ASC LIMIT 1";
            if ($conn->query($promote_sql)) {
                echo "INFO: First user in database has been promoted to Admin for setup.\n";
            }
        }
    } else {
        echo "DATABASE ERROR: " . $conn->error . "\n";
    }
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

$conn->close();
?>