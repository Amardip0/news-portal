<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/helpers.php';

$nhNavPage = basename($_SERVER['PHP_SELF'] ?? '');
$nhProfilePic = $_SESSION['profile_pic'] ?? 'default_avatar.jpg';
$nhAvatarUrl = resolve_media_url('uploads/profiles/' . $nhProfilePic, 'uploads/profiles/default_avatar.jpg');
$nhFallbackAvatar = app_url('uploads/profiles/default_avatar.jpg');
include_once __DIR__ . '/theme-motion.php';
?>
<nav class="nh-public-nav" id="nhPublicNav" aria-label="Primary Navigation">
    <div class="nh-nav-inner">
        <div class="nh-nav-brand" style="gap:0.55rem;">
            <a href="<?= e(app_url('index.php')) ?>" style="display:inline-flex;align-items:center;gap:0.65rem;color:#fff;text-decoration:none;">
                <span class="nh-nav-logo"><i class="fas fa-tree"></i></span>
                <span>News Hub</span>
            </a>
            <?php if (empty($_SESSION['user_id']) || !empty($_SESSION['admin_id']) || !empty($_SESSION['author_id'])): ?>
                <span class="nh-a-footprint" title="NewsHub Edition">A</span>
            <?php endif; ?>
        </div>

        <button type="button" class="nh-nav-toggle" id="nhNavToggle" aria-label="Toggle navigation menu"
            aria-expanded="false">
            <i class="fas fa-bars"></i>
        </button>

        <div class="nh-nav-collapse" id="nhNavCollapse">
            <ul class="nh-nav-links">
                <li><a href="<?= e(app_url('index.php')) ?>"
                        class="<?= in_array($nhNavPage, ['index.php', 'guest-feed.php'], true) ? 'active' : '' ?>"><i
                            class="fas fa-home"></i> Home</a></li>
                <li><a href="<?= e(app_url('trending.php')) ?>"
                        class="<?= $nhNavPage === 'trending.php' ? 'active' : '' ?>"><i class="fas fa-fire"></i>
                        Trending</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a href="<?= e(app_url('user/bookmarks.php')) ?>"
                            class="<?= $nhNavPage === 'bookmarks.php' ? 'active' : '' ?>"><i class="fas fa-bookmark"></i>
                            Bookmarks</a></li>
                    <li><a href="<?= e(app_url('user/profile.php')) ?>"
                            class="nh-nav-profile-link <?= $nhNavPage === 'profile.php' ? 'active' : '' ?>">
                            <img src="<?= e($nhAvatarUrl) ?>" alt="Profile"
                                onerror="this.onerror=null;this.src='<?= e($nhFallbackAvatar) ?>'">
                            <span>My Profile</span>
                        </a></li>
                <?php endif; ?>
                <li><a href="<?= e(app_url('about.php')) ?>"
                        class="<?= $nhNavPage === 'about.php' ? 'active' : '' ?>"><i class="fas fa-info-circle"></i>
                        About</a></li>
                <li><a href="<?= e(app_url('contact.php')) ?>"
                        class="<?= $nhNavPage === 'contact.php' ? 'active' : '' ?>"><i class="fas fa-envelope"></i>
                        Contact</a></li>
            </ul>

            <div class="nh-nav-actions">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <button type="button" class="nh-nav-btn nh-nav-btn-logout" onclick="nhOpenPublicLogout()">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </button>
                <?php else: ?>
                    <a href="<?= e(app_url('user/login.php')) ?>" class="nh-nav-btn nh-nav-btn-login">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                    <a href="<?= e(app_url('user/register.php')) ?>" class="nh-nav-btn nh-nav-btn-signup">
                        <i class="fas fa-user-plus"></i> Create Account
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<?php if (isset($_SESSION['user_id'])): ?>
    <div id="nhPublicLogoutModal" class="nh-pub-modal" role="dialog" aria-modal="true" aria-labelledby="nhPubLogoutTitle">
        <div class="nh-pub-modal-card">
            <div class="nh-pub-modal-icon"><i class="fas fa-sign-out-alt"></i></div>
            <h3 id="nhPubLogoutTitle">Confirm Logout</h3>
            <p>Are you sure you want to logout from NewsHub?</p>
            <div class="nh-pub-modal-actions">
                <button type="button" class="nh-pub-cancel" onclick="nhClosePublicLogout()">Cancel</button>
                <form action="<?= e(app_url('user/logout.php')) ?>" method="POST" style="flex:1;margin:0;">
                    <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                    <button type="submit" class="nh-pub-confirm" style="width:100%;">Yes, Logout</button>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<style>
    .nh-public-nav {
        position: sticky;
        top: 0;
        z-index: 1030;
        background: linear-gradient(135deg, #0a2f3a 0%, #134E5E 65%, #1b6575 100%);
        color: #fff;
        box-shadow: 0 6px 24px rgba(10, 47, 58, 0.22);
        border-bottom: 1px solid rgba(156, 203, 134, 0.22);
        font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
    }

    .nh-nav-inner {
        max-width: 1280px;
        margin: 0 auto;
        padding: 0.72rem 1.25rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .nh-nav-brand {
        display: inline-flex;
        align-items: center;
        gap: 0.65rem;
        color: #fff !important;
        text-decoration: none !important;
        font-weight: 800;
        font-size: 1.25rem;
        letter-spacing: -0.02em;
    }

    .nh-nav-logo {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: linear-gradient(135deg, #71B280, #9CCB86);
        color: #0a2f3a;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
    }

    .nh-nav-toggle {
        display: none;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.25);
        color: #fff;
        width: 44px;
        height: 44px;
        min-width: 44px;
        min-height: 44px;
        border-radius: 10px;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        cursor: pointer;
    }

    .nh-nav-collapse {
        display: flex;
        align-items: center;
        gap: 1.25rem;
        flex: 1;
        justify-content: space-between;
    }

    .nh-nav-links {
        list-style: none;
        margin: 0 auto;
        padding: 0;
        display: flex;
        align-items: center;
        gap: 0.35rem;
    }

    .nh-nav-links a {
        display: inline-flex;
        align-items: center;
        gap: 0.42rem;
        padding: 0.5rem 0.85rem;
        border-radius: 10px;
        color: rgba(255, 255, 255, 0.88) !important;
        text-decoration: none !important;
        font-size: 0.92rem;
        font-weight: 500;
        transition: all 0.2s ease;
    }

    .nh-nav-links a:hover,
    .nh-nav-links a.active {
        background: rgba(156, 203, 134, 0.22);
        color: #fff !important;
    }

    .nh-nav-links a.active {
        box-shadow: inset 0 -2px 0 #9CCB86;
        font-weight: 600;
    }

    .nh-nav-profile-link img {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        object-fit: cover;
        border: 1.5px solid #9CCB86;
    }

    .nh-nav-actions {
        display: flex;
        align-items: center;
        gap: 0.55rem;
    }

    .nh-nav-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.42rem;
        padding: 0.48rem 0.95rem;
        border-radius: 10px;
        font-size: 0.88rem;
        font-weight: 600;
        text-decoration: none !important;
        border: none;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .nh-nav-btn-login {
        background: #fff;
        color: #134E5E !important;
    }

    .nh-nav-btn-login:hover {
        background: #F0F7F1;
    }

    .nh-nav-btn-signup {
        background: linear-gradient(135deg, #71B280, #9CCB86);
        color: #0a2f3a !important;
    }

    .nh-nav-btn-signup:hover {
        opacity: 0.93;
    }

    .nh-nav-btn-logout {
        background: #dc2626;
        color: #fff !important;
    }

    .nh-nav-btn-logout:hover {
        background: #b91c1c;
    }

    .nh-pub-modal {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 9999;
        background: rgba(10, 47, 58, 0.58);
        backdrop-filter: blur(4px);
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }

    .nh-pub-modal.open {
        display: flex;
    }

    .nh-pub-modal-card {
        background: #ffffff;
        color: #134E5E;
        border-radius: 16px;
        max-width: 400px;
        width: 100%;
        padding: 1.75rem;
        text-align: center;
        box-shadow: 0 24px 50px rgba(10, 47, 58, 0.28);
        border: 1px solid #d8ebd9;
    }

    .nh-pub-modal-icon {
        width: 56px;
        height: 56px;
        margin: 0 auto 12px;
        border-radius: 50%;
        background: #fee2e2;
        color: #dc2626;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
    }

    .nh-pub-modal-card h3 {
        margin: 0 0 6px;
        font-size: 1.2rem;
        font-weight: 700;
    }

    .nh-pub-modal-card p {
        margin: 0 0 18px;
        font-size: 0.92rem;
        color: #5D737E;
    }

    .nh-pub-modal-actions {
        display: flex;
        gap: 10px;
    }

    .nh-pub-cancel,
    .nh-pub-confirm {
        flex: 1;
        padding: 10px 14px;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.9rem;
        cursor: pointer;
    }

    .nh-pub-cancel {
        background: #F0F7F1;
        color: #134E5E;
        border: 1px solid #cce3d0;
    }

    .nh-pub-confirm {
        background: linear-gradient(135deg, #dc2626, #b91c1c);
        color: #ffffff;
        border: none;
    }

    @media (max-width: 920px) {
        .nh-nav-toggle {
            display: inline-flex;
        }

        .nh-nav-collapse {
            display: none;
            flex-basis: 100%;
            flex-direction: column;
            align-items: stretch;
            padding-top: 0.75rem;
            border-top: 1px solid rgba(255, 255, 255, 0.14);
            gap: 0.75rem;
        }

        .nh-nav-collapse.open {
            display: flex;
        }

        .nh-nav-links {
            flex-direction: column;
            align-items: stretch;
            margin: 0;
        }

        .nh-nav-links a,
        .nh-nav-btn {
            min-height: 44px;
        }

        .nh-nav-actions {
            justify-content: flex-start;
            flex-wrap: wrap;
            padding-top: 0.25rem;
        }
    }
</style>

<script>
    function nhOpenPublicLogout() {
        const m = document.getElementById('nhPublicLogoutModal');
        if (m) m.classList.add('open');
    }

    function nhClosePublicLogout() {
        const m = document.getElementById('nhPublicLogoutModal');
        if (m) m.classList.remove('open');
    }

    (function() {
        const btn = document.getElementById('nhNavToggle');
        const menu = document.getElementById('nhNavCollapse');
        if (btn && menu) {
            btn.addEventListener('click', function() {
                const opened = menu.classList.toggle('open');
                btn.setAttribute('aria-expanded', opened ? 'true' : 'false');
            });
        }
        const m = document.getElementById('nhPublicLogoutModal');
        if (m) {
            m.addEventListener('click', function(e) {
                if (e.target === m) nhClosePublicLogout();
            });
        }
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') nhClosePublicLogout();
        });
    })();
</script>