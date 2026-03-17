<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../utils/response.php';

session_start();

$order_code = $_GET['order_code'] ?? '';

if (empty($order_code)) {
    jsonResponse(false, 'Order code is required.');
}

try {
    // 1. Fetch Order Basic Details
    $stmt = $conn->prepare("SELECT * FROM orders WHERE order_code = ?");
    $stmt->bind_param("s", $order_code);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();

    if (!$order) {
        jsonResponse(false, 'Order not found.');
    }

    // 2. Fetch Order Items with Product Categories
    $items_query = "
        SELECT 
            oi.*, 
            c.name as category_name 
        FROM order_items oi
        LEFT JOIN products p ON oi.product_id = p.id
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE oi.order_id = ?
    ";
    $stmt_items = $conn->prepare($items_query);
    $stmt_items->bind_param("i", $order['id']);
    $stmt_items->execute();
    $items_result = $stmt_items->get_result();
    
    $items = [];
    while ($item = $items_result->fetch_assoc()) {
        $items[] = $item;
    }

    jsonResponse(true, "Order details fetched.", [
        "order" => $order,
        "items" => $items
    ]);

} catch (Exception $e) {
    jsonResponse(false, 'Error: ' . $e->getMessage());
}
?>