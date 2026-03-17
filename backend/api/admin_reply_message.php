<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . "/../../vendor/autoload.php";
require_once "../config/database.php";
require_once "../utils/response.php";
$mailConfig = require __DIR__ . "/../config/mail.php";

$data = json_decode(file_get_contents("php://input"), true);
$messageId = isset($data['message_id']) ? intval($data['message_id']) : null;
$replyText = isset($data['reply_text']) ? trim($data['reply_text']) : null;

if (!$messageId || !$replyText) {
    jsonResponse(false, "Message ID and reply text are required.");
}

try {
    // 1. Fetch original message details
    $stmt = $conn->prepare("SELECT * FROM contact_messages WHERE id = ?");
    $stmt->bind_param("i", $messageId);
    $stmt->execute();
    $message = $stmt->get_result()->fetch_assoc();

    if (!$message) {
        jsonResponse(false, "Original message not found.");
    }

    $customerEmail = $message['email'];
    $customerName = $message['name'];
    $subject = "Reply to your inquiry: " . $message['subject'];

    // 2. Send Email using PHPMailer
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = $mailConfig['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $mailConfig['username'];
        $mail->Password   = $mailConfig['password'];
        $mail->SMTPSecure = ($mailConfig['encryption'] === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $mailConfig['port'];

        $mail->setFrom($mailConfig['from_email'], $mailConfig['from_name']);
        $mail->addAddress($customerEmail, $customerName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
                <h2 style='color: #27ae60;'>Hello $customerName,</h2>
                <p>We have received your message regarding <strong>'{$message['subject']}'</strong>.</p>
                <div style='background: #f9f9f9; padding: 15px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #27ae60;'>
                    <p style='font-style: italic; color: #555;'>\"{$message['message']}\"</p>
                </div>
                <h3>Our Response:</h3>
                <p style='line-height: 1.6; color: #333;'>$replyText</p>
                <hr style='border: 0; border-top: 1px solid #eee; margin: 20px 0;'>
                <p style='font-size: 12px; color: #777;'>Thank you for choosing FreshMart. If you have further questions, feel free to contact us again.</p>
            </div>";

        $mail->send();
        $emailSent = true;
    } catch (Exception $e) {
        $emailSent = false;
        error_log("Reply email failed: " . $e->getMessage());
    }

    // 3. Create Website Notification if user exists
    $userStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $userStmt->bind_param("s", $customerEmail);
    $userStmt->execute();
    $userResult = $userStmt->get_result();

    if ($userResult->num_rows > 0) {
        $userId = $userResult->fetch_assoc()['id'];
        $notifStmt = $conn->prepare("INSERT INTO user_notifications (user_id, title, message) VALUES (?, ?, ?)");
        $notifStmt->bind_param("iss", $userId, $subject, $replyText);
        $notifStmt->execute();
        $notificationCreated = true;
    } else {
        $notificationCreated = false;
    }

    // 4. Update message status to 'Replied'
    $conn->query("UPDATE contact_messages SET status = 'Replied' WHERE id = $messageId");

    $statusMsg = "Reply processed successfully.";
    if ($emailSent) $statusMsg .= " Email sent.";
    else $statusMsg .= " Email failed to send.";
    
    if ($notificationCreated) $statusMsg .= " Account notification added.";

    jsonResponse(true, $statusMsg, [
        "email_sent" => $emailSent,
        "notification_created" => $notificationCreated
    ]);

} catch (Exception $e) {
    jsonResponse(false, "Error: " . $e->getMessage());
}
?>
