<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Check if already logged in
if (isset($_SESSION['author_id'], $_SESSION['author_role']) && $_SESSION['author_role'] === 'author') {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = "Invalid security token. Please refresh the page and try again.";
    } else {
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $error = "Please enter both email and password.";
        } else {
            // Check author in database
            $stmt = $conn->prepare("SELECT id, name, email, password, author_status, profile_picture FROM authors WHERE email = ? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows > 0) {
                $author = $result->fetch_assoc();

                // Verify password
                if (password_verify($password, $author['password'])) {
                    $statusLower = strtolower((string)($author['author_status'] ?? 'pending'));
                    // Check account status
                    if (in_array($statusLower, ['active', 'approved'], true)) {
                        session_regenerate_id(true);

                        // Set session variables
                        $_SESSION['author_id'] = (int)$author['id'];
                        $_SESSION['author_name'] = $author['name'];
                        $_SESSION['author_email'] = $author['email'];
                        $_SESSION['author_status'] = $author['author_status'];
                        $_SESSION['author_role'] = 'author';
                        $_SESSION['profile_pic'] = $author['profile_picture'] ?: 'author_default.jpg';

                        // Update last login
                        $update = $conn->prepare("UPDATE authors SET last_login = NOW() WHERE id = ?");
                        $update->bind_param("i", $author['id']);
                        $update->execute();

                        // Redirect to dashboard
                        header("Location: dashboard.php");
                        exit;
                    } else {
                        $statusLabel = ucfirst($statusLower);
                        $error = "Your account is currently {$statusLabel}. Please contact admin for approval.";
                    }
                } else {
                    $error = "Invalid email or password!";
                }
            } else {
                $error = "Invalid email or password!";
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
    <title>Author Login | NewsHub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --forest-green: #134E5E;
            --forest-dark: #0a2f3a;
            --forest-light: #71B280;
            --forest-accent: #11998e;
            --forest-mint: #a8d5b5;
            --forest-bg: #F0F7F1;
            --forest-card: #ffffff;
            --forest-border: #e8f5e9;
            --forest-text: #134E5E;
            --forest-gradient: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
        }
        
        body {
            background: linear-gradient(135deg, #F0F7F1 0%, #e8f5e9 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        
        /* Floating leaves animation */
        .leaf {
            position: fixed;
            width: 20px;
            height: 20px;
            background: linear-gradient(135deg, #71B280 0%, #134E5E 100%);
            clip-path: polygon(50% 0%, 0% 100%, 100% 100%);
            opacity: 0.1;
            z-index: -1;
            animation: float 25s infinite linear;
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
        
        /* Header */
        .login-header {
            background: var(--forest-gradient);
            padding: 40px 30px;
            border-radius: 18px 18px 0 0;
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
                rgba(255, 255, 255, 0.6), 
                transparent
            );
        }
        
        .author-icon {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: white;
            margin: 0 auto 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            animation: pulse 2s infinite alternate;
        }
        
        @keyframes pulse {
            from { 
                box-shadow: 0 0 0 0 rgba(255, 255, 255, 0.4); 
            }
            to { 
                box-shadow: 0 0 0 10px rgba(255, 255, 255, 0); 
            }
        }
        
        /* Error Message */
        .error-alert {
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.1) 0%, rgba(231, 76, 60, 0.05) 100%);
            border: 2px solid rgba(231, 76, 60, 0.2);
            border-left: 4px solid #e74c3c;
            animation: shake 0.5s ease-in-out;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        /* Form Elements */
        .form-input {
            border: 2px solid #e8f5e9;
            transition: all 0.3s ease;
            background: white;
            color: #134E5E;
        }
        
        .form-input:focus {
            border-color: #71B280;
            box-shadow: 0 0 0 4px rgba(113, 178, 128, 0.2);
            outline: none;
        }
        
        /* Submit Button */
        .submit-btn {
            background: var(--forest-gradient);
            color: white;
            transition: all 0.3s ease;
            box-shadow: 0 6px 20px rgba(19, 78, 94, 0.3);
        }
        
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(19, 78, 94, 0.4);
        }
        
        /* Author Button */
        .author-btn {
            background: linear-gradient(135deg, #11998e 0%, #71B280 100%);
            color: white;
            transition: all 0.3s ease;
        }
        
        .author-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(113, 178, 128, 0.3);
        }
        
        /* Security Notice */
        .security-notice {
            border-left: 3px solid #71B280;
            background: rgba(240, 247, 241, 0.8);
        }
        
        /* Password Toggle */
        .password-toggle {
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #71B280;
            transition: all 0.3s;
        }
        
        .password-toggle:hover {
            color: #134E5E;
        }
        
        /* Divider */
        .divider {
            height: 1px;
            background: linear-gradient(90deg, 
                transparent, 
                #71B280, 
                transparent
            );
        }
        
        /* Loading Spinner */
        .loading-spinner {
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Back Link */
        .back-link {
            transition: all 0.3s ease;
        }
        
        .back-link:hover {
            color: #134E5E;
            background: rgba(113, 178, 128, 0.1);
            transform: translateX(-5px);
        }
    </style>
</head>
<body class="flex flex-col min-h-screen">
    
    <!-- Create floating leaves -->
    <div id="leavesContainer"></div>
    
    <!-- Main Content -->
    <div class="flex-1 flex items-center justify-center px-4 py-8">
        <div class="w-full max-w-md">
            <!-- Login Card -->
            <div class="login-card">
                <!-- Header -->
                <div class="login-header text-center text-white">
                    <div class="author-icon">
                        <i class="fas fa-pen-nib"></i>
                    </div>
                    <h1 class="text-2xl font-bold mb-2">Author Portal</h1>
                    <p class="text-white/80">NewsHub Content Management System</p>
                </div>
                
                <!-- Form -->
                <div class="p-8">
                    <?php if($error): ?>
                        <div class="error-alert rounded-lg p-4 mb-6 flex items-start gap-3">
                            <i class="fas fa-exclamation-circle text-red-500 text-lg mt-1"></i>
                            <div class="text-red-700 font-medium"><?= e($error) ?></div>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" id="loginForm">
                        <?= csrf_field() ?>
                        <!-- Email -->
                        <div class="mb-6">
                            <label class="block text-[#134E5E] font-semibold mb-2 text-sm">
                                <i class="fas fa-envelope mr-2"></i>Email Address
                            </label>
                            <div class="relative">
                                <input type="email" 
                                       name="email" 
                                       class="form-input w-full px-4 py-3 pl-12 rounded-lg"
                                       placeholder="author@newshub.com"
                                       required
                                       autofocus>
                                <i class="fas fa-envelope absolute left-4 top-1/2 transform -translate-y-1/2 text-[#71B280]"></i>
                            </div>
                        </div>
                        
                        <!-- Password -->
                        <div class="mb-6">
                            <label class="block text-[#134E5E] font-semibold mb-2 text-sm">
                                <i class="fas fa-lock mr-2"></i>Password
                            </label>
                            <div class="relative">
                                <input type="password" 
                                       name="password" 
                                       id="passwordInput"
                                       class="form-input w-full px-4 py-3 pl-12 pr-12 rounded-lg"
                                       placeholder="Enter your password"
                                       required>
                                <i class="fas fa-lock absolute left-4 top-1/2 transform -translate-y-1/2 text-[#71B280]"></i>
                                <button type="button" 
                                        class="password-toggle absolute right-3 top-1/2 transform -translate-y-1/2"
                                        id="togglePassword">
                                    <i class="far fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <!-- Remember & Forgot -->
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center">
                                <input type="checkbox" 
                                       id="remember" 
                                       name="remember"
                                       class="w-4 h-4 text-[#71B280] border-[#e8f5e9] rounded focus:ring-[#71B280] focus:ring-2">
                                <label for="remember" class="ml-2 text-sm text-[#5D737E] cursor-pointer">
                                    Remember me
                                </label>
                            </div>
                            <a href="forgot-password.php" 
                               class="text-sm text-[#71B280] hover:text-[#134E5E] transition-colors flex items-center">
                                <i class="fas fa-key mr-1"></i> Forgot Password?
                            </a>
                        </div>
                        
                        <!-- Submit Button -->
                        <button type="submit" 
                                class="submit-btn w-full py-3 rounded-lg font-semibold flex items-center justify-center gap-2 mb-6"
                                id="submitBtn">
                            <i class="fas fa-sign-in-alt"></i>
                            <span>Login as Author</span>
                        </button>
                        
                        <!-- Loading -->
                        <div id="loading" class="hidden text-center mb-6">
                            <div class="inline-flex items-center text-[#71B280]">
                                <i class="fas fa-spinner loading-spinner mr-2"></i>
                                <span>Authenticating, please wait...</span>
                            </div>
                        </div>
                        
                        <!-- Divider -->
                        <div class="flex items-center mb-6">
                            <div class="divider flex-1"></div>
                            <span class="mx-4 text-sm text-[#5D737E] font-medium">OR</span>
                            <div class="divider flex-1"></div>
                        </div>
                        
                        <!-- Alternative Buttons -->
                        <div class="space-y-3 mb-6">
                            <a href="register.php" 
                               class="author-btn block py-3 rounded-lg font-semibold text-center flex items-center justify-center gap-2">
                                <i class="fas fa-user-plus"></i>
                                <span>Register as Author</span>
                            </a>
                            
                            <a href="../user/login.php" 
                               class="block py-3 rounded-lg font-semibold text-center border-2 border-[#71B280] text-[#134E5E] hover:bg-[#F0F7F1] transition-colors flex items-center justify-center gap-2">
                                <i class="fas fa-user"></i>
                                <span>User Login</span>
                            </a>
                        </div>
                        
                        <!-- Navigation Links -->
                        <div class="flex flex-wrap gap-4 justify-center text-sm">
                            <a href="../index.php" 
                               class="back-link text-[#71B280] hover:text-[#134E5E] px-3 py-2 rounded-lg flex items-center gap-2">
                                <i class="fas fa-home"></i>
                                <span>Back to Home</span>
                            </a>
                            <a href="../admin/login.php" 
                               class="back-link text-[#71B280] hover:text-[#134E5E] px-3 py-2 rounded-lg flex items-center gap-2">
                                <i class="fas fa-user-shield"></i>
                                <span>Admin Login</span>
                            </a>
                        </div>
                    </form>
                    
                    <!-- Security Notice -->
                    <div class="security-notice p-4 rounded-lg mt-6">
                        <div class="flex items-start gap-3">
                            <i class="fas fa-shield-alt text-[#71B280] text-lg"></i>
                            <div>
                                <h4 class="font-semibold text-[#134E5E] mb-1">Secure Login</h4>
                                <p class="text-sm text-[#5D737E]">
                                    Authorized access only. All login activities are monitored and logged.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Footer -->
                <div class="bg-[#F0F7F1] border-t border-[#e8f5e9] px-8 py-4 text-center">
                    <p class="text-sm text-[#5D737E]">
                        &copy; <?= date('Y') ?> NewsHub | Author Portal
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Create floating leaves
        function createLeaves() {
            const container = document.getElementById('leavesContainer');
            const leafCount = 8;
            
            for (let i = 0; i < leafCount; i++) {
                const leaf = document.createElement('div');
                leaf.className = 'leaf';
                
                // Random size
                const size = Math.random() * 15 + 10;
                leaf.style.width = `${size}px`;
                leaf.style.height = `${size}px`;
                
                // Random position
                leaf.style.left = `${Math.random() * 100}vw`;
                
                // Random animation
                const delay = Math.random() * 15;
                const duration = Math.random() * 15 + 15;
                leaf.style.animationDelay = `${delay}s`;
                leaf.style.animationDuration = `${duration}s`;
                
                container.appendChild(leaf);
            }
        }
        
        // Password visibility toggle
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
            } else {
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
        
        // Form submission
        const loginForm = document.getElementById('loginForm');
        const submitBtn = document.getElementById('submitBtn');
        const loadingDiv = document.getElementById('loading');
        
        loginForm.addEventListener('submit', function(e) {
            const email = document.querySelector('input[name="email"]').value;
            const password = document.getElementById('passwordInput').value;
            
            // Basic validation
            if (!email || !password) {
                e.preventDefault();
                showError('Please fill in all fields');
                return false;
            }
            
            if (!validateEmail(email)) {
                e.preventDefault();
                showError('Please enter a valid email address');
                return false;
            }
            
            // Show loading
            const submitIcon = submitBtn.querySelector('i');
            const submitText = submitBtn.querySelector('span');
            
            submitIcon.classList.remove('fa-sign-in-alt');
            submitIcon.classList.add('fa-spinner', 'fa-spin');
            submitText.textContent = 'Authenticating...';
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.8';
            loadingDiv.classList.remove('hidden');
            
            return true;
        });
        
        // Email validation
        function validateEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
        
        // Show error function
        function showError(message) {
            // Check if error alert exists
            let errorAlert = document.querySelector('.error-alert');
            
            if (!errorAlert) {
                // Create new error alert
                errorAlert = document.createElement('div');
                errorAlert.className = 'error-alert rounded-lg p-4 mb-6 flex items-start gap-3';
                errorAlert.innerHTML = `
                    <i class="fas fa-exclamation-circle text-red-500 text-lg mt-1"></i>
                    <div class="text-red-700 font-medium">${message}</div>
                `;
                
                const form = document.querySelector('form');
                form.parentNode.insertBefore(errorAlert, form);
            } else {
                errorAlert.querySelector('div').textContent = message;
            }
            
            // Add shake animation
            errorAlert.style.animation = 'none';
            setTimeout(() => {
                errorAlert.style.animation = 'shake 0.5s ease-in-out';
            }, 10);
            
            // Scroll to error
            errorAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        
        // Remember me functionality
        const rememberCheckbox = document.getElementById('remember');
        const emailInput = document.querySelector('input[name="email"]');
        
        // Check for saved email
        window.addEventListener('load', function() {
            const savedEmail = localStorage.getItem('author_remember_email');
            if (savedEmail) {
                emailInput.value = savedEmail;
                rememberCheckbox.checked = true;
            }
            
            // Create leaves
            createLeaves();
        });
        
        // Save email on remember checkbox change
        rememberCheckbox.addEventListener('change', function() {
            if (this.checked && emailInput.value) {
                localStorage.setItem('author_remember_email', emailInput.value);
            } else {
                localStorage.removeItem('author_remember_email');
            }
        });
        
        // Input validation
        emailInput.addEventListener('blur', function() {
            if (this.value && !validateEmail(this.value)) {
                this.classList.add('border-red-300', 'bg-red-50');
            } else {
                this.classList.remove('border-red-300', 'bg-red-50');
                this.classList.add('border-[#e8f5e9]', 'bg-white');
            }
        });
        
        passwordInput.addEventListener('blur', function() {
            if (this.value && this.value.length < 6) {
                this.classList.add('border-yellow-300', 'bg-yellow-50');
            } else {
                this.classList.remove('border-yellow-300', 'bg-yellow-50');
                this.classList.add('border-[#e8f5e9]', 'bg-white');
            }
        });
        
        // Real-time validation
        emailInput.addEventListener('input', function() {
            if (this.value && !validateEmail(this.value)) {
                this.classList.add('border-red-300', 'bg-red-50');
            } else {
                this.classList.remove('border-red-300', 'bg-red-50');
                this.classList.add('border-[#e8f5e9]', 'bg-white');
            }
        });
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl + Enter to submit
            if (e.ctrlKey && e.key === 'Enter') {
                e.preventDefault();
                loginForm.submit();
            }
            
            // Escape to clear form
            if (e.key === 'Escape') {
                loginForm.reset();
                localStorage.removeItem('author_remember_email');
            }
            
            // Alt + R for register
            if (e.altKey && e.key === 'r') {
                e.preventDefault();
                window.location.href = 'register.php';
            }
            
            // Alt + H for home
            if (e.altKey && e.key === 'h') {
                e.preventDefault();
                window.location.href = '../index.php';
            }
        });
        
        // Form field focus effects
        const formInputs = document.querySelectorAll('.form-input');
        formInputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'translateY(-2px)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'translateY(0)';
            });
        });
        
        // Button hover effects
        const buttons = document.querySelectorAll('button, .author-btn, a[href]');
        buttons.forEach(button => {
            button.addEventListener('mouseenter', function() {
                if (!this.disabled) {
                    this.style.transform = 'translateY(-2px)';
                }
            });
            
            button.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
        
        // Auto focus email input
        setTimeout(() => {
            emailInput.focus();
        }, 100);
    </script>
</body>
</html>