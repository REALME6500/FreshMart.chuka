<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../config/database.php";
require_once "../utils/response.php";

// Log request for debugging
file_put_contents("contact_debug.log", "[" . date("Y-m-d H:i:s") . "] Request received\n", FILE_APPEND);

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    file_put_contents("contact_debug.log", "[" . date("Y-m-d H:i:s") . "] Invalid method: " . $_SERVER['REQUEST_METHOD'] . "\n", FILE_APPEND);
    jsonResponse(false, "Invalid request method");
}

// Get POST data
$input = file_get_contents("php://input");
file_put_contents("contact_debug.log", "[" . date("Y-m-d H:i:s") . "] Input: " . $input . "\n", FILE_APPEND);

$data = json_decode($input, true);

// If not JSON, try $_POST
if (!$data) {
    $data = $_POST;
    file_put_contents("contact_debug.log", "[" . date("Y-m-d H:i:s") . "] Fallback to POST: " . json_encode($_POST) . "\n", FILE_APPEND);
}

$name = isset($data['name']) ? $conn->real_escape_string($data['name']) : null;
$email = isset($data['email']) ? $conn->real_escape_string($data['email']) : null;
$phone = isset($data['phone']) ? $conn->real_escape_string($data['phone']) : null;
$subject = isset($data['subject']) ? $conn->real_escape_string($data['subject']) : null;
$message = isset($data['message']) ? $conn->real_escape_string($data['message']) : null;

if (!$name || !$email || !$subject || !$message) {
    file_put_contents("contact_debug.log", "[" . date("Y-m-d H:i:s") . "] Validation failed: missing fields\n", FILE_APPEND);
    jsonResponse(false, "Please fill in all required fields.");
}

$query = "INSERT INTO contact_messages (name, email, phone, subject, message) 
          VALUES ('$name', '$email', '$phone', '$subject', '$message')";

if ($conn->query($query)) {
    file_put_contents("contact_debug.log", "[" . date("Y-m-d H:i:s") . "] SUCCESS: Message saved\n", FILE_APPEND);
    jsonResponse(true, "Thank you for your message! We'll get back to you within 24 hours.");
} else {
    file_put_contents("contact_debug.log", "[" . date("Y-m-d H:i:s") . "] DB ERROR: " . $conn->error . "\n", FILE_APPEND);
    jsonResponse(false, "Failed to save message: " . $conn->error);
}
?>
