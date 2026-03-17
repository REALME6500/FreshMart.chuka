<?php
require_once "../config/database.php";

// 1. Identify "Amon mmmm" and set as admin
$target_name = "Amon mmmm";
$name_parts = explode(" ", $target_name);
$first_name = $name_parts[0];
$last_name = $name_parts[1] ?? '';

echo "Searching for user: $first_name $last_name...\n";

// First, set everyone to 'user'
$reset_query = "UPDATE users SET role = 'user'";
if ($conn->query($reset_query)) {
    echo "All users reset to 'user' role.\n";
} else {
    echo "Error resetting roles: " . $conn->error . "\n";
}

// Then, set the specific user to 'admin'
$admin_query = "UPDATE users SET role = 'admin' WHERE first_name = ? AND last_name = ?";
$stmt = $conn->prepare($admin_query);
$stmt->bind_param("ss", $first_name, $last_name);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo "Successfully set '$target_name' as the only admin.\n";
    } else {
        echo "User '$target_name' not found in the database. Checking for case-insensitive match...\n";

        // Try fuzzy match if exact match fails
        $fuzzy_query = "UPDATE users SET role = 'admin' WHERE LOWER(first_name) = LOWER(?) AND LOWER(last_name) = LOWER(?)";
        $stmt_fuzzy = $conn->prepare($fuzzy_query);
        $stmt_fuzzy->bind_param("ss", $first_name, $last_name);
        if ($stmt_fuzzy->execute() && $stmt_fuzzy->affected_rows > 0) {
            echo "Successfully set '$target_name' (fuzzy match) as the only admin.\n";
        } else {
            echo "Could not find user '$target_name'. Please check the name in the database.\n";
            // List users to help identify
            $list = $conn->query("SELECT first_name, last_name, email FROM users");
            echo "Current Users:\n";
            while ($row = $list->fetch_assoc()) {
                echo "- " . $row['first_name'] . " " . $row['last_name'] . " (" . $row['email'] . ")\n";
            }
        }
    }
} else {
    echo "Error updating admin role: " . $stmt->error . "\n";
}

$conn->close();
?>