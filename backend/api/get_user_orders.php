<?php
header("Content-Type: application/json");
require_once "../config/database.php";
require_once "../utils/response.php";

$user_id = $_GET['user_id'] ?? null;

if (!$user_id) {
    jsonResponse(false, "User ID is required.");
}

try {
    $stmt = $conn->prepare("SELECT id, order_code, total_amount, payment_method, status, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
    jsonResponse(true, "Orders fetched successfully.", ["orders" => $orders]);
} catch (Exception $e) {
    jsonResponse(false, "Error fetching orders: " . $e->getMessage());
}
?>