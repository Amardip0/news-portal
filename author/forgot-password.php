<?php
require_once __DIR__ . '/../config/database.php';
session_start();
require_once __DIR__ . '/../config/mail.php';
enforce_author_portal_access(false, false);

$message = '';
$alert_class = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $message = "Invalid security token. Please refresh the page and try again.";
        $alert_class = 'alert-danger';
    } else {
        $email = trim((string)($_POST['email'] ?? ''));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Please enter a valid email address!";
            $alert_class = 'alert-danger';
        } elseif (!empty($_SESSION['author_otp_cooldown']) && (time() - (int)$_SESSION['author_otp_cooldown']) < 60) {
            $wait = 60 - (time() - (int)$_SESSION['author_otp_cooldown']);
            $message = "Please wait {$wait} seconds before requesting another OTP.";
            $alert_class = 'alert-danger';
        } else {
            $stmt = $conn->prepare("SELECT id, name, email FROM authors WHERE email = ? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows > 0) {
                $author = $result->fetch_assoc();

                $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

                $update = $conn->prepare("UPDATE authors SET otp_code = ?, otp_expire = ? WHERE id = ?");
                $update->bind_param("ssi", $otp, $expiry, $author['id']);
                $update->execute();

                $safeName = e($author['name']);
                $body = "
                    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                        <div style='background: linear-gradient(135deg, #134E5E 0%, #71B280 100%); padding: 28px; text-align: center; border-radius: 10px 10px 0 0;'>
                            <h1 style='color: white; margin: 0;'>Author Password Reset</h1>
                            <p style='color: rgba(255,255,255,0.9); margin: 5px 0 0;'>NewsHub Author Portal</p>
                        </div>
                        <div style='padding: 28px; background: #f9f9f9; border: 1px solid #ddd;'>
                            <h2 style='color: #134E5E;'>Hello {$safeName},</h2>
                            <p style='color: #555; font-size: 15px;'>Use the verification code below to reset your NewsHub Author account password:</p>
                            <div style='background: white; padding: 20px; text-align: center; border-radius: 8px; border: 2px dashed #71b280; margin: 20px 0;'>
                                <h1 style='color: #134E5E; font-size: 36px; letter-spacing: 8px; margin: 0;'>{$otp}</h1>
                            </div>
                            <p style='color: #666; font-size: 13px;'>This OTP is valid for 10 minutes.</p>
                        </div>
                    </div>
                ";

                $mailResult = send_app_email($author['email'], $author['name'], 'NewsHub Author Password Reset OTP', $body);

                if ($mailResult['success']) {
                    $_SESSION['reset_email'] = $email;
                    $_SESSION['reset_user_type'] = 'author';
                    $_SESSION['author_otp_cooldown'] = time();
                    unset($_SESSION['author_otp_attempts']);
                    header("Location: verify-otp.php");
                    exit;
                }

                $message = "Could not send email right now. Please try again later.";
                $alert_class = 'alert-danger';
            } else {
                $_SESSION['author_otp_cooldown'] = time();
                $message = "If an author account exists for that email, a password reset OTP has been sent.";
                $alert_class = 'alert-info';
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
    <title>Author Password Recovery â€” NewsHub India</title>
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
                <span class="nh-auth-pill"><i class="fas fa-envelope"></i> Step 1 of 3</span>
                <h1>Reset Your Author Studio Password.</h1>
                <p>Enter your contributor email address to receive a secure 6-digit verification code.</p>

                <ul class="nh-auth-points">
                    <li><i class="fas fa-clock"></i> Valid for 10 minutes only</li>
                    <li><i class="fas fa-user-lock"></i> Portal-verified contributor flow</li>
                    <li><i class="fas fa-shield-halved"></i> Cooldown protected requests</li>
                </ul>
            </div>

            <div class="nh-auth-aside-foot">
                &copy; <?= date('Y') ?> NewsHub India &bull; Editorial Security
            </div>
        </aside>

        <main class="nh-auth-panel">
            <div class="nh-step-bar" aria-label="Recovery progress">
                <div class="nh-step-dot active"></div>
                <div class="nh-step-dot"></div>
                <div class="nh-step-dot"></div>
            </div>

            <div class="nh-auth-heading">
                <h2>Contributor Recovery</h2>
                <p>Remembered your password? <a href="login.php">Sign in to Studio</a></p>
            </div>

            <?php if ($message): ?>
                <?php $nhAlertCls = $alert_class === 'alert-info' ? 'nh-alert-info' : 'nh-alert-danger'; ?>
                <div class="nh-alert <?= $nhAlertCls ?>" role="alert">
                    <i class="fas <?= $alert_class === 'alert-info' ? 'fa-info-circle' : 'fa-exclamation-circle' ?>" style="margin-top:2px;"></i>
                    <div><?= e($message) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" id="authorForgotForm" novalidate>
                <?= csrf_field() ?>

                <div class="nh-field">
                    <label for="email">Contributor Email</label>
                    <div class="nh-input-wrap">
                        <i class="fas fa-envelope nh-input-icon"></i>
                        <input type="email" class="nh-input" id="email" name="email"
                               value="<?= e($_POST['email'] ?? '') ?>"
                               placeholder="author@amardip.me" required autocomplete="email" autofocus>
                    </div>
                </div>

                <button type="submit" class="nh-btn-primary" id="submitBtn">
                    <i class="fas fa-paper-plane"></i>
                    <span>Send Author OTP</span>
                </button>
            </form>

            <div class="nh-auth-links">
                <a href="login.php"><i class="fas fa-arrow-left"></i> Author Sign In</a>
                <a href="../index.php"><i class="fas fa-home"></i> Home Feed</a>
            </div>
        </main>
    </div>

    <script>
        document.getElementById('authorForgotForm').addEventListener('submit', function () {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Sending OTP...</span>';
        });
    </script>
</body>
</html>
