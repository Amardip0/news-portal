<?php
/**
 * Unified Forest Green Admin Sidebar Component
 * Included by all authenticated admin/*.php pages.
 */
if (!isset($conn) && file_exists(__DIR__ . '/../config/database.php')) {
    require_once __DIR__ . '/../config/database.php';
}

$nh_admin_page = basename($_SERVER['PHP_SELF'] ?? '');
$nh_admin_dir  = basename(dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$nh_admin_name = (string)($_SESSION['admin_name'] ?? 'Administrator');
$nh_admin_role = (string)($_SESSION['admin_role'] ?? 'admin');
$nh_admin_email = (string)($_SESSION['admin_email'] ?? '');
$nh_is_super = ($nh_admin_role === 'superadmin' || (!empty($adminRow['is_main_admin']) && (int)$adminRow['is_main_admin'] === 1) || $nh_admin_email === 'superadmin@email.com');

$nh_pending_news = 0;
$nh_pending_authors = 0;
if (isset($conn) && $conn instanceof mysqli) {
    $resPn = @$conn->query("SELECT COUNT(*) AS cnt FROM news WHERE status = 'pending'");
    if ($resPn && ($r = $resPn->fetch_assoc())) {
        $nh_pending_news = (int)$r['cnt'];
    }
    $resPa = @$conn->query("SELECT COUNT(*) AS cnt FROM authors WHERE author_status = 'pending'");
    if ($resPa && ($r = $resPa->fetch_assoc())) {
        $nh_pending_authors = (int)$r['cnt'];
    }
}
include_once __DIR__ . '/theme-motion.php';
?>
<!-- Mobile Menu Trigger -->
<button type="button" class="nh-admin-mobile-btn" id="nhAdminMenuToggle" aria-label="Toggle Admin Navigation">
    <i class="fas fa-bars"></i>
</button>

<!-- Mobile Backdrop -->
<div class="nh-admin-overlay" id="nhAdminOverlay"></div>

<!-- Redesigned Forest Green Admin Sidebar -->
<aside class="nh-admin-sidebar" id="nhAdminSidebar">
    <div class="nh-admin-brand">
        <a href="<?= e(app_url('admin/dashboard.php')) ?>" class="nh-admin-brand-link">
            <div class="nh-admin-logo-badge">
                <i class="fas fa-shield-halved"></i>
            </div>
            <div class="nh-admin-brand-text">
                <span class="nh-admin-title">NewsHub</span>
                <span class="nh-admin-subtitle">Admin Console</span>
            </div>
        </a>
        <button type="button" class="nh-admin-close-btn" id="nhAdminMenuClose" aria-label="Close Sidebar">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <div class="nh-admin-profile-chip">
        <div class="nh-admin-avatar">
            <?= e(strtoupper(substr($nh_admin_name, 0, 1))) ?>
        </div>
        <div class="nh-admin-profile-meta">
            <div class="nh-admin-profile-name"><?= e($nh_admin_name) ?></div>
            <div class="nh-admin-profile-role">
                <span class="nh-status-dot"></span>
                <?= e(ucfirst($nh_admin_role)) ?>
            </div>
        </div>
    </div>

    <nav class="nh-admin-nav" aria-label="Admin Navigation">
        <div class="nh-nav-group-label">Overview</div>
        <a href="<?= e(app_url('admin/dashboard.php')) ?>" class="nh-nav-link <?= ($nh_admin_dir === 'admin' && $nh_admin_page === 'dashboard.php') ? 'active' : '' ?>">
            <span class="nh-nav-icon"><i class="fas fa-th-large"></i></span>
            <span class="nh-nav-text">Dashboard</span>
        </a>
        <a href="<?= e(app_url('admin/analytics.php')) ?>" class="nh-nav-link <?= ($nh_admin_dir === 'admin' && $nh_admin_page === 'analytics.php') ? 'active' : '' ?>">
            <span class="nh-nav-icon"><i class="fas fa-chart-line"></i></span>
            <span class="nh-nav-text">Analytics</span>
        </a>

        <div class="nh-nav-group-label">Editorial & News</div>
        <a href="<?= e(app_url('admin/add-news.php')) ?>" class="nh-nav-link <?= ($nh_admin_dir === 'admin' && $nh_admin_page === 'add-news.php') ? 'active' : '' ?>">
            <span class="nh-nav-icon"><i class="fas fa-plus-circle"></i></span>
            <span class="nh-nav-text">Add Article</span>
        </a>
        <a href="<?= e(app_url('admin/auto-news.php')) ?>" class="nh-nav-link <?= ($nh_admin_dir === 'admin' && $nh_admin_page === 'auto-news.php') ? 'active' : '' ?>">
            <span class="nh-nav-icon"><i class="fas fa-rss"></i></span>
            <span class="nh-nav-text">Auto-News Sync</span>
        </a>
        <a href="<?= e(app_url('admin/manage-news.php')) ?>" class="nh-nav-link <?= ($nh_admin_dir === 'admin' && in_array($nh_admin_page, ['manage-news.php', 'news-details.php'], true)) ? 'active' : '' ?>">
            <span class="nh-nav-icon"><i class="fas fa-newspaper"></i></span>
            <span class="nh-nav-text">Manage News</span>
        </a>
        <a href="<?= e(app_url('admin/approve-news.php')) ?>" data-nh-nav="approve-news" class="nh-nav-link nav-item <?= ($nh_admin_dir === 'admin' && $nh_admin_page === 'approve-news.php') ? 'active' : '' ?>">
            <span class="nh-nav-icon"><i class="fas fa-check-double"></i></span>
            <span class="nh-nav-text">Approve News</span>
            <?php if ($nh_pending_news > 0): ?>
                <span class="nh-nav-badge badge"><?= $nh_pending_news ?></span>
            <?php endif; ?>
        </a>

        <div class="nh-nav-group-label">Community & Access</div>
        <a href="<?= e(app_url('admin/manage-authors.php')) ?>" class="nh-nav-link <?= ($nh_admin_dir === 'admin' && in_array($nh_admin_page, ['manage-authors.php', 'author-details.php'], true)) ? 'active' : '' ?>">
            <span class="nh-nav-icon"><i class="fas fa-pen-nib"></i></span>
            <span class="nh-nav-text">Manage Authors</span>
        </a>
        <a href="<?= e(app_url('admin/approve-authors.php')) ?>" data-nh-nav="approve-authors" class="nh-nav-link nav-item <?= ($nh_admin_dir === 'admin' && $nh_admin_page === 'approve-authors.php') ? 'active' : '' ?>">
            <span class="nh-nav-icon"><i class="fas fa-user-check"></i></span>
            <span class="nh-nav-text">Approve Authors</span>
            <?php if ($nh_pending_authors > 0): ?>
                <span class="nh-nav-badge badge"><?= $nh_pending_authors ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= e(app_url('admin/manage-users.php')) ?>" class="nh-nav-link <?= ($nh_admin_dir === 'admin' && in_array($nh_admin_page, ['manage-users.php', 'user-details.php'], true)) ? 'active' : '' ?>">
            <span class="nh-nav-icon"><i class="fas fa-users-cog"></i></span>
            <span class="nh-nav-text">Users & Admins</span>
        </a>
        <a href="<?= e(app_url('admin/broadcast.php')) ?>" class="nh-nav-link <?= ($nh_admin_dir === 'admin' && $nh_admin_page === 'broadcast.php') ? 'active' : '' ?>">
            <span class="nh-nav-icon"><i class="fas fa-bullhorn"></i></span>
            <span class="nh-nav-text">Messages & Email</span>
        </a>

        <div class="nh-nav-group-label">Engagement</div>
        <a href="<?= e(app_url('admin/manage-comments.php')) ?>" class="nh-nav-link <?= ($nh_admin_dir === 'admin' && $nh_admin_page === 'manage-comments.php') ? 'active' : '' ?>">
            <span class="nh-nav-icon"><i class="fas fa-comments"></i></span>
            <span class="nh-nav-text">Comments</span>
        </a>
        <a href="<?= e(app_url('admin/manage-bookmarks.php')) ?>" class="nh-nav-link <?= ($nh_admin_dir === 'admin' && $nh_admin_page === 'manage-bookmarks.php') ? 'active' : '' ?>">
            <span class="nh-nav-icon"><i class="fas fa-bookmark"></i></span>
            <span class="nh-nav-text">Bookmarks</span>
        </a>

        <div class="nh-nav-group-label">System</div>
        <a href="<?= e(app_url('admin/profile.php')) ?>" class="nh-nav-link <?= ($nh_admin_dir === 'admin' && $nh_admin_page === 'profile.php') ? 'active' : '' ?>">
            <span class="nh-nav-icon"><i class="fas fa-id-badge"></i></span>
            <span class="nh-nav-text">Admin Profile</span>
        </a>
        <?php if ($nh_is_super): ?>
        <a href="<?= e(app_url('database/schema-viewer.php')) ?>" class="nh-nav-link <?= ($nh_admin_dir === 'database' && $nh_admin_page === 'schema-viewer.php') ? 'active' : '' ?>">
            <span class="nh-nav-icon"><i class="fas fa-database"></i></span>
            <span class="nh-nav-text">Schema Viewer</span>
        </a>
        <a href="<?= e(app_url('database/erd.php')) ?>" class="nh-nav-link <?= ($nh_admin_dir === 'database' && $nh_admin_page === 'erd.php') ? 'active' : '' ?>">
            <span class="nh-nav-icon"><i class="fas fa-project-diagram"></i></span>
            <span class="nh-nav-text">ER Diagram</span>
        </a>
        <a href="<?= e(app_url('database/table-preview.php')) ?>" class="nh-nav-link <?= ($nh_admin_dir === 'database' && $nh_admin_page === 'table-preview.php') ? 'active' : '' ?>">
            <span class="nh-nav-icon"><i class="fas fa-table"></i></span>
            <span class="nh-nav-text">Table Preview</span>
        </a>
        <?php endif; ?>
        <a href="<?= e(app_url('index.php')) ?>" target="_blank" class="nh-nav-link">
            <span class="nh-nav-icon"><i class="fas fa-external-link-alt"></i></span>
            <span class="nh-nav-text">View Live Site</span>
        </a>
    </nav>

    <div class="nh-admin-footer">
        <button type="button" class="nh-admin-logout-btn" onclick="nhOpenAdminLogout()">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </button>
    </div>
</aside>

<!-- Admin Logout Modal -->
<div id="nhAdminLogoutModal" class="nh-admin-modal" aria-hidden="true">
    <div class="nh-admin-modal-card">
        <div class="nh-admin-modal-icon">
            <i class="fas fa-sign-out-alt"></i>
        </div>
        <h3>Confirm Logout</h3>
        <p>Are you sure you want to leave the NewsHub Admin Console?</p>
        <div class="nh-admin-modal-actions">
            <button type="button" class="nh-btn-cancel" onclick="nhCloseAdminLogout()">Cancel</button>
            <form action="<?= e(app_url('admin/logout.php')) ?>" method="POST" style="flex:1;margin:0;">
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                <button type="submit" class="nh-btn-confirm" style="width:100%;">Yes, Logout</button>
            </form>
        </div>
    </div>
</div>

<style>
    :root {
        --nh-forest-deep: #0a2f3a;
        --nh-forest-primary: #134E5E;
        --nh-forest-leaf: #71B280;
        --nh-forest-mint: #9CCB86;
        --nh-forest-bg: #F0F7F1;
        --nh-admin-sidebar-w: 270px;
    }

    html {
        font-size: 16px;
    }

    body {
        background-color: #f3f5f8 !important;
        overflow-x: hidden;
    }

    body::before {
        content: "";
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #d97706 0%, #f59e0b 50%, #fbbf24 100%);
        z-index: 2100;
        pointer-events: none;
    }

    .main-content,
    main.main-content,
    .admin-content {
        margin-left: var(--nh-admin-sidebar-w) !important;
        width: calc(100% - var(--nh-admin-sidebar-w)) !important;
        max-width: none !important;
        padding: 26px 28px !important;
        box-sizing: border-box !important;
        flex: 1;
        min-width: 0;
        min-height: 100vh;
        transition: margin-left 0.3s ease, width 0.3s ease;
    }

    /* Executive UI polish across Admin cards, tables, and form inputs */
    .main-content .table-card,
    .main-content .stat-card,
    .main-content .filter-section,
    .main-content .header {
        border: 1px solid #d8ebd9;
        box-shadow: 0 6px 20px rgba(19, 78, 94, 0.06);
        border-radius: 14px;
    }

    .main-content table thead th {
        background: #f4fbf5;
        color: #134E5E;
        font-weight: 700;
        letter-spacing: 0.02em;
        border-bottom: 2px solid #d8ebd9;
    }

    .main-content .form-control:focus,
    .main-content select:focus,
    .main-content input:focus,
    .main-content textarea:focus {
        outline: none;
        border-color: #71B280;
        box-shadow: 0 0 0 3px rgba(113, 178, 128, 0.18);
    }

    .fixed-admin-nav {
        left: var(--nh-admin-sidebar-w) !important;
    }

    .nh-admin-sidebar {
        position: fixed;
        top: 0;
        left: 0;
        bottom: 0;
        width: var(--nh-admin-sidebar-w);
        background: linear-gradient(180deg, #0b1623 0%, #102334 55%, #163046 100%);
        color: #ffffff;
        display: flex;
        flex-direction: column;
        z-index: 1050;
        box-shadow: 6px 0 28px rgba(11, 22, 35, 0.34);
        border-right: 1px solid rgba(251, 191, 36, 0.16);
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        font-family: 'Inter', 'Segoe UI', system-ui, sans-serif;
    }

    .nh-admin-mode-strip {
        margin: 12px 14px 2px;
        padding: 7px 11px;
        border-radius: 9px;
        background: linear-gradient(90deg, rgba(245, 158, 11, 0.22), rgba(251, 191, 36, 0.08));
        border: 1px solid rgba(251, 191, 36, 0.45);
        color: #fbbf24;
        font-size: 0.7rem;
        font-weight: 800;
        letter-spacing: 0.11em;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        text-transform: uppercase;
    }

    .nh-admin-brand {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 20px 18px 16px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .nh-admin-brand-link {
        display: flex;
        align-items: center;
        gap: 12px;
        text-decoration: none;
        color: #ffffff;
    }

    .nh-admin-logo-badge {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        background: linear-gradient(135deg, #f59e0b, #fbbf24);
        color: #0b1623;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        box-shadow: 0 6px 16px rgba(245, 158, 11, 0.38);
    }

    .nh-admin-brand-text {
        display: flex;
        flex-direction: column;
        line-height: 1.15;
    }

    .nh-admin-title {
        font-size: 1.15rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: #ffffff;
    }

    .nh-admin-subtitle {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        color: #fbbf24;
        font-weight: 700;
        margin-top: 2px;
    }

    .nh-admin-close-btn {
        display: none;
        background: rgba(255, 255, 255, 0.12);
        border: none;
        color: #ffffff;
        width: 34px;
        height: 34px;
        border-radius: 9px;
        cursor: pointer;
    }

    .nh-admin-profile-chip {
        margin: 10px 14px 6px;
        padding: 11px 12px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.06);
        border: 1px solid rgba(251, 191, 36, 0.24);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .nh-admin-avatar {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: linear-gradient(135deg, #f59e0b, #fbbf24);
        color: #0b1623;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .nh-admin-profile-meta {
        min-width: 0;
        flex: 1;
    }

    .nh-admin-profile-name {
        font-size: 0.88rem;
        font-weight: 700;
        color: #ffffff;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .nh-admin-profile-role {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.75rem;
        color: #fde68a;
    }

    .nh-status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #fbbf24;
        box-shadow: 0 0 8px #fbbf24;
    }

    .nh-admin-nav {
        flex: 1;
        overflow-y: auto;
        padding: 10px 12px 16px;
        scrollbar-width: thin;
        scrollbar-color: rgba(156, 203, 134, 0.35) transparent;
    }

    .nh-admin-nav::-webkit-scrollbar {
        width: 5px;
    }

    .nh-admin-nav::-webkit-scrollbar-thumb {
        background: rgba(156, 203, 134, 0.35);
        border-radius: 10px;
    }

    .nh-nav-group-label {
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.09em;
        color: rgba(255, 255, 255, 0.5);
        padding: 12px 12px 6px;
    }

    .nh-nav-link {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 10px 12px;
        margin-bottom: 3px;
        border-radius: 10px;
        color: rgba(255, 255, 255, 0.85) !important;
        text-decoration: none !important;
        font-size: 0.9rem;
        font-weight: 500;
        transition: all 0.2s ease;
        border-left: 3px solid transparent;
    }

    .nh-nav-link:hover {
        background: rgba(255, 255, 255, 0.11);
        color: #ffffff !important;
        transform: translateX(3px);
    }

    .nh-nav-link.active {
        background: linear-gradient(90deg, rgba(245, 158, 11, 0.24) 0%, rgba(251, 191, 36, 0.09) 100%);
        color: #ffffff !important;
        font-weight: 600;
        border-left-color: #fbbf24;
        box-shadow: inset 0 0 0 1px rgba(251, 191, 36, 0.28);
    }

    .nh-nav-icon {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.08);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        color: #fbbf24;
        flex-shrink: 0;
    }

    .nh-nav-link.active .nh-nav-icon {
        background: #fbbf24;
        color: #0b1623;
    }

    .nh-nav-text {
        flex: 1;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .nh-nav-badge {
        background: #f59e0b;
        color: #0b1623;
        font-size: 0.72rem;
        font-weight: 800;
        padding: 2px 8px;
        border-radius: 999px;
    }

    .nh-admin-footer {
        padding: 12px 14px 16px;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        background: rgba(11, 22, 35, 0.65);
    }

    .nh-admin-logout-btn {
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

    .nh-admin-logout-btn:hover {
        background: #dc3545;
        border-color: #dc3545;
    }

    .nh-admin-mobile-btn {
        display: none;
        position: fixed;
        top: 14px;
        left: 14px;
        z-index: 1060;
        width: 44px;
        height: 44px;
        border-radius: 11px;
        border: none;
        background: linear-gradient(135deg, #0b1623, #d97706);
        color: #ffffff;
        font-size: 1.1rem;
        cursor: pointer;
        box-shadow: 0 6px 18px rgba(19, 78, 94, 0.32);
    }

    .nh-admin-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(10, 47, 58, 0.55);
        backdrop-filter: blur(3px);
        z-index: 1040;
    }

    .nh-admin-overlay.open {
        display: block;
    }

    .nh-admin-modal {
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

    .nh-admin-modal.open {
        display: flex;
    }

    .nh-admin-modal-card {
        background: #ffffff;
        border-radius: 18px;
        padding: 28px;
        width: 100%;
        max-width: 390px;
        text-align: center;
        box-shadow: 0 24px 50px rgba(0, 0, 0, 0.25);
        border-top: 4px solid #71B280;
    }

    .nh-admin-modal-icon {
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

    .nh-admin-modal-card h3 {
        color: #134E5E;
        font-size: 1.35rem;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .nh-admin-modal-card p {
        color: #5D737E;
        font-size: 0.94rem;
        margin-bottom: 22px;
    }

    .nh-admin-modal-actions {
        display: flex;
        gap: 12px;
    }

    .nh-btn-cancel,
    .nh-btn-confirm {
        flex: 1;
        padding: 11px 16px;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.92rem;
        text-decoration: none;
        text-align: center;
        cursor: pointer;
    }

    .nh-btn-cancel {
        background: #F0F7F1;
        color: #134E5E;
        border: 1px solid #cce3d0;
    }

    .nh-btn-confirm {
        background: linear-gradient(135deg, #0b1623, #d97706);
        color: #ffffff;
        border: none;
    }

    @media (max-width: 1024px) {
        .main-content,
        main.main-content,
        .admin-content {
            margin-left: 0 !important;
            width: 100% !important;
            padding: 72px 16px 24px !important;
        }
        .fixed-admin-nav {
            left: 0 !important;
            padding-left: 66px !important;
        }
        .nh-admin-sidebar {
            transform: translateX(-100%);
        }
        .nh-admin-sidebar.open {
            transform: translateX(0);
        }
        .nh-admin-mobile-btn,
        .nh-admin-close-btn {
            display: flex;
            align-items: center;
            justify-content: center;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('nhAdminSidebar');
        const toggleBtn = document.getElementById('nhAdminMenuToggle');
        const closeBtn = document.getElementById('nhAdminMenuClose');
        const overlay = document.getElementById('nhAdminOverlay');

        function openSidebar() {
            if (!sidebar) return;
            sidebar.classList.add('open');
            if (overlay) overlay.classList.add('open');
        }
        function closeSidebar() {
            if (!sidebar) return;
            sidebar.classList.remove('open');
            if (overlay) overlay.classList.remove('open');
        }

        if (toggleBtn) toggleBtn.addEventListener('click', function() {
            sidebar.classList.contains('open') ? closeSidebar() : openSidebar();
        });
        if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
        if (overlay) overlay.addEventListener('click', closeSidebar);

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeSidebar();
                nhCloseAdminLogout();
            }
        });

        const logoutModal = document.getElementById('nhAdminLogoutModal');
        if (logoutModal) {
            logoutModal.addEventListener('click', function(e) {
                if (e.target === logoutModal) nhCloseAdminLogout();
            });
        }
    });

    function nhOpenAdminLogout() {
        const modal = document.getElementById('nhAdminLogoutModal');
        if (modal) {
            modal.classList.add('open');
            modal.setAttribute('aria-hidden', 'false');
        }
    }

    function nhCloseAdminLogout() {
        const modal = document.getElementById('nhAdminLogoutModal');
        if (modal) {
            modal.classList.remove('open');
            modal.setAttribute('aria-hidden', 'true');
        }
    }

    // Real-time async sidebar pending counter sync
    (function() {
        const liveUrl = <?= json_encode(app_url('api/admin-live.php?mode=sidebar')) ?>;
        function updateAdminSidebarBadge(navKey, count) {
            const link = document.querySelector('#nhAdminSidebar a[data-nh-nav="' + navKey + '"]');
            if (!link) return;
            let badge = link.querySelector('.nh-nav-badge');
            if (count > 0) {
                if (!badge) {
                    badge = document.createElement('span');
                    badge.className = 'nh-nav-badge badge';
                    link.appendChild(badge);
                }
                badge.textContent = count;
            } else if (badge) {
                badge.remove();
            }
        }

        async function syncAdminSidebarCounts() {
            if (document.hidden) return;
            try {
                const res = await fetch(liveUrl, { cache: 'no-store' });
                if (!res.ok) return;
                const data = await res.json();
                if (!data || !data.success) return;
                updateAdminSidebarBadge('approve-news', Number(data.pending_news || 0));
                updateAdminSidebarBadge('approve-authors', Number(data.pending_authors || 0));
            } catch (e) {}
        }

        setInterval(syncAdminSidebarCounts, 20000);
    })();
</script>
<?php include_once __DIR__ . '/staff-shortcut.php'; ?>
