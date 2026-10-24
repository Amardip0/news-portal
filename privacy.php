<?php
// privacy.php - News Portal Privacy Policy Page
session_start();
$page_title = "Privacy Policy - Our News Portal";
$current_page = "privacy";

// Include database connection if needed
// require_once 'config/database.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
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
        .privacy-container {
            max-width: 1000px;
            margin: 3rem auto;
            padding: 0 20px;
        }

        .privacy-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .privacy-header h1 {
            font-size: 2.8rem;
            margin-bottom: 1rem;
            background: var(--gradient-bg);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .privacy-header p {
            color: var(--text-light);
            font-size: 1.1rem;
            max-width: 700px;
            margin: 0 auto;
        }

        /* Privacy Sections */
        .privacy-content {
            background-color: var(--white);
            border-radius: 12px;
            padding: 2.5rem;
            box-shadow: var(--shadow);
        }

        .privacy-section {
            margin-bottom: 2.5rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid rgba(113, 178, 128, 0.2);
        }

        .privacy-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .privacy-section h2 {
            color: var(--dark-green);
            font-size: 1.8rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .privacy-section h2 i {
            color: var(--light-green);
        }

        .privacy-section p {
            margin-bottom: 1rem;
            color: var(--text-dark);
        }

        .privacy-section ul {
            padding-left: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .privacy-section li {
            margin-bottom: 0.5rem;
            color: var(--text-light);
        }

        .highlight-box {
            background-color: var(--light-bg);
            border-left: 4px solid var(--light-green);
            padding: 1.5rem;
            margin: 1.5rem 0;
            border-radius: 0 8px 8px 0;
        }

        .update-date {
            background: var(--gradient-bg);
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            display: inline-block;
            margin-top: 1rem;
            font-weight: 600;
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

        /* Back to Top Button */
        .back-to-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 50px;
            height: 50px;
            background: var(--gradient-bg);
            color: white;
            border: none;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(19, 78, 94, 0.3);
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            z-index: 99;
        }

        .back-to-top.visible {
            opacity: 1;
            visibility: visible;
        }

        .back-to-top:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 20px rgba(19, 78, 94, 0.4);
        }

        /* Responsive Design */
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
            
            .privacy-header h1 {
                font-size: 2.2rem;
            }
            
            .privacy-content {
                padding: 1.5rem;
            }
            
            .privacy-section h2 {
                font-size: 1.5rem;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .privacy-header h1 {
                font-size: 1.8rem;
            }
            
            .privacy-container {
                margin: 2rem auto;
            }
            
            .footer {
                padding: 2rem 0 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-container">
            <a href="index.php" class="logo">
                <i class="fas fa-newspaper"></i>
                <span>NewsPortal</span>
            </a>
            
            <button class="mobile-menu-btn" id="mobileMenuBtn">
                <i class="fas fa-bars"></i>
            </button>
            
            <ul class="nav-menu" id="navMenu">
                <li><a href="index.php"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="trending.php"><i class="fas fa-fire"></i> Trending</a></li>
                <li><a href="categories.php"><i class="fas fa-th-large"></i> Categories</a></li>
                <li><a href="about.php"><i class="fas fa-info-circle"></i> About</a></li>
                <li><a href="contact.php"><i class="fas fa-envelope"></i> Contact</a></li>
                <li><a href="privacy.php" class="active"><i class="fas fa-shield-alt"></i> Privacy</a></li>
            </ul>
        </div>
    </header>

    <!-- Main Content -->
    <main class="privacy-container">
        <div class="privacy-header">
            <h1>Privacy Policy</h1>
            <p>Your privacy is important to us. This policy explains how we collect, use, and protect your personal information.</p>
            <div class="update-date">
                <i class="fas fa-calendar-alt"></i> Last Updated: <?php echo date('F d, Y'); ?>
            </div>
        </div>
        
        <div class="privacy-content">
            <section class="privacy-section">
                <h2><i class="fas fa-info-circle"></i> Information We Collect</h2>
                <p>We collect information to provide better services to all our users. The types of information we collect include:</p>
                <ul>
                    <li><strong>Personal Information:</strong> When you register for an account, we collect your name, email address, and other contact details.</li>
                    <li><strong>Usage Data:</strong> We collect information about how you interact with our website, including pages visited, time spent, and links clicked.</li>
                    <li><strong>Device Information:</strong> We may collect information about the device you use to access our services, including IP address, browser type, and operating system.</li>
                    <li><strong>Cookies:</strong> We use cookies and similar tracking technologies to track activity on our website and hold certain information.</li>
                </ul>
            </section>
            
            <section class="privacy-section">
                <h2><i class="fas fa-cogs"></i> How We Use Your Information</h2>
                <p>We use the collected information for various purposes:</p>
                <ul>
                    <li>To provide and maintain our news services</li>
                    <li>To notify you about changes to our service</li>
                    <li>To allow you to participate in interactive features when you choose to do so</li>
                    <li>To provide customer support</li>
                    <li>To gather analysis or valuable information to improve our website</li>
                    <li>To monitor the usage of our website</li>
                    <li>To detect, prevent and address technical issues</li>
                </ul>
                <div class="highlight-box">
                    <p><strong>Note:</strong> We will never sell your personal information to third parties. Your data is used solely to improve your experience on our news portal.</p>
                </div>
            </section>
            
            <section class="privacy-section">
                <h2><i class="fas fa-shield-alt"></i> Data Security</h2>
                <p>The security of your data is important to us. We implement appropriate technical and organizational measures to protect your personal information against unauthorized access, alteration, disclosure, or destruction.</p>
                <p>However, no method of transmission over the Internet or method of electronic storage is 100% secure. While we strive to use commercially acceptable means to protect your personal information, we cannot guarantee its absolute security.</p>
            </section>
            
            <section class="privacy-section">
                <h2><i class="fas fa-cookie-bite"></i> Cookies Policy</h2>
                <p>Cookies are small files stored on your device that help us improve your browsing experience. We use cookies to:</p>
                <ul>
                    <li>Remember your preferences and settings</li>
                    <li>Understand how you use our website</li>
                    <li>Personalize content and advertisements</li>
                    <li>Analyze site traffic and trends</li>
                </ul>
                <p>You can instruct your browser to refuse all cookies or to indicate when a cookie is being sent. However, if you do not accept cookies, you may not be able to use some portions of our website.</p>
            </section>
            
            <section class="privacy-section">
                <h2><i class="fas fa-external-link-alt"></i> Third-Party Links</h2>
                <p>Our website may contain links to other sites that are not operated by us. If you click on a third-party link, you will be directed to that third party's site. We strongly advise you to review the privacy policy of every site you visit.</p>
                <p>We have no control over and assume no responsibility for the content, privacy policies, or practices of any third-party sites or services.</p>
            </section>
            
            <section class="privacy-section">
                <h2><i class="fas fa-user-edit"></i> Your Data Rights</h2>
                <p>Depending on your location, you may have certain rights regarding your personal data, including:</p>
                <ul>
                    <li>The right to access, update, or delete your personal information</li>
                    <li>The right to rectification if your information is inaccurate or incomplete</li>
                    <li>The right to object to our processing of your personal data</li>
                    <li>The right to data portability</li>
                    <li>The right to withdraw consent at any time</li>
                </ul>
                <p>To exercise any of these rights, please contact us using the information provided in the "Contact Us" section.</p>
            </section>
            
            <section class="privacy-section">
                <h2><i class="fas fa-envelope"></i> Contact Us</h2>
                <p>If you have any questions about this Privacy Policy, please contact us:</p>
                <ul>
                    <li><strong>Email:</strong> privacy@newsportal.com</li>
                    <li><strong>Phone:</strong> +1 (555) 123-4567</li>
                    <li><strong>Address:</strong> 123 News Street, Media City, MC 12345</li>
                </ul>
            </section>
        </div>
    </main>

    <!-- Footer 
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>NewsPortal</h3>
                    <p>Your trusted source for the latest news, updates, and insights from around the world. Delivering accurate and timely journalism.</p>
                    <div class="social-icons">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <a href="index.php">Home</a>
                    <a href="trending.php">Trending News</a>
                    <a href="categories.php">Categories</a>
                    <a href="about.php">About Us</a>
                </div>
                
                <div class="footer-section">
                    <h3>Legal</h3>
                    <a href="privacy.php">Privacy Policy</a>
                    <a href="terms.php">Terms of Service</a>
                    <a href="cookies.php">Cookie Policy</a>
                    <a href="disclaimer.php">Disclaimer</a>
                </div>
                
                <div class="footer-section">
                    <h3>Contact Info</h3>
                    <p><i class="fas fa-map-marker-alt"></i> 123 News Street, Media City</p>
                    <p><i class="fas fa-phone"></i> +1 (555) 123-4567</p>
                    <p><i class="fas fa-envelope"></i> contact@newsportal.com</p>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> NewsPortal. All rights reserved. | Designed with <i class="fas fa-heart" style="color: #71B280;"></i></p>
            </div>
        </div>
    </footer>
-->
    <!-- Back to Top Button -->
    <button class="back-to-top" id="backToTop">
        <i class="fas fa-chevron-up"></i>
    </button>

    <script>
        // Mobile Menu Toggle
        document.getElementById('mobileMenuBtn').addEventListener('click', function() {
            document.getElementById('navMenu').classList.toggle('active');
        });
        
        // Back to Top Button
        const backToTopButton = document.getElementById('backToTop');
        
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 300) {
                backToTopButton.classList.add('visible');
            } else {
                backToTopButton.classList.remove('visible');
            }
        });
        
        backToTopButton.addEventListener('click', function() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
        
        // Close mobile menu when clicking on a link
        document.querySelectorAll('.nav-menu a').forEach(link => {
            link.addEventListener('click', function() {
                document.getElementById('navMenu').classList.remove('active');
            });
        });
        
        // Highlight current page in navigation
        document.addEventListener('DOMContentLoaded', function() {
            const currentPage = '<?php echo $current_page; ?>';
            const navLinks = document.querySelectorAll('.nav-menu a');
            
            navLinks.forEach(link => {
                const linkHref = link.getAttribute('href');
                if (linkHref.includes(currentPage)) {
                    link.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>