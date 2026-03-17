<?php
header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . "/../../vendor/autoload.php";
require_once "../config/database.php";
require_once "../utils/response.php";

try {
    // Get the callback data from M-Pesa
    $callbackData = json_decode(file_get_contents("php://input"), true);

    if (!$callbackData) {
        http_response_code(400);
        jsonResponse(false, "Invalid callback data");
        exit;
    }

    // Log the callback for debugging
    error_log("M-Pesa Callback: " . json_encode($callbackData));

    // Extract relevant data
    $stkCallback = $callbackData['Body']['stkCallback'] ?? null;

    if (!$stkCallback) {
        http_response_code(400);
        jsonResponse(false, "Invalid STK callback structure");
        exit;
    }

    $merchantRequestId = $stkCallback['MerchantRequestID'] ?? '';
    $checkoutRequestId = $stkCallback['CheckoutRequestID'] ?? '';
    $resultCode = $stkCallback['ResultCode'] ?? null;
    $resultDesc = $stkCallback['ResultDesc'] ?? '';
    $callbackMetadata = $stkCallback['CallbackMetadata'] ?? null;

    // Extract transaction details if payment was successful
    $receiptNumber = null;
    $transactionDate = null;
    $phoneNumber = null;

    if ($resultCode == 0 && $callbackMetadata) {
        foreach ($callbackMetadata['Item'] as $item) {
            switch ($item['Name']) {
                case 'MpesaReceiptNumber':
                    $receiptNumber = $item['Value'];
                    break;
                case 'TransactionDate':
                    // Convert to MySQL datetime format
                    $transactionDate = date('Y-m-d H:i:s', strtotime($item['Value']));
                    break;
                case 'PhoneNumber':
                    $phoneNumber = $item['Value'];
                    break;
            }
        }
    }

    // Find the order using checkout_request_id
    $stmt = $conn->prepare("SELECT id, order_code, total_amount FROM orders WHERE mpesa_checkout_request_id = ?");
    $stmt->bind_param("s", $checkoutRequestId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        http_response_code(404);
        jsonResponse(false, "Order not found for checkout request ID: " . $checkoutRequestId);
        exit;
    }

    $order = $result->fetch_assoc();
    $orderId = $order['id'];
    $orderCode = $order['order_code'];

    // Update payment record
    $paymentStatus = ($resultCode == 0) ? 'Completed' : 'Failed';

    $updatePayment = $conn->prepare("
        UPDATE payments SET
            result_code = ?,
            result_desc = ?,
            receipt_number = ?,
            transaction_date = ?,
            status = ?,
            updated_at = NOW()
        WHERE checkout_request_id = ?
    ");
    $updatePayment->bind_param("ssssss", $resultCode, $resultDesc, $receiptNumber, $transactionDate, $paymentStatus, $checkoutRequestId);
    $updatePayment->execute();

    // Update order status
    $orderStatus = ($resultCode == 0) ? 'Processing' : 'Cancelled';

    $updateOrder = $conn->prepare("
        UPDATE orders SET
            status = ?,
            payment_status = ?,
            mpesa_receipt_number = ?,
            mpesa_transaction_date = ?
        WHERE id = ?
    ");
    $updateOrder->bind_param("ssssi", $orderStatus, $paymentStatus, $receiptNumber, $transactionDate, $orderId);
    $updateOrder->execute();

    // Log the result
    error_log("Payment processed - Order: $orderCode, Status: $paymentStatus, Result: $resultDesc");

    // Return success response to M-Pesa
    jsonResponse(true, "Callback processed successfully");

} catch (Exception $e) {
    error_log("M-Pesa Callback Error: " . $e->getMessage());
    http_response_code(500);
    jsonResponse(false, "Internal server error: " . $e->getMessage());
}
?>