<?php
require_once __DIR__ . '/../config/database.php';
session_start();

// Block normal users/authors and require secret portal unlock before rendering Admin Login
enforce_admin_portal_access(true, false);

// If already logged in, redirect to dashboard
if (!empty($_SESSION['admin']) && !empty($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = "Security check failed. Please refresh and try again.";
    } else {
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $error = "Please enter both email and password.";
        } else {
            $rate = check_login_rate_limit($conn, 'admin', $email);
            if ($rate['blocked']) {
                $error = "Too many failed login attempts. Please wait {$rate['wait_minutes']} minute(s) before trying again.";
            } else {
                $stmt = $conn->prepare("SELECT id, name, email, password, role, status FROM admin WHERE email = ? LIMIT 1");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($user && password_verify($password, (string)$user['password'])) {
                    if (strtolower((string)($user['status'] ?? 'active')) !== 'active') {
                        record_login_attempt($conn, 'admin', $email);
                        $error = "This administrator account is currently inactive.";
                    } else {
                        clear_login_attempts($conn, 'admin', $email);
                        session_regenerate_id(true);
                        $_SESSION['admin'] = true;
                        $_SESSION['admin_id'] = (int)$user['id'];
                        $_SESSION['admin_email'] = $user['email'];
                        $_SESSION['admin_name'] = $user['name'];
                        $_SESSION['admin_role'] = $user['role'] ?? 'admin';
                        $_SESSION['nh_admin_portal_ok'] = true;
                        $_SESSION['nh_admin_portal_at'] = time();

                        if (table_exists($conn, 'admin_logs')) {
                            $ip = get_client_ip();
                            $log_stmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details) VALUES (?, 'Login', ?)");
                            if ($log_stmt) {
                                $detail = 'IP: ' . $ip;
                                $log_stmt->bind_param("is", $user['id'], $detail);
                                $log_stmt->execute();
                                $log_stmt->close();
                            }
                        }

                        header("Location: dashboard.php");
                        exit;
                    }
                } else {
                    record_login_attempt($conn, 'admin', $email);
                    $error = "Invalid email or password!";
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
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Console Sign In â€” NewsHub India</title>
    <?php include __DIR__ . '/../includes/auth-styles.php'; ?>
</head>
<body class="nh-auth-body nh-auth-admin">
    <div class="nh-auth-shell">
        <aside class="nh-auth-aside">
            <a href="../index.php" class="nh-auth-brand">
                <span class="nh-auth-logo"><i class="fas fa-shield-halved"></i></span>
                <span>
                    <span class="nh-auth-brand-name">NewsHub</span>
                    <span class="nh-auth-brand-sub">Command &amp; Governance</span>
                </span>
            </a>

            <div class="nh-auth-aside-copy">
                <span class="nh-auth-pill"><i class="fas fa-lock"></i> Admin Console</span>
                <h1>Editorial Control &amp; Platform Security.</h1>
                <p>Manage newsroom contributors, review stories, audit comments, monitor analytics, and safeguard platform operations.</p>

                <ul class="nh-auth-points">
                    <li><i class="fas fa-users-cog"></i> Manage authors, readers &amp; editorial roles</li>
                    <li><i class="fas fa-chart-pie"></i> Real-time analytics &amp; audit logs</li>
                    <li><i class="fas fa-key"></i> Protected by portal key &amp; brute-force guard</li>
                </ul>
            </div>

            <div class="nh-auth-aside-foot">
                &copy; <?= date('Y') ?> NewsHub India &bull; Restricted Executive Portal
            </div>
        </aside>

        <main class="nh-auth-panel">
            <div class="nh-auth-heading">
                <h2>Administrator Sign In</h2>
                <p>Authorized newsroom administrators only. All sign-ins are logged.</p>
            </div>

            <?php if ($error): ?>
                <div class="nh-alert nh-alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle" style="margin-top:2px;"></i>
                    <div><?= e($error) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" id="adminLoginForm" novalidate>
                <?= csrf_field() ?>

                <div class="nh-field">
                    <label for="email">Administrator Email</label>
                    <div class="nh-input-wrap">
                        <i class="fas fa-user-shield nh-input-icon"></i>
                        <input type="email" class="nh-input" id="email" name="email"
                               value="<?= e($_POST['email'] ?? '') ?>"
                               placeholder="admin@amardip.me" required autocomplete="email" autofocus>
                    </div>
                </div>

                <div class="nh-field">
                    <label for="password">Password</label>
                    <div class="nh-input-wrap">
                        <i class="fas fa-lock nh-input-icon"></i>
                        <input type="password" class="nh-input" id="password" name="password"
                               placeholder="Enter administrator password" required autocomplete="current-password">
                        <button type="button" class="nh-eye-btn" data-target="password" aria-label="Show password">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                    <div class="nh-caps-hint" id="capsHint"><i class="fas fa-triangle-exclamation"></i> Caps Lock is enabled</div>
                </div>

                <div style="background:#f4faf5;border:1px solid var(--nh-border);border-radius:12px;padding:11px 14px;margin-bottom:18px;font-size:.82rem;color:var(--nh-muted);display:flex;align-items:center;gap:10px;">
                    <i class="fas fa-shield-alt" style="color:var(--nh-leaf);font-size:1rem;"></i>
                    <span>IP activity and failed attempts are audited under platform security policy.</span>
                </div>

                <button type="submit" class="nh-btn-primary" id="submitBtn">
                    <i class="fas fa-right-to-bracket"></i>
                    <span>Access Admin Console</span>
                </button>
            </form>

            <div class="nh-auth-links" style="justify-content:center;">
                <a href="../index.php"><i class="fas fa-arrow-left"></i> Back to News Feed</a>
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

        document.getElementById('password').addEventListener('keyup', function (e) {
            const hint = document.getElementById('capsHint');
            if (hint && e.getModifierState) hint.classList.toggle('show', e.getModifierState('CapsLock'));
        });

        document.getElementById('adminLoginForm').addEventListener('submit', function() {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Authenticating...</span>';
        });
    </script>
</body>
</html>
