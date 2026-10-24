<?php
session_start();
require 'admin/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();
    $user = $res->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['profile_pic'] = $user['profile_picture'] ?? 'default_avatar.jpg';
        
        // ============ LOGIN HISTORY RECORDING ============
        // Get client information
        $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        // Determine location
        $location = 'Unknown';
        if (!empty($ip_address)) {
            if ($ip_address == '127.0.0.1' || $ip_address == '::1') {
                $location = 'Local';
            } else {
                $location = $ip_address; // You can add IP geolocation API here
            }
        }
        
        // Insert into login_history table
        $history_stmt = $conn->prepare("
            INSERT INTO login_history 
            (user_id, ip_address, user_agent, location, status) 
            VALUES (?, ?, ?, ?, 'success')
        ");
        $history_stmt->bind_param("isss", $user['id'], $ip_address, $user_agent, $location);
        
        if ($history_stmt->execute()) {
            // Store login history ID in session for logout tracking
            $login_id = $history_stmt->insert_id;
            $_SESSION['current_login_id'] = $login_id;
        }
        $history_stmt->close();
        // ============ END LOGIN HISTORY ============
        
        // Update last login time
        $update_login = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $update_login->bind_param("i", $user['id']);
        $update_login->execute();
        $update_login->close();
        
        // Redirect to home
        header("Location: index.php");
        exit;
    } else {
        $error = "Invalid email or password!";
        
        // ============ RECORD FAILED LOGIN ATTEMPT ============
        if (isset($user['id'])) {
            // User exists but password is wrong
            $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $location = ($ip_address == '127.0.0.1' || $ip_address == '::1') ? 'Local' : $ip_address;
            
            $failed_stmt = $conn->prepare("
                INSERT INTO login_history 
                (user_id, ip_address, user_agent, location, status) 
                VALUES (?, ?, ?, ?, 'failed')
            ");
            $failed_stmt->bind_param("isss", $user['id'], $ip_address, $user_agent, $location);
            $failed_stmt->execute();
            $failed_stmt->close();
        } else {
            // User doesn't exist, try to find by email to record failed attempt
            $find_user = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $find_user->bind_param("s", $email);
            $find_user->execute();
            $find_result = $find_user->get_result();
            
            if ($find_result->num_rows > 0) {
                $found_user = $find_result->fetch_assoc();
                $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
                $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                $location = ($ip_address == '127.0.0.1' || $ip_address == '::1') ? 'Local' : $ip_address;
                
                $failed_stmt = $conn->prepare("
                    INSERT INTO login_history 
                    (user_id, ip_address, user_agent, location, status) 
                    VALUES (?, ?, ?, ?, 'failed')
                ");
                $failed_stmt->bind_param("isss", $found_user['id'], $ip_address, $user_agent, $location);
                $failed_stmt->execute();
                $failed_stmt->close();
            }
            $find_user->close();
        }
        // ============ END FAILED LOGIN RECORDING ============
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Login - NewsHub</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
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
            --gradient-start: #134E5E;
            --gradient-end: #11998e;
            --guest-green: #71b280;
            --guest-dark-green: #134E5E;
            --card-shadow: 0 15px 35px rgba(19, 78, 94, 0.15);
            --input-focus: rgba(113, 178, 128, 0.25);
            --glow-shadow: 0 0 20px rgba(113, 178, 128, 0.3);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: url('../New/uploads/login.jpg') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            padding: 20px 0;
            position: relative;
            overflow-x: hidden;
            color: #134E5E;
        }
        
        /* Animated forest overlay */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 80%, rgba(19, 78, 94, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(113, 178, 128, 0.1) 0%, transparent 50%),
                linear-gradient(135deg, rgba(240, 247, 241, 0.9) 0%, rgba(232, 245, 233, 0.7) 100%);
            z-index: -1;
            animation: forestGlow 10s infinite alternate;
        }
        
        @keyframes forestGlow {
            0% { opacity: 0.7; }
            100% { opacity: 0.9; }
        }
        
        /* Floating leaves animation */
        .leaf {
            position: absolute;
            width: 30px;
            height: 30px;
            background: linear-gradient(135deg, #71b280 0%, #134E5E 100%);
            clip-path: polygon(50% 0%, 0% 100%, 100% 100%);
            opacity: 0.3;
            animation: floatLeaf 20s infinite linear;
            z-index: -1;
        }
        
        @keyframes floatLeaf {
            0% {
                transform: translateY(100vh) rotate(0deg);
                opacity: 0;
            }
            10% {
                opacity: 0.3;
            }
            90% {
                opacity: 0.3;
            }
            100% {
                transform: translateY(-100px) rotate(360deg);
                opacity: 0;
            }
        }
        
        .login-container {
            width: 100%;
            max-width: 480px;
            margin: 0 auto;
            animation: slideUp 0.8s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .login-card {
            border-radius: 20px;
            box-shadow: var(--card-shadow), var(--glow-shadow);
            overflow: hidden;
            background: var(--forest-card);
            border: 2px solid var(--forest-border);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            backdrop-filter: blur(10px);
        }
        
        .login-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 25px 50px rgba(19, 78, 94, 0.25), 0 0 30px rgba(113, 178, 128, 0.4);
        }
        
        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, var(--forest-green) 0%, var(--forest-light) 100%);
            z-index: 2;
        }
        
        .login-header {
            background: linear-gradient(135deg, var(--forest-green) 0%, var(--forest-dark) 100%);
            padding: 2.5rem 1.5rem;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .login-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(113, 178, 128, 0.2) 0%, transparent 70%);
            animation: pulse 6s infinite alternate;
        }
        
        @keyframes pulse {
            0% { transform: scale(0.8); opacity: 0.3; }
            100% { transform: scale(1.2); opacity: 0.5; }
        }
        
        .brand-logo {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            color: var(--forest-light);
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            position: relative;
            z-index: 1;
            animation: logoPulse 3s infinite alternate;
        }
        
        @keyframes logoPulse {
            0% { transform: scale(1); }
            100% { transform: scale(1.05); }
        }
        
        .brand-name {
            font-weight: 800;
            font-size: 2.2rem;
            margin-bottom: 0.5rem;
            letter-spacing: 0.5px;
            position: relative;
            z-index: 1;
            background: linear-gradient(135deg, #71b280 0%, #ffffff 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .brand-tagline {
            font-size: 0.95rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
            color: var(--forest-mint);
        }
        
        .login-body {
            padding: 2.5rem 2rem;
            background: var(--forest-bg);
        }
        
        .welcome-text {
            background: linear-gradient(135deg, var(--forest-green) 0%, var(--forest-accent) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
            position: relative;
            display: inline-block;
            text-align: center;
            width: 100%;
        }
        
        .welcome-text::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: linear-gradient(90deg, var(--forest-green), var(--forest-light));
            border-radius: 2px;
            animation: lineGrow 1s ease-out;
        }
        
        @keyframes lineGrow {
            from { width: 0; }
            to { width: 80px; }
        }
        
        .form-control {
            padding: 0.85rem 1rem;
            border-radius: 12px;
            border: 2px solid var(--forest-border);
            transition: all 0.3s;
            font-size: 1rem;
            background: white;
            color: var(--forest-green);
            font-weight: 500;
        }
        
        .form-control:focus {
            border-color: var(--forest-light);
            box-shadow: 0 0 0 4px var(--input-focus);
            transform: translateY(-2px);
            outline: none;
        }
        
        .input-group-text {
            background: linear-gradient(135deg, var(--forest-bg) 0%, white 100%);
            border: 2px solid var(--forest-border);
            border-right: none;
            border-radius: 12px 0 0 12px;
            color: var(--forest-light);
            padding: 0.85rem 1rem;
            transition: all 0.3s;
            font-weight: 600;
        }
        
        .input-group:focus-within .input-group-text {
            border-color: var(--forest-light);
            background: linear-gradient(135deg, var(--forest-light) 0%, var(--forest-accent) 100%);
            color: white;
        }
        
        .form-control {
            border-left: none;
            border-radius: 0 12px 12px 0;
        }
        
        .btn-login {
            background: linear-gradient(135deg, var(--forest-green) 0%, var(--forest-dark) 100%);
            border: none;
            padding: 1rem;
            font-weight: 700;
            font-size: 1.1rem;
            border-radius: 12px;
            transition: all 0.4s;
            position: relative;
            overflow: hidden;
            letter-spacing: 0.5px;
            box-shadow: 0 6px 20px rgba(19, 78, 94, 0.3);
        }
        
        .btn-login::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: 0.5s;
        }
        
        .btn-login:hover::before {
            left: 100%;
        }
        
        .btn-login:hover {
            background: linear-gradient(135deg, var(--forest-dark) 0%, var(--forest-green) 100%);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(19, 78, 94, 0.4);
        }
        
        .guest-section {
            margin: 1.5rem 0;
            text-align: center;
            position: relative;
        }
        
        .guest-divider {
            display: flex;
            align-items: center;
            margin: 1.5rem 0;
        }
        
        .guest-divider::before,
        .guest-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--forest-light), transparent);
        }
        
        .guest-divider span {
            padding: 0 1rem;
            color: var(--forest-green);
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .btn-guest {
            background: linear-gradient(135deg, var(--guest-green) 0%, var(--guest-dark-green) 100%);
            border: none;
            padding: 1rem;
            font-weight: 700;
            font-size: 1.1rem;
            border-radius: 12px;
            transition: all 0.4s;
            position: relative;
            overflow: hidden;
            letter-spacing: 0.5px;
            width: 100%;
            color: white;
            text-decoration: none;
            display: block;
            box-shadow: 0 6px 20px rgba(113, 178, 128, 0.3);
        }
        
        .btn-guest::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: 0.5s;
        }
        
        .btn-guest:hover::before {
            left: 100%;
        }
        
        .btn-guest:hover {
            background: linear-gradient(135deg, var(--guest-dark-green) 0%, var(--guest-green) 100%);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(113, 178, 128, 0.4);
            color: white;
            text-decoration: none;
        }
        
        .admin-section {
            background: linear-gradient(135deg, var(--forest-dark) 0%, #051c23 100%);
            padding: 1.5rem;
            text-align: center;
            color: white;
            border-top: 1px solid rgba(113, 178, 128, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .admin-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--forest-light), transparent);
        }
        
        .btn-admin {
            background: linear-gradient(135deg, #e53935 0%, #b71c1c 100%);
            border: none;
            padding: 0.75rem 1.75rem;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.95rem;
            transition: all 0.3s;
            position: relative;
            z-index: 1;
            box-shadow: 0 4px 15px rgba(229, 57, 53, 0.3);
        }
        
        .btn-admin:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(229, 57, 53, 0.4);
        }
        
        .register-link {
            color: var(--forest-light);
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s;
            position: relative;
            display: inline-block;
            background: linear-gradient(135deg, var(--forest-light) 0%, var(--forest-accent) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .register-link::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: linear-gradient(90deg, var(--forest-light), var(--forest-accent));
            transition: width 0.3s;
        }
        
        .register-link:hover {
            color: var(--forest-green);
        }
        
        .register-link:hover::after {
            width: 100%;
        }
        
        .error-alert {
            border-radius: 12px;
            border: 2px solid #e53935;
            background: linear-gradient(135deg, rgba(229, 57, 53, 0.1), rgba(183, 28, 28, 0.05));
            font-size: 0.95rem;
            padding: 1rem 1.25rem;
            animation: shake 0.5s ease-in-out;
            color: #e53935;
            font-weight: 600;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--forest-light);
            cursor: pointer;
            z-index: 5;
            transition: all 0.3s;
            font-size: 1.1rem;
        }
        
        .password-toggle:hover {
            color: var(--forest-green);
            transform: translateY(-50%) scale(1.1);
        }
        
        .input-group {
            position: relative;
        }
        
        .forgot-password {
            font-size: 0.9rem;
            color: var(--forest-light);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            position: relative;
        }
        
        .forgot-password::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 1px;
            background: var(--forest-light);
            transition: width 0.3s;
        }
        
        .forgot-password:hover {
            color: var(--forest-green);
        }
        
        .forgot-password:hover::after {
            width: 100%;
        }
        
        /* Responsive adjustments */
        @media (max-width: 576px) {
            .login-container {
                padding: 0 15px;
            }
            
            .login-body {
                padding: 2rem 1.5rem;
            }
            
            .login-header {
                padding: 2rem 1rem;
            }
            
            .brand-logo {
                font-size: 3rem;
            }
            
            .brand-name {
                font-size: 1.8rem;
            }
            
            .welcome-text {
                font-size: 1.5rem;
            }
        }
        
        @media (max-height: 600px) {
            body {
                padding: 30px 0;
            }
            
            .login-container {
                max-width: 400px;
            }
        }
        
        .form-label {
            font-weight: 700;
            color: var(--forest-green);
            margin-bottom: 0.75rem;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* Enhanced form fields */
        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }
        
        .form-group:last-child {
            margin-bottom: 0;
        }
        
        .form-group.focused .input-group-text {
            background: linear-gradient(135deg, var(--forest-light) 0%, var(--forest-accent) 100%);
            color: white;
        }
        
        /* Forest particles */
        .forest-particles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: -1;
            pointer-events: none;
        }
        
        .particle {
            position: absolute;
            opacity: 0;
            animation: floatParticle 15s infinite linear;
        }
        
        .particle.leaf {
            background: linear-gradient(135deg, var(--forest-light) 0%, var(--forest-green) 100%);
            clip-path: polygon(50% 0%, 0% 100%, 100% 100%);
        }
        
        .particle.circle {
            background: linear-gradient(135deg, var(--forest-accent) 0%, var(--forest-mint) 100%);
            border-radius: 50%;
        }
        
        @keyframes floatParticle {
            0% {
                transform: translateY(100vh) rotate(0deg) scale(0);
                opacity: 0;
            }
            10% {
                opacity: 0.3;
                transform: translateY(90vh) rotate(36deg) scale(1);
            }
            90% {
                opacity: 0.3;
            }
            100% {
                transform: translateY(-100px) rotate(360deg) scale(0);
                opacity: 0;
            }
        }
        
        /* Subtle glow effect on focus */
        .form-group:focus-within {
            animation: formGlow 2s infinite alternate;
        }
        
        @keyframes formGlow {
            from { filter: drop-shadow(0 0 5px rgba(113, 178, 128, 0.3)); }
            to { filter: drop-shadow(0 0 10px rgba(113, 178, 128, 0.5)); }
        }
        
        /* Smooth transitions */
        * {
            transition: background-color 0.3s ease, border-color 0.3s ease, transform 0.3s ease;
        }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: var(--forest-bg);
            border-radius: 4px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--forest-light) 0%, var(--forest-green) 100%);
            border-radius: 4px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, var(--forest-green) 0%, var(--forest-dark) 100%);
        }
        
        /* Selection styling */
        ::selection {
            background-color: rgba(113, 178, 128, 0.3);
            color: var(--forest-green);
        }
    </style>
</head>
<body>
    <!-- Forest particles -->
    <div class="forest-particles" id="forestParticles"></div>
    
    <div class="container-fluid">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-12 col-md-8 col-lg-6 col-xl-4">
                <div class="login-container">
                    <div class="login-card">
                        <div class="login-header">
                            <div class="brand-logo">
                                <i class="fas fa-newspaper"></i>
                            </div>
                            <h1 class="brand-name">NewsHub</h1>
                            
                        </div>
                        
                        <div class="login-body">
                            <h2 class="welcome-text text-center mb-4">Welcome Back!</h2>
                            <p  class="text-center mb-4" style="font-size: 1rem; color: var(--forest-dark);">
                                <br>
                                Don't have an account? 
                                <a href="register.php" class="register-link">Sign Up Now</a>
                            </p>
                            
                            <?php if($error): ?>
                                <div class="alert alert-danger error-alert d-flex align-items-center mb-4" role="alert">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <div class="fw-bold"><?= htmlspecialchars($error) ?></div>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="">
                                <div class="form-group mb-4">
                                    <label for="email" class="form-label">Email Address</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               placeholder="Enter your email" required
                                               autocomplete="email">
                                    </div>
                                </div>
                                
                                <div class="form-group mb-4">
                                    <label for="password" class="form-label">Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="password" name="password" 
                                               placeholder="Enter your password" required
                                               autocomplete="current-password">
                                        <button type="button" class="password-toggle" id="togglePassword">
                                            <i class="far fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="d-grid mb-4">
                                    <button type="submit" class="btn btn-login text-white">
                                        <i class="fas fa-sign-in-alt me-2"></i>Sign In to Your Account
                                    </button>
                                </div>
                                
                                <div class="guest-section">
                                    <div class="guest-divider">
                                        <span>OR CONTINUE AS</span>
                                    </div>
                                    
                                    <a href="guest-index.php" class="btn-guest">
                                        <i class="fas fa-user-clock me-2"></i>Continue as Guest
                                    </a>
                                    
                                    <p class="small text-muted mt-2 mb-0">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Guest access provides limited features with Forest Green theme
                                    </p>
                                </div>
                                
                                <div class="text-center mt-4">
                                    <a href="forgot-password.php" class="forgot-password">
                                        <i class="fas fa-key me-1"></i>Forgot your password?
                                    </a>
                                </div>
                            </form>
                        </div>
                        
                        <div class="admin-section">
                            <p class="mb-2" style="font-size: 0.9rem; letter-spacing: 0.5px;">
                                <i class="fas fa-user-shield me-1"></i>Administrator Access
                            </p>
                            <a href="admin/login.php" class="btn btn-admin text-white">
                                <i class="fas fa-user-tie me-2"></i>Admin Panel
                            </a>
                            <p class="small mt-2 mb-0 opacity-75">Secure access only</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Password visibility toggle
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
                this.setAttribute('aria-label', 'Hide password');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
                this.setAttribute('aria-label', 'Show password');
            }
        });
        
        // Form validation with better UX
        document.querySelector('form').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            let isValid = true;
            
            // Clear previous error styles
            document.querySelectorAll('.is-invalid').forEach(el => {
                el.classList.remove('is-invalid');
            });
            
            if (!email) {
                document.getElementById('email').classList.add('is-invalid');
                isValid = false;
            } else if (!email.includes('@') || !email.includes('.')) {
                document.getElementById('email').classList.add('is-invalid');
                isValid = false;
            }
            
            if (!password) {
                document.getElementById('password').classList.add('is-invalid');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
                return false;
            }
            
            // Show loading state
            const submitBtn = document.querySelector('.btn-login');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Signing In...';
            submitBtn.disabled = true;
            
            // Add a slight delay for better UX
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 2000);
            
            return true;
        });
        
        // Create forest particles
        function createForestParticles() {
            const particlesContainer = document.getElementById('forestParticles');
            const particleCount = 20;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                const type = Math.random() > 0.5 ? 'leaf' : 'circle';
                particle.classList.add('particle', type);
                
                // Random size
                const size = type === 'leaf' ? Math.random() * 20 + 10 : Math.random() * 8 + 4;
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                
                // Random position
                particle.style.left = `${Math.random() * 100}%`;
                
                // Random animation delay and duration
                const delay = Math.random() * 15;
                const duration = Math.random() * 15 + 15;
                particle.style.animationDelay = `${delay}s`;
                particle.style.animationDuration = `${duration}s`;
                
                // Random opacity
                particle.style.opacity = Math.random() * 0.3 + 0.1;
                
                particlesContainer.appendChild(particle);
            }
        }
        
        // Initialize particles
        createForestParticles();
        
        // Add focus effects
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.parentElement.classList.add('focused');
                this.style.background = 'white';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.parentElement.classList.remove('focused');
                this.style.background = '';
            });
            
            // Add floating label effect
            const label = this.parentElement.querySelector('.form-label');
            if (label) {
                input.addEventListener('focus', () => {
                    label.style.color = 'var(--forest-light)';
                    label.style.transform = 'translateY(-5px)';
                });
                
                input.addEventListener('blur', () => {
                    label.style.color = '';
                    label.style.transform = '';
                });
            }
        });
        
        // Guest button animation
        const guestBtn = document.querySelector('.btn-guest');
        guestBtn.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-3px) scale(1.02)';
        });
        
        guestBtn.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
        
        // Guest button click effect
        guestBtn.addEventListener('click', function(e) {
            // Show loading animation
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Entering Forest...';
            this.disabled = true;
            
            // Add slight delay for better UX
            setTimeout(() => {
                this.innerHTML = originalText;
                this.disabled = false;
            }, 1500);
        });
        
        // Add hover effects to form groups
        document.querySelectorAll('.form-group').forEach(group => {
            group.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-2px)';
            });
            
            group.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
        
        // Add keyboard navigation
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && document.activeElement.tagName !== 'BUTTON') {
                e.preventDefault();
                document.querySelector('.btn-login').click();
            }
        });
        
        // Add ripple effect to buttons
        document.querySelectorAll('.btn-login, .btn-guest, .btn-admin').forEach(button => {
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
                ripple.style.borderRadius = '50%';
                ripple.style.background = 'rgba(255, 255, 255, 0.3)';
                ripple.style.transform = 'scale(0)';
                ripple.style.animation = 'ripple 0.6s linear';
                
                this.style.position = 'relative';
                this.style.overflow = 'hidden';
                this.appendChild(ripple);
                
                setTimeout(() => ripple.remove(), 600);
            });
        });
        
        // Add CSS for ripple animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes ripple {
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
        
        // Add smooth scrolling to all links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>