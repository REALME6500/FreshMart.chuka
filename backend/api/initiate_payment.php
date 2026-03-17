<?php
header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . "/../../vendor/autoload.php";
require_once "../config/database.php";
require_once "../utils/response.php";
require_once "../utils/MpesaAPI.php";

try {
    $data = json_decode(file_get_contents("php://input"), true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Invalid JSON received: " . json_last_error_msg());
    }

    // Validate required fields
    $user_id = isset($data['user_id']) && $data['user_id'] !== '' ? (int) $data['user_id'] : null;
    $total_amount = (float) ($data['total_amount'] ?? 0);
    $payment_method = $data['payment_method'] ?? '';
    $delivery_name = trim($data['delivery_name'] ?? '');
    $delivery_phone = trim($data['delivery_phone'] ?? '');
    $delivery_address = trim($data['delivery_address'] ?? '');
    $delivery_location = trim($data['delivery_location'] ?? '');
    $mpesa_phone = trim($data['mpesa_phone'] ?? '');
    $items = $data['items'] ?? [];

    if (!$user_id) {
        jsonResponse(false, "Authentication required. Please log in to place an order.");
    }

    if (!$total_amount || !$payment_method || empty($items) || !$delivery_name || !$delivery_phone || !$delivery_address) {
        jsonResponse(false, "Invalid order data. Full delivery information is required.");
    }

    if ($payment_method === 'M-Pesa' && !$mpesa_phone) {
        jsonResponse(false, "M-Pesa phone number is required for M-Pesa payments.");
    }

    // Combine location with detailed address
    if ($delivery_location) {
        $delivery_address = $delivery_location . " | " . $delivery_address;
    }

    $conn->begin_transaction();

    // 1. Create the Order Entry
    $order_code = "ORD-" . strtoupper(substr(uniqid(), -8));
    $stmt = $conn->prepare("INSERT INTO orders (order_code, user_id, total_amount, payment_method, delivery_name, delivery_phone, delivery_address, mpesa_phone) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sidsssss", $order_code, $user_id, $total_amount, $payment_method, $delivery_name, $delivery_phone, $delivery_address, $mpesa_phone);
    $stmt->execute();

    $order_id = $conn->insert_id;

    // 2. Insert Order Items and Update Stock
    $stmtItem = $conn->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?, ?, ?, ?, ?)");
    $stmtUpdateStock = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");

    foreach ($items as $item) {
        $product_id = (int) $item['id'];
        $product_name = $item['name'];
        $price = (float) $item['price'];
        $qty = (int) $item['quantity'];

        // Insert order item
        $stmtItem->bind_param("iisdi", $order_id, $product_id, $product_name, $price, $qty);
        $stmtItem->execute();

        // Update stock
        $stmtUpdateStock->bind_param("iii", $qty, $product_id, $qty);
        $stmtUpdateStock->execute();

        if ($stmtUpdateStock->affected_rows === 0) {
            $checkStmt = $conn->prepare("SELECT stock FROM products WHERE id = ?");
            $checkStmt->bind_param("i", $product_id);
            $checkStmt->execute();
            $checkRes = $checkStmt->get_result()->fetch_assoc();

            $currentStock = $checkRes ? $checkRes['stock'] : 0;
            throw new Exception("Insufficient stock for '$product_name'. Available: $currentStock, Requested: $qty");
        }
    }

    // 3. Handle M-Pesa Payment
    $paymentResult = null;
    if ($payment_method === 'M-Pesa') {
        try {
            $mpesa = new MpesaAPI();
            $paymentResult = $mpesa->stkPush($mpesa_phone, $total_amount, $order_code);

            // Store payment details
            $checkoutRequestId = $paymentResult['CheckoutRequestID'] ?? '';
            $merchantRequestId = $paymentResult['MerchantRequestID'] ?? '';
            $responseCode = $paymentResult['ResponseCode'] ?? '';
            $responseDesc = $paymentResult['ResponseDescription'] ?? '';

            // Insert payment record
            $paymentStmt = $conn->prepare("INSERT INTO payments (order_id, amount, phone_number, checkout_request_id, merchant_request_id, result_code, result_desc, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')");
            $paymentStmt->bind_param("idsssss", $order_id, $total_amount, $mpesa_phone, $checkoutRequestId, $merchantRequestId, $responseCode, $responseDesc);
            $paymentStmt->execute();

            // Update order with payment details
            $updateOrderStmt = $conn->prepare("UPDATE orders SET mpesa_checkout_request_id = ?, mpesa_merchant_request_id = ?, payment_attempts = 1, last_payment_attempt = NOW() WHERE id = ?");
            $updateOrderStmt->bind_param("ssi", $checkoutRequestId, $merchantRequestId, $order_id);
            $updateOrderStmt->execute();

        } catch (Exception $e) {
            // Payment initiation failed, but order is saved
            error_log("M-Pesa STK Push failed for order $order_code: " . $e->getMessage());
            $paymentResult = ['error' => $e->getMessage()];
        }
    }

    $conn->commit();

    // Close statements
    $stmt->close();
    $stmtItem->close();
    $stmtUpdateStock->close();

    // Prepare response
    $response = [
        "order_id" => $order_id,
        "order_code" => $order_code,
        "message" => "Order placed successfully!"
    ];

    if ($payment_method === 'M-Pesa') {
        if (isset($paymentResult['error'])) {
            $response["payment_status"] = "failed";
            $response["payment_message"] = "Payment initiation failed: " . $paymentResult['error'];
            $response["message"] = "Order saved but payment failed. Please try again.";
        } else {
            $response["payment_status"] = "pending";
            $response["payment_message"] = "STK push sent to your phone. Please complete the payment.";
            $response["checkout_request_id"] = $paymentResult['CheckoutRequestID'] ?? '';
        }
    }

    jsonResponse(true, $response["message"], $response);

} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollback();
    }
    jsonResponse(false, "Order failed: " . $e->getMessage());
}
?>