<?php
session_start();
require 'config.php';

if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// Get pending authors directly from authors table
$query = "SELECT * FROM authors WHERE author_status = 'pending' ORDER BY created_at DESC";
$result = $conn->query($query);

// Handle approval/rejection
if (isset($_POST['action'])) {
    $author_id = $_POST['author_id'];
    $admin_id = $_SESSION['admin_id'];
    
    if ($_POST['action'] == 'approve') {
        $update = $conn->prepare("
            UPDATE authors 
            SET author_status = 'APPROVED', 
                approved_at = NOW(), 
                approved_by = ? 
            WHERE id = ?
        ");
        $update->bind_param("ii", $admin_id, $author_id);
        $update->execute();
        
        $_SESSION['message'] = "Author approved successfully!";
        
    } elseif ($_POST['action'] == 'reject') {
        $reason = $_POST['rejection_reason'] ?? '';
        $update = $conn->prepare("
            UPDATE authors 
            SET author_status = 'REJECTED', 
                rejection_reason = ? 
            WHERE id = ?
        ");
        $update->bind_param("si", $reason, $author_id);
        $update->execute();
        
        $_SESSION['message'] = "Author application rejected!";
    }
    
    header("Location: approve_authors.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approve Authors - Admin Panel</title>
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

        .pending-count {
            background: var(--warning);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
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

        .stat-card.total::before {
            background: var(--gradient-light);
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

        .stat-card.total .stat-icon {
            background: var(--gradient-bg);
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
            min-width: 1000px;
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

        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }

        .badge-approved {
            background: #d4edda;
            color: #155724;
        }

        .badge-rejected {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-suspended {
            background: #e2e3e5;
            color: #383d41;
        }

        /* Expertize Badge */
        .badge-expertise {
            background: var(--light-bg);
            color: var(--text-dark);
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 12px;
            border: 1px solid var(--border-color);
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
            border: none;
            cursor: pointer;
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

        /* Modal Styles */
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

        /* Author Avatar */
        .author-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--gradient-light);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 16px;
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
        <p>Author Approvals</p>
    </div>
    
    <nav class="sidebar-nav">
        <a href="dashboard.php">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
        
        <a href="approve_news.php">
            <i class="fas fa-check-circle"></i>
            <span>Approve News</span>
        </a>
        
        <a href="manage-news.php">
            <i class="fas fa-newspaper"></i>
            <span>Manage News</span>
        </a>
        
        <a href="approve_authors.php" class="active">
            <i class="fas fa-user-check"></i>
            <span>Approve Authors</span>
        </a>
        
        <a href="manage-authors.php">
            <i class="fas fa-users"></i>
            <span>Manage Authors</span>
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
        <?php 
        // Get counts
        $total_authors = $conn->query("SELECT COUNT(*) as count FROM authors")->fetch_assoc()['count'];
        $pending_authors = $conn->query("SELECT COUNT(*) as count FROM authors WHERE author_status = 'pending'")->fetch_assoc()['count'];
        $approved_authors = $conn->query("SELECT COUNT(*) as count FROM authors WHERE author_status = 'approved'")->fetch_assoc()['count'];
        ?>
        <div class="stat-item">
            <span>Total Authors:</span>
            <span style="color: var(--light-green); font-weight: bold;"><?= $total_authors ?></span>
        </div>
        <div class="stat-item">
            <span>Pending:</span>
            <span style="color: var(--warning); font-weight: bold;"><?= $pending_authors ?></span>
        </div>
        <div class="stat-item">
            <span>Approved:</span>
            <span style="color: var(--success); font-weight: bold;"><?= $approved_authors ?></span>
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
            <h1><i class="fas fa-user-check"></i> Approve Authors</h1>
            <p>Review and approve author applications</p>
        </div>
        <div class="header-right">
            <span class="pending-count">
                <i class="fas fa-clock"></i>
                <?= $result->num_rows ?> Pending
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
        <div class="stat-card total">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-number"><?= $total_authors ?></div>
            <div class="stat-label">Total Authors</div>
            <p class="stat-desc" style="font-size: 12px; color: var(--text-light); margin-top: 5px;">
                All registered authors
            </p>
        </div>
        
        <div class="stat-card pending">
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-number"><?= $pending_authors ?></div>
            <div class="stat-label">Pending Review</div>
            <p class="stat-desc" style="font-size: 12px; color: var(--text-light); margin-top: 5px;">
                Awaiting approval
            </p>
        </div>
        
        <div class="stat-card approved">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-number"><?= $approved_authors ?></div>
            <div class="stat-label">Approved Authors</div>
            <p class="stat-desc" style="font-size: 12px; color: var(--text-light); margin-top: 5px;">
                Active authors
            </p>
        </div>
    </div>

    <!-- Pending Authors Table -->
    <div class="table-card">
        <div class="table-header">
            <h3><i class="fas fa-list"></i> Pending Author Applications</h3>
            <span class="badge-count"><?= $result->num_rows ?> pending</span>
        </div>
        
        <div class="table-container">
            <?php if($result && $result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Author</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Expertise</th>
                            <th>Applied On</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $counter = 1;
                        while($author = $result->fetch_assoc()): 
                            $created_time = strtotime($author['created_at']);
                            $time_diff = time() - $created_time;
                            $is_new = ($time_diff < 24 * 3600); // New if less than 24 hours
                        ?>
                        <tr>
                            <td><?= $counter++ ?></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div class="author-avatar">
                                        <?= strtoupper(substr($author['name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div style="font-weight: 600; color: var(--text-dark);">
                                            <?= htmlspecialchars($author['name']) ?>
                                            <?php if($is_new): ?>
                                            <span class="badge-pending" style="margin-left: 5px; font-size: 10px;">NEW</span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if(!empty($author['author_bio'])): ?>
                                        <div style="font-size: 12px; color: var(--text-light); margin-top: 2px;">
                                            <?= htmlspecialchars(substr($author['author_bio'], 0, 50)) ?>...
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 500;"><?= htmlspecialchars($author['email']) ?></div>
                            </td>
                            <td>
                                <?= !empty($author['phone']) ? htmlspecialchars($author['phone']) : '<span style="color: var(--text-light);">N/A</span>' ?>
                            </td>
                            <td>
                                <span class="badge-expertise"><?= htmlspecialchars($author['expertise'] ?? 'General') ?></span>
                            </td>
                            <td>
                                <div style="color: var(--text-dark); font-weight: 500;">
                                    <?= date('M d, Y', strtotime($author['created_at'])) ?>
                                </div>
                                <div style="font-size: 12px; color: var(--text-light);">
                                    <?= date('h:i A', strtotime($author['created_at'])) ?>
                                </div>
                            </td>
                            <td>
                                <span class="status-badge badge-pending">
                                    <?= strtoupper($author['author_status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button type="button" class="btn-action btn-view" onclick="viewAuthor(<?= $author['id'] ?>)">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                    <button type="button" class="btn-action btn-approve" onclick="approveAuthor(<?= $author['id'] ?>, '<?= addslashes(htmlspecialchars($author['name'])) ?>')">
                                        <i class="fas fa-check"></i> Approve
                                    </button>
                                    <button type="button" class="btn-action btn-reject" onclick="rejectAuthor(<?= $author['id'] ?>, '<?= addslashes(htmlspecialchars($author['name'])) ?>')">
                                        <i class="fas fa-times"></i> Reject
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-check-circle"></i>
                    <p>No pending applications!</p>
                    <p>All author applications have been processed.</p>
                    <a href="manage-authors.php" class="btn btn-back" style="margin-top: 15px; text-decoration: none;">
                        <i class="fas fa-users"></i> View All Authors
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Author Details Modal -->
<div class="modal-overlay" id="authorModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-user"></i> Author Details</h3>
            <button class="modal-close" onclick="closeModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body" id="authorContent">
            <!-- Content will be loaded here -->
        </div>
    </div>
</div>

<!-- Reject Author Modal -->
<div class="modal-overlay" id="rejectModal">
    <div class="modal-content" style="max-width: 500px;">
        <form method="POST" id="rejectForm">
            <div class="modal-header" style="background: var(--danger);">
                <h3><i class="fas fa-times-circle"></i> Reject Author Application</h3>
                <button type="button" class="modal-close" onclick="closeRejectModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="author_id" id="rejectAuthorId">
                <input type="hidden" name="action" value="reject">
                
                <div style="margin-bottom: 20px;">
                    <p>You are about to reject <strong id="rejectAuthorName"></strong>'s author application.</p>
                    <p style="color: var(--text-light); font-size: 14px;">Please provide a clear reason for rejection.</p>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 8px; color: var(--text-dark); font-weight: 500;">
                        Reason for Rejection
                    </label>
                    <textarea name="rejection_reason" rows="4" required 
                              style="width: 100%; padding: 12px; border: 2px solid var(--border-color); border-radius: 8px; font-size: 14px;"
                              placeholder="Please provide a clear reason for rejection..."></textarea>
                    <div style="font-size: 12px; color: var(--text-light); margin-top: 5px;">
                        This reason will be visible to the author.
                    </div>
                </div>
            </div>
            <div style="padding: 20px; border-top: 1px solid var(--border-color); display: flex; gap: 10px;">
                <button type="button" class="btn-action btn-view" style="flex: 1;" onclick="closeRejectModal()">
                    Cancel
                </button>
                <button type="submit" class="btn-action btn-reject" style="flex: 1;">
                    <i class="fas fa-times"></i> Reject Application
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Approve Form (Hidden) -->
<form method="POST" id="approveForm" style="display: none;">
    <input type="hidden" name="author_id" id="approveAuthorId">
    <input type="hidden" name="action" value="approve">
</form>

<script>
// Toggle sidebar on mobile
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('active');
}

// View author details
function viewAuthor(id) {
    // Show loading
    document.getElementById('authorContent').innerHTML = `
        <div style="text-align: center; padding: 40px;">
            <i class="fas fa-spinner fa-spin fa-2x" style="color: var(--light-green);"></i>
            <p style="color: var(--text-light); margin-top: 10px;">Loading author details...</p>
        </div>
    `;
    
    // Show modal
    document.getElementById('authorModal').style.display = 'flex';
    
    // Fetch author details via AJAX
    fetch(`get_author_details.php?id=${id}`)
        .then(response => {
            if(!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if(data.error) {
                document.getElementById('authorContent').innerHTML = `
                    <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin: 15px 0;">
                        <i class="fas fa-exclamation-circle"></i>
                        <strong>Error loading author details</strong>
                        <p style="margin-top: 5px;">${data.error}</p>
                    </div>
                `;
                return;
            }
            
            const author = data;
            document.getElementById('authorContent').innerHTML = `
                <div style="display: flex; gap: 20px; margin-bottom: 20px;">
                    <div class="author-avatar" style="width: 60px; height: 60px; font-size: 24px;">
                        ${author.name.charAt(0).toUpperCase()}
                    </div>
                    <div style="flex: 1;">
                        <h4 style="color: var(--text-dark); margin-bottom: 5px;">${author.name}</h4>
                        <p style="color: var(--text-light); margin-bottom: 10px;">
                            <i class="fas fa-envelope"></i> ${author.email}
                        </p>
                        <span class="status-badge ${getStatusClass(author.author_status)}">
                            ${author.author_status.toUpperCase()}
                        </span>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div>
                        <h6 style="color: var(--text-dark); margin-bottom: 10px;">Contact Information</h6>
                        <p style="margin-bottom: 8px;">
                            <strong>Email:</strong> ${author.email}
                        </p>
                        <p style="margin-bottom: 8px;">
                            <strong>Phone:</strong> ${author.phone || 'Not provided'}
                        </p>
                        <p style="margin-bottom: 8px;">
                            <strong>Expertise:</strong> 
                            <span class="badge-expertise">${author.expertise || 'General'}</span>
                        </p>
                    </div>
                    <div>
                        <h6 style="color: var(--text-dark); margin-bottom: 10px;">Application Details</h6>
                        <p style="margin-bottom: 8px;">
                            <strong>Applied On:</strong> ${formatDate(author.created_at)}
                        </p>
                        <p style="margin-bottom: 8px;">
                            <strong>Status:</strong> 
                            <span class="status-badge ${getStatusClass(author.author_status)}">
                                ${author.author_status.toUpperCase()}
                            </span>
                        </p>
                        ${author.rejection_reason ? `
                            <p style="margin-bottom: 8px;">
                                <strong>Rejection Reason:</strong> ${author.rejection_reason}
                            </p>
                        ` : ''}
                    </div>
                </div>
                
                <div>
                    <h6 style="color: var(--text-dark); margin-bottom: 10px;">Author Biography</h6>
                    <div style="background: var(--light-bg); padding: 15px; border-radius: 8px; border: 1px solid var(--border-color);">
                        ${author.author_bio || 'No biography provided.'}
                    </div>
                </div>
                
                ${author.author_status === 'pending' ? `
                    <div style="display: flex; gap: 10px; margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--border-color);">
                        <button type="button" class="btn-action btn-approve" style="flex: 1;" onclick="approveAuthor(${author.id}, '${author.name.replace(/'/g, "\\'")}')">
                            <i class="fas fa-check"></i> Approve Application
                        </button>
                        <button type="button" class="btn-action btn-reject" style="flex: 1;" onclick="rejectAuthor(${author.id}, '${author.name.replace(/'/g, "\\'")}')">
                            <i class="fas fa-times"></i> Reject Application
                        </button>
                    </div>
                ` : ''}
            `;
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('authorContent').innerHTML = `
                <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin: 15px 0;">
                    <i class="fas fa-exclamation-circle"></i>
                    <strong>Error loading author details</strong>
                    <p style="margin-top: 5px;">${error.message}</p>
                </div>
            `;
        });
}

// Approve author
function approveAuthor(id, name) {
    if(confirm(`Are you sure you want to approve "${name}" as an author?`)) {
        document.getElementById('approveAuthorId').value = id;
        document.getElementById('approveForm').submit();
    }
}

// Reject author
function rejectAuthor(id, name) {
    document.getElementById('rejectAuthorId').value = id;
    document.getElementById('rejectAuthorName').textContent = name;
    document.getElementById('rejectModal').style.display = 'flex';
}

// Close modal
function closeModal() {
    document.getElementById('authorModal').style.display = 'none';
}

// Close reject modal
function closeRejectModal() {
    document.getElementById('rejectModal').style.display = 'none';
}

// Get status badge class
function getStatusClass(status) {
    switch(status.toLowerCase()) {
        case 'pending': return 'badge-pending';
        case 'approved': return 'badge-approved';
        case 'rejected': return 'badge-rejected';
        default: return 'badge-pending';
    }
}

// Format date
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Close modals when clicking outside
window.onclick = function(event) {
    const authorModal = document.getElementById('authorModal');
    const rejectModal = document.getElementById('rejectModal');
    
    if(event.target === authorModal) {
        closeModal();
    }
    if(event.target === rejectModal) {
        closeRejectModal();
    }
}

// Show mobile menu button on small screens
function checkMobile() {
    const mobileBtn = document.querySelector('.mobile-menu-btn');
    if(window.innerWidth <= 768) {
        mobileBtn.style.display = 'flex';
    } else {
        mobileBtn.style.display = 'none';
        document.getElementById('sidebar').classList.remove('active');
    }
}

// Check on load and resize
window.addEventListener('load', checkMobile);
window.addEventListener('resize', checkMobile);

// Auto refresh every 60 seconds to check for new applications
setInterval(function() {
    location.reload();
}, 60000);
</script>
</body>
</html>