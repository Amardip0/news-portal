<?php
require_once __DIR__ . '/../config/database.php';
session_start();

// Hide Author Portal behind stealth key & block logged-in regular readers
enforce_author_portal_access(true, false);

// Check if already logged in
if (isset($_SESSION['author_id'], $_SESSION['author_role']) && $_SESSION['author_role'] === 'author') {
    header("Location: dashboard.php");
    exit;
}

$error = '';
$success_msg = $_SESSION['success_message'] ?? '';
if ($success_msg !== '') {
    unset($_SESSION['success_message']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = "Invalid security token. Please refresh the page and try again.";
    } else {
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $error = "Please enter both email and password.";
        } else {
            // Check author in database first to read per-author max attempt limit if configured
            $stmt = $conn->prepare("SELECT id, name, email, password, author_status, profile_picture, login_attempts, two_factor_auth FROM authors WHERE email = ? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $author = ($result && $result->num_rows > 0) ? $result->fetch_assoc() : null;
            $stmt->close();

            $maxTries = $author ? max(3, min(10, (int)($author['login_attempts'] ?? 5))) : 5;
            $rate = check_login_rate_limit($conn, 'author', $email, $maxTries);

            if ($rate['blocked']) {
                $error = "Too many failed login attempts. Please wait {$rate['wait_minutes']} minute(s) before trying again.";
            } elseif ($author && password_verify($password, $author['password'])) {
                $statusLower = strtolower((string)($author['author_status'] ?? 'pending'));
                if (in_array($statusLower, ['active', 'approved'], true)) {
                    clear_login_attempts($conn, 'author', $email);
                    session_regenerate_id(true);

                    $_SESSION['author_id'] = (int)$author['id'];
                    $_SESSION['author_name'] = $author['name'];
                    $_SESSION['author_email'] = $author['email'];
                    $_SESSION['author_status'] = $author['author_status'];
                    $_SESSION['author_role'] = 'author';
                    $_SESSION['profile_pic'] = $author['profile_picture'] ?: 'author_default.jpg';
                    $_SESSION['author_last_activity'] = time();

                    $update = $conn->prepare("UPDATE authors SET last_login = NOW() WHERE id = ?");
                    if ($update) {
                        $update->bind_param("i", $author['id']);
                        $update->execute();
                        $update->close();
                    }

                    if (table_exists($conn, 'author_sessions')) {
                        $sid = session_id();
                        $ip  = get_client_ip();
                        $ua  = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
                        if ($sStmt = $conn->prepare("INSERT INTO author_sessions (author_id, session_id, ip_address, user_agent, last_active, created_at) VALUES (?, ?, ?, ?, NOW(), NOW()) ON DUPLICATE KEY UPDATE last_active = NOW(), ip_address = VALUES(ip_address), user_agent = VALUES(user_agent)")) {
                            $sStmt->bind_param('isss', $author['id'], $sid, $ip, $ua);
                            $sStmt->execute();
                            $sStmt->close();
                        }
                    }

                    header("Location: dashboard.php");
                    exit;
                } else {
                    record_login_attempt($conn, 'author', $email);
                    $statusLabel = ucfirst($statusLower);
                    $error = "Your account is currently {$statusLabel}. Please contact admin for approval.";
                }
            } else {
                record_login_attempt($conn, 'author', $email);
                $error = "Invalid email or password!";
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
    <title>Author Studio Sign In â€” NewsHub India</title>
    <?php include __DIR__ . '/../includes/auth-styles.php'; ?>
</head>
<body class="nh-auth-body nh-auth-author">
    <div class="nh-auth-shell">
        <aside class="nh-auth-aside">
            <a href="../index.php" class="nh-auth-brand">
                <span class="nh-auth-logo"><i class="fas fa-pen-nib"></i></span>
                <span>
                    <span class="nh-auth-brand-name">NewsHub</span>
                    <span class="nh-auth-brand-sub">Editorial Desk</span>
                </span>
            </a>

            <div class="nh-auth-aside-copy">
                <span class="nh-auth-pill"><i class="fas fa-feather-pointed"></i> Author Studio</span>
                <h1>Publish Stories That Shape Conversations.</h1>
                <p>Access your editorial workspace to draft breaking news, monitor article reach, respond to readers, and manage your desk profile.</p>

                <ul class="nh-auth-points">
                    <li><i class="fas fa-file-pen"></i> Full newsroom editor with media &amp; tags</li>
                    <li><i class="fas fa-chart-line"></i> Live view, rating &amp; comment analytics</li>
                    <li><i class="fas fa-user-lock"></i> Invite-only verified contributor access</li>
                </ul>
            </div>

            <div class="nh-auth-aside-foot">
                &copy; <?= date('Y') ?> NewsHub India &bull; Verified Contributors Only
            </div>
        </aside>

        <main class="nh-auth-panel">
            <div class="nh-auth-heading">
                <h2>Author Studio Sign In</h2>
                <p>Sign in with credentials provisioned by the Editorial Admin.</p>
            </div>

            <?php if ($error): ?>
                <div class="nh-alert nh-alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle" style="margin-top:2px;"></i>
                    <div><?= e($error) ?></div>
                </div>
            <?php elseif ($success_msg): ?>
                <div class="nh-alert nh-alert-success" role="alert">
                    <i class="fas fa-check-circle" style="margin-top:2px;"></i>
                    <div><?= e($success_msg) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" id="authorLoginForm" novalidate>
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

                <div class="nh-field">
                    <label for="password">Password</label>
                    <div class="nh-input-wrap">
                        <i class="fas fa-lock nh-input-icon"></i>
                        <input type="password" class="nh-input" id="password" name="password"
                               placeholder="Enter your studio password" required autocomplete="current-password">
                        <button type="button" class="nh-eye-btn" data-target="password" aria-label="Show password">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                    <div class="nh-caps-hint" id="capsHint"><i class="fas fa-triangle-exclamation"></i> Caps Lock is enabled</div>
                </div>

                <div class="nh-row-between">
                    <span style="color:var(--nh-muted);font-size:.82rem;">
                        <i class="fas fa-shield-alt" style="color:var(--nh-leaf);margin-right:4px;"></i> Session protected
                    </span>
                    <a href="forgot-password.php" style="color:var(--nh-forest);font-weight:600;text-decoration:none;font-size:.86rem;">
                        Forgot password?
                    </a>
                </div>

                <button type="submit" class="nh-btn-primary" id="submitBtn">
                    <i class="fas fa-pen-to-square"></i>
                    <span>Enter Author Studio</span>
                </button>
            </form>

            <div class="nh-auth-links">
                <a href="../index.php"><i class="fas fa-home"></i> Back to Home Feed</a>
                <a href="../contact.php"><i class="fas fa-envelope-open-text"></i> Request Access</a>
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

        document.getElementById('authorLoginForm').addEventListener('submit', function() {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Verifying contributor...</span>';
        });
    </script>
</body>
</html>
