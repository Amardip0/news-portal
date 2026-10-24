<?php
session_start();
require '../admin/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = trim($_POST['phone']);
    $author_bio = trim($_POST['author_bio']);
    $expertise = trim($_POST['expertise']);
    
    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = "All fields are required!";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format!";
    } else {
        // Check if email exists in authors table
        $check_email = $conn->prepare("SELECT id FROM authors WHERE email = ?");
        $check_email->bind_param("s", $email);
        $check_email->execute();
        $check_email->store_result();
        
        if ($check_email->num_rows > 0) {
            $error = "Email already registered as author!";
        } else {
            // Check if email exists in users table
            $check_user_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $check_user_email->bind_param("s", $email);
            $check_user_email->execute();
            $check_user_email->store_result();
            
            if ($check_user_email->num_rows > 0) {
                $error = "Email already registered as user! Please use a different email.";
            } else {
                // Start transaction
                $conn->begin_transaction();
                
                try {
                    // 1. First register as user
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    $user_stmt = $conn->prepare("
                        INSERT INTO users (name, email, password, phone, role) 
                        VALUES (?, ?, ?, ?, 'author')
                    ");
                    $user_stmt->bind_param("ssss", $name, $email, $hashed_password, $phone);
                    
                    if (!$user_stmt->execute()) {
                        throw new Exception("User registration failed: " . $user_stmt->error);
                    }
                    
                    $user_id = $conn->insert_id;
                    
                    // 2. Insert into authors table
                    $author_stmt = $conn->prepare("
                        INSERT INTO authors (user_id, name, email, password, author_bio, expertise, phone, author_status) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
                    ");
                    $author_stmt->bind_param("issssss", $user_id, $name, $email, $hashed_password, $author_bio, $expertise, $phone);
                    
                    if (!$author_stmt->execute()) {
                        throw new Exception("Author registration failed: " . $author_stmt->error);
                    }
                    
                    // 3. Update user's author_status
                    $update_user = $conn->prepare("
                        UPDATE users 
                        SET author_status = 'pending', 
                            author_bio = ?, 
                            author_profile = ? 
                        WHERE id = ?
                    ");
                    $author_profile = "Expert in " . $expertise;
                    $update_user->bind_param("ssi", $author_bio, $author_profile, $user_id);
                    $update_user->execute();
                    
                    // Commit transaction
                    $conn->commit();
                    
                    // Send notification to admin
                    $admin_notify = $conn->prepare("
                        INSERT INTO admin_notifications (title, message, type, ref_id, ref_table) 
                        VALUES ('New Author Application', ?, 'author_application', ?, 'authors')
                    ");
                    $message = "New author application from: " . $name . " (" . $email . ") - Expertise: " . $expertise;
                    $admin_notify->bind_param("si", $message, $user_id);
                    $admin_notify->execute();
                    
                    $success = "Application submitted successfully! We'll review it and notify you.";
                    
                } catch (Exception $e) {
                    $conn->rollback();
                    $error = "Registration failed: " . $e->getMessage();
                    // For debugging
                    // $error = "Registration failed. Please try again. Error: " . $e->getMessage();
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
    <title>Become an Author - News Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            padding: 20px 0;
        }
        .register-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .register-header {
            background: linear-gradient(135deg, #27AE60 0%, #219653 100%);
            color: white;
            padding: 2.5rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .register-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }
        .register-header h1 {
            font-weight: 800;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
        }
        .register-header p {
            opacity: 0.9;
            font-size: 1.1rem;
            position: relative;
            z-index: 1;
        }
        .register-body {
            padding: 2.5rem;
        }
        .form-label {
            font-weight: 600;
            color: #2C3E50;
            margin-bottom: 0.5rem;
        }
        .form-control, .form-select {
            padding: 0.75rem 1rem;
            border: 2px solid #E2E8F0;
            border-radius: 10px;
            transition: all 0.3s;
        }
        .form-control:focus, .form-select:focus {
            border-color: #27AE60;
            box-shadow: 0 0 0 3px rgba(39, 174, 96, 0.2);
        }
        .btn-author {
            background: linear-gradient(135deg, #27AE60 0%, #219653 100%);
            border: none;
            padding: 1rem;
            font-weight: 600;
            font-size: 1.1rem;
            width: 100%;
            border-radius: 10px;
            transition: all 0.3s;
        }
        .btn-author:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(39, 174, 96, 0.3);
        }
        .benefits-box {
            background: #f1f8e9;
            border-left: 4px solid #27AE60;
            padding: 1.5rem;
            border-radius: 10px;
            margin-top: 2rem;
        }
        .benefits-box h5 {
            color: #219653;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        .benefits-box ul {
            margin: 0;
            padding-left: 1.2rem;
        }
        .benefits-box li {
            margin-bottom: 0.5rem;
            color: #2C3E50;
        }
        .login-link {
            text-align: center;
            margin-top: 1.5rem;
            color: #64748b;
        }
        .login-link a {
            color: #27AE60;
            font-weight: 600;
            text-decoration: none;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
        .error-box {
            border-left: 4px solid #e74c3c;
            background: rgba(231, 76, 60, 0.1);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        .success-box {
            border-left: 4px solid #27AE60;
            background: rgba(39, 174, 96, 0.1);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 2rem;
            gap: 1rem;
        }
        .step {
            width: 30px;
            height: 30px;
            background: #e2e8f0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: #64748b;
        }
        .step.active {
            background: #27AE60;
            color: white;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <h1><i class="fas fa-pen-nib me-2"></i>Become an Author</h1>
            <p>Share your knowledge and expertise with thousands of readers</p>
        </div>
        
        <div class="register-body">
            <div class="step-indicator">
                <div class="step active">1</div>
                <div class="step">2</div>
                <div class="step">3</div>
            </div>
            
            <?php if($error): ?>
                <div class="error-box">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="success-box">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
                
                <div class="text-center mt-4">
                    <a href="login.php" class="btn btn-primary">Go to Login</a>
                </div>
                
            <?php else: ?>
            
            <form method="POST" action="" id="authorForm">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Full Name *</label>
                        <input type="text" class="form-control" name="name" required 
                               value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>"
                               placeholder="Enter your full name">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email Address *</label>
                        <input type="email" class="form-control" name="email" required 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                               placeholder="Enter your email">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Password *</label>
                        <input type="password" class="form-control" name="password" required minlength="6"
                               placeholder="At least 6 characters">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Confirm Password *</label>
                        <input type="password" class="form-control" name="confirm_password" required
                               placeholder="Confirm your password">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" name="phone" 
                               value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                               placeholder="Optional">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Expertise/Field *</label>
                        <select class="form-select" name="expertise" required>
                            <option value="">Select your expertise</option>
                            <option value="Technology" <?php echo (isset($_POST['expertise']) && $_POST['expertise'] == 'Technology') ? 'selected' : ''; ?>>Technology</option>
                            <option value="Politics" <?php echo (isset($_POST['expertise']) && $_POST['expertise'] == 'Politics') ? 'selected' : ''; ?>>Politics</option>
                            <option value="Sports" <?php echo (isset($_POST['expertise']) && $_POST['expertise'] == 'Sports') ? 'selected' : ''; ?>>Sports</option>
                            <option value="Entertainment" <?php echo (isset($_POST['expertise']) && $_POST['expertise'] == 'Entertainment') ? 'selected' : ''; ?>>Entertainment</option>
                            <option value="Business" <?php echo (isset($_POST['expertise']) && $_POST['expertise'] == 'Business') ? 'selected' : ''; ?>>Business</option>
                            <option value="Health" <?php echo (isset($_POST['expertise']) && $_POST['expertise'] == 'Health') ? 'selected' : ''; ?>>Health</option>
                            <option value="Education" <?php echo (isset($_POST['expertise']) && $_POST['expertise'] == 'Education') ? 'selected' : ''; ?>>Education</option>
                            <option value="Other" <?php echo (isset($_POST['expertise']) && $_POST['expertise'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="col-12 mb-4">
                        <label class="form-label">Author Bio *</label>
                        <textarea class="form-control" name="author_bio" rows="4" required 
                                  placeholder="Tell us about yourself, your writing experience, and why you want to become an author..."><?php echo isset($_POST['author_bio']) ? htmlspecialchars($_POST['author_bio']) : ''; ?></textarea>
                    </div>
                    
                    <div class="col-12 mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the <a href="terms.php" target="_blank">Terms & Conditions</a> and 
                                <a href="privacy.php" target="_blank">Privacy Policy</a>
                            </label>
                        </div>
                    </div>
                    
                    <div class="col-12">
                        <button type="submit" class="btn btn-author text-white">
                            <i class="fas fa-paper-plane me-2"></i>Submit Application
                        </button>
                    </div>
                </div>
            </form>
            
            <div class="login-link">
                Already have an account? <a href="author_login.php">Login here</a>
            </div>
            
            <?php endif; ?>
            
            <div class="benefits-box">
                <h5><i class="fas fa-star me-2"></i>Why Become an Author?</h5>
                <ul>
                    <li>Get 
approved
 on a professional platform</li>
                    <li>Reach thousands of engaged readers</li>
                    <li>Build your personal brand as an expert</li>
                    <li>Monetization opportunities available</li>
                    <li>Detailed analytics on your articles</li>
                    <li>Professional author profile page</li>
                </ul>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Font Awesome -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    
    <script>
        // Form validation
        document.getElementById('authorForm').addEventListener('submit', function(e) {
            const password = document.querySelector('input[name="password"]').value;
            const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
            const terms = document.getElementById('terms').checked;
            
            if (!terms) {
                e.preventDefault();
                alert('Please agree to the Terms & Conditions');
                return false;
            }
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
                return false;
            }
        });
        
        // Show password strength
        document.querySelector('input[name="password"]').addEventListener('input', function(e) {
            const password = e.target.value;
            const strength = document.getElementById('password-strength');
            
            if (!strength) {
                const parent = e.target.parentElement;
                const div = document.createElement('div');
                div.id = 'password-strength';
                div.className = 'mt-1 small';
                parent.appendChild(div);
            }
            
            let strengthText = '';
            let strengthClass = '';
            
            if (password.length === 0) {
                strengthText = '';
            } else if (password.length < 6) {
                strengthText = 'Weak (min 6 characters)';
                strengthClass = 'text-danger';
            } else if (password.length < 8) {
                strengthText = 'Medium';
                strengthClass = 'text-warning';
            } else {
                strengthText = 'Strong';
                strengthClass = 'text-success';
            }
            
            document.getElementById('password-strength').innerHTML = strengthText;
            document.getElementById('password-strength').className = 'mt-1 small ' + strengthClass;
        });
    </script>
</body>
</html>