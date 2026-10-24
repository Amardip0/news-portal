<?php
session_start();
require 'config.php';

// Admin authentication check
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin-login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: admin-dashboard.php");
    exit;
}

$news_id = intval($_GET['id']);

// Fetch news with author details
$stmt = $conn->prepare("
    SELECT n.*, a.name as author_name, a.email as author_email 
    FROM news n 
    LEFT JOIN authors a ON n.author_id = a.id 
    WHERE n.id = ?
");
$stmt->bind_param("i", $news_id);
$stmt->execute();
$res = $stmt->get_result();
$news = $res->fetch_assoc();

if (!$news) {
    header("Location: admin-dashboard.php");
    exit;
}

// === ADMIN STATISTICS ===
// Get total views count
$view_stmt = $conn->prepare("SELECT COUNT(*) as view_count FROM views WHERE news_id = ?");
$view_stmt->bind_param("i", $news_id);
$view_stmt->execute();
$view_result = $view_stmt->get_result();
$views = $view_result->fetch_assoc()['view_count'];

// Get unique viewers count
$unique_viewers_stmt = $conn->prepare("SELECT COUNT(DISTINCT user_id) as unique_viewers FROM views WHERE news_id = ?");
$unique_viewers_stmt->bind_param("i", $news_id);
$unique_viewers_stmt->execute();
$unique_viewers_result = $unique_viewers_stmt->get_result();
$unique_viewers = $unique_viewers_result->fetch_assoc()['unique_viewers'];

// Get comments count
$comments_stmt = $conn->prepare("SELECT COUNT(*) as comment_count FROM comments WHERE news_id = ?");
$comments_stmt->bind_param("i", $news_id);
$comments_stmt->execute();
$comments_result = $comments_stmt->get_result();
$comment_count = $comments_result->fetch_assoc()['comment_count'];

// Get bookmarks count
$bookmarks_stmt = $conn->prepare("SELECT COUNT(*) as bookmark_count FROM bookmarks WHERE news_id = ?");
$bookmarks_stmt->bind_param("i", $news_id);
$bookmarks_stmt->execute();
$bookmarks_result = $bookmarks_stmt->get_result();
$bookmark_count = $bookmarks_result->fetch_assoc()['bookmark_count'];

// Get recent comments for admin
$recent_comments_stmt = $conn->prepare("
    SELECT c.*, u.name as user_name 
    FROM comments c 
    JOIN users u ON c.user_id = u.id 
    WHERE c.news_id = ? 
    ORDER BY c.created_at DESC 
    LIMIT 5
");
$recent_comments_stmt->bind_param("i", $news_id);
$recent_comments_stmt->execute();
$recent_comments = $recent_comments_stmt->get_result();

// Handle article status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['status'];
    $update_stmt = $conn->prepare("UPDATE news SET status = ?, updated_at = NOW() WHERE id = ?");
    $update_stmt->bind_param("si", $new_status, $news_id);
    if ($update_stmt->execute()) {
        $news['status'] = $new_status;
        $status_message = "Article status updated to " . ucfirst($new_status);
    }
}

// Handle article deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_article'])) {
    $delete_stmt = $conn->prepare("DELETE FROM news WHERE id = ?");
    $delete_stmt->bind_param("i", $news_id);
    if ($delete_stmt->execute()) {
        header("Location: admin-dashboard.php?deleted=1");
        exit;
    }
}

// Format dates
$news_date = date('F j, Y', strtotime($news['created_at']));
$news_time = date('h:i A', strtotime($news['created_at']));
$updated_date = !empty($news['updated_at']) ? date('F j, Y h:i A', strtotime($news['updated_at'])) : 'Not updated';

// Get reading time
$word_count = str_word_count(strip_tags($news['content']));
$reading_time = ceil($word_count / 200);
$reading_time = max(1, $reading_time);

// Get article performance metrics
$engagement_rate = $unique_viewers > 0 ? round(($comment_count + $bookmark_count) / $unique_viewers * 100, 2) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($news['title']) ?> - Admin Panel</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --dark-green: #134E5E;
            --light-green: #71B280;
            --light-bg: #F0F7F1;
            --white: #ffffff;
            --text-dark: #134E5E;
            --text-light: #5D737E;
            --gradient-bg: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
            --gradient-light: linear-gradient(135deg, #71B280 0%, #9CCB86 100%);
            --sidebar-bg: #134E5E;
            --sidebar-text: #ffffff;
            --sidebar-hover: #0d3a47;
        }

        body {
            background-color: var(--light-bg);
            color: var(--text-dark);
            font-family: 'Inter', 'Segoe UI', sans-serif;
        }

        .gradient-text {
            background: var(--gradient-bg);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .gradient-bg {
            background: var(--gradient-bg);
        }

        .card-shadow {
            box-shadow: 0 10px 40px rgba(19, 78, 94, 0.1);
        }

        .hover-lift {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .hover-lift:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(19, 78, 94, 0.15);
        }

        /* Fixed Admin Navigation */
        .fixed-admin-nav {
            position: fixed;
            top: 0;
            left: 280px;
            right: 0;
            background: rgba(19, 78, 94, 0.95);
            backdrop-filter: blur(10px);
            z-index: 1000;
            border-bottom: 2px solid rgba(113, 178, 128, 0.3);
        }

        /* Status Badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .status-published {
            background-color: rgba(34, 197, 94, 0.1);
            color: #16a34a;
        }

        .status-draft {
            background-color: rgba(251, 191, 36, 0.1);
            color: #d97706;
        }

        .status-pending {
            background-color: rgba(59, 130, 246, 0.1);
            color: #2563eb;
        }

        .status-archived {
            background-color: rgba(107, 114, 128, 0.1);
            color: #4b5563;
        }

        /* Admin Sidebar with Green Theme */
        .admin-sidebar {
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            width: 280px;
            background: var(--sidebar-bg);
            color: var(--sidebar-text);
            overflow-y: auto;
            z-index: 1100;
        }

        .sidebar-logo {
            background: rgba(255, 255, 255, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            color: rgba(255, 255, 255, 0.9);
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .sidebar-nav a:hover {
            background: var(--sidebar-hover);
            color: white;
            border-left-color: var(--light-green);
        }

        .sidebar-nav a.active {
            background: var(--sidebar-hover);
            color: white;
            border-left-color: var(--light-green);
        }

        .sidebar-nav i {
            width: 20px;
            margin-right: 12px;
            font-size: 16px;
            text-align: center;
        }

        /* Main Content Area */
        .admin-content {
            margin-left: 280px;
            padding-top: 80px;
        }

        /* Statistics Cards */
        .stat-card {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(19, 78, 94, 0.15);
        }

        /* Action Buttons */
        .btn-primary {
            background: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 0.75rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(19, 78, 94, 0.2);
        }

        .btn-danger {
            background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 0.75rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(220, 38, 38, 0.2);
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--light-bg);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--light-green);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--dark-green);
        }

        /* Sidebar scrollbar */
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

        /* Selection color */
        ::selection {
            background: rgba(113, 178, 128, 0.3);
            color: var(--dark-green);
        }

        /* Toast notification */
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }

        .toast {
            animation: slideIn 0.3s ease-out;
        }

        .toast.hide {
            animation: slideOut 0.3s ease-out;
        }

        /* Article content styling */
        .article-content h2 {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark-green);
            margin: 2rem 0 1rem;
            border-left: 4px solid var(--light-green);
            padding-left: 1rem;
        }

        .article-content h3 {
            font-size: 1.4rem;
            font-weight: 600;
            color: var(--dark-green);
            margin: 1.5rem 0 0.75rem;
        }

        .article-content p {
            margin-bottom: 1.5rem;
            line-height: 1.8;
            color: #4a5568;
        }

        /* Confirmation Modal */
        .confirmation-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .confirmation-modal.active {
            opacity: 1;
            visibility: visible;
        }

        .confirmation-content {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            max-width: 400px;
            width: 90%;
            transform: translateY(-20px);
            transition: transform 0.3s ease;
        }

        .confirmation-modal.active .confirmation-content {
            transform: translateY(0);
        }

        /* Logout Warning */
        .logout-warning {
            border-left: 4px solid #f59e0b;
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
        }
    </style>
</head>
<body>
    <!-- Admin Sidebar -->
    <div class="admin-sidebar">
        <!-- Logo -->
        <div class="p-6 sidebar-logo">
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
        <nav class="py-4">
            <div class="sidebar-nav">
                <!-- Dashboard -->
                <a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                
                <!-- News Management -->
                <div class="px-6 py-2 text-xs font-semibold text-white/60 uppercase tracking-wider mt-4">
                    News Management
                </div>
                <a href="add-news.php" class="<?= basename($_SERVER['PHP_SELF']) == 'add-news.php' ? 'active' : '' ?>">
                    <i class="fas fa-plus-circle"></i>
                    <span>Add News</span>
                </a>
                <a href="manage-news.php" class="<?= basename($_SERVER['PHP_SELF']) == 'manage-news.php' ? 'active' : '' ?>">
                    <i class="fas fa-newspaper"></i>
                    <span>Manage News</span>
                </a>
                <a href="approve_news.php" class="<?= basename($_SERVER['PHP_SELF']) == 'approve_news.php' ? 'active' : '' ?>">
                    <i class="fas fa-check-circle"></i>
                    <span>Approve News</span>
                </a>
                
                <!-- Author Management -->
                <div class="px-6 py-2 text-xs font-semibold text-white/60 uppercase tracking-wider mt-4">
                    Author Management
                </div>
                <a href="manage-authors.php" class="<?= basename($_SERVER['PHP_SELF']) == 'manage-authors.php' ? 'active' : '' ?>">
                    <i class="fas fa-users"></i>
                    <span>Manage Authors</span>
                </a>
                <a href="approve_authors.php" class="<?= basename($_SERVER['PHP_SELF']) == 'approve_authors.php' ? 'active' : '' ?>">
                    <i class="fas fa-user-check"></i>
                    <span>Approve Authors</span>
                </a>
                <a href="author-details.php" class="<?= basename($_SERVER['PHP_SELF']) == 'author-details.php' ? 'active' : '' ?>">
                    <i class="fas fa-id-card"></i>
                    <span>Author Details</span>
                </a>
                
                <!-- User Management -->
                <div class="px-6 py-2 text-xs font-semibold text-white/60 uppercase tracking-wider mt-4">
                    User Management
                </div>
                <a href="manage-users.php" class="<?= basename($_SERVER['PHP_SELF']) == 'manage-users.php' ? 'active' : '' ?>">
                    <i class="fas fa-user-friends"></i>
                    <span>Manage Users</span>
                </a>
                <a href="user-details.php" class="<?= basename($_SERVER['PHP_SELF']) == 'user-details.php' ? 'active' : '' ?>">
                    <i class="fas fa-user-circle"></i>
                    <span>User Details</span>
                </a>
                
                <!-- Content Management -->
                <div class="px-6 py-2 text-xs font-semibold text-white/60 uppercase tracking-wider mt-4">
                    Content Management
                </div>
                <a href="manage-comments.php" class="<?= basename($_SERVER['PHP_SELF']) == 'manage-comments.php' ? 'active' : '' ?>">
                    <i class="fas fa-comments"></i>
                    <span>Manage Comments</span>
                </a>
                <a href="manage-bookmarks.php" class="<?= basename($_SERVER['PHP_SELF']) == 'manage-bookmarks.php' ? 'active' : '' ?>">
                    <i class="fas fa-bookmark"></i>
                    <span>Manage Bookmarks</span>
                </a>
                
                <!-- Analytics & Tools -->
                <div class="px-6 py-2 text-xs font-semibold text-white/60 uppercase tracking-wider mt-4">
                    Analytics & Tools
                </div>
                <a href="analytics.php" class="<?= basename($_SERVER['PHP_SELF']) == 'analytics.php' ? 'active' : '' ?>">
                    <i class="fas fa-chart-line"></i>
                    <span>Analytics</span>
                </a>
                <a href="get_admin_details.php" class="<?= basename($_SERVER['PHP_SELF']) == 'get_admin_details.php' ? 'active' : '' ?>">
                    <i class="fas fa-info-circle"></i>
                    <span>Admin Details</span>
                </a>
                <a href="get_author_details.php" class="<?= basename($_SERVER['PHP_SELF']) == 'get_author_details.php' ? 'active' : '' ?>">
                    <i class="fas fa-user-tie"></i>
                    <span>Author Details API</span>
                </a>
                <a href="get_article_content.php" class="<?= basename($_SERVER['PHP_SELF']) == 'get_article_content.php' ? 'active' : '' ?>">
                    <i class="fas fa-file-alt"></i>
                    <span>Article Content API</span>
                </a>
                <a href="error_check.php" class="<?= basename($_SERVER['PHP_SELF']) == 'error_check.php' ? 'active' : '' ?>">
                    <i class="fas fa-bug"></i>
                    <span>Error Check</span>
                </a>
            </div>

            <!-- Quick Stats -->
            <div class="mt-8 mx-4 p-4 bg-white/10 rounded-2xl backdrop-blur-sm">
                <h3 class="text-sm font-semibold mb-3 text-white">Quick Stats</h3>
                <div class="space-y-2">
                    <div class="flex justify-between items-center text-sm">
                        <span class="text-white/90">Total Views</span>
                        <span class="font-bold text-white"><?= number_format($views) ?></span>
                    </div>
                    <div class="flex justify-between items-center text-sm">
                        <span class="text-white/90">Engagement</span>
                        <span class="font-bold text-white"><?= $engagement_rate ?>%</span>
                    </div>
                    <div class="flex justify-between items-center text-sm">
                        <span class="text-white/90">Comments</span>
                        <span class="font-bold text-white"><?= number_format($comment_count) ?></span>
                    </div>
                </div>
            </div>

            <!-- Logout with Warning -->
            <div class="absolute bottom-0 left-0 right-0 p-4 border-t border-white/10">
                <a href="#" onclick="showLogoutConfirmation()" 
                   class="flex items-center space-x-3 px-4 py-3 text-red-300 hover:bg-red-500/10 rounded-xl transition-colors">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="admin-content">
        <!-- Top Navigation Bar -->
        <nav class="fixed-admin-nav">
            <div class="flex items-center justify-between px-8 py-4">
                <div class="flex items-center space-x-4">
                    <h2 class="text-xl font-bold text-white">Article Management</h2>
                    <div class="flex items-center space-x-2">
                        <span class="text-white/80">Status:</span>
                        <span class="status-badge status-<?= $news['status'] ?>">
                            <?= ucfirst($news['status']) ?>
                        </span>
                    </div>
                </div>
                
                <div class="flex items-center space-x-4">
                    <!-- Quick Actions -->
                    <div class="flex items-center space-x-3">
                        <a href="add-news.php?edit=<?= $news_id ?>" 
                           class="btn-primary flex items-center space-x-2">
                            <i class="fas fa-edit"></i>
                            <span>Edit Article</span>
                        </a>
                        
                        <button onclick="showDeleteConfirmation()" 
                                class="btn-danger flex items-center space-x-2">
                            <i class="fas fa-trash"></i>
                            <span>Delete</span>
                        </button>
                    </div>
                    
                    <!-- Admin Profile -->
                    <div class="flex items-center space-x-3">
                        <div class="text-right">
                            <div class="text-white font-medium"><?= $_SESSION['admin_name'] ?? 'Administrator' ?></div>
                            <div class="text-white/70 text-sm">Admin</div>
                        </div>
                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-white to-gray-200 flex items-center justify-center text-[#134E5E] font-bold">
                            <?= strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 1)) ?>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Toast Notification -->
        <?php if (isset($status_message)): ?>
            <div class="fixed top-20 right-8 z-50 toast">
                <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-r-lg shadow-lg">
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-check-circle text-green-500 text-xl"></i>
                        <div class="font-medium text-gray-800"><?= htmlspecialchars($status_message) ?></div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Logout Confirmation Modal -->
        <div id="logoutConfirmation" class="confirmation-modal">
            <div class="confirmation-content">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gradient-to-br from-yellow-100 to-yellow-200 flex items-center justify-center">
                        <i class="fas fa-exclamation-triangle text-2xl text-yellow-600"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Confirm Logout</h3>
                    <p class="text-gray-600">Are you sure you want to logout from the admin panel?</p>
                    <div class="mt-4 p-3 logout-warning rounded-lg">
                        <p class="text-sm text-gray-700">
                            <i class="fas fa-info-circle text-yellow-600 mr-1"></i>
                            You will need to login again to access the admin panel.
                        </p>
                    </div>
                </div>
                <div class="flex space-x-3">
                    <button onclick="hideLogoutConfirmation()" 
                            class="flex-1 px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <a href="logout.php" 
                       class="flex-1 px-4 py-2 bg-gradient-to-r from-red-600 to-red-700 text-white rounded-lg hover:shadow-lg transition-all text-center">
                        Logout
                    </a>
                </div>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div id="deleteConfirmation" class="confirmation-modal">
            <div class="confirmation-content">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gradient-to-br from-red-100 to-red-200 flex items-center justify-center">
                        <i class="fas fa-trash-alt text-2xl text-red-600"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Delete Article</h3>
                    <p class="text-gray-600">Are you sure you want to delete this article? This action cannot be undone.</p>
                    <div class="mt-4 p-3 bg-red-50 border border-red-200 rounded-lg">
                        <p class="text-sm text-red-700">
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            This will permanently delete the article and all associated data.
                        </p>
                    </div>
                </div>
                <div class="flex space-x-3">
                    <button onclick="hideDeleteConfirmation()" 
                            class="flex-1 px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <form method="POST" class="flex-1">
                        <button type="submit" name="delete_article" 
                                class="w-full px-4 py-2 bg-gradient-to-r from-red-600 to-red-700 text-white rounded-lg hover:shadow-lg transition-all">
                            Delete Permanently
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="p-8">
            <!-- Article Statistics -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="stat-card">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Views</p>
                            <h3 class="text-2xl font-bold text-gray-900 mt-1"><?= number_format($views) ?></h3>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-blue-100 to-blue-200 flex items-center justify-center">
                            <i class="fas fa-eye text-blue-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Unique Viewers</p>
                            <h3 class="text-2xl font-bold text-gray-900 mt-1"><?= number_format($unique_viewers) ?></h3>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-green-100 to-green-200 flex items-center justify-center">
                            <i class="fas fa-users text-green-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Comments</p>
                            <h3 class="text-2xl font-bold text-gray-900 mt-1"><?= number_format($comment_count) ?></h3>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-purple-100 to-purple-200 flex items-center justify-center">
                            <i class="fas fa-comment text-purple-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Bookmarks</p>
                            <h3 class="text-2xl font-bold text-gray-900 mt-1"><?= number_format($bookmark_count) ?></h3>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-yellow-100 to-yellow-200 flex items-center justify-center">
                            <i class="fas fa-bookmark text-yellow-600 text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Article Content -->
                <div class="lg:col-span-2">
                    <!-- Article Header -->
                    <div class="bg-white rounded-2xl p-8 card-shadow">
                        <!-- Status Update Form -->
                        <div class="mb-6 p-4 bg-gray-50 rounded-xl">
                            <form method="POST" class="flex items-center space-x-4">
                                <div class="flex-1">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Update Article Status</label>
                                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#71B280] focus:border-transparent">
                                        <option value="draft" <?= $news['status'] == 'draft' ? 'selected' : '' ?>>Draft</option>
                                        <option value="pending" <?= $news['status'] == 'pending' ? 'selected' : '' ?>>Pending Review</option>
                                        <option value="published" <?= $news['status'] == 'published' ? 'selected' : '' ?>>Published</option>
                                        <option value="archived" <?= $news['status'] == 'archived' ? 'selected' : '' ?>>Archived</option>
                                    </select>
                                </div>
                                <button type="submit" name="update_status" class="btn-primary mt-2">
                                    Update Status
                                </button>
                            </form>
                        </div>

                        <!-- Article Metadata -->
                        <div class="flex flex-wrap items-center justify-between mb-6">
                            <div class="flex items-center space-x-4">
                                <span class="px-4 py-2 bg-[#134E5E] text-white rounded-full text-sm font-semibold">
                                    <?= htmlspecialchars(strtoupper($news['category'])) ?>
                                </span>
                                <span class="text-gray-500 text-sm flex items-center">
                                    <i class="far fa-clock mr-1"></i> <?= $reading_time ?> min read
                                </span>
                            </div>
                            <div class="text-gray-500 text-sm">
                                <i class="far fa-calendar mr-1"></i> Published: <?= $news_date ?>
                            </div>
                        </div>

                        <!-- Title -->
                        <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-6">
                            <?= htmlspecialchars($news['title']) ?>
                        </h1>

                        <!-- Author Info -->
                        <div class="flex items-center justify-between mb-8 pb-6 border-b border-gray-100">
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 rounded-full bg-gradient-to-br from-[#71B280] to-[#9CCB86] flex items-center justify-center text-white font-bold text-lg">
                                    <?= strtoupper(substr($news['author_name'] ?? $news['author'] ?? 'N', 0, 1)) ?>
                                </div>
                                <div>
                                    <div class="font-semibold text-gray-800">
                                        <?= htmlspecialchars($news['author_name'] ?? $news['author'] ?? 'News Hub') ?>
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        <i class="fas fa-envelope mr-1"></i> <?= htmlspecialchars($news['author_email'] ?? 'N/A') ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Article Info -->
                            <div class="text-right">
                                <div class="text-sm text-gray-600">Article ID: <span class="font-mono">#<?= $news_id ?></span></div>
                                <div class="text-sm text-gray-600">Last Updated: <?= $updated_date ?></div>
                            </div>
                        </div>

                        <!-- Featured Image -->
                        <?php if (!empty($news['image'])): 
                            $image_path = $news['image'];
                            if (strpos($image_path, '/') !== 0) {
                                $image_path = '/' . $image_path;
                            }
                            $image_path = preg_replace('#/+#', '/', $image_path);
                        ?>
                            <div class="mb-8 rounded-xl overflow-hidden border border-gray-200">
                                <img src="<?= htmlspecialchars($image_path) ?>"
                                     alt="<?= htmlspecialchars($news['title']) ?>"
                                     class="w-full h-auto max-h-[500px] object-cover"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                <div class="w-full h-64 bg-gradient-to-br from-[#71B280] to-[#9CCB86] flex items-center justify-center text-white hidden">
                                    <div class="text-center">
                                        <i class="fas fa-image text-5xl mb-4 opacity-50"></i>
                                        <p class="text-lg font-medium">Featured Image</p>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Article Content -->
                        <div class="article-content prose prose-lg max-w-none">
                            <?= nl2br(htmlspecialchars($news['content'])) ?>
                        </div>

                        <!-- Article Tags -->
                        <div class="mt-8 pt-6 border-t border-gray-100">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Article Tags</h3>
                            <div class="flex flex-wrap gap-2">
                                <?php 
                                $tags = explode(',', $news['tags'] ?? $news['category']);
                                foreach ($tags as $tag):
                                    if (trim($tag)):
                                ?>
                                    <span class="px-3 py-1 bg-gray-100 text-gray-700 rounded-full text-sm">
                                        <?= htmlspecialchars(trim($tag)) ?>
                                    </span>
                                <?php 
                                    endif;
                                endforeach; 
                                ?>
                            </div>
                        </div>

                        <!-- Admin Actions -->
                        <div class="mt-8 pt-6 border-t border-gray-100">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Quick Actions</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <a href="add-news.php?edit=<?= $news_id ?>" 
                                   class="flex items-center justify-center space-x-2 px-4 py-3 bg-blue-50 text-blue-700 rounded-xl hover:bg-blue-100 transition-colors">
                                    <i class="fas fa-edit"></i>
                                    <span>Edit Article</span>
                                </a>
                                
                                <a href="#" onclick="window.print()" 
                                   class="flex items-center justify-center space-x-2 px-4 py-3 bg-gray-50 text-gray-700 rounded-xl hover:bg-gray-100 transition-colors">
                                    <i class="fas fa-print"></i>
                                    <span>Print Article</span>
                                </a>
                                
                                <a href="../view-news.php?id=<?= $news_id ?>" target="_blank"
                                   class="flex items-center justify-center space-x-2 px-4 py-3 bg-green-50 text-green-700 rounded-xl hover:bg-green-100 transition-colors">
                                    <i class="fas fa-external-link-alt"></i>
                                    <span>View Live</span>
                                </a>
                                
                                <button onclick="showDeleteConfirmation()" 
                                        class="flex items-center justify-center space-x-2 px-4 py-3 bg-red-50 text-red-700 rounded-xl hover:bg-red-100 transition-colors">
                                    <i class="fas fa-trash"></i>
                                    <span>Delete Article</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Comments Section -->
                    <div class="mt-8 bg-white rounded-2xl p-8 card-shadow">
                        <div class="flex items-center justify-between mb-6">
                            <h2 class="text-2xl font-bold text-gray-900">
                                Recent Comments 
                                <span class="text-[#71B280]">(<?= $comment_count ?>)</span>
                            </h2>
                            <a href="manage-comments.php?article=<?= $news_id ?>" 
                               class="text-[#71B280] hover:text-[#134E5E] transition-colors flex items-center">
                                <span>View All</span>
                                <i class="fas fa-arrow-right ml-2"></i>
                            </a>
                        </div>

                        <?php if ($recent_comments->num_rows > 0): ?>
                            <div class="space-y-4">
                                <?php while ($comment = $recent_comments->fetch_assoc()):
                                    $comment_date = date('M j, Y \a\t h:i A', strtotime($comment['created_at']));
                                    $initials = strtoupper(substr($comment['user_name'], 0, 2));
                                ?>
                                    <div class="p-4 bg-gray-50 rounded-xl border border-gray-200">
                                        <div class="flex space-x-4">
                                            <div class="flex-shrink-0">
                                                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-[#71B280] to-[#9CCB86] flex items-center justify-center text-white font-bold">
                                                    <?= $initials ?>
                                                </div>
                                            </div>
                                            
                                            <div class="flex-1">
                                                <div class="flex items-center justify-between mb-2">
                                                    <div>
                                                        <div class="font-semibold text-gray-800"><?= htmlspecialchars($comment['user_name']) ?></div>
                                                        <div class="text-sm text-gray-500">
                                                            <i class="far fa-clock mr-1"></i> <?= $comment_date ?>
                                                        </div>
                                                    </div>
                                                    <div class="flex space-x-2">
                                                        <button onclick="approveComment(<?= $comment['id'] ?>)" 
                                                                class="text-green-600 hover:text-green-700 transition-colors">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                        <button onclick="deleteComment(<?= $comment['id'] ?>)"
                                                                class="text-red-600 hover:text-red-700 transition-colors">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                                <p class="text-gray-700 leading-relaxed"><?= htmlspecialchars($comment['comment']) ?></p>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-12">
                                <i class="fas fa-comment-slash text-5xl text-gray-300 mb-4"></i>
                                <h3 class="text-xl font-semibold text-gray-600 mb-2">No Comments Yet</h3>
                                <p class="text-gray-500">This article hasn't received any comments yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="lg:col-span-1">
                    <!-- Article Statistics -->
                    <div class="bg-white rounded-2xl p-6 card-shadow sticky top-24">
                        <h3 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                            <i class="fas fa-chart-bar text-[#71B280] mr-2"></i>
                            Performance Metrics
                        </h3>
                        
                        <div class="space-y-6">
                            <!-- Engagement Rate -->
                            <div>
                                <div class="flex justify-between mb-2">
                                    <span class="text-sm font-medium text-gray-700">Engagement Rate</span>
                                    <span class="text-sm font-bold text-gray-900"><?= $engagement_rate ?>%</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-gradient-to-r from-[#71B280] to-[#9CCB86] h-2 rounded-full" 
                                         style="width: <?= min($engagement_rate, 100) ?>%"></div>
                                </div>
                            </div>
                            
                            <!-- Views vs Comments -->
                            <div>
                                <div class="flex justify-between mb-2">
                                    <span class="text-sm font-medium text-gray-700">Views per Comment</span>
                                    <span class="text-sm font-bold text-gray-900">
                                        <?= $comment_count > 0 ? round($views / $comment_count, 1) : 'N/A' ?>
                                    </span>
                                </div>
                                <div class="text-xs text-gray-500">Lower is better</div>
                            </div>
                            
                            <!-- Bookmark Ratio -->
                            <div>
                                <div class="flex justify-between mb-2">
                                    <span class="text-sm font-medium text-gray-700">Bookmark Ratio</span>
                                    <span class="text-sm font-bold text-gray-900">
                                        <?= $views > 0 ? round($bookmark_count / $views * 100, 1) : 0 ?>%
                                    </span>
                                </div>
                                <div class="text-xs text-gray-500">% of viewers who bookmarked</div>
                            </div>
                        </div>
                    </div>

                    <!-- Author Information -->
                    <div class="mt-8 bg-white rounded-2xl p-6 card-shadow">
                        <h3 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                            <i class="fas fa-user-edit text-[#71B280] mr-2"></i>
                            Author Details
                        </h3>
                        
                        <div class="space-y-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 rounded-full bg-gradient-to-br from-[#71B280] to-[#9CCB86] flex items-center justify-center text-white font-bold">
                                    <?= strtoupper(substr($news['author_name'] ?? $news['author'] ?? 'N', 0, 1)) ?>
                                </div>
                                <div>
                                    <div class="font-semibold text-gray-800"><?= htmlspecialchars($news['author_name'] ?? $news['author'] ?? 'Unknown Author') ?></div>
                                    <div class="text-sm text-gray-500">Author ID: <?= $news['author_id'] ?? 'N/A' ?></div>
                                </div>
                            </div>
                            
                            <div class="space-y-2">
                                <div class="flex items-center text-sm text-gray-600">
                                    <i class="fas fa-envelope mr-2 w-5"></i>
                                    <span><?= htmlspecialchars($news['author_email'] ?? 'No email') ?></span>
                                </div>
                                
                                <div class="flex items-center text-sm text-gray-600">
                                    <i class="fas fa-newspaper mr-2 w-5"></i>
                                    <span><?= rand(5, 50) ?> articles published</span>
                                </div>
                            </div>
                            
                            <a href="author-details.php?id=<?= $news['author_id'] ?? '' ?>" 
                               class="block text-center mt-4 px-4 py-2 bg-gray-100 text-gray-700 rounded-xl hover:bg-gray-200 transition-colors">
                                View Author Profile
                            </a>
                        </div>
                    </div>

                    <!-- Article Timeline -->
                    <div class="mt-8 bg-white rounded-2xl p-6 card-shadow">
                        <h3 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                            <i class="fas fa-history text-[#71B280] mr-2"></i>
                            Article Timeline
                        </h3>
                        
                        <div class="space-y-4">
                            <div class="flex items-start">
                                <div class="flex-shrink-0 w-8 h-8 rounded-full bg-green-100 flex items-center justify-center">
                                    <i class="fas fa-plus text-green-600 text-sm"></i>
                                </div>
                                <div class="ml-4">
                                    <div class="font-medium text-gray-900">Article Created</div>
                                    <div class="text-sm text-gray-500"><?= $news_date ?> at <?= $news_time ?></div>
                                </div>
                            </div>
                            
                            <?php if (!empty($news['updated_at'])): ?>
                                <div class="flex items-start">
                                    <div class="flex-shrink-0 w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center">
                                        <i class="fas fa-edit text-blue-600 text-sm"></i>
                                    </div>
                                    <div class="ml-4">
                                        <div class="font-medium text-gray-900">Last Updated</div>
                                        <div class="text-sm text-gray-500"><?= $updated_date ?></div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="flex items-start">
                                <div class="flex-shrink-0 w-8 h-8 rounded-full bg-purple-100 flex items-center justify-center">
                                    <i class="fas fa-eye text-purple-600 text-sm"></i>
                                </div>
                                <div class="ml-4">
                                    <div class="font-medium text-gray-900">Views Milestone</div>
                                    <div class="text-sm text-gray-500"><?= number_format($views) ?> total views</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Shareable Links -->
                    <div class="mt-8 bg-gradient-to-br from-[#134E5E] to-[#71B280] rounded-2xl p-6 card-shadow text-white">
                        <h3 class="text-xl font-bold mb-4">Shareable Links</h3>
                        
                        <div class="space-y-3">
                            <div>
                                <label class="block text-sm font-medium mb-1 text-white/90">Article URL</label>
                                <div class="flex">
                                    <input type="text" 
                                           value="<?= htmlspecialchars("https://" . $_SERVER['HTTP_HOST'] . "/view-news.php?id=" . $news_id) ?>"
                                           class="flex-1 px-3 py-2 bg-white/10 border border-white/20 rounded-l-lg text-sm text-white"
                                           readonly>
                                    <button onclick="copyToClipboard(this.previousElementSibling.value)"
                                            class="px-3 py-2 bg-white/20 hover:bg-white/30 rounded-r-lg transition-colors">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium mb-1 text-white/90">Admin URL</label>
                                <div class="flex">
                                    <input type="text" 
                                           value="<?= htmlspecialchars("https://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>"
                                           class="flex-1 px-3 py-2 bg-white/10 border border-white/20 rounded-l-lg text-sm text-white"
                                           readonly>
                                    <button onclick="copyToClipboard(this.previousElementSibling.value)"
                                            class="px-3 py-2 bg-white/20 hover:bg-white/30 rounded-r-lg transition-colors">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <footer class="mt-12 pt-8 border-t border-gray-200">
                <div class="bg-gradient-to-r from-[#134E5E] to-[#71B280] rounded-2xl p-8 text-white">
                    <div class="flex flex-col md:flex-row justify-between items-center">
                        <div>
                            <h3 class="text-xl font-bold mb-2">News Hub Admin</h3>
                            <p class="text-white/80">Professional content management system</p>
                        </div>
                        
                        <div class="mt-4 md:mt-0">
                            <div class="flex items-center space-x-4">
                                <span class="text-white/70">Version 2.0</span>
                                <span class="text-white/70">•</span>
                                <span class="text-white/70">© <?= date('Y') ?> All rights reserved</span>
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <script>
        // Toast notification functions
        function showToast(message, type = 'success') {
            // Remove existing toast
            const existingToast = document.querySelector('.toast');
            if (existingToast) {
                existingToast.remove();
            }
            
            // Create new toast
            const toast = document.createElement('div');
            toast.className = 'fixed top-20 right-8 z-50 toast';
            
            let icon = 'fa-check-circle';
            let bgColor = 'bg-green-50';
            let borderColor = 'border-green-500';
            let textColor = 'text-green-500';
            
            if (type === 'error') {
                icon = 'fa-exclamation-circle';
                bgColor = 'bg-red-50';
                borderColor = 'border-red-500';
                textColor = 'text-red-500';
            } else if (type === 'warning') {
                icon = 'fa-exclamation-triangle';
                bgColor = 'bg-yellow-50';
                borderColor = 'border-yellow-500';
                textColor = 'text-yellow-500';
            }
            
            toast.innerHTML = `
                <div class="${bgColor} border-l-4 ${borderColor} p-4 rounded-r-lg shadow-lg">
                    <div class="flex items-center space-x-3">
                        <i class="fas ${icon} ${textColor} text-xl"></i>
                        <div class="font-medium text-gray-800">${message}</div>
                    </div>
                </div>
            `;
            
            document.body.appendChild(toast);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                toast.classList.add('hide');
                setTimeout(() => {
                    toast.remove();
                }, 300);
            }, 5000);
        }

        // Copy to clipboard
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                showToast('Copied to clipboard!', 'success');
            }).catch(err => {
                showToast('Failed to copy', 'error');
            });
        }

        // Comment management functions
        async function approveComment(commentId) {
            if (confirm('Approve this comment?')) {
                try {
                    const response = await fetch(`manage-comments.php?approve=${commentId}`);
                    if (response.ok) {
                        showToast('Comment approved!', 'success');
                        setTimeout(() => location.reload(), 1000);
                    }
                } catch (error) {
                    showToast('Error approving comment', 'error');
                }
            }
        }

        async function deleteComment(commentId) {
            if (confirm('Delete this comment?')) {
                try {
                    const response = await fetch(`manage-comments.php?delete=${commentId}`);
                    if (response.ok) {
                        showToast('Comment deleted!', 'success');
                        setTimeout(() => location.reload(), 1000);
                    }
                } catch (error) {
                    showToast('Error deleting comment', 'error');
                }
            }
        }

        // Modal functions
        function showLogoutConfirmation() {
            document.getElementById('logoutConfirmation').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function hideLogoutConfirmation() {
            document.getElementById('logoutConfirmation').classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        function showDeleteConfirmation() {
            document.getElementById('deleteConfirmation').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function hideDeleteConfirmation() {
            document.getElementById('deleteConfirmation').classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        // Close modal when clicking outside
        document.addEventListener('click', function(e) {
            const logoutModal = document.getElementById('logoutConfirmation');
            const deleteModal = document.getElementById('deleteConfirmation');
            
            if (logoutModal.classList.contains('active') && e.target === logoutModal) {
                hideLogoutConfirmation();
            }
            
            if (deleteModal.classList.contains('active') && e.target === deleteModal) {
                hideDeleteConfirmation();
            }
        });

        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                hideLogoutConfirmation();
                hideDeleteConfirmation();
            }
        });

        // Auto-hide toast on page load if exists
        document.addEventListener('DOMContentLoaded', function() {
            const autoToast = document.querySelector('.toast');
            if (autoToast) {
                setTimeout(() => {
                    autoToast.classList.add('hide');
                    setTimeout(() => autoToast.remove(), 300);
                }, 5000);
            }
        });

        // Print article
        function printArticle() {
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                <head>
                    <title>Print Article - <?= htmlspecialchars($news['title']) ?></title>
                    <style>
                        body { font-family: Arial, sans-serif; padding: 20px; }
                        h1 { color: #134E5E; border-bottom: 2px solid #71B280; padding-bottom: 10px; }
                        .meta { color: #666; margin-bottom: 20px; }
                        .content { line-height: 1.6; }
                    </style>
                </head>
                <body>
                    <h1><?= htmlspecialchars($news['title']) ?></h1>
                    <div class="meta">
                        <strong>Category:</strong> <?= htmlspecialchars($news['category']) ?> | 
                        <strong>Author:</strong> <?= htmlspecialchars($news['author_name'] ?? $news['author'] ?? 'Unknown') ?> | 
                        <strong>Published:</strong> <?= $news_date ?>
                    </div>
                    <div class="content"><?= nl2br(htmlspecialchars($news['content'])) ?></div>
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.print();
        }

        <?php if (isset($status_message)): ?>
            // Show status update toast
            setTimeout(() => {
                showToast("<?= htmlspecialchars($status_message) ?>", 'success');
            }, 500);
        <?php endif; ?>
    </script>
</body>
</html>