<?php
session_start();
require 'admin/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $stmt = $conn->prepare("SELECT id, name, email, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                // Login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                header("Location: index.php");
                exit;
            } else {
                $error = 'Invalid email or password.';
            }
        } else {
            $error = 'Invalid email or password.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | NewsHub</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --forest-green: #134E5E;
            --forest-light: #71B280;
            --forest-mint: #a8d5b5;
            --forest-bg: #F0F7F1;
            --gradient: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
        }
        body {
            margin: 0;
            padding: 0;
            overflow: hidden;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        /* Video Background */
        .video-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: -2;
        }
        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(19,78,94,0.85) 0%, rgba(113,178,128,0.85) 100%);
            z-index: -1;
        }
        /* Login Card */
        .login-card {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            border-radius: 24px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.25);
            transition: all 0.3s ease;
            border: 1px solid rgba(113,178,128,0.3);
        }
        .login-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 35px 60px rgba(0,0,0,0.3);
        }
        .input-icon {
            position: relative;
        }
        .input-icon i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #71B280;
            font-size: 1.1rem;
        }
        .input-field {
            width: 100%;
            padding: 14px 16px 14px 45px;
            border: 2px solid #e2e8f0;
            border-radius: 14px;
            font-size: 1rem;
            transition: all 0.3s;
            background: white;
        }
        .input-field:focus {
            outline: none;
            border-color: #71B280;
            box-shadow: 0 0 0 4px rgba(113,178,128,0.2);
        }
        .btn-login {
            background: var(--gradient);
            color: white;
            padding: 14px;
            border-radius: 14px;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            width: 100%;
            font-size: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(19,78,94,0.3);
        }
        .link {
            color: #71B280;
            text-decoration: none;
            transition: color 0.2s;
            font-weight: 500;
        }
        .link:hover {
            color: #134E5E;
            text-decoration: underline;
        }
        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 20px 0;
        }
        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #e2e8f0;
        }
        .divider span {
            padding: 0 10px;
            color: #5D737E;
            font-size: 0.8rem;
        }
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .animate-fadeInUp {
            animation: fadeInUp 0.6s ease-out;
        }
        @media (max-width: 640px) {
            .login-card {
                margin: 20px;
                width: calc(100% - 40px);
            }
        }
    </style>
</head>
<body>
    <!-- Video Background -->
    <video class="video-bg" autoplay muted loop>
        <source src="uploads/login-bg.mp4" type="video/mp4">
        <!-- Fallback image if video fails -->
        Your browser does not support the video tag.
    </video>
    <div class="overlay"></div>

    <!-- Login Form -->
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="login-card w-full max-w-md p-8 animate-fadeInUp">
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gradient-to-br from-[#134E5E] to-[#71B280] text-white text-2xl shadow-lg mb-4">
                    <i class="fas fa-newspaper"></i>
                </div>
                <h1 class="text-3xl font-bold text-gray-800">Welcome Back</h1>
                <p class="text-gray-600 mt-2">Sign in to continue reading</p>
            </div>

            <?php if($error): ?>
                <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-lg mb-6 animate-shake">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle text-red-500 mr-3"></i>
                        <span class="text-red-700"><?php echo htmlspecialchars($error); ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-5">
                    <label class="block text-gray-700 font-semibold mb-2">Email Address</label>
                    <div class="input-icon">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" class="input-field" placeholder="your@email.com" required>
                    </div>
                </div>
                <div class="mb-5">
                    <label class="block text-gray-700 font-semibold mb-2">Password</label>
                    <div class="input-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" class="input-field" placeholder="Enter your password" required>
                    </div>
                </div>
                <div class="flex items-center justify-between mb-6">
                    <label class="flex items-center">
                        <input type="checkbox" name="remember" class="rounded border-gray-300 text-[#71B280] focus:ring-[#71B280]">
                        <span class="ml-2 text-sm text-gray-600">Remember me</span>
                    </label>
                    <a href="forgot-password.php" class="link text-sm">Forgot Password?</a>
                </div>
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i>
                    Sign In
                </button>
            </form>

            <div class="divider">
                <span>OR</span>
            </div>

            <div class="text-center space-y-3">
                <p class="text-gray-600">
                    Don't have an account? 
                    <a href="register.php" class="link font-semibold">Create an Account</a>
                </p>
                <p class="text-gray-500 text-sm">
                    <i class="fas fa-user-shield mr-1"></i>
                    <a href="admin/login.php" class="link">Admin Login</a>
                </p>
            </div>

            <div class="mt-8 text-center text-xs text-gray-500">
                <p>© <?php echo date('Y'); ?> NewsHub. All rights reserved.</p>
            </div>
        </div>
    </div>

    <style>
        @keyframes shake {
            0%,100%{ transform: translateX(0); }
            25%{ transform: translateX(-5px); }
            75%{ transform: translateX(5px); }
        }
        .animate-shake {
            animation: shake 0.5s ease-in-out;
        }
    </style>
</body>
</html>