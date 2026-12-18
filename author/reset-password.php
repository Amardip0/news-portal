<?php
require_once __DIR__ . '/../config/database.php';
session_start();
enforce_author_portal_access(false, false);

// Check if user is verified
if (empty($_SESSION['reset_user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['reset_user_id'];
$user_type = ($_SESSION['reset_user_type'] ?? 'author') === 'user' ? 'user' : 'author';
$user_name = (string)($_SESSION['reset_user_name'] ?? 'Author');

$message = '';
$alert_class = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $message = "Invalid security token. Please refresh and try again.";
        $alert_class = 'alert-danger';
    } else {
        $password = (string)($_POST['password'] ?? '');
        $confirm_password = (string)($_POST['confirm_password'] ?? '');

        $errors = [];

        if ($password === '') {
            $errors[] = "Password is required";
        } elseif (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters";
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $errors[] = "Password must contain at least one uppercase letter";
        } elseif (!preg_match('/[a-z]/', $password)) {
            $errors[] = "Password must contain at least one lowercase letter";
        } elseif (!preg_match('/[0-9]/', $password)) {
            $errors[] = "Password must contain at least one number";
        } elseif (!preg_match('/[^A-Za-z0-9]/', $password)) {
            $errors[] = "Password must contain at least one special character";
        }

        if ($password !== $confirm_password) {
            $errors[] = "Passwords do not match";
        }

        if (empty($errors)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            if ($user_type === 'user') {
                $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            } else {
                $update = $conn->prepare("UPDATE authors SET password = ? WHERE id = ?");
            }

            $update->bind_param("si", $hashed_password, $user_id);

            if ($update->execute()) {
                unset(
                    $_SESSION['reset_email'],
                    $_SESSION['reset_user_id'],
                    $_SESSION['reset_user_name'],
                    $_SESSION['reset_user_type']
                );

                $_SESSION['success_message'] = "Password reset successfully! Please login with your new password.";
                header("Location: " . ($user_type === 'user' ? '../user/login.php' : 'login.php'));
                exit;
            } else {
                $message = "Failed to reset password. Please try again.";
                $alert_class = 'alert-danger';
            }
        } else {
            $message = implode(" | ", $errors);
            $alert_class = 'alert-danger';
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
    <title>Reset Author Password â€” NewsHub India</title>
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
                <span class="nh-auth-pill"><i class="fas fa-lock"></i> Step 3 of 3</span>
                <h1>Set a Strong Studio Password.</h1>
                <p>Welcome back, <strong><?= e($user_name) ?></strong>. Choose a secure contributor password containing uppercase, lowercase, a digit, and a symbol.</p>

                <ul class="nh-auth-points">
                    <li><i class="fas fa-check"></i> At least 8 characters</li>
                    <li><i class="fas fa-font"></i> Uppercase &amp; lowercase letters</li>
                    <li><i class="fas fa-asterisk"></i> Digit &amp; special character</li>
                </ul>
            </div>

            <div class="nh-auth-aside-foot">
                &copy; <?= date('Y') ?> NewsHub India &bull; Verified Contributors
            </div>
        </aside>

        <main class="nh-auth-panel">
            <div class="nh-step-bar" aria-label="Recovery progress">
                <div class="nh-step-dot active"></div>
                <div class="nh-step-dot active"></div>
                <div class="nh-step-dot active"></div>
            </div>

            <div class="nh-auth-heading">
                <h2>Create New Password</h2>
                <p>Resetting credentials for <strong><?= e($user_name) ?></strong></p>
            </div>

            <?php if ($message): ?>
                <div class="nh-alert nh-alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle" style="margin-top:2px;"></i>
                    <div><?= e($message) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" id="authorResetForm" novalidate>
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
                        <div class="nh-req-item" id="req-len"><i class="fas fa-circle" style="font-size:6px;"></i> 8+ chars &amp; lowercase</div>
                        <div class="nh-req-item" id="req-up"><i class="fas fa-circle" style="font-size:6px;"></i> 1 uppercase (A-Z)</div>
                        <div class="nh-req-item" id="req-num"><i class="fas fa-circle" style="font-size:6px;"></i> 1 number (0-9)</div>
                        <div class="nh-req-item" id="req-sym"><i class="fas fa-circle" style="font-size:6px;"></i> 1 symbol (!@#$)</div>
                    </div>
                </div>

                <div class="nh-field">
                    <label for="confirm_password">Confirm Password</label>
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
                    <span>Update Studio Password</span>
                </button>
            </form>

            <div class="nh-auth-links">
                <a href="login.php"><i class="fas fa-arrow-left"></i> Author Sign In</a>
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
                'req-len': v.length >= 8 && /[a-z]/.test(v),
                'req-up': /[A-Z]/.test(v),
                'req-num': /[0-9]/.test(v),
                'req-sym': /[^A-Za-z0-9]/.test(v)
            };
            let score = 0;
            Object.entries(checks).forEach(([id, ok]) => {
                document.getElementById(id).classList.toggle('met', ok);
                if (ok) score++;
            });
            fill.style.width = (score * 25) + '%';
            fill.style.backgroundColor = score <= 1 ? '#dc2626' : (score <= 3 ? '#d97706' : '#16a34a');
        });

        document.getElementById('authorResetForm').addEventListener('submit', function () {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Saving password...</span>';
        });
    </script>
</body>
</html>
