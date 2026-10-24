<?php
session_start();
require 'config.php';

if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$message = '';
$error = '';

// Handle Delete Comment
if(isset($_GET['delete_comment'])) {
    $id = (int)$_GET['delete_comment'];
    $stmt = $conn->prepare("DELETE FROM comments WHERE id=?");
    $stmt->bind_param("i", $id);
    if($stmt->execute()) {
        $_SESSION['message'] = "Comment deleted successfully!";
    } else {
        $_SESSION['error'] = "Error deleting comment: " . $conn->error;
    }
    header("Location: manage-comments.php");
    exit;
}

// Handle Export CSV
if(isset($_GET['export'])) {
    header("Content-Type: text/csv");
    header("Content-Disposition: attachment; filename=comments_export_" . date('Y-m-d') . ".csv");
    $output = fopen("php://output", "w");
    fputcsv($output, ['ID','User Name','User Email','News Title','Comment','Date']);
    $result = $conn->query("
        SELECT c.id, u.name, u.email, n.title, c.comment, c.created_at
        FROM comments c
        JOIN users u ON c.user_id=u.id
        JOIN news n ON c.news_id=n.id
        ORDER BY c.created_at DESC
    ");
    while($row = $result->fetch_assoc()) fputcsv($output, $row);
    fclose($output);
    exit;
}

// Search Filter
$search = $_GET['search'] ?? '';
$search_sql = "";
$params = [];
$types = "";

if($search) {
    $search_sql = "WHERE c.comment LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR n.title LIKE ?";
    $like = "%$search%";
    $params = array_fill(0, 4, $like);
    $types = "ssss";
}

// Fetch Comments
$query = "
    SELECT c.id, c.comment, u.name AS user_name, u.email AS user_email, n.title AS news_title, c.created_at
    FROM comments c
    JOIN users u ON c.user_id=u.id
    JOIN news n ON c.news_id=n.id
    $search_sql
    ORDER BY c.created_at DESC
";

if($search) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
} else {
    $stmt = $conn->prepare($query);
}
$stmt->execute();
$comments_res = $stmt->get_result();

// Get statistics
$total_comments = $conn->query("SELECT COUNT(*) AS total FROM comments")->fetch_assoc()['total'];
$today_comments = $conn->query("SELECT COUNT(*) AS total FROM comments WHERE DATE(created_at)=CURDATE()")->fetch_assoc()['total'];
$total_users_commented = $conn->query("SELECT COUNT(DISTINCT user_id) AS total FROM comments")->fetch_assoc()['total'];
$pending_comments = $conn->query("SELECT COUNT(*) AS total FROM comments WHERE status = 'pending'")->fetch_assoc()['pending'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Comments - Admin Panel</title>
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

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-warning {
            background: var(--warning);
            color: white;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-info {
            background: var(--info);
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

        .stat-card.pending::before {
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

        .stat-card.pending .stat-icon {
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
            vertical-align: top;
        }

        tbody tr:hover {
            background: rgba(113, 178, 128, 0.05);
        }

        /* Comment Box */
        .comment-box {
            max-width: 400px;
            background: var(--lightest-green);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 12px;
            margin: 5px 0;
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
        <p>Comments Management</p>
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
        
        <a href="manage-comments.php" class="active">
            <i class="fas fa-comments"></i>
            <span>Manage Comments</span>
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
            <span>Total Comments:</span>
            <span style="color: var(--light-green); font-weight: bold;"><?= $total_comments ?></span>
        </div>
        <div class="stat-item">
            <span>Today's:</span>
            <span style="color: var(--success); font-weight: bold;"><?= $today_comments ?></span>
        </div>
        <div class="stat-item">
            <span>Unique Users:</span>
            <span style="color: var(--info); font-weight: bold;"><?= $total_users_commented ?></span>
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
            <h1><i class="fas fa-comments"></i> Manage Comments</h1>
            <p>Moderate and manage user comments</p>
        </div>
        <div class="header-right">
            <a href="dashboard.php" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Dashboard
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
                <i class="fas fa-comments"></i>
            </div>
            <div class="stat-number"><?= $total_comments ?></div>
            <div class="stat-label">Total Comments</div>
        </div>
        
        <div class="stat-card today">
            <div class="stat-icon">
                <i class="fas fa-calendar-day"></i>
            </div>
            <div class="stat-number"><?= $today_comments ?></div>
            <div class="stat-label">Today's Comments</div>
        </div>
        
        <div class="stat-card users">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-number"><?= $total_users_commented ?></div>
            <div class="stat-label">Active Users</div>
        </div>
        
        <div class="stat-card pending">
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-number"><?= $pending_comments ?></div>
            <div class="stat-label">Pending Review</div>
        </div>
    </div>

    <!-- Action Bar -->
    <div class="action-bar">
        <form method="GET" style="display: flex; gap: 10px; align-items: center; flex: 1;">
            <div style="position: relative; flex: 1;">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                       class="form-control" placeholder="Search comments, users, or articles...">
                <button type="submit" class="btn-action" style="position: absolute; right: 5px; top: 5px; background: var(--dark-green);">
                    <i class="fas fa-search"></i>
                </button>
            </div>
            <?php if($search): ?>
                <a href="manage-comments.php" class="btn-action" style="background: var(--gray); color: white;">
                    <i class="fas fa-times"></i> Clear
                </a>
            <?php endif; ?>
        </form>
        
        <a href="?export=1" class="btn btn-success">
            <i class="fas fa-download"></i> Export CSV
        </a>
    </div>

    <!-- Comments Table -->
    <div class="table-card">
        <div class="table-header">
            <h3><i class="fas fa-list"></i> All Comments</h3>
            <span style="background: rgba(255,255,255,0.2); padding: 4px 10px; border-radius: 20px;">
                <?= $comments_res->num_rows ?> comments
            </span>
        </div>
        
        <div class="table-container">
            <?php if($comments_res->num_rows > 0): ?>
                <table id="commentsTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Comment</th>
                            <th>User</th>
                            <th>Article</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($comment = $comments_res->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= $comment['id'] ?></td>
                            <td>
                                <div class="comment-box">
                                    <?= htmlspecialchars($comment['comment']) ?>
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div class="user-avatar">
                                        <?= strtoupper(substr($comment['user_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div style="font-weight: 600; color: var(--text-dark);">
                                            <?= htmlspecialchars($comment['user_name']) ?>
                                        </div>
                                        <div style="font-size: 12px; color: var(--text-light);">
                                            <?= htmlspecialchars($comment['user_email']) ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 500; color: var(--dark-green);">
                                    <i class="fas fa-newspaper"></i> <?= htmlspecialchars($comment['news_title']) ?>
                                </div>
                            </td>
                            <td>
                                <div style="font-size: 13px;">
                                    <?= date('M d, Y', strtotime($comment['created_at'])) ?>
                                    <div style="color: var(--text-light); font-size: 11px;">
                                        <?= date('h:i A', strtotime($comment['created_at'])) ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="?delete_comment=<?= $comment['id'] ?>" 
                                       class="btn-action btn-delete" 
                                       onclick="return confirm('Are you sure you want to delete this comment?\n\nComment: <?= addslashes(substr($comment['comment'], 0, 50)) ?>...')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-comments fa-3x"></i>
                    <p style="font-size: 18px; font-weight: 600; margin-bottom: 10px; color: var(--text-dark);">
                        <?= $search ? 'No matching comments found' : 'No comments yet' ?>
                    </p>
                    <p style="font-size: 14px; max-width: 400px; margin: 0 auto;">
                        <?= $search ? 'Try adjusting your search terms.' : 'Comments will appear here when users start engaging with articles.' ?>
                    </p>
                    <?php if($search): ?>
                        <a href="manage-comments.php" class="btn btn-primary" style="margin-top: 15px;">
                            <i class="fas fa-times"></i> Clear Search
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