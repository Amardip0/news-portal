<?php
require_once __DIR__ . '/../config/database.php';
session_start();
require_once __DIR__ . '/../config/mail.php';

require_once __DIR__ . '/../config/google_oauth.php';

ensure_user_auth_columns($conn);
$googleCfg = nh_google_oauth_config();
$error = '';
$success = '';
$redirect_to = safe_redirect_target($_GET['redirect'] ?? ($_POST['redirect'] ?? ''), '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = "Security check failed. Please refresh and try again.";
    } else {
        $full_name = trim($_POST['full-name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm-password'] ?? '';
        $terms = isset($_POST['terms']);

        if ($full_name === '' || $email === '') {
            $error = "Full name and email are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } elseif (!$terms) {
            $error = "You must accept the Terms of Service.";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match.";
        } elseif (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $error = "Password must be at least 8 characters with an uppercase letter and a number.";
        } else {
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($res->num_rows > 0) {
                $error = "Email already registered.";
            } else {
                ensure_user_auth_columns($conn);
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (name, email, password, email_verified, auth_provider) VALUES (?, ?, ?, 0, 'local')");
                $stmt->bind_param("sss", $full_name, $email, $hashed_password);

                if ($stmt->execute()) {
                    $newUserId = (int)$stmt->insert_id;
                    $stmt->close();

                    $_SESSION['pending_verify_email'] = $email;
                    $_SESSION['verify_resend_after'] = time() + 60;
                    $verifyMail = nh_issue_user_email_verification($conn, $newUserId, $email, $full_name, $redirect_to);
                    $notice = !empty($verifyMail['mail_sent']) ? 'registered' : 'mail_delayed';
                    $verifyRedirect = 'verify-email.php?notice=' . $notice
                        . ($redirect_to !== '' && $redirect_to !== 'index.php' ? '&redirect=' . rawurlencode($redirect_to) : '');
                    header('Location: ' . $verifyRedirect);
                    exit;
                } else {
                    $stmt->close();
                    $error = "Error registering user.";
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
    <title>Create Account â€” NewsHub India</title>
    <?php include __DIR__ . '/../includes/auth-styles.php'; ?>
</head>
<body class="nh-auth-body nh-auth-reader">
    <div class="nh-auth-shell">
        <aside class="nh-auth-aside">
            <a href="../index.php" class="nh-auth-brand">
                <span class="nh-auth-logo"><i class="fas fa-tree"></i></span>
                <span>
                    <span class="nh-auth-brand-name">NewsHub</span>
                    <span class="nh-auth-brand-sub">India Digital Desk</span>
                </span>
            </a>

            <div class="nh-auth-aside-copy">
                <span class="nh-auth-pill"><i class="fas fa-user-plus"></i> Join Free</span>
                <h1>Start Your Personalized News Feed.</h1>
                <p>Create your reader profile in seconds to unlock unlimited articles, saved bookmarks, star ratings, and live notifications.</p>

                <ul class="nh-auth-points">
                    <li><i class="fas fa-infinity"></i> Unlimited reading across 9 categories</li>
                    <li><i class="fas fa-comments"></i> Post comments &amp; reply in real time</li>
                    <li><i class="fas fa-bell"></i> Instant updates &amp; reading streak tracking</li>
                </ul>
            </div>

            <div class="nh-auth-aside-foot">
                &copy; <?= date('Y') ?> NewsHub India &bull; Free Digital Membership
                <span class="nh-a-footprint" title="NewsHub Edition">A</span>
            </div>
        </aside>

        <main class="nh-auth-panel">
            <div class="nh-auth-heading">
                <h2>Create your account</h2>
                <p>Already have an account? <a href="login.php<?= $redirect_to !== '' ? '?redirect=' . urlencode($redirect_to) : '' ?>">Sign in</a></p>
            </div>

            <?php if ($error): ?>
                <div class="nh-alert nh-alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle" style="margin-top:2px;"></i>
                    <div><?= e($error) ?></div>
                </div>
            <?php elseif ($success): ?>
                <div class="nh-alert nh-alert-success" role="alert">
                    <i class="fas fa-check-circle" style="margin-top:2px;"></i>
                    <div><?= $success ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" id="registerForm" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="redirect" value="<?= e($redirect_to) ?>">

                <div class="nh-field">
                    <label for="full-name">Full Name</label>
                    <div class="nh-input-wrap">
                        <i class="fas fa-user nh-input-icon"></i>
                        <input type="text" class="nh-input" id="full-name" name="full-name"
                               value="<?= e($_POST['full-name'] ?? '') ?>"
                               placeholder="Aarav Sharma" required autocomplete="name" autofocus>
                    </div>
                </div>

                <div class="nh-field">
                    <label for="email">Email Address</label>
                    <div class="nh-input-wrap">
                        <i class="fas fa-envelope nh-input-icon"></i>
                        <input type="email" class="nh-input" id="email" name="email"
                               value="<?= e($_POST['email'] ?? '') ?>"
                               placeholder="aarav@newshub.in" required autocomplete="email">
                    </div>
                </div>

                <div class="nh-field">
                    <label for="password">Password</label>
                    <div class="nh-input-wrap">
                        <i class="fas fa-lock nh-input-icon"></i>
                        <input type="password" class="nh-input" id="password" name="password"
                               placeholder="Minimum 8 characters" required autocomplete="new-password">
                        <button type="button" class="nh-eye-btn" data-target="password" aria-label="Show password">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                    <div class="nh-strength-bar"><div class="nh-strength-fill" id="strengthFill"></div></div>
                    <div class="nh-strength-meta">
                        <span id="strengthText">Enter a strong password</span>
                    </div>
                    <div class="nh-req-grid">
                        <div class="nh-req-item" id="req-length"><i class="fas fa-circle" style="font-size:6px;"></i> 8+ characters</div>
                        <div class="nh-req-item" id="req-upper"><i class="fas fa-circle" style="font-size:6px;"></i> 1 uppercase (A-Z)</div>
                        <div class="nh-req-item" id="req-number"><i class="fas fa-circle" style="font-size:6px;"></i> 1 number (0-9)</div>
                        <div class="nh-req-item" id="req-match"><i class="fas fa-circle" style="font-size:6px;"></i> Passwords match</div>
                    </div>
                </div>

                <div class="nh-field">
                    <label for="confirm-password">Confirm Password</label>
                    <div class="nh-input-wrap">
                        <i class="fas fa-lock nh-input-icon"></i>
                        <input type="password" class="nh-input" id="confirm-password" name="confirm-password"
                               placeholder="Re-enter your password" required autocomplete="new-password">
                        <button type="button" class="nh-eye-btn" data-target="confirm-password" aria-label="Show confirm password">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="nh-field">
                    <label class="nh-check-label">
                        <input type="checkbox" name="terms" id="terms" <?= isset($_POST['terms']) ? 'checked' : '' ?> required>
                        <span>I agree to the <a href="../terms.php">Terms of Service</a> and <a href="../privacy.php">Privacy Policy</a></span>
                    </label>
                </div>

                <button type="submit" class="nh-btn-primary" id="submitBtn">
                    <i class="fas fa-user-plus"></i>
                    <span>Create Account</span>
                </button>
            </form>

            <div class="nh-divider">or sign up with</div>
            <?= nh_render_google_auth_button($redirect_to, '8px') ?>

            <div class="nh-auth-links">
                <a href="../index.php"><i class="fas fa-home"></i> Home Feed</a>
                <a href="../guest-feed.php"><i class="fas fa-book-open"></i> Browse as Guest</a>
            </div>
        </main>
    </div>

    <script>
        document.querySelectorAll('.nh-eye-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const input = document.getElementById(this.dataset.target);
                const icon = this.querySelector('i');
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                icon.classList.toggle('fa-eye', !show);
                icon.classList.toggle('fa-eye-slash', show);
            });
        });

        const pwInput = document.getElementById('password');
        const cpwInput = document.getElementById('confirm-password');
        const fill = document.getElementById('strengthFill');
        const sText = document.getElementById('strengthText');

        function setReq(id, ok) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.toggle('met', ok);
            const icon = el.querySelector('i');
            icon.className = ok ? 'fas fa-check-circle' : 'fas fa-circle';
            icon.style.fontSize = ok ? '11px' : '6px';
        }

        function updatePasswordChecklist() {
            const pw = pwInput.value;
            const cpw = cpwInput.value;
            const hasLen = pw.length >= 8;
            const hasUp  = /[A-Z]/.test(pw);
            const hasNum = /[0-9]/.test(pw);
            const hasSpec = /[^A-Za-z0-9]/.test(pw);
            const matches = pw.length > 0 && pw === cpw;

            setReq('req-length', hasLen);
            setReq('req-upper', hasUp);
            setReq('req-number', hasNum);
            setReq('req-match', matches);

            const score = (hasLen ? 1 : 0) + (hasUp ? 1 : 0) + (hasNum ? 1 : 0) + (hasSpec ? 1 : 0);
            const widths = ['0%', '25%', '50%', '75%', '100%'];
            const colors = ['#e5e7eb', '#dc2626', '#f59e0b', '#22c55e', '#15803d'];
            const labels = ['Enter a strong password', 'Weak password', 'Fair password', 'Good password', 'Strong password'];
            fill.style.width = pw ? widths[score] : '0%';
            fill.style.backgroundColor = colors[score];
            sText.textContent = pw ? labels[score] : labels[0];
        }

        pwInput.addEventListener('input', updatePasswordChecklist);
        cpwInput.addEventListener('input', updatePasswordChecklist);

        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('submitBtn');
            const nameVal = document.getElementById('full-name').value.trim();
            const emailVal = document.getElementById('email').value.trim();
            const pw = pwInput.value;
            const cpw = cpwInput.value;
            const terms = document.getElementById('terms').checked;

            if (nameVal.length < 2 || !emailVal.includes('@') || pw.length < 8 || !/[A-Z]/.test(pw) || !/[0-9]/.test(pw) || pw !== cpw || !terms) {
                return;
            }
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Creating Account...</span>';
        });
    </script>
    <?php include_once __DIR__ . '/../includes/staff-shortcut.php'; ?>
</body>
</html>
