<?php
session_start();
/**
 * Login API for FreshMart
 */
header("Content-Type: application/json; charset=UTF-8");
error_reporting(0); // Disable all errors for production-ready responses

require_once "../config/database.php";
require_once "../utils/response.php";

// Get raw JSON input
$data = json_decode(file_get_contents("php://input"), true);

$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

if (!$email || !$password) {
    jsonResponse(false, "All fields are required.");
}

// Prepare statement to find user by email (Case insensitive)
$stmt = $conn->prepare("SELECT * FROM users WHERE LOWER(email) = LOWER(?)");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    // Debug help: if password verification fails, log it
    if (password_verify($password, $user['password'])) {
        // Check if user is verified
        if ($user['is_verified'] == 0) {
            jsonResponse(false, "Please verify your email before logging in.", ["email" => $user['email']]);
        }

        $userData = [
            "id" => $user['id'],
            "first_name" => $user['first_name'],
            "last_name" => $user['last_name'],
            "full_name" => $user['first_name'] . " " . $user['last_name'],
            "email" => $user['email'],
            "role" => $user['role'] ?? 'user'
        ];

        $_SESSION['user'] = $userData;

        // Return user data for localStorage (excluding sensitive info)
        jsonResponse(true, "Login successful.", [
            "user" => $userData
        ]);
    } else {
        // Log locally for your troubleshooting
        error_log("Login failed: Password mismatch for email " . $email);
        jsonResponse(false, "Invalid email or password.");
    }
} else {
    // Log locally
    error_log("Login failed: No account found for email " . $email);
    jsonResponse(false, "No account found with that email.");
}
