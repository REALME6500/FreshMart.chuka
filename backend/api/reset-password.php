<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../config/database.php";
require_once "../utils/response.php";

$data = json_decode(file_get_contents("php://input"), true);

$token = trim($data['token'] ?? '');
$password = $data['password'] ?? '';
$confirmPassword = $data['confirm_password'] ?? '';

if (!$token || !$password || !$confirmPassword) {
    jsonResponse(false, "All fields are required.");
}

if ($password !== $confirmPassword) {
    jsonResponse(false, "Passwords do not match.");
}

// 1. Validate Token
$stmt = $conn->prepare("SELECT id, reset_expires FROM users WHERE reset_token = ?");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    jsonResponse(false, "Invalid or expired reset token.");
}

$user = $result->fetch_assoc();

// 2. Check Expiration
$now = new DateTime();
$expiry = new DateTime($user['reset_expires']);

if ($now > $expiry) {
    jsonResponse(false, "Reset link has expired.");
}

// 3. Hash New Password
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

// 4. Update Password and Clear Token
$update = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
$update->bind_param("si", $hashedPassword, $user['id']);

if ($update->execute()) {
    jsonResponse(true, "Password reset successful! You can now log in.");
} else {
    jsonResponse(false, "Database error. Failed to reset password.");
}
?>