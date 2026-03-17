<?php
require_once "../config/database.php";

echo "--- RESETTING USERS TABLE ---\n";

// Option 1: Clear all users except admin
echo "Clearing all non-admin users...\n";
$deleteNonAdmin = "DELETE FROM users WHERE role != 'admin'";
if ($conn->query($deleteNonAdmin)) {
    echo "✓ Non-admin users cleared.\n";
} else {
    echo "✗ Error clearing users: " . $conn->error . "\n";
}

// Option 2: Or completely reset the users table (uncomment if needed)
// $resetTable = "TRUNCATE TABLE users";
// if ($conn->query($resetTable)) {
//     echo "✓ Users table completely reset.\n";
// } else {
//     echo "✗ Error resetting table: " . $conn->error . "\n";
// }

echo "\n--- CURRENT USERS AFTER RESET ---\n";
$result = $conn->query("SELECT id, first_name, last_name, email, role, is_verified FROM users");
while ($row = $result->fetch_assoc()) {
    echo "- " . $row['email'] . " (" . $row['role'] . ", " . ($row['is_verified'] ? 'verified' : 'unverified') . ")\n";
}

$conn->close();

echo "\n--- RESET COMPLETE ---\n";
echo "You can now register new users.\n";
echo "Admin user (amontanui55@gmail.com) is preserved.\n";
?>