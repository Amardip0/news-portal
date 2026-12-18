<?php
require_once __DIR__ . '/../config/database.php';
session_start();

if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot-password.php");
    exit;
}

$email = $_SESSION['reset_email'];
$message = '';
$message_type = '';

// Check if OTP is expired
$check_expiry = $conn->prepare("SELECT otp_expire FROM users WHERE email = ?");
$check_expiry->bind_param("s", $email);
$check_expiry->execute();
$expiry_data = $check_expiry->get_result()->fetch_assoc();
$check_expiry->close();

if ($expiry_data && !empty($expiry_data['otp_expire']) && strtotime($expiry_data['otp_expire']) < time()) {
    $clear_otp = $conn->prepare("UPDATE users SET otp_code = NULL, otp_expire = NULL WHERE email = ?");
    $clear_otp->bind_param("s", $email);
    $clear_otp->execute();
    $clear_otp->close();

    $message = "OTP has expired. Please request a new one.";
    $message_type = 'warning';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $message = "Security check failed. Please refresh and try again.";
        $message_type = 'danger';
    } else {
        $attempts = (int)($_SESSION['otp_attempts'] ?? 0);
        if ($attempts >= 5) {
            $clear_otp = $conn->prepare("UPDATE users SET otp_code = NULL, otp_expire = NULL WHERE email = ?");
            $clear_otp->bind_param("s", $email);
            $clear_otp->execute();
            $clear_otp->close();
            $message = "Too many failed attempts. Please request a new OTP.";
            $message_type = 'danger';
        } else {
            $otp = preg_replace('/[^0-9]/', '', $_POST['otp'] ?? '');
            if (strlen($otp) !== 6) {
                $message = "Please enter a valid 6-digit OTP.";
                $message_type = 'danger';
            } else {
                $stmt = $conn->prepare("SELECT otp_code, otp_expire FROM users WHERE email = ?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($user && !empty($user['otp_code']) && !empty($user['otp_expire']) && strtotime($user['otp_expire']) > time()) {
                    if (hash_equals((string)$user['otp_code'], $otp)) {
                        $_SESSION['otp_verified'] = true;
                        $_SESSION['otp_verified_time'] = time();
                        unset($_SESSION['otp_attempts']);

                        $clear = $conn->prepare("UPDATE users SET otp_code = NULL, otp_expire = NULL WHERE email = ?");
                        $clear->bind_param("s", $email);
                        $clear->execute();
                        $clear->close();

                        header("Location: reset-password.php");
                        exit;
                    } else {
                        $_SESSION['otp_attempts'] = $attempts + 1;
                        $remaining = 5 - $_SESSION['otp_attempts'];
                        $message = "Invalid OTP. {$remaining} attempt(s) remaining.";
                        $message_type = 'danger';
                    }
                } else {
                    $message = "OTP has expired. Please request a new one.";
                    $message_type = 'danger';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP â€” NewsHub India</title>
    <?php include __DIR__ . '/../includes/auth-styles.php'; ?>
</head>
<body class="nh-auth-body nh-auth-reader">
    <div class="nh-auth-shell">
        <aside class="nh-auth-aside">
            <a href="../index.php" class="nh-auth-brand">
                <span class="nh-auth-logo"><i class="fas fa-shield-halved"></i></span>
                <span>
                    <span class="nh-auth-brand-name">NewsHub</span>
                    <span class="nh-auth-brand-sub">OTP Verification</span>
                </span>
            </a>

            <div class="nh-auth-aside-copy">
                <span class="nh-auth-pill"><i class="fas fa-check-double"></i> Step 2 of 3</span>
                <h1>Verify Your 6-Digit Code.</h1>
                <p>Check your email inbox (and spam folder) for the one-time password sent to <strong><?= e($email) ?></strong>.</p>

                <ul class="nh-auth-points">
                    <li><i class="fas fa-stopwatch"></i> Expires automatically in 10 minutes</li>
                    <li><i class="fas fa-lock"></i> Maximum 5 verification attempts</li>
                    <li><i class="fas fa-arrow-right"></i> Leads directly to password reset</li>
                </ul>
            </div>

            <div class="nh-auth-aside-foot">
                &copy; <?= date('Y') ?> NewsHub India &bull; Secure Verification
            </div>
        </aside>

        <main class="nh-auth-panel">
            <div class="nh-step-bar" aria-label="Recovery progress">
                <div class="nh-step-dot active"></div>
                <div class="nh-step-dot active"></div>
                <div class="nh-step-dot"></div>
            </div>

            <div class="nh-auth-heading">
                <h2>Enter verification code</h2>
                <p>Sent to <strong><?= e($email) ?></strong> &bull; <a href="forgot-password.php">Change email</a></p>
            </div>

            <?php if ($message): ?>
                <div class="nh-alert nh-alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle" style="margin-top:2px;"></i>
                    <div><?= e($message) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" id="otpForm" novalidate>
                <?= csrf_field() ?>

                <div class="nh-field">
                    <label for="otp">6-Digit Verification Code</label>
                    <input type="text" class="nh-otp-input" id="otp" name="otp"
                           inputmode="numeric" pattern="\d{6}" maxlength="6"
                           placeholder="000000" required autocomplete="one-time-code" autofocus>
                </div>

                <button type="submit" class="nh-btn-primary" id="submitBtn">
                    <i class="fas fa-check-circle"></i>
                    <span>Verify OTP &amp; Continue</span>
                </button>
            </form>

            <div class="nh-auth-links">
                <a href="forgot-password.php"><i class="fas fa-rotate-right"></i> Request New OTP</a>
                <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Sign In</a>
            </div>
        </main>
    </div>

    <script>
        const otpInput = document.getElementById('otp');
        otpInput.addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);
        });
        document.getElementById('otpForm').addEventListener('submit', function () {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Verifying code...</span>';
        });
    </script>
</body>
</html>
