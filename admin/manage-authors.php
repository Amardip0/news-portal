<?php
session_start();
require 'config.php';

// Check if user is admin
if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$message = '';
$error = '';

// Handle Add New Author
if (isset($_POST['add_author'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $expertise = trim($_POST['expertise'] ?? 'General');
   $status = 'approved';

    
    // Validate
    if(empty($name) || empty($email)) {
        $error = "Name and email are required!";
    } else {
        // Check if email already exists
        $check_stmt = $conn->prepare("SELECT id FROM authors WHERE email = ?");
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error = "Author with this email already exists!";
        } else {
            // Generate a random password
            $temp_password = bin2hex(random_bytes(4)); // 8 character password
            $hashed_password = password_hash($temp_password, PASSWORD_DEFAULT);
            
            // Insert author
            $stmt = $conn->prepare("INSERT INTO authors (name, email, phone, author_bio, expertise, password, author_status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("sssssss", $name, $email, $phone, $bio, $expertise, $hashed_password, $status);
            
            if ($stmt->execute()) {
                $author_id = $stmt->insert_id;
                $message = "Author added successfully! Temporary password: <strong>$temp_password</strong>";
            } else {
                $error = "Error adding author: " . $conn->error;
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
}

// Handle Update Author
if (isset($_POST['update_author'])) {
    $id = $_POST['author_id'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $expertise = trim($_POST['expertise'] ?? 'General');
    $status = $_POST['status'] ?? 'approved';

    
    // Check if email exists for other authors
    $check_stmt = $conn->prepare("SELECT id FROM authors WHERE email = ? AND id != ?");
    $check_stmt->bind_param("si", $email, $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $error = "Another author already has this email!";
    } else {
        $stmt = $conn->prepare("UPDATE authors SET name = ?, email = ?, phone = ?, author_bio = ?, expertise = ?, author_status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("ssssssi", $name, $email, $phone, $bio, $expertise, $status, $id);
        
        if ($stmt->execute()) {
            $message = "Author updated successfully!";
        } else {
            $error = "Error updating author: " . $conn->error;
        }
        $stmt->close();
    }
    $check_stmt->close();
}

// Handle Delete Author
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Check if author has any news/articles
    $check_news = $conn->prepare("SELECT COUNT(*) as news_count FROM news WHERE author_id = ?");
    $check_news->bind_param("i", $id);
    $check_news->execute();
    $result = $check_news->get_result();
    $row = $result->fetch_assoc();
    
    if ($row['news_count'] > 0) {
        $error = "Cannot delete author. Author has " . $row['news_count'] . " news articles. Please reassign or delete articles first.";
    } else {
        $stmt = $conn->prepare("DELETE FROM authors WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $message = "Author deleted successfully!";
        } else {
            $error = "Error deleting author: " . $conn->error;
        }
        $stmt->close();
    }
    $check_news->close();
}

// Handle Reset Password
if (isset($_POST['reset_password'])) {
    $id = $_POST['author_id'];
    
    // Generate new random password
    $new_password = bin2hex(random_bytes(4)); // 8 character password
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    
    $stmt = $conn->prepare("UPDATE authors SET password = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $hashed_password, $id);
    
    if ($stmt->execute()) {
        $message = "Password reset successfully! New password: <strong>$new_password</strong>";
    } else {
        $error = "Error resetting password: " . $conn->error;
    }
    $stmt->close();
}

// Handle Bulk Actions
if (isset($_POST['bulk_action'])) {
    $bulk_action = $_POST['bulk_action'];
    $author_ids = $_POST['author_ids'] ?? [];
    
    if (!empty($author_ids)) {
        $ids = implode(',', array_map('intval', $author_ids));
        
        switch($bulk_action) {
            case 'activate':
                $conn->query("UPDATE authors SET author_status = 'active', updated_at = NOW() WHERE id IN ($ids)");
                $message = count($author_ids) . " author(s) activated successfully!";
                break;
            case 'deactivate':
                $conn->query("UPDATE authors SET author_status = 'inactive', updated_at = NOW() WHERE id IN ($ids)");
                $message = count($author_ids) . " author(s) deactivated successfully!";
                break;
            case 'delete':
                // Check if any author has news
                $check_news = $conn->query("SELECT COUNT(*) as count FROM news WHERE author_id IN ($ids)");
                $row = $check_news->fetch_assoc();
                
                if ($row['count'] > 0) {
                    $error = "Cannot delete authors with news articles. Please reassign or delete articles first.";
                } else {
                    $conn->query("DELETE FROM authors WHERE id IN ($ids)");
                    $message = count($author_ids) . " author(s) deleted successfully!";
                }
                break;
        }
    }
}

// Fetch all authors with their news count
$authors_query = "
    SELECT a.*, 
           COUNT(n.id) as news_count,
           (SELECT COUNT(*) FROM news WHERE author_id = a.id AND status = 'published') as published_count,
           (SELECT COUNT(*) FROM news WHERE author_id = a.id AND status = 'draft') as draft_count
    FROM authors a 
    LEFT JOIN news n ON a.id = n.author_id 
    GROUP BY a.id 
    ORDER BY a.created_at DESC
";
$authors_result = $conn->query($authors_query);

// Get statistics
$total_authors = $conn->query("SELECT COUNT(*) as count FROM authors")->fetch_assoc()['count'];
$active_authors = $conn->query("SELECT COUNT(*) as count FROM authors WHERE author_status = 'active'")->fetch_assoc()['count'];
$inactive_authors = $conn->query("SELECT COUNT(*) as count FROM authors WHERE author_status = 'inactive'")->fetch_assoc()['count'];
$pending_authors = $conn->query("SELECT COUNT(*) as count FROM authors WHERE author_status = 'pending'")->fetch_assoc()['count'];
$rejected_authors = $conn->query("SELECT COUNT(*) as count FROM authors WHERE author_status = 'rejected'")->fetch_assoc()['count'];
$total_news = $conn->query("SELECT COUNT(*) as count FROM news")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Authors - Admin Panel</title>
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

        .stat-card.active::before {
            background: var(--success);
        }

        .stat-card.inactive::before {
            background: var(--warning);
        }

        .stat-card.pending::before {
            background: var(--info);
        }

        .stat-card.rejected::before {
            background: var(--danger);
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

        .stat-card.active .stat-icon {
            background: var(--success);
        }

        .stat-card.inactive .stat-icon {
            background: var(--warning);
        }

        .stat-card.pending .stat-icon {
            background: var(--info);
        }

        .stat-card.rejected .stat-icon {
            background: var(--danger);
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

        /* Status Badges */
        .status-badge {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-active {
            background: #d4edda;
            color: #155724;
        }

        .badge-inactive {
            background: #e2e3e5;
            color: #383d41;
        }

        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }

        .badge-rejected {
            background: #f8d7da;
            color: #721c24;
        }

        /* News Badges */
        .news-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            margin: 2px;
            display: inline-block;
            color: white;
        }

        .badge-total {
            background: var(--dark-green);
        }

        .badge-published {
            background: var(--success);
        }

        .badge-draft {
            background: var(--warning);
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

        .btn-view {
            background: var(--medium-green);
            color: white;
            text-decoration: none;
        }

        .btn-view:hover {
            background: #1e7e34;
            transform: translateY(-2px);
            box-shadow: 0 3px 8px rgba(40, 167, 69, 0.2);
        }

        .btn-edit {
            background: var(--info);
            color: white;
        }

        .btn-edit:hover {
            background: #138496;
            transform: translateY(-2px);
            box-shadow: 0 3px 8px rgba(23, 162, 184, 0.2);
        }

        .btn-reset {
            background: var(--warning);
            color: white;
        }

        .btn-reset:hover {
            background: #e0a800;
            transform: translateY(-2px);
            box-shadow: 0 3px 8px rgba(255, 193, 7, 0.2);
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
            max-width: 500px;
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
            
            .action-buttons {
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
        <p>Author Management</p>
    </div>
    
    <nav class="sidebar-nav">
        <a href="dashboard.php">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
        
        <a href="manage-authors.php" class="active">
            <i class="fas fa-users"></i>
            <span>Manage Authors</span>
        </a>
        
        <a href="author-details.php?id=1">
            <i class="fas fa-user-circle"></i>
            <span>Author Details</span>
        </a>
        
        <a href="approve_authors.php">
            <i class="fas fa-user-check"></i>
            <span>Approve Authors</span>
        </a>
        
        <a href="manage-news.php">
            <i class="fas fa-newspaper"></i>
            <span>Manage News</span>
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
            <span>Total Authors:</span>
            <span style="color: var(--light-green); font-weight: bold;"><?= $total_authors ?></span>
        </div>
        <div class="stat-item">
            <span>Active:</span>
            <span style="color: var(--success); font-weight: bold;"><?= $active_authors ?></span>
        </div>
        <div class="stat-item">
            <span>Pending:</span>
            <span style="color: var(--warning); font-weight: bold;"><?= $pending_authors ?></span>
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
            <h1><i class="fas fa-users"></i> Manage Authors</h1>
            <p>Manage and monitor all authors in the system</p>
        </div>
        <div class="header-right">
            <button class="btn btn-primary" onclick="openAddModal()">
                <i class="fas fa-plus"></i> Add New Author
            </button>
        </div>
    </div>

    <!-- Messages -->
    <?php if($message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?= $message ?>
        </div>
    <?php endif; ?>
    
    <?php if($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?= $error ?>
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
        </div>
        
        <div class="stat-card active">
            <div class="stat-icon">
                <i class="fas fa-user-check"></i>
            </div>
            <div class="stat-number"><?= $active_authors ?></div>
            <div class="stat-label">Active Authors</div>
        </div>
        
        <div class="stat-card inactive">
            <div class="stat-icon">
                <i class="fas fa-user-times"></i>
            </div>
            <div class="stat-number"><?= $inactive_authors ?></div>
            <div class="stat-label">Inactive Authors</div>
        </div>
        
        <div class="stat-card pending">
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-number"><?= $pending_authors ?></div>
            <div class="stat-label">Pending Approval</div>
        </div>
        
        <div class="stat-card rejected">
            <div class="stat-icon">
                <i class="fas fa-times-circle"></i>
            </div>
            <div class="stat-number"><?= $rejected_authors ?></div>
            <div class="stat-label">Rejected</div>
        </div>
    </div>

    <!-- Action Bar -->
    <div class="action-bar">
        <div class="bulk-actions">
            <select id="bulkActionSelect" class="form-control" style="width: auto; min-width: 150px;">
                <option value="">Bulk Actions</option>
                <option value="activate">Activate Selected</option>
                <option value="deactivate">Deactivate Selected</option>
                <option value="delete">Delete Selected</option>
            </select>
            <button onclick="applyBulkAction()" class="btn-action" style="background: var(--dark-green); color: white;">
                Apply
            </button>
        </div>
        
        <div style="display: flex; gap: 10px;">
            <input type="text" id="searchInput" class="form-control" placeholder="Search authors..." style="min-width: 200px;">
            <select id="statusFilter" class="form-control" style="width: auto;">
                <option value="">All Status</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
                <option value="pending">Pending</option>
                <option value="rejected">Rejected</option>
            </select>
        </div>
    </div>

    <!-- Authors Table -->
    <div class="table-card">
        <div class="table-header">
            <h3><i class="fas fa-list"></i> All Authors</h3>
            <span style="background: rgba(255,255,255,0.2); padding: 4px 10px; border-radius: 20px;">
                <?= $authors_result->num_rows ?> authors
            </span>
        </div>
        
        <div class="table-container">
            <?php if($authors_result->num_rows > 0): ?>
                <table id="authorsTable">
                    <thead>
                        <tr>
                            <th style="width: 30px;">
                                <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                            </th>
                            <th>Author</th>
                            <th>Contact</th>
                            <th>Expertise</th>
                            <th>News Articles</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($author = $authors_result->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <input type="checkbox" class="author-checkbox" value="<?= $author['id'] ?>">
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div class="author-avatar">
                                        <?= strtoupper(substr($author['name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div style="font-weight: 600; color: var(--text-dark);">
                                            <?= htmlspecialchars($author['name']) ?>
                                        </div>
                                        <div style="font-size: 12px; color: var(--text-light);">
                                            ID: #<?= $author['id'] ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="font-size: 13px;">
                                    <div><i class="fas fa-envelope" style="color: var(--dark-green);"></i> <?= htmlspecialchars($author['email']) ?></div>
                                    <?php if(!empty($author['phone'])): ?>
                                        <div><i class="fas fa-phone" style="color: var(--light-green);"></i> <?= htmlspecialchars($author['phone']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span style="background: var(--lightest-green); padding: 4px 10px; border-radius: 20px; font-size: 12px; border: 1px solid var(--border-color);">
                                    <?= htmlspecialchars($author['expertise'] ?? 'General') ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                    <span class="news-badge badge-total"><?= $author['news_count'] ?> Total</span>
                                    <span class="news-badge badge-published"><?= $author['published_count'] ?> Published</span>
                                    <span class="news-badge badge-draft"><?= $author['draft_count'] ?> Draft</span>
                                </div>
                            </td>
                            <td>
                                <?php 
                                $status_class = 'badge-active';
                                switch($author['author_status']) {
                                    case 'inactive': $status_class = 'badge-inactive'; break;
                                    case 'pending': $status_class = 'badge-pending'; break;
                                    case 'rejected': $status_class = 'badge-rejected'; break;
                                }
                                ?>
                                <span class="status-badge <?= $status_class ?>">
                                    <?= ucfirst($author['author_status']) ?>
                                </span>
                            </td>
                            <td>
                                <div style="font-size: 13px;">
                                    <?= date('M d, Y', strtotime($author['created_at'])) ?>
                                    <div style="color: var(--text-light); font-size: 11px;">
                                        <?= date('h:i A', strtotime($author['created_at'])) ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="author-details.php?id=<?= $author['id'] ?>" class="btn-action btn-view" title="View Author Details">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <button class="btn-action btn-edit" onclick="editAuthor(<?= $author['id'] ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button class="btn-action btn-reset" onclick="resetPassword(<?= $author['id'] ?>, '<?= addslashes(htmlspecialchars($author['name'])) ?>')">
                                        <i class="fas fa-key"></i> Reset
                                    </button>
                                    <button class="btn-action btn-delete" onclick="deleteAuthor(<?= $author['id'] ?>, '<?= addslashes(htmlspecialchars($author['name'])) ?>')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-users fa-3x"></i>
                    <p style="font-size: 18px; font-weight: 600; margin-bottom: 10px; color: var(--text-dark);">No Authors Found</p>
                    <p style="font-size: 14px; max-width: 400px; margin: 0 auto;">Start by adding your first author.</p>
                    <button class="btn btn-primary" style="margin-top: 15px;" onclick="openAddModal()">
                        <i class="fas fa-plus"></i> Add New Author
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add/Edit Author Modal -->
<div class="modal-overlay" id="authorModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle"><i class="fas fa-user-plus"></i> Add New Author</h3>
            <button class="modal-close" onclick="closeModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" id="authorForm">
            <input type="hidden" name="author_id" id="author_id">
            <div class="modal-body">
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 500; color: var(--text-dark);">Full Name *</label>
                    <input type="text" id="name" name="name" class="form-control" required>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 500; color: var(--text-dark);">Email Address *</label>
                    <input type="email" id="email" name="email" class="form-control" required>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 500; color: var(--text-dark);">Phone Number</label>
                    <input type="tel" id="phone" name="phone" class="form-control">
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 500; color: var(--text-dark);">Expertise</label>
                    <select id="expertise" name="expertise" class="form-control">
                        <option value="General">General</option>
                        <option value="Technology">Technology</option>
                        <option value="Business">Business</option>
                        <option value="Politics">Politics</option>
                        <option value="Sports">Sports</option>
                        <option value="Entertainment">Entertainment</option>
                        <option value="Health">Health</option>
                        <option value="Science">Science</option>
                        <option value="Education">Education</option>
                    </select>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 500; color: var(--text-dark);">Status *</label>
                    <select id="status" name="status" class="form-control" required>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="pending">Pending</option>
                        <option value="rejected">Rejected</option>
                        <option value="approved">Approved</option>
                    </select>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 500; color: var(--text-dark);">Bio / Description</label>
                    <textarea id="bio" name="bio" class="form-control" rows="4" placeholder="Tell us about this author..."></textarea>
                </div>
                
                <div id="passwordNote" style="background: var(--lightest-green); padding: 15px; border-radius: 8px; border: 1px solid var(--border-color); margin-bottom: 15px; display: none;">
                    <i class="fas fa-info-circle" style="color: var(--info);"></i>
                    <span style="font-size: 13px; color: var(--text-dark);">A temporary password will be generated and displayed after adding the author.</span>
                </div>
            </div>
            <div style="padding: 20px; border-top: 1px solid var(--border-color); display: flex; gap: 10px;">
                <button type="button" class="btn-action" style="flex: 1; background: var(--gray); color: white;" onclick="closeModal()">
                    Cancel
                </button>
                <button type="submit" class="btn-action" style="flex: 1; background: var(--dark-green); color: white;">
                    <span id="submitButtonText">Add Author</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal-overlay" id="resetModal">
    <div class="modal-content" style="max-width: 500px;">
        <form method="POST" id="resetForm">
            <div class="modal-header" style="background: var(--warning);">
                <h3><i class="fas fa-key"></i> Reset Password</h3>
                <button type="button" class="modal-close" onclick="closeResetModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="author_id" id="reset_author_id">
                
                <div style="margin-bottom: 20px;">
                    <p>Are you sure you want to reset password for <strong id="reset_author_name"></strong>?</p>
                    <p style="color: var(--text-light); font-size: 14px;">Please note:</p>
                </div>
                
                <div style="background: #fff3cd; padding: 15px; border-radius: 8px; border: 1px solid #ffeaa7;">
                    <i class="fas fa-exclamation-triangle" style="color: #856404;"></i>
                    <span style="color: #856404; font-size: 13px;">
                        A new temporary password will be generated and displayed. The author will need to use this new password to login.
                    </span>
                </div>
            </div>
            <div style="padding: 20px; border-top: 1px solid var(--border-color); display: flex; gap: 10px;">
                <button type="button" class="btn-action btn-view" style="flex: 1;" onclick="closeResetModal()">
                    Cancel
                </button>
                <button type="submit" name="reset_password" class="btn-action" style="flex: 1; background: var(--warning); color: white;">
                    <i class="fas fa-key"></i> Reset Password
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header" style="background: var(--danger);">
            <h3><i class="fas fa-trash"></i> Delete Author</h3>
            <button type="button" class="modal-close" onclick="closeDeleteModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div style="margin-bottom: 20px;">
                <p>Are you sure you want to delete <strong id="delete_author_name"></strong>?</p>
                <p style="color: var(--text-light); font-size: 14px;">This action cannot be undone.</p>
            </div>
            
            <div style="background: #f8d7da; padding: 15px; border-radius: 8px; border: 1px solid #f5c6cb;">
                <i class="fas fa-exclamation-triangle" style="color: #721c24;"></i>
                <span style="color: #721c24; font-size: 13px;">
                    All data associated with this author will be permanently deleted. If the author has any news articles, they cannot be deleted until those articles are removed or reassigned.
                </span>
            </div>
        </div>
        <div style="padding: 20px; border-top: 1px solid var(--border-color); display: flex; gap: 10px;">
            <button type="button" class="btn-action btn-view" style="flex: 1;" onclick="closeDeleteModal()">
                Cancel
            </button>
            <a href="" id="deleteLink" class="btn-action" style="flex: 1; background: var(--danger); color: white; text-decoration: none; text-align: center;">
                <i class="fas fa-trash"></i> Delete Author
            </a>
        </div>
    </div>
</div>

<!-- Bulk Action Form -->
<form method="POST" id="bulkForm" style="display: none;">
    <input type="hidden" name="bulk_action" id="bulk_action">
    <div id="bulk_author_ids"></div>
</form>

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

// Modal functions
function openAddModal() {
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-user-plus"></i> Add New Author';
    document.getElementById('submitButtonText').textContent = 'Add Author';
    document.getElementById('authorForm').action = '';
    document.getElementById('author_id').value = '';
    document.getElementById('name').value = '';
    document.getElementById('email').value = '';
    document.getElementById('phone').value = '';
    document.getElementById('bio').value = '';
    document.getElementById('expertise').value = 'General';
    document.getElementById('status').value = 'active';
    document.getElementById('passwordNote').style.display = 'block';
    document.getElementById('authorModal').style.display = 'flex';
}

function editAuthor(id) {
    // Create AJAX request to get author data
    const xhr = new XMLHttpRequest();
    xhr.open('GET', 'get_author.php?id=' + id, true);
    xhr.onload = function() {
        if (this.status === 200) {
            try {
                const data = JSON.parse(this.responseText);
                
                document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Author';
                document.getElementById('submitButtonText').textContent = 'Update Author';
                document.getElementById('authorForm').action = '';
                document.getElementById('author_id').value = data.id;
                document.getElementById('name').value = data.name;
                document.getElementById('email').value = data.email;
                document.getElementById('phone').value = data.phone || '';
                document.getElementById('bio').value = data.author_bio || '';
                document.getElementById('expertise').value = data.expertise || 'General';
                document.getElementById('status').value = data.author_status || 'active';
                document.getElementById('passwordNote').style.display = 'none';
                document.getElementById('authorModal').style.display = 'flex';
                
                // Change form action for update
                const form = document.getElementById('authorForm');
                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'update_author';
                hiddenInput.value = '1';
                form.appendChild(hiddenInput);
            } catch (e) {
                alert('Error loading author data');
                console.error(e);
            }
        }
    };
    xhr.send();
}

function resetPassword(id, name) {
    document.getElementById('reset_author_id').value = id;
    document.getElementById('reset_author_name').textContent = name;
    document.getElementById('resetModal').style.display = 'flex';
}

function deleteAuthor(id, name) {
    document.getElementById('delete_author_name').textContent = name;
    document.getElementById('deleteLink').href = '?delete=' + id;
    document.getElementById('deleteModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('authorModal').style.display = 'none';
}

function closeResetModal() {
    document.getElementById('resetModal').style.display = 'none';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
}

// Bulk actions
function toggleSelectAll() {
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.author-checkbox');
    checkboxes.forEach(cb => cb.checked = selectAll.checked);
}

function applyBulkAction() {
    const action = document.getElementById('bulkActionSelect').value;
    if(!action) {
        alert('Please select a bulk action');
        return;
    }
    
    const checkboxes = document.querySelectorAll('.author-checkbox:checked');
    if(checkboxes.length === 0) {
        alert('Please select at least one author');
        return;
    }
    
    if(confirm(`Are you sure you want to ${action} ${checkboxes.length} author(s)?`)) {
        const ids = Array.from(checkboxes).map(cb => cb.value);
        
        document.getElementById('bulk_action').value = action;
        const container = document.getElementById('bulk_author_ids');
        container.innerHTML = '';
        
        ids.forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'author_ids[]';
            input.value = id;
            container.appendChild(input);
        });
        
        document.getElementById('bulkForm').submit();
    }
}

// Search functionality
document.getElementById('searchInput').addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    const rows = document.querySelectorAll('#authorsTable tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

// Filter by status
document.getElementById('statusFilter').addEventListener('change', function(e) {
    const status = e.target.value;
    const rows = document.querySelectorAll('#authorsTable tbody tr');
    
    rows.forEach(row => {
        if(!status) {
            row.style.display = '';
            return;
        }
        
        const statusCell = row.querySelector('.status-badge');
        if(statusCell && statusCell.textContent.toLowerCase().includes(status)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

// Close modals when clicking outside
window.onclick = function(event) {
    const modals = ['authorModal', 'resetModal', 'deleteModal'];
    modals.forEach(modalId => {
        const modal = document.getElementById(modalId);
        if(event.target === modal) {
            if(modalId === 'authorModal') closeModal();
            if(modalId === 'resetModal') closeResetModal();
            if(modalId === 'deleteModal') closeDeleteModal();
        }
    });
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

// For edit form submission
document.getElementById('authorForm').addEventListener('submit', function(e) {
    // Remove any existing hidden inputs
    const existingHidden = this.querySelector('input[name="update_author"]');
    if(existingHidden) {
        existingHidden.remove();
    }
    
    // If we're in edit mode, add the update_author input
    if(document.getElementById('author_id').value) {
        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = 'update_author';
        hiddenInput.value = '1';
        this.appendChild(hiddenInput);
    } else {
        // If we're in add mode, add the add_author input
        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = 'add_author';
        hiddenInput.value = '1';
        this.appendChild(hiddenInput);
    }
});
</script>
</body>
</html>