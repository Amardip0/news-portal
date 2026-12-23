<?php
require_once __DIR__ . '/../config/helpers.php';
$current_year = date('Y');
$footer_categories = ['World', 'Business', 'Technology', 'Health', 'Sports', 'Entertainment'];
?>
<footer class="nh-public-footer" role="contentinfo">
    <div class="nh-footer-box">
        <div class="nh-footer-grid">
            <div>
                <div class="nh-footer-brand">
                    <span class="nh-footer-logo"><i class="fas fa-tree"></i></span>
                    <h3>News Hub</h3>
                </div>
                <p class="nh-footer-desc">
                    Stay informed with trusted journalism, curated breaking stories, and in-depth reporting from around the world.
                </p>
            </div>

            <div>
                <h4>Quick Links</h4>
                <ul class="nh-footer-list">
                    <li><a href="<?= e(app_url('index.php')) ?>"><i class="fas fa-angle-right"></i> Home Feed</a></li>
                    <li><a href="<?= e(app_url('trending.php')) ?>"><i class="fas fa-angle-right"></i> Trending News</a></li>
                    <li><a href="<?= e(app_url('about.php')) ?>"><i class="fas fa-angle-right"></i> About Us</a></li>
                    <li><a href="<?= e(app_url('contact.php')) ?>"><i class="fas fa-angle-right"></i> Contact Us</a></li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li><a href="<?= e(app_url('user/profile.php')) ?>"><i class="fas fa-angle-right"></i> My Profile</a></li>
                        <li><a href="<?= e(app_url('user/bookmarks.php')) ?>"><i class="fas fa-angle-right"></i> Saved Bookmarks</a></li>
                    <?php else: ?>
                        <li><a href="<?= e(app_url('user/login.php')) ?>"><i class="fas fa-angle-right"></i> Reader Login</a></li>
                        <li><a href="<?= e(app_url('user/register.php')) ?>"><i class="fas fa-angle-right"></i> Create Account</a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <div>
                <h4>Top Categories</h4>
                <ul class="nh-footer-list">
                    <?php foreach ($footer_categories as $cat_name): ?>
                        <li>
                            <a href="<?= e(app_url('index.php?cat=' . urlencode($cat_name))) ?>">
                                <i class="fas fa-tag"></i> <?= htmlspecialchars($cat_name) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div>
                <h4>Legal & Governance</h4>
                <ul class="nh-footer-list">
                    <li><a href="<?= e(app_url('privacy.php')) ?>"><i class="fas fa-shield-alt"></i> Privacy Policy</a></li>
                    <li><a href="<?= e(app_url('terms.php')) ?>"><i class="fas fa-file-contract"></i> Terms of Service</a></li>
                    <li><a href="<?= e(app_url('cookies.php')) ?>"><i class="fas fa-cookie-bite"></i> Cookie Policy</a></li>
                    <li><a href="<?= e(app_url('gdpr.php')) ?>"><i class="fas fa-user-lock"></i> GDPR Compliance</a></li>
                </ul>
                <p class="nh-footer-support">
                    <i class="fas fa-envelope"></i>
                    <a href="mailto:support@amardip.me">support@amardip.me</a>
                    <span style="opacity:0.65;margin:0 6px;">|</span>
                    <a href="tel:+912248901200">+91 22 4890 1200</a>
                </p>
            </div>
        </div>

        <div class="nh-footer-bottom">
            <span>&copy; <?= $current_year ?> News Hub. All rights reserved.</span>
            <span style="display:inline-flex;align-items:center;gap:8px;">
                Crafted for verified reading &amp; journalism
                <span class="nh-a-footprint" title="NewsHub Edition">A</span>
            </span>
        </div>
    </div>
</footer>

<style>
.nh-public-footer {
    max-width: 1280px;
    width: 100%;
    margin: 3rem auto 1.5rem;
    padding: 0 1.25rem;
    box-sizing: border-box;
    font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
}

.nh-footer-box {
    background: linear-gradient(135deg, #0a2f3a 0%, #134E5E 65%, #2E8B57 100%);
    border-radius: 20px;
    padding: 2.25rem 2rem 1.5rem;
    color: #fff;
    box-shadow: 0 14px 35px rgba(10, 47, 58, 0.18);
}

.nh-footer-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 2rem;
}

.nh-footer-brand {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    margin-bottom: 0.85rem;
}

.nh-footer-logo {
    width: 34px;
    height: 34px;
    border-radius: 9px;
    background: linear-gradient(135deg, #71B280, #9CCB86);
    color: #0a2f3a;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.nh-footer-brand h3 {
    margin: 0;
    font-size: 1.25rem;
    font-weight: 800;
    color: #fff;
}

.nh-footer-desc {
    margin: 0;
    font-size: 0.9rem;
    line-height: 1.65;
    color: rgba(255, 255, 255, 0.8);
}

.nh-footer-grid h4 {
    margin: 0 0 0.9rem;
    font-size: 0.98rem;
    font-weight: 700;
    color: #9CCB86;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.nh-footer-list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.nh-footer-list a {
    color: rgba(255, 255, 255, 0.85);
    text-decoration: none;
    font-size: 0.9rem;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    transition: all 0.2s ease;
}

.nh-footer-list a i {
    color: #9CCB86;
    font-size: 0.78rem;
}

.nh-footer-list a:hover {
    color: #fff;
    transform: translateX(3px);
}

.nh-footer-support {
    margin: 1rem 0 0;
    font-size: 0.86rem;
    color: rgba(255, 255, 255, 0.82);
    display: flex;
    align-items: center;
    gap: 0.45rem;
}

.nh-footer-support a {
    color: #9CCB86;
    text-decoration: none;
}

.nh-footer-support a:hover {
    text-decoration: underline;
}

.nh-footer-bottom {
    margin-top: 1.75rem;
    padding-top: 1.15rem;
    border-top: 1px solid rgba(255, 255, 255, 0.18);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
    font-size: 0.85rem;
    color: rgba(255, 255, 255, 0.76);
}

@media (max-width: 960px) {
    .nh-footer-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 560px) {
    .nh-footer-grid {
        grid-template-columns: 1fr;
    }
    .nh-footer-bottom {
        justify-content: center;
        text-align: center;
    }
}
</style>
<?php include_once __DIR__ . '/staff-shortcut.php'; ?>
