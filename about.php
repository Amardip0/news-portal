<?php
session_start();
require 'admin/config.php';

// Check if user is guest or logged in
$is_guest = !isset($_SESSION['user_id']);

// Get user info if logged in
$user_name = '';
$user_email = '';
if (!$is_guest) {
    $user_id = $_SESSION['user_id'];
    $user_query = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
    $user_query->bind_param("i", $user_id);
    $user_query->execute();
    $user_result = $user_query->get_result();
    $user_data = $user_result->fetch_assoc();
    if ($user_data) {
        $user_name = $user_data['name'];
        $user_email = $user_data['email'];
    }
}

// Get some stats for the about page
$total_articles = $conn->query("SELECT COUNT(*) as count FROM news WHERE status = 'published'")->fetch_assoc()['count'];
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_categories = $conn->query("SELECT COUNT(DISTINCT category) as count FROM news WHERE status = 'published'")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - News Hub</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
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

        /* Fixed Navigation */
        .fixed-nav {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: rgba(19, 78, 94, 0.95);
            backdrop-filter: blur(10px);
            z-index: 1000;
            border-bottom: 2px solid rgba(113, 178, 128, 0.3);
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
            max-width: 1200px;
            margin: 80px auto 0;
            padding: 0 20px;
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

        /* Feature cards */
        .feature-card {
            border-radius: 16px;
            background: white;
            padding: 2rem;
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-bg);
        }

        /* Team member cards */
        .team-card {
            transition: all 0.3s ease;
        }

        .team-card:hover .team-img {
            transform: scale(1.05);
        }

        .team-img {
            transition: transform 0.5s ease;
        }

        /* Stats counter animation */
        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            background: var(--gradient-bg);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Timeline styling */
        .timeline-item {
            position: relative;
            padding-left: 2rem;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            width: 2px;
            height: 100%;
            background: var(--light-green);
        }

        .timeline-item::after {
            content: '';
            position: absolute;
            left: -6px;
            top: 0;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: var(--dark-green);
        }

        /* Values grid */
        .value-item {
            background: rgba(113, 178, 128, 0.1);
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }

        .value-item:hover {
            background: rgba(113, 178, 128, 0.2);
            transform: translateY(-5px);
        }

        /* Contact form */
        .contact-input {
            border: 2px solid #e5e7eb;
            transition: all 0.3s ease;
        }

        .contact-input:focus {
            border-color: var(--light-green);
            box-shadow: 0 0 0 3px rgba(113, 178, 128, 0.1);
        }

        /* Testimonial cards */
        .testimonial-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            position: relative;
        }

        .testimonial-card::before {
            content: '"';
            position: absolute;
            top: -20px;
            left: 20px;
            font-size: 5rem;
            color: var(--light-green);
            opacity: 0.2;
            font-family: Georgia, serif;
        }
    </style>
</head>
<body>
    <!-- Fixed Navigation -->
    <nav class="fixed-nav">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Logo -->
                <a href="index.php" class="flex items-center space-x-2 text-white hover:text-[#9CCB86] transition-colors">
                    <i class="fas fa-globe text-xl"></i>
                    <span class="text-xl font-bold"> News Hub</span>
                </a>

                <!-- Navigation Controls -->
                <div class="flex items-center space-x-4">
                    <!-- Back Button -->
                    <a href="index.php" 
                       class="flex items-center space-x-2 bg-white/10 hover:bg-white/20 text-white px-4 py-2 rounded-full transition-colors">
                        <i class="fas fa-arrow-left"></i>
                        <span>Back to News</span>
                    </a>

                    <!-- User Menu / Login Button -->
                    <?php if (!$is_guest): ?>
                        <div class="relative group">
                            <button class="flex items-center space-x-2">
                                <div class="w-8 h-8 rounded-full bg-gradient-to-br from-[#71B280] to-[#9CCB86] flex items-center justify-center text-white font-semibold">
                                    <?= strtoupper(substr($user_name ?? 'U', 0, 1)) ?>
                                </div>
                            </button>
                            <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-2 z-50 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200">
                                <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-user mr-2"></i> Profile
                                </a>
                                <a href="my-bookmarks.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-bookmark mr-2"></i> Bookmarks
                                </a>
                                <a href="reading-history.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-history mr-2"></i> History
                                </a>
                                <div class="border-t border-gray-100 mt-2 pt-2">
                                    <a href="logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-gray-50">
                                        <i class="fas fa-sign-out-alt mr-2"></i> Logout
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="register.php" 
                           class="bg-gradient-to-r from-[#71B280] to-[#9CCB86] text-white px-6 py-2 rounded-full hover:shadow-lg transition-all duration-200">
                            <i class="fas fa-user-plus mr-2"></i> Create Account
                        </a>
                        <a href="login.php" 
                           class="bg-white/10 backdrop-blur-sm text-white px-6 py-2 rounded-full hover:bg-white/20 transition-all duration-200">
                            <i class="fas fa-sign-in-alt mr-2"></i> Login
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <div class="content-wrapper">
        <!-- Hero Section -->
        <div class="mb-12">
            <div class="bg-gradient-to-r from-[#134E5E] to-[#71B280] rounded-2xl p-8 md:p-12 text-white card-shadow animate-fadeIn">
                <div class="max-w-4xl mx-auto text-center">
                    <h1 class="text-4xl md:text-5xl font-bold mb-6">About News Hub</h1>
                    <p class="text-xl text-white/90 mb-8 max-w-3xl mx-auto">
                        Your trusted destination for authentic, timely, and insightful news from around the world. 
                        We're committed to delivering journalism that matters.
                    </p>
                    <div class="flex flex-wrap justify-center gap-6">
                        <div class="text-center">
                            <div class="stat-number"><?= number_format($total_articles) ?>+</div>
                            <p class="text-white/80">Articles Published</p>
                        </div>
                        <div class="text-center">
                            <div class="stat-number"><?= number_format($total_users) ?>+</div>
                            <p class="text-white/80">Active Readers</p>
                        </div>
                        <div class="text-center">
                            <div class="stat-number"><?= $total_categories ?></div>
                            <p class="text-white/80">Categories</p>
                        </div>
                        <div class="text-center">
                            <div class="stat-number">24/7</div>
                            <p class="text-white/80">News Coverage</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Main Content -->
            <div class="lg:col-span-2">
                <!-- Our Mission -->
                <div class="bg-white rounded-2xl p-8 card-shadow animate-fadeIn mb-8">
                    <div class="flex items-center mb-6">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-[#134E5E] to-[#71B280] flex items-center justify-center text-white mr-4">
                            <i class="fas fa-bullseye text-xl"></i>
                        </div>
                        <h2 class="text-2xl font-bold text-gray-900">Our Mission</h2>
                    </div>
                    <p class="text-gray-700 mb-6 text-lg leading-relaxed">
                        At News Hub, our mission is to simplify the news reading experience while maintaining 
                        journalistic integrity. We believe everyone deserves access to accurate, unbiased information 
                        presented in a clean, accessible format.
                    </p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="bg-[#F0F7F1] rounded-xl p-6">
                            <div class="flex items-center mb-4">
                                <div class="w-10 h-10 rounded-lg bg-[#134E5E] flex items-center justify-center text-white mr-3">
                                    <i class="fas fa-check"></i>
                                </div>
                                <h3 class="font-bold text-gray-900">Accuracy First</h3>
                            </div>
                            <p class="text-gray-600">Every story undergoes rigorous fact-checking before publication.</p>
                        </div>
                        <div class="bg-[#F0F7F1] rounded-xl p-6">
                            <div class="flex items-center mb-4">
                                <div class="w-10 h-10 rounded-lg bg-[#134E5E] flex items-center justify-center text-white mr-3">
                                    <i class="fas fa-eye"></i>
                                </div>
                                <h3 class="font-bold text-gray-900">Transparency</h3>
                            </div>
                            <p class="text-gray-600">Clear sourcing and attribution for all our content.</p>
                        </div>
                    </div>
                </div>

                <!-- Our Story -->
                <div class="bg-white rounded-2xl p-8 card-shadow animate-fadeIn mb-8">
                    <div class="flex items-center mb-6">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-[#134E5E] to-[#71B280] flex items-center justify-center text-white mr-4">
                            <i class="fas fa-book text-xl"></i>
                        </div>
                        <h2 class="text-2xl font-bold text-gray-900">Our Story</h2>
                    </div>
                    <div class="space-y-8">
                        <div class="timeline-item">
                            <div class="bg-[#F0F7F1] rounded-xl p-6">
                                <h3 class="font-bold text-xl text-[#134E5E] mb-2">2022 - The Beginning</h3>
                                <p class="text-gray-700 mb-3">
                                    News Hub was founded by a team of journalists and technologists who saw 
                                    the need for a better news reading experience online.
                                </p>
                                <div class="flex items-center text-gray-600">
                                    <i class="fas fa-calendar-alt mr-2"></i>
                                    <span>March 2022</span>
                                </div>
                            </div>
                        </div>
                        <div class="timeline-item">
                            <div class="bg-[#F0F7F1] rounded-xl p-6">
                                <h3 class="font-bold text-xl text-[#134E5E] mb-2">2023 - Platform Launch</h3>
                                <p class="text-gray-700 mb-3">
                                    We launched our platform with 5 categories and a commitment to quality over quantity. 
                                    Our bookmarking feature quickly became a user favorite.
                                </p>
                                <div class="flex items-center text-gray-600">
                                    <i class="fas fa-calendar-alt mr-2"></i>
                                    <span>January 2023</span>
                                </div>
                            </div>
                        </div>
                        <div class="timeline-item">
                            <div class="bg-[#F0F7F1] rounded-xl p-6">
                                <h3 class="font-bold text-xl text-[#134E5E] mb-2">2026 - Growth & Expansion</h3>
                                <p class="text-gray-700 mb-3">
                                    Expanded to 10+ categories, introduced personalized recommendations, and reached 
                                    thousands of daily readers. Our community continues to grow.
                                </p>
                                <div class="flex items-center text-gray-600">
                                    <i class="fas fa-calendar-alt mr-2"></i>
                                    <span>Present Day</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Our Values -->
                <div class="bg-white rounded-2xl p-8 card-shadow animate-fadeIn mb-8">
                    <div class="flex items-center mb-8">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-[#134E5E] to-[#71B280] flex items-center justify-center text-white mr-4">
                            <i class="fas fa-heart text-xl"></i>
                        </div>
                        <h2 class="text-2xl font-bold text-gray-900">Our Values</h2>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="value-item">
                            <div class="flex items-center mb-4">
                                <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-[#134E5E] to-[#71B280] flex items-center justify-center text-white mr-3">
                                    <i class="fas fa-shield-alt"></i>
                                </div>
                                <h3 class="font-bold text-gray-900">Integrity</h3>
                            </div>
                            <p class="text-gray-600">We stand by our reporting and maintain ethical standards in all our journalism.</p>
                        </div>
                        <div class="value-item">
                            <div class="flex items-center mb-4">
                                <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-[#134E5E] to-[#71B280] flex items-center justify-center text-white mr-3">
                                    <i class="fas fa-users"></i>
                                </div>
                                <h3 class="font-bold text-gray-900">Community</h3>
                            </div>
                            <p class="text-gray-600">Our readers are at the heart of everything we do. We listen and evolve based on your feedback.</p>
                        </div>
                        <div class="value-item">
                            <div class="flex items-center mb-4">
                                <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-[#134E5E] to-[#71B280] flex items-center justify-center text-white mr-3">
                                    <i class="fas fa-lightbulb"></i>
                                </div>
                                <h3 class="font-bold text-gray-900">Innovation</h3>
                            </div>
                            <p class="text-gray-600">We continuously improve our platform to enhance your news reading experience.</p>
                        </div>
                        <div class="value-item">
                            <div class="flex items-center mb-4">
                                <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-[#134E5E] to-[#71B280] flex items-center justify-center text-white mr-3">
                                    <i class="fas fa-globe"></i>
                                </div>
                                <h3 class="font-bold text-gray-900">Diversity</h3>
                            </div>
                            <p class="text-gray-600">We cover stories from diverse perspectives and voices from around the world.</p>
                        </div>
                    </div>
                </div>

                <!-- Contact Section -->
                <div class="bg-white rounded-2xl p-8 card-shadow animate-fadeIn">
                    <div class="flex items-center mb-8">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-[#134E5E] to-[#71B280] flex items-center justify-center text-white mr-4">
                            <i class="fas fa-envelope text-xl"></i>
                        </div>
                        <h2 class="text-2xl font-bold text-gray-900">Get In Touch</h2>
                    </div>
                    <form class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-gray-700 mb-2 font-medium">Your Name</label>
                                <input type="text" 
                                       class="w-full contact-input px-4 py-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#71B280]"
                                       placeholder="John Doe">
                            </div>
                            <div>
                                <label class="block text-gray-700 mb-2 font-medium">Your Email</label>
                                <input type="email" 
                                       class="w-full contact-input px-4 py-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#71B280]"
                                       placeholder="john@example.com">
                            </div>
                        </div>
                        <div>
                            <label class="block text-gray-700 mb-2 font-medium">Subject</label>
                            <input type="text" 
                                   class="w-full contact-input px-4 py-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#71B280]"
                                   placeholder="How can we help you?">
                        </div>
                        <div>
                            <label class="block text-gray-700 mb-2 font-medium">Message</label>
                            <textarea 
                                class="w-full contact-input px-4 py-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#71B280] h-40"
                                placeholder="Your message here..."></textarea>
                        </div>
                        <button type="submit"
                                class="bg-gradient-to-r from-[#134E5E] to-[#71B280] text-white px-8 py-3 rounded-xl hover:shadow-lg transition-all duration-200">
                            <i class="fas fa-paper-plane mr-2"></i> Send Message
                        </button>
                    </form>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="lg:col-span-1">
                <!-- Features Card -->
                <div class="bg-white rounded-2xl p-6 card-shadow sticky top-24 animate-fadeIn mb-8">
                    <h3 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                        <i class="fas fa-star text-[#71B280] mr-2"></i>
                        Why Choose Us
                    </h3>
                    <div class="space-y-4">
                        <div class="flex items-start space-x-3">
                            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-[#71B280] to-[#9CCB86] flex items-center justify-center text-white flex-shrink-0">
                                <i class="fas fa-bolt"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-800">Fast & Reliable</h4>
                                <p class="text-sm text-gray-600">Get breaking news as it happens</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-3">
                            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-[#71B280] to-[#9CCB86] flex items-center justify-center text-white flex-shrink-0">
                                <i class="fas fa-filter"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-800">Smart Categorization</h4>
                                <p class="text-sm text-gray-600">Find exactly what you're looking for</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-3">
                            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-[#71B280] to-[#9CCB86] flex items-center justify-center text-white flex-shrink-0">
                                <i class="fas fa-bookmark"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-800">Personal Bookmarks</h4>
                                <p class="text-sm text-gray-600">Save articles for later reading</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-3">
                            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-[#71B280] to-[#9CCB86] flex items-center justify-center text-white flex-shrink-0">
                                <i class="fas fa-mobile-alt"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-800">Mobile Optimized</h4>
                                <p class="text-sm text-gray-600">Read comfortably on any device</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Team Card
                <div class="bg-white rounded-2xl p-6 card-shadow animate-fadeIn mb-8">
                    <h3 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                        <i class="fas fa-users text-[#71B280] mr-2"></i>
                        Meet Our Team
                    </h3>
                    <div class="space-y-6">
                        <div class="team-card">
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 rounded-full overflow-hidden bg-gradient-to-br from-[#71B280] to-[#9CCB86] team-img">
                                    <div class="w-full h-full flex items-center justify-center text-white font-bold">SD</div>
                                </div>
                                <div>
                                    <h4 class="font-bold text-gray-800">Sarah Davis</h4>
                                    <p class="text-sm text-gray-600">Editor-in-Chief</p>
                                </div>
                            </div>
                        </div>
                        <div class="team-card">
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 rounded-full overflow-hidden bg-gradient-to-br from-[#71B280] to-[#9CCB86] team-img">
                                    <div class="w-full h-full flex items-center justify-center text-white font-bold">MJ</div>
                                </div>
                                <div>
                                    <h4 class="font-bold text-gray-800">Michael Johnson</h4>
                                    <p class="text-sm text-gray-600">Tech Lead</p>
                                </div>
                            </div>
                        </div>
                        <div class="team-card">
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 rounded-full overflow-hidden bg-gradient-to-br from-[#71B280] to-[#9CCB86] team-img">
                                    <div class="w-full h-full flex items-center justify-center text-white font-bold">EC</div>
                                </div>
                                <div>
                                    <h4 class="font-bold text-gray-800">Emma Chen</h4>
                                    <p class="text-sm text-gray-600">News Editor</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
 -->
                <!-- Testimonials 
                <div class="bg-white rounded-2xl p-6 card-shadow animate-fadeIn mb-8">
                    <h3 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                        <i class="fas fa-comment text-[#71B280] mr-2"></i>
                        What Readers Say
                    </h3>
                    <div class="space-y-6">
                        <div class="testimonial-card">
                            <div class="flex items-center mb-4">
                                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-[#71B280] to-[#9CCB86] flex items-center justify-center text-white font-bold mr-3">
                                    AR
                                </div>
                                <div>
                                    <h4 class="font-bold text-gray-800">Alex Rivera</h4>
                                    <p class="text-xs text-gray-600">Daily Reader</p>
                                </div>
                            </div>
                            <p class="text-gray-700 italic">
                                "The clean interface and smart categorization make it my go-to news source. Bookmark feature is brilliant!"
                            </p>
                        </div>
                        <div class="testimonial-card">
                            <div class="flex items-center mb-4">
                                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-[#71B280] to-[#9CCB86] flex items-center justify-center text-white font-bold mr-3">
                                    JP
                                </div>
                                <div>
                                    <h4 class="font-bold text-gray-800">Jessica Park</h4>
                                    <p class="text-xs text-gray-600">Tech Journalist</p>
                                </div>
                            </div>
                            <p class="text-gray-700 italic">
                                "As a journalist, I appreciate the commitment to accuracy and transparency. A trustworthy platform."
                            </p>
                        </div>
                    </div>
                </div>
-->
                <!-- Newsletter -->
                <div class="bg-gradient-to-br from-[#134E5E] to-[#71B280] rounded-2xl p-6 card-shadow text-white animate-fadeIn">
                    <h3 class="text-xl font-bold mb-4">Stay Updated</h3>
                    <p class="text-white/80 mb-4">Subscribe to our newsletter for updates and special features</p>
                    <form class="space-y-3">
                        <input type="email" 
                               placeholder="Your email address"
                               class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-xl text-white placeholder-white/60 focus:outline-none focus:ring-2 focus:ring-white/30">
                        <button type="submit"
                                class="w-full bg-white text-[#134E5E] font-semibold py-3 rounded-xl hover:bg-gray-100 transition-all duration-200">
                            Subscribe Now
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- FAQ Section -->
        <div class="mt-12 bg-white rounded-2xl p-8 card-shadow animate-fadeIn">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 text-center">Frequently Asked Questions</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-gray-50 rounded-xl p-6">
                    <h3 class="font-bold text-gray-900 mb-3 flex items-center">
                        <i class="fas fa-question-circle text-[#71B280] mr-2"></i>
                        How many articles can I read for free?
                    </h3>
                    <p class="text-gray-700">
                        Guests can read up to 15 articles per session. Registered users get unlimited access to all articles.
                    </p>
                </div>
                <div class="bg-gray-50 rounded-xl p-6">
                    <h3 class="font-bold text-gray-900 mb-3 flex items-center">
                        <i class="fas fa-question-circle text-[#71B280] mr-2"></i>
                        Is the news content updated regularly?
                    </h3>
                    <p class="text-gray-700">
                        Yes! We update our news content 24/7 to bring you the latest developments as they happen.
                    </p>
                </div>
                <div class="bg-gray-50 rounded-xl p-6">
                    <h3 class="font-bold text-gray-900 mb-3 flex items-center">
                        <i class="fas fa-question-circle text-[#71B280] mr-2"></i>
                        Can I suggest news topics or categories?
                    </h3>
                    <p class="text-gray-700">
                        Absolutely! We welcome suggestions from our readers. Use the contact form above to share your ideas.
                    </p>
                </div>
                <div class="bg-gray-50 rounded-xl p-6">
                    <h3 class="font-bold text-gray-900 mb-3 flex items-center">
                        <i class="fas fa-question-circle text-[#71B280] mr-2"></i>
                        How do I reset my password?
                    </h3>
                    <p class="text-gray-700">
                        Visit the login page and click "Forgot Password". We'll send you a reset link to your registered email.
                    </p>
                </div>
            </div>
        </div>

        <!-- Footer 
        <?php include 'footer.php'; ?>-->
        
    </div>

    <script>
        // Smooth scrolling for navigation
        document.addEventListener('DOMContentLoaded', function() {
            // Add smooth scrolling to all internal links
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

            // Animate counters
            const statNumbers = document.querySelectorAll('.stat-number');
            statNumbers.forEach(stat => {
                const originalText = stat.textContent;
                const numberMatch = originalText.match(/\d+/);
                if (numberMatch) {
                    const targetNumber = parseInt(numberMatch[0]);
                    stat.textContent = '0';
                    
                    let currentNumber = 0;
                    const increment = targetNumber / 100;
                    const timer = setInterval(() => {
                        currentNumber += increment;
                        if (currentNumber >= targetNumber) {
                            clearInterval(timer);
                            stat.textContent = originalText;
                        } else {
                            stat.textContent = Math.floor(currentNumber).toLocaleString();
                        }
                    }, 20);
                }
            });

            // Form submission handling
            const contactForm = document.querySelector('form');
            if (contactForm) {
                contactForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    // Simple validation
                    const inputs = this.querySelectorAll('input[required], textarea[required]');
                    let isValid = true;
                    
                    inputs.forEach(input => {
                        if (!input.value.trim()) {
                            input.classList.add('border-red-500');
                            isValid = false;
                        } else {
                            input.classList.remove('border-red-500');
                        }
                    });
                    
                    if (isValid) {
                        // In a real application, you would send this data to your server
                        alert('Thank you for your message! We\'ll get back to you soon.');
                        this.reset();
                    } else {
                        alert('Please fill in all required fields.');
                    }
                });
            }

            // Newsletter form
            const newsletterForm = document.querySelector('.bg-gradient-to-br form');
            if (newsletterForm) {
                newsletterForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const emailInput = this.querySelector('input[type="email"]');
                    
                    if (emailInput.value.trim()) {
                        alert('Thank you for subscribing to our newsletter!');
                        emailInput.value = '';
                    }
                });
            }

            // Add hover effects to team cards
            const teamCards = document.querySelectorAll('.team-card');
            teamCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });

        // Toast notification function
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `fixed top-4 right-4 z-50 px-6 py-3 rounded-lg shadow-lg text-white font-medium flex items-center gap-2 transition-all duration-300 transform translate-x-full`;
            
            // Set background color based on type
            if (type === 'error') {
                toast.style.backgroundColor = '#dc2626';
            } else if (type === 'warning') {
                toast.style.backgroundColor = '#f59e0b';
            } else if (type === 'info') {
                toast.style.backgroundColor = '#3b82f6';
            } else {
                toast.style.backgroundColor = '#134E5E';
            }
            
            // Add icon
            let icon = 'check-circle';
            if (type === 'error') icon = 'exclamation-circle';
            if (type === 'warning') icon = 'exclamation-triangle';
            if (type === 'info') icon = 'info-circle';
            
            toast.innerHTML = `
                <i class="fas fa-${icon}"></i>
                <span>${message}</span>
            `;
            
            document.body.appendChild(toast);
            
            // Show toast
            setTimeout(() => {
                toast.style.transform = 'translateX(0)';
            }, 10);
            
            // Hide after 3 seconds
            setTimeout(() => {
                toast.style.transform = 'translateX(100%)';
                setTimeout(() => {
                    toast.remove();
                }, 300);
            }, 3000);
        }
    </script>
</body>
</html>