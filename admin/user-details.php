<?php
session_start();
require 'config.php';

if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$admin_id = $_SESSION['admin_id'] ?? 0;
$admin_email = $_SESSION['admin_email'] ?? '';
$admin_role = $_SESSION['admin_role'] ?? 'admin';

// Check if super admin by email
$is_super_admin = false;
$is_main_admin = false;

if($admin_email === 'superadmin@email.com') {
    $is_super_admin = true;
    $admin_role = 'superadmin';
}

// Get admin data
$stmt = $conn->prepare("SELECT role, is_main_admin FROM admin WHERE id = ?");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows > 0) {
    $admin_data = $result->fetch_assoc();
    $admin_role = $admin_data['role'] ?? $admin_role;
    $is_main_admin = $admin_data['is_main_admin'] ?? 0;
    
    if($admin_email === 'superadmin@email.com') {
        $admin_role = 'superadmin';
        $is_super_admin = true;
    }
}
$stmt->close();

$user_id = $_GET['id'] ?? 0;
$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();

if(!$user) {
    die("User not found!");
}

// Get user statistics
$comments_count = $conn->query("SELECT COUNT(*) as count FROM comments WHERE user_id = $user_id")->fetch_assoc()['count'];
$bookmarks_count = $conn->query("SELECT COUNT(*) as count FROM bookmarks WHERE user_id = $user_id")->fetch_assoc()['count'];
//$likes_count = $conn->query("SELECT COUNT(*) as count FROM likes WHERE user_id = $user_id")->fetch_assoc()['count'] ?? 0;
//$news_views_count = $conn->query("SELECT COUNT(*) as count FROM news_views WHERE user_id = $user_id")->fetch_assoc()['count'] ?? 0;

// Get recent activity
$recent_comments = $conn->query("SELECT c.*, n.title as news_title FROM comments c 
                                LEFT JOIN news n ON c.news_id = n.id 
                                WHERE c.user_id = $user_id 
                                ORDER BY c.created_at DESC LIMIT 5");

$recent_bookmarks = $conn->query("SELECT b.*, n.title, n.category, n.author_id FROM bookmarks b 
                                 LEFT JOIN news n ON b.news_id = n.id 
                                 WHERE b.user_id = $user_id 
                                 ORDER BY b.created_at DESC LIMIT 5");

// Calculate account age
$created_at = new DateTime($user['created_at']);
$now = new DateTime();
$account_age = $created_at->diff($now);

// Format phone number if exists
$phone_formatted = '';
if(!empty($user['phone'])) {
    $phone_formatted = '+91 ' . chunk_split($user['phone'], 3, ' ');
}

// Check if last login is recent (within 24 hours)
$is_active = false;
if(!empty($user['last_login'])) {
    $last_login = new DateTime($user['last_login']);
    $diff = $now->diff($last_login);
    $is_active = ($diff->days < 1 && $diff->h < 24);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Details - <?= htmlspecialchars($user['name']) ?> | Forest Admin</title>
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

        .btn-sm {
            padding: 6px 12px;
            font-size: 13px;
        }

        /* User Profile */
        .user-profile {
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

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--forest-light);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .default-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: var(--forest-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
            font-weight: bold;
            border: 4px solid var(--forest-light);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .profile-info h2 {
            font-size: 28px;
            color: var(--forest-text);
            margin-bottom: 8px;
        }

        .profile-info .user-email {
            color: var(--forest-text-light);
            font-size: 16px;
            margin-bottom: 15px;
        }

        .user-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 15px;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        /* User Stats */
        .user-stats {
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
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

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
        }

        .stat-card:nth-child(1) .stat-icon { background: var(--info); }
        .stat-card:nth-child(2) .stat-icon { background: var(--warning); }
        .stat-card:nth-child(3) .stat-icon { background: var(--success); }
        .stat-card:nth-child(4) .stat-icon { background: var(--pink); }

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

        /* User Details Grid */
        .user-details-grid {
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
            color: var(--forest-text-light);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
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

        /* Activity Item */
        .activity-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 15px;
            border-bottom: 1px solid var(--forest-border);
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
        }

        .activity-content {
            flex: 1;
        }

        .activity-title {
            font-weight: 600;
            color: var(--forest-text);
            margin-bottom: 4px;
        }

        .activity-description {
            color: var(--forest-text-light);
            font-size: 13px;
            margin-bottom: 6px;
        }

        .activity-time {
            color: var(--forest-text-light);
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 4px;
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
            
            .user-profile {
                grid-template-columns: 1fr;
            }
            
            .user-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .user-stats {
                grid-template-columns: 1fr;
            }
            
            .user-details-grid {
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
            <p>User Details Management</p>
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
            
            <a href="manage-admins.php">
                <i class="fas fa-user-shield"></i>
                <span>Manage Admins</span>
            </a>
            
            <a href="#" class="active">
                <i class="fas fa-user-circle"></i>
                <span>User Details</span>
            </a>
            
            <a href="logout.php" style="margin-top: 20px; color: #ff6b6b;">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </nav>
        
        <div class="sidebar-stats">
            <div class="stat-item">
                <span>Your Role:</span>
                <span style="color: <?= $is_main_admin ? 'var(--gold)' : ($admin_role === 'superadmin' ? 'var(--purple)' : 'var(--success)') ?>; font-weight: bold;">
                    <?= $is_main_admin ? 'Main Admin' : ($admin_role === 'superadmin' ? 'Super Admin' : ucfirst($admin_role)) ?>
                </span>
            </div>
            <div class="stat-item">
                <span>Viewing User:</span>
                <span style="color: var(--forest-light); font-weight: bold;">#<?= $user['id'] ?></span>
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
                <h1><i class="fas fa-user-circle"></i> User Details</h1>
                <p>Viewing profile information and activity for user #<?= $user['id'] ?></p>
            </div>
            <div class="header-right">
                <a href="manage-users.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Users
                </a>
                <?php if($is_main_admin || $is_super_admin): ?>
                    <a href="?delete_user=<?= $user['id'] ?>" 
                       class="btn btn-danger"
                       onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                        <i class="fas fa-trash"></i> Delete User
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- User Profile -->
        <div class="user-profile">
            <div>
                <?php if(!empty($user['profile_picture']) && $user['profile_picture'] !== 'default_avatar.jpg'): ?>
                    <img src="../uploads/profile_pictures/<?= htmlspecialchars($user['profile_picture']) ?>" 
                         alt="<?= htmlspecialchars($user['name']) ?>" 
                         class="profile-avatar">
                <?php else: ?>
                    <div class="default-avatar">
                        <?= strtoupper(substr($user['name'], 0, 1)) ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div>
                <div class="profile-info">
                    <h2><?= htmlspecialchars($user['name']) ?></h2>
                    <p class="user-email"><?= htmlspecialchars($user['email']) ?></p>
                    
                    <div class="user-status <?= $is_active ? 'status-active' : 'status-inactive' ?>">
                        <i class="fas fa-circle" style="font-size: 8px;"></i>
                        <?= $is_active ? 'Currently Active' : 'Inactive' ?>
                    </div>
                    
                    <?php if($user['email_verified']): ?>
                        <span class="badge badge-success">
                            <i class="fas fa-check-circle"></i> Email Verified
                        </span>
                    <?php else: ?>
                        <span class="badge badge-warning">
                            <i class="fas fa-exclamation-circle"></i> Email Not Verified
                        </span>
                    <?php endif; ?>
                </div>
                
                <div style="margin-top: 20px;">
                    <?php if(!empty($user['bio'])): ?>
                        <p style="color: var(--forest-text); font-style: italic; line-height: 1.6;">
                            "<?= htmlspecialchars($user['bio']) ?>"
                        </p>
                    <?php else: ?>
                        <p style="color: var(--forest-text-light); font-style: italic;">
                            No bio provided
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- User Stats -->
        <div class="user-stats">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-comment"></i>
                </div>
                <div class="stat-number"><?= $comments_count ?></div>
                <div class="stat-label">Total Comments</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-bookmark"></i>
                </div>
                <div class="stat-number"><?= $bookmarks_count ?></div>
                <div class="stat-label">Bookmarks</div>
            </div>
            <!--
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-heart"></i>
                </div>
                <div class="stat-number"><?= $likes_count ?></div>
                <div class="stat-label">Likes Given</div>
            </div>
                    -->
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-eye"></i>
                </div>
                <div class="stat-number"><?= $user['profile_views'] ?></div>
                <div class="stat-label">Profile Views</div>
            </div>
        </div>

        <!-- User Details -->
        <div class="user-details-grid">
            <div class="detail-card">
                <h3><i class="fas fa-id-card"></i> Account Information</h3>
                <div class="detail-item">
                    <span class="detail-label">User ID</span>
                    <span class="detail-value">#<?= $user['id'] ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Account Created</span>
                    <span class="detail-value"><?= date('M d, Y', strtotime($user['created_at'])) ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Account Age</span>
                    <span class="detail-value">
                        <?= $account_age->y > 0 ? $account_age->y . ' years, ' : '' ?>
                        <?= $account_age->m > 0 ? $account_age->m . ' months' : 'Less than a month' ?>
                    </span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Last Updated</span>
                    <span class="detail-value"><?= date('M d, Y H:i', strtotime($user['updated_at'])) ?></span>
                </div>
            </div>
            
            <div class="detail-card">
                <h3><i class="fas fa-sign-in-alt"></i> Login Activity</h3>
                <div class="detail-item">
                    <span class="detail-label">Last Login</span>
                    <span class="detail-value">
                        <?= !empty($user['last_login']) ? date('M d, Y H:i', strtotime($user['last_login'])) : 'Never' ?>
                    </span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Reset Token</span>
                    <span class="detail-value">
                        <?= !empty($user['reset_token']) ? 'Active' : 'None' ?>
                    </span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Reset Expires</span>
                    <span class="detail-value">
                        <?= !empty($user['reset_expires']) ? date('M d, Y H:i', strtotime($user['reset_expires'])) : 'N/A' ?>
                    </span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Email Verified</span>
                    <span class="detail-value">
                        <?= $user['email_verified'] ? 'Yes' : 'No' ?>
                    </span>
                </div>
            </div>
            
            <div class="detail-card">
                <h3><i class="fas fa-address-book"></i> Contact Information</h3>
                <?php if(!empty($user['phone'])): ?>
                    <div class="detail-item">
                        <span class="detail-label">Phone Number</span>
                        <span class="detail-value"><?= $phone_formatted ?></span>
                    </div>
                <?php endif; ?>
                <div class="detail-item">
                    <span class="detail-label">Email Address</span>
                    <span class="detail-value"><?= htmlspecialchars($user['email']) ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Profile Picture</span>
                    <span class="detail-value"><?= htmlspecialchars($user['profile_picture']) ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Profile Views</span>
                    <span class="detail-value"><?= $user['profile_views'] ?></span>
                </div>
            </div>
        </div>

        <!-- Recent Comments -->
        <div class="activity-section">
            <div class="section-header">
                <h3><i class="fas fa-comments"></i> Recent Comments (<?= $comments_count ?> total)</h3>
                <a href="manage-comments.php?id=<?= $user['id'] ?>" class="btn btn-sm btn-info">
                    <i class="fas fa-list"></i> View All
                </a>
            </div>
            
            <?php if($recent_comments->num_rows > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>News Article</th>
                                <th>Comment</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($comment = $recent_comments->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?= !empty($comment['news_title']) ? htmlspecialchars($comment['news_title']) : '<em>News deleted</em>' ?>
                                </td>
                                <td style="max-width: 300px;">
                                    <div style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        <?= htmlspecialchars($comment['comment']) ?>
                                    </div>
                                </td>
                                <!--
                                <td><?= date('M d, Y', strtotime($comment['created_at'])) ?></td>
                                <td>
                                    <?php if($comment['status'] == 'approved'): ?>
                                        <span class="badge badge-success">Approved</span>
                                    <?php elseif($comment['status'] == 'pending'): ?>
                                        <span class="badge badge-warning">Pending</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Rejected</span>
                                    <?php endif; ?>
                                </td>-->
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: var(--forest-text-light);">
                    <i class="fas fa-comment-slash fa-2x" style="margin-bottom: 15px; opacity: 0.3;"></i>
                    <p>No comments yet</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent Bookmarks -->
        <div class="activity-section">
            <div class="section-header">
                <h3><i class="fas fa-bookmark"></i> Recent Bookmarks (<?= $bookmarks_count ?> total)</h3>
                <a href="manage-bookmarks.php?id=<?= $user['id'] ?>" class="btn btn-sm btn-info">
                    <i class="fas fa-list"></i> View All
                </a>
            </div>
            
            <?php if($recent_bookmarks->num_rows > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>News Title</th>
                                <th>Category</th>
                                <th>Bookmarked On</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody><?php while($bookmark = $recent_bookmarks->fetch_assoc()): ?>
<tr>
    <td><?= htmlspecialchars($bookmark['title'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
    
    <td>
        <span class="badge badge-info">
            <?= htmlspecialchars($bookmark['category'] ?? '', ENT_QUOTES, 'UTF-8') ?>
        </span>
    </td>
    
    <td>
        <?= !empty($bookmark['created_at']) 
            ? date('M d, Y', strtotime($bookmark['created_at'])) 
            : '' ?>
    </td>
    
    <td>
        <a href="view-news.php?id=<?= $bookmark['news_id'] ?? 0 ?>" 
           target="_blank" 
           class="btn btn-sm" 
           style="background: var(--forest-light); color: white; padding: 4px 8px;">
            <i class="fas fa-external-link-alt"></i> View
        </a>
    </td>
</tr>
<?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: var(--forest-text-light);">
                    <i class="fas fa-bookmark fa-2x" style="margin-bottom: 15px; opacity: 0.3;"></i>
                    <p>No bookmarks yet</p>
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

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Escape to go back
            if(e.key === 'Escape') {
                window.location.href = 'manage-admins.php';
            }
            // Ctrl+B to go back
            if(e.ctrlKey && e.key === 'b') {
                window.location.href = 'manage-admins.php';
            }
        });

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            console.log('User Details Page Loaded');
            
            // Add loading animation to buttons
            document.querySelectorAll('.btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    if(this.classList.contains('btn-danger')) {
                        // Already have confirmation on delete button
                        return;
                    }
                    const icon = this.querySelector('i');
                    if(icon) {
                        const originalClass = icon.className;
                        icon.className = 'fas fa-spinner fa-spin';
                        setTimeout(() => {
                            icon.className = originalClass;
                        }, 500);
                    }
                });
            });
        });
    </script>
</body>
</html>