<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Check if user is verified
if (empty($_SESSION['reset_user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['reset_user_id'];
$user_type = ($_SESSION['reset_user_type'] ?? 'author') === 'user' ? 'user' : 'author';
$user_name = (string)($_SESSION['reset_user_name'] ?? 'Author');

$message = '';
$alert_class = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $message = "Invalid security token. Please refresh and try again.";
        $alert_class = 'alert-danger';
    } else {
        $password = (string)($_POST['password'] ?? '');
        $confirm_password = (string)($_POST['confirm_password'] ?? '');

        $errors = [];

        if ($password === '') {
            $errors[] = "Password is required";
        } elseif (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters";
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $errors[] = "Password must contain at least one uppercase letter";
        } elseif (!preg_match('/[a-z]/', $password)) {
            $errors[] = "Password must contain at least one lowercase letter";
        } elseif (!preg_match('/[0-9]/', $password)) {
            $errors[] = "Password must contain at least one number";
        } elseif (!preg_match('/[^A-Za-z0-9]/', $password)) {
            $errors[] = "Password must contain at least one special character";
        }

        if ($password !== $confirm_password) {
            $errors[] = "Passwords do not match";
        }

        if (empty($errors)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            if ($user_type === 'user') {
                $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            } else {
                $update = $conn->prepare("UPDATE authors SET password = ? WHERE id = ?");
            }

            $update->bind_param("si", $hashed_password, $user_id);

            if ($update->execute()) {
                unset(
                    $_SESSION['reset_email'],
                    $_SESSION['reset_user_id'],
                    $_SESSION['reset_user_name'],
                    $_SESSION['reset_user_type']
                );

                $_SESSION['success_message'] = "Password reset successfully! Please login with your new password.";
                header("Location: " . ($user_type === 'user' ? '../user/login.php' : 'login.php'));
                exit;
            } else {
                $message = "Failed to reset password. Please try again.";
                $alert_class = 'alert-danger';
            }
        } else {
            $message = implode(" | ", $errors);
            $alert_class = 'alert-danger';
        }
    }
}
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
            --forest-light: #71b280;
            --forest-bg: #f0f7f1;
            --gradient-bg: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
        }

        body {
            background: linear-gradient(135deg, #f0f7f1 0%, #e8f5e9 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', system-ui, sans-serif;
            padding: 20px;
        }

        .card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(19, 78, 94, 0.15);
            border: 2px solid #e8f5e9;
            overflow: hidden;
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card-header {
            background: var(--gradient-bg);
            color: white;
            text-align: center;
            padding: 40px 30px;
        }

        .header-icon {
            width: 80px;
            height: 80px;
            background: rgba(255,255,255,0.15);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 32px;
        }

        .card-header h3 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .card-body {
            padding: 40px 30px;
        }

        .password-strength {
            height: 5px;
            border-radius: 3px;
            background: #e9ecef;
            margin-top: 10px;
            overflow: hidden;
        }

        .strength-bar {
            height: 100%;
            width: 0%;
            transition: width 0.3s ease;
        }

        .btn-primary-custom {
            background: var(--gradient-bg);
            border: none;
            border-radius: 12px;
            padding: 15px;
            font-weight: 700;
            width: 100%;
            margin-top: 10px;
            color: white;
            transition: all 0.3s ease;
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(19, 78, 94, 0.4);
        }

        .alert {
            border-radius: 12px;
            margin-bottom: 25px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card">
                    <div class="card-header">
                        <div class="header-icon">
                            <i class="fas fa-lock"></i>
                        </div>
                        <h3>Reset Password</h3>
                        <p>Hello, <?= htmlspecialchars($user_name) ?></p>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert <?= e($alert_class) ?> alert-dismissible fade show" role="alert">
                                <?= e($message) ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label fw-bold">New Password</label>
                                <input type="password" name="password" id="password" class="form-control" required>
                                <div class="password-strength">
                                    <div class="strength-bar" id="strengthBar"></div>
                                </div>
                                <small class="text-muted">Min 8 chars, with uppercase, lowercase, number & special character</small>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold">Confirm Password</label>
                                <input type="password" name="confirm_password" id="confirmPassword" class="form-control" required>
                                <div id="passwordMatch" class="small mt-1"></div>
                            </div>

                            <button type="submit" class="btn-primary-custom">
                                <i class="fas fa-save"></i> Reset Password
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirmPassword');
        const strengthBar = document.getElementById('strengthBar');
        const passwordMatch = document.getElementById('passwordMatch');

        function checkStrength(pass) {
            let score = 0;
            if (pass.length >= 8) score++;
            if (/[a-z]/.test(pass)) score++;
            if (/[A-Z]/.test(pass)) score++;
            if (/[0-9]/.test(pass)) score++;
            if (/[^A-Za-z0-9]/.test(pass)) score++;
            
            const percentages = ['20%', '40%', '60%', '80%', '100%'];
            const colors = ['#dc3545', '#fd7e14', '#ffc107', '#20c997', '#198754'];
            
            strengthBar.style.width = percentages[score - 1] || '0%';
            strengthBar.style.background = colors[score - 1] || '#e9ecef';
            
            return score;
        }

        function checkMatch() {
            if (confirmPassword.value.length === 0) {
                passwordMatch.innerHTML = '';
                return;
            }
            
            if (password.value === confirmPassword.value) {
                passwordMatch.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> Passwords match</span>';
                confirmPassword.classList.remove('is-invalid');
                confirmPassword.classList.add('is-valid');
            } else {
                passwordMatch.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle"></i> Passwords do not match</span>';
                confirmPassword.classList.add('is-invalid');
                confirmPassword.classList.remove('is-valid');
            }
        }

        password.addEventListener('input', function() {
            checkStrength(this.value);
            checkMatch();
        });
        
        confirmPassword.addEventListener('input', checkMatch);
    </script>
</body>
</html>