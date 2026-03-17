<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . "/../../vendor/autoload.php";
require_once "../config/database.php";
require_once "../utils/response.php";
$mailConfig = require __DIR__ . "/../config/mail.php";

$data = json_decode(file_get_contents("php://input"), true);

$order_code = $data['order_code'] ?? '';
$status = $data['status'] ?? '';

$valid_statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];

if (!$order_code || !in_array($status, $valid_statuses)) {
    jsonResponse(false, "Invalid status or order code.");
}

try {
    // 1. Fetch order details for the email
    $orderQuery = "SELECT u.email, u.first_name, o.delivery_name, o.total_amount 
                   FROM orders o 
                   JOIN users u ON o.user_id = u.id 
                   WHERE o.order_code = ?";
    $stmtOrder = $conn->prepare($orderQuery);
    $stmtOrder->bind_param("s", $order_code);
    $stmtOrder->execute();
    $orderData = $stmtOrder->get_result()->fetch_assoc();
    $stmtOrder->close();

    if (!$orderData) {
        throw new Exception("Order not found.");
    }

    // 2. Update the status
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE order_code = ?");
    $stmt->bind_param("ss", $status, $order_code);

    if ($stmt->execute()) {
        // 3. Send notification email to the customer
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = $mailConfig['host'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $mailConfig['username'];
            $mail->Password   = $mailConfig['password'];
            $mail->SMTPSecure = ($mailConfig['encryption'] === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $mailConfig['port'];

            $mail->setFrom($mailConfig['from_email'], $mailConfig['from_name']);
            $mail->addAddress($orderData['email'], $orderData['delivery_name']);

            $mail->isHTML(true);
            $mail->Subject = "Order Status Update: $order_code";
            
            $statusMessages = [
                'Processing' => "Good news! We are currently packaging your order.",
                'Shipped'    => "Your order has been shipped and is on its way to you!",
                'Delivered'  => "Your order has been successfully delivered. Thank you for shopping with FreshMart!",
                'Cancelled'  => "Your order has been cancelled as requested.",
                'Pending'    => "Your order is back in pending status."
            ];

            $message = $statusMessages[$status] ?? "Your order status has been updated to $status.";

            $mail->Body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
                    <h2 style='color: #27ae60;'>FreshMart Order Update</h2>
                    <p>Hello {$orderData['delivery_name']},</p>
                    <p><strong>{$message}</strong></p>
                    <div style='background: #f9f9f9; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                        <p><strong>Order Code:</strong> $order_code</p>
                        <p><strong>Current Status:</strong> <span style='color: #2e7d32; font-weight: bold;'>$status</span></p>
                        <p><strong>Total Amount:</strong> Ksh {$orderData['total_amount']}</p>
                    </div>
                    <p>You can track your order live on your profile page.</p>
                    <hr style='border: 0; border-top: 1px solid #eee;'>
                    <p style='font-size: 12px; color: #777;'>Thank you for choosing FreshMart!</p>
                </div>";

            $mail->send();
        } catch (Exception $mailExc) {
            // Log mail error but don't fail the status update
            error_log("Status update email failed: " . $mailExc->getMessage());
        }

        jsonResponse(true, "Order status updated to $status and customer notified.");
    } else {
        throw new Exception($conn->error);
    }

} catch (Exception $e) {
    jsonResponse(false, "Update failed: " . $e->getMessage());
}
?>