<?php
session_start();
require '../admin/config.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'vendor/autoload.php';

$message = '';
$alert_class = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);

    // Check in users table
    $stmt = $conn->prepare("SELECT id, name FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // Generate OTP and expiry
        $otp = rand(100000, 999999);
        $expire = date("Y-m-d H:i:s", strtotime("+10 minutes"));

        $update = $conn->prepare("UPDATE users SET otp_code = ?, otp_expire = ? WHERE email = ?");
        $update->bind_param("sss", $otp, $expire, $email);
        $update->execute();

        // Send OTP via email with correct SMTP settings
        $mail = new PHPMailer(true);
        try {
            // Server settings - CORRECT CONFIGURATION
            $mail->SMTPDebug = 0;                              // Disable debug output (set to 2 for testing)
            $mail->isSMTP();                                   // Send using SMTP
            $mail->Host       = 'smtp.gmail.com';              // Set the SMTP server
            $mail->SMTPAuth   = true;                          // Enable SMTP authentication
            $mail->Username   = 'kingamardip007@gmail.com';    // Your Gmail address
            $mail->Password   = 'nbes esxt nbgv znuq';         // YOUR 16-DIGIT APP PASSWORD (with spaces)
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;   // SSL encryption (use SMTPS for port 465)
            $mail->Port       = 465;                           // TCP port to connect to (465 for SSL)
            
            // Alternative: Use TLS on port 587
            // $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            // $mail->Port       = 587;

            // Recipients
            $mail->setFrom('kingamardip007@gmail.com', 'NewsHub');
            $mail->addAddress($email, $user['name']);
            $mail->addReplyTo('kingamardip007@gmail.com', 'NewsHub Support');

            // Content
            $mail->isHTML(true);
            $mail->Subject = 'Password Reset OTP - NewsHub';
            
            // HTML Email Template
            $mail->Body = '
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <style>
                    body { font-family: Arial, sans-serif; background: #f0f7f1; padding: 20px; }
                    .container { max-width: 500px; margin: 0 auto; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
                    .header { background: linear-gradient(135deg, #134E5E 0%, #71B280 100%); padding: 30px; text-align: center; color: white; }
                    .content { padding: 30px; }
                    .otp-code { font-size: 32px; font-weight: bold; text-align: center; background: #f0f7f1; padding: 20px; border-radius: 10px; letter-spacing: 5px; margin: 20px 0; color: #134E5E; }
                    .footer { background: #f0f7f1; padding: 20px; text-align: center; font-size: 12px; color: #666; }
                </style>
            </head>
            <body>
                <div class="container">
                    <div class="header">
                        <h2>Password Reset Request</h2>
                        <p>NewsHub Account</p>
                    </div>
                    <div class="content">
                        <p>Hello <strong>' . htmlspecialchars($user['name']) . '</strong>,</p>
                        <p>We received a request to reset your password. Use the OTP code below to proceed:</p>
                        <div class="otp-code">' . $otp . '</div>
                        <p>This OTP will expire in <strong>10 minutes</strong>.</p>
                        <p>If you didn\'t request this, please ignore this email.</p>
                    </div>
                    <div class="footer">
                        <p>&copy; ' . date('Y') . ' NewsHub. All rights reserved.</p>
                    </div>
                </div>
            </body>
            </html>
            ';
            
            $mail->AltBody = "Your OTP for password reset is: $otp\nThis OTP expires in 10 minutes.\n\nIf you didn't request this, please ignore this email.";

            $mail->send();

            $_SESSION['reset_email'] = $email;
            $_SESSION['reset_user_type'] = 'user';
            header("Location: verify-otp.php");
            exit;
        } catch (Exception $e) {
            $message = "Mail could not be sent. Error: " . $mail->ErrorInfo;
            $alert_class = 'alert-danger';
        }
    } else {
        // Security: always show same message even if email not found
        $message = "If the email exists, an OTP has been sent.";
        $alert_class = 'alert-info';
    }
    $stmt->close();
}
$conn->close();
?>