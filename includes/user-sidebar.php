<?php
/**
 * Unified Forest Green User Workspace Sidebar & Header Component
 * Included by authenticated user account pages in user/*.php.
 */
if (!isset($conn) && file_exists(__DIR__ . '/../config/database.php')) {
    require_once __DIR__ . '/../config/database.php';
}
if (!function_exists('e') && file_exists(__DIR__ . '/../config/helpers.php')) {
    require_once __DIR__ . '/../config/helpers.php';
}

$nhUserId = (int)($_SESSION['user_id'] ?? 0);
$nhUserRow = ['name' => $_SESSION['user_name'] ?? 'Reader', 'email' => $_SESSION['user_email'] ?? '', 'profile_picture' => $_SESSION['profile_pic'] ?? 'default_avatar.jpg'];
$nhBookmarkCount = 0;
$nhHistoryCount = 0;
$nhUnreadNotifCount = 0;

if (isset($conn) && $conn && $nhUserId > 0) {
    try {
        if ($uStmt = $conn->prepare("SELECT name, email, profile_picture FROM users WHERE id = ? LIMIT 1")) {
            $uStmt->bind_param("i", $nhUserId);
            $uStmt->execute();
            if ($row = $uStmt->get_result()->fetch_assoc()) {
                $nhUserRow = array_merge($nhUserRow, $row);
            }
            $uStmt->close();
        }
        if ($bStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM bookmarks WHERE user_id = ?")) {
            $bStmt->bind_param("i", $nhUserId);
            $bStmt->execute();
            $nhBookmarkCount = (int)($bStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
            $bStmt->close();
        }
        if ($hStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM reading_history WHERE user_id = ?")) {
            $hStmt->bind_param("i", $nhUserId);
            $hStmt->execute();
            $nhHistoryCount = (int)($hStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
            $hStmt->close();
        }
        $nCheck = $conn->query("SHOW TABLES LIKE 'notifications'");
        if ($nCheck && $nCheck->num_rows > 0) {
            if ($nStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM notifications WHERE is_read = 0")) {
                $nStmt->execute();
                $nhUnreadNotifCount = (int)($nStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
                $nStmt->close();
            }
        }
    } catch (Exception $e) {
        // Non-fatal sidebar count fallback
    }
}

$nhCurrentPage = basename($_SERVER['PHP_SELF'] ?? '');
$nhUserName = (string)($nhUserRow['name'] ?? 'Reader');
$nhUserEmail = (string)($nhUserRow['email'] ?? '');
$nhUserAvatar = function_exists('resolve_media_url')
    ? resolve_media_url('uploads/profiles/' . ($nhUserRow['profile_picture'] ?? 'default_avatar.jpg'), 'uploads/profiles/default_avatar.jpg')
    : '../uploads/profiles/default_avatar.jpg';
$nhFallbackAvatar = function_exists('app_url')
    ? app_url('uploads/profiles/default_avatar.jpg')
    : '../uploads/profiles/default_avatar.jpg';

$nhPageTitles = [
    'profile.php' => ['Profile & Account', 'Manage your personal details, preferences, and account stats'],
    'bookmarks.php' => ['Saved Bookmarks', 'Organize and revisit your saved stories across categories'],
    'reading-history.php' => ['Reading History', 'Review the articles you have read in list or grid view'],
    'notifications.php' => ['Notifications', 'Stay up to date with breaking stories and account alerts'],
    'login-history.php' => ['Login Activity', 'Monitor your recent sign-ins, devices, and IP sessions'],
    'change-password.php' => ['Password & Security', 'Update your password and keep your NewsHub account protected'],
];

$nhHeaderTitle = $userPageTitle ?? ($nhPageTitles[$nhCurrentPage][0] ?? 'My Account');
$nhHeaderSubtitle = $userPageSubtitle ?? ($nhPageTitles[$nhCurrentPage][1] ?? 'Your NewsHub account workspace');
include_once __DIR__ . '/theme-motion.php';
if (function_exists('nh_render_vercel_analytics')) {
    echo nh_render_vercel_analytics();
}
?>
<!-- Mobile Overlay -->
<div class="nh-user-overlay" id="nhUserOverlay"></div>

<!-- Unified Forest Green User Sidebar -->
<aside class="nh-user-sidebar" id="nhUserSidebar" aria-label="User Workspace Sidebar">
    <div class="nh-user-brand">
        <a href="../index.php" class="nh-user-brand-link">
            <div class="nh-user-logo-badge">
                <i class="fas fa-tree"></i>
            </div>
            <div class="nh-user-brand-text">
                <span class="nh-user-title">NewsHub</span>
                <span class="nh-user-subtitle">My Account</span>
            </div>
        </a>
        <button type="button" class="nh-user-close-btn" id="nhUserClose" aria-label="Close Sidebar">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <div class="nh-user-profile-card">
        <img src="<?= e($nhUserAvatar) ?>"
             alt="<?= e($nhUserName) ?>"
             class="nh-user-avatar"
             onerror="this.onerror=null;this.src='<?= e($nhFallbackAvatar) ?>'">
        <div class="nh-user-meta">
            <div class="nh-user-name"><?= e($nhUserName) ?></div>
            <?php if ($nhUserEmail !== ''): ?>
                <div class="nh-user-email"><?= e($nhUserEmail) ?></div>
            <?php endif; ?>
            <span class="nh-user-role-pill">
                <i class="fas fa-check-circle"></i>
                Member
            </span>
        </div>
    </div>

    <nav class="nh-user-nav" aria-label="User Account Navigation">
        <div class="nh-user-group">My Dashboard</div>
        <a href="profile.php" class="nh-user-link <?= $nhCurrentPage === 'profile.php' ? 'active' : '' ?>">
            <span class="nh-user-icon"><i class="fas fa-user-circle"></i></span>
            <span class="nh-user-label">Profile & Overview</span>
        </a>
        <a href="bookmarks.php" class="nh-user-link <?= $nhCurrentPage === 'bookmarks.php' ? 'active' : '' ?>">
            <span class="nh-user-icon"><i class="fas fa-bookmark"></i></span>
            <span class="nh-user-label">Saved Bookmarks</span>
            <?php if ($nhBookmarkCount > 0): ?>
                <span class="nh-user-badge"><?= $nhBookmarkCount ?></span>
            <?php endif; ?>
        </a>
        <a href="reading-history.php" class="nh-user-link <?= $nhCurrentPage === 'reading-history.php' ? 'active' : '' ?>">
            <span class="nh-user-icon"><i class="fas fa-history"></i></span>
            <span class="nh-user-label">Reading History</span>
            <?php if ($nhHistoryCount > 0): ?>
                <span class="nh-user-badge nh-user-badge-soft"><?= $nhHistoryCount ?></span>
            <?php endif; ?>
        </a>
        <a href="notifications.php" class="nh-user-link <?= $nhCurrentPage === 'notifications.php' ? 'active' : '' ?>">
            <span class="nh-user-icon"><i class="fas fa-bell"></i></span>
            <span class="nh-user-label">Notifications</span>
            <?php if ($nhUnreadNotifCount > 0): ?>
                <span class="nh-user-badge"><?= $nhUnreadNotifCount ?></span>
            <?php endif; ?>
        </a>

        <div class="nh-user-group">Security & Access</div>
        <a href="login-history.php" class="nh-user-link <?= $nhCurrentPage === 'login-history.php' ? 'active' : '' ?>">
            <span class="nh-user-icon"><i class="fas fa-user-shield"></i></span>
            <span class="nh-user-label">Login Activity</span>
        </a>
        <a href="change-password.php" class="nh-user-link <?= $nhCurrentPage === 'change-password.php' ? 'active' : '' ?>">
            <span class="nh-user-icon"><i class="fas fa-key"></i></span>
            <span class="nh-user-label">Change Password</span>
        </a>

        <div class="nh-user-group">Browse News</div>
        <a href="../index.php" class="nh-user-link">
            <span class="nh-user-icon"><i class="fas fa-home"></i></span>
            <span class="nh-user-label">Home Feed</span>
        </a>
        <a href="../trending.php" class="nh-user-link">
            <span class="nh-user-icon"><i class="fas fa-fire"></i></span>
            <span class="nh-user-label">Trending News</span>
        </a>
    </nav>

    <div class="nh-user-footer">
        <button type="button" class="nh-user-logout-btn" onclick="nhOpenUserLogout()">
            <i class="fas fa-sign-out-alt"></i>
            <span>Sign Out</span>
        </button>
    </div>
</aside>

<!-- Unified Workspace Top Bar -->
<header class="nh-user-topbar">
    <div class="nh-user-topbar-left">
        <button type="button" class="nh-user-menu-btn" id="nhUserMenuToggle" aria-label="Toggle Menu">
            <i class="fas fa-bars"></i>
        </button>
        <div>
            <h1 class="nh-user-topbar-title"><?= e($nhHeaderTitle) ?></h1>
            <p class="nh-user-topbar-sub"><?= e($nhHeaderSubtitle) ?></p>
        </div>
    </div>
    <div class="nh-user-topbar-actions">
        <a href="../index.php" class="nh-user-top-btn nh-user-top-btn-ghost">
            <i class="fas fa-newspaper"></i>
            <span>News Feed</span>
        </a>
        <a href="../trending.php" class="nh-user-top-btn nh-user-top-btn-ghost">
            <i class="fas fa-fire"></i>
            <span>Trending</span>
        </a>
        <a href="notifications.php" class="nh-user-top-icon-btn" title="Notifications">
            <i class="fas fa-bell"></i>
            <?php if ($nhUnreadNotifCount > 0): ?>
                <span class="nh-user-dot"><?= min(99, $nhUnreadNotifCount) ?></span>
            <?php endif; ?>
        </a>
        <a href="profile.php" class="nh-user-top-avatar" title="My Profile">
            <img src="<?= e($nhUserAvatar) ?>"
                 alt="<?= e($nhUserName) ?>"
                 onerror="this.onerror=null;this.src='<?= e($nhFallbackAvatar) ?>'">
        </a>
    </div>
</header>

<!-- Unified Logout Confirmation Modal -->
<div class="nh-user-modal" id="nhUserLogoutModal" role="dialog" aria-modal="true" aria-labelledby="nhUserLogoutTitle">
    <div class="nh-user-modal-box">
        <div class="nh-user-modal-icon">
            <i class="fas fa-sign-out-alt"></i>
        </div>
        <h3 id="nhUserLogoutTitle">Sign Out of NewsHub?</h3>
        <p>You can sign back in anytime to access your saved articles, history, and profile.</p>
        <form action="<?= e(app_url('user/logout.php')) ?>" method="POST" class="nh-user-modal-actions">
            <?= function_exists('csrf_field') ? csrf_field() : '' ?>
            <button type="button" class="nh-user-btn nh-user-btn-cancel" onclick="nhCloseUserLogout()">Cancel</button>
            <button type="submit" class="nh-user-btn nh-user-btn-danger">
                <i class="fas fa-sign-out-alt"></i> Sign Out
            </button>
        </form>
    </div>
</div>

<style>
:root {
    --nh-user-sidebar-w: 270px;
    --nh-user-topbar-h: 72px;
    --nh-user-dark: #0a2f3a;
    --nh-user-mid: #134E5E;
    --nh-user-light: #71B280;
    --nh-user-mint: #9CCB86;
    --nh-user-bg: #F0F7F1;
}

body.nh-user-workspace {
    background-color: #f4f9fc !important;
    min-height: 100vh;
}

body.nh-user-workspace::before {
    content: "";
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #0284c7 0%, #0ea5e9 55%, #38bdf8 100%);
    z-index: 2100;
    pointer-events: none;
}

.nh-user-sidebar {
    position: fixed;
    top: 0;
    left: 0;
    bottom: 0;
    width: var(--nh-user-sidebar-w);
    background: linear-gradient(180deg, #ffffff 0%, #f5fbff 100%);
    color: #0f2d3a;
    display: flex;
    flex-direction: column;
    z-index: 1040;
    box-shadow: 6px 0 26px rgba(2, 132, 199, 0.08);
    border-right: 1px solid #d5e6f0;
    transition: transform 0.28s cubic-bezier(0.4, 0, 0.2, 1);
}

.nh-user-mode-strip {
    margin: 12px 16px 2px;
    padding: 7px 11px;
    border-radius: 9px;
    background: #e0f2fe;
    border: 1px solid #7dd3fc;
    color: #0369a1;
    font-size: 0.7rem;
    font-weight: 800;
    letter-spacing: 0.1em;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    text-transform: uppercase;
}

.nh-user-top-role-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 10px;
    border-radius: 999px;
    background: #e0f2fe;
    border: 1px solid #7dd3fc;
    color: #0369a1;
    font-size: 0.7rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
}

.nh-user-brand {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 18px 14px;
    border-bottom: 1px solid #e2eef5;
}

.nh-user-brand-link {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: #0f2d3a;
}

.nh-user-logo-badge {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: linear-gradient(135deg, #0284c7, #38bdf8);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
    box-shadow: 0 6px 14px rgba(2, 132, 199, 0.25);
}

.nh-user-brand-text {
    display: flex;
    flex-direction: column;
    line-height: 1.15;
}

.nh-user-title {
    font-size: 1.15rem;
    font-weight: 800;
    letter-spacing: -0.02em;
    color: #0f2d3a;
}

.nh-user-subtitle {
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: #0284c7;
}

.nh-user-close-btn {
    display: none;
    background: #eef6fb;
    border: 1px solid #d5e6f0;
    color: #0f2d3a;
    width: 34px;
    height: 34px;
    border-radius: 8px;
    cursor: pointer;
    align-items: center;
    justify-content: center;
}

.nh-user-profile-card {
    margin: 10px 16px 8px;
    padding: 12px;
    border-radius: 14px;
    background: #f0f9ff;
    border: 1px solid #bae6fd;
    display: flex;
    align-items: center;
    gap: 12px;
}

.nh-user-avatar {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #0284c7;
    flex-shrink: 0;
    background: #e0f2fe;
}

.nh-user-meta {
    min-width: 0;
    flex: 1;
}

.nh-user-name {
    font-size: 0.92rem;
    font-weight: 700;
    color: #0f2d3a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.nh-user-email {
    font-size: 0.74rem;
    color: #475569;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-bottom: 4px;
}

.nh-user-role-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 0.68rem;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 999px;
    background: #e0f2fe;
    color: #0369a1;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.nh-user-nav {
    flex: 1;
    overflow-y: auto;
    padding: 8px 12px 16px;
}

.nh-user-nav::-webkit-scrollbar {
    width: 5px;
}

.nh-user-nav::-webkit-scrollbar-thumb {
    background: rgba(2, 132, 199, 0.28);
    border-radius: 999px;
}

.nh-user-group {
    font-size: 0.68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.09em;
    color: #64748b;
    padding: 12px 12px 6px;
}

.nh-user-link {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 10px 12px;
    margin-bottom: 3px;
    border-radius: 10px;
    color: #1e293b;
    text-decoration: none;
    font-size: 0.9rem;
    font-weight: 500;
    transition: all 0.2s ease;
    position: relative;
}

.nh-user-link:hover {
    background: #f0f9ff;
    color: #0369a1;
    transform: translateX(3px);
}

.nh-user-link.active {
    background: linear-gradient(90deg, rgba(2, 132, 199, 0.14), rgba(56, 189, 248, 0.06));
    color: #0369a1;
    font-weight: 700;
    box-shadow: inset 3px 0 0 #0284c7;
}

.nh-user-icon {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    background: #e0f2fe;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.85rem;
    color: #0284c7;
    flex-shrink: 0;
}

.nh-user-link.active .nh-user-icon {
    background: #0284c7;
    color: #ffffff;
}

.nh-user-label {
    flex: 1;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.nh-user-badge {
    font-size: 0.72rem;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 999px;
    background: #0284c7;
    color: #ffffff;
}

.nh-user-badge-soft {
    background: #e2e8f0;
    color: #0f2d3a;
}

.nh-user-footer {
    padding: 12px 16px 16px;
    border-top: 1px solid #e2eef5;
}

.nh-user-logout-btn {
    width: 100%;
    padding: 10px 14px;
    border: 1px solid #fecaca;
    border-radius: 10px;
    background: #fef2f2;
    color: #dc2626;
    font-weight: 600;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.nh-user-logout-btn:hover {
    background: #dc2626;
    border-color: #dc2626;
    color: #fff;
}

/* Unified Workspace Topbar */
.nh-user-topbar {
    position: sticky;
    top: 0;
    z-index: 1020;
    margin-left: var(--nh-user-sidebar-w);
    min-height: var(--nh-user-topbar-h);
    background: rgba(255, 255, 255, 0.94);
    backdrop-filter: blur(12px);
    border-bottom: 1px solid #d8eadc;
    padding: 12px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    box-shadow: 0 4px 18px rgba(19, 78, 94, 0.06);
}

.nh-user-topbar-left {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 0;
}

.nh-user-menu-btn {
    display: none;
    width: 40px;
    height: 40px;
    border-radius: 10px;
    border: 1px solid #d8eadc;
    background: #F0F7F1;
    color: #134E5E;
    cursor: pointer;
    align-items: center;
    justify-content: center;
    font-size: 1.05rem;
    flex-shrink: 0;
}

.nh-user-topbar-title {
    margin: 0;
    font-size: 1.22rem;
    font-weight: 800;
    color: #0a2f3a;
    line-height: 1.25;
}

.nh-user-topbar-sub {
    margin: 2px 0 0;
    font-size: 0.82rem;
    color: #5D737E;
    line-height: 1.25;
}

.nh-user-topbar-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-shrink: 0;
}

.nh-user-top-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 14px;
    border-radius: 10px;
    font-size: 0.85rem;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s ease;
}

.nh-user-top-btn-ghost {
    background: #F0F7F1;
    color: #134E5E;
    border: 1px solid #cfe5d3;
}

.nh-user-top-btn-ghost:hover {
    background: #134E5E;
    color: #fff;
    border-color: #134E5E;
}

.nh-user-top-icon-btn {
    position: relative;
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: #F0F7F1;
    color: #134E5E;
    border: 1px solid #cfe5d3;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    transition: all 0.2s ease;
}

.nh-user-top-icon-btn:hover {
    background: #134E5E;
    color: #fff;
}

.nh-user-dot {
    position: absolute;
    top: -5px;
    right: -5px;
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    border-radius: 999px;
    background: #dc2626;
    color: #fff;
    font-size: 0.68rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
}

.nh-user-top-avatar {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    overflow: hidden;
    border: 2px solid #71B280;
    display: inline-block;
    flex-shrink: 0;
}

.nh-user-top-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* Main Workspace Wrapper */
.nh-user-main {
    margin-left: var(--nh-user-sidebar-w);
    width: calc(100% - var(--nh-user-sidebar-w));
    max-width: none;
    min-height: calc(100vh - var(--nh-user-topbar-h));
    padding: 26px 28px 40px;
    box-sizing: border-box;
}

.nh-user-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(10, 47, 58, 0.45);
    backdrop-filter: blur(2px);
    z-index: 1035;
}

.nh-user-overlay.show {
    display: block;
}

/* Logout Modal */
.nh-user-modal {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 2000;
    background: rgba(10, 47, 58, 0.55);
    backdrop-filter: blur(4px);
    align-items: center;
    justify-content: center;
    padding: 16px;
}

.nh-user-modal.open {
    display: flex;
}

.nh-user-modal-box {
    width: 100%;
    max-width: 400px;
    background: #fff;
    border-radius: 18px;
    padding: 28px 24px;
    text-align: center;
    box-shadow: 0 24px 50px rgba(10, 47, 58, 0.25);
    border: 1px solid #d8eadc;
}

.nh-user-modal-icon {
    width: 56px;
    height: 56px;
    margin: 0 auto 14px;
    border-radius: 50%;
    background: #fee2e2;
    color: #dc2626;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.4rem;
}

.nh-user-modal-box h3 {
    margin: 0 0 8px;
    color: #0a2f3a;
    font-size: 1.2rem;
    font-weight: 700;
}

.nh-user-modal-box p {
    margin: 0 0 22px;
    color: #5D737E;
    font-size: 0.92rem;
}

.nh-user-modal-actions {
    display: flex;
    gap: 10px;
    justify-content: center;
}

.nh-user-btn {
    padding: 10px 18px;
    border-radius: 10px;
    font-weight: 600;
    font-size: 0.9rem;
    border: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 7px;
}

.nh-user-btn-cancel {
    background: #F0F7F1;
    color: #134E5E;
}

.nh-user-btn-danger {
    background: #dc2626;
    color: #fff;
}

/* Shared View Mode Switcher for User Grids */
.nh-view-switcher {
    display: inline-flex;
    align-items: center;
    background: #fff;
    border: 1.5px solid #cfe5d3;
    border-radius: 10px;
    padding: 3px;
    gap: 4px;
}

.nh-view-btn {
    border: none;
    background: transparent;
    color: #5D737E;
    padding: 7px 13px;
    border-radius: 8px;
    font-size: 0.84rem;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s ease;
}

.nh-view-btn:hover {
    color: #134E5E;
    background: #F0F7F1;
}

.nh-view-btn.active {
    background: linear-gradient(135deg, #134E5E, #71B280);
    color: #fff;
    box-shadow: 0 2px 8px rgba(19, 78, 94, 0.2);
}

@media (max-width: 1024px) {
    .nh-user-sidebar {
        transform: translateX(-100%);
    }
    .nh-user-sidebar.open {
        transform: translateX(0);
    }
    .nh-user-close-btn {
        display: flex;
    }
    .nh-user-topbar {
        margin-left: 0;
        padding: 12px 16px;
    }
    .nh-user-menu-btn {
        display: flex;
    }
    .nh-user-main {
        margin-left: 0;
        width: 100%;
        padding: 18px 16px 32px;
    }
}

@media (max-width: 640px) {
    .nh-user-top-btn span {
        display: none;
    }
    .nh-user-topbar-sub {
        display: none;
    }
}
</style>

<script>
(function() {
    const sidebar = document.getElementById('nhUserSidebar');
    const toggleBtn = document.getElementById('nhUserMenuToggle');
    const closeBtn = document.getElementById('nhUserClose');
    const overlay = document.getElementById('nhUserOverlay');

    function openSidebar() {
        if (sidebar) sidebar.classList.add('open');
        if (overlay) overlay.classList.add('show');
    }

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('open');
        if (overlay) overlay.classList.remove('show');
    }

    if (toggleBtn) toggleBtn.addEventListener('click', openSidebar);
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (overlay) overlay.addEventListener('click', closeSidebar);

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeSidebar();
            nhCloseUserLogout();
        }
    });
})();

function nhOpenUserLogout() {
    const modal = document.getElementById('nhUserLogoutModal');
    if (modal) modal.classList.add('open');
}

function nhCloseUserLogout() {
    const modal = document.getElementById('nhUserLogoutModal');
    if (modal) modal.classList.remove('open');
}
</script>
