<?php
session_start();
require 'config.php';

if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? 0;

// Check what columns exist in news table
$table_check = $conn->query("SHOW COLUMNS FROM news");
$news_columns = [];
while($col = $table_check->fetch_assoc()) {
    $news_columns[] = $col['Field'];
}

$has_approved_at = in_array('approved_at', $news_columns);
$has_status = in_array('status', $news_columns);

// Handle approval/rejection
if($action && $id) {
    if($action == 'approve') {
        if($has_approved_at && $has_status) {
            // Modern way with status and approved_at
            $stmt = $conn->prepare("UPDATE news SET status = 'published', approved_at = NOW(), approved_by = ? WHERE id = ?");
            $stmt->bind_param("ii", $_SESSION['admin_id'], $id);
        } else {
            // Old way with just approved_at
            $stmt = $conn->prepare("UPDATE news SET approved_at = NOW() WHERE id = ?");
            $stmt->bind_param("i", $id);
        }
        
        if($stmt->execute()) {
            // Get article info for notification
            $article_info = $conn->query("SELECT author_id, title FROM news WHERE id = $id")->fetch_assoc();
            
            
            $_SESSION['message'] = "Article approved successfully!";
            header("Location: approve_news.php");
            exit;
        }
    } elseif($action == 'reject') {
        if($has_status) {
            // Update status to rejected instead of deleting
            $stmt = $conn->prepare("UPDATE news SET status = 'rejected', rejected_at = NOW() WHERE id = ?");
            $stmt->bind_param("i", $id);
        } else {
            // Delete if no status column
            $stmt = $conn->prepare("DELETE FROM news WHERE id = ?");
            $stmt->bind_param("i", $id);
        }
        
        if($stmt->execute()) {
            // Get article info before delete
            $article_info = $conn->query("SELECT author_id, title FROM news WHERE id = $id")->fetch_assoc();
            
            // Notify author
            if(isset($article_info['author_id'])) {
                $conn->query("
                    INSERT INTO author_notifications (author_id, title, message, created_at) 
                    VALUES (" . $article_info['author_id'] . ", 'Article Rejected', 
                    'Your article \"" . addslashes($article_info['title']) . "\" has been rejected. Please review our guidelines.', NOW())
                ");
            }
            
            $_SESSION['message'] = "Article rejected successfully!";
            header("Location: approve_news.php");
            exit;
        }
    }
}

// Build query based on available columns
if($has_approved_at && $has_status) {
    // Modern: Articles that are pending or draft and not approved
    $where_clause = "WHERE (n.status = 'pending' OR n.status = 'draft') AND n.approved_at IS NULL";
} elseif($has_approved_at) {
    // Has approved_at but no status
    $where_clause = "WHERE n.approved_at IS NULL";
} elseif($has_status) {
    // Has status but no approved_at
    $where_clause = "WHERE n.status = 'pending'";
} else {
    // Basic table - all articles need approval
    $where_clause = "";
}

// Get pending articles
$pending_articles = $conn->query("
    SELECT n.*, a.name as author_name, a.email as author_email 
    FROM news n 
    LEFT JOIN authors a ON n.author_id = a.id 
    $where_clause
    ORDER BY n.created_at DESC
");

// Get counts
$approved_count = 0;
$pending_count = 0;

if($has_approved_at && $has_status) {
    $approved_count = $conn->query("SELECT COUNT(*) as count FROM news WHERE status = 'published' AND approved_at IS NOT NULL")->fetch_assoc()['count'];
    $pending_count = $conn->query("SELECT COUNT(*) as count FROM news WHERE (status = 'pending' OR status = 'draft') AND approved_at IS NULL")->fetch_assoc()['count'];
} elseif($has_approved_at) {
    $approved_count = $conn->query("SELECT COUNT(*) as count FROM news WHERE approved_at IS NOT NULL")->fetch_assoc()['count'];
    $pending_count = $conn->query("SELECT COUNT(*) as count FROM news WHERE approved_at IS NULL")->fetch_assoc()['count'];
} elseif($has_status) {
    $approved_count = $conn->query("SELECT COUNT(*) as count FROM news WHERE status = 'published'")->fetch_assoc()['count'];
    $pending_count = $conn->query("SELECT COUNT(*) as count FROM news WHERE status = 'pending'")->fetch_assoc()['count'];
} else {
    // Basic table - assume all are pending
    $total_count = $conn->query("SELECT COUNT(*) as count FROM news")->fetch_assoc()['count'];
    $pending_count = $total_count;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approve News - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Forest Green Theme */
        :root {
            --dark-green: #134E5E;
            --light-green: #71B280;
            --light-bg: #F0F7F1;
            --white: #ffffff;
            --text-dark: #134E5E;
            --text-light: #5D737E;
            --gradient-bg: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
            --gradient-light: linear-gradient(135deg, #71B280 0%, #9CCB86 100%);
            --border-color: #c8e6c9;
            --card-bg: #ffffff;
            --sidebar-bg: #134E5E;
            --sidebar-hover: #1A5D6E;
            --sidebar-text: #ffffff;
            --sidebar-icon: #71B280;
            --danger: #dc3545;
            --warning: #ffc107;
            --success: #28a745;
            --info: #17a2b8;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--light-bg);
            color: var(--text-dark);
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: var(--sidebar-bg);
            color: var(--sidebar-text);
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            overflow-y: auto;
            box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
            z-index: 1000;
        }

        .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            background: var(--gradient-bg);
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
        }

        .sidebar-nav {
            padding: 20px 0;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 15px 25px;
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
            border-left-color: var(--light-green);
            padding-left: 30px;
        }

        .sidebar-nav a.active {
            background: rgba(113, 178, 128, 0.2);
            border-left-color: var(--light-green);
            font-weight: 500;
            color: var(--light-green);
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

        .stat-item:last-child {
            margin-bottom: 0;
            border-bottom: none;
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
            margin-left: 280px;
            padding: 20px;
            width: calc(100% - 280px);
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding: 20px;
            background: var(--card-bg);
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border-color);
        }

        .header-left h1 {
            font-size: 24px;
            color: var(--text-dark);
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header-left p {
            color: var(--text-light);
            font-size: 14px;
        }

        .header-right {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .btn {
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
            border: none;
            font-size: 14px;
        }

        .btn-back {
            background: var(--gradient-bg);
            color: white;
        }

        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(19, 78, 94, 0.3);
        }

        .btn-admin-badge {
            background: var(--success);
            color: white;
            padding: 6px 12px;
            font-size: 12px;
            border-radius: 20px;
        }

        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border: 1px solid var(--border-color);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
        }

        .stat-card.pending::before {
            background: var(--warning);
        }

        .stat-card.approved::before {
            background: var(--success);
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            font-size: 20px;
            color: white;
        }

        .stat-card.pending .stat-icon {
            background: var(--warning);
        }

        .stat-card.approved .stat-icon {
            background: var(--success);
        }

        .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--text-light);
            font-size: 14px;
        }

        /* Message Alerts */
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid transparent;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from { transform: translateY(-10px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
        }

        .alert i {
            font-size: 16px;
        }

        /* Table Card */
        .table-card {
            background: var(--card-bg);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border-color);
            margin-bottom: 25px;
        }

        .table-header {
            background: var(--gradient-bg);
            color: white;
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-header h3 {
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .badge-count {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 14px;
        }

        /* Table */
        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        thead {
            background: var(--light-bg);
        }

        th {
            padding: 15px;
            text-align: left;
            color: var(--text-dark);
            font-weight: 600;
            border-bottom: 2px solid var(--border-color);
            font-size: 14px;
        }

        td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-dark);
            font-size: 14px;
            vertical-align: middle;
        }

        tbody tr:hover {
            background: rgba(113, 178, 128, 0.05);
        }

        /* Status Badges */
        .status-badge {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-new {
            background: #dc3545;
            color: white;
        }

        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }

        .badge-draft {
            background: #d1ecf1;
            color: #0c5460;
        }

        .badge-published {
            background: #d4edda;
            color: #155724;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 6px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            min-width: 60px;
            justify-content: center;
        }

        .btn-view {
            background: var(--info);
            color: white;
        }

        .btn-view:hover {
            background: #138496;
            transform: translateY(-2px);
            box-shadow: 0 3px 8px rgba(23, 162, 184, 0.2);
        }

        .btn-approve {
            background: var(--success);
            color: white;
        }

        .btn-approve:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 3px 8px rgba(40, 167, 69, 0.2);
        }

        .btn-reject {
            background: var(--danger);
            color: white;
        }

        .btn-reject:hover {
            background: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 3px 8px rgba(220, 53, 69, 0.2);
        }

        /* No Data */
        .no-data {
            text-align: center;
            padding: 60px 40px;
            color: var(--text-light);
        }

        .no-data i {
            font-size: 48px;
            margin-bottom: 20px;
            color: var(--border-color);
            opacity: 0.5;
        }

        .no-data p:first-of-type {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--text-dark);
        }

        .no-data p:last-of-type {
            font-size: 14px;
            max-width: 400px;
            margin: 0 auto;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
                width: 280px;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 15px;
            }
            
            .mobile-menu-btn {
                display: flex;
                position: fixed;
                top: 15px;
                left: 15px;
                z-index: 1001;
                background: var(--gradient-bg);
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
            
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
                padding: 15px;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
                gap: 5px;
            }
            
            .btn-action {
                width: 100%;
            }
        }

        /* Article Preview */
        .article-preview {
            max-height: 400px;
            overflow-y: auto;
            padding: 15px;
            background: var(--light-bg);
            border-radius: 8px;
            border: 1px solid var(--border-color);
        }

        .article-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--border-color);
        }

        .article-content {
            line-height: 1.6;
            font-size: 14px;
        }

        .article-meta {
            display: flex;
            gap: 15px;
            font-size: 12px;
            color: var(--text-light);
            margin-top: 15px;
            padding-top: 10px;
            border-top: 1px solid var(--border-color);
        }

        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            border-radius: 12px;
            width: 90%;
            max-width: 800px;
            max-height: 90vh;
            overflow: hidden;
        }

        .modal-header {
            background: var(--gradient-bg);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .modal-body {
            padding: 20px;
            overflow-y: auto;
            max-height: calc(90vh - 140px);
        }

        .modal-close {
            background: none;
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
            padding: 5px;
        }
    </style>
</head>
<body>

<!-- Mobile Menu Button -->
<button class="mobile-menu-btn" onclick="toggleSidebar()" style="display: none;">
    <i class="fas fa-bars"></i>
</button>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h2><i class="fas fa-leaf"></i> News Admin</h2>
        <p>Approve Articles</p>
    </div>
    
    <nav class="sidebar-nav">
        <a href="dashboard.php">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
        
        <a href="approve_news.php" class="active">
            <i class="fas fa-check-circle"></i>
            <span>Approve News</span>
        </a>
        
        <a href="manage-news.php">
            <i class="fas fa-newspaper"></i>
            <span>Manage News</span>
        </a>
        
        <a href="manage-authors.php">
            <i class="fas fa-users"></i>
            <span>Authors</span>
        </a>
        
        <?php if(file_exists('manage-comments.php')): ?>
        <a href="manage-comments.php">
            <i class="fas fa-comments"></i>
            <span>Comments</span>
        </a>
        <?php endif; ?>
        
        <a href="logout.php" style="margin-top: 20px; color: #ff6b6b;">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </nav>
    
    <div class="sidebar-stats">
        <div class="stat-item">
            <span>Pending:</span>
            <span style="color: var(--warning); font-weight: bold;"><?= $pending_count ?></span>
        </div>
        <div class="stat-item">
            <span>Approved:</span>
            <span style="color: var(--success); font-weight: bold;"><?= $approved_count ?></span>
        </div>
    </div>
    
    <div class="sidebar-footer">
        <p>© 2026 News Admin</p>
    </div>
</div>

<!-- Main Content -->
<div class="main-content">
    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <h1><i class="fas fa-check-circle"></i> Approve News Articles</h1>
            <p>Review and approve pending articles</p>
        </div>
        <div class="header-right">
            <span class="btn-admin-badge">
                <i class="fas fa-user-shield"></i> Admin
            </span>
            <a href="dashboard.php" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Messages -->
    <?php if(isset($_SESSION['message'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?= htmlspecialchars($_SESSION['message']); unset($_SESSION['message']); ?>
        </div>
    <?php endif; ?>
    
    <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-container">
        <div class="stat-card pending">
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-number"><?= $pending_count ?></div>
            <div class="stat-label">Pending Review</div>
            <p class="stat-desc" style="font-size: 12px; color: var(--text-light); margin-top: 5px;">
                Articles awaiting approval
            </p>
        </div>
        
        <div class="stat-card approved">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-number"><?= $approved_count ?></div>
            <div class="stat-label">Approved Articles</div>
            <p class="stat-desc" style="font-size: 12px; color: var(--text-light); margin-top: 5px;">
                Total approved articles
            </p>
        </div>
    </div>

    <!-- Pending Articles Table -->
    <div class="table-card">
        <div class="table-header">
            <h3><i class="fas fa-list"></i> Pending Articles</h3>
            <span class="badge-count"><?= $pending_count ?> pending</span>
        </div>
        
        <div class="table-container">
            <?php if($pending_articles && $pending_articles->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($article = $pending_articles->fetch_assoc()): 
                            $created_time = strtotime($article['created_at']);
                            $time_diff = time() - $created_time;
                            $is_new = ($time_diff < 24 * 3600); // New if less than 24 hours
                        ?>
                        <tr>
                            <td>#<?= $article['id'] ?></td>
                            <td>
                                <div style="font-weight: 600; color: var(--text-dark);">
                                    <?= htmlspecialchars($article['title']) ?>
                                    <?php if($is_new): ?>
                                    <span class="badge-new" style="margin-left: 5px;">NEW</span>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size: 12px; color: var(--text-light); margin-top: 3px;">
                                    <?= htmlspecialchars(substr(strip_tags($article['content']), 0, 80)) ?>...
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 500;"><?= htmlspecialchars($article['author_name'] ?? 'Unknown') ?></div>
                                <div style="font-size: 12px; color: var(--text-light);">
                                    <?= $article['author_email'] ?? 'N/A' ?>
                                </div>
                            </td>
                            <td>
                                <span style="background: var(--light-bg); padding: 4px 10px; border-radius: 15px; font-size: 12px;">
                                    <?= htmlspecialchars($article['category']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if(isset($article['status'])): ?>
                                    <?php if($article['status'] == 'pending'): ?>
                                        <span class="status-badge badge-pending">Pending</span>
                                    <?php elseif($article['status'] == 'draft'): ?>
                                        <span class="status-badge badge-draft">Draft</span>
                                    <?php else: ?>
                                        <span style="font-size: 12px;"><?= htmlspecialchars($article['status']) ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="status-badge badge-pending">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="color: var(--text-dark); font-weight: 500;">
                                    <?= date('M d, Y', strtotime($article['created_at'])) ?>
                                </div>
                                <div style="font-size: 12px; color: var(--text-light);">
                                    <?= date('h:i A', strtotime($article['created_at'])) ?>
                                </div>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button type="button" class="btn-action btn-view" onclick="viewArticle(<?= $article['id'] ?>, '<?= htmlspecialchars(addslashes($article['title'])) ?>')">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                    <a href="approve_news.php?action=approve&id=<?= $article['id'] ?>" 
                                       class="btn-action btn-approve"
                                       onclick="return confirm('Approve and publish this article?')">
                                        <i class="fas fa-check"></i> Approve
                                    </a>
                                    <a href="approve_news.php?action=reject&id=<?= $article['id'] ?>" 
                                       class="btn-action btn-reject"
                                       onclick="return confirm('Are you sure you want to reject this article?')">
                                        <i class="fas fa-times"></i> Reject
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-check-circle"></i>
                    <p>No pending articles!</p>
                    <p>All articles have been approved.</p>
                    <a href="manage-news.php" class="btn btn-back" style="margin-top: 15px; text-decoration: none;">
                        <i class="fas fa-list"></i> View All News
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Article Preview Modal -->
<div class="modal-overlay" id="articleModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-newspaper"></i> Article Preview</h3>
            <button class="modal-close" onclick="closeModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body" id="articleContent">
            <!-- Content will be loaded here -->
        </div>
    </div>
</div>

<script>
// Article preview function
function viewArticle(id, title) {
    // Show loading
    document.getElementById('articleContent').innerHTML = `
        <div style="text-align: center; padding: 40px;">
            <i class="fas fa-spinner fa-spin fa-2x" style="color: var(--light-green);"></i>
            <p style="color: var(--text-light); margin-top: 10px;">Loading article...</p>
        </div>
    `;
    
    // Show modal
    document.getElementById('articleModal').style.display = 'flex';
    
    // Fetch article content
    fetch(`get_article_content.php?id=${id}`)
        .then(response => {
            if(!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.text();
        })
        .then(data => {
            document.getElementById('articleContent').innerHTML = `
                <div class="article-preview">
                    <div class="article-title">${title}</div>
                    <div class="article-content">${data}</div>
                    <div class="article-meta">
                        <span><i class="fas fa-calendar"></i> ID: #${id}</span>
                        <span><i class="fas fa-clock"></i> Loading time: ${new Date().toLocaleTimeString()}</span>
                    </div>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <a href="approve_news.php?action=approve&id=${id}" 
                       class="btn-action btn-approve" style="flex: 1; text-align: center;"
                       onclick="return confirm('Approve this article?')">
                        <i class="fas fa-check"></i> Approve Now
                    </a>
                    <button class="btn-action btn-reject" style="flex: 1;" onclick="closeModal()">
                        <i class="fas fa-times"></i> Close
                    </button>
                </div>
            `;
        })
        .catch(error => {
            document.getElementById('articleContent').innerHTML = `
                <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin: 15px 0;">
                    <i class="fas fa-exclamation-circle"></i>
                    <strong>Error loading article</strong>
                    <p style="margin-top: 5px;">${error.message}</p>
                </div>
                <p>You can view the article directly:</p>
                <a href="../view-news.php?id=${id}" target="_blank" class="btn-action btn-view" style="width: 100%;">
                    <i class="fas fa-external-link-alt"></i> View Full Article
                </a>
            `;
        });
}

// Close modal
function closeModal() {
    document.getElementById('articleModal').style.display = 'none';
}

// Close modal on outside click
document.getElementById('articleModal').addEventListener('click', function(e) {
    if(e.target === this) {
        closeModal();
    }
});

// Mobile sidebar toggle
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('active');
}

// Show mobile menu button on small screens
function checkScreenSize() {
    const mobileBtn = document.querySelector('.mobile-menu-btn');
    if (window.innerWidth <= 768) {
        mobileBtn.style.display = 'flex';
    } else {
        mobileBtn.style.display = 'none';
        document.getElementById('sidebar').classList.remove('active');
    }
}

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // ESC to close modal
    if(e.key === 'Escape') {
        closeModal();
    }
});

// Auto-refresh every 60 seconds if there are pending articles
<?php if($pending_count > 0): ?>
setTimeout(function() {
    location.reload();
}, 60000);
<?php endif; ?>

window.addEventListener('resize', checkScreenSize);
window.addEventListener('load', checkScreenSize);

// Create a simple get_article_content.php if it doesn't exist
// This is a fallback if the file doesn't exist
if(!window.articleContentLoaded) {
    window.articleContentLoaded = true;
    
    // Create a simple endpoint if get_article_content.php doesn't work
    window.getArticleContent = function(id) {
        return new Promise((resolve) => {
            // Try to fetch from server
            fetch(`get_article_content.php?id=${id}`)
                .then(response => {
                    if(response.ok) return response.text();
                    throw new Error('File not found');
                })
                .then(data => resolve(data))
                .catch(() => {
                    // Fallback: Show basic info
                    resolve(`
                        <p><strong>Article ID:</strong> ${id}</p>
                        <p><em>Full article preview requires the get_article_content.php file to be created.</em></p>
                        <p>To create the file, add this to get_article_content.php:</p>
                        <pre style="background: var(--light-bg); padding: 10px; border-radius: 5px; font-size: 12px;">
&lt;?php
require 'config.php';
$id = $_GET['id'] ?? 0;
$article = $conn->query("SELECT content FROM news WHERE id = $id")->fetch_assoc();
echo htmlspecialchars($article['content'] ?? 'Article not found');
?&gt;</pre>
                    `);
                });
        });
    };
}
</script>

<!-- Create get_article_content.php file content (for reference) -->
<script>
// Save this content to get_article_content.php
const getArticleContentFile = `<?php
session_start();
require 'config.php';

// Check if user is admin
if(!isset($_SESSION['admin'])) {
    die('Access denied');
}

$id = $_GET['id'] ?? 0;
$id = intval($id);

if($id > 0) {
    $stmt = $conn->prepare("SELECT content FROM news WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if($result->num_rows > 0) {
        $article = $result->fetch_assoc();
        echo nl2br(htmlspecialchars($article['content']));
    } else {
        echo "Article not found or has been deleted.";
    }
} else {
    echo "Invalid article ID.";
}
?>`;

// Function to create the file if needed
function createArticleContentFile() {
    // This is just for reference - you need to create the file manually
    console.log('Create get_article_content.php with the following content:');
    console.log(getArticleContentFile);
}
</script>

</body>
</html>