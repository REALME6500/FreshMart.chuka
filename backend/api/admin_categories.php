<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../config/database.php";
require_once "../utils/response.php";

try {
    $query = "SELECT id, name FROM categories ORDER BY id ASC";
    $result = $conn->query($query);

    $categories = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row;
        }
    }

    jsonResponse(true, "Categories fetched successfully.", [
        "categories" => $categories
    ]);

} catch (Exception $e) {
    jsonResponse(false, "Failed to fetch categories: " . $e->getMessage());
}
?>