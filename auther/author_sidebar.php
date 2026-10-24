<?php
// author_sidebar.php
// Check if connection is passed or create new
if (!isset($conn) && file_exists('../admin/config.php')) {
    require_once '../admin/config.php';
}
?>
<!-- Sidebar Component -->
<aside class="sidebar" id="authorSidebar">
    <div class="sidebar-header">
        <div class="author-info">
            <div class="author-avatar">
                <div class="avatar-circle">
                    <i class="fas fa-user"></i>
                </div>
            </div>
            <div class="author-details">
                <h5 class="author-title">Author Panel</h5>
                <div class="marquee-container">
                    <div class="marquee-content">
                        <p class="author-name"><?php echo htmlspecialchars($_SESSION['author_name'] ?? 'Author'); ?></p>
                        <span class="author-email"><?php echo htmlspecialchars($_SESSION['author_email'] ?? 'author@example.com'); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mobile Toggle Button -->
        <button class="sidebar-toggle-btn" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="sidebar-body">
        <nav class="sidebar-nav">
            <a href="author_dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'author_dashboard.php' ? 'active' : ''; ?>">
                <div class="nav-icon">
                    <i class="fas fa-tachometer-alt"></i>
                </div>
                <span class="nav-label">Dashboard</span>
                <span class="nav-indicator"></span>
            </a>

            <a href="write_article.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'write_article.php' ? 'active' : ''; ?>">
                <div class="nav-icon">
                    <i class="fas fa-edit"></i>
                </div>
                <span class="nav-label">Write Article</span>
                <span class="nav-indicator"></span>
            </a>

            <a href="my_articles.php" class="nav-item <?php echo in_array(basename($_SERVER['PHP_SELF']), ['my_articles.php']) ? 'active' : ''; ?>">
                <div class="nav-icon">
                    <i class="fas fa-newspaper"></i>
                </div>
                <span class="nav-label">My Articles</span>
                <span class="nav-count"><?php echo get_article_count($conn ?? null, $_SESSION['author_id'] ?? 0); ?></span>
            </a>

            <a href="article_analytics.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'article_analytics.php' ? 'active' : ''; ?>">
                <div class="nav-icon">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <span class="nav-label">Analytics</span>
                <span class="nav-indicator"></span>
            </a>

            <a href="author_profile.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'author_profile.php' ? 'active' : ''; ?>">
                <div class="nav-icon">
                    <i class="fas fa-user"></i>
                </div>
                <span class="nav-label">Profile</span>
                <span class="nav-indicator"></span>
            </a>

            
        </nav>

        <div class="sidebar-stats">
            <div class="stats-header">
                <h6>Weekly Progress</h6>
                <span class="stats-percent">65%</span>
            </div>
            <div class="progress-container">
                <div class="progress-track">
                    <div class="progress-fill" style="width: 65%"></div>
                </div>
                <div class="stats-info">
                    <span>3 of 5 articles</span>
                    <span>2 days left</span>
                </div>
            </div>
        </div>
    </div>

    <div class="sidebar-footer">
        <button type="button" class="logout-btn" onclick="openLogoutModal()">
            <div class="logout-icon">
                <i class="fas fa-sign-out-alt"></i>
            </div>
            <span class="logout-label">Logout</span>
        </button>
        <div class="sidebar-copyright">
            <div class="marquee-container-small">
                <div class="marquee-content-small">
                    <span>© <?php echo date('Y'); ?> News Portal - Author: <?php echo htmlspecialchars($_SESSION['author_name'] ?? 'Author'); ?> - <?php echo htmlspecialchars($_SESSION['author_email'] ?? 'author@example.com'); ?></span>
                </div>
            </div>
            <span class="version">v1.0.0</span>
        </div>
    </div>
</aside>


<!-- Logout Confirmation Modal -->
<div id="logoutModal" class="logout-modal">
    <div class="logout-modal-content">
        <div class="logout-modal-icon">
            <i class="fas fa-sign-out-alt"></i>
        </div>

        <h3 class="logout-modal-title">Confirm Logout</h3>

        <p class="logout-modal-message">
            Are you sure you want to logout from the Author Panel?<br>
            <small class="text-muted">You'll need to sign in again to access your articles.</small>
        </p>

        <div class="logout-modal-actions">
            <button type="button" class="logout-modal-cancel" onclick="closeLogoutModal()">
                <i class="fas fa-times me-2"></i>
                Cancel
            </button>
            <button type="button" class="logout-modal-confirm" onclick="performLogout()">
                <i class="fas fa-sign-out-alt me-2"></i>
                Logout
            </button>
        </div>
    </div>
</div>

<!-- Hidden logout form -->
<form id="logoutForm" action="author_logout.php" method="POST" style="display: none;">
    <input type="hidden" name="logout" value="1">
</form>



<!-- Mobile Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<?php
// Function to get article count
function get_article_count($conn, $author_id)
{
    if (!$conn || !$author_id) return 0;

    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM news WHERE author_id = ?");
        $stmt->bind_param("i", $author_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();

        return $data['count'] ?? 0;
    } catch (Exception $e) {
        return 0;
    }
}
?>

<style>
    /* CSS Variables */
    :root {
        --sidebar-bg: linear-gradient(180deg, #134E5E 0%, #0D3A46 100%);
        --sidebar-width: 280px;
        --sidebar-transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        --sidebar-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
        --sidebar-radius: 0;
        --active-color: #2ecc71;
        --hover-color: rgba(255, 255, 255, 0.08);
        --text-primary: #ffffff;
        --text-secondary: rgba(255, 255, 255, 0.7);
        --text-tertiary: rgba(255, 255, 255, 0.5);
        --border-color: rgba(255, 255, 255, 0.1);
    }



    /* Logout Confirmation Modal Styles */
    .logout-modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.7);
        z-index: 2000;
        align-items: center;
        justify-content: center;
        backdrop-filter: blur(5px);
        opacity: 0;
        transition: opacity 0.3s ease;
        padding: 20px;
    }

    .logout-modal.active {
        display: flex;
        opacity: 1;
        animation: fadeInModal 0.3s ease;
    }

    @keyframes fadeInModal {
        from {
            opacity: 0;
            backdrop-filter: blur(0);
        }

        to {
            opacity: 1;
            backdrop-filter: blur(5px);
        }
    }

    .logout-modal-content {
        background: white;
        border-radius: 20px;
        padding: 30px;
        width: 100%;
        max-width: 400px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        transform: translateY(20px);
        transition: transform 0.3s ease;
        text-align: center;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .logout-modal.active .logout-modal-content {
        transform: translateY(0);
        animation: slideUpModal 0.4s ease;
    }

    @keyframes slideUpModal {
        from {
            transform: translateY(30px);
            opacity: 0;
        }

        to {
            transform: translateY(0);
            opacity: 1;
        }
    }

    .logout-modal-icon {
        width: 80px;
        height: 80px;
        margin: 0 auto 20px;
        background: linear-gradient(135deg, rgba(255, 107, 107, 0.1) 0%, rgba(255, 71, 87, 0.1) 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 3px solid rgba(255, 107, 107, 0.2);
    }

    .logout-modal-icon i {
        font-size: 32px;
        background: linear-gradient(135deg, #FF6B35 0%, #FF4757 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .logout-modal-title {
        font-size: 24px;
        font-weight: 700;
        color: #134E5E;
        margin-bottom: 15px;
        line-height: 1.3;
    }

    .logout-modal-message {
        color: #5D737E;
        line-height: 1.6;
        margin-bottom: 25px;
        font-size: 15px;
    }

    .logout-modal-message small {
        font-size: 13px;
        opacity: 0.8;
    }

    .logout-modal-actions {
        display: flex;
        gap: 15px;
        margin-top: 10px;
    }

    .logout-modal-cancel {
        flex: 1;
        padding: 14px 20px;
        border: 2px solid #71B280;
        border-radius: 12px;
        background: white;
        color: #134E5E;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        font-size: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .logout-modal-cancel:hover {
        background: #F0F7F1;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(113, 178, 128, 0.2);
    }

    .logout-modal-confirm {
        flex: 1;
        padding: 14px 20px;
        background: linear-gradient(135deg, #FF6B35 0%, #FF4757 100%);
        color: white;
        border: none;
        border-radius: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        font-size: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 15px rgba(255, 107, 53, 0.3);
    }

    .logout-modal-confirm:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(255, 107, 53, 0.4);
    }

    .logout-modal-confirm:active {
        transform: translateY(0);
    }

    /* Mobile responsive for modal */
    @media (max-width: 576px) {
        .logout-modal {
            padding: 15px;
        }

        .logout-modal-content {
            padding: 25px 20px;
            border-radius: 16px;
        }

        .logout-modal-actions {
            flex-direction: column;
            gap: 10px;
        }

        .logout-modal-cancel,
        .logout-modal-confirm {
            width: 100%;
        }

        .logout-modal-title {
            font-size: 20px;
        }

        .logout-modal-icon {
            width: 70px;
            height: 70px;
        }

        .logout-modal-icon i {
            font-size: 28px;
        }
    }



    /* Sidebar Container */
    .sidebar {
        width: var(--sidebar-width);
        background: var(--sidebar-bg);
        color: var(--text-primary);
        height: 100vh;
        position: fixed;
        left: 0;
        top: 0;
        padding: 0;
        box-shadow: var(--sidebar-shadow);
        z-index: 1000;
        transition: var(--sidebar-transition);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    /* Sidebar Header */
    .sidebar-header {
        padding: 1.5rem 1.5rem 1rem;
        border-bottom: 1px solid var(--border-color);
        position: relative;
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: rgba(0, 0, 0, 0.1);
    }

    .author-info {
        display: flex;
        align-items: center;
        gap: 1rem;
        flex: 1;
        min-width: 0;
    }

    .author-avatar {
        flex-shrink: 0;
    }

    .avatar-circle {
        width: 48px;
        height: 48px;
        background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        color: white;
        box-shadow: 0 4px 12px rgba(46, 204, 113, 0.3);
    }

    .author-details {
        flex: 1;
        min-width: 0;
        overflow: hidden;
    }

    .author-title {
        font-weight: 600;
        font-size: 1rem;
        margin-bottom: 0.25rem;
        color: var(--text-primary);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Marquee Container */
    .marquee-container {
        width: 100%;
        overflow: hidden;
        position: relative;
        height: 38px;
    }

    .marquee-content {
        display: inline-block;
        white-space: nowrap;
        animation: marquee 2s linear infinite;
        /* 3s से 2s - और fast */
        padding-right: 50px;
    }

    .marquee-content:hover {
        animation-play-state: paused;
    }

    .author-name {
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--text-primary);
        display: block;
        margin-bottom: 0.125rem;
    }

    .author-email {
        font-size: 0.75rem;
        color: var(--text-tertiary);
        display: block;
    }

    /* Marquee Animation */
    @keyframes marquee {
        0% {
            transform: translateX(100%);
        }

        100% {
            transform: translateX(-100%);
        }
    }

    .sidebar-toggle-btn {
        display: none;
        background: rgba(255, 255, 255, 0.1);
        border: none;
        color: var(--text-primary);
        width: 36px;
        height: 36px;
        border-radius: 8px;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s;
        flex-shrink: 0;
        margin-left: 0.5rem;
    }

    .sidebar-toggle-btn:hover {
        background: rgba(255, 255, 255, 0.15);
        transform: translateY(-1px);
    }

    /* Sidebar Body */
    .sidebar-body {
        flex: 1;
        padding: 1.5rem;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .sidebar-nav {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }

    .nav-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 0.875rem 1rem;
        border-radius: 10px;
        text-decoration: none;
        color: var(--text-secondary);
        transition: all 0.25s ease;
        position: relative;
        background: transparent;
    }

    .nav-item:hover {
        background: var(--hover-color);
        color: var(--text-primary);
        transform: translateX(4px);
    }

    .nav-item.active {
        background: linear-gradient(90deg, rgba(46, 204, 113, 0.15) 0%, rgba(46, 204, 113, 0.05) 100%);
        color: var(--text-primary);
        border-left: 3px solid var(--active-color);
    }

    .nav-icon {
        width: 20px;
        height: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.125rem;
        color: var(--text-secondary);
        flex-shrink: 0;
    }

    .nav-item:hover .nav-icon,
    .nav-item.active .nav-icon {
        color: var(--active-color);
    }

    .nav-label {
        flex: 1;
        font-weight: 500;
        font-size: 0.9375rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .nav-count {
        background: var(--active-color);
        color: white;
        font-size: 0.7rem;
        padding: 0.2rem 0.5rem;
        border-radius: 20px;
        font-weight: 600;
        min-width: 24px;
        text-align: center;
        flex-shrink: 0;
    }

    .nav-indicator {
        width: 6px;
        height: 6px;
        background: var(--active-color);
        border-radius: 50%;
        opacity: 0;
        flex-shrink: 0;
    }

    .nav-item.active .nav-indicator {
        opacity: 1;
    }

    /* Stats Section */
    .sidebar-stats {
        background: rgba(0, 0, 0, 0.2);
        padding: 1.25rem;
        border-radius: 12px;
        margin-top: auto;
        border: 1px solid var(--border-color);
    }

    .stats-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.75rem;
    }

    .stats-header h6 {
        font-weight: 600;
        font-size: 0.875rem;
        color: var(--text-primary);
        margin: 0;
    }

    .stats-percent {
        color: var(--active-color);
        font-weight: 700;
        font-size: 0.875rem;
    }

    .progress-container {
        margin-top: 0.5rem;
    }

    .progress-track {
        height: 6px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 3px;
        overflow: hidden;
        margin-bottom: 0.5rem;
    }

    .progress-fill {
        height: 100%;
        background: linear-gradient(90deg, var(--active-color) 0%, #27ae60 100%);
        border-radius: 3px;
        transition: width 0.6s ease;
    }

    .stats-info {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.75rem;
        color: var(--text-tertiary);
    }

    /* Sidebar Footer */
    .sidebar-footer {
        padding: 1rem 1.5rem;
        border-top: 1px solid var(--border-color);
        background: rgba(0, 0, 0, 0.1);
    }

    .logout-btn {
        display: flex;
        align-items: center;
        gap: 0.875rem;
        color: rgba(255, 255, 255, 0.8);
        text-decoration: none;
        padding: 0.75rem 1rem;
        border-radius: 8px;
        transition: all 0.25s;
        margin-bottom: 1rem;
        background: rgba(255, 255, 255, 0.05);
    }

    .logout-btn:hover {
        background: rgba(255, 107, 107, 0.2);
        color: #ff6b6b;
        transform: translateX(4px);
    }

    .logout-icon {
        width: 18px;
        height: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
    }

    .logout-label {
        font-weight: 500;
        font-size: 0.9375rem;
        flex: 1;
    }

    .sidebar-copyright {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.75rem;
        color: var(--text-tertiary);
        padding-top: 0.5rem;
        border-top: 1px solid rgba(255, 255, 255, 0.05);
        min-width: 0;
    }

    .marquee-container-small {
        flex: 1;
        overflow: hidden;
        position: relative;
        margin-right: 10px;
    }

    .marquee-content-small {
        display: inline-block;
        white-space: nowrap;
        animation: marquee-small 20s linear infinite;
        padding-right: 50px;
    }

    .marquee-content-small:hover {
        animation-play-state: paused;
    }

    @keyframes marquee-small {
        0% {
            transform: translateX(100%);
        }

        100% {
            transform: translateX(-100%);
        }
    }

    .version {
        background: rgba(255, 255, 255, 0.1);
        padding: 0.125rem 0.5rem;
        border-radius: 4px;
        font-size: 0.7rem;
        flex-shrink: 0;
    }

    /* Mobile Overlay */
    .sidebar-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        z-index: 999;
        backdrop-filter: blur(4px);
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .sidebar-overlay.active {
        display: block;
        opacity: 1;
    }

    /* Responsive Design */
    @media (max-width: 992px) {
        .sidebar {
            transform: translateX(-100%);
            box-shadow: 0 0 40px rgba(0, 0, 0, 0.3);
        }

        .sidebar.active {
            transform: translateX(0);
        }

        .sidebar-toggle-btn {
            display: flex;
        }

        .marquee-container {
            height: 32px;
        }

        .marquee-content {
            animation: marquee 12s linear infinite;
        }
    }

    @media (max-width: 768px) {
        .sidebar {
            width: 100%;
            max-width: 320px;
        }

        .sidebar-body {
            padding: 1.25rem;
        }

        .sidebar-footer {
            padding: 1rem 1.25rem;
        }

        .marquee-container {
            height: 28px;
        }

        .marquee-content {
            animation: marquee 5s linear infinite;
        }

        .author-name {
            font-size: 0.8rem;
        }

        .author-email {
            font-size: 0.7rem;
        }

        .sidebar-copyright {
            flex-direction: column;
            gap: 5px;
            align-items: flex-start;
        }

        .marquee-container-small {
            width: 100%;
            margin-right: 0;
            margin-bottom: 5px;
        }
    }

    /* Animations */
    @keyframes slideIn {
        from {
            transform: translateX(-100%);
            opacity: 0;
        }

        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }

    .sidebar.active {
        animation: slideIn 0.3s ease-out;
    }

    .sidebar-overlay.active {
        animation: fadeIn 0.3s ease-out;
    }

    /* Main content adjustment for sidebar */
    .main-content {
        margin-left: var(--sidebar-width);
        padding: 2rem;
        min-height: 100vh;
        transition: margin-left 0.3s ease;
    }

    @media (max-width: 992px) {
        .main-content {
            margin-left: 0;
            padding: 1.5rem;
        }
    }

    @media (max-width: 768px) {
        .main-content {
            padding: 1rem;
        }
    }

    /* Pause animation on hover */
    .marquee-container:hover .marquee-content,
    .marquee-container-small:hover .marquee-content-small {
        animation-play-state: paused;
    }

    /* Smooth text display */
    .marquee-content,
    .marquee-content-small {
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
    }
</style>

<script>
    // Mobile sidebar functionality
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('authorSidebar');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        // Function to toggle sidebar
        function toggleSidebar() {
            sidebar.classList.toggle('active');
            sidebarOverlay.classList.toggle('active');
            document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : '';
        }

        // Toggle sidebar on button click
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', toggleSidebar);
        }

        // Close sidebar when clicking overlay
        if (sidebarOverlay) {
            sidebarOverlay.addEventListener('click', toggleSidebar);
        }

        // Close sidebar on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && sidebar.classList.contains('active')) {
                toggleSidebar();
            }
        });

        // Auto-close sidebar on window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 992 && sidebar.classList.contains('active')) {
                toggleSidebar();
            }
        });

        // Add click event to nav items for mobile
        const navItems = document.querySelectorAll('.nav-item');
        navItems.forEach(item => {
            item.addEventListener('click', function() {
                if (window.innerWidth <= 992) {
                    toggleSidebar();
                }
            });
        });

        // Initialize marquee based on content length
        function initMarquee() {
            const marqueeContent = document.querySelector('.marquee-content');
            const marqueeSmall = document.querySelector('.marquee-content-small');

            if (marqueeContent) {
                const contentWidth = marqueeContent.scrollWidth;
                const containerWidth = marqueeContent.parentElement.offsetWidth;

                // Only enable marquee if content is wider than container
                if (contentWidth > containerWidth) {
                    marqueeContent.style.animation = 'marquee 15s linear infinite';
                } else {
                    marqueeContent.style.animation = 'none';
                    marqueeContent.style.transform = 'translateX(0)';
                    marqueeContent.style.paddingRight = '0';
                }
            }

            if (marqueeSmall) {
                const smallContentWidth = marqueeSmall.scrollWidth;
                const smallContainerWidth = marqueeSmall.parentElement.offsetWidth;

                // Only enable marquee if content is wider than container
                if (smallContentWidth > smallContainerWidth) {
                    marqueeSmall.style.animation = 'marquee-small 20s linear infinite';
                } else {
                    marqueeSmall.style.animation = 'none';
                    marqueeSmall.style.transform = 'translateX(0)';
                    marqueeSmall.style.paddingRight = '0';
                }
            }
        }

        // Initialize marquee on load and resize
        window.addEventListener('load', initMarquee);
        window.addEventListener('resize', initMarquee);
    });



    // Logout Modal Functions
    function openLogoutModal() {
        const modal = document.getElementById('logoutModal');
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeLogoutModal() {
        const modal = document.getElementById('logoutModal');
        modal.classList.remove('active');
        document.body.style.overflow = '';
        // Close sidebar if open on mobile
        if (window.innerWidth <= 992) {
            const sidebar = document.getElementById('authorSidebar');
            const overlay = document.getElementById('sidebarOverlay');
            if (sidebar && sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            }
        }
    }

    function performLogout() {
        // Show loading state
        const confirmBtn = document.querySelector('.logout-modal-confirm');
        const originalText = confirmBtn.innerHTML;
        confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Logging out...';
        confirmBtn.disabled = true;

        // Close modal with delay
        setTimeout(() => {
            closeLogoutModal();

            // Restore button state
            confirmBtn.innerHTML = originalText;
            confirmBtn.disabled = false;

            // Submit the logout form
            document.getElementById('logoutForm').submit();
        }, 500);
    }

    // Close modal with ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeLogoutModal();
        }
    });

    // Close modal when clicking outside
    document.addEventListener('click', function(e) {
        const modal = document.getElementById('logoutModal');
        if (e.target === modal) {
            closeLogoutModal();
        }
    });

    // Also add this to your existing sidebar toggle function
    // Update the existing toggleSidebar function:
    function toggleSidebar() {
        const sidebar = document.getElementById('authorSidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        const logoutModal = document.getElementById('logoutModal');

        // Don't toggle sidebar if logout modal is open
        if (logoutModal && logoutModal.classList.contains('active')) {
            return;
        }

        sidebar.classList.toggle('active');
        sidebarOverlay.classList.toggle('active');
        document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : '';
    }

    // Update nav items click handler
    const navItems = document.querySelectorAll('.nav-item');
    navItems.forEach(item => {
        item.addEventListener('click', function(e) {
            // Don't close sidebar if it's a logout button
            if (this.classList.contains('logout-btn') ||
                this.closest('.logout-btn') ||
                this.onclick && this.onclick.toString().includes('openLogoutModal')) {
                return;
            }

            if (window.innerWidth <= 992) {
                toggleSidebar();
            }
        });
    });
</script>