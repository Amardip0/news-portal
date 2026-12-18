<?php
/**
 * Redesigned Forest Green Author Sidebar Component
 * Included by all authenticated author/*.php pages.
 */
if (!isset($conn) && file_exists(__DIR__ . '/../config/database.php')) {
    require_once __DIR__ . '/../config/database.php';
}

if (!function_exists('get_article_count')) {
    function get_article_count($conn, $author_id, $statusFilter = null)
    {
        if (!$conn || !$author_id) {
            return 0;
        }
        try {
            if ($statusFilter !== null) {
                $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM news WHERE author_id = ? AND status = ?");
                $stmt->bind_param("is", $author_id, $statusFilter);
            } else {
                $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM news WHERE author_id = ?");
                $stmt->bind_param("i", $author_id);
            }
            $stmt->execute();
            $data = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            return (int)($data['count'] ?? 0);
        } catch (Exception $e) {
            return 0;
        }
    }
}

$sidebar_author_id = (int)($_SESSION['author_id'] ?? 0);
$sidebar_total_articles = get_article_count($conn ?? null, $sidebar_author_id);
$sidebar_published_articles = get_article_count($conn ?? null, $sidebar_author_id, 'published');
$sidebar_pending_articles = get_article_count($conn ?? null, $sidebar_author_id, 'pending');
$sidebar_publish_pct = $sidebar_total_articles > 0 ? round(($sidebar_published_articles / $sidebar_total_articles) * 100) : 0;

$authorPage = basename($_SERVER['PHP_SELF'] ?? '');
$authorName = (string)($_SESSION['author_name'] ?? 'Author');
$authorEmail = (string)($_SESSION['author_email'] ?? '');
$authorAvatar = function_exists('resolve_media_url')
    ? resolve_media_url('uploads/authors/' . ($_SESSION['profile_pic'] ?? 'author_default.jpg'), 'uploads/authors/author_default.jpg')
    : '../uploads/authors/author_default.jpg';
$fallbackAuthorAvatar = function_exists('app_url')
    ? app_url('uploads/authors/author_default.jpg')
    : '../uploads/authors/author_default.jpg';
include_once __DIR__ . '/theme-motion.php';
?>
<!-- Mobile Menu Trigger -->
<button type="button" class="nh-author-mobile-btn" id="nhAuthorToggle" aria-label="Toggle Author Menu">
    <i class="fas fa-bars"></i>
</button>

<!-- Mobile Backdrop -->
<div class="nh-author-overlay" id="nhAuthorOverlay"></div>

<!-- Redesigned Forest Green Author Sidebar -->
<aside class="nh-author-sidebar" id="authorSidebar">
    <div class="nh-author-brand">
        <a href="dashboard.php" class="nh-author-brand-link">
            <div class="nh-author-logo-badge">
                <i class="fas fa-feather-alt"></i>
            </div>
            <div class="nh-author-brand-text">
                <span class="nh-author-title">NewsHub</span>
                <span class="nh-author-subtitle">Author Studio</span>
            </div>
        </a>
        <button type="button" class="nh-author-close-btn" id="nhAuthorClose" aria-label="Close Menu">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <div class="nh-author-profile-card">
        <img src="<?= e($authorAvatar) ?>"
             alt="<?= e($authorName) ?>"
             class="nh-author-avatar"
             onerror="this.onerror=null;this.src='<?= e($fallbackAuthorAvatar) ?>'">
        <div class="nh-author-meta">
            <div class="nh-author-name"><?= e($authorName) ?></div>
            <?php if ($authorEmail !== ''): ?>
                <div class="nh-author-email"><?= e($authorEmail) ?></div>
            <?php endif; ?>
            <span class="nh-author-badge">Verified Writer</span>
        </div>
    </div>

    <nav class="nh-author-nav" aria-label="Author Navigation">
        <div class="nh-author-group">Workspace</div>
        <a href="dashboard.php" class="nh-author-link <?= $authorPage === 'dashboard.php' ? 'active' : '' ?>">
            <span class="nh-author-icon"><i class="fas fa-tachometer-alt"></i></span>
            <span class="nh-author-label">Dashboard</span>
        </a>
        <a href="write-article.php" class="nh-author-link <?= $authorPage === 'write-article.php' ? 'active' : '' ?>">
            <span class="nh-author-icon"><i class="fas fa-pen-fancy"></i></span>
            <span class="nh-author-label">Write Article</span>
        </a>
        <a href="my-articles.php" class="nh-author-link <?= in_array($authorPage, ['my-articles.php', 'edit-article.php'], true) ? 'active' : '' ?>">
            <span class="nh-author-icon"><i class="fas fa-newspaper"></i></span>
            <span class="nh-author-label">My Articles</span>
            <span class="nh-author-count"><?= $sidebar_total_articles ?></span>
        </a>

        <div class="nh-author-group">Account</div>
        <a href="profile.php" class="nh-author-link <?= $authorPage === 'profile.php' ? 'active' : '' ?>">
            <span class="nh-author-icon"><i class="fas fa-user-circle"></i></span>
            <span class="nh-author-label">Profile</span>
        </a>
        <a href="settings.php" class="nh-author-link <?= $authorPage === 'settings.php' ? 'active' : '' ?>">
            <span class="nh-author-icon"><i class="fas fa-cog"></i></span>
            <span class="nh-author-label">Settings</span>
        </a>
        <a href="../index.php" target="_blank" class="nh-author-link">
            <span class="nh-author-icon"><i class="fas fa-globe"></i></span>
            <span class="nh-author-label">Public Portal</span>
        </a>
    </nav>

    <div class="nh-author-stats-card">
        <div class="nh-author-stats-top">
            <span>Publish Rate</span>
            <strong><?= $sidebar_publish_pct ?>%</strong>
        </div>
        <div class="nh-author-progress-track">
            <div class="nh-author-progress-fill" style="width: <?= $sidebar_publish_pct ?>%"></div>
        </div>
        <div class="nh-author-stats-sub">
            <span><?= $sidebar_published_articles ?> published</span>
            <span><?= $sidebar_pending_articles ?> pending</span>
        </div>
    </div>

    <div class="nh-author-footer">
        <button type="button" class="nh-author-logout-btn" onclick="openLogoutModal()">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </button>
    </div>
</aside>

<!-- Logout Confirmation Modal -->
<div id="logoutModal" class="nh-logout-modal" aria-hidden="true">
    <div class="nh-logout-modal-card">
        <div class="nh-logout-modal-icon">
            <i class="fas fa-sign-out-alt"></i>
        </div>
        <h3>Confirm Logout</h3>
        <p>Are you sure you want to logout from the Author Studio?</p>
        <div class="nh-logout-modal-actions">
            <button type="button" class="nh-logout-cancel" onclick="closeLogoutModal()">Cancel</button>
            <button type="button" class="nh-logout-confirm" onclick="performLogout()">Logout</button>
        </div>
    </div>
</div>

<form id="logoutForm" action="<?= e(app_url('author/logout.php')) ?>" method="POST" style="display: none;">
    <?= function_exists('csrf_field') ? csrf_field() : '' ?>
    <input type="hidden" name="logout" value="1">
</form>

<style>
    :root {
        --nh-author-w: 270px;
    }

    html {
        font-size: 16px;
    }

    body {
        background-color: #edf7f1 !important;
        overflow-x: hidden;
    }

    body::before {
        content: "";
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #059669 0%, #10b981 50%, #34d399 100%);
        z-index: 2100;
        pointer-events: none;
    }

    .main-content {
        margin-left: var(--nh-author-w) !important;
        width: calc(100% - var(--nh-author-w)) !important;
        max-width: none !important;
        padding: 26px 28px !important;
        box-sizing: border-box !important;
        min-height: 100vh;
        transition: margin-left 0.3s ease, width 0.3s ease;
    }

    /* Executive UI polish across Author Studio cards & inputs */
    .main-content .settings-card,
    .main-content .stat-card,
    .main-content .card,
    .main-content .header {
        border: 1px solid #d8ebd9;
        box-shadow: 0 6px 20px rgba(19, 78, 94, 0.06);
        border-radius: 14px;
    }

    .main-content .form-control:focus,
    .main-content .form-select:focus {
        border-color: #71B280;
        box-shadow: 0 0 0 3px rgba(113, 178, 128, 0.18);
    }

    .nh-author-sidebar {
        position: fixed;
        top: 0;
        left: 0;
        bottom: 0;
        width: var(--nh-author-w);
        background: linear-gradient(180deg, #063727 0%, #0d5038 58%, #146c43 100%);
        color: #ffffff;
        display: flex;
        flex-direction: column;
        z-index: 1050;
        box-shadow: 6px 0 28px rgba(6, 55, 39, 0.28);
        border-right: 1px solid rgba(52, 211, 153, 0.2);
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        font-family: 'Inter', 'Segoe UI', system-ui, sans-serif;
    }

    .nh-author-mode-strip {
        margin: 12px 14px 2px;
        padding: 7px 11px;
        border-radius: 9px;
        background: linear-gradient(90deg, rgba(16, 185, 129, 0.26), rgba(52, 211, 153, 0.1));
        border: 1px solid rgba(52, 211, 153, 0.45);
        color: #6ee7b7;
        font-size: 0.7rem;
        font-weight: 800;
        letter-spacing: 0.1em;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        text-transform: uppercase;
    }

    .nh-author-brand {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 20px 18px 14px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .nh-author-brand-link {
        display: flex;
        align-items: center;
        gap: 12px;
        text-decoration: none;
        color: #ffffff;
    }

    .nh-author-logo-badge {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        background: linear-gradient(135deg, #10b981, #34d399);
        color: #052e16;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.38);
    }

    .nh-author-brand-text {
        display: flex;
        flex-direction: column;
        line-height: 1.15;
    }

    .nh-author-title {
        font-size: 1.15rem;
        font-weight: 800;
        color: #ffffff;
    }

    .nh-author-subtitle {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        color: #9CCB86;
        font-weight: 600;
        margin-top: 2px;
    }

    .nh-author-close-btn {
        display: none;
        background: rgba(255, 255, 255, 0.12);
        border: none;
        color: #ffffff;
        width: 34px;
        height: 34px;
        border-radius: 9px;
        cursor: pointer;
    }

    .nh-author-profile-card {
        margin: 14px 14px 6px;
        padding: 12px;
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(156, 203, 134, 0.22);
        display: flex;
        align-items: center;
        gap: 11px;
    }

    .nh-author-avatar {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        object-fit: cover;
        border: 2px solid #9CCB86;
        flex-shrink: 0;
    }

    .nh-author-meta {
        min-width: 0;
        flex: 1;
    }

    .nh-author-name {
        font-size: 0.9rem;
        font-weight: 700;
        color: #ffffff;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .nh-author-email {
        font-size: 0.74rem;
        color: rgba(255, 255, 255, 0.72);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-bottom: 3px;
    }

    .nh-author-badge {
        display: inline-block;
        font-size: 0.68rem;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
        background: rgba(156, 203, 134, 0.2);
        color: #b7e4c7;
    }

    .nh-author-nav {
        flex: 1;
        overflow-y: auto;
        padding: 8px 12px;
        scrollbar-width: thin;
        scrollbar-color: rgba(156, 203, 134, 0.35) transparent;
    }

    .nh-author-nav::-webkit-scrollbar {
        width: 5px;
    }

    .nh-author-nav::-webkit-scrollbar-thumb {
        background: rgba(156, 203, 134, 0.35);
        border-radius: 10px;
    }

    .nh-author-group {
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.09em;
        color: rgba(255, 255, 255, 0.5);
        padding: 10px 12px 6px;
    }

    .nh-author-link {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 10px 12px;
        margin-bottom: 4px;
        border-radius: 10px;
        color: rgba(255, 255, 255, 0.86) !important;
        text-decoration: none !important;
        font-size: 0.9rem;
        font-weight: 500;
        transition: all 0.2s ease;
        border-left: 3px solid transparent;
    }

    .nh-author-link:hover {
        background: rgba(255, 255, 255, 0.11);
        color: #ffffff !important;
        transform: translateX(3px);
    }

    .nh-author-link.active {
        background: linear-gradient(90deg, rgba(16, 185, 129, 0.32) 0%, rgba(52, 211, 153, 0.14) 100%);
        color: #ffffff !important;
        font-weight: 600;
        border-left-color: #34d399;
        box-shadow: inset 0 0 0 1px rgba(52, 211, 153, 0.3);
    }

    .nh-author-icon {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.08);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        color: #6ee7b7;
        flex-shrink: 0;
    }

    .nh-author-link.active .nh-author-icon {
        background: #34d399;
        color: #052e16;
    }

    .nh-author-label {
        flex: 1;
    }

    .nh-author-count {
        background: #34d399;
        color: #052e16;
        font-size: 0.72rem;
        font-weight: 800;
        padding: 2px 8px;
        border-radius: 999px;
    }

    .nh-author-stats-card {
        margin: 8px 14px 10px;
        padding: 12px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .nh-author-stats-top {
        display: flex;
        justify-content: space-between;
        font-size: 0.8rem;
        color: rgba(255, 255, 255, 0.85);
        margin-bottom: 7px;
    }

    .nh-author-stats-top strong {
        color: #9CCB86;
    }

    .nh-author-progress-track {
        height: 7px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.15);
        overflow: hidden;
        margin-bottom: 6px;
    }

    .nh-author-progress-fill {
        height: 100%;
        background: linear-gradient(90deg, #71B280, #9CCB86);
        border-radius: 999px;
    }

    .nh-author-stats-sub {
        display: flex;
        justify-content: space-between;
        font-size: 0.73rem;
        color: rgba(255, 255, 255, 0.7);
    }

    .nh-author-footer {
        padding: 12px 14px 16px;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        background: rgba(10, 47, 58, 0.45);
    }

    .nh-author-logout-btn {
        width: 100%;
        padding: 10px 14px;
        border-radius: 10px;
        border: 1px solid rgba(255, 255, 255, 0.18);
        background: rgba(255, 255, 255, 0.09);
        color: #ffffff;
        font-weight: 600;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .nh-author-logout-btn:hover {
        background: #dc3545;
        border-color: #dc3545;
    }

    .nh-author-mobile-btn {
        display: none;
        position: fixed;
        top: 14px;
        left: 14px;
        z-index: 1060;
        width: 44px;
        height: 44px;
        border-radius: 11px;
        border: none;
        background: linear-gradient(135deg, #063727, #10b981);
        color: #ffffff;
        font-size: 1.1rem;
        cursor: pointer;
        box-shadow: 0 6px 18px rgba(19, 78, 94, 0.32);
    }

    .nh-author-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(10, 47, 58, 0.55);
        backdrop-filter: blur(3px);
        z-index: 1040;
    }

    .nh-author-overlay.open {
        display: block;
    }

    .nh-logout-modal {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(10, 47, 58, 0.65);
        backdrop-filter: blur(4px);
        z-index: 2000;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .nh-logout-modal.active {
        display: flex;
    }

    .nh-logout-modal-card {
        background: #ffffff;
        border-radius: 18px;
        padding: 28px;
        width: 100%;
        max-width: 390px;
        text-align: center;
        box-shadow: 0 24px 50px rgba(0, 0, 0, 0.25);
        border-top: 4px solid #71B280;
    }

    .nh-logout-modal-icon {
        width: 64px;
        height: 64px;
        margin: 0 auto 14px;
        border-radius: 50%;
        background: #F0F7F1;
        color: #134E5E;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
    }

    .nh-logout-modal-card h3 {
        color: #134E5E;
        font-size: 1.35rem;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .nh-logout-modal-card p {
        color: #5D737E;
        font-size: 0.94rem;
        margin-bottom: 22px;
    }

    .nh-logout-modal-actions {
        display: flex;
        gap: 12px;
    }

    .nh-logout-cancel,
    .nh-logout-confirm {
        flex: 1;
        padding: 11px 16px;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.92rem;
        cursor: pointer;
    }

    .nh-logout-cancel {
        background: #F0F7F1;
        color: #134E5E;
        border: 1px solid #cce3d0;
    }

    .nh-logout-confirm {
        background: linear-gradient(135deg, #063727, #10b981);
        color: #ffffff;
        border: none;
    }

    @media (max-width: 1024px) {
        .main-content {
            margin-left: 0 !important;
            width: 100% !important;
            padding: 72px 16px 24px !important;
        }
        .nh-author-sidebar {
            transform: translateX(-100%);
        }
        .nh-author-sidebar.active {
            transform: translateX(0);
        }
        .nh-author-mobile-btn,
        .nh-author-close-btn {
            display: flex;
            align-items: center;
            justify-content: center;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('authorSidebar');
        const toggleBtn = document.getElementById('nhAuthorToggle');
        const closeBtn = document.getElementById('nhAuthorClose');
        const overlay = document.getElementById('nhAuthorOverlay');

        function toggleAuthorSidebar() {
            if (!sidebar) return;
            sidebar.classList.toggle('active');
            if (overlay) overlay.classList.toggle('open');
        }

        if (toggleBtn) toggleBtn.addEventListener('click', toggleAuthorSidebar);
        if (closeBtn) closeBtn.addEventListener('click', toggleAuthorSidebar);
        if (overlay) overlay.addEventListener('click', toggleAuthorSidebar);

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeLogoutModal();
                if (sidebar && sidebar.classList.contains('active')) {
                    toggleAuthorSidebar();
                }
            }
        });
    });

    function openLogoutModal() {
        const modal = document.getElementById('logoutModal');
        if (modal) {
            modal.classList.add('active');
            modal.setAttribute('aria-hidden', 'false');
        }
    }

    function closeLogoutModal() {
        const modal = document.getElementById('logoutModal');
        if (modal) {
            modal.classList.remove('active');
            modal.setAttribute('aria-hidden', 'true');
        }
    }

    function performLogout() {
        const form = document.getElementById('logoutForm');
        if (form) form.submit();
    }

    // Real-time async author stats & notification polling
    (function() {
        let lastUnread = null;
        async function syncAuthorLive() {
            if (document.hidden) return;
            try {
                const res = await fetch('../api/author-live.php', { cache: 'no-store' });
                if (!res.ok) return;
                const data = await res.json();
                if (!data || !data.success) return;

                const totalEl = document.querySelector('#authorSidebar .nh-author-stats-grid .nh-stat-val');
                if (totalEl && typeof data.total_articles === 'number') {
                    totalEl.textContent = data.total_articles;
                }
                const unread = Number(data.unread_notifications || 0);
                if (lastUnread !== null && unread > lastUnread && data.notifications && data.notifications.length) {
                    const latest = data.notifications[0];
                    const toast = document.createElement('div');
                    toast.style.cssText = 'position:fixed;bottom:20px;right:20px;z-index:9999;background:#134E5E;color:#fff;padding:12px 16px;border-radius:10px;box-shadow:0 10px 25px rgba(0,0,0,0.2);max-width:320px;font-size:13px;';
                    const strong = document.createElement('div');
                    strong.style.fontWeight = '700';
                    strong.textContent = latest.title || 'Editorial Update';
                    const body = document.createElement('div');
                    body.style.opacity = '0.9';
                    body.textContent = latest.message || '';
                    toast.appendChild(strong);
                    toast.appendChild(body);
                    document.body.appendChild(toast);
                    setTimeout(() => toast.remove(), 5000);
                }
                lastUnread = unread;
            } catch (e) {}
        }
        syncAuthorLive();
        setInterval(function () {
            if (!document.hidden) syncAuthorLive();
        }, 8000);
    })();
</script>
<?php include_once __DIR__ . '/staff-shortcut.php'; ?>
