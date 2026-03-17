<?php
require_once "backend/config/database.php";

// 1. Add user_id to contact_messages if not exists
$check = $conn->query("SHOW COLUMNS FROM contact_messages LIKE 'user_id'");
if ($check->num_rows == 0) {
    if ($conn->query("ALTER TABLE contact_messages ADD COLUMN user_id INT NULL AFTER id")) {
        echo "Added user_id to contact_messages.\n";
        $conn->query("ALTER TABLE contact_messages ADD FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL");
    }
}

// 2. Create user_notifications table
$conn->query("CREATE TABLE IF NOT EXISTS user_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)");
echo "Table user_notifications ready.\n";
?>
