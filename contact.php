<?php
// contact.php - News Portal Contact Page
require_once __DIR__ . '/config/database.php';
session_start();
require_once __DIR__ . '/config/mail.php';

// Set page variables
$page_title = "Contact Us - News Portal";
$current_page = "contact";

// Handle form submission
$form_success = false;
$form_error = "";
$name = $email = $subject = $message = $phone = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verify_csrf()) {
        $form_error = "Security check failed. Please refresh and try again.";
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        $errors = [];
        if (empty($name)) {
            $errors[] = "Name is required";
        }
        if (empty($email)) {
            $errors[] = "Email is required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address";
        }
        if (empty($subject)) {
            $errors[] = "Subject is required";
        }
        if (empty($message)) {
            $errors[] = "Message is required";
        } elseif (strlen($message) < 10) {
            $errors[] = "Message should be at least 10 characters";
        }

        if (empty($errors)) {
            if (table_exists($conn, 'contact_messages')) {
                $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, phone, subject, category, message, source) VALUES (?, ?, ?, ?, 'general', ?, 'public')");
                $stmt->bind_param("sssss", $name, $email, $phone, $subject, $message);
                $stmt->execute();
                $stmt->close();
            }

            $cfg = get_mailer_config();
            if (!empty($cfg['admin_notify_email']) && filter_var($cfg['admin_notify_email'], FILTER_VALIDATE_EMAIL)) {
                $adminBody = "<h3>New Public Contact Inquiry</h3>"
                    . "<p><strong>Name:</strong> " . e($name) . "<br>"
                    . "<strong>Email:</strong> " . e($email) . "<br>"
                    . "<strong>Phone:</strong> " . e($phone ?: 'N/A') . "<br>"
                    . "<strong>Subject:</strong> " . e($subject) . "</p>"
                    . "<p>" . nl2br(e($message)) . "</p>";
                send_app_email($cfg['admin_notify_email'], 'NewsHub Support', 'Contact Inquiry: ' . $subject, $adminBody, $email, $name);
            }

            $ackBody = "<p>Hello " . e($name) . ",</p>"
                . "<p>Thank you for contacting <strong>NewsHub</strong>. We have received your message regarding <em>" . e($subject) . "</em> and our team will reply soon.</p>";
            send_app_email($email, $name, 'We Received Your Message - NewsHub', $ackBody);

            $form_success = true;
            $name = $email = $subject = $message = $phone = "";
        } else {
            $form_error = implode("<br>", array_map('e', $errors));
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <?= nh_render_seo_meta([
        'title'       => 'Contact NewsHub India — Digital Editorial Desk',
        'description' => 'Reach the NewsHub India editorial desk for story tips, corrections, reader feedback, and newsroom inquiries.',
        'url'         => nh_seo_url('contact.php'),
    ]) ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Forest Green Theme CSS */
        :root {
            --dark-green: #134E5E;
            --light-green: #71B280;
            --light-bg: #F0F7F1;
            --white: #ffffff;
            --text-dark: #134E5E;
            --text-light: #5a7d6b;
            --gradient-bg: linear-gradient(135deg, #134E5E, #71B280);
            --shadow: 0 4px 12px rgba(19, 78, 94, 0.1);
            --success-color: #4CAF50;
            --error-color: #f44336;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--light-bg);
            color: var(--text-dark);
            line-height: 1.6;
        }

        /* Header Styles */
        .header {
            background: var(--gradient-bg);
            color: white;
            padding: 1.5rem 0;
            box-shadow: var(--shadow);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.8rem;
            font-weight: 700;
            text-decoration: none;
            color: white;
        }

        .logo i {
            font-size: 2rem;
        }

        .nav-menu {
            display: flex;
            gap: 2rem;
            list-style: none;
        }

        .nav-menu a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            padding: 8px 15px;
            border-radius: 4px;
            transition: all 0.3s ease;
        }

        .nav-menu a:hover {
            background-color: rgba(255, 255, 255, 0.2);
        }

        .nav-menu a.active {
            background-color: rgba(255, 255, 255, 0.3);
            font-weight: 600;
        }

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
        }

        /* Main Content */
        .contact-container {
            max-width: 1200px;
            margin: 3rem auto;
            padding: 0 20px;
        }

        .contact-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .contact-header h1 {
            font-size: 2.8rem;
            margin-bottom: 1rem;
            background: var(--gradient-bg);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .contact-header p {
            color: var(--text-light);
            font-size: 1.1rem;
            max-width: 700px;
            margin: 0 auto;
        }

        /* Contact Content Layout */
        .contact-content {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 3rem;
            margin-bottom: 4rem;
        }

        /* Contact Info Sidebar */
        .contact-info {
            background: var(--white);
            border-radius: 12px;
            padding: 2rem;
            box-shadow: var(--shadow);
            height: fit-content;
        }

        .contact-info h2 {
            color: var(--dark-green);
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--light-green);
        }

        .contact-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid rgba(113, 178, 128, 0.2);
        }

        .contact-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .contact-icon {
            width: 50px;
            height: 50px;
            background: var(--light-bg);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--dark-green);
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .contact-details h3 {
            color: var(--dark-green);
            margin-bottom: 0.3rem;
            font-size: 1.1rem;
        }

        .contact-details p {
            color: var(--text-light);
            line-height: 1.5;
        }

        .contact-details a {
            color: var(--light-green);
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .contact-details a:hover {
            color: var(--dark-green);
            text-decoration: underline;
        }

        .business-hours {
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid rgba(113, 178, 128, 0.2);
        }

        .business-hours h3 {
            color: var(--dark-green);
            margin-bottom: 1rem;
        }

        .hours-list li {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            color: var(--text-light);
        }

        /* Contact Form */
        .contact-form-container {
            background: var(--white);
            border-radius: 12px;
            padding: 2.5rem;
            box-shadow: var(--shadow);
        }

        .contact-form-container h2 {
            color: var(--dark-green);
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--light-green);
        }

        .form-description {
            color: var(--text-light);
            margin-bottom: 2rem;
        }

        /* Form Messages */
        .form-message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-message.success {
            background-color: rgba(76, 175, 80, 0.1);
            border-left: 4px solid var(--success-color);
            color: var(--success-color);
        }

        .form-message.error {
            background-color: rgba(244, 67, 54, 0.1);
            border-left: 4px solid var(--error-color);
            color: var(--error-color);
        }

        /* Form Styles */
        .contact-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            margin-bottom: 0.5rem;
            color: var(--dark-green);
            font-weight: 500;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            padding: 0.8rem 1rem;
            border: 1px solid rgba(19, 78, 94, 0.2);
            border-radius: 6px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background-color: var(--light-bg);
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--light-green);
            box-shadow: 0 0 0 3px rgba(113, 178, 128, 0.2);
        }

        .form-group textarea {
            min-height: 150px;
            resize: vertical;
        }

        .required {
            color: var(--error-color);
        }

        .submit-btn {
            grid-column: 1 / -1;
            background: var(--gradient-bg);
            color: white;
            border: none;
            padding: 1rem 2rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(19, 78, 94, 0.3);
        }

        .submit-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* Map Section */
        .map-section {
            margin: 3rem 0;
        }

        .map-section h2 {
            text-align: center;
            color: var(--dark-green);
            margin-bottom: 2rem;
            font-size: 2rem;
        }

        .map-container {
            background: var(--white);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
        }

        .map-wrapper {
            height: 400px;
            border-radius: 8px;
            overflow: hidden;
            background: var(--light-bg);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-light);
        }

        /* FAQ Section */
        .faq-section {
            margin-top: 4rem;
        }

        .faq-section h2 {
            text-align: center;
            color: var(--dark-green);
            margin-bottom: 2rem;
            font-size: 2rem;
        }

        .faq-container {
            background: var(--white);
            border-radius: 12px;
            padding: 2rem;
            box-shadow: var(--shadow);
        }

        .faq-item {
            margin-bottom: 1rem;
            border: 1px solid rgba(113, 178, 128, 0.2);
            border-radius: 8px;
            overflow: hidden;
        }

        .faq-question {
            padding: 1.2rem;
            background-color: var(--light-bg);
            color: var(--dark-green);
            font-weight: 600;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: background-color 0.3s ease;
        }

        .faq-question:hover {
            background-color: rgba(113, 178, 128, 0.1);
        }

        .faq-question.active {
            background-color: rgba(113, 178, 128, 0.2);
        }

        .faq-question i {
            transition: transform 0.3s ease;
        }

        .faq-question.active i {
            transform: rotate(180deg);
        }

        .faq-answer {
            padding: 0;
            max-height: 0;
            overflow: hidden;
            transition: all 0.3s ease;
            color: var(--text-light);
        }

        .faq-answer.active {
            padding: 1.2rem;
            max-height: 500px;
        }

        /* Footer */
        .footer {
            background-color: var(--dark-green);
            color: white;
            padding: 3rem 0 1.5rem;
            margin-top: 4rem;
        }

        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .footer-section h3 {
            font-size: 1.3rem;
            margin-bottom: 1.5rem;
            color: #a3d9b1;
        }

        .footer-section p, .footer-section a {
            color: #c5e8ce;
            margin-bottom: 0.8rem;
            display: block;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .footer-section a:hover {
            color: white;
        }

        .social-icons {
            display: flex;
            gap: 15px;
            margin-top: 1rem;
        }

        .social-icons a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            color: white;
            font-size: 1.2rem;
            transition: all 0.3s ease;
        }

        .social-icons a:hover {
            background-color: var(--light-green);
            transform: translateY(-3px);
        }

        .footer-bottom {
            text-align: center;
            padding-top: 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: #a3d9b1;
            font-size: 0.9rem;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .contact-content {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .contact-form {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .header-container {
                flex-wrap: wrap;
            }
            
            .nav-menu {
                display: none;
                width: 100%;
                flex-direction: column;
                margin-top: 1.5rem;
                gap: 0;
            }
            
            .nav-menu.active {
                display: flex;
            }
            
            .nav-menu li {
                width: 100%;
            }
            
            .nav-menu a {
                display: block;
                padding: 12px 0;
                border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            }
            
            .mobile-menu-btn {
                display: block;
            }
            
            .contact-header h1 {
                font-size: 2.2rem;
            }
            
            .contact-form-container,
            .contact-info {
                padding: 1.5rem;
            }
            
            .map-wrapper {
                height: 300px;
            }
        }

        @media (max-width: 480px) {
            .contact-header h1 {
                font-size: 1.8rem;
            }
            
            .contact-container {
                margin: 2rem auto;
            }
            
            .footer {
                padding: 2rem 0 1rem;
            }
            
            .map-wrapper {
                height: 250px;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>

    <!-- Main Content -->
    <main class="contact-container">
        <div class="contact-header">
            <h1>Get in Touch</h1>
            <p>Have questions, feedback, or news tips? We'd love to hear from you. Reach out to us using any of the methods below.</p>
        </div>
        
        <!-- Success/Error Messages -->
        <?php if ($form_success): ?>
            <div class="form-message success">
                <i class="fas fa-check-circle"></i>
                <div>
                    <strong>Thank you for your message!</strong>
                    <p>We have received your inquiry and will get back to you within 24-48 hours.</p>
                </div>
            </div>
        <?php elseif ($form_error): ?>
            <div class="form-message error">
                <i class="fas fa-exclamation-circle"></i>
                <div>
                    <strong>Please correct the following errors:</strong>
                    <p><?php echo $form_error; ?></p>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="contact-content">
            <!-- Contact Information -->
            <div class="contact-info">
                <h2>Contact Information</h2>
                
                <div class="contact-item">
                    <div class="contact-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div class="contact-details">
                        <h3>Our Office</h3>
                        <p>Express Media Towers, Bandra Kurla Complex (BKC)<br>Mumbai, Maharashtra 400051<br>India</p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-icon">
                        <i class="fas fa-phone"></i>
                    </div>
                    <div class="contact-details">
                        <h3>Phone Numbers</h3>
                        <p>General Desk: <a href="tel:+912248901200">+91 22 4890 1200</a><br>
                        Editorial Desk: <a href="tel:+912248901201">+91 22 4890 1201</a><br>
                        Reader Helpline: <a href="tel:+919820451200">+91 98204 51200</a></p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="contact-details">
                        <h3>Email Addresses</h3>
                        <p>General: <a href="mailto:contact@amardip.me">contact@amardip.me</a><br>
                        Editorial: <a href="mailto:editorial@amardip.me">editorial@amardip.me</a><br>
                        Advertising: <a href="mailto:ads@amardip.me">ads@amardip.me</a><br>
                        Support: <a href="mailto:support@amardip.me">support@amardip.me</a></p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <div class="contact-details">
                        <h3>Customer Support</h3>
                        <p>Our India newsroom support team is available Monday to Saturday, 9:00 AM to 7:00 PM IST.<br>
                        For urgent matters outside these hours, please email us.</p>
                    </div>
                </div>
                
                <div class="business-hours">
                    <h3>Business Hours (IST)</h3>
                    <ul class="hours-list">
                        <li><span>Monday - Friday</span> <span>9:00 AM - 7:00 PM IST</span></li>
                        <li><span>Saturday</span> <span>10:00 AM - 5:00 PM IST</span></li>
                        <li><span>Sunday</span> <span>Closed</span></li>
                    </ul>
                </div>
            </div>
            
            <!-- Contact Form -->
            <div class="contact-form-container">
                <h2>Send Us a Message</h2>
                <p class="form-description">Fill out the form below and we'll respond as soon as possible. Fields marked with <span class="required">*</span> are required.</p>
                
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="contact-form" id="contactForm">
    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="name">Full Name <span class="required">*</span></label>
                        <input type="text" id="name" name="name" value="<?php echo e($name); ?>" required placeholder="Enter your full name">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address <span class="required">*</span></label>
                        <input type="email" id="email" name="email" value="<?php echo e($email); ?>" required placeholder="Enter your email address">
                    </div>
                    <!--
                    <div class="form-group">
                        <label for="phone">Phone Number (Optional)</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo $phone; ?>" placeholder="Enter your phone number">
                    </div>-->
                    
                    <div class="form-group">
                        <label for="subject">Subject <span class="required">*</span></label>
                        <select id="subject" name="subject" required>
                            <option value="" disabled selected>Select a subject</option>
                            <option value="General Inquiry" <?php echo $subject == 'General Inquiry' ? 'selected' : ''; ?>>General Inquiry</option>
                            <option value="News Tip" <?php echo $subject == 'News Tip' ? 'selected' : ''; ?>>News Tip</option>
                            <option value="Advertisement" <?php echo $subject == 'Advertisement' ? 'selected' : ''; ?>>Advertisement</option>
                            <option value="Technical Support" <?php echo $subject == 'Technical Support' ? 'selected' : ''; ?>>Technical Support</option>
                            <option value="Feedback" <?php echo $subject == 'Feedback' ? 'selected' : ''; ?>>Feedback</option>
                            <option value="Other" <?php echo $subject == 'Other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="message">Your Message <span class="required">*</span></label>
                        <textarea id="message" name="message" required placeholder="Please provide details about your inquiry..."><?php echo e($message); ?></textarea>
                    </div>
                    
                    <button type="submit" class="submit-btn">
                        <i class="fas fa-paper-plane"></i> Send Message
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Map Section -->
        <div class="map-section">
            <h2>Find Our Office</h2>
            <div class="map-container">
                <div class="map-wrapper">
                    <!-- In real implementation, embed Google Maps here -->
                    <div style="text-align: center; padding: 2rem;">
                        <i class="fas fa-map-marked-alt" style="font-size: 3rem; margin-bottom: 1rem; color: var(--light-green);"></i>
                        <h3 style="color: var(--dark-green); margin-bottom: 1rem;">Our Location</h3>
                        <p>Express Media Towers, Bandra Kurla Complex (BKC), Mumbai, Maharashtra 400051, India</p>
                        <p style="margin-top: 1rem;">
                            <a href="https://maps.google.com/?q=Bandra+Kurla+Complex+Mumbai+400051" target="_blank" rel="noopener" style="color: var(--light-green); text-decoration: none;">
                                <i class="fas fa-directions"></i> Get Directions
                            </a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- FAQ Section -->
        <div class="faq-section">
            <h2>Frequently Asked Questions</h2>
            <div class="faq-container">
                <div class="faq-item">
                    <div class="faq-question">
                        <span>How long does it take to get a response?</span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>We strive to respond to all inquiries within 24-48 hours during business days. Urgent matters may receive a faster response.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <span>How do I submit a news tip or story idea?</span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>You can submit news tips through our contact form by selecting "News Tip" as the subject, or email us directly at tips@amardip.me. Please include as much detail as possible and any supporting documents.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <span>How can I advertise with News Hub?</span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>For advertising inquiries, please select "Advertisement" in the contact form or email ads@amardip.me. Our advertising team will provide you with our media kit, rates, and available opportunities.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <span>How do I report an error in an article?</span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>If you've found an error in one of our articles, please contact our editorial team at editorial@amardip.me with the article title, URL, and details about the correction needed. We appreciate your help in maintaining accuracy.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <span>Do you accept guest posts or contributions?</span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Yes, we accept guest contributions from qualified writers and subject matter experts. Please send your pitch, writing samples, and credentials to editorial@amardip.me. Please review our editorial guidelines before submitting.</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script>
        // FAQ Accordion
        document.querySelectorAll('.faq-question').forEach(question => {
            question.addEventListener('click', () => {
                const answer = question.nextElementSibling;
                const isActive = question.classList.contains('active');
                
                // Close all other FAQ items
                document.querySelectorAll('.faq-question').forEach(q => {
                    q.classList.remove('active');
                    q.nextElementSibling.classList.remove('active');
                });
                
                // If this wasn't active, open it
                if (!isActive) {
                    question.classList.add('active');
                    answer.classList.add('active');
                }
            });
        });
        
        // Form Validation
        const contactForm = document.getElementById('contactForm');
        if (contactForm) {
            contactForm.addEventListener('submit', function(e) {
                let valid = true;
                const requiredFields = contactForm.querySelectorAll('[required]');
                
                requiredFields.forEach(field => {
                    field.style.borderColor = '';
                    
                    if (!field.value.trim()) {
                        field.style.borderColor = 'var(--error-color)';
                        valid = false;
                    }
                    
                    if (field.type === 'email' && field.value.trim()) {
                        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                        if (!emailPattern.test(field.value.trim())) {
                            field.style.borderColor = 'var(--error-color)';
                            valid = false;
                        }
                    }
                });
                
                if (!valid) {
                    e.preventDefault();
                    alert('Please fill in all required fields correctly.');
                }
            });
        }
    </script>
</body>
</html>