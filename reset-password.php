<?php
session_start();
require 'admin/config.php';

// Check if OTP is verified and not expired (10 minute window)
if (!isset($_SESSION['otp_verified']) || !isset($_SESSION['reset_email'])) {
    header("Location: forgot-password.php");
    exit;
}

// Check if OTP verification is still valid (within 10 minutes)
if (isset($_SESSION['otp_verified_time']) && (time() - $_SESSION['otp_verified_time'] > 600)) {
    // OTP verification expired
    session_unset();
    session_destroy();
    header("Location: forgot-password.php?expired=1");
    exit;
}

$email = $_SESSION['reset_email'];
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate password
    $errors = [];
    
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
    }
    
    if (!preg_match("/[a-z]/", $password)) {
        $errors[] = "Password must contain at least one lowercase letter.";
    }
    
    if (!preg_match("/[A-Z]/", $password)) {
        $errors[] = "Password must contain at least one uppercase letter.";
    }
    
    if (!preg_match("/[0-9]/", $password)) {
        $errors[] = "Password must contain at least one number.";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }
    
    if (empty($errors)) {
        // Hash the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Update password and clear OTP data
        $stmt = $conn->prepare("UPDATE users SET password = ?, otp_code = NULL, otp_expire = NULL WHERE email = ?");
        $stmt->bind_param("ss", $hashed_password, $email);
        
        if ($stmt->execute()) {
            // Clear all session data
            $_SESSION = array();
            session_destroy();
            
            // Start new session for success message
            session_start();
            $_SESSION['reset_success'] = "Password changed successfully! You can now login with your new password.";
            
            header("Location: login.php");
            exit;
        } else {
            $message = "Failed to update password. Please try again.";
            $message_type = 'danger';
        }
        $stmt->close();
    } else {
        $message = implode("<br>", $errors);
        $message_type = 'danger';
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - NewsHub</title>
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
            --box-shadow: 0 15px 35px rgba(19, 78, 94, 0.15);
            --glow-shadow: 0 0 20px rgba(113, 178, 128, 0.3);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, rgba(19, 78, 94, 0.95), rgba(17, 153, 142, 0.95)), url('uploads/login.jpg') no-repeat center center fixed;
            background-size: cover;
            font-family: 'Segoe UI', system-ui, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
        }

        .leaf {
            position: absolute;
            width: 30px;
            height: 30px;
            background: linear-gradient(135deg, var(--forest-light) 0%, var(--forest-green) 100%);
            clip-path: polygon(50% 0%, 0% 100%, 100% 100%);
            opacity: 0.1;
            animation: floatLeaf 25s infinite linear;
            z-index: 0;
        }

        @keyframes floatLeaf {
            0% { transform: translateY(100vh) rotate(0deg); opacity: 0; }
            10% { opacity: 0.1; }
            90% { opacity: 0.1; }
            100% { transform: translateY(-100px) rotate(720deg); opacity: 0; }
        }

        .container { 
            position: relative;
            z-index: 1;
            animation: containerAppear 1s ease-out;
        }

        @keyframes containerAppear {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card {
            background: var(--forest-card);
            border-radius: 20px;
            box-shadow: var(--box-shadow), var(--glow-shadow);
            border: 2px solid var(--forest-border);
            overflow: hidden;
            transition: var(--transition);
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95);
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(19, 78, 94, 0.2);
        }

        .card-header {
            background: linear-gradient(135deg, var(--forest-green) 0%, var(--forest-dark) 100%);
            color: white;
            text-align: center;
            padding: 2rem 1.5rem;
        }

        .card-header h3 {
            font-weight: 800;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #71b280 0%, #ffffff 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .card-body { padding: 2rem; }

        .form-label {
            font-weight: 600;
            color: var(--forest-green);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-control {
            border-radius: 12px;
            padding: 0.85rem 1rem;
            border: 2px solid var(--forest-border);
            transition: var(--transition);
            font-size: 1rem;
        }

        .form-control:focus {
            border-color: var(--forest-light);
            box-shadow: 0 0 0 4px rgba(113, 178, 128, 0.2);
            outline: none;
        }

        .btn-success {
            background: linear-gradient(135deg, var(--forest-green) 0%, var(--forest-accent) 100%);
            border: none;
            border-radius: 12px;
            padding: 0.85rem;
            font-weight: 600;
            font-size: 1rem;
            transition: var(--transition);
            width: 100%;
            margin-top: 1rem;
            color: white;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(19, 78, 94, 0.3);
        }

        .login-link {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--forest-border);
        }

        .login-link a {
            color: var(--forest-green);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .login-link a:hover {
            color: var(--forest-accent);
            transform: translateX(-5px);
        }

        .alert {
            border-radius: 12px;
            border: none;
            padding: 1rem 1.25rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid;
        }

        .alert-success { border-left-color: var(--forest-success); }
        .alert-danger { border-left-color: var(--forest-danger); }

        .password-strength {
            height: 6px;
            border-radius: 3px;
            margin-top: 8px;
            background: var(--forest-border);
            overflow: hidden;
        }

        .strength-bar {
            height: 100%;
            width: 0;
            border-radius: 3px;
            transition: width 0.3s ease;
        }

        .strength-weak { background-color: var(--forest-danger); }
        .strength-medium { background-color: var(--forest-warning); }
        .strength-strong { background-color: var(--forest-success); }

        .strength-text {
            font-size: 0.85rem;
            margin-top: 5px;
            font-weight: 600;
        }

        .strength-text.weak { color: var(--forest-danger); }
        .strength-text.medium { color: var(--forest-warning); }
        .strength-text.strong { color: var(--forest-success); }

        .password-match {
            font-size: 0.9rem;
            font-weight: 600;
            margin-top: 0.5rem;
            padding: 0.5rem;
            border-radius: 6px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .match-success {
            color: var(--forest-success);
            background: rgba(46, 204, 113, 0.1);
        }

        .match-error {
            color: var(--forest-danger);
            background: rgba(231, 76, 60, 0.1);
        }

        .requirements {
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
            padding: 2px 0;
            color: var(--forest-danger);
        }

        .requirement i {
            margin-right: 0.5rem;
            font-size: 0.8rem;
        }

        .requirement.valid {
            color: var(--forest-success);
        }

        .password-toggle {
            background: transparent;
            border: 2px solid var(--forest-border);
            border-left: none;
            color: var(--forest-green);
            border-radius: 0 12px 12px 0;
        }

        .password-toggle:hover {
            background: var(--forest-light);
            color: white;
        }
    </style>
</head>
<body>
    <div class="leaf" style="top: 10%; left: 5%;"></div>
    <div class="leaf" style="top: 30%; right: 8%; animation-delay: -5s;"></div>
    <div class="leaf" style="bottom: 20%; left: 15%; animation-delay: -12s;"></div>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-key me-2"></i>Reset Password</h3>
                        <p class="mb-0 opacity-75">Create a new strong password</p>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-<?= $message_type ?>">
                                <i class="fas <?= ($message_type=='success')?'fa-check-circle':'fa-exclamation-triangle' ?> me-2"></i>
                                <?= $message ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" id="resetForm">
                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="fas fa-lock"></i> New Password
                                </label>
                                <div class="input-group">
                                    <input type="password" name="password" id="password" class="form-control" placeholder="Enter new password" required>
                                    <button class="btn password-toggle" type="button" onclick="togglePassword('password', this)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="password-strength">
                                    <div class="strength-bar" id="strengthBar"></div>
                                </div>
                                <div class="strength-text" id="strengthText"></div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">
                                    <i class="fas fa-check-circle"></i> Confirm Password
                                </label>
                                <div class="input-group">
                                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Re-enter new password" required>
                                    <button class="btn password-toggle" type="button" onclick="togglePassword('confirm_password', this)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="password-match" id="passwordMatch"></div>
                            </div>

                            <div class="requirements">
                                <div class="requirement" id="reqLength">
                                    <i class="fas fa-times-circle"></i> At least 6 characters
                                </div>
                                <div class="requirement" id="reqLower">
                                    <i class="fas fa-times-circle"></i> At least one lowercase letter
                                </div>
                                <div class="requirement" id="reqUpper">
                                    <i class="fas fa-times-circle"></i> At least one uppercase letter
                                </div>
                                <div class="requirement" id="reqNumber">
                                    <i class="fas fa-times-circle"></i> At least one number
                                </div>
                            </div>

                            <button type="submit" class="btn btn-success" id="submitBtn">
                                <i class="fas fa-sync-alt me-2"></i>Reset Password
                            </button>
                        </form>

                        <div class="login-link">
                            <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        function togglePassword(fieldId, btn) {
            const field = document.getElementById(fieldId);
            const icon = btn.querySelector('i');
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Password strength checker
        const password = document.getElementById('password');
        const confirm = document.getElementById('confirm_password');
        const strengthBar = document.getElementById('strengthBar');
        const strengthText = document.getElementById('strengthText');
        const matchDiv = document.getElementById('passwordMatch');

        const reqLength = document.getElementById('reqLength');
        const reqLower = document.getElementById('reqLower');
        const reqUpper = document.getElementById('reqUpper');
        const reqNumber = document.getElementById('reqNumber');

        function checkStrength() {
            const val = password.value;
            let strength = 0;

            // Length check
            if (val.length >= 6) {
                strength++;
                reqLength.classList.add('valid');
                reqLength.querySelector('i').className = 'fas fa-check-circle';
            } else {
                reqLength.classList.remove('valid');
                reqLength.querySelector('i').className = 'fas fa-times-circle';
            }

            // Lowercase
            if (/[a-z]/.test(val)) {
                strength++;
                reqLower.classList.add('valid');
                reqLower.querySelector('i').className = 'fas fa-check-circle';
            } else {
                reqLower.classList.remove('valid');
                reqLower.querySelector('i').className = 'fas fa-times-circle';
            }

            // Uppercase
            if (/[A-Z]/.test(val)) {
                strength++;
                reqUpper.classList.add('valid');
                reqUpper.querySelector('i').className = 'fas fa-check-circle';
            } else {
                reqUpper.classList.remove('valid');
                reqUpper.querySelector('i').className = 'fas fa-times-circle';
            }

            // Number
            if (/[0-9]/.test(val)) {
                strength++;
                reqNumber.classList.add('valid');
                reqNumber.querySelector('i').className = 'fas fa-check-circle';
            } else {
                reqNumber.classList.remove('valid');
                reqNumber.querySelector('i').className = 'fas fa-times-circle';
            }

            // Update bar and text
            let percent = (strength / 4) * 100;
            strengthBar.style.width = percent + '%';

            if (strength <= 1) {
                strengthBar.className = 'strength-bar strength-weak';
                strengthText.textContent = 'Weak';
                strengthText.className = 'strength-text weak';
            } else if (strength <= 2) {
                strengthBar.className = 'strength-bar strength-medium';
                strengthText.textContent = 'Medium';
                strengthText.className = 'strength-text medium';
            } else {
                strengthBar.className = 'strength-bar strength-strong';
                strengthText.textContent = 'Strong';
                strengthText.className = 'strength-text strong';
            }
        }

        function checkMatch() {
            if (confirm.value === '' || password.value === '') {
                matchDiv.innerHTML = '';
                return;
            }

            if (password.value === confirm.value && password.value !== '') {
                matchDiv.innerHTML = '<i class="fas fa-check-circle me-2"></i>Passwords match';
                matchDiv.className = 'password-match match-success';
            } else {
                matchDiv.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>Passwords do not match';
                matchDiv.className = 'password-match match-error';
            }
        }

        password.addEventListener('input', () => {
            checkStrength();
            checkMatch();
        });
        
        confirm.addEventListener('input', checkMatch);

        // Loading state on form submit
        document.getElementById('resetForm').addEventListener('submit', function(e) {
            if (password.value !== confirm.value) {
                e.preventDefault();
                alert('Passwords do not match!');
                return;
            }
            
            const btn = document.getElementById('submitBtn');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Resetting...';
            btn.disabled = true;
        });
    </script>
</body>
</html>