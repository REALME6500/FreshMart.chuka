<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../config/database.php";
require_once "../utils/response.php";

try {
    $query = "SELECT id, first_name, last_name, email, role, created_at FROM users WHERE role = 'user' ORDER BY created_at DESC";
    $result = $conn->query($query);

    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }

    jsonResponse(true, "Users fetched", ["users" => $users]);

} catch (Exception $e) {
    jsonResponse(false, "Failed to fetch users: " . $e->getMessage());
}
?>