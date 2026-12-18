<?php
require_once __DIR__ . '/../config/database.php';
session_start();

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
$active_tab = 'notifications';

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = "Invalid security token. Please refresh the page and try again.";
    } elseif (isset($_POST['update_notifications'])) {
        $active_tab = 'notifications';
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
        $update->close();
    } elseif (isset($_POST['update_privacy'])) {
        $active_tab = 'privacy';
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
        $update->close();
    }
}

// Refresh author data
$author_query->execute();
$author = $author_query->get_result()->fetch_assoc();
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
        <!-- Unified Forest Green Hero Header -->
        <div class="nh-page-hero">
            <div>
                <span class="nh-hero-pill"><i class="fas fa-cog"></i> Studio Preferences</span>
                <h1>Writer Settings</h1>
                <p>Manage your editorial notifications and public byline display privacy.</p>
            </div>
            <div class="nh-hero-actions">
                <a href="profile.php" class="nh-hero-btn"><i class="fas fa-user-circle"></i> Profile</a>
                <a href="dashboard.php" class="nh-hero-btn nh-hero-btn-solid"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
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
                    <i class="fas fa-user-shield me-2"></i>Display Privacy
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
                                        ðŸŒ Public (Everyone can see your profile)
                                    </option>
                                    <option value="registered" <?php echo ($author['profile_visibility'] ?? 'public') == 'registered' ? 'selected' : ''; ?>>
                                        ðŸ‘¥ Registered Users Only
                                    </option>
                                    <option value="private" <?php echo ($author['profile_visibility'] ?? 'public') == 'private' ? 'selected' : ''; ?>>
                                        ðŸ”’ Private (Only you can see your profile)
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

                    <!-- Editorial Governance Notice -->
                    <div class="mt-5 p-4 rounded-3" style="background: #F0F7F1; border: 1px solid #cce3d0;">
                        <h5 class="mb-2 fw-semibold" style="color: #134E5E;">
                            <i class="fas fa-user-shield me-2 text-success"></i>Editorial Security &amp; Account Governance
                        </h5>
                        <p class="text-muted mb-2">
                            Account security policies, data backups, and contributor lifecycle actions are centrally managed by NewsHub Administrators.
                            You can update your login password anytime from <a href="profile.php#password-section" style="color:#134E5E;font-weight:700;">Profile &rarr; Password</a>.
                        </p>
                        <small class="text-muted">
                            Need assistance? Contact the Editorial Desk at <strong>editorial@newshub.in</strong> or <strong>+91 22 4890 1201</strong>.
                        </small>
                    </div>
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
        
        // Form submissions with loading (skip overlay on file download form)
        let formChanged = false;
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                formChanged = false;
                if (this.id !== 'exportForm') {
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
            
            // Restore active tab after form submit
            const initialTab = <?= json_encode($active_tab) ?>;
            if (initialTab && initialTab !== 'notifications') {
                const trigger = document.getElementById(initialTab + '-tab');
                if (trigger && window.bootstrap) {
                    new bootstrap.Tab(trigger).show();
                }
            }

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