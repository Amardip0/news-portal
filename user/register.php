<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$error = '';
$success = '';
$redirect_to = safe_redirect_target($_GET['redirect'] ?? ($_POST['redirect'] ?? ''), '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = "Security check failed. Please refresh and try again.";
    } else {
        $full_name = trim($_POST['full-name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm-password'] ?? '';
        $terms = isset($_POST['terms']);

        if ($full_name === '' || $email === '') {
            $error = "Full name and email are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } elseif (!$terms) {
            $error = "You must accept the Terms of Service.";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match.";
        } elseif (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $error = "Password must be at least 8 characters with an uppercase letter and a number.";
        } else {
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($res->num_rows > 0) {
                $error = "Email already registered.";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $full_name, $email, $hashed_password);

                if ($stmt->execute()) {
                    $loginUrl = 'login.php' . ($redirect_to !== '' ? '?redirect=' . urlencode($redirect_to) : '');
                    $success = "Registration successful. You can now <a href='" . e($loginUrl) . "' style='color:#134E5E;font-weight:700;text-decoration:underline;'>login</a>.";
                } else {
                    $error = "Error registering user.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - NewsHub</title>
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
            --forest-success: #2ecc71;
            --forest-danger: #e74c3c;
            --forest-warning: #f39c12;
            --gradient-start: #134E5E;
            --gradient-end: #11998e;
            --box-shadow: 0 15px 35px rgba(19, 78, 94, 0.15);
            --glow-shadow: 0 0 20px rgba(113, 178, 128, 0.3);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        * {
            margin: 0; 
            padding: 0; 
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #0a2f3a 0%, #134E5E 50%, #11998e 100%);
            background-size: cover;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
            color: var(--forest-green);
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
                linear-gradient(135deg, rgba(240, 247, 241, 0.95) 0%, rgba(232, 245, 233, 0.9) 100%);
            z-index: -1;
            animation: forestGlow 10s infinite alternate;
        }
        
        @keyframes forestGlow {
            0% { opacity: 0.85; }
            100% { opacity: 0.95; }
        }
        
        /* Floating leaves animation */
        .leaf {
            position: absolute;
            width: 30px;
            height: 30px;
            background: linear-gradient(135deg, var(--forest-light) 0%, var(--forest-green) 100%);
            clip-path: polygon(50% 0%, 0% 100%, 100% 100%);
            opacity: 0.1;
            animation: floatLeaf 25s infinite linear;
            z-index: -1;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.05));
        }
        
        @keyframes floatLeaf {
            0% {
                transform: translateY(100vh) rotate(0deg) translateX(-20px);
                opacity: 0;
            }
            10% {
                opacity: 0.1;
            }
            90% {
                opacity: 0.1;
            }
            100% {
                transform: translateY(-100px) rotate(720deg) translateX(20px);
                opacity: 0;
            }
        }
        
        .card {
            width: 100%;
            max-width: 500px;
            background: var(--forest-card);
            border-radius: 20px;
            box-shadow: var(--box-shadow), var(--glow-shadow);
            overflow: hidden;
            border: 2px solid var(--forest-border);
            transition: var(--transition);
            animation: slideUp 0.8s ease-out;
            position: relative;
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
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(19, 78, 94, 0.2), 0 0 30px rgba(113, 178, 128, 0.4);
        }
        
        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, var(--forest-green) 0%, var(--forest-light) 100%);
            z-index: 2;
        }
        
        .header {
            background: linear-gradient(135deg, var(--forest-green) 0%, var(--forest-dark) 100%);
            text-align: center;
            padding: 2.5rem 1.5rem;
            color: #fff;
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
            background: linear-gradient(90deg, transparent, var(--forest-light), transparent);
        }
        
        .header-icon {
            font-size: 2.5rem;
            background: rgba(113, 178, 128, 0.2);
            color: var(--forest-mint);
            width: 80px; 
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            border: 3px solid rgba(113, 178, 128, 0.3);
            position: relative;
            z-index: 1;
            backdrop-filter: blur(5px);
            animation: iconPulse 3s infinite alternate;
        }
        
        @keyframes iconPulse {
            0% { transform: scale(1); }
            100% { transform: scale(1.1); }
        }
        
        .header h2 {
            font-size: 2.2rem;
            font-weight: 800;
            margin-bottom: 8px;
            letter-spacing: 0.5px;
            position: relative;
            z-index: 1;
            background: linear-gradient(135deg, #71b280 0%, #ffffff 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .header p {
            color: var(--forest-mint);
            font-size: 1rem;
            position: relative;
            z-index: 1;
            font-weight: 500;
        }
        
        .form {
            padding: 2.5rem;
            max-height: 75vh;
            overflow-y: auto;
            background: var(--forest-bg);
        }
        
        .form::-webkit-scrollbar {
            width: 6px;
        }
        
        .form::-webkit-scrollbar-track {
            background: var(--forest-border);
            border-radius: 10px;
        }
        
        .form::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--forest-light) 0%, var(--forest-green) 100%);
            border-radius: 10px;
        }
        
        .welcome-text {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .welcome-text h3 {
            color: var(--forest-green);
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 10px;
            position: relative;
            display: inline-block;
        }
        
        .welcome-text h3::after {
            content: '';
            position: absolute;
            bottom: -8px;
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
        
        .welcome-text p {
            color: var(--forest-green);
            opacity: 0.8;
            font-size: 0.95rem;
            margin-top: 15px;
        }
        
        /* Alerts */
        .alert {
            border-radius: 12px;
            border: none;
            box-shadow: var(--box-shadow);
            padding: 1.25rem 1.5rem;
            animation: alertSlide 0.5s ease-out;
            border-left: 4px solid;
            margin-bottom: 1.5rem;
        }
        
        @keyframes alertSlide {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        .alert-error {
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.1), rgba(231, 76, 60, 0.05));
            border-left-color: var(--forest-danger);
            color: var(--forest-green);
        }
        
        .alert-success {
            background: linear-gradient(135deg, rgba(46, 204, 113, 0.1), rgba(46, 204, 113, 0.05));
            border-left-color: var(--forest-success);
            color: var(--forest-green);
        }
        
        .input-group {
            margin-bottom: 1.5rem;
            position: relative;
        }
        
        label {
            display: block;
            font-size: 0.95rem;
            color: var(--forest-green);
            margin-bottom: 8px;
            font-weight: 700;
            letter-spacing: 0.3px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .form-group {
            position: relative;
        }
        
        .form-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--forest-light);
            z-index: 2;
        }
        
        input[type=text], input[type=email], input[type=password] {
            width: 100%;
            padding: 1rem 1.25rem 1rem 45px;
            border: 2px solid var(--forest-border);
            border-radius: 12px;
            font-size: 1rem;
            transition: var(--transition);
            background: white;
            color: var(--forest-green);
            font-weight: 500;
            box-shadow: 0 2px 8px rgba(19, 78, 94, 0.05);
        }
        
        input:focus {
            outline: none;
            border-color: var(--forest-light);
            box-shadow: 0 0 0 4px rgba(113, 178, 128, 0.2), 0 4px 12px rgba(113, 178, 128, 0.1);
            transform: translateY(-1px);
        }
        
        .password-container {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--forest-light);
            cursor: pointer;
            font-size: 1.2rem;
            padding: 8px;
            transition: var(--transition);
            z-index: 2;
            border-radius: 4px;
        }
        
        .toggle-password:hover {
            color: var(--forest-green);
            background: rgba(113, 178, 128, 0.1);
            transform: translateY(-50%) scale(1.1);
        }
        
        /* Buttons */
        .btn {
            width: 100%;
            background: linear-gradient(135deg, var(--forest-green) 0%, var(--forest-dark) 100%);
            color: #fff;
            padding: 1rem;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            margin-top: 10px;
            letter-spacing: 0.5px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 6px 20px rgba(19, 78, 94, 0.3);
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: 0.5s;
        }
        
        .btn:hover::before {
            left: 100%;
        }
        
        .btn:hover {
            background: linear-gradient(135deg, var(--forest-dark) 0%, var(--forest-green) 100%);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(19, 78, 94, 0.4);
        }
        
        .terms-check {
            margin-bottom: 2rem;
            padding: 1.25rem;
            background: rgba(240, 247, 241, 0.8);
            border-radius: 12px;
            border: 2px solid var(--forest-border);
            transition: var(--transition);
        }
        
        .terms-check:hover {
            background: rgba(232, 245, 233, 0.9);
            border-color: var(--forest-light);
            transform: translateY(-2px);
        }
        
        .terms-check label {
            font-size: 0.9rem;
            color: var(--forest-green);
            line-height: 1.5;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-weight: 600;
            cursor: pointer;
        }
        
        .terms-check input[type="checkbox"] {
            accent-color: var(--forest-light);
            width: 18px;
            height: 18px;
            margin-top: 2px;
            cursor: pointer;
            transform: scale(1.1);
        }
        
        .login-section {
            margin-top: 1.5rem;
            text-align: center;
            padding-top: 1.5rem;
            border-top: 2px solid var(--forest-border);
        }
        
        .login-section p {
            color: var(--forest-green);
            font-size: 0.95rem;
            margin-bottom: 1rem;
            font-weight: 600;
        }
        
        .login-link {
            color: white;
            font-weight: 700;
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, var(--forest-light) 0%, var(--forest-accent) 100%);
            border-radius: 10px;
            border: 2px solid rgba(113, 178, 128, 0.2);
            box-shadow: 0 4px 15px rgba(113, 178, 128, 0.3);
        }
        
        .login-link:hover {
            background: linear-gradient(135deg, var(--forest-accent) 0%, var(--forest-light) 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(113, 178, 128, 0.4);
            color: white;
            text-decoration: none;
        }
        
        /* Password strength indicator */
        .password-strength {
            height: 6px;
            border-radius: 3px;
            margin-top: 8px;
            background: var(--forest-border);
            overflow: hidden;
            position: relative;
        }
        
        .strength-indicator {
            height: 100%;
            width: 0%;
            border-radius: 3px;
            transition: width 0.5s ease;
            position: absolute;
            left: 0;
            top: 0;
        }
        
        .strength-weak { background-color: var(--forest-danger); }
        .strength-medium { background-color: var(--forest-warning); }
        .strength-strong { background-color: var(--forest-success); }
        
        .strength-text {
            font-size: 0.85rem;
            margin-top: 5px;
            font-weight: 600;
            color: var(--forest-green);
            opacity: 0.8;
        }
        
        .password-requirements {
            font-size: 0.85rem;
            margin-top: 0.75rem;
            padding: 0.75rem;
            background: rgba(240, 247, 241, 0.5);
            border-radius: 8px;
            border-left: 3px solid var(--forest-light);
        }
        
        .requirement {
            display: flex;
            align-items: center;
            margin-bottom: 0.35rem;
            transition: var(--transition);
            padding: 2px 0;
            color: var(--forest-danger);
        }
        
        .requirement i {
            margin-right: 0.5rem;
            font-size: 0.8rem;
        }
        
        .requirement.valid {
            color: var(--forest-success);
            transform: translateX(5px);
        }
        
        /* Validation icons */
        .valid-icon, .invalid-icon {
            position: absolute;
            right: 45px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1rem;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .valid-icon {
            color: var(--forest-success);
        }
        
        .invalid-icon {
            color: var(--forest-danger);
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
            animation: floatParticle 20s infinite linear;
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
                transform: translateY(100vh) rotate(0deg) scale(0) translateX(-15px);
                opacity: 0;
            }
            10% {
                opacity: 0.1;
                transform: translateY(90vh) rotate(36deg) scale(1) translateX(-5px);
            }
            90% {
                opacity: 0.1;
            }
            100% {
                transform: translateY(-100px) rotate(720deg) scale(0) translateX(15px);
                opacity: 0;
            }
        }
        
        /* Responsive Design */
        @media (max-width: 576px) {
            .card {
                max-width: 100%;
                border-radius: 16px;
            }
            
            .form {
                padding: 2rem;
            }
            
            .header {
                padding: 2rem 1rem;
            }
            
            .header h2 {
                font-size: 1.8rem;
            }
            
            .header-icon {
                width: 60px;
                height: 60px;
                font-size: 2rem;
            }
            
            body {
                padding: 15px;
            }
            
            .welcome-text h3 {
                font-size: 1.5rem;
            }
        }
        
        @media (max-height: 700px) {
            body {
                align-items: flex-start;
                padding-top: 30px;
                padding-bottom: 30px;
            }
            
            .form {
                max-height: 70vh;
            }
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
        
        /* Ripple effect */
        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.6);
            transform: scale(0);
            animation: ripple 0.6s linear;
            pointer-events: none;
        }
        
        @keyframes ripple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
        
        /* Loading animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
            margin-right: 10px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Match indicator */
        .match-indicator {
            font-size: 0.85rem;
            margin-top: 6px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
            opacity: 0;
            transform: translateY(-5px);
            transition: var(--transition);
        }
        
        .match-indicator.show {
            opacity: 1;
            transform: translateY(0);
        }
        
        .match-success {
            color: var(--forest-success);
        }
        
        .match-error {
            color: var(--forest-danger);
        }
        
        /* Form links */
        .form-text a {
            color: var(--forest-light);
            text-decoration: none;
            font-weight: 700;
            transition: var(--transition);
        }
        
        .form-text a:hover {
            color: var(--forest-green);
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <!-- Forest particles -->
    <div class="forest-particles" id="forestParticles"></div>
    
    <div class="card">
        <div class="header">
            <div class="header-icon">
                <i class="fas fa-user-plus"></i>
            </div>
            <h2>NewsHub</h2>
            <p>Join our nature-inspired news community</p>
        </div>

        <div class="form">
            <div class="welcome-text">
                <h3>Create Your Account</h3>
                <p>Sign up to access personalized news in our Forest Green environment</p>
            </div>

            <?php if($error): ?>
                <div class="alert alert-error">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <i class="fas fa-exclamation-circle" style="font-size:1.25rem;"></i>
                        <div><?= e($error) ?></div>
                    </div>
                </div>
            <?php elseif($success): ?>
                <div class="alert alert-success">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <i class="fas fa-check-circle" style="font-size:1.25rem;"></i>
                        <div><?= $success ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" id="registerForm">
                <?= csrf_field() ?>
                <input type="hidden" name="redirect" value="<?= e($redirect_to) ?>">
                <div class="input-group">
                    <label for="full-name">
                        <i class="fas fa-user"></i> Full Name
                    </label>
                    <div class="form-group">
                        <i class="fas fa-user"></i>
                        <input type="text" id="full-name" name="full-name" required 
                               placeholder="Enter your full name"
                               oninput="validateName(this)">
                        <span class="valid-icon"><i class="fas fa-check"></i></span>
                        <span class="invalid-icon"><i class="fas fa-times"></i></span>
                    </div>
                </div>
                
                <div class="input-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i> Email Address
                    </label>
                    <div class="form-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" required 
                               placeholder="you@example.com"
                               oninput="validateEmail(this)">
                        <span class="valid-icon"><i class="fas fa-check"></i></span>
                        <span class="invalid-icon"><i class="fas fa-times"></i></span>
                    </div>
                </div>
                
                <div class="input-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Password
                    </label>
                    <div class="password-container">
                        <div class="form-group">
                            <i class="fas fa-lock"></i>
                            <input type="password" id="password" name="password" required 
                                   placeholder="Create a strong password"
                                   oninput="checkPasswordStrength(this.value)">
                            <span class="valid-icon"><i class="fas fa-check"></i></span>
                            <span class="invalid-icon"><i class="fas fa-times"></i></span>
                        </div>
                        <button type="button" class="toggle-password" onclick="togglePassword('password')">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                    
                    <!-- Password strength indicator -->
                    <div class="password-strength">
                        <div class="strength-indicator" id="strengthIndicator"></div>
                    </div>
                    <div class="strength-text" id="strengthText"></div>
                    
                    <!-- Password requirements -->
                    <div class="password-requirements" id="passwordRequirements">
                        <div class="requirement" id="req-length">
                            <i class="fas fa-times"></i> Minimum 8 characters
                        </div>
                        <div class="requirement" id="req-uppercase">
                            <i class="fas fa-times"></i> At least one uppercase letter
                        </div>
                        <div class="requirement" id="req-number">
                            <i class="fas fa-times"></i> At least one number
                        </div>
                        <div class="requirement" id="req-special">
                            <i class="fas fa-times"></i> At least one special character
                        </div>
                    </div>
                </div>
                
                <div class="input-group">
                    <label for="confirm-password">
                        <i class="fas fa-redo"></i> Confirm Password
                    </label>
                    <div class="password-container">
                        <div class="form-group">
                            <i class="fas fa-lock"></i>
                            <input type="password" id="confirm-password" name="confirm-password" required 
                                   placeholder="Re-enter your password"
                                   oninput="checkPasswordMatch()">
                            <span class="valid-icon"><i class="fas fa-check"></i></span>
                            <span class="invalid-icon"><i class="fas fa-times"></i></span>
                        </div>
                        <button type="button" class="toggle-password" onclick="togglePassword('confirm-password')">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                    <div class="match-indicator" id="passwordMatch"></div>
                </div>
                
                <div class="terms-check">
                    <label>
                        <input type="checkbox" name="terms" id="terms" required>
                        <span>
                            I agree to the <a href="../terms.php" class="form-text">Terms of Service</a> 
                            and <a href="../privacy.php" class="form-text">Privacy Policy</a>
                        </span>
                    </label>
                </div>
                
                <button type="submit" class="btn" id="submitBtn">
                    <i class="fas fa-user-plus me-2"></i>Create Account
                </button>
            </form>

            <div class="login-section">
                <p>Already have an account?</p>
                <a href="login.php" class="login-link">
                    <i class="fas fa-sign-in-alt me-2"></i>Sign In
                </a>
            </div>
        </div>
    </div>

<script>
    // Create forest particles
    function createForestParticles() {
        const particlesContainer = document.getElementById('forestParticles');
        const particleCount = 12;
        
        for (let i = 0; i < particleCount; i++) {
            const particle = document.createElement('div');
            const type = Math.random() > 0.5 ? 'leaf' : 'circle';
            particle.classList.add('particle', type);
            
            // Random size
            const size = type === 'leaf' ? Math.random() * 20 + 8 : Math.random() * 5 + 2;
            particle.style.width = `${size}px`;
            particle.style.height = `${size}px`;
            
            // Random position
            particle.style.left = `${Math.random() * 100}%`;
            
            // Random animation delay and duration
            const delay = Math.random() * 20;
            const duration = Math.random() * 15 + 15;
            particle.style.animationDelay = `${delay}s`;
            particle.style.animationDuration = `${duration}s`;
            
            // Random opacity
            particle.style.opacity = Math.random() * 0.08 + 0.02;
            
            particlesContainer.appendChild(particle);
        }
    }
    
    // Initialize particles
    createForestParticles();
    
    // Create ripple effect
    function createRippleEffect(element) {
        const ripple = document.createElement('span');
        const rect = element.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        const x = rect.width / 2;
        const y = rect.height / 2;
        
        ripple.style.width = ripple.style.height = size + 'px';
        ripple.style.left = x - size/2 + 'px';
        ripple.style.top = y - size/2 + 'px';
        ripple.classList.add('ripple');
        
        element.style.position = 'relative';
        element.style.overflow = 'hidden';
        element.appendChild(ripple);
        
        setTimeout(() => ripple.remove(), 600);
    }
    
    // Toggle password visibility
    function togglePassword(fieldId) {
        const passwordInput = document.getElementById(fieldId);
        const icon = document.querySelector(`[onclick="togglePassword('${fieldId}')"] i`);
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
        
        // Add ripple effect
        createRippleEffect(icon.parentElement);
    }
    
    // Name validation
    function validateName(input) {
        const validIcon = input.parentElement.querySelector('.valid-icon');
        const invalidIcon = input.parentElement.querySelector('.invalid-icon');
        
        if (input.value.length >= 2) {
            validIcon.style.opacity = '1';
            invalidIcon.style.opacity = '0';
            input.style.borderColor = 'var(--forest-success)';
        } else {
            validIcon.style.opacity = '0';
            invalidIcon.style.opacity = '1';
            input.style.borderColor = 'var(--forest-danger)';
        }
    }
    
    // Email validation
    function validateEmail(input) {
        const validIcon = input.parentElement.querySelector('.valid-icon');
        const invalidIcon = input.parentElement.querySelector('.invalid-icon');
        const email = input.value;
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        if (emailPattern.test(email)) {
            validIcon.style.opacity = '1';
            invalidIcon.style.opacity = '0';
            input.style.borderColor = 'var(--forest-success)';
        } else {
            validIcon.style.opacity = '0';
            invalidIcon.style.opacity = '1';
            input.style.borderColor = 'var(--forest-danger)';
        }
    }
    
    // Password strength indicator
    function checkPasswordStrength(password) {
        const strengthBar = document.getElementById('strengthIndicator');
        const strengthText = document.getElementById('strengthText');
        const requirements = {
            length: document.getElementById('req-length'),
            uppercase: document.getElementById('req-uppercase'),
            number: document.getElementById('req-number'),
            special: document.getElementById('req-special')
        };
        
        // Reset
        strengthBar.className = 'strength-indicator';
        strengthBar.style.width = '0%';
        strengthText.textContent = '';
        
        if (password.length === 0) {
            updateAllRequirements(requirements, false);
            return;
        }
        
        let strength = 0;
        let width = '0%';
        let color = '';
        let text = '';
        let strengthClass = '';
        
        // Check requirements
        const hasLength = password.length >= 8;
        const hasUppercase = /[A-Z]/.test(password);
        const hasNumber = /[0-9]/.test(password);
        const hasSpecial = /[^A-Za-z0-9]/.test(password);
        
        // Update requirement indicators
        updateRequirement(requirements.length, hasLength);
        updateRequirement(requirements.uppercase, hasUppercase);
        updateRequirement(requirements.number, hasNumber);
        updateRequirement(requirements.special, hasSpecial);
        
        // Calculate strength
        if (hasLength) strength += 1;
        if (hasUppercase) strength += 1;
        if (hasNumber) strength += 1;
        if (hasSpecial) strength += 1;
        
        // Determine strength level
        if (strength === 0) {
            width = '0%';
            strengthClass = '';
            text = '';
        } else if (strength <= 1) {
            width = '25%';
            color = 'var(--forest-danger)';
            strengthClass = 'weak';
            text = 'Weak Password';
        } else if (strength <= 2) {
            width = '50%';
            color = 'var(--forest-warning)';
            strengthClass = 'medium';
            text = 'Medium Password';
        } else if (strength <= 3) {
            width = '75%';
            color = 'var(--forest-success)';
            strengthClass = 'strong';
            text = 'Strong Password';
        } else {
            width = '100%';
            color = 'var(--forest-success)';
            strengthClass = 'strong';
            text = 'Very Strong Password';
        }
        
        // Update UI
        strengthBar.style.width = width;
        strengthBar.style.backgroundColor = color;
        strengthBar.className = `strength-indicator strength-${strengthClass}`;
        
        strengthText.textContent = text;
        strengthText.style.color = color;
        
        // Update validation icon
        const validIcon = document.querySelector('#password').parentElement.parentElement.querySelector('.valid-icon');
        const invalidIcon = document.querySelector('#password').parentElement.parentElement.querySelector('.invalid-icon');
        
        if (strength >= 3) {
            validIcon.style.opacity = '1';
            invalidIcon.style.opacity = '0';
            document.getElementById('password').style.borderColor = 'var(--forest-success)';
        } else {
            validIcon.style.opacity = '0';
            invalidIcon.style.opacity = '1';
            document.getElementById('password').style.borderColor = 'var(--forest-danger)';
        }
    }
    
    // Update requirement indicator
    function updateRequirement(element, isValid) {
        if (isValid) {
            element.classList.add('valid');
            element.querySelector('i').classList.remove('fa-times');
            element.querySelector('i').classList.add('fa-check');
            element.style.animation = 'requirementValid 0.3s ease-out';
        } else {
            element.classList.remove('valid');
            element.querySelector('i').classList.remove('fa-check');
            element.querySelector('i').classList.add('fa-times');
            element.style.animation = 'requirementInvalid 0.3s ease-out';
        }
        
        setTimeout(() => {
            element.style.animation = '';
        }, 300);
    }
    
    // Update all requirements
    function updateAllRequirements(requirements, isValid) {
        Object.values(requirements).forEach(req => {
            if (isValid) {
                req.classList.add('valid');
                req.querySelector('i').classList.remove('fa-times');
                req.querySelector('i').classList.add('fa-check');
            } else {
                req.classList.remove('valid');
                req.querySelector('i').classList.remove('fa-check');
                req.querySelector('i').classList.add('fa-times');
            }
        });
    }
    
    // Password match validation
    function checkPasswordMatch() {
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm-password').value;
        const matchElement = document.getElementById('passwordMatch');
        const validIcon = document.querySelector('#confirm-password').parentElement.parentElement.querySelector('.valid-icon');
        const invalidIcon = document.querySelector('#confirm-password').parentElement.parentElement.querySelector('.invalid-icon');
        
        if (confirmPassword.length === 0) {
            matchElement.classList.remove('show');
            matchElement.innerHTML = '';
            matchElement.className = 'match-indicator';
            validIcon.style.opacity = '0';
            invalidIcon.style.opacity = '0';
            document.getElementById('confirm-password').style.borderColor = '';
            return;
        }
        
        if (password === confirmPassword) {
            matchElement.innerHTML = '<i class="fas fa-check-circle me-1"></i> Passwords match';
            matchElement.className = 'match-indicator show match-success';
            validIcon.style.opacity = '1';
            invalidIcon.style.opacity = '0';
            document.getElementById('confirm-password').style.borderColor = 'var(--forest-success)';
        } else {
            matchElement.innerHTML = '<i class="fas fa-times-circle me-1"></i> Passwords do not match';
            matchElement.className = 'match-indicator show match-error';
            validIcon.style.opacity = '0';
            invalidIcon.style.opacity = '1';
            document.getElementById('confirm-password').style.borderColor = 'var(--forest-danger)';
        }
    }
    
    // Form validation
    document.getElementById('registerForm').addEventListener('submit', function(e) {
        const fullName = document.getElementById('full-name').value.trim();
        const email = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm-password').value;
        const terms = document.getElementById('terms').checked;
        
        let isValid = true;
        let errorMessage = '';
        
        if (!fullName || fullName.length < 2) {
            isValid = false;
            errorMessage = 'Please enter a valid name (at least 2 characters)';
            showNotification(errorMessage, 'error');
            document.getElementById('full-name').focus();
            e.preventDefault();
            return false;
        }
        
        if (!email || !isValidEmail(email)) {
            isValid = false;
            errorMessage = 'Please enter a valid email address';
            showNotification(errorMessage, 'error');
            document.getElementById('email').focus();
            e.preventDefault();
            return false;
        }
        
        if (!password || password.length < 8) {
            isValid = false;
            errorMessage = 'Password must be at least 8 characters';
            showNotification(errorMessage, 'error');
            document.getElementById('password').focus();
            e.preventDefault();
            return false;
        }
        
        if (password !== confirmPassword) {
            isValid = false;
            errorMessage = 'Passwords do not match';
            showNotification(errorMessage, 'error');
            document.getElementById('confirm-password').focus();
            e.preventDefault();
            return false;
        }
        
        if (!terms) {
            isValid = false;
            errorMessage = 'You must accept the Terms of Service';
            showNotification(errorMessage, 'error');
            e.preventDefault();
            return false;
        }
        
        // Show loading state
        const submitBtn = document.getElementById('submitBtn');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="loading"></span>Creating Account...';
        submitBtn.disabled = true;
        
        // Add ripple effect
        createRippleEffect(submitBtn);
        
        // Add a slight delay for better UX
        setTimeout(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }, 2000);
        
        return true;
    });
    
    function isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
    
    // Notification system
    function showNotification(message, type) {
        // Remove existing notifications
        const existingNotifications = document.querySelectorAll('.notification');
        existingNotifications.forEach(notification => {
            notification.parentNode.removeChild(notification);
        });
        
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'error' ? 'exclamation-circle' : 'check-circle'} me-2"></i>
            <span>${message}</span>
        `;
        
        // Style the notification
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 1rem 1.5rem;
            border-radius: 12px;
            background: ${type === 'error' ? 'var(--forest-danger)' : 'var(--forest-success)'};
            color: white;
            font-weight: 600;
            z-index: 10000;
            animation: notificationSlideIn 0.3s ease-out;
            box-shadow: var(--box-shadow);
            display: flex;
            align-items: center;
            min-width: 300px;
            border-left: 4px solid ${type === 'error' ? 'var(--forest-danger)' : 'var(--forest-success)'};
        `;
        
        document.body.appendChild(notification);
        
        // Remove after 3 seconds
        setTimeout(() => {
            notification.style.animation = 'notificationSlideOut 0.3s ease-in';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        }, 3000);
    }
    
    // Add CSS for notification animations
    document.addEventListener('DOMContentLoaded', function() {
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
            
            @keyframes notificationSlideIn {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            
            @keyframes notificationSlideOut {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
        `;
        document.head.appendChild(style);
        
        // Add focus animations to inputs
        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.parentElement.style.transform = 'translateY(-2px)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.parentElement.style.transform = 'translateY(0)';
            });
        });
        
        // Add ripple effect to buttons
        document.querySelectorAll('.btn, .login-link, .toggle-password').forEach(button => {
            button.addEventListener('click', function(e) {
                createRippleEffect(this);
            });
        });
        
        // Add hover effect to login link
        const loginLink = document.querySelector('.login-link');
        loginLink.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
        });
        
        loginLink.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
        
        // Add hover effect to terms checkbox
        const termsCheck = document.querySelector('.terms-check');
        termsCheck.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
        });
        
        termsCheck.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
        
        // Initialize strength check
        checkPasswordStrength('');
        
        // Add focus to first input
        setTimeout(() => {
            document.getElementById('full-name').focus();
        }, 500);
    });
</script>

</body>
</html>