<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../../vendor/autoload.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../utils/response.php";
$mailConfig = require __DIR__ . "/../config/mail.php";

$data = json_decode(file_get_contents("php://input"), true);
$email = trim($data['email'] ?? '');

if (!$email) {
    jsonResponse(false, "Email is required.");
}

// 1. Check if user exists
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    jsonResponse(true, "If an account exists with this email, a reset link has been sent.");
}

$user = $result->fetch_assoc();
$userId = $user['id'];

// 2. Generate random token
$token = bin2hex(random_bytes(32));
$expires = date("Y-m-d H:i:s", strtotime("+1 hour"));

// 3. Save token to DB
$update = $conn->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
$update->bind_param("ssi", $token, $expires, $userId);

if ($update->execute()) {
    $host = $_SERVER['HTTP_HOST'];
    $resetLink = "http://" . $host . "/FreshMart/frontend/pages/reset-password.html?token=" . $token;

    // --- BACKUP LOGGING ---
    $logDir = __DIR__ . "/../scripts";
    if (!is_dir($logDir))
        mkdir($logDir, 0777, true);
    $logMsg = "[" . date('Y-m-d H:i:s') . "] Reset link for $email: $resetLink\n";
    file_put_contents($logDir . "/reset_links.log", $logMsg, FILE_APPEND);

    // --- SMTP EMAIL SENDING ---
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = $mailConfig['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $mailConfig['username'];
        $mail->Password = $mailConfig['password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $mailConfig['port'];
        $mail->Timeout = 10;

        $mail->SMTPOptions = array(
            'ssl' => array('verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true)
        );

        $mail->setFrom($mailConfig['from_email'], $mailConfig['from_name']);
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = 'Password Reset Request | FreshMart';
        $mail->Body = "
            <div style='font-family: Arial, sans-serif; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
                <h2>Hello!</h2>
                <p>Click the link below to reset your password:</p>
                <a href='$resetLink' style='background: #27ae60; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;'>Reset Password</a>
                <p>This reset link will expire in 1 hour.</p>
            </div>";

        $mail->send();
        jsonResponse(true, "A reset link has been sent to your email.");
    } catch (Exception $e) {
        jsonResponse(true, "Reset link generated, but we couldn't send the email due to a network restriction. Please check backend/scripts/reset_links.log for your link.");
    }
} else {
    jsonResponse(false, "Failed to generate reset link. Please try again later.");
}
?>