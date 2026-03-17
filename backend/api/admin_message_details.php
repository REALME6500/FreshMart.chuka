<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../config/database.php";
require_once "../utils/response.php";

$id = isset($_GET['id']) ? intval($_GET['id']) : null;

if (!$id) {
    jsonResponse(false, "Message ID is required");
}

try {
    // Fetch message
    $query = "SELECT * FROM contact_messages WHERE id = $id";
    $result = $conn->query($query);
    
    if ($row = $result->fetch_assoc()) {
        // Mark as Read if it was New
        if ($row['status'] === 'New') {
            $conn->query("UPDATE contact_messages SET status = 'Read' WHERE id = $id");
            $row['status'] = 'Read';
        }
        jsonResponse(true, "Message details fetched", ["message" => $row]);
    } else {
        jsonResponse(false, "Message not found");
    }
} catch (Exception $e) {
    jsonResponse(false, "Error: " . $e->getMessage());
}
?>
