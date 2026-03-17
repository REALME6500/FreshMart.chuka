<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../config/database.php";
require_once "../utils/response.php";

try {
    $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 100;

    $query = "SELECT * FROM orders ORDER BY created_at DESC LIMIT ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }

    jsonResponse(true, "Orders fetched", ["orders" => $orders]);

} catch (Exception $e) {
    jsonResponse(false, "Failed to fetch orders: " . $e->getMessage());
}
?>