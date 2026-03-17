<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../../vendor/autoload.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../utils/response.php";
$mailConfig = require __DIR__ . "/../config/mail.php";

try {
    $data = json_decode(file_get_contents("php://input"), true);

    $first_name = trim($data['first_name'] ?? '');
    $last_name = trim($data['last_name'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $confirm_password = $data['confirm_password'] ?? '';

    if (!$first_name || !$last_name || !$email || !$password || !$confirm_password) {
        jsonResponse(false, "All fields are required.");
    }

    if ($password !== $confirm_password) {
        jsonResponse(false, "Passwords do not match.");
    }

    $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $checkStmt->bind_param("s", $email);
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows > 0) {
        jsonResponse(false, "An account with this email already exists.");
    }
    $checkStmt->close();

    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    $verification_code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    $expires = date("Y-m-d H:i:s", strtotime("+30 minutes"));

    $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, role, is_verified, verification_code, verification_expires) VALUES (?, ?, ?, ?, 'user', 0, ?, ?)");
    $stmt->bind_param("ssssss", $first_name, $last_name, $email, $hashedPassword, $verification_code, $expires);

    if ($stmt->execute()) {
        // --- BACKUP LOGGING (In case SMTP fails locally) ---
        $logDir = __DIR__ . "/../scripts";
        if (!is_dir($logDir))
            mkdir($logDir, 0777, true);
        $logMsg = "[" . date('Y-m-d H:i:s') . "] VERIFICATION CODE for $email: $verification_code\n";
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
            $mail->Timeout = 10; // Short timeout so it doesn't hang forever locally

            $mail->SMTPOptions = array(
                'ssl' => array('verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true)
            );

            $mail->setFrom($mailConfig['from_email'], $mailConfig['from_name']);
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = 'Verify Your Email | FreshMart';
            $mail->Body = "
                <div style='font-family: Arial, sans-serif; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
                    <h2 style='color: #27ae60;'>Welcome to FreshMart!</h2>
                    <p>Thank you for registering. Please use the following code to verify your account:</p>
                    <div style='font-size: 2rem; font-weight: bold; letter-spacing: 5px; color: #333; margin: 20px 0;'>
                        $verification_code
                    </div>
                    <p>This code will expire in 30 minutes.</p>
                </div>";

            $mail->send();
            jsonResponse(true, "Registration successful! A verification code has been sent to your email.");
        } catch (Exception $e) {
            // If SMTP fails, we still return success but warn about the delivery
            jsonResponse(true, "Registration successful, but we couldn't send the email due to a network restriction. Please check backend/scripts/reset_links.log for your code.");
        }
    } else {
        throw new Exception("Failed to save user data.");
    }
} catch (Exception $e) {
    jsonResponse(false, "Registration error: " . $e->getMessage());
}
?>