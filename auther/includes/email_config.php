<?php
// Email configuration file
// Make sure to configure your mail server settings here

// For local development using PHPMailer or similar, you can use:
// require_once 'PHPMailer/PHPMailer.php';
// require_once 'PHPMailer/SMTP.php';
// require_once 'PHPMailer/Exception.php';

// Using PHP's mail() function (requires configured mail server)
// For production, consider using SMTP with PHPMailer

// If using SMTP, uncomment and configure:
/*
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);
$mail->isSMTP();
$mail->Host = 'smtp.gmail.com';  // Your SMTP server
$mail->SMTPAuth = true;
$mail->Username = 'your-email@gmail.com';  // SMTP username
$mail->Password = 'your-app-password';     // SMTP password
$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$mail->Port = 587;
*/

// For development, you can also log emails to a file
if (!function_exists('mail')) {
    function mail($to, $subject, $message, $headers) {
        // Log to file for debugging
        $log = "To: $to\nSubject: $subject\nHeaders: $headers\nMessage: $message\n---\n";
        file_put_contents(__DIR__ . '/../logs/email.log', $log, FILE_APPEND);
        return true;
    }
}
?>