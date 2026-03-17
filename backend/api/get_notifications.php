<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../config/database.php";
require_once "../utils/response.php";

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : null;

if (!$user_id) {
    jsonResponse(false, "User ID is required.");
}

try {
    $query = "SELECT id, title, message, is_read, created_at FROM user_notifications WHERE user_id = ? ORDER BY created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $notifications = [];
    while($row = $result->fetch_assoc()) {
        $notifications[] = $row;
    }
    
    // Also mark as read when fetched if desired, or handle separately
    // $conn->query("UPDATE user_notifications SET is_read = 1 WHERE user_id = $user_id AND is_read = 0");

    jsonResponse(true, "Notifications fetched", ["notifications" => $notifications]);
} catch (Exception $e) {
    jsonResponse(false, "Error: " . $e->getMessage());
}
?>
