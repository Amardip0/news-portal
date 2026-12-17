<?php
session_start();
require_once __DIR__ . '/../config/database.php';
enforce_author_portal_access(false, false);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms of Service | NewsHub Authors</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Forest Green Theme - Same as privacy.php */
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
        }

        .effective-date {
            display: inline-block;
            background: var(--forest-lightest);
            padding: 8px 20px;
            border-radius: 25px;
            margin-top: 15px;
            font-size: 14px;
            color: var(--forest-primary);
            border: 1px solid var(--forest-border);
        }

        /* Content Container */
        .content-container {
            background: var(--forest-white);
            border-radius: 20px;
            padding: 50px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin-bottom: 40px;
        }

        /* Terms Sections */
        .terms-section {
            margin-bottom: 40px;
            counter-increment: section;
        }

        .terms-section:last-child {
            margin-bottom: 0;
        }

        .section-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--forest-border);
        }

        .section-number {
            width: 40px;
            height: 40px;
            background: var(--forest-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: white;
            font-weight: 600;
            flex-shrink: 0;
        }

        .section-title {
            font-size: 24px;
            color: var(--forest-primary);
            font-weight: 600;
        }

        .section-content {
            font-size: 16px;
            color: var(--forest-text);
            line-height: 1.8;
        }

        .section-content p {
            margin-bottom: 20px;
        }

        .section-content ul, .section-content ol {
            margin-left: 30px;
            margin-bottom: 20px;
        }

        .section-content li {
            margin-bottom: 10px;
            position: relative;
        }

        /* Important Notes */
        .important-note {
            background: rgba(255, 193, 7, 0.1);
            border-left: 4px solid var(--warning);
            padding: 20px 25px;
            margin: 25px 0;
            border-radius: 0 10px 10px 0;
        }

        .important-note strong {
            color: #856404;
            display: block;
            margin-bottom: 10px;
            font-size: 18px;
        }

        /* Warning Box */
        .warning-box {
            background: rgba(220, 53, 69, 0.1);
            border-left: 4px solid var(--danger);
            padding: 20px 25px;
            margin: 25px 0;
            border-radius: 0 10px 10px 0;
        }

        .warning-box strong {
            color: #721c24;
            display: block;
            margin-bottom: 10px;
            font-size: 18px;
        }

        /* Definition List */
        .definition-list {
            margin: 25px 0;
        }

        .definition-term {
            font-weight: 600;
            color: var(--forest-primary);
            margin-bottom: 5px;
            font-size: 17px;
        }

        .definition-desc {
            margin-left: 20px;
            margin-bottom: 15px;
            color: var(--forest-text);
        }

        /* Table of Contents */
        .toc-container {
            background: var(--forest-lightest);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 40px;
            border: 1px solid var(--forest-border);
        }

        .toc-title {
            font-size: 22px;
            color: var(--forest-primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .toc-list {
            list-style: none;
            column-count: 2;
            column-gap: 40px;
        }

        @media (max-width: 768px) {
            .toc-list {
                column-count: 1;
            }
        }

        .toc-item {
            margin-bottom: 12px;
            break-inside: avoid;
        }

        .toc-link {
            color: var(--forest-text);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 15px;
            border-radius: 8px;
            transition: all 0.3s;
            background: var(--forest-white);
        }

        .toc-link:hover {
            background: var(--forest-light);
            color: white;
            transform: translateX(5px);
        }

        .toc-link i {
            font-size: 12px;
        }

        /* Acceptance Box */
        .acceptance-box {
            background: var(--forest-gradient);
            color: white;
            padding: 40px;
            border-radius: 15px;
            text-align: center;
            margin: 40px 0;
        }

        .acceptance-box h3 {
            font-size: 24px;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .acceptance-box p {
            font-size: 16px;
            opacity: 0.9;
            max-width: 800px;
            margin: 0 auto;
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

        /* Back to Top Button */
        .back-to-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 50px;
            height: 50px;
            background: var(--forest-gradient);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            text-decoration: none;
            box-shadow: 0 5px 15px rgba(19, 78, 94, 0.3);
            transition: all 0.3s;
            opacity: 0;
            visibility: hidden;
        }

        .back-to-top.visible {
            opacity: 1;
            visibility: visible;
        }

        .back-to-top:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(19, 78, 94, 0.4);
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

            .content-container {
                padding: 30px;
            }

            .section-header {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }

            .back-to-top {
                bottom: 20px;
                right: 20px;
                width: 45px;
                height: 45px;
                font-size: 18px;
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

            .section-title {
                font-size: 20px;
            }

            .acceptance-box {
                padding: 25px;
            }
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
                    <i class="fas fa-file-contract"></i>
                </div>
                <div class="logo-text">
                    <h1>NewsHub Authors</h1>
                    <p>Terms & Conditions</p>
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
                <a href="contact.php" class="nav-link">
                    <i class="fas fa-envelope"></i>
                    <span>Contact</span>
                </a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-icon">
                <i class="fas fa-file-contract"></i>
            </div>
            <h1>Terms of Service</h1>
            <p class="page-subtitle">
                Please read these Terms of Service carefully before using our author portal
            </p>
            <div class="effective-date">
                <i class="fas fa-calendar-alt"></i> Effective Date: <?php echo date('F d, Y'); ?>
            </div>
        </div>

        <!-- Table of Contents -->
        <div class="toc-container">
            <h3 class="toc-title">
                <i class="fas fa-list"></i> Table of Contents
            </h3>
            <ul class="toc-list">
                <li class="toc-item"><a href="#acceptance" class="toc-link"><i class="fas fa-check-circle"></i> 1. Acceptance of Terms</a></li>
                <li class="toc-item"><a href="#definitions" class="toc-link"><i class="fas fa-book"></i> 2. Definitions</a></li>
                <li class="toc-item"><a href="#account" class="toc-link"><i class="fas fa-user"></i> 3. Author Account</a></li>
                <li class="toc-item"><a href="#content" class="toc-link"><i class="fas fa-newspaper"></i> 4. Content Guidelines</a></li>
                <li class="toc-item"><a href="#rights" class="toc-link"><i class="fas fa-copyright"></i> 5. Intellectual Property</a></li>
                <li class="toc-item"><a href="#prohibited" class="toc-link"><i class="fas fa-ban"></i> 6. Prohibited Activities</a></li>
                <li class="toc-item"><a href="#termination" class="toc-link"><i class="fas fa-user-slash"></i> 7. Termination</a></li>
                <li class="toc-item"><a href="#liability" class="toc-link"><i class="fas fa-balance-scale"></i> 8. Liability</a></li>
                <li class="toc-item"><a href="#privacy" class="toc-link"><i class="fas fa-shield-alt"></i> 9. Privacy</a></li>
                <li class="toc-item"><a href="#modifications" class="toc-link"><i class="fas fa-edit"></i> 10. Modifications</a></li>
                <li class="toc-item"><a href="#governing" class="toc-link"><i class="fas fa-gavel"></i> 11. Governing Law</a></li>
                <li class="toc-item"><a href="#contact" class="toc-link"><i class="fas fa-envelope"></i> 12. Contact</a></li>
            </ul>
        </div>

        <!-- Acceptance Box -->
        <div class="acceptance-box">
            <h3><i class="fas fa-exclamation-triangle"></i> IMPORTANT NOTICE</h3>
            <p>By accessing or using the NewsHub Authors Portal, you agree to be bound by these Terms of Service. If you disagree with any part of these terms, you may not access our services.</p>
        </div>

        <!-- Content Container -->
        <div class="content-container">
            <!-- Section 1: Acceptance of Terms -->
            <div class="terms-section" id="acceptance">
                <div class="section-header">
                    <div class="section-number">1</div>
                    <h2 class="section-title">Acceptance of Terms</h2>
                </div>
                <div class="section-content">
                    <p>These Terms of Service ("Terms") govern your access to and use of the NewsHub Authors Portal ("Service"), operated by NewsHub Media ("we," "us," or "our").</p>
                    
                    <div class="important-note">
                        <strong><i class="fas fa-exclamation-circle"></i> Binding Agreement</strong>
                        <p>By accessing or using the Service, you acknowledge that you have read, understood, and agree to be bound by these Terms. If you are using the Service on behalf of an organization, you represent that you have the authority to bind that organization to these Terms.</p>
                    </div>
                    
                    <p>We reserve the right to modify these Terms at any time. We will provide notice of significant changes by posting the updated Terms on this page and updating the "Effective Date." Your continued use of the Service after such modifications constitutes your acceptance of the modified Terms.</p>
                </div>
            </div>

            <!-- Section 2: Definitions -->
            <div class="terms-section" id="definitions">
                <div class="section-header">
                    <div class="section-number">2</div>
                    <h2 class="section-title">Definitions</h2>
                </div>
                <div class="section-content">
                    <p>For the purposes of these Terms, the following definitions apply:</p>
                    
                    <div class="definition-list">
                        <div class="definition-term">"Service"</div>
                        <div class="definition-desc">Refers to the NewsHub Authors Portal website, applications, and all associated services provided by us.</div>
                        
                        <div class="definition-term">"Author" or "User"</div>
                        <div class="definition-desc">Refers to any individual or entity that registers for and uses the Service to create, publish, or manage content.</div>
                        
                        <div class="definition-term">"Content"</div>
                        <div class="definition-desc">Refers to any text, images, videos, audio, or other materials uploaded, published, or shared through the Service.</div>
                        
                        <div class="definition-term">"Account"</div>
                        <div class="definition-desc">Refers to the personalized access credentials and associated data provided to each registered Author.</div>
                        
                        <div class="definition-term">"Platform"</div>
                        <div class="definition-desc">Refers to the technical infrastructure and software that powers the Service.</div>
                    </div>
                </div>
            </div>

            <!-- Section 3: Author Account -->
            <div class="terms-section" id="account">
                <div class="section-header">
                    <div class="section-number">3</div>
                    <h2 class="section-title">Author Account</h2>
                </div>
                <div class="section-content">
                    <h3 style="color: var(--forest-primary); margin: 20px 0 10px;">3.1 Account Registration</h3>
                    <p>To use the Service, you must register for an account. You agree to:</p>
                    <ul>
                        <li>Provide accurate, current, and complete information during registration</li>
                        <li>Maintain and promptly update your account information</li>
                        <li>Maintain the security of your account credentials</li>
                        <li>Accept responsibility for all activities that occur under your account</li>
                        <li>Notify us immediately of any unauthorized use of your account</li>
                    </ul>
                    
                    <h3 style="color: var(--forest-primary); margin: 20px 0 10px;">3.2 Account Approval</h3>
                    <p>We reserve the right to:</p>
                    <ul>
                        <li>Review and approve or reject any account registration</li>
                        <li>Require additional verification before granting account access</li>
                        <li>Limit the number of accounts per individual or entity</li>
                        <li>Suspend or terminate accounts that violate these Terms</li>
                    </ul>
                    
                    <div class="warning-box">
                        <strong><i class="fas fa-exclamation-triangle"></i> Account Security Warning</strong>
                        <p>You are solely responsible for maintaining the confidentiality of your account credentials. We are not liable for any loss or damage arising from your failure to protect your account information.</p>
                    </div>
                </div>
            </div>

            <!-- Section 4: Content Guidelines -->
            <div class="terms-section" id="content">
                <div class="section-header">
                    <div class="section-number">4</div>
                    <h2 class="section-title">Content Guidelines</h2>
                </div>
                <div class="section-content">
                    <h3 style="color: var(--forest-primary); margin: 20px 0 10px;">4.1 Content Standards</h3>
                    <p>All content published through the Service must adhere to the following standards:</p>
                    <ul>
                        <li><strong>Originality:</strong> Content must be your original work or properly licensed</li>
                        <li><strong>Accuracy:</strong> Information must be factually accurate and verifiable</li>
                        <li><strong>Quality:</strong> Content must meet minimum quality standards</li>
                        <li><strong>Appropriateness:</strong> Content must not contain offensive or harmful material</li>
                        <li><strong>Legal Compliance:</strong> Content must comply with all applicable laws</li>
                    </ul>
                    
                    <h3 style="color: var(--forest-primary); margin: 20px 0 10px;">4.2 Content Review</h3>
                    <p>We reserve the right to:</p>
                    <ul>
                        <li>Review all content before publication</li>
                        <li>Edit content for formatting, grammar, or clarity</li>
                        <li>Reject or remove content that violates these guidelines</li>
                        <li>Add appropriate tags, categories, or metadata</li>
                    </ul>
                    
                    <div class="important-note">
                        <strong><i class="fas fa-edit"></i> Editorial Rights</strong>
                        <p>We maintain editorial rights over all content published on our platform. This includes the right to make minor edits, format content appropriately, and determine placement and visibility of articles.</p>
                    </div>
                </div>
            </div>

            <!-- Section 5: Intellectual Property -->
            <div class="terms-section" id="rights">
                <div class="section-header">
                    <div class="section-number">5</div>
                    <h2 class="section-title">Intellectual Property Rights</h2>
                </div>
                <div class="section-content">
                    <h3 style="color: var(--forest-primary); margin: 20px 0 10px;">5.1 Author Rights</h3>
                    <p>You retain ownership of all intellectual property rights in your original content. By submitting content to the Service, you grant us:</p>
                    <ul>
                        <li>A worldwide, non-exclusive, royalty-free license to publish, distribute, and display your content</li>
                        <li>The right to use, reproduce, and modify your content for platform operation</li>
                        <li>The right to syndicate your content to partner platforms</li>
                        <li>The right to create derivative works for promotional purposes</li>
                    </ul>
                    
                    <h3 style="color: var(--forest-primary); margin: 20px 0 10px;">5.2 Platform Rights</h3>
                    <p>We retain all rights to:</p>
                    <ul>
                        <li>The NewsHub Authors Portal platform and technology</li>
                        <li>Our brand name, logos, and trademarks</li>
                        <li>Analytics data and aggregated user information</li>
                        <li>Platform design, layout, and user interface</li>
                    </ul>
                    
                    <div class="warning-box">
                        <strong><i class="fas fa-copyright"></i> Copyright Notice</strong>
                        <p>You may not reproduce, distribute, or create derivative works from platform content without proper authorization. All platform content is protected by copyright laws.</p>
                    </div>
                </div>
            </div>

            <!-- Section 6: Prohibited Activities -->
            <div class="terms-section" id="prohibited">
                <div class="section-header">
                    <div class="section-number">6</div>
                    <h2 class="section-title">Prohibited Activities</h2>
                </div>
                <div class="section-content">
                    <p>You agree not to engage in any of the following prohibited activities:</p>
                    
                    <div class="definition-list">
                        <div class="definition-term">Illegal Activities</div>
                        <div class="definition-desc">Using the Service for any unlawful purpose or promoting illegal activities.</div>
                        
                        <div class="definition-term">Plagiarism</div>
                        <div class="definition-desc">Submitting content that infringes on others' intellectual property rights.</div>
                        
                        <div class="definition-term">Spam</div>
                        <div class="definition-desc">Sending unsolicited communications or promotional materials.</div>
                        
                        <div class="definition-term">Harassment</div>
                        <div class="definition-desc">Harassing, abusing, or harming another person.</div>
                        
                        <div class="definition-term">Impersonation</div>
                        <div class="definition-desc">Impersonating any person or entity, or falsely stating your affiliation.</div>
                        
                        <div class="definition-term">Security Breaches</div>
                        <div class="definition-desc">Attempting to interfere with, compromise, or bypass system security.</div>
                        
                        <div class="definition-term">Automated Access</div>
                        <div class="definition-desc">Using automated systems to access the Service without permission.</div>
                        
                        <div class="definition-term">Malicious Content</div>
                        <div class="definition-desc">Uploading viruses, malware, or other malicious code.</div>
                    </div>
                    
                    <div class="important-note">
                        <strong><i class="fas fa-gavel"></i> Legal Consequences</strong>
                        <p>Violation of these prohibitions may result in immediate account termination, legal action, and reporting to appropriate authorities.</p>
                    </div>
                </div>
            </div>

            <!-- Section 7: Termination -->
            <div class="terms-section" id="termination">
                <div class="section-header">
                    <div class="section-number">7</div>
                    <h2 class="section-title">Termination</h2>
                </div>
                <div class="section-content">
                    <h3 style="color: var(--forest-primary); margin: 20px 0 10px;">7.1 By You</h3>
                    <p>You may terminate your account at any time by contacting us or using the account deletion feature (if available). Upon termination:</p>
                    <ul>
                        <li>Your right to use the Service will immediately cease</li>
                        <li>We may retain your content for archival purposes</li>
                        <li>Published content may remain visible unless specifically removed</li>
                    </ul>
                    
                    <h3 style="color: var(--forest-primary); margin: 20px 0 10px;">7.2 By Us</h3>
                    <p>We may terminate or suspend your account immediately, without prior notice or liability, for any reason including:</p>
                    <ul>
                        <li>Breach of these Terms</li>
                        <li>Suspicious or fraudulent activity</li>
                        <li>Extended periods of inactivity</li>
                        <li>Legal or regulatory requirements</li>
                    </ul>
                    
                    <div class="warning-box">
                        <strong><i class="fas fa-user-slash"></i> Termination Consequences</strong>
                        <p>Upon termination, your right to access and use the Service will immediately cease. We are not obligated to provide any refunds or compensation upon termination.</p>
                    </div>
                </div>
            </div>

            <!-- Section 8: Liability -->
            <div class="terms-section" id="liability">
                <div class="section-header">
                    <div class="section-number">8</div>
                    <h2 class="section-title">Limitation of Liability</h2>
                </div>
                <div class="section-content">
                    <h3 style="color: var(--forest-primary); margin: 20px 0 10px;">8.1 Disclaimer</h3>
                    <p>The Service is provided on an "AS IS" and "AS AVAILABLE" basis. We make no warranties, expressed or implied, regarding:</p>
                    <ul>
                        <li>The accuracy, reliability, or completeness of content</li>
                        <li>The uninterrupted or error-free operation of the Service</li>
                        <li>The security of your data or communications</li>
                        <li>The results obtained from using the Service</li>
                    </ul>
                    
                    <h3 style="color: var(--forest-primary); margin: 20px 0 10px;">8.2 Limitation of Liability</h3>
                    <p>To the maximum extent permitted by law, we shall not be liable for:</p>
                    <ul>
                        <li>Any indirect, incidental, or consequential damages</li>
                        <li>Loss of profits, revenue, or data</li>
                        <li>Damages resulting from unauthorized access to your account</li>
                        <li>Content published by other users</li>
                        <li>Third-party services or websites</li>
                    </ul>
                    
                    <div class="important-note">
                        <strong><i class="fas fa-balance-scale"></i> Jurisdictional Limitations</strong>
                        <p>Some jurisdictions do not allow the exclusion of certain warranties or limitations of liability. In such jurisdictions, our liability will be limited to the maximum extent permitted by law.</p>
                    </div>
                </div>
            </div>

            <!-- Section 9: Privacy -->
            <div class="terms-section" id="privacy">
                <div class="section-header">
                    <div class="section-number">9</div>
                    <h2 class="section-title">Privacy</h2>
                </div>
                <div class="section-content">
                    <p>Your privacy is important to us. Our Privacy Policy explains how we collect, use, and protect your personal information. By using the Service, you agree to our collection and use of information as described in the Privacy Policy.</p>
                    
                    <div class="important-note">
                        <strong><i class="fas fa-shield-alt"></i> Data Protection</strong>
                        <p>We implement reasonable security measures to protect your data. However, no method of transmission over the Internet or electronic storage is 100% secure. We cannot guarantee absolute security.</p>
                    </div>
                    
                    <p>You are responsible for maintaining the confidentiality of your account information and for all activities that occur under your account. You agree to notify us immediately of any unauthorized use of your account.</p>
                </div>
            </div>

            <!-- Section 10: Modifications -->
            <div class="terms-section" id="modifications">
                <div class="section-header">
                    <div class="section-number">10</div>
                    <h2 class="section-title">Modifications to Terms</h2>
                </div>
                <div class="section-content">
                    <p>We reserve the right, at our sole discretion, to modify or replace these Terms at any time. If a revision is material, we will provide at least 30 days' notice prior to any new terms taking effect.</p>
                    
                    <p>What constitutes a material change will be determined at our sole discretion. By continuing to access or use our Service after those revisions become effective, you agree to be bound by the revised terms.</p>
                    
                    <div class="warning-box">
                        <strong><i class="fas fa-bell"></i> Update Notification</strong>
                        <p>It is your responsibility to review these Terms periodically for changes. Your continued use of the Service following the posting of changes constitutes acceptance of those changes.</p>
                    </div>
                </div>
            </div>

            <!-- Section 11: Governing Law -->
            <div class="terms-section" id="governing">
                <div class="section-header">
                    <div class="section-number">11</div>
                    <h2 class="section-title">Governing Law</h2>
                </div>
                <div class="section-content">
                    <p>These Terms shall be governed and construed in accordance with applicable laws where NewsHub operates, without regard to conflict of law provisions.</p>
                    
                    <p>Any dispute arising from these Terms or your use of the Service shall be resolved in the competent courts of our operating jurisdiction. You agree to submit to the personal jurisdiction of these courts.</p>
                    
                    <div class="important-note">
                        <strong><i class="fas fa-globe"></i> International Use</strong>
                        <p>The Service may be accessed from countries around the world. You are responsible for compliance with local laws if you access the Service from another jurisdiction.</p>
                    </div>
                </div>
            </div>

            <!-- Section 12: Contact -->
            <div class="terms-section" id="contact">
                <div class="section-header">
                    <div class="section-number">12</div>
                    <h2 class="section-title">Contact Information</h2>
                </div>
                <div class="section-content">
                    <p>If you have any questions about these Terms, please contact us:</p>
                    
                    <div style="background: var(--forest-lightest); padding: 25px; border-radius: 12px; margin-top: 20px;">
                        <h3 style="color: var(--forest-primary); margin-bottom: 15px;"><i class="fas fa-headset"></i> Support Channels</h3>
                        <ul style="list-style: none; margin-left: 0;">
                            <li style="margin-bottom: 10px;"><strong>Email:</strong> legal@newshub.in</li>
                            <li style="margin-bottom: 10px;"><strong>Phone:</strong> +91 22 4890 1202</li>
                            <li style="margin-bottom: 10px;"><strong>Address:</strong> Express Media Towers, Bandra Kurla Complex (BKC), Mumbai, Maharashtra 400051, India</li>
                            <li><strong>Business Hours:</strong> Monday-Saturday, 9:00 AM - 7:00 PM IST</li>
                        </ul>
                    </div>
                    
                    <p style="margin-top: 20px;">We aim to respond to all inquiries within 2-3 business days.</p>
                </div>
            </div>

            <!-- Final Acceptance -->
            <div class="acceptance-box" style="margin-top: 40px;">
                <h3><i class="fas fa-check-circle"></i> ACKNOWLEDGMENT</h3>
                <p>By using the NewsHub Authors Portal, you acknowledge that you have read these Terms of Service, understand them, and agree to be bound by them.</p>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-grid">
                <div class="footer-section">
                    <h3>Legal</h3>
                    <ul class="footer-links">
                        <li><a href="privacy.php"><i class="fas fa-shield-alt"></i> Privacy Policy</a></li>
                        <li><a href="terms.php"><i class="fas fa-file-contract"></i> Terms of Service</a></li>
                        <li><a href="#"><i class="fas fa-cookie"></i> Cookie Policy</a></li>
                        <li><a href="#"><i class="fas fa-gavel"></i> Legal Disclaimer</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Author Resources</h3>
                    <ul class="footer-links">
                        <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Author Login</a></li>
                        <li><a href="privacy.php"><i class="fas fa-shield-alt"></i> Privacy Policy</a></li>
                        <li><a href="#"><i class="fas fa-book"></i> Writing Guidelines</a></li>
                        <li><a href="#"><i class="fas fa-question-circle"></i> FAQ</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Company</h3>
                    <ul class="footer-links">
                        <li><a href="../index.php"><i class="fas fa-home"></i> Home</a></li>
                        <li><a href="#"><i class="fas fa-info-circle"></i> About Us</a></li>
                        <li><a href="contact.php"><i class="fas fa-envelope"></i> Contact Us</a></li>
                        <li><a href="#"><i class="fas fa-newspaper"></i> Press</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Connect</h3>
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
                <p style="margin-top: 10px; font-size: 12px;">These Terms of Service were last updated on <?php echo date('F d, Y'); ?></p>
            </div>
        </div>
    </footer>

    <!-- Back to Top Button -->
    <a href="#" class="back-to-top" id="backToTop">
        <i class="fas fa-chevron-up"></i>
    </a>

    <script>
        // Back to Top Button
        const backToTop = document.getElementById('backToTop');
        
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 300) {
                backToTop.classList.add('visible');
            } else {
                backToTop.classList.remove('visible');
            }
        });
        
        backToTop.addEventListener('click', function(e) {
            e.preventDefault();
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
        
        // Smooth scroll for table of contents links
        document.querySelectorAll('.toc-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    const offset = 80;
                    const elementPosition = targetElement.offsetTop - offset;
                    window.scrollTo({
                        top: elementPosition,
                        behavior: 'smooth'
                    });
                }
            });
        });
        
        // Highlight current section in TOC
        window.addEventListener('scroll', function() {
            const sections = document.querySelectorAll('.terms-section');
            const scrollPosition = window.scrollY + 100;
            
            sections.forEach(section => {
                const sectionTop = section.offsetTop;
                const sectionHeight = section.clientHeight;
                const sectionId = section.getAttribute('id');
                
                if (scrollPosition >= sectionTop && scrollPosition < sectionTop + sectionHeight) {
                    document.querySelectorAll('.toc-link').forEach(link => {
                        link.classList.remove('active');
                        link.style.background = '';
                        link.style.color = '';
                        if (link.getAttribute('href') === `#${sectionId}`) {
                            link.classList.add('active');
                            link.style.background = 'var(--forest-light)';
                            link.style.color = 'white';
                        }
                    });
                }
            });
        });
        
        // Print functionality
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
        });
        
        // Add print button
        document.addEventListener('DOMContentLoaded', function() {
            const printBtn = document.createElement('button');
            printBtn.innerHTML = '<i class="fas fa-print"></i> Print Terms';
            printBtn.style.cssText = `
                position: fixed;
                bottom: 30px;
                left: 30px;
                background: var(--forest-gradient);
                color: white;
                border: none;
                padding: 12px 24px;
                border-radius: 25px;
                cursor: pointer;
                font-size: 14px;
                font-weight: 600;
                box-shadow: 0 5px 15px rgba(19, 78, 94, 0.3);
                display: flex;
                align-items: center;
                gap: 10px;
                z-index: 100;
                transition: all 0.3s;
            `;
            
            printBtn.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-3px)';
                this.style.boxShadow = '0 8px 20px rgba(19, 78, 94, 0.4)';
            });
            
            printBtn.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
                this.style.boxShadow = '0 5px 15px rgba(19, 78, 94, 0.3)';
            });
            
            printBtn.addEventListener('click', function() {
                window.print();
            });
            
            document.body.appendChild(printBtn);
        });
    </script>
</body>
</html>