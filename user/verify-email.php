<?php
require_once __DIR__ . '/../config/database.php';
session_start();
require_once __DIR__ . '/../config/mail.php';

ensure_user_auth_columns($conn);

$redirect_to = safe_redirect_target($_GET['redirect'] ?? ($_POST['redirect'] ?? ''), 'index.php');
$email = trim((string)($_POST['email'] ?? ($_GET['email'] ?? ($_SESSION['pending_verify_email'] ?? ''))));

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: login.php');
    exit;
}

$_SESSION['pending_verify_email'] = $email;

$message = '';
$message_type = '';

if (isset($_GET['notice'])) {
    if ($_GET['notice'] === 'registered') {
        $message = 'Account created! Enter the 6-digit verification code sent to your email to activate your Reader login.';
        $message_type = 'success';
    } elseif ($_GET['notice'] === 'verify_required') {
        $message = 'Please verify your email address before signing in. A fresh 6-digit verification code has been sent.';
        $message_type = 'warning';
    } elseif ($_GET['notice'] === 'mail_delayed') {
        $message = 'Your account was registered, but we could not reach the mail server right now. Click Resend Code or ask an Admin to verify your email.';
        $message_type = 'warning';
    }
}

$stmt = $conn->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
$stmt->bind_param('s', $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    unset($_SESSION['pending_verify_email']);
    header('Location: register.php');
    exit;
}

if ((int)($user['email_verified'] ?? 0) === 1) {
    $_SESSION['reset_success'] = 'Your email is already verified. Please sign in.';
    unset($_SESSION['pending_verify_email']);
    header('Location: login.php' . ($redirect_to !== 'index.php' ? '?redirect=' . rawurlencode($redirect_to) : ''));
    exit;
}

// 1-click verification link support (?email=...&code=XXXXXX)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['code'])) {
    $code = preg_replace('/[^0-9]/', '', (string)$_GET['code']);
    if (
        strlen($code) === 6 &&
        !empty($user['otp_code']) &&
        !empty($user['otp_expire']) &&
        strtotime((string)$user['otp_expire']) > time() &&
        hash_equals((string)$user['otp_code'], $code)
    ) {
        $upd = $conn->prepare('UPDATE users SET email_verified = 1, otp_code = NULL, otp_expire = NULL WHERE id = ?');
        $uid = (int)$user['id'];
        $upd->bind_param('i', $uid);
        $upd->execute();
        $upd->close();

        $_SESSION['reset_success'] = 'Email verified successfully! You can now sign in.';
        unset($_SESSION['pending_verify_email'], $_SESSION['verify_email_attempts']);
        header('Location: login.php' . ($redirect_to !== 'index.php' ? '?redirect=' . rawurlencode($redirect_to) : ''));
        exit;
    } else {
        $message = 'That verification link is invalid or has expired. Request a new code below.';
        $message_type = 'danger';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $message = 'Security check failed. Please refresh and try again.';
        $message_type = 'danger';
    } else {
        $action = $_POST['action'] ?? 'verify';
        if ($action === 'resend') {
            $cooldownUntil = (int)($_SESSION['verify_resend_after'] ?? 0);
            if (time() < $cooldownUntil) {
                $waitSec = $cooldownUntil - time();
                $message = "Please wait {$waitSec} second(s) before requesting another verification code.";
                $message_type = 'warning';
            } else {
                $sendRes = nh_issue_user_email_verification($conn, (int)$user['id'], $user['email'], $user['name'], $redirect_to);
                $_SESSION['verify_resend_after'] = time() + 60;
                unset($_SESSION['verify_email_attempts']);
                if (!empty($sendRes['mail_sent'])) {
                    $message = 'A new 6-digit verification code has been sent to your inbox.';
                    $message_type = 'success';
                } else {
                    $message = 'A verification code was generated, but email delivery failed (' . ($sendRes['mail_error'] ?: 'SMTP unavailable') . ').';
                    $message_type = 'warning';
                }
            }
        } else {
            $attempts = (int)($_SESSION['verify_email_attempts'] ?? 0);
            if ($attempts >= 5) {
                $clearOtp = $conn->prepare('UPDATE users SET otp_code = NULL, otp_expire = NULL WHERE id = ?');
                $uid = (int)$user['id'];
                $clearOtp->bind_param('i', $uid);
                $clearOtp->execute();
                $clearOtp->close();
                $message = 'Too many invalid attempts. Please click "Resend Code" for a new verification code.';
                $message_type = 'danger';
            } else {
                $otp = preg_replace('/[^0-9]/', '', (string)($_POST['otp'] ?? ''));
                if (strlen($otp) !== 6) {
                    $message = 'Please enter a valid 6-digit verification code.';
                    $message_type = 'danger';
                } elseif (empty($user['otp_code']) || empty($user['otp_expire']) || strtotime((string)$user['otp_expire']) <= time()) {
                    $message = 'Your verification code has expired. Please click "Resend Code".';
                    $message_type = 'danger';
                } elseif (hash_equals((string)$user['otp_code'], $otp)) {
                    $upd = $conn->prepare('UPDATE users SET email_verified = 1, otp_code = NULL, otp_expire = NULL WHERE id = ?');
                    $uid = (int)$user['id'];
                    $upd->bind_param('i', $uid);
                    $upd->execute();
                    $upd->close();

                    nh_complete_reader_login($conn, $user);
                    header('Location: ' . app_url($redirect_to));
                    exit;
                } else {
                    $_SESSION['verify_email_attempts'] = $attempts + 1;
                    $remaining = max(0, 5 - $_SESSION['verify_email_attempts']);
                    $message = "Invalid verification code. {$remaining} attempt(s) remaining.";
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
    <title>Verify Your Email — NewsHub India</title>
    <?php include __DIR__ . '/../includes/auth-styles.php'; ?>
</head>
<body class="nh-auth-body nh-auth-reader">
    <div class="nh-auth-shell">
        <aside class="nh-auth-aside">
            <a href="../index.php" class="nh-auth-brand">
                <span class="nh-auth-logo"><i class="fas fa-envelope-circle-check"></i></span>
                <span>
                    <span class="nh-auth-brand-name">NewsHub</span>
                    <span class="nh-auth-brand-sub">Email Verification</span>
                </span>
            </a>

            <div class="nh-auth-aside-copy">
                <span class="nh-auth-pill"><i class="fas fa-shield-check"></i> Email Confirmation</span>
                <h1>Confirm Your Reader Email.</h1>
                <p>To keep comments, bookmarks, and notifications spam-free, every Reader email must be verified before signing in.</p>

                <ul class="nh-auth-points">
                    <li><i class="fas fa-stopwatch"></i> Verification code valid for 15 minutes</li>
                    <li><i class="fas fa-bolt"></i> Click the link in your email or enter the 6-digit code</li>
                    <li><i class="fas fa-lock"></i> Protected against automated &amp; fake signups</li>
                </ul>
            </div>

            <div class="nh-auth-aside-foot">
                &copy; <?= date('Y') ?> NewsHub India &bull; Trusted Digital Reporting
            </div>
        </aside>

        <main class="nh-auth-panel">
            <div class="nh-auth-heading">
                <h2>Verify your email</h2>
                <p>Code sent to <strong><?= e($email) ?></strong></p>
            </div>

            <?php if ($message !== ''): ?>
                <?php
                $alertClass = 'nh-alert-danger';
                if ($message_type === 'success') {
                    $alertClass = 'nh-alert-success';
                } elseif ($message_type === 'warning') {
                    $alertClass = 'nh-alert-warning';
                }
                ?>
                <div class="nh-alert <?= $alertClass ?>" role="alert">
                    <i class="fas fa-circle-info" style="margin-top:2px;"></i>
                    <div><?= e($message) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" id="verifyForm" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="verify">
                <input type="hidden" name="email" value="<?= e($email) ?>">
                <input type="hidden" name="redirect" value="<?= e($redirect_to) ?>">

                <div class="nh-field">
                    <label for="otp">6-Digit Verification Code</label>
                    <input type="text" class="nh-otp-input" id="otp" name="otp"
                           inputmode="numeric" pattern="\d{6}" maxlength="6"
                           placeholder="000000" required autocomplete="one-time-code" autofocus>
                </div>

                <button type="submit" class="nh-btn-primary" id="submitBtn">
                    <i class="fas fa-check-circle"></i>
                    <span>Verify Email &amp; Sign In</span>
                </button>
            </form>

            <form method="POST" style="margin-top:12px;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="resend">
                <input type="hidden" name="email" value="<?= e($email) ?>">
                <input type="hidden" name="redirect" value="<?= e($redirect_to) ?>">
                <button type="submit" class="nh-btn-secondary" style="width:100%;cursor:pointer;">
                    <i class="fas fa-paper-plane"></i>
                    <span>Resend Verification Code</span>
                </button>
            </form>

            <div class="nh-auth-links">
                <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Sign In</a>
                <a href="register.php"><i class="fas fa-user-plus"></i> Use Another Email</a>
            </div>
        </main>
    </div>

    <script>
        const otpInput = document.getElementById('otp');
        otpInput.addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);
        });
        document.getElementById('verifyForm').addEventListener('submit', function () {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Verifying...</span>';
        });
    </script>
</body>
</html>
