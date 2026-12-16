<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/mail.php';

$message = '';
$alert_class = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $message = "Invalid security token. Please refresh the page and try again.";
        $alert_class = 'alert-danger';
    } else {
        $email = trim((string)($_POST['email'] ?? ''));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Please enter a valid email address!";
            $alert_class = 'alert-danger';
        } else {
            $stmt = $conn->prepare("SELECT id, name, email FROM authors WHERE email = ? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows > 0) {
                $author = $result->fetch_assoc();

                $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

                $update = $conn->prepare("UPDATE authors SET otp_code = ?, otp_expire = ? WHERE id = ?");
                $update->bind_param("ssi", $otp, $expiry, $author['id']);
                $update->execute();

                $safeName = e($author['name']);
                $body = "
                    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                        <div style='background: linear-gradient(135deg, #134E5E 0%, #71B280 100%); padding: 28px; text-align: center; border-radius: 10px 10px 0 0;'>
                            <h1 style='color: white; margin: 0;'>Author Password Reset</h1>
                            <p style='color: rgba(255,255,255,0.9); margin: 5px 0 0;'>NewsHub Author Portal</p>
                        </div>
                        <div style='padding: 28px; background: #f9f9f9; border: 1px solid #ddd;'>
                            <h2 style='color: #134E5E;'>Hello {$safeName},</h2>
                            <p style='color: #555; font-size: 15px;'>Use the verification code below to reset your NewsHub Author account password:</p>
                            <div style='background: white; padding: 20px; text-align: center; border-radius: 8px; border: 2px dashed #71b280; margin: 20px 0;'>
                                <h1 style='color: #134E5E; font-size: 36px; letter-spacing: 8px; margin: 0;'>{$otp}</h1>
                            </div>
                            <p style='color: #666; font-size: 13px;'>This OTP is valid for 10 minutes.</p>
                        </div>
                    </div>
                ";

                $mailResult = send_app_email($author['email'], $author['name'], 'NewsHub Author Password Reset OTP', $body);

                $_SESSION['reset_email'] = $email;
                $_SESSION['reset_user_type'] = 'author';
                unset($_SESSION['author_otp_attempts']);

                if ($mailResult['success'] || !empty($mailResult['dev_fallback'])) {
                    header("Location: verify-otp.php");
                    exit;
                }

                $message = "Could not send email right now. Please try again later.";
                $alert_class = 'alert-danger';
            } else {
                $message = "No author account found with that email address.";
                $alert_class = 'alert-danger';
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
    <title>Author Forgot Password - NewsHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --forest-green: #134E5E;
            --forest-light: #71b280;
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
            border: none;
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(19, 78, 94, 0.2);
            overflow: hidden;
            max-width: 450px;
            width: 100%;
        }
        .card-header {
            background: var(--gradient-bg);
            color: white;
            padding: 30px;
            text-align: center;
            border: none;
        }
        .header-icon {
            width: 70px;
            height: 70px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 2rem;
        }
        .card-body {
            padding: 35px;
            background: white;
        }
        .btn-primary-custom {
            background: var(--gradient-bg);
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-weight: 600;
            width: 100%;
            color: white;
            transition: all 0.3s;
        }
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(19, 78, 94, 0.3);
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="card-header">
            <div class="header-icon"><i class="fas fa-key"></i></div>
            <h3>Author Password Reset</h3>
            <p class="mb-0 opacity-75">Enter your registered author email</p>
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
                    <label class="form-label fw-bold">Author Email</label>
                    <input type="email" name="email" class="form-control form-control-lg" placeholder="author@example.com" required autofocus>
                </div>
                <button type="submit" class="btn-primary-custom">
                    <i class="fas fa-paper-plane me-2"></i> Send Reset OTP
                </button>
            </form>
            <div class="text-center mt-4">
                <a href="login.php" class="text-decoration-none fw-semibold" style="color: #134E5E;">
                    <i class="fas fa-arrow-left me-1"></i> Back to Author Login
                </a>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
