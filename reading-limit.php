<?php
require_once __DIR__ . '/config/database.php';
session_start();

$guest_state = nh_guest_get_state($conn);
$article_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$article_title = '';
if ($article_id > 0) {
    $stmt = $conn->prepare("SELECT title FROM news WHERE id = ? AND status = 'published'");
    $stmt->bind_param("i", $article_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $article = $res->fetch_assoc();
    if ($article) {
        $article_title = $article['title'];
    }
    $stmt->close();
}
$pct = $guest_state['max'] > 0 ? min(100, round(($guest_state['count'] / $guest_state['max']) * 100)) : 100;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guest Article Limit Reached â€” NewsHub India</title>
    <?php include __DIR__ . '/includes/auth-styles.php'; ?>
</head>
<body class="nh-auth-body">
    <div class="nh-auth-shell">
        <aside class="nh-auth-aside">
            <a href="index.php" class="nh-auth-brand">
                <span class="nh-auth-logo"><i class="fas fa-tree"></i></span>
                <span>
                    <span class="nh-auth-brand-name">NewsHub</span>
                    <span class="nh-auth-brand-sub">Reader Pass</span>
                </span>
            </a>

            <div class="nh-auth-aside-copy">
                <span class="nh-auth-pill"><i class="fas fa-lock"></i> Free Limit Reached</span>
                <h1>Unlock Unlimited Reading Across All Stories.</h1>
                <p>With a free NewsHub reader account, enjoy unlimited articles, bookmark favorites, rate journalism, and save reading history.</p>

                <ul class="nh-auth-points">
                    <li><i class="fas fa-infinity"></i> Unlimited full-article access</li>
                    <li><i class="fas fa-bookmark"></i> Bookmark &amp; revisit saved articles</li>
                    <li><i class="fas fa-comments"></i> Join reader discussions &amp; ratings</li>
                </ul>
            </div>

            <div class="nh-auth-aside-foot">
                &copy; <?= date('Y') ?> NewsHub India &bull; Free Forever for Readers
            </div>
        </aside>

        <main class="nh-auth-panel">
            <div class="nh-auth-heading">
                <h2><?= (int)$guest_state['count'] ?> / <?= (int)$guest_state['max'] ?> Articles Read</h2>
                <p>You have reached your 24-hour guest reading pass limit.</p>
            </div>

            <div style="background:#f5fbf6;border:1px solid var(--nh-border);border-radius:14px;padding:16px 18px;margin-bottom:20px;">
                <div style="display:flex;justify-content:space-between;align-items:center;font-size:.85rem;font-weight:700;color:var(--nh-forest);margin-bottom:8px;">
                    <span>Guest Pass Usage</span>
                    <span><?= (int)$guest_state['count'] ?> / <?= (int)$guest_state['max'] ?> Used</span>
                </div>
                <div class="nh-strength-bar" style="height:8px;margin:0;">
                    <div class="nh-strength-fill" style="width:<?= $pct ?>%;background:linear-gradient(90deg,#134E5E,#2E8B57);"></div>
                </div>
                <?php if ($article_title !== ''): ?>
                    <div style="margin-top:12px;font-size:.86rem;color:var(--nh-muted);line-height:1.45;">
                        <i class="fas fa-newspaper" style="color:var(--nh-leaf);margin-right:6px;"></i>
                        <strong>Requested story:</strong> <?= e($article_title) ?>
                    </div>
                <?php endif; ?>
            </div>

            <div style="display:flex;flex-direction:column;gap:12px;">
                <a href="user/login.php?redirect=<?= urlencode('article.php?id=' . $article_id) ?>" class="nh-btn-primary" style="text-decoration:none;">
                    <i class="fas fa-right-to-bracket"></i>
                    <span>Sign In to Continue Reading</span>
                </a>

                <a href="user/register.php?redirect=<?= urlencode('article.php?id=' . $article_id) ?>" class="nh-btn-secondary">
                    <i class="fas fa-user-plus"></i>
                    <span>Create Free Reader Account</span>
                </a>
            </div>

            <div class="nh-auth-links">
                <a href="guest-feed.php"><i class="fas fa-arrow-left"></i> Back to Guest Preview</a>
                <a href="contact.php"><i class="fas fa-headset"></i> Support</a>
            </div>
        </main>
    </div>
</body>
</html>
