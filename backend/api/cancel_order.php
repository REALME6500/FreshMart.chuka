<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../config/database.php";
require_once "../utils/response.php";

$data = json_decode(file_get_contents("php://input"), true);
$order_id = $data['order_id'] ?? null;
$user_id = $data['user_id'] ?? null;

if (!$order_id || !$user_id) {
    jsonResponse(false, "Invalid request. Missing order ID or user ID.");
}

try {
    // 1. Check if the order exists and belongs to the user
    $stmt = $conn->prepare("SELECT created_at, status FROM orders WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $order = $result->fetch_assoc();

    if (!$order) {
        jsonResponse(false, "Order not found.");
    }

    // 2. Prevent cancellation if already cancelled or already processing
    if ($order['status'] === 'Cancelled') {
        jsonResponse(false, "Order is already cancelled.");
    }
    
    // If admin has already started processing, don't allow customer to cancel
    if ($order['status'] !== 'Pending') {
        jsonResponse(false, "Order cannot be cancelled as it is already being " . strtolower($order['status']) . ".");
    }

    // 3. Check time difference (15 minutes)
    $createdAt = strtotime($order['created_at']);
    $currentTime = time();
    $diffInSeconds = $currentTime - $createdAt;
    $diffInMinutes = $diffInSeconds / 60;

    if ($diffInMinutes > 15) {
        jsonResponse(false, "The 15-minute cancellation window has passed. Please contact support.");
    }

    $conn->begin_transaction();

    // 4. Update status to 'Cancelled'
    $updateStmt = $conn->prepare("UPDATE orders SET status = 'Cancelled' WHERE id = ?");
    $updateStmt->bind_param("i", $order_id);
    $updateStmt->execute();

    // 5. Restore stock for each item in the order
    $itemsStmt = $conn->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
    $itemsStmt->bind_param("i", $order_id);
    $itemsStmt->execute();
    $itemsResult = $itemsStmt->get_result();

    $restoreStmt = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");

    while ($item = $itemsResult->fetch_assoc()) {
        $restoreStmt->bind_param("ii", $item['quantity'], $item['product_id']);
        $restoreStmt->execute();
    }

    $conn->commit();
    jsonResponse(true, "Your order has been cancelled successfully, and items have been returned to stock.");

} catch (Exception $e) {
    jsonResponse(false, "Error: " . $e->getMessage());
}
?>
