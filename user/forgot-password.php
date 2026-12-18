<?php
require_once __DIR__ . '/../config/database.php';
session_start();
require_once __DIR__ . '/../config/mail.php';

$message = '';
$alert_class = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $message = "Security check failed. Please refresh and try again.";
        $alert_class = 'alert-danger';
    } else {
        $email = trim($_POST['email'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Please enter a valid email address.";
            $alert_class = 'alert-danger';
        } elseif (!empty($_SESSION['user_otp_cooldown']) && (time() - (int)$_SESSION['user_otp_cooldown']) < 60) {
            $wait = 60 - (time() - (int)$_SESSION['user_otp_cooldown']);
            $message = "Please wait {$wait} seconds before requesting another OTP.";
            $alert_class = 'alert-danger';
        } else {
            $stmt = $conn->prepare("SELECT id, name FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $expire = date("Y-m-d H:i:s", time() + 600);

                $update = $conn->prepare("UPDATE users SET otp_code = ?, otp_expire = ? WHERE email = ?");
                $update->bind_param("sss", $otp, $expire, $email);
                $update->execute();
                $update->close();

                $safeName = e($user['name']);
                $body = "
                    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                        <div style='background: linear-gradient(135deg, #134E5E 0%, #71B280 100%); padding: 28px; text-align: center; border-radius: 10px 10px 0 0;'>
                            <h1 style='color: white; margin: 0;'>Password Reset OTP</h1>
                            <p style='color:rgba(255,255,255,0.9); margin: 5px 0 0;'>NewsHub Account</p>
                        </div>
                        <div style='padding: 28px; background: #f9f9f9; border: 1px solid #ddd;'>
                            <h2 style='color: #134E5E;'>Hello {$safeName},</h2>
                            <p style='color: #555; font-size: 15px;'>Use this 6-digit verification code to reset your NewsHub password:</p>
                            <div style='background: white; padding: 20px; text-align: center; border-radius: 8px; border: 2px dashed #71b280; margin: 20px 0;'>
                                <h1 style='color: #134E5E; font-size: 36px; letter-spacing: 8px; margin: 0;'>{$otp}</h1>
                            </div>
                            <p style='color: #666; font-size: 13px;'>This OTP is valid for 10 minutes. If you did not request this, ignore this email.</p>
                        </div>
                    </div>";
                $mailResult = send_app_email($email, $user['name'], 'Password Reset OTP - NewsHub', $body);

                if (empty($mailResult['success'])) {
                    $message = !empty($mailResult['error']) ? $mailResult['error'] : 'Unable to send OTP email right now.';
                    $alert_class = 'alert-danger';
                } else {
                    $_SESSION['reset_email'] = $email;
                    $_SESSION['user_otp_cooldown'] = time();
                    unset($_SESSION['otp_attempts']);
                    header("Location: verify-otp.php");
                    exit;
                }
            } else {
                $_SESSION['user_otp_cooldown'] = time();
                $message = "If an account exists for that email, an OTP has been sent.";
                $alert_class = 'alert-info';
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password â€” NewsHub India</title>
    <?php include __DIR__ . '/../includes/auth-styles.php'; ?>
</head>
<body class="nh-auth-body nh-auth-reader">
    <div class="nh-auth-shell">
        <aside class="nh-auth-aside">
            <a href="../index.php" class="nh-auth-brand">
                <span class="nh-auth-logo"><i class="fas fa-key"></i></span>
                <span>
                    <span class="nh-auth-brand-name">NewsHub</span>
                    <span class="nh-auth-brand-sub">Account Recovery</span>
                </span>
            </a>

            <div class="nh-auth-aside-copy">
                <span class="nh-auth-pill"><i class="fas fa-envelope-open-text"></i> Step 1 of 3</span>
                <h1>Recover Your Account Safely.</h1>
                <p>Enter your registered email address and we will send a time-limited 6-digit OTP straight to your inbox.</p>

                <ul class="nh-auth-points">
                    <li><i class="fas fa-clock"></i> 10-minute OTP validity window</li>
                    <li><i class="fas fa-shield-halved"></i> Brute-force cooldown protection</li>
                    <li><i class="fas fa-lock"></i> Encrypted bcrypt password update</li>
                </ul>
            </div>

            <div class="nh-auth-aside-foot">
                &copy; <?= date('Y') ?> NewsHub India &bull; Verified Email Recovery
            </div>
        </aside>

        <main class="nh-auth-panel">
            <div class="nh-step-bar" aria-label="Recovery progress">
                <div class="nh-step-dot active"></div>
                <div class="nh-step-dot"></div>
                <div class="nh-step-dot"></div>
            </div>

            <div class="nh-auth-heading">
                <h2>Forgot your password?</h2>
                <p>Remembered it? <a href="login.php">Back to Sign In</a></p>
            </div>

            <?php if ($message): ?>
                <?php $nhAlertCls = $alert_class === 'alert-info' ? 'nh-alert-info' : 'nh-alert-danger'; ?>
                <div class="nh-alert <?= $nhAlertCls ?>" role="alert">
                    <i class="fas <?= $alert_class === 'alert-info' ? 'fa-info-circle' : 'fa-exclamation-circle' ?>" style="margin-top:2px;"></i>
                    <div><?= e($message) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" id="forgotForm" novalidate>
                <?= csrf_field() ?>

                <div class="nh-field">
                    <label for="email">Registered Email Address</label>
                    <div class="nh-input-wrap">
                        <i class="fas fa-envelope nh-input-icon"></i>
                        <input type="email" class="nh-input" id="email" name="email"
                               value="<?= e($_POST['email'] ?? '') ?>"
                               placeholder="reader@newshub.in" required autocomplete="email" autofocus>
                    </div>
                </div>

                <button type="submit" class="nh-btn-primary" id="submitBtn">
                    <i class="fas fa-paper-plane"></i>
                    <span>Send 6-Digit OTP</span>
                </button>
            </form>

            <div class="nh-auth-links">
                <a href="login.php"><i class="fas fa-arrow-left"></i> Sign In</a>
                <a href="register.php"><i class="fas fa-user-plus"></i> Create Account</a>
                <a href="../index.php"><i class="fas fa-home"></i> Home Feed</a>
            </div>
        </main>
    </div>

    <script>
        document.getElementById('forgotForm').addEventListener('submit', function () {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Sending OTP...</span>';
        });
    </script>
</body>
</html>
