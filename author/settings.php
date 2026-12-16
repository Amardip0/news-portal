<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Check if author is logged in and active/approved
$authorRow = require_author_auth($conn, 'login.php');
$author_id = (int)$authorRow['id'];

// Get author details
$author_query = $conn->prepare("SELECT * FROM authors WHERE id = ? LIMIT 1");
$author_query->bind_param("i", $author_id);
$author_query->execute();
$author = $author_query->get_result()->fetch_assoc();

if (!$author) {
    header("Location: logout.php");
    exit;
}

$error = '';
$success = '';
$validation_errors = [];

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = "Invalid security token. Please refresh the page and try again.";
    } elseif (isset($_POST['update_notifications'])) {
        $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
        $comment_notifications = isset($_POST['comment_notifications']) ? 1 : 0;
        $article_approval_notifications = isset($_POST['article_approval_notifications']) ? 1 : 0;
        $weekly_digest = isset($_POST['weekly_digest']) ? 1 : 0;
        $promotional_emails = isset($_POST['promotional_emails']) ? 1 : 0;

        $update = $conn->prepare("
            UPDATE authors
            SET email_notifications = ?,
                comment_notifications = ?,
                article_approval_notifications = ?,
                weekly_digest = ?,
                promotional_emails = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $update->bind_param("iiiiii", $email_notifications, $comment_notifications,
                           $article_approval_notifications, $weekly_digest, $promotional_emails, $author_id);

        if ($update->execute()) {
            $success = "Notification settings updated successfully!";
        } else {
            $error = "Failed to update notification settings.";
        }
    } elseif (isset($_POST['update_privacy'])) {
        $allowedVisibility = ['public', 'registered', 'private'];
        $profile_visibility = in_array($_POST['profile_visibility'] ?? 'public', $allowedVisibility, true)
            ? $_POST['profile_visibility']
            : 'public';
        $show_email = isset($_POST['show_email']) ? 1 : 0;
        $show_phone = isset($_POST['show_phone']) ? 1 : 0;
        $show_articles_count = isset($_POST['show_articles_count']) ? 1 : 0;
        $show_last_seen = isset($_POST['show_last_seen']) ? 1 : 0;

        $update = $conn->prepare("
            UPDATE authors
            SET profile_visibility = ?,
                show_email = ?,
                show_phone = ?,
                show_articles_count = ?,
                show_last_seen = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $update->bind_param("siiiii", $profile_visibility, $show_email, $show_phone,
                           $show_articles_count, $show_last_seen, $author_id);

        if ($update->execute()) {
            $success = "Privacy settings updated successfully!";
        } else {
            $error = "Failed to update privacy settings.";
        }
    } elseif (isset($_POST['update_security'])) {
        $session_timeout = (int)($_POST['session_timeout'] ?? 60);
        if (!in_array($session_timeout, [30, 60, 120, 240, 480], true)) {
            $session_timeout = 60;
        }
        $login_attempts = max(3, min(10, (int)($_POST['login_attempts'] ?? 5)));
        $two_factor_auth = isset($_POST['two_factor_auth']) ? 1 : 0;

        $update = $conn->prepare("
            UPDATE authors
            SET session_timeout = ?,
                login_attempts = ?,
                two_factor_auth = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $update->bind_param("iiii", $session_timeout, $login_attempts, $two_factor_auth, $author_id);

        if ($update->execute()) {
            $success = "Security settings updated successfully!";
        } else {
            $error = "Failed to update security settings.";
        }
    } elseif (isset($_POST['terminate_sessions'])) {
        if (table_exists($conn, 'author_sessions')) {
            $curSid = session_id();
            $term = $conn->prepare("DELETE FROM author_sessions WHERE author_id = ? AND session_id != ?");
            $term->bind_param("is", $author_id, $curSid);
            $term->execute();
        }
        $success = "All other sessions have been terminated!";
    } elseif (isset($_POST['export_data'])) {
        $export_type = trim((string)($_POST['export_type'] ?? 'json'));
        if (!in_array($export_type, ['json', 'csv', 'pdf'], true)) {
            $error = "Please select a valid export format.";
        } else {
            if (table_exists($conn, 'data_exports')) {
                $exp = $conn->prepare("INSERT INTO data_exports (author_id, export_type, status, requested_at) VALUES (?, ?, 'pending', NOW())");
                $exp->bind_param("is", $author_id, $export_type);
                $exp->execute();
            }
            $success = "Your data export request (" . strtoupper($export_type) . ") has been queued.";
        }
    } elseif (isset($_POST['deactivate_account'])) {
        $confirm = trim((string)($_POST['confirm_deactivate'] ?? ''));
        $password = (string)($_POST['current_password'] ?? '');

        if ($confirm !== 'DELETE') {
            $validation_errors['confirm_deactivate'] = "Please type 'DELETE' exactly to confirm";
        }

        if ($password === '') {
            $validation_errors['current_password'] = "Current password is required";
        } elseif (!password_verify($password, $author['password'])) {
            $validation_errors['current_password'] = "Current password is incorrect";
        }

        if (empty($validation_errors)) {
            $deactivate = $conn->prepare("
                UPDATE authors
                SET author_status = 'suspended',
                    deactivated_at = NOW(),
                    updated_at = NOW()
                WHERE id = ?
            ");
            $deactivate->bind_param("i", $author_id);

            if ($deactivate->execute()) {
                if (table_exists($conn, 'author_sessions')) {
                    $delSess = $conn->prepare("DELETE FROM author_sessions WHERE author_id = ?");
                    $delSess->bind_param("i", $author_id);
                    $delSess->execute();
                }

                unset(
                    $_SESSION['author_id'],
                    $_SESSION['author_name'],
                    $_SESSION['author_email'],
                    $_SESSION['author_status'],
                    $_SESSION['author_role'],
                    $_SESSION['profile_pic']
                );
                if (empty($_SESSION)) {
                    session_destroy();
                }
                header("Location: login.php?message=" . urlencode("Account deactivated successfully"));
                exit;
            } else {
                $error = "Failed to deactivate account.";
            }
        } else {
            $error = "Please fix the validation errors below.";
        }
    }
}

// Refresh author data
$author_query->execute();
$author = $author_query->get_result()->fetch_assoc();

// Active sessions count
$active_sessions = 1;
if (table_exists($conn, 'author_sessions')) {
    $sessStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM author_sessions WHERE author_id = ?");
    $sessStmt->bind_param("i", $author_id);
    $sessStmt->execute();
    $active_sessions = max(1, (int)($sessStmt->get_result()->fetch_assoc()['cnt'] ?? 1));
}

// Get login history (fallback safe if user_id is used)
$loginStmt = $conn->prepare("SELECT * FROM login_history WHERE user_id = ? ORDER BY login_time DESC LIMIT 10");
$loginStmt->bind_param("i", $author_id);
$loginStmt->execute();
$login_history = $loginStmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings - Author Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            --shadow: 0 4px 20px rgba(19, 78, 94, 0.1);
            --radius: 12px;
            --danger: #dc3545;
            --success: #198754;
            --warning: #ffc107;
        }
        
        body {
            background: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }
        
        .main-content {
            margin-left: 280px;
            padding: 2rem;
            min-height: 100vh;
        }
        
        /* Validation Styles */
        .is-invalid {
            border-color: var(--danger) !important;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23dc3545'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23dc3545' stroke='none'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right calc(0.375em + 0.1875rem) center;
            background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
            padding-right: 2.5rem;
        }
        
        .invalid-feedback {
            display: block;
            color: var(--danger);
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
        
        /* Header */
        .header {
            background: var(--white);
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
            border-left: 5px solid var(--light-green);
            position: relative;
            overflow: hidden;
        }
        
        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-bg);
        }
        
        /* Settings Tabs */
        .settings-tabs .nav-link {
            color: var(--text-dark);
            background: transparent;
            border: 2px solid transparent;
            border-radius: var(--radius);
            padding: 0.75rem 1.5rem;
            margin-right: 0.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .settings-tabs .nav-link:hover {
            background: rgba(113, 178, 128, 0.1);
            border-color: var(--light-green);
        }
        
        .settings-tabs .nav-link.active {
            background: var(--gradient-bg);
            color: var(--white);
            border-color: var(--dark-green);
            box-shadow: 0 4px 12px rgba(19, 78, 94, 0.2);
        }
        
        /* Settings Cards */
        .settings-card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 2rem;
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
            border: 1px solid rgba(19, 78, 94, 0.1);
            position: relative;
            overflow: hidden;
        }
        
        .settings-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-bg);
        }
        
        .card-header {
            background: var(--gradient-bg);
            color: var(--white);
            border-bottom: none;
            padding: 1.25rem 1.5rem;
            font-weight: 600;
            border-radius: var(--radius) var(--radius) 0 0 !important;
        }
        
        /* Form Controls */
        .form-check-input:checked {
            background-color: var(--light-green);
            border-color: var(--light-green);
        }
        
        .form-check-input:focus {
            border-color: var(--light-green);
            box-shadow: 0 0 0 0.25rem rgba(113, 178, 128, 0.25);
        }
        
        .form-select:focus {
            border-color: var(--light-green);
            box-shadow: 0 0 0 0.25rem rgba(113, 178, 128, 0.25);
        }
        
        /* Buttons */
        .btn-save {
            background: var(--gradient-bg);
            border: none;
            color: var(--white);
            padding: 0.75rem 2rem;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(19, 78, 94, 0.2);
        }
        
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(19, 78, 94, 0.3);
            color: var(--white);
        }
        
        /* Danger Zone */
        .danger-zone {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            border: 2px solid #fecaca;
            border-radius: var(--radius);
            padding: 2rem;
        }
        
        /* Session List */
        .session-item {
            background: var(--white);
            border-radius: var(--radius);
            padding: 1rem;
            margin-bottom: 0.75rem;
            border: 1px solid rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }
        
        .session-item:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }
        
        .session-current {
            border-left: 4px solid var(--success);
        }
        
        .session-other {
            border-left: 4px solid var(--warning);
        }
        
        /* Security Badges */
        .security-badge {
            padding: 0.25rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .badge-enabled {
            background: rgba(25, 135, 84, 0.1);
            color: var(--success);
        }
        
        .badge-disabled {
            background: rgba(108, 117, 125, 0.1);
            color: #6c757d;
        }
        
        /* Loading Spinner */
        .loading-spinner {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        
        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: var(--light-green);
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .settings-tabs .nav-link {
                width: 100%;
                margin-bottom: 0.5rem;
                text-align: center;
            }
            
            .settings-card {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>

  <!-- Include Sidebar -->
    <?php include __DIR__ . '/../includes/author-sidebar.php'; ?>  

    
    <!-- Loading Spinner -->
    <div class="loading-spinner" id="loadingSpinner">
        <div class="spinner"></div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h2 fw-bold mb-2" style="color: var(--text-dark);">
                        <i class="fas fa-cog me-2"></i>Account Settings
                    </h1>
                    <p class="text-muted mb-0">Manage your account preferences, privacy, and security</p>
                </div>
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <small class="text-muted d-block">Active Sessions</small>
                        <span class="badge bg-info"><?php echo (int)$active_sessions; ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Alerts -->
        <?php if($error && empty($validation_errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo e($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo e($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if(!empty($validation_errors)): ?>
            <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Please fix the following errors:</strong>
                <ul class="mb-0 mt-1">
                    <?php foreach($validation_errors as $field => $message): ?>
                        <li><?php echo htmlspecialchars($message); ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Settings Tabs -->
        <ul class="nav settings-tabs mb-4" id="settingsTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="notifications-tab" data-bs-toggle="tab" 
                        data-bs-target="#notifications" type="button">
                    <i class="fas fa-bell me-2"></i>Notifications
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="privacy-tab" data-bs-toggle="tab" 
                        data-bs-target="#privacy" type="button">
                    <i class="fas fa-user-shield me-2"></i>Privacy
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="security-tab" data-bs-toggle="tab" 
                        data-bs-target="#security" type="button">
                    <i class="fas fa-lock me-2"></i>Security
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="danger-tab" data-bs-toggle="tab" 
                        data-bs-target="#danger" type="button">
                    <i class="fas fa-exclamation-triangle me-2"></i>Danger Zone
                </button>
            </li>
        </ul>
        
        <!-- Tab Content -->
        <div class="tab-content" id="settingsTabContent">
            <!-- Notifications Tab -->
            <div class="tab-pane fade show active" id="notifications" role="tabpanel">
                <div class="settings-card">
                    <h4 class="mb-4"><i class="fas fa-bell me-2"></i>Notification Settings</h4>
                    
                    <form method="POST" id="notificationsForm">
                        <?php echo csrf_field(); ?>
                        <div class="mb-4">
                            <h5 class="mb-3 fw-semibold">Email Notifications</h5>
                            
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" id="email_notifications" 
                                       name="email_notifications" value="1" 
                                       <?php echo ($author['email_notifications'] ?? 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-medium" for="email_notifications">
                                    All Email Notifications
                                </label>
                                <small class="text-muted d-block mt-1">
                                    Receive all email notifications from the platform
                                </small>
                            </div>
                            
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" id="comment_notifications" 
                                       name="comment_notifications" value="1"
                                       <?php echo ($author['comment_notifications'] ?? 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-medium" for="comment_notifications">
                                    New Comment Alerts
                                </label>
                                <small class="text-muted d-block mt-1">
                                    Get notified when someone comments on your articles
                                </small>
                            </div>
                            
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" id="article_approval_notifications" 
                                       name="article_approval_notifications" value="1"
                                       <?php echo ($author['article_approval_notifications'] ?? 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-medium" for="article_approval_notifications">
                                    Article Status Updates
                                </label>
                                <small class="text-muted d-block mt-1">
                                    Get notified when your articles are approved or rejected
                                </small>
                            </div>
                            
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" id="weekly_digest" 
                                       name="weekly_digest" value="1"
                                       <?php echo ($author['weekly_digest'] ?? 0) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-medium" for="weekly_digest">
                                    Weekly Digest
                                </label>
                                <small class="text-muted d-block mt-1">
                                    Receive weekly summary of your article performance
                                </small>
                            </div>
                            
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" id="promotional_emails" 
                                       name="promotional_emails" value="1"
                                       <?php echo ($author['promotional_emails'] ?? 0) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-medium" for="promotional_emails">
                                    Promotional Emails
                                </label>
                                <small class="text-muted d-block mt-1">
                                    Receive updates about new features and platform news
                                </small>
                            </div>
                        </div>
                        
                        <div class="alert alert-info border-0">
                            <i class="fas fa-info-circle me-2"></i>
                            Notification preferences are updated in real-time. 
                            You can change these settings anytime.
                        </div>
                        
                        <div class="mt-4">
                            <button type="submit" name="update_notifications" class="btn-save">
                                <i class="fas fa-save me-2"></i>Save Notification Settings
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Privacy Tab -->
            <div class="tab-pane fade" id="privacy" role="tabpanel">
                <div class="settings-card">
                    <h4 class="mb-4"><i class="fas fa-user-shield me-2"></i>Privacy Settings</h4>
                    
                    <form method="POST" id="privacyForm">
                        <?php echo csrf_field(); ?>
                        <div class="mb-4">
                            <h5 class="mb-3 fw-semibold">Profile Visibility</h5>
                            <div class="mb-3">
                                <label class="form-label fw-medium mb-2">Who can see your profile?</label>
                                <select class="form-select" name="profile_visibility" id="profileVisibility">
                                    <option value="public" <?php echo ($author['profile_visibility'] ?? 'public') == 'public' ? 'selected' : ''; ?>>
                                        🌍 Public (Everyone can see your profile)
                                    </option>
                                    <option value="registered" <?php echo ($author['profile_visibility'] ?? 'public') == 'registered' ? 'selected' : ''; ?>>
                                        👥 Registered Users Only
                                    </option>
                                    <option value="private" <?php echo ($author['profile_visibility'] ?? 'public') == 'private' ? 'selected' : ''; ?>>
                                        🔒 Private (Only you can see your profile)
                                    </option>
                                </select>
                                <small class="text-muted mt-1 d-block" id="visibilityDescription">
                                    <?php echo ($author['profile_visibility'] ?? 'public') == 'public' 
                                        ? 'Your profile is visible to everyone including non-registered visitors' 
                                        : (($author['profile_visibility'] ?? 'public') == 'registered' 
                                            ? 'Your profile is only visible to registered users' 
                                            : 'Your profile is private and only visible to you'); ?>
                                </small>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <h5 class="mb-3 fw-semibold">Contact Information Privacy</h5>
                            
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" id="show_email" 
                                       name="show_email" value="1"
                                       <?php echo ($author['show_email'] ?? 0) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-medium" for="show_email">
                                    Show Email Address
                                </label>
                                <small class="text-muted d-block mt-1">
                                    Display your email address on your public profile
                                </small>
                            </div>
                            
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" id="show_phone" 
                                       name="show_phone" value="1"
                                       <?php echo ($author['show_phone'] ?? 0) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-medium" for="show_phone">
                                    Show Phone Number
                                </label>
                                <small class="text-muted d-block mt-1">
                                    Display your phone number on your public profile
                                </small>
                            </div>
                            
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" id="show_articles_count" 
                                       name="show_articles_count" value="1"
                                       <?php echo ($author['show_articles_count'] ?? 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-medium" for="show_articles_count">
                                    Show Articles Count
                                </label>
                                <small class="text-muted d-block mt-1">
                                    Display the number of articles you've published
                                </small>
                            </div>
                            
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" id="show_last_seen" 
                                       name="show_last_seen" value="1"
                                       <?php echo ($author['show_last_seen'] ?? 0) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-medium" for="show_last_seen">
                                    Show Last Seen Status
                                </label>
                                <small class="text-muted d-block mt-1">
                                    Display when you were last active on the platform
                                </small>
                            </div>
                        </div>
                        
                        <div class="alert alert-warning border-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Privacy Tip:</strong> We recommend keeping personal contact information private 
                            for security reasons.
                        </div>
                        
                        <div class="mt-4">
                            <button type="submit" name="update_privacy" class="btn-save">
                                <i class="fas fa-save me-2"></i>Save Privacy Settings
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Security Tab -->
            <div class="tab-pane fade" id="security" role="tabpanel">
                <div class="settings-card">
                    <h4 class="mb-4"><i class="fas fa-lock me-2"></i>Security Settings</h4>
                    
                    <!-- Password Section -->
                    <div class="mb-4">
                        <h5 class="mb-3 fw-semibold">Password Security</h5>
                        <div class="alert alert-info border-0 mb-3">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Last Password Change:</strong> 
                            <?php echo !empty($author['password_changed_at']) 
                                ? date('F j, Y', strtotime($author['password_changed_at'])) 
                                : 'Never changed'; ?>
                        </div>
                        <a href="profile.php#password-section" class="btn btn-outline-success">
                            <i class="fas fa-key me-2"></i>Change Password
                        </a>
                    </div>
                    
                    <!-- Two-Factor Authentication -->
                    <div class="mb-4">
                        <h5 class="mb-3 fw-semibold">Two-Factor Authentication</h5>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h6 class="mb-1">2FA Status</h6>
                                <span class="security-badge <?php echo ($author['two_factor_auth'] ?? 0) ? 'badge-enabled' : 'badge-disabled'; ?>">
                                    <?php echo ($author['two_factor_auth'] ?? 0) ? 'Enabled' : 'Disabled'; ?>
                                </span>
                            </div>
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" 
                                    data-bs-target="#twoFactorModal">
                                <i class="fas fa-shield-alt me-2"></i>
                                <?php echo ($author['two_factor_auth'] ?? 0) ? 'Manage 2FA' : 'Enable 2FA'; ?>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Session Management -->
                    <div class="mb-4">
                        <h5 class="mb-3 fw-semibold">Session Management</h5>
                        
                        <!-- Active Sessions -->
                        <div class="mb-3">
                            <h6 class="fw-medium mb-2">Active Sessions</h6>
                            <div class="session-item session-current">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-1">Current Session</h6>
                                        <small class="text-muted">
                                            <i class="fas fa-desktop me-1"></i> <?php echo e($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'); ?>
                                        </small>
                                    </div>
                                    <span class="badge bg-success">Active</span>
                                </div>
                                <small class="text-muted d-block mt-2">
                                    <i class="fas fa-clock me-1"></i> Started at: <?php echo date('g:i A'); ?>
                                </small>
                            </div>
                            
                            <?php if($active_sessions > 1): ?>
                                <div class="session-item session-other">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">Other Active Sessions</h6>
                                            <small class="text-muted">
                                                <?php echo ($active_sessions - 1); ?> other device(s)
                                            </small>
                                        </div>
                                        <form method="POST" class="d-inline">
                                            <?php echo csrf_field(); ?>
                                            <button type="submit" name="terminate_sessions" class="btn btn-sm btn-danger">
                                                <i class="fas fa-sign-out-alt me-1"></i> Terminate All
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Login History -->
                        <div>
                            <h6 class="fw-medium mb-2">Recent Login History</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Date & Time</th>
                                            <th>IP Address</th>
                                            <th>Device</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if($login_history->num_rows > 0): ?>
                                            <?php while($login = $login_history->fetch_assoc()):
                                                $isSuccessLogin = (($login['status'] ?? ($login['success'] ? 'success' : 'failed')) === 'success');
                                            ?>
                                            <tr>
                                                <td><?php echo date('M j, g:i A', strtotime($login['login_time'])); ?></td>
                                                <td><?php echo e($login['ip_address']); ?></td>
                                                <td><?php echo e(substr((string)$login['user_agent'], 0, 30)); ?>...</td>
                                                <td>
                                                    <span class="badge bg-<?php echo $isSuccessLogin ? 'success' : 'danger'; ?>">
                                                        <?php echo $isSuccessLogin ? 'Success' : 'Failed'; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4" class="text-center text-muted py-3">
                                                    No login history available
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Security Preferences -->
                    <div>
                        <h5 class="mb-3 fw-semibold">Security Preferences</h5>
                        <form method="POST" id="securityForm">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="two_factor_auth" value="<?php echo !empty($author['two_factor_auth']) ? '1' : '0'; ?>">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-medium mb-2">Session Timeout</label>
                                    <select class="form-select" name="session_timeout">
                                        <option value="30" <?php echo ($author['session_timeout'] ?? 60) == 30 ? 'selected' : ''; ?>>30 minutes</option>
                                        <option value="60" <?php echo ($author['session_timeout'] ?? 60) == 60 ? 'selected' : ''; ?>>1 hour</option>
                                        <option value="120" <?php echo ($author['session_timeout'] ?? 60) == 120 ? 'selected' : ''; ?>>2 hours</option>
                                        <option value="240" <?php echo ($author['session_timeout'] ?? 60) == 240 ? 'selected' : ''; ?>>4 hours</option>
                                        <option value="480" <?php echo ($author['session_timeout'] ?? 60) == 480 ? 'selected' : ''; ?>>8 hours</option>
                                    </select>
                                    <small class="text-muted">Automatically log out after inactivity</small>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-medium mb-2">Max Login Attempts</label>
                                    <select class="form-select" name="login_attempts">
                                        <option value="3" <?php echo ($author['login_attempts'] ?? 5) == 3 ? 'selected' : ''; ?>>3 attempts</option>
                                        <option value="5" <?php echo ($author['login_attempts'] ?? 5) == 5 ? 'selected' : ''; ?>>5 attempts</option>
                                        <option value="10" <?php echo ($author['login_attempts'] ?? 5) == 10 ? 'selected' : ''; ?>>10 attempts</option>
                                    </select>
                                    <small class="text-muted">Account lock after failed attempts</small>
                                </div>
                            </div>
                            
                            <div class="mt-3">
                                <button type="submit" name="update_security" class="btn-save">
                                    <i class="fas fa-save me-2"></i>Save Security Preferences
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Danger Zone Tab -->
            <div class="tab-pane fade" id="danger" role="tabpanel">
                <div class="danger-zone">
                    <h4 class="mb-4 text-danger"><i class="fas fa-exclamation-triangle me-2"></i>Danger Zone</h4>
                    
                    <!-- Data Export -->
                    <div class="mb-5">
                        <h5 class="mb-3 fw-semibold">Export Your Data</h5>
                        <p class="text-muted mb-3">
                            Download a copy of all your data including articles, comments, profile information, 
                            and activity history.
                        </p>
                        <form method="POST" id="exportForm">
                            <?php echo csrf_field(); ?>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-medium mb-2">Export Format</label>
                                    <select class="form-select" name="export_type" required>
                                        <option value="">Select Format</option>
                                        <option value="json">JSON Format</option>
                                        <option value="csv">CSV Format</option>
                                        <option value="pdf">PDF Report</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-medium mb-2">Data Range</label>
                                    <select class="form-select" name="data_range">
                                        <option value="all">All Time</option>
                                        <option value="last_year">Last Year</option>
                                        <option value="last_6_months">Last 6 Months</option>
                                        <option value="last_month">Last Month</option>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" name="export_data" class="btn btn-outline-primary">
                                <i class="fas fa-download me-2"></i>Request Data Export
                            </button>
                            <small class="text-muted d-block mt-2">
                                <i class="fas fa-info-circle me-1"></i>
                                You'll receive an email with download link within 24 hours
                            </small>
                        </form>
                    </div>
                    
                    <!-- Account Deactivation -->
                    <div>
                        <h5 class="mb-3 fw-semibold">Deactivate Account</h5>
                        <div class="alert alert-danger border-0 mb-4">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <strong>Warning:</strong> This action cannot be undone. Please read carefully before proceeding.
                        </div>
                        
                        <div class="mb-4">
                            <h6 class="fw-medium mb-2">What happens when you deactivate:</h6>
                            <ul class="text-muted">
                                <li>Your profile will be hidden from public view</li>
                                <li>All your articles will be unpublished</li>
                                <li>You won't be able to log in to your account</li>
                                <li>Your data will be kept for 30 days</li>
                                <li>You can reactivate within 30 days by contacting support</li>
                                <li>After 30 days, account deletion becomes permanent</li>
                            </ul>
                        </div>
                        
                        <form method="POST" id="deactivateForm" onsubmit="return validateDeactivation()">
                            <?php echo csrf_field(); ?>
                            <div class="mb-3">
                                <label class="form-label fw-medium mb-2">Current Password</label>
                                <div class="input-group">
                                    <input type="password" class="form-control <?php echo isset($validation_errors['current_password']) ? 'is-invalid' : ''; ?>" 
                                           name="current_password" id="currentPassword">
                                    <button class="btn btn-outline-secondary" type="button" 
                                            onclick="togglePassword('currentPassword', this)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="invalid-feedback" id="currentPasswordError">
                                    <?php echo $validation_errors['current_password'] ?? ''; ?>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label fw-medium mb-2">
                                    Type <code class="text-danger">DELETE</code> to confirm
                                </label>
                                <input type="text" class="form-control <?php echo isset($validation_errors['confirm_deactivate']) ? 'is-invalid' : ''; ?>" 
                                       name="confirm_deactivate" id="confirmDeactivate"
                                       placeholder="Type DELETE exactly as shown">
                                <div class="invalid-feedback" id="confirmDeactivateError">
                                    <?php echo $validation_errors['confirm_deactivate'] ?? ''; ?>
                                </div>
                            </div>
                            
                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" id="understandConsequences" required>
                                <label class="form-check-label fw-medium" for="understandConsequences">
                                    I understand the consequences and want to proceed with deactivation
                                </label>
                            </div>
                            
                            <button type="submit" name="deactivate_account" class="btn btn-danger" id="deactivateBtn">
                                <i class="fas fa-user-slash me-2"></i>Deactivate My Account
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Two-Factor Authentication Modal -->
    <div class="modal fade" id="twoFactorModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Two-Factor Authentication</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Two-factor authentication adds an extra layer of security to your account.</p>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        This feature is coming soon. Check back in our next update.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" disabled>Enable 2FA</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // DOM Elements
        const loadingSpinner = document.getElementById('loadingSpinner');
        
        // Show loading spinner
        function showLoading() {
            loadingSpinner.style.display = 'flex';
        }
        
        // Hide loading spinner
        function hideLoading() {
            loadingSpinner.style.display = 'none';
        }
        
        // Profile visibility description
        document.getElementById('profileVisibility').addEventListener('change', function() {
            const descriptions = {
                'public': 'Your profile is visible to everyone including non-registered visitors',
                'registered': 'Your profile is only visible to registered users',
                'private': 'Your profile is private and only visible to you'
            };
            document.getElementById('visibilityDescription').textContent = descriptions[this.value];
        });
        
        // Toggle password visibility
        function togglePassword(inputId, button) {
            const input = document.getElementById(inputId);
            const icon = button.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        // Account deactivation validation
        function validateDeactivation() {
            const currentPassword = document.getElementById('currentPassword');
            const confirmDeactivate = document.getElementById('confirmDeactivate');
            const understandConsequences = document.getElementById('understandConsequences');
            
            let isValid = true;
            
            // Validate password
            if (!currentPassword.value.trim()) {
                document.getElementById('currentPasswordError').textContent = 'Current password is required';
                currentPassword.classList.add('is-invalid');
                isValid = false;
            } else {
                currentPassword.classList.remove('is-invalid');
            }
            
            // Validate confirmation text
            if (confirmDeactivate.value !== 'DELETE') {
                document.getElementById('confirmDeactivateError').textContent = "Please type 'DELETE' exactly to confirm";
                confirmDeactivate.classList.add('is-invalid');
                isValid = false;
            } else {
                confirmDeactivate.classList.remove('is-invalid');
            }
            
            // Validate checkbox
            if (!understandConsequences.checked) {
                understandConsequences.classList.add('is-invalid');
                alert('Please confirm that you understand the consequences');
                isValid = false;
            } else {
                understandConsequences.classList.remove('is-invalid');
            }
            
            if (isValid) {
                const confirmation = confirm(
                    '⚠️ WARNING: Are you sure you want to deactivate your account?\n\n' +
                    'This action will:\n' +
                    '• Hide your profile and articles\n' +
                    '• Disable your login access\n' +
                    '• Allow reactivation within 30 days\n' +
                    '• Delete account permanently after 30 days\n\n' +
                    'This action cannot be undone!'
                );
                
                if (confirmation) {
                    showLoading();
                    return true;
                }
                return false;
            }
            
            return false;
        }
        
        // Form submissions with loading
        let formChanged = false;
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                formChanged = false;
                if (this.id !== 'deactivateForm') {
                    showLoading();
                }

                const requiredFields = this.querySelectorAll('[required]');
                let isValid = true;

                requiredFields.forEach(field => {
                    if (!field.value.trim() && field.type !== 'checkbox') {
                        isValid = false;
                        field.classList.add('is-invalid');
                    } else if (field.type === 'checkbox' && !field.checked) {
                        isValid = false;
                        field.classList.add('is-invalid');
                    } else {
                        field.classList.remove('is-invalid');
                    }
                });

                if (!isValid) {
                    e.preventDefault();
                    hideLoading();
                    alert('Please fill in all required fields');
                }
            });
        });

        // Initialize Bootstrap tooltips
        document.addEventListener('DOMContentLoaded', function() {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            setTimeout(() => {
                document.querySelectorAll('.alert').forEach(alert => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                });
            }, 5000);

            document.querySelectorAll('input, textarea, select').forEach(element => {
                element.addEventListener('input', () => formChanged = true);
                element.addEventListener('change', () => formChanged = true);
            });

            window.addEventListener('beforeunload', function(e) {
                if (formChanged) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
            
            // Smooth tab switching
            document.querySelectorAll('.settings-tabs .nav-link').forEach(tab => {
                tab.addEventListener('click', function() {
                    // Remove active class from all tabs
                    document.querySelectorAll('.settings-tabs .nav-link').forEach(t => {
                        t.classList.remove('active');
                    });
                    // Add active class to clicked tab
                    this.classList.add('active');
                });
            });
        });
    </script>
</body>
</html>