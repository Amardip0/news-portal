<?php
session_start();
require '../admin/config.php';

// Check if author is logged in
if (!isset($_SESSION['author_id']) || $_SESSION['author_role'] !== 'author') {
    header("Location: author_login.php");
    exit;
}

$author_id = $_SESSION['author_id'];

// Get author details
$author_query = $conn->prepare("SELECT * FROM authors WHERE id = ?");
$author_query->bind_param("i", $author_id);
$author_query->execute();
$author_result = $author_query->get_result();
$author = $author_result->fetch_assoc();

// Get article statistics
$stats_query = $conn->query("
    SELECT 
        COUNT(*) as total_articles,
        SUM(views) as total_views
    FROM news 
    WHERE author_id = $author_id AND status = 'approved'
");
$stats = $stats_query->fetch_assoc();

$error = '';
$success = '';
$validation_errors = [];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $author_bio = trim($_POST['author_bio']);
    $expertise = trim($_POST['expertise']);
    $current_password = trim($_POST['current_password']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    // Validation
    if (empty($name)) {
        $validation_errors['name'] = 'Full name is required';
    } elseif (strlen($name) < 2) {
        $validation_errors['name'] = 'Name must be at least 2 characters';
    } elseif (strlen($name) > 50) {
        $validation_errors['name'] = 'Name cannot exceed 50 characters';
    }
    
    if (!empty($phone)) {
        $clean_phone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($clean_phone) < 10) {
            $validation_errors['phone'] = 'Phone number must be at least 10 digits';
        } elseif (strlen($clean_phone) > 15) {
            $validation_errors['phone'] = 'Phone number cannot exceed 15 digits';
        } elseif (!preg_match('/^[0-9]{10,15}$/', $clean_phone)) {
            $validation_errors['phone'] = 'Invalid phone number format';
        }
    }
    
    if (empty($author_bio)) {
        $validation_errors['author_bio'] = 'Author bio is required';
    } elseif (strlen($author_bio) < 50) {
        $validation_errors['author_bio'] = 'Bio must be at least 50 characters';
    } elseif (strlen($author_bio) > 1000) {
        $validation_errors['author_bio'] = 'Bio cannot exceed 1000 characters';
    }
    
    if (empty($expertise)) {
        $validation_errors['expertise'] = 'Please select your expertise';
    }
    
    // Handle profile picture upload with validation
    $profile_picture = $author['profile_picture'];
    
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] !== 4) { // Error 4 = No file uploaded
        if ($_FILES['profile_picture']['error'] === 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $file_type = $_FILES['profile_picture']['type'];
            $file_size = $_FILES['profile_picture']['size'];
            $max_size = 2 * 1024 * 1024; // 2MB
            
            // Check file type
            if (!in_array($file_type, $allowed_types)) {
                $validation_errors['profile_picture'] = "Only JPG, PNG, GIF, and WebP images are allowed!";
            }
            // Check file size
            elseif ($file_size > $max_size) {
                $validation_errors['profile_picture'] = "Image size must be less than 2MB!";
            }
            // Check image dimensions
            else {
                $image_info = getimagesize($_FILES['profile_picture']['tmp_name']);
                if ($image_info === false) {
                    $validation_errors['profile_picture'] = "Invalid image file!";
                } else {
                    list($width, $height) = $image_info;
                    if ($width > 2000 || $height > 2000) {
                        $validation_errors['profile_picture'] = "Image dimensions should not exceed 2000x2000 pixels!";
                    } elseif ($width < 100 || $height < 100) {
                        $validation_errors['profile_picture'] = "Image dimensions should be at least 100x100 pixels!";
                    }
                }
            }
            
            if (!isset($validation_errors['profile_picture'])) {
                $ext = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
                $new_filename = 'author_' . $author_id . '_' . time() . '.' . $ext;
                $upload_path = '../uploads/authors/' . $new_filename;
                
                // Create directory if not exists
                if (!file_exists('../uploads/authors/')) {
                    mkdir('../uploads/authors/', 0777, true);
                }
                
                if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                    // Delete old picture if not default
                    if ($profile_picture != 'author_default.jpg' && 
                        $profile_picture != '' && 
                        file_exists('../uploads/authors/' . $profile_picture)) {
                        unlink('../uploads/authors/' . $profile_picture);
                    }
                    $profile_picture = $new_filename;
                } else {
                    $validation_errors['profile_picture'] = "Failed to upload image. Please try again.";
                }
            }
        } else {
            $upload_errors = [
                1 => 'The uploaded file exceeds the upload_max_filesize directive in php.ini',
                2 => 'The uploaded file exceeds the MAX_FILE_SIZE directive in the HTML form',
                3 => 'The uploaded file was only partially uploaded',
                6 => 'Missing a temporary folder',
                7 => 'Failed to write file to disk',
                8 => 'A PHP extension stopped the file upload'
            ];
            $validation_errors['profile_picture'] = $upload_errors[$_FILES['profile_picture']['error']] ?? 'Unknown upload error';
        }
    }
    
    // Handle password change with validation
    $password_changed = false;
    if (!empty($current_password) || !empty($new_password) || !empty($confirm_password)) {
        // All password fields must be filled
        if (empty($current_password)) {
            $validation_errors['current_password'] = 'Current password is required to change password';
        }
        if (empty($new_password)) {
            $validation_errors['new_password'] = 'New password is required';
        }
        if (empty($confirm_password)) {
            $validation_errors['confirm_password'] = 'Please confirm your new password';
        }
        
        // If all fields are filled, validate
        if (empty($validation_errors['current_password']) && 
            empty($validation_errors['new_password']) && 
            empty($validation_errors['confirm_password'])) {
            
            // Verify current password
            if (!password_verify($current_password, $author['password'])) {
                $validation_errors['current_password'] = "Current password is incorrect!";
            }
            
            // Validate new password strength
            if (strlen($new_password) < 8) {
                $validation_errors['new_password'] = "Password must be at least 8 characters long";
            } elseif (!preg_match('/[A-Z]/', $new_password)) {
                $validation_errors['new_password'] = "Password must contain at least one uppercase letter";
            } elseif (!preg_match('/[a-z]/', $new_password)) {
                $validation_errors['new_password'] = "Password must contain at least one lowercase letter";
            } elseif (!preg_match('/[0-9]/', $new_password)) {
                $validation_errors['new_password'] = "Password must contain at least one number";
            } elseif (!preg_match('/[^A-Za-z0-9]/', $new_password)) {
                $validation_errors['new_password'] = "Password must contain at least one special character";
            }
            
            // Check if new password is same as old
            if (empty($validation_errors['new_password']) && 
                password_verify($new_password, $author['password'])) {
                $validation_errors['new_password'] = "New password cannot be the same as current password";
            }
            
            // Confirm password match
            if (empty($validation_errors['new_password']) && $new_password !== $confirm_password) {
                $validation_errors['confirm_password'] = "New passwords do not match!";
            }
            
            // If all validations pass, hash the new password
            if (empty($validation_errors['current_password']) && 
                empty($validation_errors['new_password']) && 
                empty($validation_errors['confirm_password'])) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $password_changed = true;
            }
        }
    }
    
    // If no validation errors, update the profile
    if (empty($validation_errors)) {
        try {
            if ($password_changed) {
                // Update with new password
                $update = $conn->prepare("
                    UPDATE authors 
                    SET name = ?, phone = ?, author_bio = ?, expertise = ?, 
                        profile_picture = ?, password = ?, updated_at = NOW() 
                    WHERE id = ?
                ");
                $update->bind_param("ssssssi", $name, $phone, $author_bio, $expertise, 
                                   $profile_picture, $hashed_password, $author_id);
            } else {
                // Update without password
                $update = $conn->prepare("
                    UPDATE authors 
                    SET name = ?, phone = ?, author_bio = ?, expertise = ?, 
                        profile_picture = ?, updated_at = NOW() 
                    WHERE id = ?
                ");
                $update->bind_param("sssssi", $name, $phone, $author_bio, $expertise, 
                                   $profile_picture, $author_id);
            }
            
            if ($update->execute()) {
                // Update session
                $_SESSION['author_name'] = $name;
                $_SESSION['profile_pic'] = $profile_picture;
                
                $success = "Profile updated successfully!";
                
                // Refresh author data
                $author_query->execute();
                $author_result = $author_query->get_result();
                $author = $author_result->fetch_assoc();
                
                // Clear password fields
                $current_password = $new_password = $confirm_password = '';
            } else {
                $error = "Failed to update profile: " . $conn->error;
            }
        } catch (Exception $e) {
            $error = "Database error: " . $e->getMessage();
        }
    } else {
        $error = "Please fix the validation errors below.";
    }
}

// Calculate profile completion
$completion = 0;
$total_fields = 6;
$completed_fields = 0;

if (!empty($author['name'])) $completed_fields++;
if (!empty($author['phone'])) $completed_fields++;
if (!empty($author['author_bio'])) $completed_fields++;
if (!empty($author['expertise'])) $completed_fields++;
if ($author['profile_picture'] != 'author_default.jpg') $completed_fields++;

$completion = ($completed_fields / $total_fields) * 100;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Author Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --dark-green: #134E5E;
            --light-green: #71B280;
            --light-bg: #F0F7F1;
            --white: #ffffff;
            --text-dark: #134E5E;
            --text-light: #5D737E;
            --gradient-bg: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
            --gradient-light: linear-gradient(135deg, #71B280 0%, #9CCB86 100%);
            --shadow: 0 4px 20px rgba(19, 78, 94, 0.1);
            --radius: 12px;
            --danger: #dc3545;
            --success: #198754;
            --warning: #ffc107;
        }
        
        body {
            background: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }
        
        .main-content {
            margin-left: 280px;
            padding: 2rem;
            min-height: 100vh;
        }
        
        /* Validation Styles */
        .is-invalid {
            border-color: var(--danger) !important;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23dc3545'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23dc3545' stroke='none'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right calc(0.375em + 0.1875rem) center;
            background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
            padding-right: 2.5rem;
        }
        
        .is-valid {
            border-color: var(--success) !important;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 8 8'%3e%3cpath fill='%23198754' d='M2.3 6.73L.6 4.53c-.4-1.04.46-1.4 1.1-.8l1.1 1.4 3.4-3.8c.6-.63 1.6-.27 1.2.7l-4 4.6c-.43.5-.8.4-1.1.1z'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right calc(0.375em + 0.1875rem) center;
            background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
            padding-right: 2.5rem;
        }
        
        .invalid-feedback {
            display: block;
            color: var(--danger);
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
        
        .valid-feedback {
            display: block;
            color: var(--success);
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
        
        .validation-icon {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            z-index: 5;
        }
        
        /* Profile Header */
        .profile-header {
            background: var(--white);
            border-radius: var(--radius);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }
        
        .profile-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-bg);
        }
        
        .profile-avatar-container {
            position: relative;
            display: inline-block;
        }
        
        .profile-avatar {
            width: 140px;
            height: 140px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid var(--white);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
            transition: all 0.3s ease;
        }
        
        .profile-avatar:hover {
            transform: scale(1.05);
        }
        
        .avatar-upload {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: var(--gradient-bg);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }
        
        /* Stats Cards */
        .profile-stats-card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 1.5rem;
            text-align: center;
            box-shadow: var(--shadow);
            border-top: 4px solid var(--light-green);
            transition: transform 0.3s ease;
        }
        
        .profile-stats-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--text-dark);
            line-height: 1;
        }
        
        .stat-label {
            color: var(--text-light);
            font-weight: 600;
            margin-top: 0.5rem;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* Form Cards */
        .card {
            border: none;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
            border: 1px solid rgba(19, 78, 94, 0.1);
        }
        
        .card-header {
            background: var(--gradient-bg);
            color: var(--white);
            border-bottom: none;
            padding: 1.25rem 1.5rem;
            font-weight: 600;
            border-radius: var(--radius) var(--radius) 0 0 !important;
        }
        
        /* Form Controls */
        .form-control, .form-select {
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--light-green);
            box-shadow: 0 0 0 3px rgba(113, 178, 128, 0.2);
        }
        
        /* Buttons */
        .btn-save {
            background: var(--gradient-bg);
            border: none;
            color: var(--white);
            padding: 0.75rem 2rem;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(19, 78, 94, 0.2);
        }
        
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(19, 78, 94, 0.3);
            color: var(--white);
        }
        
        /* Info Items */
        .info-item {
            padding: 0.75rem 0;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: var(--gradient-light);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
        }
        
        /* Quick Actions */
        .quick-action-btn {
            background: var(--white);
            border: 2px solid var(--light-green);
            color: var(--text-dark);
            padding: 0.75rem;
            border-radius: var(--radius);
            font-weight: 500;
            transition: all 0.3s ease;
            text-align: left;
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }
        
        .quick-action-btn:hover {
            background: var(--light-green);
            color: white;
            transform: translateY(-2px);
        }
        
        /* Password Section */
        .password-section {
            background: rgba(113, 178, 128, 0.05);
            border-radius: var(--radius);
            padding: 1.5rem;
            border-left: 4px solid var(--light-green);
        }
        
        /* File Upload */
        .file-input-label {
            display: block;
            padding: 2rem;
            border: 2px dashed var(--light-green);
            border-radius: var(--radius);
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: rgba(113, 178, 128, 0.05);
        }
        
        .file-input-label:hover {
            background: rgba(113, 178, 128, 0.1);
            border-color: var(--dark-green);
        }
        
        .file-input-label.has-error {
            border-color: var(--danger);
            background: rgba(220, 53, 69, 0.05);
        }
        
        .file-input-label.has-success {
            border-color: var(--success);
            background: rgba(25, 135, 84, 0.05);
        }
        
        /* Progress Bar */
        .progress-custom {
            height: 10px;
            border-radius: 5px;
            background: rgba(19, 78, 94, 0.1);
            overflow: hidden;
        }
        
        .progress-bar-custom {
            background: var(--gradient-bg);
            height: 100%;
            transition: width 0.3s ease;
        }
        
        /* Password Strength Meter */
        .password-strength {
            margin-top: 5px;
            height: 5px;
            border-radius: 3px;
            background: #e9ecef;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0%;
            transition: width 0.3s ease;
        }
        
        .strength-0 { width: 20%; background: var(--danger); }
        .strength-1 { width: 40%; background: #fd7e14; }
        .strength-2 { width: 60%; background: var(--warning); }
        .strength-3 { width: 80%; background: #20c997; }
        .strength-4 { width: 100%; background: var(--success); }
        
        /* Character Counter */
        .char-counter {
            font-size: 0.8rem;
            text-align: right;
            margin-top: 2px;
        }
        
        .char-counter.near-limit {
            color: var(--warning);
        }
        
        .char-counter.over-limit {
            color: var(--danger);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .profile-avatar {
                width: 100px;
                height: 100px;
            }
            
            .form-group {
                margin-bottom: 1rem;
            }
        }
        
        /* Loading Spinner */
        .loading-spinner {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        
        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: var(--light-green);
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Loading Spinner -->
    <div class="loading-spinner" id="loadingSpinner">
        <div class="spinner"></div>
    </div>
    
    <!-- Include Sidebar -->
    <?php include 'author_sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h2 fw-bold mb-2" style="color: var(--text-dark);">
                    <i class="fas fa-user-circle me-2"></i>My Profile
                </h1>
                <p class="text-muted mb-0">Manage your personal and account information</p>
            </div>
        </div>

        <!-- Alerts -->
        <?php if($error && empty($validation_errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if(!empty($validation_errors)): ?>
            <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Please fix the following errors:</strong>
                <ul class="mb-0 mt-1">
                    <?php foreach($validation_errors as $field => $message): ?>
                        <li><?php echo htmlspecialchars($message); ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Profile Overview -->
        <div class="profile-header">
            <div class="row align-items-center">
                <div class="col-lg-3 text-center mb-4 mb-lg-0">
                    <div class="profile-avatar-container">
                        <img src="../uploads/authors/<?php echo htmlspecialchars($author['profile_picture']); ?>" 
                             class="profile-avatar" 
                             alt="<?php echo htmlspecialchars($author['name']); ?>"
                             onerror="this.src='../uploads/authors/author_default.jpg'">
                        <label for="profile-picture-input" class="avatar-upload" title="Change Photo">
                            <i class="fas fa-camera"></i>
                        </label>
                    </div>
                    <h5 class="mt-3 mb-1 fw-bold" style="color: var(--text-dark);">
                        <?php echo htmlspecialchars($author['name']); ?>
                    </h5>
                    <span class="badge" style="background: var(--gradient-bg); color: white;">Author</span>
                </div>
                
                <div class="col-lg-9">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="profile-stats-card">
                                <div class="stat-number"><?php echo $stats['total_articles'] ?? 0; ?></div>
                                <div class="stat-label">Published Articles</div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="profile-stats-card">
                                <div class="stat-number"><?php echo number_format($stats['total_views'] ?? 0); ?></div>
                                <div class="stat-label">Total Views</div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="profile-stats-card">
                                <div class="stat-number"><?php echo number_format($stats['avg_rating'] ?? 0, 1); ?></div>
                                <div class="stat-label">Average Rating</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mt-2">
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-2">
                                <div class="info-icon">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <div>
                                    <small class="text-muted d-block">Email Address</small>
                                    <strong><?php echo htmlspecialchars($author['email']); ?></strong>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-2">
                                <div class="info-icon">
                                    <i class="fas fa-phone"></i>
                                </div>
                                <div>
                                    <small class="text-muted d-block">Phone Number</small>
                                    <strong><?php echo htmlspecialchars($author['phone'] ?? 'Not set'); ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Profile Form -->
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Edit Profile Information</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data" id="profileForm" novalidate>
                            <div class="row">
                                <!-- Name Field -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control <?php echo isset($validation_errors['name']) ? 'is-invalid' : (isset($_POST['name']) ? 'is-valid' : ''); ?>" 
                                           name="name" id="name" 
                                           value="<?php echo htmlspecialchars($_POST['name'] ?? $author['name']); ?>" 
                                           required
                                           minlength="2"
                                           maxlength="50">
                                    <div class="invalid-feedback" id="nameError">
                                        <?php echo $validation_errors['name'] ?? 'Please enter a valid name (2-50 characters)'; ?>
                                    </div>
                                    <div class="char-counter" id="nameCounter"></div>
                                </div>
                                
                                <!-- Email Field (Readonly) -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Email Address</label>
                                    <input type="email" class="form-control" 
                                           value="<?php echo htmlspecialchars($author['email']); ?>" 
                                           disabled>
                                    <small class="text-muted">Contact admin to change email</small>
                                </div>
                                
                                <!-- Phone Field -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Phone Number</label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="fas fa-phone" style="color: var(--light-green);"></i>
                                        </span>
                                        <input type="tel" class="form-control <?php echo isset($validation_errors['phone']) ? 'is-invalid' : (isset($_POST['phone']) && !empty($_POST['phone']) ? 'is-valid' : ''); ?>" 
                                               name="phone" id="phone"
                                               value="<?php echo htmlspecialchars($_POST['phone'] ?? $author['phone'] ?? ''); ?>"
                                               placeholder="+91 9876543210"
                                               pattern="^[\+]?[0-9\s\-\(\)]{10,15}$">
                                        <div class="invalid-feedback" id="phoneError">
                                            <?php echo $validation_errors['phone'] ?? 'Please enter a valid phone number (10-15 digits)'; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Expertise Field -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Expertise / Field <span class="text-danger">*</span></label>
                                    <select class="form-select <?php echo isset($validation_errors['expertise']) ? 'is-invalid' : (isset($_POST['expertise']) && !empty($_POST['expertise']) ? 'is-valid' : ''); ?>" 
                                            name="expertise" id="expertise" required>
                                        <option value="">Select your expertise</option>
                                        <option value="Technology" <?php echo ($_POST['expertise'] ?? $author['expertise'] ?? '') == 'Technology' ? 'selected' : ''; ?>>Technology</option>
                                        <option value="Politics" <?php echo ($_POST['expertise'] ?? $author['expertise'] ?? '') == 'Politics' ? 'selected' : ''; ?>>Politics</option>
                                        <option value="Sports" <?php echo ($_POST['expertise'] ?? $author['expertise'] ?? '') == 'Sports' ? 'selected' : ''; ?>>Sports</option>
                                        <option value="Entertainment" <?php echo ($_POST['expertise'] ?? $author['expertise'] ?? '') == 'Entertainment' ? 'selected' : ''; ?>>Entertainment</option>
                                        <option value="Business" <?php echo ($_POST['expertise'] ?? $author['expertise'] ?? '') == 'Business' ? 'selected' : ''; ?>>Business</option>
                                        <option value="Health" <?php echo ($_POST['expertise'] ?? $author['expertise'] ?? '') == 'Health' ? 'selected' : ''; ?>>Health</option>
                                        <option value="Education" <?php echo ($_POST['expertise'] ?? $author['expertise'] ?? '') == 'Education' ? 'selected' : ''; ?>>Education</option>
                                        <option value="Science" <?php echo ($_POST['expertise'] ?? $author['expertise'] ?? '') == 'Science' ? 'selected' : ''; ?>>Science</option>
                                        <option value="Travel" <?php echo ($_POST['expertise'] ?? $author['expertise'] ?? '') == 'Travel' ? 'selected' : ''; ?>>Travel</option>
                                        <option value="Lifestyle" <?php echo ($_POST['expertise'] ?? $author['expertise'] ?? '') == 'Lifestyle' ? 'selected' : ''; ?>>Lifestyle</option>
                                        <option value="Other" <?php echo ($_POST['expertise'] ?? $author['expertise'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                    <div class="invalid-feedback" id="expertiseError">
                                        <?php echo $validation_errors['expertise'] ?? 'Please select your expertise'; ?>
                                    </div>
                                </div>
                                
                                <!-- Profile Picture Upload -->
                                <div class="col-12 mb-4">
                                    <label class="form-label fw-semibold">Profile Picture</label>
                                    <input type="file" class="form-control d-none" id="profile-picture-input" 
                                           name="profile_picture" accept=".jpg,.jpeg,.png,.gif,.webp,image/jpeg,image/png,image/gif,image/webp">
                                    <label for="profile-picture-input" class="file-input-label <?php echo isset($validation_errors['profile_picture']) ? 'has-error' : ''; ?>"
                                           id="fileInputLabel">
                                        <i class="fas fa-cloud-upload-alt fa-2x mb-3" style="color: var(--light-green);"></i>
                                        <div class="fw-semibold mb-1">Click to upload profile picture</div>
                                        <small class="text-muted">JPG, PNG, GIF or WebP. Max size 2MB (100x100 min, 2000x2000 max)</small>
                                        <div class="mt-2" id="fileInfo"></div>
                                    </label>
                                    <div class="invalid-feedback d-block" id="profilePictureError">
                                        <?php echo $validation_errors['profile_picture'] ?? ''; ?>
                                    </div>
                                </div>
                                
                                <!-- Author Bio -->
                                <div class="col-12 mb-4">
                                    <label class="form-label fw-semibold">Author Bio <span class="text-danger">*</span></label>
                                    <textarea class="form-control <?php echo isset($validation_errors['author_bio']) ? 'is-invalid' : (isset($_POST['author_bio']) && !empty($_POST['author_bio']) ? 'is-valid' : ''); ?>" 
                                              name="author_bio" id="author_bio" rows="5" required
                                              minlength="50"
                                              maxlength="1000"
                                              placeholder="Tell readers about yourself, your background, and expertise..."><?php echo htmlspecialchars($_POST['author_bio'] ?? $author['author_bio'] ?? ''); ?></textarea>
                                    <div class="invalid-feedback" id="bioError">
                                        <?php echo $validation_errors['author_bio'] ?? 'Bio must be 50-1000 characters'; ?>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <small class="text-muted">This bio will appear on all your published articles</small>
                                        <div class="char-counter" id="bioCounter"></div>
                                    </div>
                                </div>
                                
                                <!-- Password Change Section -->
                                <div class="col-12">
                                    <div class="password-section">
                                        <h6 class="fw-bold mb-3" style="color: var(--dark-green);">
                                            <i class="fas fa-key me-2"></i>Change Password (Optional)
                                        </h6>
                                        <div class="row">
                                            <!-- Current Password -->
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label fw-semibold">Current Password</label>
                                                <div class="input-group">
                                                    <input type="password" class="form-control <?php echo isset($validation_errors['current_password']) ? 'is-invalid' : ''; ?>" 
                                                           name="current_password" id="current-password">
                                                    <button class="btn btn-outline-secondary" type="button" 
                                                            onclick="togglePassword('current-password', this)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </div>
                                                <div class="invalid-feedback" id="currentPasswordError">
                                                    <?php echo $validation_errors['current_password'] ?? ''; ?>
                                                </div>
                                            </div>
                                            
                                            <!-- New Password -->
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label fw-semibold">New Password</label>
                                                <div class="input-group">
                                                    <input type="password" class="form-control <?php echo isset($validation_errors['new_password']) ? 'is-invalid' : ''; ?>" 
                                                           name="new_password" id="new-password"
                                                           pattern="^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$">
                                                    <button class="btn btn-outline-secondary" type="button" 
                                                            onclick="togglePassword('new-password', this)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </div>
                                                <div class="invalid-feedback" id="newPasswordError">
                                                    <?php echo $validation_errors['new_password'] ?? 'Minimum 8 characters with uppercase, lowercase, number & special character'; ?>
                                                </div>
                                                <div class="password-strength mt-2">
                                                    <div class="password-strength-bar" id="passwordStrength"></div>
                                                </div>
                                                <small class="text-muted d-block mt-1">
                                                    <i class="fas fa-info-circle"></i> Password requirements:
                                                    <ul class="small mb-0 ps-3">
                                                        <li>At least 8 characters</li>
                                                        <li>One uppercase letter</li>
                                                        <li>One lowercase letter</li>
                                                        <li>One number</li>
                                                        <li>One special character</li>
                                                    </ul>
                                                </small>
                                            </div>
                                            
                                            <!-- Confirm Password -->
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label fw-semibold">Confirm Password</label>
                                                <div class="input-group">
                                                    <input type="password" class="form-control <?php echo isset($validation_errors['confirm_password']) ? 'is-invalid' : ''; ?>" 
                                                           name="confirm_password" id="confirm-password">
                                                    <button class="btn btn-outline-secondary" type="button" 
                                                            onclick="togglePassword('confirm-password', this)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </div>
                                                <div class="invalid-feedback" id="confirmPasswordError">
                                                    <?php echo $validation_errors['confirm_password'] ?? ''; ?>
                                                </div>
                                                <div class="mt-2" id="passwordMatch"></div>
                                            </div>
                                        </div>
                                        <div class="alert alert-light border-0 small">
                                            <i class="fas fa-info-circle me-2 text-info"></i>
                                            Leave password fields blank if you don't want to change your password
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Submit Buttons -->
                                <div class="col-12 mt-4">
                                    <button type="submit" class="btn btn-save" id="submitBtn">
                                        <i class="fas fa-save me-2"></i>Save All Changes
                                    </button>
                                    <button type="reset" class="btn btn-outline-secondary ms-2" id="resetBtn">
                                        <i class="fas fa-undo me-2"></i>Reset Form
                                    </button>
                                    <button type="button" class="btn btn-outline-danger ms-2" data-bs-toggle="modal" data-bs-target="#cancelModal">
                                        <i class="fas fa-times me-2"></i>Cancel
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Sidebar Info -->
            <div class="col-lg-4">
                <!-- Account Information -->
                <div class="card mb-3">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Account Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-user-check"></i>
                            </div>
                            <div>
                                <small class="text-muted d-block">Account Status</small>
                                <strong>
                                    <span class="badge bg-success"><?php echo ucfirst($author['author_status'] ?? 'active'); ?></span>
                                </strong>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                            <div>
                                <small class="text-muted d-block">Member Since</small>
                                <strong><?php echo date('F d, Y', strtotime($author['created_at'])); ?></strong>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-sign-in-alt"></i>
                            </div>
                            <div>
                                <small class="text-muted d-block">Last Login</small>
                                <strong>
                                    <?php echo $author['last_login'] ? date('M d, Y h:i A', strtotime($author['last_login'])) : 'Never logged in'; ?>
                                </strong>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-history"></i>
                            </div>
                            <div>
                                <small class="text-muted d-block">Last Updated</small>
                                <strong>
                                    <?php echo $author['updated_at'] ? date('M d, Y', strtotime($author['updated_at'])) : 'Never updated'; ?>
                                </strong>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Profile Completion -->
                <div class="card mb-3">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-tasks me-2"></i>Profile Completion</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <small class="fw-semibold">Profile Strength</small>
                                <small><?php echo round($completion); ?>%</small>
                            </div>
                            <div class="progress-custom">
                                <div class="progress-bar-custom" style="width: <?php echo $completion; ?>%;"></div>
                            </div>
                        </div>
                        
                        <ul class="list-unstyled small">
                            <li class="mb-2">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                <span>Basic Information</span>
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check-circle <?php echo !empty($author['phone']) ? 'text-success' : 'text-secondary'; ?> me-2"></i>
                                <span>Contact Details</span>
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check-circle <?php echo !empty($author['author_bio']) ? 'text-success' : 'text-secondary'; ?> me-2"></i>
                                <span>Author Bio</span>
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check-circle <?php echo !empty($author['expertise']) ? 'text-success' : 'text-secondary'; ?> me-2"></i>
                                <span>Expertise Field</span>
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check-circle <?php echo $author['profile_picture'] != 'author_default.jpg' ? 'text-success' : 'text-secondary'; ?> me-2"></i>
                                <span>Profile Picture</span>
                            </li>
                        </ul>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="author_dashboard.php" class="quick-action-btn">
                                <i class="fas fa-tachometer-alt"></i>
                                <span>Dashboard Overview</span>
                            </a>
                            <a href="write_article.php" class="quick-action-btn">
                                <i class="fas fa-edit"></i>
                                <span>Write New Article</span>
                            </a>
                            <a href="my_articles.php" class="quick-action-btn">
                                <i class="fas fa-newspaper"></i>
                                <span>Manage Articles</span>
                            </a>
                            <a href="article_analytics.php" class="quick-action-btn">
                                <i class="fas fa-chart-line"></i>
                                <span>View Analytics</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Cancel Modal -->
    <div class="modal fade" id="cancelModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Discard Changes?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to discard all changes? Any unsaved changes will be lost.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Continue Editing</button>
                    <a href="author_profile.php" class="btn btn-danger">Discard Changes</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // DOM Elements
        const form = document.getElementById('profileForm');
        const loadingSpinner = document.getElementById('loadingSpinner');
        const submitBtn = document.getElementById('submitBtn');
        
        // Show loading spinner
        function showLoading() {
            loadingSpinner.style.display = 'flex';
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
        }
        
        // Hide loading spinner
        function hideLoading() {
            loadingSpinner.style.display = 'none';
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-save me-2"></i>Save All Changes';
        }
        
        // Character counter for text inputs
        function setupCharacterCounters() {
            const nameInput = document.getElementById('name');
            const bioInput = document.getElementById('author_bio');
            const nameCounter = document.getElementById('nameCounter');
            const bioCounter = document.getElementById('bioCounter');
            
            function updateCounter(input, counter, maxLength) {
                const length = input.value.length;
                counter.textContent = `${length}/${maxLength}`;
                
                if (length > maxLength * 0.9) {
                    counter.classList.add('near-limit');
                    counter.classList.remove('over-limit');
                } else if (length > maxLength) {
                    counter.classList.add('over-limit');
                    counter.classList.remove('near-limit');
                } else {
                    counter.classList.remove('near-limit', 'over-limit');
                }
            }
            
            nameInput.addEventListener('input', () => updateCounter(nameInput, nameCounter, 50));
            bioInput.addEventListener('input', () => updateCounter(bioInput, bioCounter, 1000));
            
            // Initialize counters
            updateCounter(nameInput, nameCounter, 50);
            updateCounter(bioInput, bioCounter, 1000);
        }
        
        // File upload validation and preview
        function setupFileUpload() {
            const fileInput = document.getElementById('profile-picture-input');
            const fileLabel = document.getElementById('fileInputLabel');
            const fileInfo = document.getElementById('fileInfo');
            const profileAvatar = document.querySelector('.profile-avatar');
            
            fileInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    // Check file size (max 2MB)
                    if (file.size > 2 * 1024 * 1024) {
                        showError('File size must be less than 2MB');
                        this.value = '';
                        updateFileUI(null);
                        return;
                    }
                    
                    // Check file type
                    const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                    if (!allowedTypes.includes(file.type)) {
                        showError('Only JPG, PNG, GIF, and WebP images are allowed');
                        this.value = '';
                        updateFileUI(null);
                        return;
                    }
                    
                    // Check image dimensions
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const img = new Image();
                        img.onload = function() {
                            if (this.width > 2000 || this.height > 2000) {
                                showError('Image dimensions should not exceed 2000x2000 pixels');
                                fileInput.value = '';
                                updateFileUI(null);
                            } else if (this.width < 100 || this.height < 100) {
                                showError('Image dimensions should be at least 100x100 pixels');
                                fileInput.value = '';
                                updateFileUI(null);
                            } else {
                                // Valid image
                                profileAvatar.src = e.target.result;
                                updateFileUI(file);
                            }
                        };
                        img.src = e.target.result;
                    };
                    reader.readAsDataURL(file);
                } else {
                    updateFileUI(null);
                }
            });
            
            function updateFileUI(file) {
                if (file) {
                    fileLabel.classList.remove('has-error');
                    fileLabel.classList.add('has-success');
                    fileInfo.innerHTML = `
                        <div class="text-success">
                            <i class="fas fa-check-circle me-1"></i>
                            ${file.name} (${formatBytes(file.size)})
                        </div>
                    `;
                } else {
                    fileLabel.classList.remove('has-error', 'has-success');
                    fileInfo.innerHTML = '';
                }
            }
            
            function showError(message) {
                fileLabel.classList.add('has-error');
                fileInfo.innerHTML = `
                    <div class="text-danger">
                        <i class="fas fa-exclamation-circle me-1"></i>
                        ${message}
                    </div>
                `;
            }
            
            function formatBytes(bytes, decimals = 2) {
                if (bytes === 0) return '0 Bytes';
                const k = 1024;
                const dm = decimals < 0 ? 0 : decimals;
                const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                const i = Math.floor(Math.log(bytes) / Math.log(k));
                return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
            }
        }
        
        // Phone number formatting
        function setupPhoneFormatting() {
            const phoneInput = document.getElementById('phone');
            
            phoneInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                
                // Format: +91 98765 43210
                if (value.length > 0) {
                    if (value.startsWith('91') && value.length > 2) {
                        value = '+91 ' + value.substring(2);
                    } else if (!value.startsWith('+')) {
                        value = value;
                    }
                    
                    // Add spacing after 5 digits
                    if (value.length > 5) {
                        value = value.substring(0, 5) + ' ' + value.substring(5);
                    }
                    if (value.length > 10) {
                        value = value.substring(0, 10) + ' ' + value.substring(10);
                    }
                }
                
                e.target.value = value;
                validatePhone(value);
            });
            
            function validatePhone(phone) {
                const cleanPhone = phone.replace(/\D/g, '');
                const phoneError = document.getElementById('phoneError');
                
                if (cleanPhone.length === 0) {
                    phoneInput.classList.remove('is-invalid', 'is-valid');
                    return true;
                }
                
                if (cleanPhone.length < 10 || cleanPhone.length > 15) {
                    phoneInput.classList.add('is-invalid');
                    phoneInput.classList.remove('is-valid');
                    phoneError.textContent = 'Phone number must be 10-15 digits';
                    return false;
                }
                
                if (!/^[0-9]{10,15}$/.test(cleanPhone)) {
                    phoneInput.classList.add('is-invalid');
                    phoneInput.classList.remove('is-valid');
                    phoneError.textContent = 'Invalid phone number format';
                    return false;
                }
                
                phoneInput.classList.remove('is-invalid');
                phoneInput.classList.add('is-valid');
                return true;
            }
        }
        
        // Password validation and strength meter
        function setupPasswordValidation() {
            const newPassword = document.getElementById('new-password');
            const confirmPassword = document.getElementById('confirm-password');
            const strengthBar = document.getElementById('passwordStrength');
            const passwordMatch = document.getElementById('passwordMatch');
            
            newPassword.addEventListener('input', function() {
                const password = this.value;
                const strength = calculatePasswordStrength(password);
                
                // Update strength bar
                strengthBar.className = 'password-strength-bar';
                strengthBar.classList.add(`strength-${strength.score}`);
                
                // Validate password
                validatePassword(password);
                checkPasswordMatch();
            });
            
            confirmPassword.addEventListener('input', checkPasswordMatch);
            
            function calculatePasswordStrength(password) {
                let score = 0;
                const feedback = [];
                
                if (password.length >= 8) score++;
                if (/[a-z]/.test(password)) score++;
                if (/[A-Z]/.test(password)) score++;
                if (/[0-9]/.test(password)) score++;
                if (/[^A-Za-z0-9]/.test(password)) score++;
                
                return { score, feedback };
            }
            
            function validatePassword(password) {
                const newPasswordError = document.getElementById('newPasswordError');
                
                if (password.length === 0) {
                    newPassword.classList.remove('is-invalid', 'is-valid');
                    return true;
                }
                
                const errors = [];
                if (password.length < 8) errors.push('At least 8 characters');
                if (!/[a-z]/.test(password)) errors.push('One lowercase letter');
                if (!/[A-Z]/.test(password)) errors.push('One uppercase letter');
                if (!/[0-9]/.test(password)) errors.push('One number');
                if (!/[^A-Za-z0-9]/.test(password)) errors.push('One special character');
                
                if (errors.length > 0) {
                    newPassword.classList.add('is-invalid');
                    newPassword.classList.remove('is-valid');
                    newPasswordError.textContent = errors.join(', ');
                    return false;
                }
                
                newPassword.classList.remove('is-invalid');
                newPassword.classList.add('is-valid');
                return true;
            }
            
            function checkPasswordMatch() {
                const newPass = newPassword.value;
                const confirmPass = confirmPassword.value;
                
                if (confirmPass.length === 0) {
                    confirmPassword.classList.remove('is-invalid', 'is-valid');
                    passwordMatch.innerHTML = '';
                    return;
                }
                
                if (newPass === confirmPass) {
                    confirmPassword.classList.remove('is-invalid');
                    confirmPassword.classList.add('is-valid');
                    passwordMatch.innerHTML = '<small class="text-success"><i class="fas fa-check-circle me-1"></i>Passwords match</small>';
                } else {
                    confirmPassword.classList.add('is-invalid');
                    confirmPassword.classList.remove('is-valid');
                    passwordMatch.innerHTML = '<small class="text-danger"><i class="fas fa-times-circle me-1"></i>Passwords do not match</small>';
                }
            }
        }
        
        // Toggle password visibility
        function togglePassword(inputId, button) {
            const input = document.getElementById(inputId);
            const icon = button.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        // Form validation
        function validateForm() {
            let isValid = true;
            
            // Validate name
            const nameInput = document.getElementById('name');
            if (nameInput.value.trim().length < 2 || nameInput.value.trim().length > 50) {
                nameInput.classList.add('is-invalid');
                isValid = false;
            } else {
                nameInput.classList.remove('is-invalid');
            }
            
            // Validate bio
            const bioInput = document.getElementById('author_bio');
            if (bioInput.value.trim().length < 50 || bioInput.value.trim().length > 1000) {
                bioInput.classList.add('is-invalid');
                isValid = false;
            } else {
                bioInput.classList.remove('is-invalid');
            }
            
            // Validate expertise
            const expertiseInput = document.getElementById('expertise');
            if (!expertiseInput.value) {
                expertiseInput.classList.add('is-invalid');
                isValid = false;
            } else {
                expertiseInput.classList.remove('is-invalid');
            }
            
            // Validate phone if provided
            const phoneInput = document.getElementById('phone');
            if (phoneInput.value.trim()) {
                const cleanPhone = phoneInput.value.replace(/\D/g, '');
                if (cleanPhone.length < 10 || cleanPhone.length > 15) {
                    phoneInput.classList.add('is-invalid');
                    isValid = false;
                }
            }
            
            // Validate password fields
            const currentPass = document.querySelector('input[name="current_password"]');
            const newPass = document.getElementById('new-password');
            const confirmPass = document.getElementById('confirm-password');
            
            if (currentPass.value || newPass.value || confirmPass.value) {
                // All password fields must be filled
                if (!currentPass.value) {
                    currentPass.classList.add('is-invalid');
                    isValid = false;
                }
                if (!newPass.value) {
                    newPass.classList.add('is-invalid');
                    isValid = false;
                }
                if (!confirmPass.value) {
                    confirmPass.classList.add('is-invalid');
                    isValid = false;
                }
                
                // If all filled, validate strength and match
                if (currentPass.value && newPass.value && confirmPass.value) {
                    if (!validatePassword(newPass.value)) {
                        isValid = false;
                    }
                    if (newPass.value !== confirmPass.value) {
                        confirmPass.classList.add('is-invalid');
                        isValid = false;
                    }
                }
            }
            
            return isValid;
        }
        
        // Form submission
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (validateForm()) {
                showLoading();
                
                // Create FormData object
                const formData = new FormData(this);
                
                // Submit via AJAX for better UX
                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.text())
                .then(html => {
                    // Reload page to show results
                    window.location.reload();
                })
                .catch(error => {
                    console.error('Error:', error);
                    hideLoading();
                    alert('An error occurred. Please try again.');
                });
            } else {
                // Scroll to first error
                const firstError = document.querySelector('.is-invalid');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstError.focus();
                }
            }
        });
        
        // Reset form
        document.getElementById('resetBtn').addEventListener('click', function() {
            if (confirm('Are you sure you want to reset all fields? This cannot be undone.')) {
                form.reset();
                
                // Reset validation states
                document.querySelectorAll('.is-invalid, .is-valid').forEach(el => {
                    el.classList.remove('is-invalid', 'is-valid');
                });
                
                // Reset file upload
                document.getElementById('fileInfo').innerHTML = '';
                document.getElementById('fileInputLabel').classList.remove('has-error', 'has-success');
                
                // Reset password match
                document.getElementById('passwordMatch').innerHTML = '';
                document.getElementById('passwordStrength').className = 'password-strength-bar';
                
                // Reset counters
                setupCharacterCounters();
            }
        });
        
        // Initialize everything when page loads
        document.addEventListener('DOMContentLoaded', function() {
            setupCharacterCounters();
            setupFileUpload();
            setupPhoneFormatting();
            setupPasswordValidation();
            
            // Auto-hide alerts after 5 seconds
            setTimeout(() => {
                document.querySelectorAll('.alert').forEach(alert => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                });
            }, 5000);
        });
        
        // Prevent accidental navigation
        window.addEventListener('beforeunload', function(e) {
            if (formHasChanges()) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
        
        function formHasChanges() {
            const initialData = new FormData(form);
            const currentData = new FormData(form);
            
            // Compare form data (simplified check)
            for (let [key, value] of initialData.entries()) {
                if (currentData.get(key) !== value) {
                    return true;
                }
            }
            return false;
        }
    </script>
</body>
</html>