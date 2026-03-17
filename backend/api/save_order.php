<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . "/../../vendor/autoload.php";
require_once "../config/database.php";
require_once "../utils/response.php";
$mailConfig = require __DIR__ . "/../config/mail.php";

try {
    $data = json_decode(file_get_contents("php://input"), true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Invalid JSON received: " . json_last_error_msg());
    }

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

    // Combine location with detailed address for a more complete storage
    if ($delivery_location) {
        $delivery_address = $delivery_location . " | " . $delivery_address;
    }

    $conn->begin_transaction();

    // 1. Create the Order Entry
    $order_code = "ORD-" . strtoupper(substr(uniqid(), -8));
    $stmt = $conn->prepare("INSERT INTO orders (order_code, user_id, total_amount, payment_method, delivery_name, delivery_phone, delivery_address) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sidssss", $order_code, $user_id, $total_amount, $payment_method, $delivery_name, $delivery_phone, $delivery_address);
    $stmt->execute();

    $order_id = $conn->insert_id;

    // 2. Insert Order Items efficiently and Update Stock
    $stmtItem = $conn->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?, ?, ?, ?, ?)");
    $stmtUpdateStock = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");

    foreach ($items as $item) {
        $product_id = (int) $item['id'];
        $product_name = $item['name'];
        $price = (float) $item['price'];
        $qty = (int) $item['quantity'];

        // A. Insert order item
        $stmtItem->bind_param("iisdi", $order_id, $product_id, $product_name, $price, $qty);
        $stmtItem->execute();

        // B. Update stock (decrement)
        // Using `AND stock >= ?` ensures we don't go below zero if multiple people order at once
        $stmtUpdateStock->bind_param("iii", $qty, $product_id, $qty);
        $stmtUpdateStock->execute();

        if ($stmtUpdateStock->affected_rows === 0) {
            // Check if product even exists or if it's just out of stock
            $checkStmt = $conn->prepare("SELECT stock FROM products WHERE id = ?");
            $checkStmt->bind_param("i", $product_id);
            $checkStmt->execute();
            $checkRes = $checkStmt->get_result()->fetch_assoc();
            
            $currentStock = $checkRes ? $checkRes['stock'] : 0;
            throw new Exception("Insufficient stock for '$product_name'. Available: $currentStock, Requested: $qty");
        }
    }

    $conn->commit();

    // --- AUTOMATED EMAIL NOTIFICATION ---
    try {
        // Fetch user email
        $userStmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
        $userStmt->bind_param("i", $user_id);
        $userStmt->execute();
        $userRes = $userStmt->get_result();
        $userEmail = ($userRes->num_rows > 0) ? $userRes->fetch_assoc()['email'] : null;
        $userStmt->close();

        if ($userEmail) {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = $mailConfig['host'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $mailConfig['username'];
            $mail->Password   = $mailConfig['password'];
            $mail->SMTPSecure = ($mailConfig['encryption'] === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $mailConfig['port'];

            $mail->setFrom($mailConfig['from_email'], $mailConfig['from_name']);
            $mail->addAddress($userEmail, $delivery_name);

            $mail->isHTML(true);
            $mail->Subject = "Order Confirmed! Code: $order_code";

            // Prepare item list for email
            $itemListHtml = "";
            foreach ($items as $item) {
                $itemListHtml .= "<li>{$item['name']} x {$item['quantity']} - Ksh " . ($item['price'] * $item['quantity']) . "</li>";
            }

            $mail->Body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
                    <h2 style='color: #27ae60;'>Thank you for your order, $delivery_name!</h2>
                    <p>We've received your order and are processing it now.</p>
                    <div style='background: #f9f9f9; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                        <p><strong>Order Code:</strong> $order_code</p>
                        <p><strong>Total Amount:</strong> Ksh $total_amount</p>
                        <p><strong>Payment Method:</strong> $payment_method</p>
                    </div>
                    <h3>Items Ordered:</h3>
                    <ul>$itemListHtml</ul>
                    <p><strong>Delivery Address:</strong><br>$delivery_address</p>
                    <hr style='border: 0; border-top: 1px solid #eee;'>
                    <p style='font-size: 12px; color: #777;'>If you have any questions, please reply to this email or visit our website.</p>
                </div>";

            $mail->send();

            // --- ALSO NOTIFY ADMIN ---
            if (isset($mailConfig['admin_email'])) {
                $mail->clearAddresses();
                $mail->addAddress($mailConfig['admin_email'], "FreshMart Admin");
                $mail->Subject = "NEW ORDER! FreshMart Code: $order_code";
                
                $mail->Body = "
                    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; padding: 20px; border: 1px solid #ddd;'>
                        <h2 style='color: #e67e22;'>🔔 New Order Received!</h2>
                        <p>A new order has been placed on FreshMart.</p>
                        <hr>
                        <p><strong>Order Code:</strong> $order_code</p>
                        <p><strong>Customer Name:</strong> $delivery_name</p>
                        <p><strong>Phone:</strong> $delivery_phone</p>
                        <p><strong>Total Amount:</strong> Ksh $total_amount</p>
                        <p><strong>Payment Method:</strong> $payment_method</p>
                        <p><strong>Delivery Location:</strong> $delivery_address</p>
                        <hr>
                        <p>Please check the admin dashboard for more details and to process the order.</p>
                    </div>";
                
                $mail->send();
            }
        }
    } catch (Exception $e) {
        // We don't fail the whole request if email fails, but we could log it
        error_log("Order email failed: " . $e->getMessage());
    }

    // Close statements
    $stmt->close();
    $stmtItem->close();

    jsonResponse(true, "Order saved successfully and confirmation email sent.", [
        "order_id" => $order_id,
        "order_code" => $order_code,
        "message" => "Thank you for your order! Check your email for confirmation."
    ]);

} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollback();
    }
    // Return detailed error message for troubleshooting
    jsonResponse(false, "Order failed: " . $e->getMessage());
}
?>