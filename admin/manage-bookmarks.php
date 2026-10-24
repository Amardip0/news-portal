<?php
session_start();
require 'config.php';
if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// Delete bookmark
if(isset($_GET['delete_bookmark'])) {
    $id = (int)$_GET['delete_bookmark'];
    $stmt = $conn->prepare("DELETE FROM bookmarks WHERE id=?");
    $stmt->bind_param("i", $id);
    if($stmt->execute()) {
        $_SESSION['message'] = "Bookmark deleted successfully!";
    } else {
        $_SESSION['error'] = "Error deleting bookmark: " . $conn->error;
    }
    header("Location: manage-bookmarks.php");
    exit;
}

// Bulk delete bookmarks
if(isset($_POST['bulk_delete'])) {
    $bookmark_ids = $_POST['bookmark_ids'] ?? [];
    if(!empty($bookmark_ids)) {
        $ids = implode(',', array_map('intval', $bookmark_ids));
        $conn->query("DELETE FROM bookmarks WHERE id IN ($ids)");
        $_SESSION['message'] = count($bookmark_ids) . " bookmark(s) deleted successfully!";
        header("Location: manage-bookmarks.php");
        exit;
    }
}

// Fetch bookmarks with search filter
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';

$where_clause = "WHERE 1=1";
$params = [];
$types = "";

if($search) {
    $where_clause .= " AND (n.title LIKE ? OR u.name LIKE ? OR u.email LIKE ?)";
    $like = "%$search%";
    $params = array_fill(0, 3, $like);
    $types = "sss";
}

if($category_filter) {
    $where_clause .= " AND n.category = ?";
    $params[] = $category_filter;
    $types .= "s";
}

$query = "
    SELECT b.id, u.name AS user_name, u.email AS user_email, n.title AS news_title, 
           n.category AS news_category, b.created_at
    FROM bookmarks b
    JOIN users u ON b.user_id=u.id
    JOIN news n ON b.news_id=n.id
    $where_clause
    ORDER BY b.created_at DESC
";

if(!empty($params)) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $bookmarks_res = $stmt->get_result();
} else {
    $bookmarks_res = $conn->query($query);
}

// Fetch statistics
$total_bookmarks = $conn->query("SELECT COUNT(*) as total FROM bookmarks")->fetch_assoc()['total'];
$today_bookmarks = $conn->query("SELECT COUNT(*) as total FROM bookmarks WHERE DATE(created_at)=CURDATE()")->fetch_assoc()['total'];
$total_users_bookmarked = $conn->query("SELECT COUNT(DISTINCT user_id) as total FROM bookmarks")->fetch_assoc()['total'];

// Get most bookmarked category
$most_bookmarked_category = $conn->query("
    SELECT n.category, COUNT(*) as count 
    FROM bookmarks b 
    JOIN news n ON b.news_id = n.id 
    GROUP BY n.category 
    ORDER BY count DESC 
    LIMIT 1
")->fetch_assoc();

// Get categories for filter
$categories_res = $conn->query("
    SELECT DISTINCT n.category 
    FROM bookmarks b 
    JOIN news n ON b.news_id = n.id 
    ORDER BY n.category
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookmarks - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Forest Green Theme */
        :root {
            --dark-green: #134E5E;
            --medium-green: #2E8B57;
            --light-green: #71B280;
            --lighter-green: #9CCB86;
            --lightest-green: #F0F7F1;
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
            --gray: #6c757d;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--lightest-green);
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
            padding: 10px 20px;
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

        .btn-primary {
            background: var(--gradient-bg);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(19, 78, 94, 0.3);
        }

        .btn-danger {
            background: var(--danger);
            color: white;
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

        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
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

        .stat-card.total::before {
            background: var(--gradient-light);
        }

        .stat-card.today::before {
            background: var(--success);
        }

        .stat-card.users::before {
            background: var(--info);
        }

        .stat-card.category::before {
            background: var(--warning);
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

        .stat-card.total .stat-icon {
            background: var(--gradient-bg);
        }

        .stat-card.today .stat-icon {
            background: var(--success);
        }

        .stat-card.users .stat-icon {
            background: var(--info);
        }

        .stat-card.category .stat-icon {
            background: var(--warning);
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

        /* Action Bar */
        .action-bar {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .bulk-actions {
            display: flex;
            gap: 10px;
            align-items: center;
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

        /* Table */
        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        thead {
            background: var(--lightest-green);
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

        /* User Avatar */
        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--gradient-light);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
        }

        /* Category Badge */
        .category-badge {
            background: var(--lightest-green);
            color: var(--text-dark);
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            border: 1px solid var(--border-color);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .btn-action {
            padding: 5px 10px;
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
            border: none;
            cursor: pointer;
        }

        .btn-delete {
            background: var(--danger);
            color: white;
        }

        .btn-delete:hover {
            background: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 3px 8px rgba(220, 53, 69, 0.2);
        }

        /* Form Controls */
        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: var(--card-bg);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--light-green);
            box-shadow: 0 0 0 2px rgba(113, 178, 128, 0.2);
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
            
            .action-bar {
                flex-direction: column;
                align-items: stretch;
            }
            
            .bulk-actions {
                flex-direction: column;
            }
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
        <p>Bookmarks Management</p>
    </div>
    
    <nav class="sidebar-nav">
        <a href="dashboard.php">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
        
        <a href="manage-news.php">
            <i class="fas fa-newspaper"></i>
            <span>Manage News</span>
        </a>
        
        <a href="manage-authors.php">
            <i class="fas fa-users"></i>
            <span>Manage Authors</span>
        </a>
        
        <a href="approve_authors.php">
            <i class="fas fa-user-check"></i>
            <span>Approve Authors</span>
        </a>
        
        <a href="manage-comments.php">
            <i class="fas fa-comments"></i>
            <span>Manage Comments</span>
        </a>
        
        <a href="manage-bookmarks.php" class="active">
            <i class="fas fa-bookmark"></i>
            <span>Manage Bookmarks</span>
        </a>
        
        <a href="manage-categories.php">
            <i class="fas fa-tags"></i>
            <span>Categories</span>
        </a>
        
        <a href="logout.php" style="margin-top: 20px; color: #ff6b6b;">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </nav>
    
    <div class="sidebar-stats">
        <div class="stat-item">
            <span>Total Bookmarks:</span>
            <span style="color: var(--light-green); font-weight: bold;"><?= $total_bookmarks ?></span>
        </div>
        <div class="stat-item">
            <span>Today's:</span>
            <span style="color: var(--success); font-weight: bold;"><?= $today_bookmarks ?></span>
        </div>
        <div class="stat-item">
            <span>Active Users:</span>
            <span style="color: var(--info); font-weight: bold;"><?= $total_users_bookmarked ?></span>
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
            <h1><i class="fas fa-bookmark"></i> Manage Bookmarks</h1>
            <p>Monitor and manage all user bookmarks</p>
        </div>
        <div class="header-right">
            <a href="dashboard.php" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Messages -->
    <?php if(isset($_SESSION['message'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?= $_SESSION['message']; unset($_SESSION['message']); ?>
        </div>
    <?php endif; ?>
    
    <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?= $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-container">
        <div class="stat-card total">
            <div class="stat-icon">
                <i class="fas fa-bookmark"></i>
            </div>
            <div class="stat-number"><?= $total_bookmarks ?></div>
            <div class="stat-label">Total Bookmarks</div>
            <div style="font-size: 12px; color: var(--text-light); margin-top: 5px;">
                All saved bookmarks
            </div>
        </div>
        
        <div class="stat-card today">
            <div class="stat-icon">
                <i class="fas fa-calendar-day"></i>
            </div>
            <div class="stat-number"><?= $today_bookmarks ?></div>
            <div class="stat-label">Today's Bookmarks</div>
            <div style="font-size: 12px; color: var(--text-light); margin-top: 5px;">
                Added today
            </div>
        </div>
        
        <div class="stat-card users">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-number"><?= $total_users_bookmarked ?></div>
            <div class="stat-label">Active Users</div>
            <div style="font-size: 12px; color: var(--text-light); margin-top: 5px;">
                Users who saved bookmarks
            </div>
        </div>
        
        <div class="stat-card category">
            <div class="stat-icon">
                <i class="fas fa-tag"></i>
            </div>
            <div class="stat-number">
                <?= htmlspecialchars($most_bookmarked_category['category'] ?? 'N/A') ?>
            </div>
            <div class="stat-label">Top Category</div>
            <div style="font-size: 12px; color: var(--text-light); margin-top: 5px;">
                Most bookmarked: <?= $most_bookmarked_category['count'] ?? 0 ?> times
            </div>
        </div>
    </div>

    <!-- Action Bar -->
    <div class="action-bar">
        <form method="GET" style="display: flex; gap: 10px; align-items: center; flex: 1;">
            <div style="position: relative; flex: 1;">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                       class="form-control" placeholder="Search bookmarks...">
                <button type="submit" class="btn-action" style="position: absolute; right: 5px; top: 5px; background: var(--dark-green);">
                    <i class="fas fa-search"></i>
                </button>
            </div>
            
            <select name="category" class="form-control" style="width: auto;">
                <option value="">All Categories</option>
                <?php while($cat = $categories_res->fetch_assoc()): ?>
                    <option value="<?= htmlspecialchars($cat['category']) ?>" 
                        <?= ($category_filter == $cat['category']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['category']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
            
            <?php if($search || $category_filter): ?>
                <a href="manage-bookmarks.php" class="btn-action" style="background: var(--gray); color: white;">
                    <i class="fas fa-times"></i> Clear
                </a>
            <?php endif; ?>
        </form>
        
        <div class="bulk-actions">
            <select id="bulkAction" class="form-control" style="width: auto; min-width: 150px;">
                <option value="">Bulk Actions</option>
                <option value="delete">Delete Selected</option>
            </select>
            <button onclick="applyBulkAction()" class="btn-action" style="background: var(--danger); color: white;">
                Apply
            </button>
        </div>
    </div>

    <!-- Bookmarks Table -->
    <div class="table-card">
        <div class="table-header">
            <h3><i class="fas fa-list"></i> All Bookmarks</h3>
            <span style="background: rgba(255,255,255,0.2); padding: 4px 10px; border-radius: 20px;">
                <?= $bookmarks_res->num_rows ?> bookmarks
            </span>
        </div>
        
        <div class="table-container">
            <?php if($bookmarks_res->num_rows > 0): ?>
                <form method="POST" id="bulkForm">
                    <table id="bookmarksTable">
                        <thead>
                            <tr>
                                <th style="width: 30px;">
                                    <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                                </th>
                                <th>Article</th>
                                <th>User</th>
                                <th>Category</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($bookmark = $bookmarks_res->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <input type="checkbox" class="bookmark-checkbox" name="bookmark_ids[]" value="<?= $bookmark['id'] ?>">
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: var(--text-dark);">
                                        <?= htmlspecialchars($bookmark['news_title']) ?>
                                    </div>
                                    <div style="font-size: 12px; color: var(--text-light);">
                                        ID: #<?= $bookmark['id'] ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <div class="user-avatar">
                                            <?= strtoupper(substr($bookmark['user_name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <div style="font-weight: 500; color: var(--text-dark);">
                                                <?= htmlspecialchars($bookmark['user_name']) ?>
                                            </div>
                                            <div style="font-size: 12px; color: var(--text-light);">
                                                <?= htmlspecialchars($bookmark['user_email']) ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="category-badge">
                                        <?= htmlspecialchars($bookmark['news_category']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="font-size: 13px;">
                                        <?= date('M d, Y', strtotime($bookmark['created_at'])) ?>
                                        <div style="color: var(--text-light); font-size: 11px;">
                                            <?= date('h:i A', strtotime($bookmark['created_at'])) ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="?delete_bookmark=<?= $bookmark['id'] ?>" 
                                           class="btn-action btn-delete" 
                                           onclick="return confirm('Are you sure you want to delete this bookmark?\n\nArticle: <?= addslashes($bookmark['news_title']) ?>\nUser: <?= addslashes($bookmark['user_name']) ?>')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <input type="hidden" name="bulk_delete" value="1">
                </form>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-bookmark fa-3x"></i>
                    <p style="font-size: 18px; font-weight: 600; margin-bottom: 10px; color: var(--text-dark);">
                        <?= ($search || $category_filter) ? 'No matching bookmarks found' : 'No bookmarks yet' ?>
                    </p>
                    <p style="font-size: 14px; max-width: 400px; margin: 0 auto;">
                        <?= ($search || $category_filter) ? 'Try adjusting your search or filter criteria.' : 'Bookmarks will appear here when users save articles.' ?>
                    </p>
                    <?php if($search || $category_filter): ?>
                        <a href="manage-bookmarks.php" class="btn btn-primary" style="margin-top: 15px;">
                            <i class="fas fa-times"></i> Clear Filters
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Toggle sidebar on mobile
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('active');
}

// Check screen size for mobile menu
function checkMobile() {
    const mobileBtn = document.querySelector('.mobile-menu-btn');
    if(window.innerWidth <= 768) {
        mobileBtn.style.display = 'flex';
    } else {
        mobileBtn.style.display = 'none';
        document.getElementById('sidebar').classList.remove('active');
    }
}

// Bulk actions
function toggleSelectAll() {
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.bookmark-checkbox');
    checkboxes.forEach(cb => cb.checked = selectAll.checked);
}

function applyBulkAction() {
    const action = document.getElementById('bulkAction').value;
    if(!action) {
        alert('Please select a bulk action');
        return;
    }
    
    const checkboxes = document.querySelectorAll('.bookmark-checkbox:checked');
    if(checkboxes.length === 0) {
        alert('Please select at least one bookmark');
        return;
    }
    
    if(action === 'delete') {
        if(confirm(`Are you sure you want to delete ${checkboxes.length} bookmark(s)?`)) {
            document.getElementById('bulkForm').submit();
        }
    }
}

// Auto-hide messages after 5 seconds
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        alert.style.display = 'none';
    });
}, 5000);

// Initialize on load
window.addEventListener('load', checkMobile);
window.addEventListener('resize', checkMobile);
</script>
</body>
</html>