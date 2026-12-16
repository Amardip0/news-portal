<?php
session_start();
require_once __DIR__ . '/config/database.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms & Conditions - News Hub</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Using the exact same colors from other pages */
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
            min-height: 100vh;
            display: flex;
            flex-direction: column;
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
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate-fadeIn {
            animation: fadeIn 0.5s ease-out;
        }

        /* Content spacing */
        .content-wrapper {
            flex: 1;
            max-width: 1000px;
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
            content: '•';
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
            font-size: 16px;
            font-weight: bold;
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

        /* Responsive */
        @media (max-width: 768px) {
            .content-wrapper {
                padding: 20px 15px;
            }
            
            .policy-header {
                padding: 30px 20px;
            }
            
            .policy-title {
                font-size: 32px;
            }
            
            .section-title {
                font-size: 24px;
            }
            
            .section-icon {
                width: 40px;
                height: 40px;
                font-size: 16px;
            }
            
            .print-button {
                bottom: 20px;
                right: 20px;
            }
            
            .print-btn {
                padding: 12px 20px;
                font-size: 14px;
            }
        }

        /* Footer width control */
footer {
    max-width: 1000px !important; /* Adjust width as needed */
    margin: 40px auto 0 auto !important;
    border-radius: 20px !important;
}

/* Or if footer has a specific class */
.footer-class {
    max-width: 800px;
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
            <h1 class="policy-title">Terms & Conditions</h1>
            <p class="policy-subtitle">Legal agreement between you and News Hub</p>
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
                    <span class="section-icon"><i class="fas fa-check-circle"></i></span>
                    1. Acceptance of Terms
                </h2>
                <p class="section-text">
                    By accessing and using News Hub, you accept and agree to be bound by the terms and provision of this agreement. 
                    If you do not agree to these terms, please do not use our services.
                </p>
            </div>
            
            <!-- Section 2 -->
            <div class="section">
                <h2 class="section-title">
                    <span class="section-icon"><i class="fas fa-file-contract"></i></span>
                    2. Use License
                </h2>
                <p class="section-text">
                    Permission is granted to temporarily use News Hub for personal, non-commercial transitory viewing only. 
                    This is the grant of a license, not a transfer of title.
                </p>
            </div>
            
            <!-- Section 3 -->
            <div class="section">
                <h2 class="section-title">
                    <span class="section-icon"><i class="fas fa-user-check"></i></span>
                    3. Account Registration
                </h2>
                <p class="section-text">
                    You must register for an account to access certain features. You are responsible for maintaining the 
                    confidentiality of your account and password and for restricting access to your computer or device.
                </p>
            </div>
            
            <!-- Section 4 -->
            <div class="section">
                <h2 class="section-title">
                    <span class="section-icon"><i class="fas fa-user-shield"></i></span>
                    4. User Conduct
                </h2>
                <p class="section-text">You agree not to:</p>
                <ul class="feature-list">
                    <li>Use the service for any illegal purpose or in violation of any laws</li>
                    <li>Post or transmit any malicious code, viruses, or harmful content</li>
                    <li>Attempt to gain unauthorized access to any portion of the service</li>
                    <li>Harass, abuse, or harm another person through our platform</li>
                    <li>Impersonate any person or entity or falsely state your affiliation</li>
                    <li>Interfere with or disrupt the service or servers connected to the service</li>
                </ul>
            </div>
            
            <!-- Section 5 -->
            <div class="section">
                <h2 class="section-title">
                    <span class="section-icon"><i class="fas fa-newspaper"></i></span>
                    5. Content
                </h2>
                <p class="section-text">
                    All news content provided on News Hub is for informational purposes only. We do not guarantee the 
                    accuracy, completeness, or usefulness of any information on the service. The content may change without notice.
                </p>
            </div>
            
            <!-- Section 6 -->
            <div class="section">
                <h2 class="section-title">
                    <span class="section-icon"><i class="fas fa-copyright"></i></span>
                    6. Intellectual Property
                </h2>
                <p class="section-text">
                    The service and its original content, features, and functionality are owned by News Hub and are 
                    protected by international copyright, trademark, and other intellectual property laws.
                </p>
            </div>
            
            <!-- Section 7 -->
            <div class="section">
                <h2 class="section-title">
                    <span class="section-icon"><i class="fas fa-ban"></i></span>
                    7. Termination
                </h2>
                <p class="section-text">
                    We may terminate or suspend your account and bar access to the service immediately, without prior notice 
                    or liability, under our sole discretion, for any reason whatsoever, including without limitation if you 
                    breach the Terms.
                </p>
            </div>
            
            <!-- Section 8 -->
            <div class="section">
                <h2 class="section-title">
                    <span class="section-icon"><i class="fas fa-exclamation-triangle"></i></span>
                    8. Limitation of Liability
                </h2>
                <p class="section-text">
                    In no event shall News Hub, nor its directors, employees, partners, agents, suppliers, or affiliates, 
                    be liable for any indirect, incidental, special, consequential or punitive damages, including without 
                    limitation, loss of profits, data, use, goodwill, or other intangible losses.
                </p>
            </div>
            
            <!-- Section 9 -->
            <div class="section">
                <h2 class="section-title">
                    <span class="section-icon"><i class="fas fa-sync-alt"></i></span>
                    9. Changes to Terms
                </h2>
                <p class="section-text">
                    We reserve the right, at our sole discretion, to modify or replace these Terms at any time. By continuing 
                    to access or use our service after those revisions become effective, you agree to be bound by the revised terms.
                </p>
            </div>
            
            <!-- Section 10 -->
            <div class="section">
                <h2 class="section-title">
                    <span class="section-icon"><i class="fas fa-balance-scale"></i></span>
                    10. Governing Law
                </h2>
                <p class="section-text">
                    These Terms shall be governed and construed in accordance with the laws of India, without regard to its 
                    conflict of law provisions. Our failure to enforce any right or provision of these Terms will not be 
                    considered a waiver of those rights.
                </p>
            </div>
            
            <!-- Section 11 -->
            <div class="section">
                <h2 class="section-title">
                    <span class="section-icon"><i class="fas fa-envelope"></i></span>
                    11. Contact Information
                </h2>
                <p class="section-text">If you have any questions about these Terms & Conditions, please contact us at:</p>
                <a href="mailto:terms@forestnewshub.com" class="contact-email">
                    <i class="fas fa-envelope"></i>
                    terms@forestnewshub.com
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Print Button -->
<div class="print-button">
    <button onclick="window.print()" class="print-btn">
        <i class="fas fa-print"></i>
        Print Terms
    </button>
</div>

<!-- Include shared footer.php -->
<?php include __DIR__ . '/includes/footer.php'; ?>
<script src="https://unpkg.com/feather-icons"></script>
<script>if (typeof feather !== 'undefined') { feather.replace(); }</script>

<script>
    // Print functionality
    document.addEventListener('DOMContentLoaded', function() {
        const printBtn = document.querySelector('.print-btn');
        if (printBtn) {
            printBtn.addEventListener('click', function() {
                window.print();
            });
        }
        
        // Smooth scroll for internal links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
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
        
        // Add highlight effect on section hover
        const sections = document.querySelectorAll('.section');
        sections.forEach(section => {
            section.addEventListener('mouseenter', function() {
                this.style.backgroundColor = 'rgba(240, 247, 241, 0.3)';
                this.style.transition = 'background-color 0.3s ease';
            });
            
            section.addEventListener('mouseleave', function() {
                this.style.backgroundColor = 'transparent';
            });
        });
    });
</script>

</body>
</html>