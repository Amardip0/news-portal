<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/mail.php';

$message = '';
$alert_class = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $message = "Security check failed. Please refresh and try again.";
        $alert_class = 'alert-danger';
    } else {
        $email = trim($_POST['email'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Please enter a valid email address.";
            $alert_class = 'alert-danger';
        } else {
            $stmt = $conn->prepare("SELECT id, name FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $expire = date("Y-m-d H:i:s", strtotime("+10 minutes"));

                $update = $conn->prepare("UPDATE users SET otp_code = ?, otp_expire = ? WHERE email = ?");
                $update->bind_param("sss", $otp, $expire, $email);
                $update->execute();
                $update->close();

                $body = "Hello " . e($user['name']) . ",<br><br>Your password reset OTP is <b>{$otp}</b>. It expires in 10 minutes.";
                $mailResult = send_app_email($email, $user['name'], 'Password Reset OTP - NewsHub', $body);

                if (!$mailResult['success']) {
                    $message = $mailResult['error'];
                    $alert_class = 'alert-danger';
                } else {
                    $_SESSION['reset_email'] = $email;
                    unset($_SESSION['otp_attempts']);
                    header("Location: verify-otp.php");
                    exit;
                }
            } else {
                // Consistent response to avoid email enumeration
                $message = "If an account exists for that email, an OTP has been sent.";
                $alert_class = 'alert-info';
            }
            $stmt->close();
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - NewsHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===== Forest Theme (same as your provided reset page) ===== */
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
        }

        body {
            background: linear-gradient(135deg, #0a2f3a 0%, #134E5E 50%, #11998e 100%);
            background-size: cover;
            font-family: 'Segoe UI', system-ui, sans-serif;
            color: var(--forest-green);
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow-x: hidden;
        }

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

        .leaf {
            position: absolute;
            width: 30px;
            height: 30px;
            background: linear-gradient(135deg, var(--forest-light) 0%, var(--forest-green) 100%);
            clip-path: polygon(50% 0%, 0% 100%, 100% 100%);
            opacity: 0.1;
            animation: floatLeaf 25s infinite linear;
            z-index: -1;
        }

        @keyframes floatLeaf {
            0% { transform: translateY(100vh) rotate(0deg) translateX(-20px); opacity: 0; }
            10% { opacity: 0.1; }
            90% { opacity: 0.1; }
            100% { transform: translateY(-100px) rotate(720deg) translateX(20px); opacity: 0; }
        }

        .container { animation: containerAppear 1s ease-out; }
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
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(19, 78, 94, 0.2), 0 0 30px rgba(113, 178, 128, 0.4);
        }

        .card-header {
            background: linear-gradient(135deg, var(--forest-green) 0%, var(--forest-dark) 100%);
            color: white;
            text-align: center;
            padding: 2.5rem 1.5rem;
            position: relative;
            overflow: hidden;
        }
        .card-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, transparent, var(--forest-light), transparent);
        }
        .card-header h3 {
            font-weight: 800;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #71b280 0%, #ffffff 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .card-body { padding: 2.5rem; }

        .form-label {
            font-weight: 700;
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
            background: white;
            color: var(--forest-green);
            font-weight: 500;
            box-shadow: 0 2px 8px rgba(19, 78, 94, 0.05);
        }
        .form-control:focus {
            border-color: var(--forest-light);
            box-shadow: 0 0 0 4px rgba(113, 178, 128, 0.2);
            transform: translateY(-1px);
            outline: none;
        }

        .btn-success {
            background: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
            border: none;
            border-radius: 12px;
            padding: 0.85rem;
            font-weight: 700;
            font-size: 1rem;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            box-shadow: 0 6px 20px rgba(46, 204, 113, 0.3);
            width: 100%;
            margin-top: 1rem;
        }
        .btn-success::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: 0.5s;
        }
        .btn-success:hover::before { left: 100%; }
        .btn-success:hover {
            background: linear-gradient(135deg, #0a2f3a 0%, #134E5E 100%);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(46, 204, 113, 0.4);
        }

        .login-link {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--forest-border);
        }
        .login-link a {
            color: var(--forest-light);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 0.5rem 1rem;
            border-radius: 8px;
        }
        .login-link a:hover {
            color: var(--forest-green);
            background: rgba(113, 178, 128, 0.1);
            transform: translateX(-5px);
        }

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
            from { opacity: 0; transform: translateX(-30px); }
            to { opacity: 1; transform: translateX(0); }
        }
        .alert-success { background: linear-gradient(135deg, rgba(46,204,113,0.1), rgba(46,204,113,0.05)); border-left-color: var(--forest-success); }
        .alert-danger { background: linear-gradient(135deg, rgba(231,76,60,0.1), rgba(231,76,60,0.05)); border-left-color: var(--forest-danger); }
        .alert-info { background: linear-gradient(135deg, rgba(52,152,219,0.1), rgba(52,152,219,0.05)); border-left-color: #3498db; }
    </style>
</head>
<body>
    <!-- Floating leaves for ambiance -->
    <div class="leaf" style="top: 10%; left: 5%;"></div>
    <div class="leaf" style="top: 30%; right: 8%; animation-delay: -5s;"></div>
    <div class="leaf" style="bottom: 20%; left: 15%; animation-delay: -12s;"></div>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-lock me-2"></i>Forgot Password</h3>
                        <p class="mb-0 opacity-75">Enter your email to receive OTP</p>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert <?= $alert_class ?> alert-dismissible fade show" role="alert">
                                <div class="d-flex align-items-center">
                                    <i class="fas <?= ($alert_class=='alert-success')?'fa-check-circle':(($alert_class=='alert-danger')?'fa-exclamation-triangle':'fa-info-circle') ?> me-2 fs-4"></i>
                                    <div><?= e($message) ?></div>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <?= csrf_field() ?>
                            <div class="mb-4">
                                <label class="form-label">
                                    <i class="fas fa-envelope"></i> Email Address
                                </label>
                                <input type="email" name="email" class="form-control" placeholder="your@email.com" required autofocus>
                            </div>

                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-paper-plane me-2"></i>Send OTP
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
</body>
</html>