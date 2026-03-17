<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../config/database.php";
require_once "../utils/response.php";

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : null;

if (!$user_id) {
    jsonResponse(false, "User ID is required.");
}

try {
    $query = "UPDATE user_notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        jsonResponse(true, "Notifications marked as read.");
    } else {
        jsonResponse(false, "Update failed.");
    }
} catch (Exception $e) {
    jsonResponse(false, "Error: " . $e->getMessage());
}
?>
