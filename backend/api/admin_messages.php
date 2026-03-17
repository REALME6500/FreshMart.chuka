<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../config/database.php";
require_once "../utils/response.php";

try {
    $query = "SELECT id, name, email, phone, subject, status, created_at FROM contact_messages ORDER BY created_at DESC";
    $result = $conn->query($query);
    
    $messages = [];
    while($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
    
    jsonResponse(true, "Messages fetched", ["messages" => $messages]);
} catch (Exception $e) {
    jsonResponse(false, "Failed to fetch messages: " . $e->getMessage());
}
?>
