<?php
require_once __DIR__ . '/../config/database.php';
session_start();
enforce_author_portal_access(false, false);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy | NewsHub Authors</title>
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

        /* Content Container */
        .content-container {
            background: var(--forest-white);
            border-radius: 20px;
            padding: 50px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin-bottom: 40px;
        }

        /* Policy Sections */
        .policy-section {
            margin-bottom: 40px;
        }

        .policy-section:last-child {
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

        .section-icon {
            width: 50px;
            height: 50px;
            background: var(--forest-gradient-light);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white;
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

        .highlight-box {
            background: var(--forest-lightest);
            border-left: 4px solid var(--forest-light);
            padding: 20px 25px;
            margin: 25px 0;
            border-radius: 0 10px 10px 0;
        }

        .highlight-box strong {
            color: var(--forest-primary);
            display: block;
            margin-bottom: 10px;
            font-size: 18px;
        }

        /* Table */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 25px 0;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .data-table th {
            background: var(--forest-primary);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }

        .data-table td {
            padding: 15px;
            border-bottom: 1px solid var(--forest-border);
        }

        .data-table tr:nth-child(even) {
            background: var(--forest-lightest);
        }

        .data-table tr:hover {
            background: rgba(113, 178, 128, 0.1);
        }

        /* Contact Info */
        .contact-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .contact-card {
            background: var(--forest-lightest);
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            transition: all 0.3s;
        }

        .contact-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .contact-icon {
            width: 60px;
            height: 60px;
            margin: 0 auto 20px;
            background: var(--forest-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }

        .contact-card h3 {
            color: var(--forest-primary);
            margin-bottom: 10px;
            font-size: 18px;
        }

        .contact-card p {
            color: var(--forest-text-light);
            margin-bottom: 5px;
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

            .data-table {
                display: block;
                overflow-x: auto;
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
        }

        /* Print Styles */
        @media print {
            .header, .footer, .back-to-top {
                display: none;
            }
            
            .content-container {
                box-shadow: none;
                padding: 0;
            }
            
            body {
                background: white;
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
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="logo-text">
                    <h1>NewsHub Authors</h1>
                    <p>Privacy & Security First</p>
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
                <i class="fas fa-shield-alt"></i>
            </div>
            <h1>Privacy Policy</h1>
            <p class="page-subtitle">
                Last Updated: <?php echo date('F d, Y'); ?> | Your privacy is important to us
            </p>
        </div>

        <!-- Content Container -->
        <div class="content-container">
            <!-- Introduction -->
            <div class="policy-section">
                <div class="section-header">
                    <div class="section-icon">
                        <i class="fas fa-info-circle"></i>
                    </div>
                    <h2 class="section-title">Introduction</h2>
                </div>
                <div class="section-content">
                    <p>Welcome to NewsHub Authors ("we," "our," "us"). We are committed to protecting your personal information and your right to privacy. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you use our author portal and related services.</p>
                    
                    <div class="highlight-box">
                        <strong>Important Note</strong>
                        <p>By using our services, you agree to the collection and use of information in accordance with this policy. If you do not agree with this policy, please do not use our services.</p>
                    </div>
                </div>
            </div>

            <!-- Information We Collect -->
            <div class="policy-section">
                <div class="section-header">
                    <div class="section-icon">
                        <i class="fas fa-database"></i>
                    </div>
                    <h2 class="section-title">Information We Collect</h2>
                </div>
                <div class="section-content">
                    <p>We collect several types of information for various purposes to provide and improve our service to you:</p>
                    
                    <h3 style="color: var(--forest-primary); margin: 20px 0 10px;">Personal Information</h3>
                    <ul>
                        <li><strong>Account Information:</strong> Name, email address, phone number, profile picture</li>
                        <li><strong>Professional Information:</strong> Bio, expertise areas, portfolio links, social media profiles</li>
                        <li><strong>Contact Information:</strong> Email address, phone number for communication</li>
                    </ul>

                    <h3 style="color: var(--forest-primary); margin: 20px 0 10px;">Content Information</h3>
                    <ul>
                        <li><strong>Articles:</strong> All content you create, edit, or publish</li>
                        <li><strong>Media:</strong> Images, videos, and other media you upload</li>
                        <li><strong>Analytics:</strong> Performance data of your articles</li>
                    </ul>

                    <h3 style="color: var(--forest-primary); margin: 20px 0 10px;">Technical Information</h3>
                    <ul>
                        <li><strong>Device Information:</strong> IP address, browser type, operating system</li>
                        <li><strong>Usage Data:</strong> Pages visited, time spent, actions taken</li>
                        <li><strong>Cookies:</strong> Small data files stored on your device</li>
                    </ul>
                </div>
            </div>

            <!-- How We Use Your Information -->
            <div class="policy-section">
                <div class="section-header">
                    <div class="section-icon">
                        <i class="fas fa-cogs"></i>
                    </div>
                    <h2 class="section-title">How We Use Your Information</h2>
                </div>
                <div class="section-content">
                    <p>We use the collected information for various purposes:</p>
                    
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Purpose</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Service Provision</strong></td>
                                <td>To provide and maintain our author portal services</td>
                            </tr>
                            <tr>
                                <td><strong>Account Management</strong></td>
                                <td>To create and manage your author account</td>
                            </tr>
                            <tr>
                                <td><strong>Content Publication</strong></td>
                                <td>To publish and distribute your articles</td>
                            </tr>
                            <tr>
                                <td><strong>Communication</strong></td>
                                <td>To send important updates, newsletters, and notifications</td>
                            </tr>
                            <tr>
                                <td><strong>Analytics</strong></td>
                                <td>To analyze usage patterns and improve our services</td>
                            </tr>
                            <tr>
                                <td><strong>Security</strong></td>
                                <td>To monitor and prevent security breaches</td>
                            </tr>
                            <tr>
                                <td><strong>Legal Compliance</strong></td>
                                <td>To comply with legal obligations and regulations</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Data Sharing -->
            <div class="policy-section">
                <div class="section-header">
                    <div class="section-icon">
                        <i class="fas fa-share-alt"></i>
                    </div>
                    <h2 class="section-title">Data Sharing & Disclosure</h2>
                </div>
                <div class="section-content">
                    <p>We respect your privacy and do not sell your personal information. We may share your information in the following circumstances:</p>
                    
                    <div class="highlight-box">
                        <strong>With Your Consent</strong>
                        <p>We may disclose your personal information with your explicit consent for specific purposes.</p>
                    </div>

                    <h3 style="color: var(--forest-primary); margin: 20px 0 10px;">Service Providers</h3>
                    <ul>
                        <li><strong>Hosting Services:</strong> For website and data storage</li>
                        <li><strong>Email Services:</strong> For sending notifications and newsletters</li>
                        <li><strong>Analytics Services:</strong> For understanding user behavior</li>
                        <li><strong>Payment Processors:</strong> If applicable for monetization</li>
                    </ul>

                    <h3 style="color: var(--forest-primary); margin: 20px 0 10px;">Legal Requirements</h3>
                    <p>We may disclose your information where required to do so by law or in response to valid requests by public authorities.</p>
                </div>
            </div>

            <!-- Data Security -->
            <div class="policy-section">
                <div class="section-header">
                    <div class="section-icon">
                        <i class="fas fa-lock"></i>
                    </div>
                    <h2 class="section-title">Data Security</h2>
                </div>
                <div class="section-content">
                    <p>We implement appropriate technical and organizational security measures to protect your personal information:</p>
                    
                    <ul>
                        <li><strong>Encryption:</strong> All sensitive data is encrypted during transmission</li>
                        <li><strong>Access Controls:</strong> Strict access controls to prevent unauthorized access</li>
                        <li><strong>Regular Audits:</strong> Security audits and vulnerability assessments</li>
                        <li><strong>Data Backup:</strong> Regular backups to prevent data loss</li>
                        <li><strong>Employee Training:</strong> Security awareness training for all staff</li>
                    </ul>
                    
                    <div class="highlight-box">
                        <strong>Security Reminder</strong>
                        <p>While we strive to protect your personal information, no method of transmission over the Internet or electronic storage is 100% secure. We cannot guarantee absolute security.</p>
                    </div>
                </div>
            </div>

            <!-- Your Rights -->
            <div class="policy-section">
                <div class="section-header">
                    <div class="section-icon">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <h2 class="section-title">Your Privacy Rights</h2>
                </div>
                <div class="section-content">
                    <p>Depending on your location, you may have the following rights regarding your personal information:</p>
                    
                    <div class="contact-info">
                        <div class="contact-card">
                            <div class="contact-icon">
                                <i class="fas fa-eye"></i>
                            </div>
                            <h3>Right to Access</h3>
                            <p>Request copies of your personal data</p>
                        </div>
                        
                        <div class="contact-card">
                            <div class="contact-icon">
                                <i class="fas fa-edit"></i>
                            </div>
                            <h3>Right to Rectify</h3>
                            <p>Request correction of inaccurate data</p>
                        </div>
                        
                        <div class="contact-card">
                            <div class="contact-icon">
                                <i class="fas fa-trash-alt"></i>
                            </div>
                            <h3>Right to Erasure</h3>
                            <p>Request deletion of your personal data</p>
                        </div>
                        
                        <div class="contact-card">
                            <div class="contact-icon">
                                <i class="fas fa-ban"></i>
                            </div>
                            <h3>Right to Object</h3>
                            <p>Object to processing of your data</p>
                        </div>
                    </div>
                    
                    <p style="margin-top: 30px;">To exercise any of these rights, please contact us using the information provided in the Contact section below.</p>
                </div>
            </div>

            <!-- Cookies -->
            <div class="policy-section">
                <div class="section-header">
                    <div class="section-icon">
                        <i class="fas fa-cookie-bite"></i>
                    </div>
                    <h2 class="section-title">Cookies Policy</h2>
                </div>
                <div class="section-content">
                    <p>We use cookies and similar tracking technologies to track activity on our service and hold certain information.</p>
                    
                    <h3 style="color: var(--forest-primary); margin: 20px 0 10px;">Types of Cookies We Use</h3>
                    <ul>
                        <li><strong>Essential Cookies:</strong> Necessary for basic website functionality</li>
                        <li><strong>Preference Cookies:</strong> Remember your settings and preferences</li>
                        <li><strong>Analytics Cookies:</strong> Help us understand how users interact with our site</li>
                        <li><strong>Security Cookies:</strong> Used for security purposes</li>
                    </ul>
                    
                    <p>You can instruct your browser to refuse all cookies or to indicate when a cookie is being sent. However, if you do not accept cookies, you may not be able to use some portions of our service.</p>
                </div>
            </div>

            <!-- Children's Privacy -->
            <div class="policy-section">
                <div class="section-header">
                    <div class="section-icon">
                        <i class="fas fa-child"></i>
                    </div>
                    <h2 class="section-title">Children's Privacy</h2>
                </div>
                <div class="section-content">
                    <p>Our service is not intended for individuals under the age of 18 ("Children"). We do not knowingly collect personally identifiable information from anyone under the age of 18.</p>
                    
                    <div class="highlight-box">
                        <strong>Parental Guidance</strong>
                        <p>If you are a parent or guardian and you are aware that your child has provided us with personal information, please contact us. If we become aware that we have collected personal information from children without verification of parental consent, we take steps to remove that information from our servers.</p>
                    </div>
                </div>
            </div>

            <!-- Changes to Policy -->
            <div class="policy-section">
                <div class="section-header">
                    <div class="section-icon">
                        <i class="fas fa-history"></i>
                    </div>
                    <h2 class="section-title">Changes to This Policy</h2>
                </div>
                <div class="section-content">
                    <p>We may update our Privacy Policy from time to time. We will notify you of any changes by posting the new Privacy Policy on this page and updating the "Last Updated" date.</p>
                    
                    <p>You are advised to review this Privacy Policy periodically for any changes. Changes to this Privacy Policy are effective when they are posted on this page.</p>
                </div>
            </div>

            <!-- Contact Information -->
            <div class="policy-section">
                <div class="section-header">
                    <div class="section-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <h2 class="section-title">Contact Us</h2>
                </div>
                <div class="section-content">
                    <p>If you have any questions about this Privacy Policy, please contact us:</p>
                    
                    <div class="contact-info">
                        <div class="contact-card">
                            <div class="contact-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <h3>Email</h3>
                            <p>privacy@newshub.in</p>
                        </div>
                        
                        <div class="contact-card">
                            <div class="contact-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            <h3>Phone</h3>
                            <p>+91 22 4890 1200</p>
                        </div>
                        
                        <div class="contact-card">
                            <div class="contact-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <h3>Address</h3>
                            <p>Express Media Towers, BKC<br>Mumbai, Maharashtra 400051, India</p>
                        </div>
                        
                        <div class="contact-card">
                            <div class="contact-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <h3>Response Time</h3>
                            <p>24-48 hours<br>Monday to Friday</p>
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
                        <li><a href="contact.php"><i class="fas fa-envelope"></i> Contact Editorial</a></li>
                        <li><a href="terms.php"><i class="fas fa-file-contract"></i> Terms of Service</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Resources</h3>
                    <ul class="footer-links">
                        <li><a href="#"><i class="fas fa-book"></i> Author Guidelines</a></li>
                        <li><a href="#"><i class="fas fa-question-circle"></i> Help Center</a></li>
                        <li><a href="#"><i class="fas fa-blog"></i> Blog</a></li>
                        <li><a href="#"><i class="fas fa-newspaper"></i> News & Updates</a></li>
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
                    <h3>Connect With Us</h3>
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
                <p style="margin-top: 10px; font-size: 12px;">This Privacy Policy was last updated on <?php echo date('F d, Y'); ?></p>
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
        
        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                if (href !== '#') {
                    e.preventDefault();
                    const target = document.querySelector(href);
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                }
            });
        });
        
        // Print button functionality
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
        });
        
        // Add print button dynamically
        document.addEventListener('DOMContentLoaded', function() {
            const printBtn = document.createElement('button');
            printBtn.innerHTML = '<i class="fas fa-print"></i> Print Policy';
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
            
            // Hide print button when printing
            const style = document.createElement('style');
            style.textContent = `
                @media print {
                    button {
                        display: none !important;
                    }
                }
            `;
            document.head.appendChild(style);
        });
    </script>
</body>
</html>