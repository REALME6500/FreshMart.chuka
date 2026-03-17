<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../config/database.php";
require_once "../utils/response.php";

$data = json_decode(file_get_contents("php://input"), true);

$email = trim($data['email'] ?? '');
$code = trim($data['code'] ?? '');

if (!$email || !$code) {
    jsonResponse(false, "Email and verification code are required.");
}

// 1. Check if the code is correct and not expired
$stmt = $conn->prepare("SELECT id, verification_expires FROM users WHERE email = ? AND verification_code = ?");
$stmt->bind_param("ss", $email, $code);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    jsonResponse(false, "Invalid verification code.");
}

$user = $result->fetch_assoc();

// 2. Check Expiration
$now = new DateTime();
$expiry = new DateTime($user['verification_expires']);

if ($now > $expiry) {
    jsonResponse(false, "Verification code has expired. Please register again.");
}

// 3. Mark as Verified
$update = $conn->prepare("UPDATE users SET is_verified = 1, verification_code = NULL, verification_expires = NULL WHERE id = ?");
$update->bind_param("i", $user['id']);

if ($update->execute()) {
    jsonResponse(true, "Email verified successfully! You can now log in.");
} else {
    jsonResponse(false, "Database error. Failed to verify email.");
}
?>