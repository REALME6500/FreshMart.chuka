<?php
require_once __DIR__ . "/../config/database.php";

echo "--- ADDING ADMIN USER: amontanui55@gmail.com ---\n";

// User details
$first_name = "Admin";
$last_name = "User";
$email = "amontanui55@gmail.com";
$password = "1234567";

// Hash the password
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

echo "Creating admin user: $first_name $last_name ($email)\n";

// Check if user already exists
$checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$checkStmt->bind_param("s", $email);
$checkStmt->execute();
$result = $checkStmt->get_result();

if ($result->num_rows > 0) {
    echo "User already exists. Updating to admin and verified...\n";

    // Update existing user to admin and verified
    $updateStmt = $conn->prepare("UPDATE users SET
        role = 'admin',
        is_verified = 1,
        verification_code = NULL,
        verification_expires = NULL,
        password = ?
        WHERE email = ?");
    $updateStmt->bind_param("ss", $hashedPassword, $email);

    if ($updateStmt->execute()) {
        echo "SUCCESS: User updated to admin and verified!\n";
        echo "Password has been updated.\n";
    } else {
        echo "ERROR: Failed to update user: " . $updateStmt->error . "\n";
    }
    $updateStmt->close();

} else {
    echo "User does not exist. Creating new admin user...\n";

    // Insert new admin user
    $insertStmt = $conn->prepare("INSERT INTO users
        (first_name, last_name, email, password, role, is_verified, verification_code, verification_expires)
        VALUES (?, ?, ?, ?, 'admin', 1, NULL, NULL)");
    $insertStmt->bind_param("ssss", $first_name, $last_name, $email, $hashedPassword);

    if ($insertStmt->execute()) {
        echo "SUCCESS: Admin user created and verified!\n";
        echo "User ID: " . $conn->insert_id . "\n";
    } else {
        echo "ERROR: Failed to create user: " . $insertStmt->error . "\n";
    }
    $insertStmt->close();
}

$checkStmt->close();
$conn->close();

echo "\n--- ADMIN USER SETUP COMPLETE ---\n";
echo "Email: $email\n";
echo "Password: $password\n";
echo "Role: admin\n";
echo "Status: verified\n";
?>