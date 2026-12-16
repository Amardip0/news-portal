<?php
session_start();
require_once __DIR__ . '/config/database.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cookie Policy - News Hub</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Using the exact same colors from About page */
        :root {
            --dark-green: #134E5E;
            --light-green: #71B280;
            --light-bg: #F0F7F1;
            --white: #ffffff;
            --text-dark: #134E5E;
            --text-light: #5D737E;
            --gradient-bg: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
            --gradient-light: linear-gradient(135deg, #71B280 0%, #9CCB86 100%);
        }

        body {
            background-color: var(--light-bg);
            color: var(--text-dark);
            font-family: 'Inter', 'Segoe UI', sans-serif;
        }

        .gradient-text {
            background: var(--gradient-bg);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .gradient-bg {
            background: var(--gradient-bg);
        }

        .card-shadow {
            box-shadow: 0 10px 40px rgba(19, 78, 94, 0.1);
        }

        .hover-lift {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .hover-lift:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(19, 78, 94, 0.15);
        }

        /* Smooth fade-in animation */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fadeIn {
            animation: fadeIn 0.5s ease-out;
        }

        /* Content spacing */
        .content-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--light-bg);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--light-green);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--dark-green);
        }

        /* Selection color */
        ::selection {
            background: rgba(113, 178, 128, 0.3);
            color: var(--dark-green);
        }

        /* Section styling */
        .section {
            margin-bottom: 40px;
            padding-bottom: 40px;
            border-bottom: 2px solid rgba(113, 178, 128, 0.2);
        }

        .section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .section-title {
            color: var(--dark-green);
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .section-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--light-green), var(--dark-green));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }

        .section-text {
            color: var(--text-light);
            font-size: 16px;
            line-height: 1.8;
            margin-bottom: 15px;
        }

        /* List styles */
        .feature-list {
            list-style: none;
            margin: 20px 0;
        }

        .feature-list li {
            margin-bottom: 12px;
            padding-left: 35px;
            position: relative;
            color: var(--text-light);
            line-height: 1.6;
        }

        .feature-list li::before {
            content: '✓';
            position: absolute;
            left: 0;
            width: 24px;
            height: 24px;
            background: var(--light-green);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
        }

        /* Table styles */
        .cookie-table {
            width: 100%;
            border-collapse: collapse;
            margin: 25px 0;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .cookie-table thead {
            background: linear-gradient(135deg, var(--dark-green), var(--light-green));
        }

        .cookie-table th {
            color: white;
            font-weight: 600;
            padding: 18px 20px;
            text-align: left;
            font-size: 15px;
        }

        .cookie-table tbody tr {
            border-bottom: 1px solid rgba(113, 178, 128, 0.1);
            transition: all 0.3s ease;
        }

        .cookie-table tbody tr:hover {
            background: rgba(113, 178, 128, 0.1);
        }

        .cookie-table td {
            padding: 16px 20px;
            color: var(--text-light);
            font-size: 14px;
        }

        .cookie-table td:first-child {
            font-weight: 600;
            color: var(--dark-green);
        }

        /* Contact section */
        .contact-section {
            background: linear-gradient(135deg, rgba(113, 178, 128, 0.1), white);
            padding: 30px;
            border-radius: 15px;
            border: 2px solid rgba(113, 178, 128, 0.3);
            margin-top: 40px;
            text-align: center;
        }

        .contact-email {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            padding: 14px 28px;
            background: white;
            border: 2px solid var(--light-green);
            border-radius: 10px;
            color: var(--dark-green);
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            margin-top: 15px;
        }

        .contact-email:hover {
            background: var(--light-green);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(113, 178, 128, 0.3);
            text-decoration: none;
        }

        /* Header styling */
        .policy-header {
            background: linear-gradient(135deg, var(--dark-green), var(--light-green));
            padding: 50px 40px;
            text-align: center;
            position: relative;
            border-radius: 20px 20px 0 0;
            margin-bottom: 40px;
        }

        .policy-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg,
                    transparent,
                    rgba(255, 255, 255, 0.6),
                    transparent);
        }

        .policy-title {
            color: white;
            font-size: 42px;
            font-weight: 800;
            margin-bottom: 15px;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .policy-subtitle {
            color: rgba(255, 255, 255, 0.95);
            font-size: 18px;
            font-weight: 400;
            margin-bottom: 20px;
        }

        .policy-date {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 8px 20px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 20px;
            color: white;
            font-size: 14px;
            backdrop-filter: blur(5px);
        }

        /* Main card */
        .glass-card {
            background: white;
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow:
                0 10px 30px rgba(19, 78, 94, 0.1),
                inset 0 1px 0 rgba(255, 255, 255, 0.6);
            border: 1px solid rgba(113, 178, 128, 0.3);
            overflow: hidden;
        }

        /* Print button */
        .print-button {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 100;
        }

        .print-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 14px 24px;
            background: linear-gradient(135deg, var(--dark-green), var(--light-green));
            color: white;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .print-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }


        /* Footer width control */
        footer {
            max-width: 1150px !important;
            /* Adjust width as needed */
            margin: 40px auto 0 auto !important;
            border-radius: 20px !important;
        }

        /* Or if footer has a specific class */
        .footer-class {
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
            width: 100%;
        }
    </style>
</head>

<body>

    <!-- Main Content -->
    <div class="content-wrapper">
        <div class="glass-card animate-fadeIn">
            <!-- Header -->
            <div class="policy-header">
                <h1 class="policy-title">Cookie Policy</h1>
                <p class="policy-subtitle">Understanding how we use cookies on News Hub</p>
                <div class="policy-date">
                    <i class="fas fa-calendar-alt"></i>
                    Last updated: <?= date('F d, Y') ?>
                </div>
            </div>

            <!-- Content -->
            <div class="p-8 md:p-12">
                <!-- Section 1 -->
                <div class="section">
                    <h2 class="section-title">
                        <span class="section-icon"><i class="fas fa-cookie"></i></span>
                        What Are Cookies
                    </h2>
                    <p class="section-text">
                        Cookies are small text files that are placed on your computer or mobile device when you visit our website.
                        They help us provide you with a better experience by remembering your preferences and enabling certain functionalities.
                    </p>
                </div>

                <!-- Section 2 -->
                <div class="section">
                    <h2 class="section-title">
                        <span class="section-icon"><i class="fas fa-chart-bar"></i></span>
                        How We Use Cookies
                    </h2>
                    <p class="section-text">We use cookies for the following purposes:</p>
                    <ul class="feature-list">
                        <li><strong>Essential Cookies:</strong> Required for the basic functionality of the website</li>
                        <li><strong>Preference Cookies:</strong> Remember your settings and preferences</li>
                        <li><strong>Analytics Cookies:</strong> Help us understand how visitors interact with our website</li>
                        <li><strong>Session Cookies:</strong> Keep you logged in during your browsing session</li>
                        <li><strong>Security Cookies:</strong> Protect your account and data from unauthorized access</li>
                    </ul>
                </div>

                <!-- Section 3 -->
                <div class="section">
                    <h2 class="section-title">
                        <span class="section-icon"><i class="fas fa-list"></i></span>
                        Types of Cookies We Use
                    </h2>
                    <table class="cookie-table">
                        <thead>
                            <tr>
                                <th>Cookie Type</th>
                                <th>Purpose</th>
                                <th>Duration</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Session Cookie</strong></td>
                                <td>User authentication and session management</td>
                                <td>Browser session</td>
                            </tr>
                            <tr>
                                <td><strong>Preference Cookie</strong></td>
                                <td>Theme, language, and display settings</td>
                                <td>1 year</td>
                            </tr>
                            <tr>
                                <td><strong>Analytics Cookie</strong></td>
                                <td>Website usage statistics and performance monitoring</td>
                                <td>2 years</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Section 4 -->
                <div class="section">
                    <h2 class="section-title">
                        <span class="section-icon"><i class="fas fa-external-link-alt"></i></span>
                        Third-Party Cookies
                    </h2>
                    <p class="section-text">We may use third-party services that place cookies on your device. These include:</p>
                    <ul class="feature-list">
                        <li><strong>Google Analytics:</strong> For website analytics and performance monitoring</li>
                        <li><strong>Social Media Platforms:</strong> For sharing functionality and social features</li>
                        <li><strong>Advertising Networks:</strong> For displaying relevant advertisements</li>
                    </ul>
                </div>

                <!-- Section 5 -->
                <div class="section">
                    <h2 class="section-title">
                        <span class="section-icon"><i class="fas fa-sliders-h"></i></span>
                        Managing Cookies
                    </h2>
                    <p class="section-text">
                        You can control and/or delete cookies as you wish. You can delete all cookies that are already on your computer
                        and you can set most browsers to prevent them from being placed. However, if you do this, you may have to manually
                        adjust some preferences every time you visit a site and some services and functionalities may not work.
                    </p>
                </div>

                <!-- Section 6 -->
                <div class="section">
                    <h2 class="section-title">
                        <span class="section-icon"><i class="fas fa-handshake"></i></span>
                        Your Consent
                    </h2>
                    <p class="section-text">
                        By using our website, you consent to our use of cookies in accordance with this Cookie Policy.
                        If you do not agree to our use of cookies, you should set your browser settings accordingly or not use our website.
                    </p>
                </div>

                <!-- Section 7 -->
                <div class="section">
                    <h2 class="section-title">
                        <span class="section-icon"><i class="fas fa-sync-alt"></i></span>
                        Changes to This Policy
                    </h2>
                    <p class="section-text">
                        We may update this Cookie Policy from time to time. We will notify you of any changes by posting
                        the new Cookie Policy on this page.
                    </p>
                </div>

                <!-- Section 8 -->
                <div class="section">
                    <h2 class="section-title">
                        <span class="section-icon"><i class="fas fa-envelope"></i></span>
                        Contact Us
                    </h2>
                    <p class="section-text">If you have any questions about our Cookie Policy, please contact us at:</p>
                    <a href="mailto:cookies@forestnewshub.com" class="contact-email">
                        <i class="fas fa-envelope"></i>
                        cookies@forestnewshub.com
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php include __DIR__ . '/includes/footer.php'; ?>
    <script src="https://unpkg.com/feather-icons"></script>
    <script>if (typeof feather !== 'undefined') { feather.replace(); }</script>

    <!-- Print Button -->
    <div class="print-button">
        <button type="button" class="print-btn">
            <i class="fas fa-print"></i>
            Print Policy
        </button>
    </div>


    <script>
        // Print functionality
        document.addEventListener('DOMContentLoaded', function() {
            const printBtn = document.querySelector('.print-btn');
            if (printBtn) {
                printBtn.addEventListener('click', function() {
                    window.print();
                });
            }

            // Add hover effect to table rows
            const tableRows = document.querySelectorAll('.cookie-table tbody tr');
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(5px)';
                    this.style.transition = 'transform 0.3s ease';
                });

                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });

            // Smooth scroll for internal links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    e.preventDefault();
                    const targetId = this.getAttribute('href');
                    if (targetId === '#') return;

                    const targetElement = document.querySelector(targetId);
                    if (targetElement) {
                        targetElement.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });

            // Add fade-in animation to sections on scroll
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, observerOptions);

            document.querySelectorAll('.section').forEach(section => {
                section.style.opacity = '0';
                section.style.transform = 'translateY(20px)';
                section.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                observer.observe(section);
            });
        });
    </script>

</body>

</html>