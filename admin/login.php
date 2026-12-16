<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = "Security check failed. Please refresh and try again.";
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $conn->prepare("SELECT * FROM admin WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user) {
            if (password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['admin'] = true;
                $_SESSION['admin_id'] = (int)$user['id'];
                $_SESSION['admin_email'] = $user['email'];
                $_SESSION['admin_name'] = $user['name'];
                $_SESSION['admin_role'] = $user['role'] ?? 'admin';

                if (table_exists($conn, 'admin_logs')) {
                    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
                    $log_stmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, ip_address) VALUES (?, 'Login', ?)");
                    if ($log_stmt) {
                        $log_stmt->bind_param("is", $user['id'], $ip);
                        $log_stmt->execute();
                        $log_stmt->close();
                    }
                }

                header("Location: dashboard.php");
                exit;
            } else {
                $error = "Invalid password!";
            }
        } else {
            $error = "No admin found with this email!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - NewsHub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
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
            --danger: #e74c3c;
            --warning: #f39c12;
            --success: #2ecc71;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #f0f7f1 0%, #e8f5e9 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        
        /* Floating leaves animation */
        .leaves-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
            overflow: hidden;
        }
        
        .leaf {
            position: absolute;
            width: 20px;
            height: 20px;
            background: linear-gradient(135deg, #71b280 0%, #134E5E 100%);
            clip-path: polygon(50% 0%, 0% 100%, 100% 100%);
            opacity: 0.1;
            animation: float 20s infinite linear;
        }
        
        @keyframes float {
            0% {
                transform: translateY(100vh) rotate(0deg);
                opacity: 0;
            }
            10% {
                opacity: 0.1;
            }
            90% {
                opacity: 0.1;
            }
            100% {
                transform: translateY(-100px) rotate(720deg);
                opacity: 0;
            }
        }
        
        /* Login Card */
        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(19, 78, 94, 0.15);
            width: 100%;
            max-width: 450px;
            overflow: hidden;
            border: 2px solid rgba(113, 178, 128, 0.1);
            animation: slideUp 0.6s ease-out;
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
        
        /* Header Section */
        .login-header {
            background: linear-gradient(135deg, #134E5E 0%, #0a2f3a 100%);
            padding: 40px 30px;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .login-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, 
                transparent, 
                rgba(113, 178, 128, 0.6), 
                transparent
            );
            animation: shimmer 3s infinite;
        }
        
        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        
        .admin-icon {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 32px;
            border: 3px solid rgba(113, 178, 128, 0.3);
            animation: pulse 2s infinite alternate;
        }
        
        @keyframes pulse {
            from { box-shadow: 0 0 0 0 rgba(113, 178, 128, 0.4); }
            to { box-shadow: 0 0 0 10px rgba(113, 178, 128, 0); }
        }
        
        .login-header h1 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
            background: linear-gradient(135deg, #a8d5b5 0%, #ffffff 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .login-header p {
            color: #a8d5b5;
            font-size: 14px;
            opacity: 0.9;
        }
        
        /* Form Section */
        .login-form {
            padding: 40px 30px;
            background: #f8faf9;
        }
        
        /* Error Message */
        .error-message {
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.1) 0%, rgba(231, 76, 60, 0.05) 100%);
            border: 2px solid rgba(231, 76, 60, 0.2);
            color: #134E5E;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: shake 0.5s ease-in-out;
            font-weight: 600;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        /* Form Groups */
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-label {
            display: block;
            color: #134E5E;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .input-container {
            position: relative;
        }
        
        .input-container i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #71b280;
            z-index: 2;
        }
        
        .form-input {
            width: 100%;
            padding: 15px 15px 15px 45px;
            border: 2px solid #e8f5e9;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: white;
            color: #134E5E;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #71b280;
            box-shadow: 0 0 0 4px rgba(113, 178, 128, 0.2);
        }
        
        /* Password Container */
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
            color: #71b280;
            cursor: pointer;
            font-size: 18px;
            padding: 5px;
            transition: all 0.3s ease;
        }
        
        .toggle-password:hover {
            color: #134E5E;
            transform: translateY(-50%) scale(1.1);
        }
        
        /* Submit Button */
        .submit-btn {
            width: 100%;
            background: linear-gradient(135deg, #134E5E 0%, #0a2f3a 100%);
            color: white;
            padding: 16px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
        }
        
        .submit-btn:hover {
            background: linear-gradient(135deg, #0a2f3a 0%, #134E5E 100%);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(19, 78, 94, 0.3);
        }
        
        /* Divider */
        .divider {
            display: flex;
            align-items: center;
            margin: 30px 0;
            color: #71b280;
        }
        
        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, 
                transparent, 
                #71b280, 
                transparent
            );
        }
        
        .divider span {
            padding: 0 15px;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        /* Author Login Button */
        .author-btn {
            width: 100%;
            background: linear-gradient(135deg, #11998e 0%, #71b280 100%);
            color: white;
            padding: 16px;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            margin-bottom: 20px;
        }
        
        .author-btn:hover {
            background: linear-gradient(135deg, #71b280 0%, #11998e 100%);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(113, 178, 128, 0.3);
        }
        
        /* Back Link */
        .back-link {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            color: #71b280;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            padding: 10px;
            border-radius: 8px;
        }
        
        .back-link:hover {
            color: #134E5E;
            background: rgba(113, 178, 128, 0.1);
            transform: translateX(-5px);
        }
        
        /* Security Notice */
        .security-notice {
            background: rgba(240, 247, 241, 0.8);
            padding: 15px;
            border-radius: 10px;
            margin-top: 25px;
            border-left: 3px solid #71b280;
            font-size: 13px;
            color: #134E5E;
        }
        
        /* Footer */
        .login-footer {
            background: #f0f7f1;
            border-top: 1px solid #e8f5e9;
            padding: 20px;
            text-align: center;
            color: #5D737E;
            font-size: 13px;
        }
        
        /* Responsive */
        @media (max-width: 480px) {
            .login-card {
                border-radius: 15px;
            }
            
            .login-header {
                padding: 30px 20px;
            }
            
            .login-form {
                padding: 30px 20px;
            }
            
            .admin-icon {
                width: 60px;
                height: 60px;
                font-size: 24px;
            }
            
            .login-header h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <!-- Floating leaves -->
    <div class="leaves-container" id="leavesContainer"></div>
    
    <!-- Login Card -->
    <div class="login-card">
        <!-- Header -->
        <div class="login-header">
            <div class="admin-icon">
                <i class="fas fa-user-shield"></i>
            </div>
            <h1>Admin Portal</h1>
            <p>NewsHub Management System - Secure Access</p>
        </div>
        
        <!-- Form -->
        <div class="login-form">
            <?php if($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="loginForm">
                <?= csrf_field() ?>
                <!-- Email -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-envelope"></i>
                        Email Address
                    </label>
                    <div class="input-container">
                        <i class="fas fa-envelope"></i>
                        <input type="email" 
                               name="email" 
                               class="form-input" 
                               placeholder="admin@newshub.com" 
                               required
                               autofocus>
                    </div>
                </div>
                
                <!-- Password -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-lock"></i>
                        Password
                    </label>
                    <div class="password-container">
                        <div class="input-container">
                            <i class="fas fa-lock"></i>
                            <input type="password" 
                                   name="password" 
                                   id="passwordInput"
                                   class="form-input" 
                                   placeholder="Enter your password" 
                                   required>
                        </div>
                        <button type="button" class="toggle-password" id="togglePassword">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Submit Button -->
                <button type="submit" class="submit-btn" id="submitBtn">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>Sign In as Administrator</span>
                </button>
            </form>
            
            <!-- Divider -->
            <div class="divider">
                <span>or</span>
            </div>
            
            <!-- Author Login -->
            <a href="../author/login.php" class="author-btn">
                <i class="fas fa-user-edit"></i>
                <span>Login as Author</span>
            </a>
            
            <!-- Back to User Login -->
            <a href="../user/login.php" class="back-link">
                <i class="fas fa-arrow-left"></i>
                <span>Back to User Login</span>
            </a>
            
            <!-- Security Notice -->
            <div class="security-notice">
                <div class="flex items-center gap-3 mb-2">
                    <i class="fas fa-shield-alt text-[#71b280]"></i>
                    <span class="font-semibold">Security Notice</span>
                </div>
                <p class="text-sm">
                    Authorized personnel only. Admin access provides full system management 
                    capabilities including user management, content moderation, and analytics.
                </p>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="login-footer">
            <p>&copy; <?= date('Y') ?> NewsHub | Admin Portal v2.0</p>
            <p class="text-xs mt-2 text-gray-500">For authorized personnel only</p>
        </div>
    </div>

    <script>
        // Create floating leaves
        function createLeaves() {
            const container = document.getElementById('leavesContainer');
            const leafCount = 12;
            
            for (let i = 0; i < leafCount; i++) {
                const leaf = document.createElement('div');
                leaf.className = 'leaf';
                
                // Random size
                const size = Math.random() * 15 + 10;
                leaf.style.width = `${size}px`;
                leaf.style.height = `${size}px`;
                
                // Random position
                leaf.style.left = `${Math.random() * 100}%`;
                
                // Random animation
                const delay = Math.random() * 15;
                const duration = Math.random() * 15 + 15;
                leaf.style.animationDelay = `${delay}s`;
                leaf.style.animationDuration = `${duration}s`;
                
                // Random opacity
                leaf.style.opacity = Math.random() * 0.08 + 0.02;
                
                container.appendChild(leaf);
            }
        }
        
        // Toggle password visibility
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('passwordInput');
        
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // Toggle icon
            const icon = this.querySelector('i');
            if (type === 'text') {
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
                this.style.color = '#134E5E';
            } else {
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
                this.style.color = '#71b280';
            }
        });
        
        // Form submission
        const loginForm = document.getElementById('loginForm');
        const submitBtn = document.getElementById('submitBtn');
        
        loginForm.addEventListener('submit', function(e) {
            const submitIcon = submitBtn.querySelector('i');
            const submitText = submitBtn.querySelector('span');
            
            // Show loading state
            submitIcon.classList.remove('fa-sign-in-alt');
            submitIcon.classList.add('fa-spinner', 'fa-spin');
            submitText.textContent = 'Signing In...';
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.8';
            
            // Allow form submission
            return true;
        });
        
        // Focus effects
        const inputs = document.querySelectorAll('.form-input');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'translateY(-2px)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'translateY(0)';
            });
        });
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl + Enter to submit
            if (e.ctrlKey && e.key === 'Enter') {
                e.preventDefault();
                loginForm.submit();
            }
            
            // Escape to go back
            if (e.key === 'Escape') {
                window.location.href = '../user/login.php';
            }
            
            // Alt + A for author login
            if (e.altKey && e.key === 'a') {
                e.preventDefault();
                window.location.href = '../author/login.php';
            }
        });
        
        // Initialize on load
        document.addEventListener('DOMContentLoaded', function() {
            createLeaves();
            
            // Auto focus email input
            const emailInput = document.querySelector('input[name="email"]');
            setTimeout(() => {
                emailInput.focus();
            }, 100);
            
            // Add ripple effect to buttons
            const buttons = document.querySelectorAll('button, .author-btn, .back-link');
            buttons.forEach(button => {
                button.addEventListener('click', function(e) {
                    const rect = this.getBoundingClientRect();
                    const x = e.clientX - rect.left;
                    const y = e.clientY - rect.top;
                    
                    const ripple = document.createElement('span');
                    ripple.style.position = 'absolute';
                    ripple.style.left = x + 'px';
                    ripple.style.top = y + 'px';
                    ripple.style.width = '0';
                    ripple.style.height = '0';
                    ripple.style.borderRadius = '50%';
                    ripple.style.background = 'rgba(255, 255, 255, 0.3)';
                    ripple.style.transform = 'translate(-50%, -50%)';
                    ripple.style.animation = 'ripple 0.6s linear';
                    
                    this.style.position = 'relative';
                    this.style.overflow = 'hidden';
                    this.appendChild(ripple);
                    
                    setTimeout(() => {
                        ripple.remove();
                    }, 600);
                });
            });
            
            // Add CSS for ripple effect
            const style = document.createElement('style');
            style.textContent = `
                @keyframes ripple {
                    to {
                        width: 300px;
                        height: 300px;
                        opacity: 0;
                    }
                }
            `;
            document.head.appendChild(style);
        });
        
        // Form validation
        loginForm.addEventListener('input', function() {
            const email = document.querySelector('input[name="email"]').value;
            const password = document.getElementById('passwordInput').value;
            
            // Enable/disable submit button
            if (email && password.length >= 6) {
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
            } else {
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.5';
            }
        });
    </script>
</body>
</html>