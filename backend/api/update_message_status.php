<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../config/database.php";
require_once "../utils/response.php";

$data = json_decode(file_get_contents("php://input"), true);
$id = isset($data['id']) ? intval($data['id']) : null;
$status = isset($data['status']) ? $conn->real_escape_string($data['status']) : null;

if (!$id || !$status) {
    jsonResponse(false, "ID and status are required");
}

try {
    $query = "UPDATE contact_messages SET status = '$status' WHERE id = $id";
    if ($conn->query($query)) {
        jsonResponse(true, "Message status updated successfully");
    } else {
        jsonResponse(false, "Failed to update status");
    }
} catch (Exception $e) {
    jsonResponse(false, "Error: " . $e->getMessage());
}
?>
