<?php
require_once "../config/database.php";

echo "--- UPDATING ORDERS TABLE SCHEMA ---\n";

// Comprehensive alteration to add all missing columns
$sql_alter = "ALTER TABLE orders 
    ADD COLUMN IF NOT EXISTS order_code VARCHAR(20) UNIQUE AFTER id, 
    ADD COLUMN IF NOT EXISTS delivery_name VARCHAR(255) AFTER payment_method,
    ADD COLUMN IF NOT EXISTS delivery_phone VARCHAR(50) AFTER delivery_name,
    ADD COLUMN IF NOT EXISTS delivery_address TEXT AFTER delivery_phone,
    ADD COLUMN IF NOT EXISTS status ENUM('Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled') DEFAULT 'Pending' AFTER delivery_address";

try {
    if ($conn->query($sql_alter)) {
        echo "SUCCESS: Orders table columns updated successfully!\n";
    } else {
        echo "DATABASE ERROR: " . $conn->error . "\n";
    }
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

$conn->close();
?>