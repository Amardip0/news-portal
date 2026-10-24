<?php
session_start();
require 'config.php';

// Check if user is admin
if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$author_id = $_GET['id'] ?? 0;
$author = $conn->query("SELECT * FROM authors WHERE id = $author_id")->fetch_assoc();

if(!$author) {
    die("Author not found!");
}
// Get author statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_news,
        SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published_news,
        SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_news,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_news,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_news,
        SUM(view_count) as total_views
        -- Removed: AVG(rating) as avg_rating,
        -- Removed: SUM(like_count) as total_likes,
        -- Removed: SUM(comment_count) as total_comments
    FROM news 
    WHERE author_id = $author_id
";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Initialize missing stats with 0
$stats['avg_rating'] = 0;
$stats['total_likes'] = 0;
$stats['total_comments'] = 0;

// Get comments count separately
$comments_count_query = "SELECT COUNT(*) as count FROM comments WHERE news_id IN (SELECT id FROM news WHERE author_id = $author_id)";
$comments_result = $conn->query($comments_count_query);
$comments_data = $comments_result->fetch_assoc();
$stats['total_comments'] = $comments_data['count'] ?? 0;
// Get recent articles
$recent_articles = $conn->query("
    SELECT * FROM news 
    WHERE author_id = $author_id 
    ORDER BY created_at DESC 
    LIMIT 10
");

// Get articles by status
$articles_by_status = $conn->query("
    SELECT status, COUNT(*) as count 
    FROM news 
    WHERE author_id = $author_id 
    GROUP BY status
");

// Get popular articles
$popular_articles = $conn->query("
    SELECT * FROM news 
    WHERE author_id = $author_id 
    ORDER BY view_count DESC 
    LIMIT 5
");

// Get categories distribution
$categories = $conn->query("
    SELECT category, COUNT(*) as count 
    FROM news 
    WHERE author_id = $author_id 
    GROUP BY category 
    ORDER BY count DESC
");

// Calculate account age
$created_at = new DateTime($author['created_at']);
$now = new DateTime();
$account_age = $created_at->diff($now);

// Check if author is currently active
$last_article = $conn->query("
    SELECT MAX(created_at) as last_activity 
    FROM news 
    WHERE author_id = $author_id
")->fetch_assoc();

$is_active = false;
if(!empty($last_article['last_activity'])) {
    $last_activity = new DateTime($last_article['last_activity']);
    $diff = $now->diff($last_activity);
    $is_active = ($diff->days < 30); // Active if posted in last 30 days
}

// Get admin info for sidebar
$admin_id = $_SESSION['admin_id'] ?? 0;
$admin_email = $_SESSION['admin_email'] ?? '';
$admin_role = $_SESSION['admin_role'] ?? 'admin';

// Get total authors for sidebar stats
$total_authors = $conn->query("SELECT COUNT(*) as count FROM authors")->fetch_assoc()['count'];
$active_authors = $conn->query("SELECT COUNT(*) as count FROM authors WHERE author_status = 'active'")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Author Details - <?= htmlspecialchars($author['name']) ?> | Forest Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Forest Green Theme */
        :root {
            --forest-dark: #0a2f3a;
            --forest-primary: #134E5E;
            --forest-secondary: #2E8B57;
            --forest-accent: #11998e;
            --forest-light: #71B280;
            --forest-lighter: #9CCB86;
            --forest-lightest: #F0F7F1;
            --forest-white: #ffffff;
            --forest-text: #134E5E;
            --forest-text-light: #5D737E;
            --forest-border: #c8e6c9;
            --forest-gradient: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
            --forest-gradient-light: linear-gradient(135deg, #71B280 0%, #9CCB86 100%);
            --sidebar-bg: #134E5E;
            --sidebar-hover: #1A5D6E;
            --sidebar-text: #ffffff;
            --sidebar-icon: #71B280;
            --danger: #dc3545;
            --warning: #ffc107;
            --success: #28a745;
            --info: #17a2b8;
            --gold: #ffd700;
            --purple: #9c27b0;
            --cyan: #17a2b8;
            --pink: #e83e8c;
            --indigo: #6610f2;
            --teal: #20c997;
            --orange: #fd7e14;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--forest-lightest);
            color: var(--forest-text);
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: var(--sidebar-bg);
            color: var(--sidebar-text);
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            overflow-y: auto;
            box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            transition: all 0.3s ease;
        }

        .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            background: var(--forest-gradient);
        }

        .sidebar-header h2 {
            font-size: 22px;
            margin-bottom: 5px;
            color: white;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-header p {
            font-size: 12px;
            opacity: 0.9;
            color: var(--forest-lighter);
        }

        .sidebar-nav {
            padding: 20px 0;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 14px 25px;
            color: var(--sidebar-text);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
            font-size: 15px;
            margin: 2px 0;
        }

        .sidebar-nav a i {
            margin-right: 15px;
            width: 20px;
            text-align: center;
            color: var(--sidebar-icon);
            font-size: 16px;
        }

        .sidebar-nav a:hover {
            background: var(--sidebar-hover);
            border-left-color: var(--forest-light);
            padding-left: 30px;
        }

        .sidebar-nav a.active {
            background: rgba(113, 178, 128, 0.2);
            border-left-color: var(--forest-light);
            font-weight: 500;
            color: var(--forest-light);
        }

        .sidebar-stats {
            padding: 20px;
            background: rgba(0, 0, 0, 0.15);
            margin: 20px;
            border-radius: 12px;
            font-size: 13px;
        }

        .stat-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
            font-size: 12px;
            opacity: 0.7;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 25px;
            width: calc(100% - 260px);
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding: 20px;
            background: var(--forest-white);
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--forest-border);
        }

        .header-left h1 {
            font-size: 24px;
            color: var(--forest-text);
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header-left p {
            color: var(--forest-text-light);
            font-size: 14px;
        }

        /* Buttons */
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            border: none;
            font-size: 14px;
        }

        .btn-primary {
            background: var(--forest-gradient);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(19, 78, 94, 0.3);
        }

        .btn-secondary {
            background: var(--forest-light);
            color: white;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-warning {
            background: var(--warning);
            color: #856404;
        }

        .btn-info {
            background: var(--info);
            color: white;
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 13px;
        }

        /* Author Profile */
        .author-profile {
            background: var(--forest-white);
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--forest-border);
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
        }

        .author-avatar {
            width: 140px;
            height: 140px;
            border-radius: 50%;
            background: var(--forest-gradient-light);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 60px;
            font-weight: bold;
            border: 4px solid var(--forest-light);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .profile-info h2 {
            font-size: 32px;
            color: var(--forest-text);
            margin-bottom: 10px;
        }

        .profile-info .author-email {
            color: var(--forest-text-light);
            font-size: 18px;
            margin-bottom: 15px;
        }

        .author-status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 15px;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #e2e3e5;
            color: #383d41;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        /* Badges */
        .badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
        }

        .badge-primary {
            background: var(--forest-primary);
            color: white;
        }

        /* Author Stats */
        .author-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: var(--forest-white);
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--forest-border);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
        }

        .stat-card:nth-child(1)::before { background: var(--forest-primary); }
        .stat-card:nth-child(2)::before { background: var(--success); }
        .stat-card:nth-child(3)::before { background: var(--warning); }
        .stat-card:nth-child(4)::before { background: var(--info); }
        .stat-card:nth-child(5)::before { background: var(--danger); }
        .stat-card:nth-child(6)::before { background: var(--purple); }

        .stat-card .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 20px;
            color: white;
            background: var(--forest-primary);
        }

        .stat-card .stat-number {
            font-size: 28px;
            font-weight: 700;
            color: var(--forest-text);
            margin-bottom: 5px;
        }

        .stat-card .stat-label {
            color: var(--forest-text-light);
            font-size: 14px;
            font-weight: 500;
        }

        /* Author Details */
        .author-details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .detail-card {
            background: var(--forest-white);
            border-radius: 10px;
            padding: 20px;
            border: 1px solid var(--forest-border);
        }

        .detail-card h3 {
            font-size: 16px;
            color: var(--forest-text);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--forest-light);
        }

        .detail-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid var(--forest-border);
        }

        .detail-item:last-child {
            border-bottom: none;
        }

        .detail-label {
            color: var(--forest-text-light);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .detail-value {
            color: var(--forest-text);
            font-weight: 600;
        }

        /* Activity Sections */
        .activity-section {
            background: var(--forest-white);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--forest-border);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--forest-light);
        }

        .section-header h3 {
            font-size: 18px;
            color: var(--forest-text);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Tables */
        .table-container {
            overflow-x: auto;
            border-radius: 8px;
            border: 1px solid var(--forest-border);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        th {
            background: var(--forest-lightest);
            padding: 14px 16px;
            text-align: left;
            color: var(--forest-text);
            font-weight: 600;
            border-bottom: 2px solid var(--forest-border);
            font-size: 14px;
        }

        td {
            padding: 12px 16px;
            border-bottom: 1px solid var(--forest-border);
            color: var(--forest-text);
            font-size: 14px;
            vertical-align: middle;
        }

        tbody tr:hover {
            background: rgba(113, 178, 128, 0.05);
        }

        /* Article Status Badges */
        .article-status {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
        }

        .published {
            background: #d4edda;
            color: #155724;
        }

        .draft {
            background: #fff3cd;
            color: #856404;
        }

        .pending {
            background: #cce5ff;
            color: #004085;
        }

        .rejected {
            background: #f8d7da;
            color: #721c24;
        }

        /* Categories Distribution */
        .categories-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .category-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 12px;
            background: var(--forest-lightest);
            border-radius: 6px;
            border: 1px solid var(--forest-border);
        }

        .category-name {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .category-count {
            background: var(--forest-primary);
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--forest-text-light);
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            color: var(--forest-border);
            opacity: 0.5;
        }

        /* Mobile Menu */
        .mobile-menu-btn {
            display: none;
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1001;
            background: var(--forest-gradient);
            color: white;
            border: none;
            width: 45px;
            height: 45px;
            border-radius: 8px;
            font-size: 18px;
            cursor: pointer;
            align-items: center;
            justify-content: center;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
        }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            .mobile-menu-btn {
                display: flex;
            }
            
            .author-profile {
                grid-template-columns: 1fr;
            }
            
            .author-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .author-stats {
                grid-template-columns: 1fr;
            }
            
            .author-details-grid {
                grid-template-columns: 1fr;
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .main-content {
                padding: 15px;
            }
        }

        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--forest-lightest);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--forest-light);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--forest-secondary);
        }

        /* Progress Bar */
        .progress-bar {
            height: 8px;
            background: var(--forest-lightest);
            border-radius: 4px;
            overflow: hidden;
            margin-top: 5px;
        }

        .progress-fill {
            height: 100%;
            background: var(--forest-primary);
            border-radius: 4px;
            transition: width 0.3s ease;
        }

        /* Rating Stars */
        .rating-stars {
            color: var(--warning);
            font-size: 14px;
        }

        .rating-number {
            font-weight: 600;
            color: var(--forest-text);
            margin-left: 5px;
        }
    </style>
</head>
<body>
    <!-- Mobile Menu Button -->
    <button class="mobile-menu-btn" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-leaf"></i> Forest Admin</h2>
            <p>Author Details Management</p>
        </div>
        
        <nav class="sidebar-nav">
            <a href="dashboard.php">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            
            <a href="manage-authors.php">
                <i class="fas fa-users"></i>
                <span>Manage Authors</span>
            </a>
            
            <a href="#" class="active">
                <i class="fas fa-user-edit"></i>
                <span>Author Details</span>
            </a>
            
            <a href="manage-news.php">
                <i class="fas fa-newspaper"></i>
                <span>Manage News</span>
            </a>
            
            <a href="logout.php" style="margin-top: 20px; color: #ff6b6b;">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </nav>
        
        <div class="sidebar-stats">
            <div class="stat-item">
                <span>Total Authors:</span>
                <span style="color: var(--forest-light); font-weight: bold;"><?= $total_authors ?></span>
            </div>
            <div class="stat-item">
                <span>Active Authors:</span>
                <span style="color: var(--success); font-weight: bold;"><?= $active_authors ?></span>
            </div>
            <div class="stat-item">
                <span>Viewing Author:</span>
                <span style="color: var(--forest-light); font-weight: bold;">#<?= $author['id'] ?></span>
            </div>
        </div>
        
        <div class="sidebar-footer">
            <p>© 2026 Forest Green Admin</p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="header">
            <div class="header-left">
                <h1><i class="fas fa-user-edit"></i> Author Details</h1>
                <p>Viewing detailed information and statistics for <?= htmlspecialchars($author['name']) ?></p>
            </div>
            <div class="header-right">
                <a href="manage-authors.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Authors
                </a>
                <a href="edit-author.php?id=<?= $author['id'] ?>" class="btn btn-primary">
                    <i class="fas fa-edit"></i> Edit Author
                </a>
            </div>
        </div>

        <!-- Author Profile -->
        <div class="author-profile">
            <div>
                <div class="author-avatar">
                    <?= strtoupper(substr($author['name'], 0, 1)) ?>
                </div>
            </div>
            
            <div>
                <div class="profile-info">
                    <h2><?= htmlspecialchars($author['name']) ?></h2>
                    <p class="author-email"><?= htmlspecialchars($author['email']) ?></p>
                    
                    <div class="author-status <?= $author['author_status'] ?>">
                        <i class="fas fa-circle" style="font-size: 8px;"></i>
                        <?= ucfirst($author['author_status']) ?> Author
                        <?= $is_active ? '(Active)' : '(Inactive)' ?>
                    </div>
                    
                    <?php if(!empty($author['expertise'])): ?>
                        <span class="badge badge-primary">
                            <i class="fas fa-star"></i> <?= htmlspecialchars($author['expertise']) ?>
                        </span>
                    <?php endif; ?>
                </div>
                
                <div style="margin-top: 20px;">
                    <?php if(!empty($author['author_bio'])): ?>
                        <p style="color: var(--forest-text); line-height: 1.6; font-style: italic;">
                            "<?= htmlspecialchars($author['author_bio']) ?>"
                        </p>
                    <?php else: ?>
                        <p style="color: var(--forest-text-light); font-style: italic;">
                            No bio provided
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Author Statistics -->
        <div class="author-stats">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-newspaper"></i>
                </div>
                <div class="stat-number"><?= $stats['total_news'] ?? 0 ?></div>
                <div class="stat-label">Total Articles</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--success);">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-number"><?= $stats['published_news'] ?? 0 ?></div>
                <div class="stat-label">Published</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--warning);">
                    <i class="fas fa-pencil-alt"></i>
                </div>
                <div class="stat-number"><?= $stats['draft_news'] ?? 0 ?></div>
                <div class="stat-label">Drafts</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--info);">
                    <i class="fas fa-eye"></i>
                </div>
                <div class="stat-number"><?= number_format($stats['total_views'] ?? 0) ?></div>
                <div class="stat-label">Total Views</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--purple);">
                    <i class="fas fa-comments"></i>
                </div>
                <div class="stat-number"><?= $stats['total_comments'] ?? 0 ?></div>
                <div class="stat-label">Comments</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--teal);">
                    <i class="fas fa-heart"></i>
                </div>
                <div class="stat-number"><?= $stats['total_likes'] ?? 0 ?></div>
                <div class="stat-label">Likes</div>
            </div>
        </div>

        <!-- Author Details -->
        <div class="author-details-grid">
            <div class="detail-card">
                <h3><i class="fas fa-id-card"></i> Account Information</h3>
                <div class="detail-item">
                    <span class="detail-label">
                        <i class="fas fa-hashtag"></i> Author ID
                    </span>
                    <span class="detail-value">#<?= $author['id'] ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">
                        <i class="fas fa-calendar-plus"></i> Account Created
                    </span>
                    <span class="detail-value"><?= date('M d, Y', strtotime($author['created_at'])) ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">
                        <i class="fas fa-history"></i> Account Age
                    </span>
                    <span class="detail-value">
                        <?= $account_age->y > 0 ? $account_age->y . ' years, ' : '' ?>
                        <?= $account_age->m > 0 ? $account_age->m . ' months' : 'Less than a month' ?>
                    </span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">
                        <i class="fas fa-sync-alt"></i> Last Updated
                    </span>
                    <span class="detail-value"><?= date('M d, Y H:i', strtotime($author['updated_at'])) ?></span>
                </div>
            </div>
            
            <div class="detail-card">
                <h3><i class="fas fa-chart-line"></i> Performance Metrics</h3>
                <?php if($stats['total_news'] > 0): ?>
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-star"></i> Average Rating
                        </span>
                        <span class="detail-value">
                            <span class="rating-stars">
                                <?php 
                                $avg_rating = $stats['avg_rating'] ?? 0;
                                $full_stars = floor($avg_rating);
                                $half_star = ($avg_rating - $full_stars) >= 0.5;
                                $empty_stars = 5 - $full_stars - ($half_star ? 1 : 0);
                                
                                for($i = 0; $i < $full_stars; $i++) echo '<i class="fas fa-star"></i>';
                                if($half_star) echo '<i class="fas fa-star-half-alt"></i>';
                                for($i = 0; $i < $empty_stars; $i++) echo '<i class="far fa-star"></i>';
                                ?>
                            </span>
                            <span class="rating-number"><?= number_format($avg_rating, 1) ?>/5</span>
                        </span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-eye"></i> Average Views per Article
                        </span>
                        <span class="detail-value">
                            <?= $stats['total_news'] > 0 ? number_format(($stats['total_views'] ?? 0) / $stats['total_news']) : 0 ?>
                        </span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-check-circle"></i> Publication Rate
                        </span>
                        <span class="detail-value">
                            <?= $stats['total_news'] > 0 ? round(($stats['published_news'] / $stats['total_news']) * 100) : 0 ?>%
                        </span>
                    </div>
                <?php else: ?>
                    <div class="empty-state" style="padding: 20px;">
                        <i class="fas fa-chart-bar"></i>
                        <p>No performance data available</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="detail-card">
                <h3><i class="fas fa-address-book"></i> Contact Information</h3>
                <div class="detail-item">
                    <span class="detail-label">
                        <i class="fas fa-envelope"></i> Email Address
                    </span>
                    <span class="detail-value"><?= htmlspecialchars($author['email']) ?></span>
                </div>
                <?php if(!empty($author['phone'])): ?>
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-phone"></i> Phone Number
                        </span>
                        <span class="detail-value"><?= htmlspecialchars($author['phone']) ?></span>
                    </div>
                <?php endif; ?>
                <?php if(!empty($author['expertise'])): ?>
                    <div class="detail-item">
                        <span class="detail-label">
                            <i class="fas fa-star"></i> Expertise Area
                        </span>
                        <span class="detail-value"><?= htmlspecialchars($author['expertise']) ?></span>
                    </div>
                <?php endif; ?>
                <div class="detail-item">
                    <span class="detail-label">
                        <i class="fas fa-clock"></i> Last Activity
                    </span>
                    <span class="detail-value">
                        <?= !empty($last_article['last_activity']) ? 
                            date('M d, Y', strtotime($last_article['last_activity'])) : 
                            'No activity yet' ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Recent Articles -->
        <div class="activity-section">
            <div class="section-header">
                <h3><i class="fas fa-newspaper"></i> Recent Articles (<?= $stats['total_news'] ?? 0 ?> total)</h3>
                <a href="author-articles.php?id=<?= $author['id'] ?>" class="btn btn-sm btn-info">
                    <i class="fas fa-list"></i> View All
                </a>
            </div>
            
            <?php if($recent_articles->num_rows > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Article Title</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Views</th>
                                <th>Published Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($article = $recent_articles->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div style="font-weight: 600; color: var(--forest-text);">
                                        <?= htmlspecialchars($article['title']) ?>
                                    </div>
                                </td>
                                <td>
                                    <span style="background: var(--forest-lightest); padding: 4px 10px; border-radius: 12px; font-size: 12px; border: 1px solid var(--forest-border);">
                                        <?= htmlspecialchars($article['category']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="article-status <?= $article['status'] ?>">
                                        <?= ucfirst($article['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 5px;">
                                        <i class="fas fa-eye" style="color: var(--info);"></i>
                                        <?= number_format($article['view_count']) ?>
                                    </div>
                                </td>
                                <td><?= date('M d, Y', strtotime($article['created_at'])) ?></td>
                                <td>
                                    <a href="manage-news.php?id=<?= $article['id'] ?>" 
                                       class="btn btn-sm" 
                                       style="background: var(--forest-light); color: white; padding: 4px 8px;">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-newspaper fa-2x"></i>
                    <p>No articles published yet</p>
                    <a href="add-news.php?author_id=<?= $author['id'] ?>" class="btn btn-sm btn-primary" style="margin-top: 10px;">
                        <i class="fas fa-plus"></i> Add First Article
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Articles by Status & Categories -->
        <div class="author-details-grid">
            <!-- Articles by Status -->
            <div class="detail-card">
                <h3><i class="fas fa-chart-pie"></i> Articles by Status</h3>
                <?php if($articles_by_status->num_rows > 0): 
                    $total_articles = $stats['total_news'] ?? 1;
                ?>
                    <div class="categories-list">
                        <?php while($status_row = $articles_by_status->fetch_assoc()): 
                            $percentage = ($status_row['count'] / $total_articles) * 100;
                            $status_color = [
                                'published' => 'var(--success)',
                                'draft' => 'var(--warning)',
                                'pending' => 'var(--info)',
                                'rejected' => 'var(--danger)'
                            ][$status_row['status']] ?? 'var(--forest-light)';
                        ?>
                            <div class="category-item">
                                <div class="category-name">
                                    <span class="article-status <?= $status_row['status'] ?>">
                                        <?= ucfirst($status_row['status']) ?>
                                    </span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <span style="font-weight: 600;"><?= $status_row['count'] ?></span>
                                    <div style="width: 60px;">
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?= $percentage ?>%; background: <?= $status_color ?>;"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state" style="padding: 20px;">
                        <i class="fas fa-chart-pie"></i>
                        <p>No articles yet</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Categories Distribution -->
            <div class="detail-card">
                <h3><i class="fas fa-tags"></i> Categories Distribution</h3>
                <?php if($categories->num_rows > 0): 
                    $max_count = 0;
                    $category_data = [];
                    while($cat = $categories->fetch_assoc()) {
                        $category_data[] = $cat;
                        if($cat['count'] > $max_count) $max_count = $cat['count'];
                    }
                    $categories->data_seek(0);
                ?>
                    <div class="categories-list">
                        <?php foreach($category_data as $cat): 
                            $percentage = ($cat['count'] / $max_count) * 100;
                        ?>
                            <div class="category-item">
                                <div class="category-name">
                                    <i class="fas fa-tag" style="color: var(--forest-light);"></i>
                                    <?= htmlspecialchars($cat['category']) ?>
                                </div>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <span class="category-count"><?= $cat['count'] ?></span>
                                    <div style="width: 80px;">
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?= $percentage ?>%;"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state" style="padding: 20px;">
                        <i class="fas fa-tags"></i>
                        <p>No categories yet</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Popular Articles -->
        <div class="activity-section">
            <div class="section-header">
                <h3><i class="fas fa-fire"></i> Most Popular Articles</h3>
            </div>
            
            <?php if($popular_articles->num_rows > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Article Title</th>
                                <th>Views</th>
                                <th>Likes</th>
                                <th>Comments</th>
                                <th>Rating</th>
                                <th>Published</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $rank = 1; while($article = $popular_articles->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <span style="display: inline-block; width: 24px; height: 24px; background: <?= 
                                        $rank <= 3 ? 'var(--warning)' : 'var(--forest-lightest)'; 
                                    ?>; color: <?= 
                                        $rank <= 3 ? '#856404' : 'var(--forest-text)'; 
                                    ?>; border-radius: 50%; text-align: center; line-height: 24px; font-weight: 600;">
                                        <?= $rank ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: var(--forest-text);">
                                        <?= htmlspecialchars($article['title']) ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 5px;">
                                        <i class="fas fa-eye" style="color: var(--info);"></i>
                                        <?= number_format($article['view_count']) ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 5px;">
                                        <i class="fas fa-heart" style="color: var(--pink);"></i>
                                        
                                    </div>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 5px;">
                                        <i class="fas fa-comment" style="color: var(--purple);"></i>
                                       
                                    </div>
                                </td>
                                <td>
                                    <span class="rating-stars">
                                        <?php 
                                        $rating = $article['rating'] ?? 0;
                                        $full_stars = floor($rating);
                                        $half_star = ($rating - $full_stars) >= 0.5;
                                        $empty_stars = 5 - $full_stars - ($half_star ? 1 : 0);
                                        
                                        for($i = 0; $i < $full_stars; $i++) echo '<i class="fas fa-star"></i>';
                                        if($half_star) echo '<i class="fas fa-star-half-alt"></i>';
                                        for($i = 0; $i < $empty_stars; $i++) echo '<i class="far fa-star"></i>';
                                        ?>
                                    </span>
                                </td>
                                <td><?= date('M d, Y', strtotime($article['created_at'])) ?></td>
                            </tr>
                            <?php $rank++; endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-fire fa-2x"></i>
                    <p>No popular articles yet</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Mobile sidebar toggle
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('active');
        }

        // Auto-hide sidebar on mobile when clicking outside
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const mobileBtn = document.querySelector('.mobile-menu-btn');
            
            if(window.innerWidth <= 992 && sidebar.classList.contains('active') && 
               !sidebar.contains(event.target) && !mobileBtn.contains(event.target)) {
                sidebar.classList.remove('active');
            }
        });

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Add animation to stat cards
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
                card.style.animation = 'fadeInUp 0.5s ease forwards';
            });

            // Add CSS animation
            const style = document.createElement('style');
            style.textContent = `
                @keyframes fadeInUp {
                    from {
                        opacity: 0;
                        transform: translateY(20px);
                    }
                    to {
                        opacity: 1;
                        transform: translateY(0);
                    }
                }
            `;
            document.head.appendChild(style);
        });
    </script>
</body>
</html>