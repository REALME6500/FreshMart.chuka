<?php
require_once "../config/database.php";

echo "--- UPDATING USERS TABLE WITH ADMIN COLUMNS ---\n";

$sql = "ALTER TABLE users
    ADD COLUMN IF NOT EXISTS role ENUM('user', 'admin') DEFAULT 'user' AFTER password,
    ADD COLUMN IF NOT EXISTS is_verified TINYINT(1) DEFAULT 0 AFTER role,
    ADD COLUMN IF NOT EXISTS verification_code VARCHAR(255) NULL AFTER is_verified,
    ADD COLUMN IF NOT EXISTS verification_expires DATETIME NULL AFTER verification_code";

if ($conn->query($sql)) {
    echo "SUCCESS: Users table updated with admin columns!\n";
} else {
    echo "ERROR: " . $conn->error . "\n";
}

$conn->close();
?>