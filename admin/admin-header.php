<?php
// Admin header component
?>
<!-- Sidebar -->
<div class="admin-sidebar fixed left-0 top-0 bottom-0 w-64 bg-[#134E5E] text-white z-50">
    <!-- Logo -->
    <div class="p-6 border-b border-white/10">
        <a href="dashboard.php" class="flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-white flex items-center justify-center">
                <i class="fas fa-cog text-[#134E5E] text-lg"></i>
            </div>
            <div>
                <h1 class="text-xl font-bold text-white">News Hub</h1>
                <p class="text-sm text-white/80">Admin Panel</p>
            </div>
        </a>
    </div>

    <!-- Navigation -->
    <nav class="py-4 h-[calc(100vh-180px)] overflow-y-auto">
        <div class="px-4 space-y-1">
            <!-- Dashboard -->
            <a href="dashboard.php" class="sidebar-nav-item <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            
            <!-- News Management -->
            <div class="px-4 py-2 mt-4 text-xs font-semibold text-white/60 uppercase tracking-wider">
                News Management
            </div>
            <a href="add-news.php" class="sidebar-nav-item <?= basename($_SERVER['PHP_SELF']) == 'add-news.php' ? 'active' : '' ?>">
                <i class="fas fa-plus-circle"></i>
                <span>Add News</span>
            </a>
            <a href="manage-news.php" class="sidebar-nav-item <?= basename($_SERVER['PHP_SELF']) == 'manage-news.php' ? 'active' : '' ?>">
                <i class="fas fa-newspaper"></i>
                <span>Manage News</span>
            </a>
            <a href="approve_news.php" class="sidebar-nav-item <?= basename($_SERVER['PHP_SELF']) == 'approve_news.php' ? 'active' : '' ?>">
                <i class="fas fa-check-circle"></i>
                <span>Approve News</span>
            </a>
            
            <!-- Author Management -->
            <div class="px-4 py-2 mt-4 text-xs font-semibold text-white/60 uppercase tracking-wider">
                Author Management
            </div>
            <a href="manage-authors.php" class="sidebar-nav-item <?= basename($_SERVER['PHP_SELF']) == 'manage-authors.php' ? 'active' : '' ?>">
                <i class="fas fa-users"></i>
                <span>Manage Authors</span>
            </a>
            <a href="approve_authors.php" class="sidebar-nav-item <?= basename($_SERVER['PHP_SELF']) == 'approve_authors.php' ? 'active' : '' ?>">
                <i class="fas fa-user-check"></i>
                <span>Approve Authors</span>
            </a>
            <a href="author-details.php" class="sidebar-nav-item <?= basename($_SERVER['PHP_SELF']) == 'author-details.php' ? 'active' : '' ?>">
                <i class="fas fa-id-card"></i>
                <span>Author Details</span>
            </a>
            
            <!-- User Management -->
            <div class="px-4 py-2 mt-4 text-xs font-semibold text-white/60 uppercase tracking-wider">
                User Management
            </div>
            <a href="manage-users.php" class="sidebar-nav-item <?= basename($_SERVER['PHP_SELF']) == 'manage-users.php' ? 'active' : '' ?>">
                <i class="fas fa-user-friends"></i>
                <span>Manage Users</span>
            </a>
            <a href="user-details.php" class="sidebar-nav-item <?= basename($_SERVER['PHP_SELF']) == 'user-details.php' ? 'active' : '' ?>">
                <i class="fas fa-user-circle"></i>
                <span>User Details</span>
            </a>
            
            <!-- Content Management -->
            <div class="px-4 py-2 mt-4 text-xs font-semibold text-white/60 uppercase tracking-wider">
                Content Management
            </div>
            <a href="manage-comments.php" class="sidebar-nav-item <?= basename($_SERVER['PHP_SELF']) == 'manage-comments.php' ? 'active' : '' ?>">
                <i class="fas fa-comments"></i>
                <span>Manage Comments</span>
            </a>
            <a href="manage-bookmarks.php" class="sidebar-nav-item <?= basename($_SERVER['PHP_SELF']) == 'manage-bookmarks.php' ? 'active' : '' ?>">
                <i class="fas fa-bookmark"></i>
                <span>Manage Bookmarks</span>
            </a>
            
            <!-- Analytics & Tools -->
            <div class="px-4 py-2 mt-4 text-xs font-semibold text-white/60 uppercase tracking-wider">
                Analytics & Tools
            </div>
            <a href="analytics.php" class="sidebar-nav-item <?= basename($_SERVER['PHP_SELF']) == 'analytics.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i>
                <span>Analytics</span>
            </a>
            <a href="get_admin_details.php" class="sidebar-nav-item <?= basename($_SERVER['PHP_SELF']) == 'get_admin_details.php' ? 'active' : '' ?>">
                <i class="fas fa-info-circle"></i>
                <span>Admin Details</span>
            </a>
            <a href="get_author_details.php" class="sidebar-nav-item <?= basename($_SERVER['PHP_SELF']) == 'get_author_details.php' ? 'active' : '' ?>">
                <i class="fas fa-user-tie"></i>
                <span>Author Details API</span>
            </a>
            <a href="get_article_content.php" class="sidebar-nav-item <?= basename($_SERVER['PHP_SELF']) == 'get_article_content.php' ? 'active' : '' ?>">
                <i class="fas fa-file-alt"></i>
                <span>Article Content API</span>
            </a>
            <a href="error_check.php" class="sidebar-nav-item <?= basename($_SERVER['PHP_SELF']) == 'error_check.php' ? 'active' : '' ?>">
                <i class="fas fa-bug"></i>
                <span>Error Check</span>
            </a>
        </div>
    </nav>

    <!-- Logout Button -->
    <div class="absolute bottom-0 left-0 right-0 p-4 border-t border-white/10 bg-[#134E5E]">
        <button onclick="showLogoutConfirmation()" 
                class="logout-button w-full flex items-center justify-center space-x-2 px-4 py-3 bg-white/10 hover:bg-white/20 text-white rounded-xl transition-colors">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </button>
    </div>
</div>

<!-- Top Navigation Bar -->
<nav class="fixed top-0 left-64 right-0 h-16 bg-white border-b border-gray-200 z-40">
    <div class="flex items-center justify-between px-8 h-full">
        <!-- Page Title -->
        <div>
            <h2 class="text-xl font-bold text-gray-900">
                <?php 
                $pageTitle = [
                    'dashboard.php' => 'Dashboard',
                    'analytics.php' => 'Analytics Dashboard',
                    'add-news.php' => 'Add News',
                    'manage-news.php' => 'Manage News',
                    'approve_news.php' => 'Approve News',
                    'manage-authors.php' => 'Manage Authors',
                    'approve_authors.php' => 'Approve Authors',
                    'author-details.php' => 'Author Details',
                    'manage-users.php' => 'Manage Users',
                    'user-details.php' => 'User Details',
                    'manage-comments.php' => 'Manage Comments',
                    'manage-bookmarks.php' => 'Manage Bookmarks',
                    'get_admin_details.php' => 'Admin Details',
                    'get_author_details.php' => 'Author Details API',
                    'get_article_content.php' => 'Article Content API',
                    'error_check.php' => 'Error Check'
                ];
                echo $pageTitle[basename($_SERVER['PHP_SELF'])] ?? 'Admin Panel';
                ?>
            </h2>
        </div>
        
        <!-- Admin Profile -->
        <div class="flex items-center space-x-4">
            <div class="text-right">
                <div class="text-gray-900 font-medium"><?= $_SESSION['admin_name'] ?? 'Administrator' ?></div>
                <div class="text-gray-600 text-sm">Admin</div>
            </div>
            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-[#134E5E] to-[#71B280] flex items-center justify-center text-white font-bold">
                <?= strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 1)) ?>
            </div>
        </div>
    </div>
</nav>

<!-- Logout Confirmation Modal -->
<div id="logoutConfirmationModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden items-center justify-center">
    <div class="bg-white rounded-2xl p-8 max-w-md w-full mx-4">
        <div class="text-center mb-6">
            <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gradient-to-br from-yellow-100 to-yellow-200 flex items-center justify-center">
                <i class="fas fa-exclamation-triangle text-2xl text-yellow-600"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-900 mb-2">Confirm Logout</h3>
            <p class="text-gray-600 mb-4">Are you sure you want to logout from admin panel?</p>
            <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                <p class="text-sm text-yellow-800">
                    <i class="fas fa-info-circle mr-2"></i>
                    You will need to login again to access admin features.
                </p>
            </div>
        </div>
        <div class="flex space-x-3">
            <button onclick="hideLogoutConfirmation()" 
                    class="flex-1 px-4 py-3 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-colors">
                Cancel
            </button>
            <a href="logout.php" 
               class="flex-1 px-4 py-3 bg-gradient-to-r from-[#134E5E] to-[#71B280] text-white rounded-xl hover:shadow-lg transition-all text-center">
                Logout
            </a>
        </div>
    </div>
</div>

<style>
    .admin-sidebar {
        scrollbar-width: thin;
        scrollbar-color: rgba(255,255,255,0.3) rgba(255,255,255,0.1);
    }

    .admin-sidebar::-webkit-scrollbar {
        width: 6px;
    }

    .admin-sidebar::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.1);
    }

    .admin-sidebar::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.3);
        border-radius: 3px;
    }

    .sidebar-nav-item {
        display: flex;
        align-items: center;
        padding: 0.75rem 1rem;
        color: rgba(255, 255, 255, 0.9);
        border-radius: 0.75rem;
        margin: 0.25rem 0;
        transition: all 0.3s ease;
        border-left: 4px solid transparent;
    }

    .sidebar-nav-item:hover {
        background: rgba(255, 255, 255, 0.1);
        color: white;
        border-left-color: #71B280;
    }

    .sidebar-nav-item.active {
        background: rgba(255, 255, 255, 0.15);
        color: white;
        border-left-color: #71B280;
    }

    .sidebar-nav-item i {
        width: 20px;
        margin-right: 12px;
        font-size: 16px;
        text-align: center;
    }

    .logout-button:hover {
        background: rgba(255, 255, 255, 0.2) !important;
    }
</style>

<script>
    // Logout confirmation functions
    function showLogoutConfirmation() {
        document.getElementById('logoutConfirmationModal').classList.remove('hidden');
        document.getElementById('logoutConfirmationModal').classList.add('flex');
        document.body.style.overflow = 'hidden';
    }

    function hideLogoutConfirmation() {
        document.getElementById('logoutConfirmationModal').classList.add('hidden');
        document.getElementById('logoutConfirmationModal').classList.remove('flex');
        document.body.style.overflow = 'auto';
    }

    // Close modal when clicking outside
    document.addEventListener('click', function(e) {
        const modal = document.getElementById('logoutConfirmationModal');
        if (e.target === modal) {
            hideLogoutConfirmation();
        }
    });

    // Close modal with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            hideLogoutConfirmation();
        }
    });
</script>