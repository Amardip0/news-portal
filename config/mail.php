<?php
/**
 * Centralized Mailer Configuration (PHPMailer)
 *
 * Configure SMTP credentials via environment variables:
 *   SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS, SMTP_FROM_EMAIL, SMTP_FROM_NAME
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$autoloadPath = dirname(__DIR__) . '/vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}

if (!function_exists('send_app_email')) {
    /**
     * Send an email via PHPMailer when SMTP credentials are set,
     * or log safely to logs/mail_dev.log in local development.
     *
     * @return array ['success' => bool, 'error' => string, 'dev_fallback' => bool]
     */
    function send_app_email($toEmail, $toName, $subject, $htmlBody)
    {
        $smtpHost = getenv('SMTP_HOST') ?: 'smtp.gmail.com';
        $smtpPort = (int)(getenv('SMTP_PORT') ?: 587);
        $smtpUser = getenv('SMTP_USER') ?: '';
        $smtpPass = getenv('SMTP_PASS') ?: '';
        $fromEmail = getenv('SMTP_FROM_EMAIL') ?: ($smtpUser ?: 'no-reply@newsnest.local');
        $fromName  = getenv('SMTP_FROM_NAME') ?: 'NewsNest Hub';

        // If SMTP credentials are not configured, log to protected dev log instead of crashing
        if ($smtpUser === '' || $smtpPass === '' || !class_exists(PHPMailer::class)) {
            $logDir = dirname(__DIR__) . '/logs';
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }
            $entry = sprintf(
                "[%s] To: %s <%s> | Subject: %s\n%s\n%s\n",
                date('Y-m-d H:i:s'),
                $toName,
                $toEmail,
                $subject,
                strip_tags($htmlBody),
                str_repeat('-', 60)
            );
            @file_put_contents($logDir . '/mail_dev.log', $entry, FILE_APPEND);
            return ['success' => true, 'error' => '', 'dev_fallback' => true];
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $smtpHost;
            $mail->SMTPAuth   = true;
            $mail->Username   = $smtpUser;
            $mail->Password   = $smtpPass;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $smtpPort;

            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($toEmail, $toName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;

            $mail->send();
            return ['success' => true, 'error' => '', 'dev_fallback' => false];
        } catch (Exception $e) {
            error_log('Mail send error: ' . $mail->ErrorInfo);
            return ['success' => false, 'error' => 'Unable to send email right now. Please try again later.', 'dev_fallback' => false];
        }
    }
}
