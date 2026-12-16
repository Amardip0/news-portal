<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Check if reset email exists in session
if (empty($_SESSION['reset_email'])) {
    header("Location: login.php");
    exit;
}

$email = $_SESSION['reset_email'];
$user_type = ($_SESSION['reset_user_type'] ?? 'author') === 'user' ? 'user' : 'author';

$message = '';
$alert_class = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $message = "Invalid security token. Please refresh and try again.";
        $alert_class = 'alert-danger';
    } else {
        $otp = trim((string)($_POST['otp'] ?? ''));

        if (!preg_match('/^\d{6}$/', $otp)) {
            $message = "Please enter a valid 6-digit OTP.";
            $alert_class = 'alert-danger';
        } else {
            $_SESSION['author_otp_attempts'] = (int)($_SESSION['author_otp_attempts'] ?? 0);
            if ($_SESSION['author_otp_attempts'] >= 5) {
                $message = "Too many failed attempts. Please request a new OTP.";
                $alert_class = 'alert-danger';
            } else {
                if ($user_type === 'user') {
                    $stmt = $conn->prepare("SELECT id, name, otp_code, otp_expire FROM users WHERE email = ? LIMIT 1");
                } else {
                    $stmt = $conn->prepare("SELECT id, name, otp_code, otp_expire FROM authors WHERE email = ? LIMIT 1");
                }

                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result && $result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                    $expire_time = !empty($row['otp_expire']) ? strtotime($row['otp_expire']) : 0;

                    if (empty($row['otp_code']) || !hash_equals((string)$row['otp_code'], $otp)) {
                        $_SESSION['author_otp_attempts']++;
                        $message = "Invalid OTP. Please try again.";
                        $alert_class = 'alert-danger';
                    } elseif (time() > $expire_time) {
                        $message = "OTP has expired. Please request a new one.";
                        $alert_class = 'alert-danger';
                    } else {
                        unset($_SESSION['author_otp_attempts']);
                        $_SESSION['reset_user_id'] = (int)$row['id'];
                        $_SESSION['reset_user_name'] = $row['name'];
                        $_SESSION['reset_user_type'] = $user_type;

                        if ($user_type === 'user') {
                            $clear = $conn->prepare("UPDATE users SET otp_code = NULL, otp_expire = NULL WHERE id = ?");
                        } else {
                            $clear = $conn->prepare("UPDATE authors SET otp_code = NULL, otp_expire = NULL WHERE id = ?");
                        }
                        $clear->bind_param("i", $row['id']);
                        $clear->execute();

                        header("Location: reset-password.php");
                        exit;
                    }
                } else {
                    $_SESSION['author_otp_attempts']++;
                    $message = "Invalid OTP. Please try again.";
                    $alert_class = 'alert-danger';
                }
                $stmt->close();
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
    <title>Verify OTP - NewsHub</title>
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

        .card-header p {
            color: #a8d5b5;
            font-size: 14px;
        }

        .card-body {
            padding: 40px 30px;
        }

        .otp-input {
            text-align: center;
            font-size: 24px;
            letter-spacing: 10px;
            padding: 15px;
            font-weight: bold;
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

        .resend-link {
            text-align: center;
            margin-top: 20px;
        }

        .resend-link a {
            color: var(--forest-light);
            text-decoration: none;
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
                            <i class="fas fa-qrcode"></i>
                        </div>
                        <h3>Verify OTP</h3>
                        <p>Enter the 6-digit code sent to <?= htmlspecialchars($email) ?></p>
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
                            <div class="mb-4">
                                <label class="form-label fw-bold">OTP Code</label>
                                <input type="text" name="otp" class="form-control otp-input" 
                                       placeholder="000000" maxlength="6" pattern="[0-9]{6}" required autofocus>
                            </div>

                            <button type="submit" class="btn-primary-custom">
                                <i class="fas fa-check-circle"></i> Verify OTP
                            </button>
                        </form>

                        <div class="resend-link">
                            <a href="forgot-password.php" onclick="return confirm('Request a new OTP?')">
                                <i class="fas fa-redo"></i> Resend OTP
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>