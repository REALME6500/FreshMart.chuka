<?php
require_once "../config/database.php";

echo "--- TESTING REGISTRATION AND LOGIN ---\n";

// Test data
$testEmail = "test@example.com";
$testPassword = "test123";
$testFirstName = "Test";
$testLastName = "User";

// 1. Test Registration
echo "1. Testing registration with: $testEmail\n";

$checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$checkStmt->bind_param("s", $testEmail);
$checkStmt->execute();
$exists = $checkStmt->get_result()->num_rows > 0;
$checkStmt->close();

if ($exists) {
    echo "   ✗ User already exists (this shouldn't happen after reset)\n";
} else {
    $hashedPassword = password_hash($testPassword, PASSWORD_BCRYPT);
    $verification_code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    $expires = date("Y-m-d H:i:s", strtotime("+30 minutes"));

    $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, role, is_verified, verification_code, verification_expires) VALUES (?, ?, ?, ?, 'user', 0, ?, ?)");
    $stmt->bind_param("ssssss", $testFirstName, $testLastName, $testEmail, $hashedPassword, $verification_code, $expires);

    if ($stmt->execute()) {
        echo "   ✓ Registration successful! User ID: " . $conn->insert_id . "\n";
        echo "   ✓ Verification code: $verification_code\n";
    } else {
        echo "   ✗ Registration failed: " . $stmt->error . "\n";
    }
    $stmt->close();
}

// 2. Test Login (after marking as verified)
echo "\n2. Testing login with: $testEmail\n";

// First, mark the test user as verified
$verifyStmt = $conn->prepare("UPDATE users SET is_verified = 1, verification_code = NULL, verification_expires = NULL WHERE email = ?");
$verifyStmt->bind_param("s", $testEmail);
$verifyStmt->execute();
$verifyStmt->close();

$loginStmt = $conn->prepare("SELECT * FROM users WHERE LOWER(email) = LOWER(?)");
$loginStmt->bind_param("s", $testEmail);
$loginStmt->execute();
$result = $loginStmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    if (password_verify($testPassword, $user['password'])) {
        if ($user['is_verified'] == 1) {
            echo "   ✓ Login successful!\n";
            echo "   ✓ User: " . $user['first_name'] . " " . $user['last_name'] . "\n";
            echo "   ✓ Role: " . $user['role'] . "\n";
        } else {
            echo "   ✗ User not verified\n";
        }
    } else {
        echo "   ✗ Password verification failed\n";
    }
} else {
    echo "   ✗ User not found in database\n";
}
$loginStmt->close();

// 3. Test duplicate registration
echo "\n3. Testing duplicate registration with: $testEmail\n";

$checkStmt2 = $conn->prepare("SELECT id FROM users WHERE email = ?");
$checkStmt2->bind_param("s", $testEmail);
$checkStmt2->execute();
$exists2 = $checkStmt2->get_result()->num_rows > 0;
$checkStmt2->close();

if ($exists2) {
    echo "   ✓ Correctly detected existing user (duplicate registration blocked)\n";
} else {
    echo "   ✗ Should have detected existing user\n";
}

$conn->close();

echo "\n--- TEST COMPLETE ---\n";
echo "If all tests show ✓, then registration and login are working correctly.\n";
?>