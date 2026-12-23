<?php
require_once __DIR__ . '/../config/database.php';
session_start();
require_once __DIR__ . '/../config/mail.php';
enforce_author_portal_access(false, false);

$success = '';
$error = '';
$form_data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = "Invalid security token. Please refresh the page and try again.";
    } else {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $subject = trim((string)($_POST['subject'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));
        $category = trim((string)($_POST['category'] ?? ''));

        $form_data = $_POST;

        if ($name === '' || $email === '' || $subject === '' || $message === '' || $category === '') {
            $error = "Please fill all required fields!";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address!";
        } elseif (strlen($message) < 20) {
            $error = "Message should be at least 20 characters long!";
        } elseif (strlen($message) > 2000) {
            $error = "Message should not exceed 2000 characters!";
        } else {
            $saved = true;

            if (table_exists($conn, 'contact_messages')) {
                $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, category, message, source) VALUES (?, ?, ?, ?, ?, 'author')");
                if ($stmt) {
                    $stmt->bind_param("sssss", $name, $email, $subject, $category, $message);
                    $saved = $stmt->execute();
                }
            }

            if ($saved) {
                $cfg = get_mailer_config();
                if (!empty($cfg['admin_notify_email']) && filter_var($cfg['admin_notify_email'], FILTER_VALIDATE_EMAIL)) {
                    $adminBody = "<h3>Author Portal Support Request</h3>"
                        . "<p><strong>Author Name:</strong> " . e($name) . "<br>"
                        . "<strong>Email:</strong> " . e($email) . "<br>"
                        . "<strong>Department:</strong> " . e($category) . "<br>"
                        . "<strong>Subject:</strong> " . e($subject) . "</p>"
                        . "<p>" . nl2br(e($message)) . "</p>";
                    send_app_email($cfg['admin_notify_email'], 'NewsHub Editorial Support', '[Author Support] ' . $subject, $adminBody, $email, $name);
                }
                send_app_email(
                    $email,
                    $name,
                    'Author Support Ticket Received - NewsHub',
                    "<p>Hello " . e($name) . ",</p><p>We received your support message regarding <strong>" . e($subject) . "</strong> and will reply within 24-48 hours.</p>"
                );
                $success = "Thank you for contacting us! We've received your message and will respond within 24-48 hours.";
                $form_data = [];
            } else {
                $error = "Could not save your message right now. Please try again later.";
            }
        }
    }
}

// Department contacts
$departments = [
    'support' => [
        'name' => 'Technical Support',
        'email' => 'support@amardip.me',
        'phone' => '+91 22 4890 1200',
        'icon' => 'fas fa-headset',
        'hours' => '24/7',
        'response' => 'Within 24 hours'
    ],
    'authors' => [
        'name' => 'Author Support',
        'email' => 'authors@amardip.me',
        'phone' => '+91 22 4890 1201',
        'icon' => 'fas fa-pen-nib',
        'hours' => 'Mon-Sat, 9 AM-7 PM IST',
        'response' => 'Within 12 hours'
    ],
    'legal' => [
        'name' => 'Legal Department',
        'email' => 'legal@amardip.me',
        'phone' => '+91 22 4890 1202',
        'icon' => 'fas fa-gavel',
        'hours' => 'Mon-Fri, 10 AM-6 PM IST',
        'response' => 'Within 48 hours'
    ],
    'partnership' => [
        'name' => 'Partnerships',
        'email' => 'partnerships@amardip.me',
        'phone' => '+91 22 4890 1203',
        'icon' => 'fas fa-handshake',
        'hours' => 'Mon-Sat, 10 AM-6 PM IST',
        'response' => 'Within 24 hours'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us | NewsHub Authors</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Forest Green Theme - Same as previous pages */
        :root {
            --forest-dark: #0a2f3a;
            --forest-primary: #134E5E;
            --forest-secondary: #2E8B57;
            --forest-accent: #11998e;
            --forest-light: #71B280;
            --forest-lighter: #9CCB86;
            --forest-lightest: #F0F7F1;
            --forest-white: #ffffff;
            --forest-text: #134E5E;
            --forest-text-light: #5D737E;
            --forest-border: #c8e6c9;
            --forest-gradient: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
            --forest-gradient-light: linear-gradient(135deg, #71B280 0%, #9CCB86 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--forest-lightest);
            color: var(--forest-text);
            min-height: 100vh;
            line-height: 1.6;
        }

        /* Header */
        .header {
            background: var(--forest-gradient);
            color: white;
            padding: 25px 40px;
            box-shadow: 0 4px 20px rgba(19, 78, 94, 0.2);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo-icon {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            border: 2px solid rgba(255, 255, 255, 0.3);
        }

        .logo-text h1 {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .logo-text p {
            font-size: 14px;
            opacity: 0.9;
        }

        .nav-links {
            display: flex;
            gap: 15px;
        }

        .nav-link {
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.1);
            font-size: 14px;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        /* Main Content */
        .main-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        /* Page Header */
        .page-header {
            text-align: center;
            margin-bottom: 50px;
            padding: 30px;
            background: var(--forest-white);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .page-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 25px;
            background: var(--forest-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 34px;
            color: white;
            box-shadow: 0 8px 20px rgba(19, 78, 94, 0.3);
        }

        .page-header h1 {
            font-size: 36px;
            color: var(--forest-primary);
            margin-bottom: 15px;
            font-weight: 700;
        }

        .page-subtitle {
            font-size: 18px;
            color: var(--forest-text-light);
            max-width: 800px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* Contact Layout */
        .contact-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 40px;
        }

        @media (max-width: 992px) {
            .contact-layout {
                grid-template-columns: 1fr;
            }
        }

        /* Contact Form */
        .contact-form-container {
            background: var(--forest-white);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .form-header {
            margin-bottom: 30px;
        }

        .form-header h2 {
            font-size: 28px;
            color: var(--forest-primary);
            margin-bottom: 10px;
            font-weight: 600;
        }

        .form-header p {
            color: var(--forest-text-light);
            font-size: 16px;
        }

        /* Form Elements */
        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: var(--forest-text);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .required::after {
            content: '*';
            color: #dc3545;
            margin-left: 4px;
        }

        .form-control {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid var(--forest-border);
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: var(--forest-white);
            color: var(--forest-text);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--forest-light);
            box-shadow: 0 0 0 4px rgba(113, 178, 128, 0.2);
        }

        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%23134E5E' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 20px center;
            background-size: 16px;
            padding-right: 50px;
        }

        /* Submit Button */
        .submit-btn {
            width: 100%;
            padding: 18px;
            background: var(--forest-gradient);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 17px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            box-shadow: 0 6px 20px rgba(19, 78, 94, 0.3);
            position: relative;
            overflow: hidden;
        }

        .submit-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: 0.5s;
        }

        .submit-btn:hover::before {
            left: 100%;
        }

        .submit-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(19, 78, 94, 0.4);
        }

        .submit-btn:active {
            transform: translateY(-1px);
        }

        /* Contact Info */
        .contact-info-container {
            background: var(--forest-white);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .info-header {
            margin-bottom: 30px;
        }

        .info-header h2 {
            font-size: 28px;
            color: var(--forest-primary);
            margin-bottom: 10px;
            font-weight: 600;
        }

        .info-header p {
            color: var(--forest-text-light);
            font-size: 16px;
        }

        /* Department Cards */
        .departments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .department-card {
            background: var(--forest-lightest);
            border-radius: 15px;
            padding: 25px;
            transition: all 0.3s;
            border: 1px solid var(--forest-border);
        }

        .department-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            border-color: var(--forest-light);
        }

        .department-icon {
            width: 60px;
            height: 60px;
            background: var(--forest-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin-bottom: 20px;
        }

        .department-card h3 {
            font-size: 18px;
            color: var(--forest-primary);
            margin-bottom: 15px;
            font-weight: 600;
        }

        .department-info {
            list-style: none;
        }

        .department-info li {
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            color: var(--forest-text-light);
        }

        .department-info i {
            width: 20px;
            color: var(--forest-light);
        }

        /* Alerts */
        .alert {
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
            animation: slideIn 0.4s ease;
        }

        @keyframes slideIn {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .alert-success {
            background: rgba(40, 167, 69, 0.1);
            border: 1px solid rgba(40, 167, 69, 0.2);
            border-left: 5px solid #28a745;
        }

        .alert-success i {
            color: #28a745;
            font-size: 20px;
        }

        .alert-danger {
            background: rgba(220, 53, 69, 0.1);
            border: 1px solid rgba(220, 53, 69, 0.2);
            border-left: 5px solid #dc3545;
        }

        .alert-danger i {
            color: #dc3545;
            font-size: 20px;
        }

        .alert-content {
            color: var(--forest-text);
            font-size: 15px;
            line-height: 1.6;
        }

        /* Office Info */
        .office-info {
            background: var(--forest-lightest);
            border-radius: 15px;
            padding: 25px;
            margin-top: 30px;
        }

        .office-info h3 {
            font-size: 20px;
            color: var(--forest-primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .office-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .office-item {
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }

        .office-icon {
            width: 40px;
            height: 40px;
            background: var(--forest-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: white;
            flex-shrink: 0;
        }

        .office-content h4 {
            color: var(--forest-primary);
            margin-bottom: 5px;
            font-size: 16px;
        }

        .office-content p {
            color: var(--forest-text-light);
            font-size: 14px;
            line-height: 1.5;
        }

        /* Map Section */
        .map-section {
            margin-top: 40px;
        }

        .map-container {
            background: var(--forest-white);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .map-header {
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .map-header h2 {
            font-size: 24px;
            color: var(--forest-primary);
            font-weight: 600;
        }

        .map-placeholder {
            background: var(--forest-lightest);
            border-radius: 15px;
            height: 300px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: var(--forest-text-light);
            border: 2px dashed var(--forest-border);
        }

        .map-icon {
            font-size: 48px;
            margin-bottom: 20px;
            color: var(--forest-light);
        }

        /* FAQ Section */
        .faq-section {
            margin-top: 40px;
        }

        .faq-container {
            background: var(--forest-white);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .faq-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .faq-header h2 {
            font-size: 28px;
            color: var(--forest-primary);
            margin-bottom: 15px;
            font-weight: 600;
        }

        .faq-header p {
            color: var(--forest-text-light);
            font-size: 16px;
            max-width: 600px;
            margin: 0 auto;
        }

        .faq-list {
            display: grid;
            gap: 15px;
        }

        .faq-item {
            background: var(--forest-lightest);
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid var(--forest-border);
        }

        .faq-question {
            padding: 20px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            color: var(--forest-primary);
            transition: all 0.3s;
        }

        .faq-question:hover {
            background: rgba(113, 178, 128, 0.1);
        }

        .faq-answer {
            padding: 0 20px;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            color: var(--forest-text);
            line-height: 1.6;
        }

        .faq-item.active .faq-answer {
            padding: 0 20px 20px;
            max-height: 500px;
        }

        .faq-toggle {
            transition: transform 0.3s;
        }

        .faq-item.active .faq-toggle {
            transform: rotate(180deg);
        }

        /* Footer */
        .footer {
            background: var(--forest-primary);
            color: white;
            padding: 40px 20px;
            margin-top: 60px;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-bottom: 30px;
        }

        .footer-section h3 {
            font-size: 20px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 12px;
        }

        .footer-links a {
            color: var(--forest-lighter);
            text-decoration: none;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .footer-links a:hover {
            color: white;
            transform: translateX(5px);
        }

        .copyright {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 14px;
            opacity: 0.8;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }

            .nav-link {
                padding: 8px 15px;
                font-size: 13px;
            }

            .page-header h1 {
                font-size: 28px;
            }

            .contact-form-container,
            .contact-info-container,
            .map-container,
            .faq-container {
                padding: 30px;
            }

            .form-header h2,
            .info-header h2 {
                font-size: 24px;
            }
        }

        @media (max-width: 480px) {
            .header {
                padding: 20px;
            }

            .page-header {
                padding: 20px;
            }

            .page-icon {
                width: 60px;
                height: 60px;
                font-size: 28px;
            }

            .page-header h1 {
                font-size: 24px;
            }

            .department-card {
                padding: 20px;
            }

            .office-details {
                grid-template-columns: 1fr;
            }
        }

        /* Character Counter */
        .char-counter {
            text-align: right;
            font-size: 12px;
            color: var(--forest-text-light);
            margin-top: 5px;
        }

        /* Loading Animation */
        .loading {
            display: none;
            text-align: center;
            padding: 10px;
            color: var(--forest-light);
        }

        .loading i {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
    <?php include_once __DIR__ . '/../includes/theme-motion.php'; ?>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <div class="logo">
                <div class="logo-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="logo-text">
                    <h1>NewsHub Authors</h1>
                    <p>We're Here to Help</p>
                </div>
            </div>
            
            <nav class="nav-links">
                <a href="../index.php" class="nav-link">
                    <i class="fas fa-home"></i>
                    <span>Home</span>
                </a>
                <a href="login.php" class="nav-link">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>Author Login</span>
                </a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-icon">
                <i class="fas fa-envelope"></i>
            </div>
            <h1>Contact Us</h1>
            <p class="page-subtitle">
                Have questions, feedback, or need assistance? We're here to help! Reach out to our dedicated team 
                through any of the channels below or use the contact form.
            </p>
        </div>

        <!-- Alerts -->
        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <div class="alert-content"><?php echo e($success); ?></div>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <div class="alert-content"><?php echo e($error); ?></div>
            </div>
        <?php endif; ?>

        <!-- Contact Layout -->
        <div class="contact-layout">
            <!-- Contact Form -->
            <div class="contact-form-container">
                <div class="form-header">
                    <h2>Send Us a Message</h2>
                    <p>Fill out the form below and we'll get back to you as soon as possible.</p>
                </div>

                <form method="POST" id="contactForm">
                    <?php echo csrf_field(); ?>
                    <div class="form-group">
                        <label for="name" class="required">
                            <i class="fas fa-user"></i> Full Name
                        </label>
                        <input type="text" 
                               id="name" 
                               name="name" 
                               class="form-control" 
                               placeholder="Enter your full name"
                               value="<?php echo htmlspecialchars($form_data['name'] ?? ''); ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="email" class="required">
                            <i class="fas fa-envelope"></i> Email Address
                        </label>
                        <input type="email" 
                               id="email" 
                               name="email" 
                               class="form-control" 
                               placeholder="your@email.com"
                               value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="category" class="required">
                            <i class="fas fa-tag"></i> Category
                        </label>
                        <select id="category" name="category" class="form-control" required>
                            <option value="">Select a category</option>
                            <option value="general" <?php echo ($form_data['category'] ?? '') == 'general' ? 'selected' : ''; ?>>General Inquiry</option>
                            <option value="support" <?php echo ($form_data['category'] ?? '') == 'support' ? 'selected' : ''; ?>>Technical Support</option>
                            <option value="author" <?php echo ($form_data['category'] ?? '') == 'author' ? 'selected' : ''; ?>>Author Account</option>
                            <option value="legal" <?php echo ($form_data['category'] ?? '') == 'legal' ? 'selected' : ''; ?>>Legal Matter</option>
                            <option value="partnership" <?php echo ($form_data['category'] ?? '') == 'partnership' ? 'selected' : ''; ?>>Partnership Opportunity</option>
                            <option value="feedback" <?php echo ($form_data['category'] ?? '') == 'feedback' ? 'selected' : ''; ?>>Feedback & Suggestions</option>
                            <option value="other" <?php echo ($form_data['category'] ?? '') == 'other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="subject" class="required">
                            <i class="fas fa-heading"></i> Subject
                        </label>
                        <input type="text" 
                               id="subject" 
                               name="subject" 
                               class="form-control" 
                               placeholder="Brief description of your inquiry"
                               value="<?php echo htmlspecialchars($form_data['subject'] ?? ''); ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="message" class="required">
                            <i class="fas fa-comment"></i> Message
                        </label>
                        <textarea id="message" 
                                  name="message" 
                                  class="form-control" 
                                  placeholder="Please provide detailed information about your inquiry..."
                                  required><?php echo htmlspecialchars($form_data['message'] ?? ''); ?></textarea>
                        <div class="char-counter">
                            <span id="charCount">0</span>/2000 characters
                        </div>
                    </div>

                    <button type="submit" class="submit-btn">
                        <i class="fas fa-paper-plane"></i> Send Message
                    </button>

                    <div class="loading" id="loading">
                        <i class="fas fa-spinner"></i> Sending your message...
                    </div>
                </form>
            </div>

            <!-- Contact Information -->
            <div class="contact-info-container">
                <div class="info-header">
                    <h2>Contact Information</h2>
                    <p>Here's how you can reach our different departments:</p>
                </div>

                <!-- Departments -->
                <div class="departments-grid">
                    <?php foreach($departments as $key => $dept): ?>
                    <div class="department-card">
                        <div class="department-icon">
                            <i class="<?php echo $dept['icon']; ?>"></i>
                        </div>
                        <h3><?php echo $dept['name']; ?></h3>
                        <ul class="department-info">
                            <li>
                                <i class="fas fa-envelope"></i>
                                <span><?php echo $dept['email']; ?></span>
                            </li>
                            <li>
                                <i class="fas fa-phone"></i>
                                <span><?php echo $dept['phone']; ?></span>
                            </li>
                            <li>
                                <i class="fas fa-clock"></i>
                                <span><?php echo $dept['hours']; ?></span>
                            </li>
                            <li>
                                <i class="fas fa-bolt"></i>
                                <span>Response: <?php echo $dept['response']; ?></span>
                            </li>
                        </ul>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Office Information -->
                <div class="office-info">
                    <h3><i class="fas fa-building"></i> Our Office</h3>
                    <div class="office-details">
                        <div class="office-item">
                            <div class="office-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div class="office-content">
                                <h4>Headquarters</h4>
                                <p>Express Media Towers, BKC<br>Mumbai, Maharashtra 400051<br>India</p>
                            </div>
                        </div>
                        
                        <div class="office-item">
                            <div class="office-icon">
                                <i class="fas fa-globe"></i>
                            </div>
                            <div class="office-content">
                                <h4>Website</h4>
                                <p>news.amardip.me<br>authors@amardip.me</p>
                            </div>
                        </div>
                        
                        <div class="office-item">
                            <div class="office-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="office-content">
                                <h4>Business Hours</h4>
                                <p>Monday - Friday: 9:00 AM - 7:00 PM IST<br>Saturday: 10:00 AM - 5:00 PM IST<br>Sunday: Closed</p>
                            </div>
                        </div>
                        
                        <div class="office-item">
                            <div class="office-icon">
                                <i class="fas fa-phone-alt"></i>
                            </div>
                            <div class="office-content">
                                <h4>Editorial Desk Helpline</h4>
                                <p>+91 98204 51200<br>Available 24/7 for urgent newsroom matters</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Map Section -->
        <div class="map-section">
            <div class="map-container">
                <div class="map-header">
                    <i class="fas fa-map-marked-alt"></i>
                    <h2>Find Our Office</h2>
                </div>
                <div class="map-placeholder">
                    <div class="map-icon">
                        <i class="fas fa-map"></i>
                    </div>
                    <p>Map integration available</p>
                    <p style="font-size: 14px; margin-top: 10px;">Google Maps or OpenStreetMap can be integrated here</p>
                </div>
            </div>
        </div>

        <!-- FAQ Section -->
        <div class="faq-section">
            <div class="faq-container">
                <div class="faq-header">
                    <h2>Frequently Asked Questions</h2>
                    <p>Find quick answers to common questions about our author portal and services.</p>
                </div>

                <div class="faq-list">
                    <div class="faq-item">
                        <div class="faq-question">
                            <span>How long does author approval take?</span>
                            <i class="fas fa-chevron-down faq-toggle"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Author approval typically takes 1-3 business days. We review each application carefully to ensure quality standards. You'll receive an email notification once your application is reviewed.</p>
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question">
                            <span>What are the technical requirements for authors?</span>
                            <i class="fas fa-chevron-down faq-toggle"></i>
                        </div>
                        <div class="faq-answer">
                            <p>You need a modern web browser (Chrome, Firefox, Safari, or Edge) and a stable internet connection. Our editor works best on computers, but mobile editing is also supported for basic tasks.</p>
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question">
                            <span>How do I reset my password?</span>
                            <i class="fas fa-chevron-down faq-toggle"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Click "Forgot Password" on the login page. Enter your registered email address, and we'll send you password reset instructions. If you don't receive the email, check your spam folder or contact support.</p>
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question">
                            <span>What types of content are prohibited?</span>
                            <i class="fas fa-chevron-down faq-toggle"></i>
                        </div>
                        <div class="faq-answer">
                            <p>We prohibit: plagiarized content, hate speech, illegal material, explicit adult content, spam, misinformation, and content promoting violence or illegal activities. See our Terms of Service for complete details.</p>
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question">
                            <span>How do I delete my author account?</span>
                            <i class="fas fa-chevron-down faq-toggle"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Go to Account Settings â†’ Delete Account. Note that deleting your account will remove all your unpublished content. Published articles may remain on the platform unless specifically requested for removal.</p>
                        </div>
                    </div>

                    <div class="faq-item">
                        <div class="faq-question">
                            <span>Can I write under a pseudonym?</span>
                            <i class="fas fa-chevron-down faq-toggle"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Yes, you can write under a pen name. However, we require your real name and information for account verification purposes. Your real information is kept confidential and is not displayed publicly.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-grid">
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul class="footer-links">
                        <li><a href="../index.php"><i class="fas fa-home"></i> Home</a></li>
                        <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Author Login</a></li>
                        <li><a href="terms.php"><i class="fas fa-file-contract"></i> Terms of Service</a></li>
                        <li><a href="privacy.php"><i class="fas fa-shield-alt"></i> Privacy Policy</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Support</h3>
                    <ul class="footer-links">
                        <li><a href="contact.php"><i class="fas fa-envelope"></i> Contact Us</a></li>
                        <li><a href="#"><i class="fas fa-question-circle"></i> Help Center</a></li>
                        <li><a href="#"><i class="fas fa-book"></i> Documentation</a></li>
                        <li><a href="#"><i class="fas fa-video"></i> Video Tutorials</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Legal</h3>
                    <ul class="footer-links">
                        <li><a href="privacy.php"><i class="fas fa-shield-alt"></i> Privacy Policy</a></li>
                        <li><a href="terms.php"><i class="fas fa-file-contract"></i> Terms of Service</a></li>
                        <li><a href="#"><i class="fas fa-cookie"></i> Cookie Policy</a></li>
                        <li><a href="#"><i class="fas fa-gavel"></i> Disclaimer</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Follow Us</h3>
                    <ul class="footer-links">
                        <li><a href="#"><i class="fab fa-twitter"></i> Twitter</a></li>
                        <li><a href="#"><i class="fab fa-linkedin"></i> LinkedIn</a></li>
                        <li><a href="#"><i class="fab fa-facebook"></i> Facebook</a></li>
                        <li><a href="#"><i class="fab fa-instagram"></i> Instagram</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="copyright">
                <p>&copy; <?php echo date('Y'); ?> NewsHub Authors Portal. All rights reserved.</p>
                <p style="margin-top: 10px; font-size: 12px;">Need immediate assistance? Call our support line: +91 22 4890 1200</p>
            </div>
        </div>
    </footer>

    <script>
        // Character counter for message
        document.getElementById('message').addEventListener('input', function() {
            const length = this.value.length;
            document.getElementById('charCount').textContent = length;
            
            const counter = document.getElementById('charCount');
            if (length > 1800) {
                counter.style.color = '#dc3545';
            } else if (length > 1500) {
                counter.style.color = '#ffc107';
            } else {
                counter.style.color = '#134E5E';
            }
        });

        // Initialize character counter
        document.addEventListener('DOMContentLoaded', function() {
            const message = document.getElementById('message');
            document.getElementById('charCount').textContent = message.value.length;
        });

        // Form validation
        document.getElementById('contactForm').addEventListener('submit', function(e) {
            const name = document.getElementById('name').value;
            const email = document.getElementById('email').value;
            const category = document.getElementById('category').value;
            const subject = document.getElementById('subject').value;
            const message = document.getElementById('message').value;
            const loading = document.getElementById('loading');
            const submitBtn = this.querySelector('.submit-btn');
            
            // Basic validation
            if (!name || !email || !category || !subject || !message) {
                e.preventDefault();
                showError('Please fill all required fields');
                return false;
            }
            
            if (!validateEmail(email)) {
                e.preventDefault();
                showError('Please enter a valid email address');
                return false;
            }
            
            if (message.length < 20) {
                e.preventDefault();
                showError('Message should be at least 20 characters long');
                return false;
            }
            
            if (message.length > 2000) {
                e.preventDefault();
                showError('Message should not exceed 2000 characters');
                return false;
            }
            
            // Show loading
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
            loading.style.display = 'block';
            
            return true;
        });

        function validateEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }

        function showError(message) {
            // Create error alert if not exists
            let errorAlert = document.querySelector('.alert-danger');
            if (!errorAlert) {
                errorAlert = document.createElement('div');
                errorAlert.className = 'alert alert-danger';
                errorAlert.innerHTML = `
                    <i class="fas fa-exclamation-circle"></i>
                    <div class="alert-content">${message}</div>
                `;
                const mainContent = document.querySelector('.main-content');
                mainContent.insertBefore(errorAlert, mainContent.firstChild);
            } else {
                errorAlert.querySelector('.alert-content').textContent = message;
            }
            
            // Scroll to error
            errorAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
            
            // Remove after 5 seconds
            setTimeout(() => {
                if (errorAlert && errorAlert.parentNode) {
                    errorAlert.style.transition = 'opacity 0.5s';
                    errorAlert.style.opacity = '0';
                    setTimeout(() => {
                        if (errorAlert && errorAlert.parentNode) {
                            errorAlert.parentNode.removeChild(errorAlert);
                        }
                    }, 500);
                }
            }, 5000);
        }

        // FAQ Toggle
        document.querySelectorAll('.faq-question').forEach(question => {
            question.addEventListener('click', function() {
                const item = this.parentNode;
                item.classList.toggle('active');
            });
        });

        // Department card click to pre-select category
        document.querySelectorAll('.department-card').forEach(card => {
            card.addEventListener('click', function() {
                const dept = this.querySelector('h3').textContent;
                let categoryValue = 'general';
                
                if (dept.includes('Support')) categoryValue = 'support';
                else if (dept.includes('Author')) categoryValue = 'author';
                else if (dept.includes('Legal')) categoryValue = 'legal';
                else if (dept.includes('Partnership')) categoryValue = 'partnership';
                
                document.getElementById('category').value = categoryValue;
                
                // Scroll to form
                document.getElementById('contactForm').scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
                
                // Highlight the selected card
                document.querySelectorAll('.department-card').forEach(c => {
                    c.style.boxShadow = 'none';
                    c.style.borderColor = 'var(--forest-border)';
                });
                
                this.style.boxShadow = '0 10px 25px rgba(113, 178, 128, 0.3)';
                this.style.borderColor = 'var(--forest-light)';
                
                // Remove highlight after 3 seconds
                setTimeout(() => {
                    this.style.boxShadow = '';
                    this.style.borderColor = '';
                }, 3000);
            });
        });

        // Auto-focus name field
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('name').focus();
        });

        // Form field validation on blur
        document.getElementById('email').addEventListener('blur', function() {
            const email = this.value;
            if (email && !validateEmail(email)) {
                this.style.borderColor = '#dc3545';
                this.style.boxShadow = '0 0 0 4px rgba(220, 53, 69, 0.2)';
            } else {
                this.style.borderColor = '';
                this.style.boxShadow = '';
            }
        });

        document.getElementById('message').addEventListener('blur', function() {
            const message = this.value;
            if (message && message.length < 20) {
                this.style.borderColor = '#ffc107';
                this.style.boxShadow = '0 0 0 4px rgba(255, 193, 7, 0.2)';
            } else if (message && message.length > 2000) {
                this.style.borderColor = '#dc3545';
                this.style.boxShadow = '0 0 0 4px rgba(220, 53, 69, 0.2)';
            } else {
                this.style.borderColor = '';
                this.style.boxShadow = '';
            }
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'Enter') {
                const contactFormEl = document.getElementById('contactForm');
                const submitBtn = document.querySelector('.submit-btn');
                if (submitBtn && !submitBtn.disabled) {
                    if (typeof contactFormEl.requestSubmit === 'function') {
                        contactFormEl.requestSubmit();
                    } else {
                        submitBtn.click();
                    }
                }
            }

            if (e.key === 'Escape') {
                if (confirm('Clear the entire form?')) {
                    document.getElementById('contactForm').reset();
                    document.getElementById('charCount').textContent = '0';
                }
            }
        });

        // Auto-save draft (local storage)
        const form = document.getElementById('contactForm');
        const formFields = ['name', 'email', 'category', 'subject', 'message'];

        <?php if ($success): ?>
        formFields.forEach(field => localStorage.removeItem(`contact_${field}`));
        <?php else: ?>
        // Load saved draft only when field is currently empty
        formFields.forEach(field => {
            const el = document.getElementById(field);
            const savedValue = localStorage.getItem(`contact_${field}`);
            if (el && !el.value && savedValue) {
                el.value = savedValue;
            }
        });
        <?php endif; ?>

        // Save on input
        formFields.forEach(field => {
            document.getElementById(field).addEventListener('input', function() {
                localStorage.setItem(`contact_${field}`, this.value);
            });
        });

        // Clear saved data only if validation passed (submit was not prevented)
        form.addEventListener('submit', function(e) {
            if (!e.defaultPrevented) {
                formFields.forEach(field => {
                    localStorage.removeItem(`contact_${field}`);
                });
            }
        });
        
        // Clear all drafts button
        document.addEventListener('DOMContentLoaded', function() {
            const clearBtn = document.createElement('button');
            clearBtn.innerHTML = '<i class="fas fa-trash-alt"></i> Clear Draft';
            clearBtn.style.cssText = `
                position: fixed;
                bottom: 30px;
                left: 30px;
                background: #dc3545;
                color: white;
                border: none;
                padding: 10px 20px;
                border-radius: 25px;
                cursor: pointer;
                font-size: 13px;
                font-weight: 600;
                box-shadow: 0 5px 15px rgba(220, 53, 69, 0.3);
                display: flex;
                align-items: center;
                gap: 8px;
                z-index: 100;
                transition: all 0.3s;
            `;
            
            clearBtn.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-3px)';
                this.style.boxShadow = '0 8px 20px rgba(220, 53, 69, 0.4)';
            });
            
            clearBtn.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
                this.style.boxShadow = '0 5px 15px rgba(220, 53, 69, 0.3)';
            });
            
            clearBtn.addEventListener('click', function() {
                if (confirm('Clear all saved form data?')) {
                    formFields.forEach(field => {
                        localStorage.removeItem(`contact_${field}`);
                        document.getElementById(field).value = '';
                    });
                    document.getElementById('charCount').textContent = '0';
                    alert('Draft cleared!');
                }
            });
            
            document.body.appendChild(clearBtn);
        });
    </script>
</body>
</html>