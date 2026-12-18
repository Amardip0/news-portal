<?php
require_once __DIR__ . '/../config/database.php';
session_start();
enforce_author_portal_access(false, false);

// Check if reset email exists in session
if (empty($_SESSION['reset_email'])) {
    header("Location: login.php");
    exit;
}

$email = $_SESSION['reset_email'];
$user_type = ($_SESSION['reset_user_type'] ?? 'author') === 'user' ? 'user' : 'author';

$message = '';
$alert_class = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $message = "Invalid security token. Please refresh and try again.";
        $alert_class = 'alert-danger';
    } else {
        $otp = trim((string)($_POST['otp'] ?? ''));

        if (!preg_match('/^\d{6}$/', $otp)) {
            $message = "Please enter a valid 6-digit OTP.";
            $alert_class = 'alert-danger';
        } else {
            $_SESSION['author_otp_attempts'] = (int)($_SESSION['author_otp_attempts'] ?? 0);
            if ($_SESSION['author_otp_attempts'] >= 5) {
                $message = "Too many failed attempts. Please request a new OTP.";
                $alert_class = 'alert-danger';
            } else {
                if ($user_type === 'user') {
                    $stmt = $conn->prepare("SELECT id, name, otp_code, otp_expire FROM users WHERE email = ? LIMIT 1");
                } else {
                    $stmt = $conn->prepare("SELECT id, name, otp_code, otp_expire FROM authors WHERE email = ? LIMIT 1");
                }

                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result && $result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                    $expire_time = !empty($row['otp_expire']) ? strtotime($row['otp_expire']) : 0;

                    if (empty($row['otp_code']) || !hash_equals((string)$row['otp_code'], $otp)) {
                        $_SESSION['author_otp_attempts']++;
                        $message = "Invalid OTP. Please try again.";
                        $alert_class = 'alert-danger';
                    } elseif (time() > $expire_time) {
                        $message = "OTP has expired. Please request a new one.";
                        $alert_class = 'alert-danger';
                    } else {
                        unset($_SESSION['author_otp_attempts']);
                        $_SESSION['reset_user_id'] = (int)$row['id'];
                        $_SESSION['reset_user_name'] = $row['name'];
                        $_SESSION['reset_user_type'] = $user_type;

                        if ($user_type === 'user') {
                            $clear = $conn->prepare("UPDATE users SET otp_code = NULL, otp_expire = NULL WHERE id = ?");
                        } else {
                            $clear = $conn->prepare("UPDATE authors SET otp_code = NULL, otp_expire = NULL WHERE id = ?");
                        }
                        $clear->bind_param("i", $row['id']);
                        $clear->execute();

                        header("Location: reset-password.php");
                        exit;
                    }
                } else {
                    $_SESSION['author_otp_attempts']++;
                    $message = "Invalid OTP. Please try again.";
                    $alert_class = 'alert-danger';
                }
                $stmt->close();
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
    <meta name="robots" content="noindex, nofollow">
    <title>Verify Author OTP â€” NewsHub India</title>
    <?php include __DIR__ . '/../includes/auth-styles.php'; ?>
</head>
<body class="nh-auth-body nh-auth-author">
    <div class="nh-auth-shell">
        <aside class="nh-auth-aside">
            <a href="../index.php" class="nh-auth-brand">
                <span class="nh-auth-logo"><i class="fas fa-pen-nib"></i></span>
                <span>
                    <span class="nh-auth-brand-name">NewsHub</span>
                    <span class="nh-auth-brand-sub">Editorial Recovery</span>
                </span>
            </a>

            <div class="nh-auth-aside-copy">
                <span class="nh-auth-pill"><i class="fas fa-check-double"></i> Step 2 of 3</span>
                <h1>Verify Contributor OTP.</h1>
                <p>Enter the 6-digit code sent to <strong><?= e($email) ?></strong> to unlock your password reset screen.</p>

                <ul class="nh-auth-points">
                    <li><i class="fas fa-stopwatch"></i> 10-minute expiration window</li>
                    <li><i class="fas fa-shield-halved"></i> Up to 5 verification attempts</li>
                    <li><i class="fas fa-user-check"></i> Portal-verified contributor reset</li>
                </ul>
            </div>

            <div class="nh-auth-aside-foot">
                &copy; <?= date('Y') ?> NewsHub India &bull; Editorial Security
            </div>
        </aside>

        <main class="nh-auth-panel">
            <div class="nh-step-bar" aria-label="Recovery progress">
                <div class="nh-step-dot active"></div>
                <div class="nh-step-dot active"></div>
                <div class="nh-step-dot"></div>
            </div>

            <div class="nh-auth-heading">
                <h2>Enter OTP Code</h2>
                <p>Sent to <strong><?= e($email) ?></strong> &bull; <a href="forgot-password.php">Resend code</a></p>
            </div>

            <?php if ($message): ?>
                <div class="nh-alert nh-alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle" style="margin-top:2px;"></i>
                    <div><?= e($message) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" id="authorOtpForm" novalidate>
                <?= csrf_field() ?>

                <div class="nh-field">
                    <label for="otp">6-Digit OTP</label>
                    <input type="text" class="nh-otp-input" id="otp" name="otp"
                           inputmode="numeric" pattern="\d{6}" maxlength="6"
                           placeholder="000000" required autocomplete="one-time-code" autofocus>
                </div>

                <button type="submit" class="nh-btn-primary" id="submitBtn">
                    <i class="fas fa-check-circle"></i>
                    <span>Verify &amp; Continue</span>
                </button>
            </form>

            <div class="nh-auth-links">
                <a href="forgot-password.php"><i class="fas fa-rotate-right"></i> Request New OTP</a>
                <a href="login.php"><i class="fas fa-arrow-left"></i> Author Sign In</a>
            </div>
        </main>
    </div>

    <script>
        document.getElementById('otp').addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);
        });
        document.getElementById('authorOtpForm').addEventListener('submit', function () {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Verifying code...</span>';
        });
    </script>
</body>
</html>
