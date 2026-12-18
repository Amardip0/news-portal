<?php
require_once __DIR__ . '/../config/database.php';
session_start();

require_once __DIR__ . '/../config/google_oauth.php';
ensure_user_auth_columns($conn);

$googleCfg = nh_google_oauth_config();
$error = '';
$oauth_info = '';
$success_msg = $_SESSION['reset_success'] ?? '';
if ($success_msg !== '') {
    unset($_SESSION['reset_success']);
}
if (($_GET['notice'] ?? '') === 'login_required' && $oauth_info === '') {
    $oauth_info = 'Please sign in to access that page.';
}
if (isset($_GET['oauth_error'])) {
    $oauthErrCode = (string)$_GET['oauth_error'];
    if ($oauthErrCode === 'not_configured') {
        $oauth_info = 'Google Sign-In is ready on the UI. To activate it, add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in .env (local) or Vercel Environment Variables.';
    } elseif ($oauthErrCode === 'gh_not_configured') {
        $oauth_info = 'GitHub Sign-In is ready on the UI. To activate it, add GITHUB_CLIENT_ID and GITHUB_CLIENT_SECRET in .env (local) or Vercel Environment Variables.';
    } else {
        $oauthErrors = [
            'cancelled'  => 'OAuth Sign-In was cancelled. You can sign in with your email and password below.',
            'state'      => 'Sign-In session expired for your security. Please try again.',
            'token'      => 'Could not verify your authorization code. Please try again.',
            'unverified' => 'Your provider email must be verified before signing in.',
            'account'    => 'Unable to create or load your Reader account from the provider.',
        ];
        $error = $oauthErrors[$oauthErrCode] ?? 'OAuth Sign-In could not be completed.';
    }
}
$redirect_to = safe_redirect_target($_GET['redirect'] ?? ($_POST['redirect'] ?? ''), 'index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Security check failed. Please refresh and try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $error = "Please enter both email and password.";
        } else {
            $rate = check_login_rate_limit($conn, 'user', $email);
            if ($rate['blocked']) {
                $error = "Too many failed login attempts. Please wait {$rate['wait_minutes']} minute(s) before trying again.";
            } else {
                $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $res = $stmt->get_result();
                $user = $res->fetch_assoc();
                $stmt->close();

                if ($user && !empty($user['password']) && password_verify($password, $user['password'])) {
                    clear_login_attempts($conn, 'user', $email);

                    if ((int)($user['email_verified'] ?? 0) !== 1) {
                        require_once __DIR__ . '/../config/mail.php';
                        $_SESSION['pending_verify_email'] = $user['email'];
                        $_SESSION['verify_resend_after'] = time() + 60;
                        $sendRes = nh_issue_user_email_verification($conn, (int)$user['id'], $user['email'], $user['name'], $redirect_to);
                        $notice = !empty($sendRes['mail_sent']) ? 'verify_required' : 'mail_delayed';
                        $verifyUrl = 'verify-email.php?notice=' . $notice
                            . ($redirect_to !== 'index.php' ? '&redirect=' . rawurlencode($redirect_to) : '');
                        header('Location: ' . $verifyUrl);
                        exit;
                    }

                    nh_complete_reader_login($conn, $user);

                    header("Location: " . app_url($redirect_to));
                    exit;
                } else {
                    record_login_attempt($conn, 'user', $email);
                    $authProv = strtolower((string)($user['auth_provider'] ?? 'local'));
                    $hasLocalPw = isset($user['has_local_password']) ? ((int)$user['has_local_password'] === 1) : ($authProv === 'local');
                    if ($user && !$hasLocalPw && in_array($authProv, ['google', 'github'], true)) {
                        $provName = $authProv === 'github' ? 'GitHub' : 'Google';
                        $error = "This account uses {$provName} Sign-In. Please log in with {$provName} or use Forgot Password to set a password.";
                    } else {
                        $error = "Invalid email or password!";
                    }

                    if (isset($user['id'])) {
                        $ip_address = get_client_ip();
                        $user_agent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
                        $location = ($ip_address === '127.0.0.1' || $ip_address === '::1') ? 'Local' : ($ip_address ?: 'Unknown');

                        $failed_stmt = $conn->prepare("
                            INSERT INTO login_history (user_id, ip_address, user_agent, location, status)
                            VALUES (?, ?, ?, ?, 'failed')
                        ");
                        if ($failed_stmt) {
                            $failed_stmt->bind_param("isss", $user['id'], $ip_address, $user_agent, $location);
                            $failed_stmt->execute();
                            $failed_stmt->close();
                        }
                    }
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
    <title>Sign In &mdash; NewsHub India</title>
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
                <span class="nh-auth-pill"><i class="fas fa-newspaper"></i> NewsHub India</span>
                <h1>Verified Journalism. Zero Clutter.</h1>
                <p>Sign in to continue reading curated stories from across India, save bookmarks, rate articles, and
                    track your reading history.</p>

                <ul class="nh-auth-points">
                    <li><i class="fas fa-bookmark"></i> Sync saved stories across every visit</li>
                    <li><i class="fas fa-star"></i> Rate articles &amp; join newsroom discussions</li>
                    <li><i class="fas fa-shield-halved"></i> Protected login &amp; OTP password recovery</li>
                </ul>
            </div>

            <div class="nh-auth-aside-foot">
                &copy; <?= date('Y') ?> NewsHub India &bull; Trusted Digital Reporting
                <span class="nh-a-footprint" title="NewsHub Edition">A</span>
            </div>
        </aside>

        <main class="nh-auth-panel">
            <div class="nh-auth-heading">
                <h2>Welcome back</h2>
                <p>New to NewsHub? <a
                        href="register.php<?= $redirect_to !== '' ? '?redirect=' . urlencode($redirect_to) : '' ?>">Create
                        a free account</a></p>
            </div>

            <?php if ($error): ?>
            <div class="nh-alert nh-alert-danger" role="alert">
                <i class="fas fa-exclamation-circle" style="margin-top:2px;"></i>
                <div><?= e($error) ?></div>
            </div>
            <?php elseif ($oauth_info): ?>
            <div class="nh-alert nh-alert-warning" role="alert">
                <i class="fas fa-circle-info" style="margin-top:2px;"></i>
                <div><?= e($oauth_info) ?></div>
            </div>
            <?php elseif ($success_msg): ?>
            <div class="nh-alert nh-alert-success" role="alert">
                <i class="fas fa-check-circle" style="margin-top:2px;"></i>
                <div><?= e($success_msg) ?></div>
            </div>
            <?php endif; ?>

            <form method="POST" id="loginForm" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="redirect" value="<?= e($redirect_to) ?>">

                <div class="nh-field">
                    <label for="email">Email Address</label>
                    <div class="nh-input-wrap">
                        <i class="fas fa-envelope nh-input-icon"></i>
                        <input type="email" class="nh-input" id="email" name="email"
                            value="<?= e($_POST['email'] ?? '') ?>" placeholder="reader@newshub.in" required
                            autocomplete="email" autofocus>
                    </div>
                </div>

                <div class="nh-field">
                    <label for="password">Password</label>
                    <div class="nh-input-wrap">
                        <i class="fas fa-lock nh-input-icon"></i>
                        <input type="password" class="nh-input" id="password" name="password"
                            placeholder="Enter your password" required autocomplete="current-password">
                        <button type="button" class="nh-eye-btn" data-target="password" aria-label="Show password">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                    <div class="nh-caps-hint" id="capsHint"><i class="fas fa-triangle-exclamation"></i> Caps Lock is
                        enabled</div>
                </div>

                <div class="nh-row-between">
                    <label class="nh-check-label">
                        <input type="checkbox" name="remember" id="remember">
                        <span>Keep me signed in</span>
                    </label>
                    <a href="forgot-password.php"
                        style="color:var(--nh-forest);font-weight:600;text-decoration:none;font-size:.86rem;">
                        Forgot password?
                    </a>
                </div>

                <button type="submit" class="nh-btn-primary" id="submitBtn">
                    <i class="fas fa-arrow-right-to-bracket"></i>
                    <span>Sign In to NewsHub</span>
                </button>
            </form>

            <div class="nh-divider">or continue with</div>

            <?= nh_render_google_auth_button($redirect_to, '10px') ?>

            <a href="../guest-feed.php" class="nh-btn-secondary">
                <i class="fas fa-book-open"></i>
                <span>Browse as Guest Reader</span>
            </a>

            <div class="nh-auth-links">
                <a href="../index.php"><i class="fas fa-home"></i> Home Feed</a>
                <a href="../contact.php"><i class="fas fa-headset"></i> Newsroom Support</a>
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
            this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });

    document.getElementById('password').addEventListener('keyup', function(e) {
        const hint = document.getElementById('capsHint');
        if (hint && e.getModifierState) hint.classList.toggle('show', e.getModifierState('CapsLock'));
    });

    document.getElementById('loginForm').addEventListener('submit', function() {
        const btn = document.getElementById('submitBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Signing in...</span>';
    });
    </script>
    <?php include_once __DIR__ . '/../includes/staff-shortcut.php'; ?>
</body>

</html>