<?php
header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . "/../../vendor/autoload.php";
require_once "../config/database.php";
require_once "../utils/response.php";

try {
    $orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : null;
    $checkoutRequestId = $_GET['checkout_request_id'] ?? '';

    if (!$orderId || !$checkoutRequestId) {
        jsonResponse(false, "Order ID and checkout request ID are required");
        exit;
    }

    // Get payment status from database
    $stmt = $conn->prepare("
        SELECT p.status, p.receipt_number, p.transaction_date, o.order_code
        FROM payments p
        JOIN orders o ON p.order_id = o.id
        WHERE p.order_id = ? AND p.checkout_request_id = ?
    ");
    $stmt->bind_param("is", $orderId, $checkoutRequestId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        jsonResponse(false, "Payment record not found");
        exit;
    }

    $payment = $result->fetch_assoc();

    jsonResponse(true, "Payment status retrieved", [
        "status" => $payment['status'],
        "receipt_number" => $payment['receipt_number'],
        "transaction_date" => $payment['transaction_date'],
        "order_code" => $payment['order_code']
    ]);

} catch (Exception $e) {
    jsonResponse(false, "Error checking payment status: " . $e->getMessage());
}
?>