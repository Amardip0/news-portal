<?php
session_start();
require 'admin/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Get user data
$stmt = $conn->prepare("SELECT id, name, email, password FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    header("Location: logout.php");
    exit();
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validate current password
    if (!password_verify($current_password, $user['password'])) {
        $error = "Current password is incorrect!";
    } 
    // Validate new password strength
    elseif (strlen($new_password) < 8) {
        $error = "New password must be at least 8 characters long!";
    }
    elseif (!preg_match('/[A-Z]/', $new_password)) {
        $error = "New password must contain at least one uppercase letter!";
    }
    elseif (!preg_match('/[a-z]/', $new_password)) {
        $error = "New password must contain at least one lowercase letter!";
    }
    elseif (!preg_match('/[0-9]/', $new_password)) {
        $error = "New password must contain at least one number!";
    }
    // Check if new password matches confirmation
    elseif ($new_password !== $confirm_password) {
        $error = "New password and confirmation password do not match!";
    }
    // Check if new password is different from current password
    elseif (password_verify($new_password, $user['password'])) {
        $error = "New password must be different from current password!";
    }
    // If all validations pass, update password
    else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update_stmt->bind_param("si", $hashed_password, $user_id);
        
        if ($update_stmt->execute()) {
            $message = "Password changed successfully!";
            // Clear form fields
            $_POST = array();
        } else {
            $error = "Error updating password. Please try again.";
        }
        $update_stmt->close();
    }
}
$stmt->close();

function safeDisplay($data) {
    return htmlspecialchars($data ?? '');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - NewsHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --forest-green: #134E5E;
            --forest-dark: #0a2f3a;
            --forest-light: #71b280;
            --forest-accent: #11998e;
            --forest-mint: #a8d5b5;
            --forest-bg: #f0f7f1;
            --forest-card: #ffffff;
            --forest-border: #e8f5e9;
            --forest-success: #2ecc71;
            --forest-danger: #e74c3c;
            --forest-warning: #f39c12;
            --gradient-start: #134E5E;
            --gradient-end: #11998e;
            --box-shadow: 0 15px 35px rgba(19, 78, 94, 0.15);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, var(--forest-bg) 0%, #e8f5e9 100%);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: var(--forest-green);
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow-x: hidden;
        }
        
        /* Navigation */
        .navbar {
            background: linear-gradient(135deg, var(--forest-dark) 0%, var(--forest-green) 100%) !important;
            box-shadow: 0 4px 20px rgba(19, 78, 94, 0.3);
            padding: 0.8rem 0;
            position: relative;
            z-index: 1000;
            animation: slideDown 0.5s ease-out;
        }
        
        .navbar-brand {
            font-weight: 800;
            font-size: 1.5rem;
            color: white !important;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0.5rem 0;
            transition: var(--transition);
        }
        
        .navbar-brand:hover {
            transform: scale(1.05);
            color: var(--forest-mint) !important;
        }
        
        .navbar-nav .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 600;
            padding: 0.5rem 1rem;
            margin: 0 0.25rem;
            border-radius: 8px;
            transition: var(--transition);
            position: relative;
        }
        
        .navbar-nav .nav-link:hover {
            color: white !important;
            background: rgba(113, 178, 128, 0.2);
            transform: translateY(-2px);
        }
        
        .navbar-nav .nav-link.active {
            color: white !important;
            background: rgba(113, 178, 128, 0.3);
            position: relative;
        }
        
        .navbar-nav .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 50%;
            height: 2px;
            background: var(--forest-light);
            border-radius: 2px;
            animation: underlineGrow 0.3s ease-out;
        }
        
        @keyframes underlineGrow {
            from { width: 0; }
            to { width: 50%; }
        }
        
        @keyframes slideDown {
            from {
                transform: translateY(-100%);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        /* Password Header */
        .password-header {
            background: linear-gradient(135deg, var(--forest-green) 0%, var(--forest-dark) 100%);
            color: white;
            padding: 3rem 0;
            margin-bottom: 2.5rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(19, 78, 94, 0.2);
            animation: headerAppear 0.8s ease-out;
        }
        
        @keyframes headerAppear {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .password-header h1 {
            font-weight: 800;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }
        
        .password-header .lead {
            color: var(--forest-mint);
            font-size: 1.1rem;
            font-weight: 500;
        }
        
        /* Form Container */
        .main-content {
            flex: 1;
            position: relative;
            z-index: 1;
            padding-bottom: 3rem;
        }
        
        .form-container {
            background: var(--forest-card);
            border-radius: 20px;
            box-shadow: var(--box-shadow);
            padding: 2.5rem;
            margin-bottom: 2rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            border: 2px solid var(--forest-border);
            position: relative;
            overflow: hidden;
            animation: formAppear 0.8s ease-out;
        }
        
        @keyframes formAppear {
            from {
                opacity: 0;
                transform: translateY(30px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        .form-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, var(--forest-green) 0%, var(--forest-light) 100%);
        }
        
        .section-title {
            position: relative;
            padding-bottom: 0.75rem;
            margin-bottom: 2rem;
            font-weight: 700;
            color: var(--forest-green);
            text-align: center;
            font-size: 1.5rem;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: linear-gradient(90deg, var(--forest-green), var(--forest-light));
            border-radius: 2px;
            animation: lineGrow 0.8s ease-out;
        }
        
        @keyframes lineGrow {
            from { width: 0; }
            to { width: 100px; }
        }
        
        /* Form Elements */
        .form-group {
            margin-bottom: 1.8rem;
            position: relative;
            animation: formGroupAppear 0.6s ease-out forwards;
            opacity: 0;
            transform: translateY(10px);
        }
        
        @keyframes formGroupAppear {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .form-group:nth-child(1) { animation-delay: 0.1s; }
        .form-group:nth-child(2) { animation-delay: 0.2s; }
        .form-group:nth-child(3) { animation-delay: 0.3s; }
        
        .form-label {
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--forest-green);
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
        }
        
        .form-label i {
            color: var(--forest-light);
            font-size: 1.1rem;
        }
        
        .password-input-group {
            position: relative;
        }
        
        .form-control {
            border-radius: 12px;
            padding: 0.85rem 3rem 0.85rem 1.2rem;
            border: 2px solid var(--forest-border);
            transition: var(--transition);
            font-size: 1rem;
            background: white;
            color: var(--forest-green);
            font-weight: 500;
            width: 100%;
            position: relative;
            z-index: 1;
        }
        
        .form-control:focus {
            border-color: var(--forest-light);
            box-shadow: 0 0 0 4px rgba(113, 178, 128, 0.2);
            transform: translateY(-2px);
            outline: none;
        }
        
        .form-control:hover {
            border-color: var(--forest-light);
            background: rgba(113, 178, 128, 0.02);
        }
        
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--forest-light);
            cursor: pointer;
            font-size: 1.2rem;
            transition: var(--transition);
            padding: 8px;
            border-radius: 50%;
            z-index: 2;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .password-toggle:hover {
            color: var(--forest-green);
            background: rgba(113, 178, 128, 0.1);
            transform: translateY(-50%) scale(1.1);
        }
        
        .password-toggle:active {
            transform: translateY(-50%) scale(0.95);
        }
        
        /* Password Strength */
        .password-strength-container {
            margin-top: 8px;
            height: 8px;
            border-radius: 4px;
            background: var(--forest-border);
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0;
            transition: width 0.3s ease, background 0.3s ease;
            border-radius: 4px;
        }
        
        .strength-weak { background: var(--forest-danger); }
        .strength-fair { background: var(--forest-warning); }
        .strength-good { background: #3498db; }
        .strength-strong { background: var(--forest-success); }
        
        /* Password Requirements */
        .password-requirements {
            font-size: 0.9rem;
            margin-top: 1rem;
            padding: 1rem;
            background: rgba(240, 247, 241, 0.8);
            border-radius: 12px;
            border-left: 4px solid var(--forest-light);
            backdrop-filter: blur(10px);
        }
        
        .requirement {
            display: flex;
            align-items: center;
            margin-bottom: 0.5rem;
            padding: 0.3rem 0.5rem;
            border-radius: 6px;
            transition: all 0.3s ease;
        }
        
        .requirement i {
            margin-right: 0.8rem;
            font-size: 0.9rem;
            width: 18px;
            text-align: center;
        }
        
        .requirement.valid {
            color: var(--forest-success);
            background: rgba(46, 204, 113, 0.1);
            transform: translateX(5px);
        }
        
        .requirement.valid i {
            color: var(--forest-success);
        }
        
        .requirement.invalid {
            color: var(--forest-danger);
            background: rgba(231, 76, 60, 0.05);
        }
        
        .requirement.invalid i {
            color: var(--forest-danger);
        }
        
        /* Password Match */
        .password-match {
            font-size: 0.9rem;
            font-weight: 600;
            margin-top: 0.8rem;
            padding: 0.8rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .password-match.match-success {
            background: rgba(46, 204, 113, 0.1);
            color: var(--forest-success);
            border-left: 3px solid var(--forest-success);
        }
        
        .password-match.match-error {
            background: rgba(231, 76, 60, 0.1);
            color: var(--forest-danger);
            border-left: 3px solid var(--forest-danger);
        }
        
        /* Buttons */
        .password-actions {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            justify-content: center;
            margin-top: 2rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--forest-green) 0%, var(--forest-dark) 100%);
            border: none;
            border-radius: 12px;
            padding: 0.85rem 2rem;
            font-weight: 700;
            font-size: 1rem;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            box-shadow: 0 6px 20px rgba(19, 78, 94, 0.3);
            min-width: 180px;
        }
        
        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: 0.5s;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(19, 78, 94, 0.4);
        }
        
        .btn-primary:hover::before {
            left: 100%;
        }
        
        .btn-primary:active {
            transform: translateY(-1px);
        }
        
        .btn-outline-secondary {
            border: 2px solid var(--forest-light);
            border-radius: 12px;
            padding: 0.85rem 2rem;
            font-weight: 700;
            font-size: 1rem;
            transition: var(--transition);
            color: var(--forest-light);
            background: transparent;
            min-width: 180px;
        }
        
        .btn-outline-secondary:hover {
            background: var(--forest-light);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(113, 178, 128, 0.3);
        }
        
        .btn-outline-secondary:active {
            transform: translateY(-1px);
        }
        
        /* Loading State */
        .btn-loading {
            position: relative;
            cursor: wait;
            opacity: 0.8;
        }
        
        .btn-loading .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
            margin-right: 8px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Alerts */
        .alert {
            border-radius: 12px;
            border: none;
            box-shadow: var(--box-shadow);
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
            animation: alertSlide 0.5s ease-out;
            position: relative;
            overflow: hidden;
        }
        
        @keyframes alertSlide {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        .alert-success {
            background: linear-gradient(135deg, rgba(46, 204, 113, 0.1), rgba(46, 204, 113, 0.05));
            border-left: 4px solid var(--forest-success);
            color: var(--forest-green);
        }
        
        .alert-danger {
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.1), rgba(231, 76, 60, 0.05));
            border-left: 4px solid var(--forest-danger);
            color: var(--forest-green);
        }
        
        /* Security Tips */
        .security-tips {
            background: linear-gradient(135deg, white, rgba(240, 247, 241, 0.9));
            border-radius: 15px;
            padding: 1.8rem;
            border: 2px dashed var(--forest-light);
            margin-top: 2rem;
            animation: tipsAppear 1s ease-out;
            box-shadow: var(--box-shadow);
        }
        
        @keyframes tipsAppear {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .security-tips h5 {
            color: var(--forest-green);
            font-weight: 700;
            margin-bottom: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.2rem;
        }
        
        .security-tips ul {
            margin-bottom: 0;
            padding-left: 1.5rem;
        }
        
        .security-tips li {
            margin-bottom: 0.8rem;
            color: var(--forest-green);
            position: relative;
            list-style-type: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .security-tips li i {
            color: var(--forest-light);
            font-size: 1rem;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .form-container {
                padding: 1.5rem;
                margin: 1rem;
            }
            
            .password-actions {
                flex-direction: column;
            }
            
            .password-actions .btn {
                width: 100%;
                min-width: auto;
            }
            
            .password-header {
                padding: 2rem 0;
            }
            
            .password-header h1 {
                font-size: 2rem;
            }
            
            .navbar-nav {
                background: linear-gradient(135deg, var(--forest-dark) 0%, var(--forest-green) 100%);
                padding: 1rem;
                border-radius: 10px;
                margin-top: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-newspaper"></i> NewsHub
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php"><i class="fas fa-home me-1"></i> Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="profile.php"><i class="fas fa-user me-1"></i> Profile</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="change-password.php"><i class="fas fa-key me-1"></i> Change Password</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i> Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Password Header -->
    <div class="password-header">
        <div class="container text-center">
            <h1><i class="fas fa-lock me-2"></i>Change Password</h1>
            <p class="lead">Secure your account with a new password</p>
        </div>
    </div>

    <div class="container main-content">
        <!-- Messages -->
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-center">
                    <i class="fas fa-check-circle me-2 fs-4"></i>
                    <div class="fw-bold"><?php echo htmlspecialchars($message); ?></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-center">
                    <i class="fas fa-exclamation-triangle me-2 fs-4"></i>
                    <div class="fw-bold"><?php echo htmlspecialchars($error); ?></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="form-container">
                    <h3 class="section-title">
                        <i class="fas fa-shield-alt me-2"></i>Password Security
                    </h3>
                    
                    <form method="POST" action="" id="passwordForm">
                        <input type="hidden" name="change_password" value="1">
                        
                        <div class="form-group">
                            <label for="current_password" class="form-label">
                                <i class="fas fa-key"></i> Current Password
                            </label>
                            <div class="password-input-group">
                                <input type="password" 
                                       class="form-control" 
                                       id="current_password" 
                                       name="current_password" 
                                       required 
                                       autocomplete="current-password"
                                       placeholder="Enter your current password">
                                <button type="button" class="password-toggle" onclick="togglePassword('current_password', this)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="new_password" class="form-label">
                                <i class="fas fa-lock"></i> New Password
                            </label>
                            <div class="password-input-group">
                                <input type="password" 
                                       class="form-control" 
                                       id="new_password" 
                                       name="new_password" 
                                       required 
                                       autocomplete="new-password" 
                                       onkeyup="checkPasswordStrength()"
                                       oninput="checkPasswordStrength()"
                                       placeholder="Enter your new password">
                                <button type="button" class="password-toggle" onclick="togglePassword('new_password', this)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength-container">
                                <div class="password-strength-bar" id="strengthBar"></div>
                            </div>
                            
                            <div class="password-requirements mt-3" id="passwordRequirements">
                                <div class="requirement invalid" id="req-length">
                                    <i class="fas fa-times"></i> At least 8 characters
                                </div>
                                <div class="requirement invalid" id="req-uppercase">
                                    <i class="fas fa-times"></i> One uppercase letter
                                </div>
                                <div class="requirement invalid" id="req-lowercase">
                                    <i class="fas fa-times"></i> One lowercase letter
                                </div>
                                <div class="requirement invalid" id="req-number">
                                    <i class="fas fa-times"></i> One number
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password" class="form-label">
                                <i class="fas fa-redo"></i> Confirm New Password
                            </label>
                            <div class="password-input-group">
                                <input type="password" 
                                       class="form-control" 
                                       id="confirm_password" 
                                       name="confirm_password" 
                                       required 
                                       autocomplete="new-password" 
                                       onkeyup="checkPasswordMatch()"
                                       oninput="checkPasswordMatch()"
                                       placeholder="Confirm your new password">
                                <button type="button" class="password-toggle" onclick="togglePassword('confirm_password', this)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-match" id="passwordMatch"></div>
                        </div>

                        <div class="password-actions">
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="fas fa-save me-1"></i> Update Password
                            </button>
                            <a href="profile.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-1"></i> Back to Profile
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Security Tips -->
                <div class="security-tips">
                    <h5><i class="fas fa-lightbulb me-2"></i>Password Security Tips</h5>
                    <ul>
                        <li><i class="fas fa-check-circle"></i> Use a unique password you don't use elsewhere</li>
                        <li><i class="fas fa-check-circle"></i> Include uppercase, lowercase, numbers, and symbols</li>
                        <li><i class="fas fa-check-circle"></i> Avoid personal information like name or birthdate</li>
                        <li><i class="fas fa-check-circle"></i> Consider using a password manager</li>
                        <li><i class="fas fa-check-circle"></i> Change passwords regularly for better security</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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
            
            // Add animation
            button.style.transform = 'translateY(-50%) scale(1.1)';
            setTimeout(() => {
                button.style.transform = 'translateY(-50%) scale(1)';
            }, 200);
        }

        // Check password strength
        function checkPasswordStrength() {
            const password = document.getElementById('new_password').value;
            const strengthBar = document.getElementById('strengthBar');
            
            // Check requirements
            const hasLength = password.length >= 8;
            const hasUppercase = /[A-Z]/.test(password);
            const hasLowercase = /[a-z]/.test(password);
            const hasNumber = /[0-9]/.test(password);
            
            // Update requirement indicators
            updateRequirement('req-length', hasLength);
            updateRequirement('req-uppercase', hasUppercase);
            updateRequirement('req-lowercase', hasLowercase);
            updateRequirement('req-number', hasNumber);
            
            // Calculate strength (0-100)
            let strength = 0;
            if (hasLength) strength += 25;
            if (hasUppercase) strength += 25;
            if (hasLowercase) strength += 25;
            if (hasNumber) strength += 25;
            
            // Update strength bar
            strengthBar.style.width = strength + '%';
            
            // Set color based on strength
            if (strength <= 25) {
                strengthBar.className = 'password-strength-bar strength-weak';
            } else if (strength <= 50) {
                strengthBar.className = 'password-strength-bar strength-fair';
            } else if (strength <= 75) {
                strengthBar.className = 'password-strength-bar strength-good';
            } else {
                strengthBar.className = 'password-strength-bar strength-strong';
            }
        }

        // Update requirement indicator
        function updateRequirement(elementId, isValid) {
            const element = document.getElementById(elementId);
            const icon = element.querySelector('i');
            
            if (isValid) {
                element.classList.remove('invalid');
                element.classList.add('valid');
                icon.classList.remove('fa-times');
                icon.classList.add('fa-check');
                
                // Add success animation
                element.style.animation = 'none';
                element.offsetHeight;
                element.style.animation = 'requirementValid 0.3s ease-out';
            } else {
                element.classList.remove('valid');
                element.classList.add('invalid');
                icon.classList.remove('fa-check');
                icon.classList.add('fa-times');
                
                // Add error animation
                element.style.animation = 'none';
                element.offsetHeight;
                element.style.animation = 'requirementInvalid 0.3s ease-out';
            }
        }

        // Check if passwords match
        function checkPasswordMatch() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchElement = document.getElementById('passwordMatch');
            
            if (confirmPassword === '') {
                matchElement.innerHTML = '';
                matchElement.className = 'password-match';
                return;
            }
            
            if (newPassword === confirmPassword) {
                matchElement.innerHTML = '<i class="fas fa-check-circle me-1"></i> Passwords match';
                matchElement.className = 'password-match match-success';
                
                // Add success animation
                matchElement.style.animation = 'none';
                matchElement.offsetHeight;
                matchElement.style.animation = 'matchSuccess 0.5s ease-out';
            } else {
                matchElement.innerHTML = '<i class="fas fa-exclamation-circle me-1"></i> Passwords do not match';
                matchElement.className = 'password-match match-error';
                
                // Add error animation
                matchElement.style.animation = 'none';
                matchElement.offsetHeight;
                matchElement.style.animation = 'matchError 0.5s ease-out';
            }
        }

        // Form submission with loading state
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            
            // Check if passwords match before submission
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return;
            }
            
            // Show loading state
            submitBtn.classList.add('btn-loading');
            submitBtn.innerHTML = '<span class="loading-spinner"></span> Updating...';
            submitBtn.disabled = true;
        });

        // Add hover effect for form groups
        document.querySelectorAll('.form-group').forEach(group => {
            group.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-2px)';
                this.style.transition = 'transform 0.3s ease';
            });
            
            group.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });

        // Add ripple effect to buttons
        document.querySelectorAll('.btn').forEach(button => {
            button.addEventListener('click', function(e) {
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                ripple.style.position = 'absolute';
                ripple.style.backgroundColor = 'rgba(255, 255, 255, 0.3)';
                ripple.style.borderRadius = '50%';
                ripple.style.transform = 'scale(0)';
                ripple.style.animation = 'ripple 0.6s ease-out';
                
                this.style.position = 'relative';
                this.style.overflow = 'hidden';
                this.appendChild(ripple);
                
                setTimeout(() => ripple.remove(), 600);
            });
        });

        // Add CSS animations
        const style = document.createElement('style');
        style.textContent = `
            @keyframes requirementValid {
                0% { transform: translateX(0); }
                50% { transform: translateX(10px); }
                100% { transform: translateX(0); }
            }
            
            @keyframes requirementInvalid {
                0% { transform: translateX(0); }
                25% { transform: translateX(-5px); }
                75% { transform: translateX(5px); }
                100% { transform: translateX(0); }
            }
            
            @keyframes matchSuccess {
                0% { transform: scale(0.95); opacity: 0.5; }
                100% { transform: scale(1); opacity: 1; }
            }
            
            @keyframes matchError {
                0% { transform: translateX(-5px); }
                25% { transform: translateX(5px); }
                50% { transform: translateX(-5px); }
                75% { transform: translateX(5px); }
                100% { transform: translateX(0); }
            }
            
            @keyframes ripple {
                to { transform: scale(4); opacity: 0; }
            }
        `;
        document.head.appendChild(style);

        // Initialize password strength on page load
        document.addEventListener('DOMContentLoaded', function() {
            checkPasswordStrength();
            
            // Auto-dismiss alerts after 5 seconds
            setTimeout(() => {
                document.querySelectorAll('.alert').forEach(alert => {
                    const closeBtn = alert.querySelector('.btn-close');
                    if (closeBtn) {
                        closeBtn.click();
                    }
                });
            }, 5000);
        });
    </script>
</body>
</html>