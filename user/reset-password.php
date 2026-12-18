<?php
require_once __DIR__ . '/../config/database.php';
session_start();

if (!isset($_SESSION['otp_verified']) || !isset($_SESSION['reset_email'])) {
    header("Location: forgot-password.php");
    exit;
}

if (isset($_SESSION['otp_verified_time']) && (time() - $_SESSION['otp_verified_time'] > 600)) {
    $_SESSION = [];
    session_regenerate_id(true);
    header("Location: forgot-password.php?expired=1");
    exit;
}

$email = $_SESSION['reset_email'];
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $message = "Security check failed. Please refresh and try again.";
        $message_type = 'danger';
    } else {
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        $errors = [];
        if (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters long.";
        }
        if (!preg_match("/[a-z]/", $password)) {
            $errors[] = "Password must contain at least one lowercase letter.";
        }
        if (!preg_match("/[A-Z]/", $password)) {
            $errors[] = "Password must contain at least one uppercase letter.";
        }
        if (!preg_match("/[0-9]/", $password)) {
            $errors[] = "Password must contain at least one number.";
        }
        if ($password !== $confirm_password) {
            $errors[] = "Passwords do not match.";
        }

        if (empty($errors)) {
            ensure_user_auth_columns($conn);
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ?, has_local_password = 1, email_verified = 1, otp_code = NULL, otp_expire = NULL WHERE email = ?");
            $stmt->bind_param("ss", $hashed_password, $email);

            if ($stmt->execute()) {
                $_SESSION = [];
                session_regenerate_id(true);
                $_SESSION['reset_success'] = "Password changed successfully! You can now login with your new password.";
                header("Location: login.php");
                exit;
            } else {
                $message = "Failed to update password. Please try again.";
                $message_type = 'danger';
            }
            $stmt->close();
        } else {
            $message = implode("<br>", array_map('e', $errors));
            $message_type = 'danger';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password â€” NewsHub India</title>
    <?php include __DIR__ . '/../includes/auth-styles.php'; ?>
</head>
<body class="nh-auth-body nh-auth-reader">
    <div class="nh-auth-shell">
        <aside class="nh-auth-aside">
            <a href="../index.php" class="nh-auth-brand">
                <span class="nh-auth-logo"><i class="fas fa-lock"></i></span>
                <span>
                    <span class="nh-auth-brand-name">NewsHub</span>
                    <span class="nh-auth-brand-sub">Set New Password</span>
                </span>
            </a>

            <div class="nh-auth-aside-copy">
                <span class="nh-auth-pill"><i class="fas fa-shield-check"></i> Step 3 of 3</span>
                <h1>Create a Strong New Password.</h1>
                <p>Your OTP is verified for <strong><?= e($email) ?></strong>. Set a fresh password to finish recovering your account.</p>

                <ul class="nh-auth-points">
                    <li><i class="fas fa-check"></i> Minimum 8 characters</li>
                    <li><i class="fas fa-font"></i> Uppercase &amp; lowercase letters</li>
                    <li><i class="fas fa-hashtag"></i> At least one numeric digit</li>
                </ul>
            </div>

            <div class="nh-auth-aside-foot">
                &copy; <?= date('Y') ?> NewsHub India &bull; Account Protected
            </div>
        </aside>

        <main class="nh-auth-panel">
            <div class="nh-step-bar" aria-label="Recovery progress">
                <div class="nh-step-dot active"></div>
                <div class="nh-step-dot active"></div>
                <div class="nh-step-dot active"></div>
            </div>

            <div class="nh-auth-heading">
                <h2>Set new password</h2>
                <p>Updating credentials for <strong><?= e($email) ?></strong></p>
            </div>

            <?php if ($message): ?>
                <div class="nh-alert nh-alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle" style="margin-top:2px;"></i>
                    <div><?= $message ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" id="resetForm" novalidate>
                <?= csrf_field() ?>

                <div class="nh-field">
                    <label for="password">New Password</label>
                    <div class="nh-input-wrap">
                        <i class="fas fa-lock nh-input-icon"></i>
                        <input type="password" class="nh-input" id="password" name="password"
                               placeholder="Minimum 8 characters" required autocomplete="new-password" autofocus>
                        <button type="button" class="nh-eye-btn" data-target="password" aria-label="Show password">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                    <div class="nh-strength-bar"><div class="nh-strength-fill" id="strengthFill"></div></div>
                    <div class="nh-req-grid">
                        <div class="nh-req-item" id="req-len"><i class="fas fa-circle" style="font-size:6px;"></i> 8+ characters</div>
                        <div class="nh-req-item" id="req-up"><i class="fas fa-circle" style="font-size:6px;"></i> 1 uppercase (A-Z)</div>
                        <div class="nh-req-item" id="req-low"><i class="fas fa-circle" style="font-size:6px;"></i> 1 lowercase (a-z)</div>
                        <div class="nh-req-item" id="req-num"><i class="fas fa-circle" style="font-size:6px;"></i> 1 number (0-9)</div>
                    </div>
                </div>

                <div class="nh-field">
                    <label for="confirm_password">Confirm New Password</label>
                    <div class="nh-input-wrap">
                        <i class="fas fa-lock nh-input-icon"></i>
                        <input type="password" class="nh-input" id="confirm_password" name="confirm_password"
                               placeholder="Re-enter your new password" required autocomplete="new-password">
                        <button type="button" class="nh-eye-btn" data-target="confirm_password" aria-label="Show confirm password">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="nh-btn-primary" id="submitBtn">
                    <i class="fas fa-check-double"></i>
                    <span>Update Password</span>
                </button>
            </form>

            <div class="nh-auth-links">
                <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Sign In</a>
            </div>
        </main>
    </div>

    <script>
        document.querySelectorAll('.nh-eye-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const input = document.getElementById(this.dataset.target);
                const icon = this.querySelector('i');
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                icon.classList.toggle('fa-eye', !show);
                icon.classList.toggle('fa-eye-slash', show);
            });
        });

        const pw = document.getElementById('password');
        const fill = document.getElementById('strengthFill');
        pw.addEventListener('input', function () {
            const v = this.value;
            const checks = {
                'req-len': v.length >= 8,
                'req-up': /[A-Z]/.test(v),
                'req-low': /[a-z]/.test(v),
                'req-num': /[0-9]/.test(v)
            };
            let score = 0;
            Object.entries(checks).forEach(([id, ok]) => {
                document.getElementById(id).classList.toggle('met', ok);
                if (ok) score++;
            });
            fill.style.width = (score * 25) + '%';
            fill.style.backgroundColor = score <= 1 ? '#dc2626' : (score <= 3 ? '#d97706' : '#16a34a');
        });

        document.getElementById('resetForm').addEventListener('submit', function () {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Updating password...</span>';
        });
    </script>
</body>
</html>
