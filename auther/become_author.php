<?php
session_start();
require '../admin/config.php';

// Check if already logged in
if (isset($_SESSION['author_id']) && isset($_SESSION['author_role']) && $_SESSION['author_role'] === 'author') {
    header("Location: author_dashboard.php");
    exit;
}

// Get total authors count for stats
$total_authors = $conn->query("SELECT COUNT(*) as count FROM authors")->fetch_assoc()['count'];
$active_authors = $conn->query("SELECT COUNT(*) as count FROM authors WHERE author_status = 'active'")->fetch_assoc()['count'];

$success = '';
$error = '';
$form_data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate inputs
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = trim($_POST['phone']);
    $bio = trim($_POST['bio']);
    $expertise = isset($_POST['expertise']) ? $_POST['expertise'] : [];
    $portfolio = trim($_POST['portfolio']);
    $linkedin = trim($_POST['linkedin']);
    $twitter = trim($_POST['twitter']);
    $terms = isset($_POST['terms']) ? 1 : 0;

    // Store form data for re-filling
    $form_data = $_POST;

    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "Please fill all required fields!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address!";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long!";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = "Password must contain at least one uppercase letter!";
    } elseif (!preg_match('/[a-z]/', $password)) {
        $error = "Password must contain at least one lowercase letter!";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = "Password must contain at least one number!";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif ($phone && !preg_match('/^[0-9]{10}$/', $phone)) {
        $error = "Please enter a valid 10-digit phone number!";
    } elseif (strlen($bio) > 500) {
        $error = "Bio should not exceed 500 characters!";
    } elseif (!$terms) {
        $error = "You must agree to the terms and conditions!";
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM authors WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = "This email is already registered! Please use a different email.";
        } else {
            // Handle profile picture upload
            $profile_picture = 'author_default.jpg';
            
            if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === 0) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $file_type = $_FILES['profile_picture']['type'];
                
                if (in_array($file_type, $allowed_types)) {
                    $max_size = 2 * 1024 * 1024; // 2MB
                    
                    if ($_FILES['profile_picture']['size'] <= $max_size) {
                        $ext = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
                        $profile_picture = 'author_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                        $upload_path = '../uploads/authors/' . $profile_picture;
                        
                        // Create directory if doesn't exist
                        if (!is_dir('../uploads/authors/')) {
                            mkdir('../uploads/authors/', 0755, true);
                        }
                        
                        if (!move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                            $error = "Failed to upload profile picture!";
                            $profile_picture = 'author_default.jpg';
                        }
                    } else {
                        $error = "Profile picture size should be less than 2MB!";
                    }
                } else {
                    $error = "Only JPG, PNG, GIF, and WebP images are allowed!";
                }
            }
            
            if (!$error) {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Convert expertise array to string
                $expertise_str = !empty($expertise) ? implode(', ', $expertise) : '';
                
                // Insert author into database
                $stmt = $conn->prepare("
                    INSERT INTO authors (
                        name, email, password, phone, bio, expertise, 
                        portfolio, linkedin, twitter, profile_picture, 
                        author_status, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
                ");
                
                $stmt->bind_param(
                    "ssssssssss",
                    $name, $email, $hashed_password, $phone, $bio, $expertise_str,
                    $portfolio, $linkedin, $twitter, $profile_picture
                );
                
                if ($stmt->execute()) {
                    $author_id = $conn->insert_id;
                    
                    // Send email notification to admin (optional)
                    // sendAdminNotification($email, $name);
                    
                    // Clear form data
                    $form_data = [];
                    
                    $success = "Registration successful! Your application has been submitted for review. We'll notify you once approved.";
                } else {
                    $error = "Registration failed: " . $stmt->error;
                }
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
    <title>Become an Author | Forest Green Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Forest Green Theme */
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
            --sidebar-bg: #134E5E;
            --sidebar-hover: #1A5D6E;
            --sidebar-text: #ffffff;
            --sidebar-icon: #71B280;
            --danger: #dc3545;
            --warning: #ffc107;
            --success: #28a745;
            --info: #17a2b8;
            --gold: #ffd700;
            --purple: #9c27b0;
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
            background-image: 
                radial-gradient(circle at 10% 90%, rgba(113, 178, 128, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 90% 10%, rgba(19, 78, 94, 0.15) 0%, transparent 50%);
        }

        /* Header */
        .header {
            background: var(--forest-gradient);
            color: white;
            padding: 20px 40px;
            box-shadow: 0 4px 20px rgba(19, 78, 94, 0.2);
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
            font-size: 13px;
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

        /* Stats Section */
        .stats-section {
            background: var(--forest-white);
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 40px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .stat-card {
            text-align: center;
            padding: 20px;
            border-radius: 12px;
            background: var(--forest-lightest);
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            margin: 0 auto 15px;
            background: var(--forest-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }

        .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: var(--forest-primary);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--forest-text-light);
            font-size: 14px;
        }

        /* Registration Container */
        .registration-container {
            background: var(--forest-white);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.15);
            margin-bottom: 40px;
        }

        .registration-header {
            background: var(--forest-gradient);
            color: white;
            padding: 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .registration-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .registration-icon {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            font-size: 34px;
            border: 3px solid rgba(255, 255, 255, 0.3);
        }

        .registration-header h2 {
            font-size: 32px;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .registration-header p {
            font-size: 16px;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* Form Container */
        .form-container {
            padding: 40px;
        }

        /* Form Layout */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 30px;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Form Groups */
        .form-group {
            margin-bottom: 25px;
        }

        .full-width {
            grid-column: 1 / -1;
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
            color: var(--danger);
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
            min-height: 120px;
            resize: vertical;
        }

        /* Password Strength */
        .password-strength {
            margin-top: 10px;
            height: 6px;
            background: var(--forest-border);
            border-radius: 3px;
            overflow: hidden;
            position: relative;
        }

        .strength-meter {
            height: 100%;
            width: 0%;
            background: var(--danger);
            border-radius: 3px;
            transition: all 0.3s;
        }

        .strength-text {
            font-size: 12px;
            margin-top: 5px;
            color: var(--forest-text-light);
        }

        /* Expertise Checkboxes */
        .expertise-group {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 10px;
        }

        @media (max-width: 480px) {
            .expertise-group {
                grid-template-columns: 1fr;
            }
        }

        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-item input[type="checkbox"] {
            width: 20px;
            height: 20px;
            border-radius: 5px;
            border: 2px solid var(--forest-border);
            cursor: pointer;
            transition: all 0.2s;
        }

        .checkbox-item input[type="checkbox"]:checked {
            background: var(--forest-light);
            border-color: var(--forest-light);
        }

        .checkbox-item label {
            font-weight: normal;
            cursor: pointer;
            color: var(--forest-text);
        }

        /* File Upload */
        .file-upload {
            position: relative;
            overflow: hidden;
        }

        .file-input {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            opacity: 0;
            cursor: pointer;
        }

        .file-label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            padding: 20px;
            border: 2px dashed var(--forest-border);
            border-radius: 12px;
            background: var(--forest-lightest);
            cursor: pointer;
            transition: all 0.3s;
        }

        .file-label:hover {
            border-color: var(--forest-light);
            background: rgba(113, 178, 128, 0.1);
        }

        .file-icon {
            font-size: 24px;
            color: var(--forest-light);
        }

        .file-text {
            font-size: 15px;
            color: var(--forest-text);
        }

        .file-preview {
            margin-top: 15px;
            text-align: center;
        }

        .preview-image {
            max-width: 150px;
            max-height: 150px;
            border-radius: 50%;
            border: 3px solid var(--forest-border);
            object-fit: cover;
        }

        /* Terms Checkbox */
        .terms-group {
            background: var(--forest-lightest);
            padding: 25px;
            border-radius: 12px;
            border: 1px solid var(--forest-border);
        }

        .terms-checkbox {
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }

        .terms-checkbox input[type="checkbox"] {
            width: 22px;
            height: 22px;
            margin-top: 3px;
            border-radius: 5px;
            border: 2px solid var(--forest-border);
            cursor: pointer;
            transition: all 0.2s;
        }

        .terms-checkbox input[type="checkbox"]:checked {
            background: var(--forest-light);
            border-color: var(--forest-light);
        }

        .terms-text {
            font-size: 14px;
            color: var(--forest-text);
            line-height: 1.6;
        }

        .terms-text a {
            color: var(--forest-light);
            text-decoration: none;
            font-weight: 600;
        }

        .terms-text a:hover {
            text-decoration: underline;
        }

        /* Buttons */
        .form-buttons {
            display: flex;
            gap: 20px;
            margin-top: 40px;
            justify-content: center;
        }

        .btn {
            padding: 18px 40px;
            border-radius: 12px;
            font-size: 17px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            text-decoration: none;
            border: none;
        }

        .btn-primary {
            background: var(--forest-gradient);
            color: white;
            box-shadow: 0 6px 20px rgba(19, 78, 94, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(19, 78, 94, 0.4);
        }

        .btn-secondary {
            background: var(--forest-white);
            color: var(--forest-text);
            border: 2px solid var(--forest-border);
        }

        .btn-secondary:hover {
            background: var(--forest-lightest);
            border-color: var(--forest-light);
            transform: translateY(-3px);
        }

        /* Alerts */
        .alert {
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            display: flex;
            align-items: flex-start;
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
            border-left: 5px solid var(--success);
        }

        .alert-success i {
            color: var(--success);
            font-size: 20px;
        }

        .alert-danger {
            background: rgba(220, 53, 69, 0.1);
            border: 1px solid rgba(220, 53, 69, 0.2);
            border-left: 5px solid var(--danger);
        }

        .alert-danger i {
            color: var(--danger);
            font-size: 20px;
        }

        .alert-content {
            color: var(--forest-text);
            font-size: 15px;
            line-height: 1.6;
        }

        /* Footer */
        .footer {
            background: var(--forest-primary);
            color: white;
            padding: 30px 40px;
            text-align: center;
            margin-top: 60px;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
        }

        .footer-links {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .footer-links a {
            color: var(--forest-lighter);
            text-decoration: none;
            transition: color 0.3s;
        }

        .footer-links a:hover {
            color: white;
            text-decoration: underline;
        }

        .copyright {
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
                font-size: 14px;
            }

            .registration-header,
            .form-container {
                padding: 30px;
            }

            .form-buttons {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .header,
            .footer {
                padding: 20px;
            }

            .registration-header h2 {
                font-size: 24px;
            }

            .registration-icon {
                width: 60px;
                height: 60px;
                font-size: 28px;
            }
        }

        /* Character Counter */
        .char-counter {
            text-align: right;
            font-size: 12px;
            color: var(--forest-text-light);
            margin-top: 5px;
        }

        /* Form Help Text */
        .form-help {
            font-size: 13px;
            color: var(--forest-text-light);
            margin-top: 5px;
            line-height: 1.5;
        }

        /* Social Media Inputs */
        .social-input-group {
            position: relative;
        }

        .social-prefix {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--forest-text-light);
            font-weight: 500;
        }

        .social-input {
            padding-left: 100px !important;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <div class="logo">
                <div class="logo-icon">
                    <i class="fas fa-pen-nib"></i>
                </div>
                <div class="logo-text">
                    <h1>News Hub</h1>
                    <p>Join our community of writers</p>
                </div>
            </div>
            
            <nav class="nav-links">
                <a href="author_login.php" class="nav-link">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>Author Login</span>
                </a>
                <a href="../index.php" class="nav-link">
                    <i class="fas fa-home"></i>
                    <span>Back to Home</span>
                </a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Stats Section -->
        <div class="stats-section">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-number"><?php echo number_format($total_authors); ?>+</div>
                <div class="stat-label">Total Authors</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-number"><?php echo number_format($active_authors); ?>+</div>
                <div class="stat-label">Active Authors</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-newspaper"></i>
                </div>
                <div class="stat-number">1000+</div>
                <div class="stat-label">Articles Published</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-globe"></i>
                </div>
                <div class="stat-number">50K+</div>
                <div class="stat-label">Monthly Readers</div>
            </div>
        </div>

        <!-- Registration Form -->
        <div class="registration-container">
            <div class="registration-header">
                <div class="registration-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h2>Become an Author</h2>
                <p>Join our community of passionate writers and share your insights with thousands of readers worldwide.</p>
            </div>

            <div class="form-container">
                <?php if($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <div class="alert-content">
                            <strong>Success!</strong> <?php echo $success; ?>
                            <br><br>
                            <a href="author_login.php" class="btn" style="background: var(--forest-light); color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none;">
                                <i class="fas fa-sign-in-alt"></i> Go to Login
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <div class="alert-content"><?php echo $error; ?></div>
                    </div>
                <?php endif; ?>

                <?php if(!$success): ?>
                <form method="POST" enctype="multipart/form-data" id="registrationForm">
                    <div class="form-grid">
                        <!-- Personal Information -->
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
                                   placeholder="author@example.com"
                                   value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>"
                                   required>
                        </div>

                        <!-- Passwords -->
                        <div class="form-group">
                            <label for="password" class="required">
                                <i class="fas fa-lock"></i> Password
                            </label>
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   class="form-control" 
                                   placeholder="Minimum 8 characters"
                                   required>
                            <div class="password-strength">
                                <div class="strength-meter" id="strengthMeter"></div>
                            </div>
                            <div class="strength-text" id="strengthText">Password strength: Weak</div>
                            <div class="form-help">
                                Must contain uppercase, lowercase, number, and be at least 8 characters long.
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password" class="required">
                                <i class="fas fa-lock"></i> Confirm Password
                            </label>
                            <input type="password" 
                                   id="confirm_password" 
                                   name="confirm_password" 
                                   class="form-control" 
                                   placeholder="Re-enter your password"
                                   required>
                            <div class="form-help" id="passwordMatch"></div>
                        </div>

                        <!-- Contact Information -->
                        <div class="form-group">
                            <label for="phone">
                                <i class="fas fa-phone"></i> Phone Number
                            </label>
                            <input type="tel" 
                                   id="phone" 
                                   name="phone" 
                                   class="form-control" 
                                   placeholder="10-digit number"
                                   pattern="[0-9]{10}"
                                   value="<?php echo htmlspecialchars($form_data['phone'] ?? ''); ?>">
                            <div class="form-help">Optional - 10 digits without spaces</div>
                        </div>

                        <!-- Profile Picture -->
                        <div class="form-group">
                            <label for="profile_picture">
                                <i class="fas fa-camera"></i> Profile Picture
                            </label>
                            <div class="file-upload">
                                <input type="file" 
                                       id="profile_picture" 
                                       name="profile_picture" 
                                       class="file-input" 
                                       accept="image/*">
                                <label for="profile_picture" class="file-label">
                                    <i class="fas fa-cloud-upload-alt file-icon"></i>
                                    <span class="file-text">Choose profile picture (Max 2MB)</span>
                                </label>
                            </div>
                            <div class="file-preview" id="filePreview"></div>
                        </div>

                        <!-- Bio -->
                        <div class="form-group full-width">
                            <label for="bio">
                                <i class="fas fa-user-edit"></i> Short Bio
                            </label>
                            <textarea id="bio" 
                                      name="bio" 
                                      class="form-control" 
                                      placeholder="Tell us about yourself, your writing experience, and interests (max 500 characters)"
                                      maxlength="500"><?php echo htmlspecialchars($form_data['bio'] ?? ''); ?></textarea>
                            <div class="char-counter">
                                <span id="charCount">0</span>/500 characters
                            </div>
                        </div>

                        <!-- Expertise -->
                        <div class="form-group full-width">
                            <label for="expertise">
                                <i class="fas fa-star"></i> Areas of Expertise
                            </label>
                            <div class="expertise-group">
                                <?php 
                                $expertise_options = [
                                    'Technology', 'Business', 'Health & Wellness', 'Lifestyle',
                                    'Education', 'Entertainment', 'Sports', 'Politics',
                                    'Science', 'Travel', 'Food & Cooking', 'Fashion',
                                    'Finance', 'Environment', 'Art & Culture', 'Other'
                                ];
                                
                                $selected_expertise = isset($form_data['expertise']) ? $form_data['expertise'] : [];
                                
                                foreach ($expertise_options as $option): 
                                ?>
                                <div class="checkbox-item">
                                    <input type="checkbox" 
                                           id="expertise_<?php echo strtolower(str_replace(' ', '_', $option)); ?>" 
                                           name="expertise[]" 
                                           value="<?php echo $option; ?>"
                                           <?php echo in_array($option, $selected_expertise) ? 'checked' : ''; ?>>
                                    <label for="expertise_<?php echo strtolower(str_replace(' ', '_', $option)); ?>">
                                        <?php echo $option; ?>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="form-help">Select topics you're interested in writing about</div>
                        </div>

                        <!-- Social Media & Portfolio -->
                        <div class="form-group">
                            <label for="portfolio">
                                <i class="fas fa-globe"></i> Portfolio/Website
                            </label>
                            <div class="social-input-group">
                                <span class="social-prefix">https://</span>
                                <input type="url" 
                                       id="portfolio" 
                                       name="portfolio" 
                                       class="form-control social-input" 
                                       placeholder="yourwebsite.com"
                                       value="<?php echo htmlspecialchars($form_data['portfolio'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="linkedin">
                                <i class="fab fa-linkedin"></i> LinkedIn Profile
                            </label>
                            <div class="social-input-group">
                                <span class="social-prefix">linkedin.com/in/</span>
                                <input type="text" 
                                       id="linkedin" 
                                       name="linkedin" 
                                       class="form-control social-input" 
                                       placeholder="username"
                                       value="<?php echo htmlspecialchars($form_data['linkedin'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="twitter">
                                <i class="fab fa-twitter"></i> Twitter Handle
                            </label>
                            <div class="social-input-group">
                                <span class="social-prefix">@</span>
                                <input type="text" 
                                       id="twitter" 
                                       name="twitter" 
                                       class="form-control social-input" 
                                       placeholder="username"
                                       value="<?php echo htmlspecialchars($form_data['twitter'] ?? ''); ?>">
                            </div>
                        </div>

                        <!-- Terms & Conditions -->
                        <div class="form-group full-width">
                            <div class="terms-group">
                                <div class="terms-checkbox">
                                    <input type="checkbox" 
                                           id="terms" 
                                           name="terms" 
                                           value="1"
                                           <?php echo isset($form_data['terms']) ? 'checked' : ''; ?>
                                           required>
                                    <div class="terms-text">
                                        <strong>I agree to the Terms and Conditions</strong>
                                        <br>
                                        By submitting this form, I agree to the platform's terms of service, privacy policy, 
                                        and confirm that all information provided is accurate. I understand that my application 
                                        will be reviewed and I'll be notified via email about the approval status.
                                        <br><br>
                                        <a href="terms.php" target="_blank">Read Terms & Conditions</a> | 
                                        <a href="privacy.php" target="_blank">Privacy Policy</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="form-buttons">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-user-plus"></i> Submit Application
                        </button>
                        <a href="author_login.php" class="btn btn-secondary">
                            <i class="fas fa-sign-in-alt"></i> Already Registered? Login
                        </a>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Benefits Section -->
        <div class="stats-section">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-number">Grow Your Audience</div>
                <div class="stat-label">Reach thousands of readers</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stat-number">Earn Revenue</div>
                <div class="stat-label">Monetize your content</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-number">Join Community</div>
                <div class="stat-label">Connect with fellow writers</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-award"></i>
                </div>
                <div class="stat-number">Build Portfolio</div>
                <div class="stat-label">Showcase your work</div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-links">
                <a href="author_login.php">Author Login</a>
                <a href="../index.php">Home</a>
                <a href="privacy.php">Privacy Policy</a>
                <a href="terms.php">Terms of Service</a>
                <a href="contact.php">Contact Us</a>
            </div>
            <div class="copyright">
                <p>© 2026 Forest Green Authors Portal. All rights reserved.</p>
                <p>Contact: authors@forestgreen.com | Support: +1 234 567 890</p>
            </div>
        </div>
    </footer>

    <script>
        // Password Strength Meter
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const meter = document.getElementById('strengthMeter');
            const text = document.getElementById('strengthText');
            
            let strength = 0;
            let color = '#dc3545';
            let message = 'Weak';
            
            // Length check
            if (password.length >= 8) strength += 25;
            
            // Lowercase check
            if (/[a-z]/.test(password)) strength += 25;
            
            // Uppercase check
            if (/[A-Z]/.test(password)) strength += 25;
            
            // Number check
            if (/[0-9]/.test(password)) strength += 25;
            
            // Update meter
            meter.style.width = strength + '%';
            
            // Update color and message
            if (strength <= 25) {
                color = '#dc3545';
                message = 'Weak';
            } else if (strength <= 50) {
                color = '#ffc107';
                message = 'Fair';
            } else if (strength <= 75) {
                color = '#17a2b8';
                message = 'Good';
            } else {
                color = '#28a745';
                message = 'Strong';
            }
            
            meter.style.background = color;
            text.textContent = 'Password strength: ' + message;
            text.style.color = color;
        });

        // Password Match Check
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirm = this.value;
            const matchDiv = document.getElementById('passwordMatch');
            
            if (confirm.length === 0) {
                matchDiv.textContent = '';
                matchDiv.style.color = '';
                this.style.borderColor = '';
            } else if (password === confirm) {
                matchDiv.textContent = '✓ Passwords match';
                matchDiv.style.color = '#28a745';
                this.style.borderColor = '#28a745';
            } else {
                matchDiv.textContent = '✗ Passwords do not match';
                matchDiv.style.color = '#dc3545';
                this.style.borderColor = '#dc3545';
            }
        });

        // Character Counter for Bio
        document.getElementById('bio').addEventListener('input', function() {
            const length = this.value.length;
            document.getElementById('charCount').textContent = length;
            
            // Change color when approaching limit
            const counter = document.getElementById('charCount');
            if (length > 450) {
                counter.style.color = '#dc3545';
            } else if (length > 400) {
                counter.style.color = '#ffc107';
            } else {
                counter.style.color = '#134E5E';
            }
        });

        // Initialize character counter
        document.addEventListener('DOMContentLoaded', function() {
            const bio = document.getElementById('bio');
            document.getElementById('charCount').textContent = bio.value.length;
        });

        // Profile Picture Preview
        document.getElementById('profile_picture').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = document.getElementById('filePreview');
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `
                        <img src="${e.target.result}" alt="Preview" class="preview-image">
                        <p style="margin-top: 10px; color: var(--forest-text-light);">${file.name} (${(file.size/1024).toFixed(2)} KB)</p>
                    `;
                }
                reader.readAsDataURL(file);
            } else {
                preview.innerHTML = '';
            }
        });

        // Form Validation
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            let valid = true;
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            const terms = document.getElementById('terms').checked;
            
            // Email validation
            if (!validateEmail(email)) {
                showError('Please enter a valid email address', 'email');
                valid = false;
            }
            
            // Password validation
            if (password.length < 8) {
                showError('Password must be at least 8 characters', 'password');
                valid = false;
            }
            
            if (password !== confirm) {
                showError('Passwords do not match', 'confirm_password');
                valid = false;
            }
            
            // Terms validation
            if (!terms) {
                showError('You must agree to the terms and conditions', 'terms');
                valid = false;
            }
            
            if (!valid) {
                e.preventDefault();
            } else {
                // Show loading
                const submitBtn = this.querySelector('.btn-primary');
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
            }
        });

        function validateEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }

        function showError(message, fieldId) {
            // Remove any existing error
            const existingError = document.querySelector('.field-error');
            if (existingError) existingError.remove();
            
            // Create error element
            const error = document.createElement('div');
            error.className = 'field-error';
            error.style.color = '#dc3545';
            error.style.fontSize = '14px';
            error.style.marginTop = '5px';
            error.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
            
            // Insert after the field
            const field = document.getElementById(fieldId);
            field.parentNode.appendChild(error);
            
            // Highlight the field
            field.style.borderColor = '#dc3545';
            field.style.boxShadow = '0 0 0 4px rgba(220, 53, 69, 0.2)';
            
            // Scroll to error
            field.scrollIntoView({ behavior: 'smooth', block: 'center' });
            
            // Remove highlight after 3 seconds
            setTimeout(() => {
                field.style.borderColor = '';
                field.style.boxShadow = '';
                error.remove();
            }, 3000);
        }

        // Phone number formatting
        document.getElementById('phone').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
            if (this.value.length > 10) {
                this.value = this.value.substring(0, 10);
            }
        });

        // Social media URL formatting
        document.getElementById('portfolio').addEventListener('blur', function() {
            let value = this.value.trim();
            if (value && !value.startsWith('http')) {
                this.value = 'https://' + value;
            }
        });

        // Check for existing errors on page load
        document.addEventListener('DOMContentLoaded', function() {
            // If there's an error, scroll to form
            <?php if($error): ?>
                document.getElementById('registrationForm').scrollIntoView({ behavior: 'smooth' });
            <?php endif; ?>
            
            // Initialize all form data
            const bio = document.getElementById('bio');
            if (bio) {
                document.getElementById('charCount').textContent = bio.value.length;
            }
        });
    </script>
</body>
</html>