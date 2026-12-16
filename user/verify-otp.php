<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot-password.php");
    exit;
}

$email = $_SESSION['reset_email'];
$message = '';
$message_type = '';

// Check if OTP is expired
$check_expiry = $conn->prepare("SELECT otp_expire FROM users WHERE email = ?");
$check_expiry->bind_param("s", $email);
$check_expiry->execute();
$expiry_data = $check_expiry->get_result()->fetch_assoc();
$check_expiry->close();

if ($expiry_data && !empty($expiry_data['otp_expire']) && strtotime($expiry_data['otp_expire']) < time()) {
    $clear_otp = $conn->prepare("UPDATE users SET otp_code = NULL, otp_expire = NULL WHERE email = ?");
    $clear_otp->bind_param("s", $email);
    $clear_otp->execute();
    $clear_otp->close();

    $message = "OTP has expired. Please request a new one.";
    $message_type = 'warning';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $message = "Security check failed. Please refresh and try again.";
        $message_type = 'danger';
    } else {
        $attempts = (int)($_SESSION['otp_attempts'] ?? 0);
        if ($attempts >= 5) {
            $clear_otp = $conn->prepare("UPDATE users SET otp_code = NULL, otp_expire = NULL WHERE email = ?");
            $clear_otp->bind_param("s", $email);
            $clear_otp->execute();
            $clear_otp->close();
            $message = "Too many failed attempts. Please request a new OTP.";
            $message_type = 'danger';
        } else {
            $otp = preg_replace('/[^0-9]/', '', $_POST['otp'] ?? '');
            if (strlen($otp) !== 6) {
                $message = "Please enter a valid 6-digit OTP.";
                $message_type = 'danger';
            } else {
                $stmt = $conn->prepare("SELECT otp_code, otp_expire FROM users WHERE email = ?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($user && !empty($user['otp_code']) && !empty($user['otp_expire']) && strtotime($user['otp_expire']) > time()) {
                    if (hash_equals((string)$user['otp_code'], $otp)) {
                        $_SESSION['otp_verified'] = true;
                        $_SESSION['otp_verified_time'] = time();
                        unset($_SESSION['otp_attempts']);

                        $clear = $conn->prepare("UPDATE users SET otp_code = NULL, otp_expire = NULL WHERE email = ?");
                        $clear->bind_param("s", $email);
                        $clear->execute();
                        $clear->close();

                        header("Location: reset-password.php");
                        exit;
                    } else {
                        $_SESSION['otp_attempts'] = $attempts + 1;
                        $remaining = 5 - $_SESSION['otp_attempts'];
                        $message = "Invalid OTP. {$remaining} attempt(s) remaining.";
                        $message_type = 'danger';
                    }
                } else {
                    $message = "OTP has expired. Please request a new one.";
                    $message_type = 'danger';
                }
            }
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
    <title>Verify OTP - NewsHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Same CSS as forgot-password.php */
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
            background: linear-gradient(135deg, #0a2f3a 0%, #134E5E 50%, #11998e 100%);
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
            text-align: center;
            font-size: 1.5rem;
            letter-spacing: 8px;
            font-weight: 600;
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
        .alert-warning { border-left-color: var(--forest-warning); }

        .timer {
            text-align: center;
            margin-top: 1rem;
            font-size: 1.1rem;
            color: var(--forest-green);
            font-weight: 600;
        }

        .resend-link {
            text-align: center;
            margin-top: 0.5rem;
        }

        .resend-link a {
            color: var(--forest-accent);
            text-decoration: none;
            font-size: 0.9rem;
        }

        .resend-link a:hover {
            text-decoration: underline;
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
                        <h3><i class="fas fa-shield-alt me-2"></i>Verify OTP</h3>
                        <p class="mb-0 opacity-75">Enter the 6-digit code sent to your email</p>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-<?= $message_type ?>">
                                <i class="fas <?= ($message_type=='success')?'fa-check-circle':(($message_type=='danger')?'fa-exclamation-triangle':'fa-exclamation-circle') ?> me-2"></i>
                                <?= e($message) ?>
                            </div>
                        <?php endif; ?>

                        <div class="text-center mb-4">
                            <small class="text-muted">OTP sent to: <strong><?= htmlspecialchars($email) ?></strong></small>
                        </div>

                        <form method="POST" id="otpForm">
                            <?= csrf_field() ?>
                            <div class="mb-4">
                                <label class="form-label justify-content-center">
                                    <i class="fas fa-key"></i> One-Time Password
                                </label>
                                <input type="text" 
                                       name="otp" 
                                       class="form-control" 
                                       placeholder="000000" 
                                       maxlength="6" 
                                       pattern="\d{6}" 
                                       inputmode="numeric" 
                                       autocomplete="off"
                                       required 
                                       autofocus>
                            </div>

                            <button type="submit" class="btn btn-success" id="verifyBtn">
                                <i class="fas fa-check-circle me-2"></i>Verify OTP
                            </button>
                        </form>

                        <div class="resend-link">
                            <a href="forgot-password.php"><i class="fas fa-redo-alt me-1"></i> Request new OTP</a>
                        </div>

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
        // Auto-submit when 6 digits are entered
        document.querySelector('input[name="otp"]').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);
            if (this.value.length === 6) {
                const form = document.getElementById('otpForm');
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    document.getElementById('verifyBtn').click();
                }
            }
        });

        // Loading state on form submit
        document.getElementById('otpForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('verifyBtn');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Verifying...';
            btn.disabled = true;
        });
    </script>
</body>
</html>