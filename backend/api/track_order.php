<?php
header("Content-Type: application/json");
require_once "../config/database.php";
require_once "../utils/response.php";

$order_code = trim($_GET['order_code'] ?? '');

if (!$order_code) {
    jsonResponse(false, "Order code is required.");
}

try {
    $stmt = $conn->prepare("SELECT id, order_code, total_amount, payment_method, status, created_at FROM orders WHERE order_code = ?");
    $stmt->bind_param("s", $order_code);
    $stmt->execute();
    $result = $stmt->get_result();
    $order = $result->fetch_assoc();

    if ($order) {
        // Fetch order items too
        $stmtItems = $conn->prepare("SELECT product_name, price, quantity FROM order_items WHERE order_id = ?");
        $stmtItems->bind_param("i", $order['id']);
        $stmtItems->execute();
        $itemsResult = $stmtItems->get_result();
        $items = [];
        while ($row = $itemsResult->fetch_assoc()) {
            $items[] = $row;
        }
        $order['items'] = $items;
        jsonResponse(true, "Order found.", ["order" => $order]);
    } else {
        jsonResponse(false, "Order not found. Please check your code.");
    }
} catch (Exception $e) {
    jsonResponse(false, "Error tracking order: " . $e->getMessage());
}
?>