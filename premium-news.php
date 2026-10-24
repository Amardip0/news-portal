<?php
session_start();
require 'admin/config.php';

if (empty($_SESSION['user_id'])) {
    header("Location: guest-index.php");
    exit;
}

// Get user info
$user_id = $_SESSION['user_id'];
$user_query = $conn->prepare("SELECT name, email, is_premium FROM users WHERE id = ?");
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user_result = $user_query->get_result();
$user = $user_result->fetch_assoc();

// Check if user is premium
if (!$user['is_premium']) {
    // Store where they wanted to go
    $_SESSION['redirect_to'] = 'premium-news.php';
    header("Location: premium.php");
    exit;
}

// Rest of your code continues normally...

// Create a session-based seed for consistent random ordering
if (!isset($_SESSION['premium_random_seed'])) {
    $_SESSION['premium_random_seed'] = mt_rand(1, 1000000);
}
$premium_random_seed = $_SESSION['premium_random_seed'];

// Fetch category from URL if clicked
$selected_category = $_GET['cat'] ?? null;
$search_query = $_GET['search'] ?? '';

// Calculate offset for pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 35;
$offset = ($page - 1) * $limit;

// Build query for premium news
$where_conditions = ["status = 'published'", "is_premium = 1"];
$params = [];
$types = '';

if ($selected_category && $selected_category !== 'All') {
    $where_conditions[] = "category = ?";
    $params[] = $selected_category;
    $types .= 's';
}

if (!empty($search_query)) {
    $where_conditions[] = "(title LIKE ? OR content LIKE ? OR category LIKE ? OR author LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
    $types .= 'ssss';
}

$query = "SELECT * FROM news WHERE " . implode(" AND ", $where_conditions);

// ALWAYS RANDOM ORDER for premium news
$query .= " ORDER BY RAND($premium_random_seed) LIMIT $limit OFFSET $offset";

// Prepare and execute the query
if (!empty($params)) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $premium_res = $stmt->get_result();
} else {
    $premium_res = $conn->query($query);
}

// Get total premium news count
$count_query = "SELECT COUNT(*) as total FROM news WHERE status = 'published' AND is_premium = 1";
if ($selected_category && $selected_category !== 'All') {
    $count_query .= " AND category = '" . $conn->real_escape_string($selected_category) . "'";
}
if (!empty($search_query)) {
    $search_escaped = $conn->real_escape_string($search_query);
    $count_query .= " AND (title LIKE '%$search_escaped%' OR content LIKE '%$search_escaped%' OR category LIKE '%$search_escaped%' OR author LIKE '%$search_escaped%')";
}

$count_result = $conn->query($count_query);
$total_news_data = $count_result->fetch_assoc();
$total_premium_news = $total_news_data['total'];
$total_pages = ceil($total_premium_news / $limit);

// Get user's bookmarked news
$bookmarked_news = [];
$bookmark_stmt = $conn->prepare("SELECT news_id FROM bookmarks WHERE user_id = ?");
$bookmark_stmt->bind_param("i", $_SESSION['user_id']);
$bookmark_stmt->execute();
$bookmark_result = $bookmark_stmt->get_result();
while ($row = $bookmark_result->fetch_assoc()) {
    $bookmarked_news[] = $row['news_id'];
}
$total_bookmarks = count($bookmarked_news);

// Get trending premium news
$trending_query = "
    SELECT n.*, 
           (SELECT COUNT(*) FROM views WHERE news_id = n.id) as view_count,
           (SELECT COUNT(*) FROM bookmarks WHERE news_id = n.id) as bookmark_count
    FROM news n
    WHERE n.status = 'published' AND n.is_premium = 1
    ORDER BY view_count DESC, bookmark_count DESC
    LIMIT 6
";
$trending_res = $conn->query($trending_query);

// Get premium categories
$categories_query = "
    SELECT DISTINCT category, COUNT(*) as count 
    FROM news 
    WHERE status = 'published' AND is_premium = 1 
    GROUP BY category 
    ORDER BY category ASC
";
$categories_res = $conn->query($categories_query);

// Get all categories for sidebar (including non-premium)
$all_categories_query = "
    SELECT DISTINCT category, COUNT(*) as count 
    FROM news 
    WHERE status = 'published' 
    GROUP BY category 
    ORDER BY category ASC
";
$all_categories_res = $conn->query($all_categories_query);

// Get random premium news for sidebar
$random_premium_query = "
    SELECT n.* 
    FROM news n
    WHERE n.status = 'published' AND n.is_premium = 1
    ORDER BY RAND()
    LIMIT 6
";
$random_premium_res = $conn->query($random_premium_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium News Hub - Exclusive Content</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            --gold-gradient: linear-gradient(135deg, #FFD700 0%, #FFA500 100%);
            --premium-gradient: linear-gradient(135deg, #134E5E 0%, #FFD700 100%);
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

        .gold-gradient-text {
            background: var(--gold-gradient);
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

        .premium-card-shadow {
            box-shadow: 0 10px 40px rgba(255, 215, 0, 0.2);
        }

        .hover-lift {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .hover-lift:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(19, 78, 94, 0.15);
        }

        .premium-hover-lift:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(255, 215, 0, 0.25);
        }

        /* Premium Badge */
        .premium-badge {
            background: var(--gold-gradient);
            color: #856404;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            position: absolute;
            top: 10px;
            right: 10px;
            z-index: 5;
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3);
        }

        .premium-tag {
            background: var(--gold-gradient);
            color: #856404;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .premium-header {
            background: linear-gradient(135deg, #134E5E 0%, #2E8B57 50%, #FFD700 100%);
        }

        /* Back to Top Button */
        #backToTop {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 999;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--premium-gradient);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 25px rgba(19, 78, 94, 0.4);
            opacity: 0;
            visibility: hidden;
            transition: all 0.4s ease;
            cursor: pointer;
        }

        #backToTop.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        #backToTop:hover {
            transform: translateY(-5px) scale(1.1);
            box-shadow: 0 15px 35px rgba(113, 178, 128, 0.5);
        }

        #backToTop i {
            font-size: 1.5rem;
        }

        /* Fixed Header */
        .header-fixed {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
            backdrop-filter: blur(10px);
            background-color: rgba(19, 78, 94, 0.95);
            border-bottom: 2px solid rgba(113, 178, 128, 0.3);
        }

        /* Fixed Sidebar */
        .sidebar-fixed {
            position: fixed;
            top: 64px;
            left: 0;
            height: calc(100vh - 64px);
            width: 280px;
            overflow-y: auto;
            z-index: 90;
            transition: transform 0.3s ease;
            background: linear-gradient(to bottom, #134E5E, #0f3a47);
        }

        .content-with-fixed {
            margin-left: 280px;
            margin-top: 64px;
            min-height: calc(100vh - 64px);
            transition: margin-left 0.3s ease;
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--light-bg);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--light-green);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--dark-green);
        }

        /* Animation classes */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate-fadeIn {
            animation: fadeIn 0.5s ease-out;
        }

        /* Loading spinner */
        .loading-spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid var(--light-green);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Pagination styles */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 40px;
            flex-wrap: wrap;
        }
        
        .page-link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: white;
            color: var(--dark-green);
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 1px solid rgba(19, 78, 94, 0.1);
        }
        
        .page-link:hover {
            background: var(--light-green);
            color: white;
            transform: translateY(-2px);
        }
        
        .page-link.active {
            background: var(--premium-gradient);
            color: white;
            border: none;
        }
        
        .page-link.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        /* Random Shuffle Button */
        .shuffle-btn {
            background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%);
            color: #856404;
            border: none;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .shuffle-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(255, 215, 0, 0.3);
        }
        
        .shuffle-btn:active {
            transform: translateY(0);
        }

        /* Mobile sidebar styles */
        @media (max-width: 768px) {
            .sidebar-fixed {
                transform: translateX(-100%);
                position: fixed;
                top: 64px;
                left: 0;
                height: calc(100vh - 64px);
                width: 280px;
                z-index: 90;
            }
            
            .sidebar-fixed.mobile-open {
                transform: translateX(0);
            }
            
            .content-with-fixed {
                margin-left: 0;
                margin-top: 64px;
            }
            
            .mobile-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background-color: rgba(0, 0, 0, 0.5);
                z-index: 80;
            }
            
            .mobile-overlay.active {
                display: block;
            }
        }

        /* Line clamp utilities */
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .line-clamp-3 {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        /* Bookmark icon styles */
        .bookmark-btn i.fa-bookmark {
            transition: all 0.3s ease;
        }
        
        .bookmark-btn .bookmarked {
            color: #FFD700 !important;
        }

        /* Premium article glow */
        .premium-glow {
            position: relative;
        }

        .premium-glow::before {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            background: linear-gradient(45deg, #FFD700, #FFA500, #FFD700, #FFA500);
            border-radius: 24px;
            z-index: -1;
            opacity: 0.3;
            animation: glow 2s linear infinite;
        }

        @keyframes glow {
            0% { opacity: 0.3; }
            50% { opacity: 0.5; }
            100% { opacity: 0.3; }
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Fixed Header -->
    <div class="header-fixed">
        <nav class="premium-header text-white shadow-lg">
            <div class="container mx-auto px-4 py-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-4">
                        <div class="flex items-center space-x-2">
                            <a href="premium-news.php" class="flex items-center space-x-2 hover:opacity-80 transition">
                                <i class="fas fa-crown w-6 h-6 text-yellow-300"></i>
                                <h1 class="text-xl font-bold">Premium News Hub</h1>
                            </a>
                        </div>
                        <div class="hidden md:flex space-x-1">
                            <a href="index.php" 
                               class="px-3 py-1 rounded-full text-sm transition-colors duration-200 hover:bg-[#71B280]/20">
                                <i class="fas fa-home mr-1"></i> Home
                            </a>
                            <a href="premium-news.php" 
                               class="px-3 py-1 rounded-full text-sm transition-colors duration-200 bg-[#71B280]/30 shadow-md">
                                Premium News
                            </a>
                        </div>
                    </div>

                    <div class="flex items-center space-x-4">
                        <!-- Search Bar -->
                        <div class="relative hidden md:block">
                            <input type="text" 
                                   name="search" 
                                   id="searchInput"
                                   value="<?= htmlspecialchars($search_query) ?>" 
                                   placeholder="Search premium news..." 
                                   class="bg-white/10 text-white placeholder-white/70 px-4 py-2 rounded-full focus:outline-none focus:ring-2 focus:ring-yellow-300 pl-10 w-64"
                                   autocomplete="off">
                            <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-white/70 w-4 h-4"></i>
                        </div>

                        <!-- User Profile -->
                        <div class="relative group">
                            <button class="flex items-center space-x-2 focus:outline-none">
                                <div class="w-9 h-9 rounded-full bg-gradient-to-br from-yellow-300 to-yellow-500 flex items-center justify-center text-white font-semibold shadow-md">
                                    <i class="fas fa-crown w-4 h-4"></i>
                                </div>
                                <span class="hidden md:inline text-sm font-medium"><?= htmlspecialchars($user['name'] ?? 'User') ?></span>
                                <i class="fas fa-chevron-down w-4 h-4 hidden md:block"></i>
                            </button>
                            
                            <!-- Dropdown Menu -->
                            <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-2 z-50 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200">
                                <div class="px-4 py-3 border-b border-gray-100">
                                    <p class="text-sm font-semibold text-gray-800"><?= htmlspecialchars($user['name'] ?? 'User') ?></p>
                                    <p class="text-xs text-gray-600 truncate"><?= htmlspecialchars($user['email'] ?? '') ?></p>
                                    <span class="premium-tag mt-1 static text-xs">
                                        <i class="fas fa-crown"></i> PREMIUM
                                    </span>
                                </div>
                                <a href="index.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-home mr-2"></i> Home
                                </a>
                                <a href="premium-news.php" class="block px-4 py-2 text-sm text-yellow-600 hover:bg-gray-50 font-bold">
                                    <i class="fas fa-crown mr-2"></i> Premium News
                                </a>
                                <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-user mr-2"></i> Profile
                                </a>
                                <a href="bookmarks.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-bookmark mr-2"></i> Bookmarks (<?= $total_bookmarks ?>)
                                </a>
                                <a href="premium.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-gem mr-2"></i> Premium Status
                                </a>
                                <div class="border-t border-gray-100 mt-2 pt-2">
                                    <button type="button" onclick="window.location.href='logout.php'" 
                                            class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-gray-50">
                                        <i class="fas fa-sign-out-alt mr-2"></i> Logout
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Mobile Search -->
                <div class="mt-3 md:hidden">
                    <div class="relative">
                        <input type="text" 
                               name="search" 
                               id="mobileSearchInput"
                               value="<?= htmlspecialchars($search_query) ?>" 
                               placeholder="Search premium news..." 
                               class="w-full bg-white/10 text-white placeholder-white/70 px-4 py-2 rounded-full focus:outline-none focus:ring-2 focus:ring-yellow-300 pl-10"
                               autocomplete="off">
                        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-white/70 w-4 h-4"></i>
                    </div>
                </div>
            </div>
        </nav>
    </div>

    <!-- Mobile overlay for sidebar -->
    <div class="mobile-overlay" id="mobileOverlay"></div>

    <div class="flex min-h-screen">
        <!-- Fixed Sidebar -->
        <div class="sidebar-fixed" id="sidebar">
            <div class="p-4">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-bold text-white">Premium Categories</h2>
                    <button id="closeSidebar" class="md:hidden text-white">
                        <i class="fas fa-times w-5 h-5"></i>
                    </button>
                </div>
                
                <!-- All Categories Link -->
                <div class="mb-4">
                    <a href="premium-news.php"
                       class="flex items-center gap-3 p-3 rounded-lg <?= (!$selected_category) ? 'bg-[#71B280]/30 shadow-md' : 'hover:bg-[#71B280]/20' ?> transition-all duration-200 group">
                        <div class="p-2 rounded-lg bg-[#71B280]/30 group-hover:bg-[#71B280]/40 transition-all duration-200">
                            <i class="fas fa-layer-group w-4 h-4 text-white"></i>
                        </div>
                        <span class="font-medium text-white">All Premium News</span>
                    </a>
                </div>
                
                <!-- Premium Categories -->
                <ul class="space-y-2">
                    <?php while($category = $categories_res->fetch_assoc()): ?>
                    <li>
                        <a href="premium-news.php?cat=<?= urlencode($category['category']) ?>"
                           class="flex items-center justify-between gap-3 p-3 rounded-lg <?= ($selected_category==$category['category'])?'bg-[#71B280]/30 shadow-md':'' ?> hover:bg-[#71B280]/20 transition-all duration-200 group">
                            <div class="flex items-center gap-3">
                                <div class="p-2 rounded-lg bg-[#71B280]/30 group-hover:bg-[#71B280]/40 transition-all duration-200">
                                    <i class="fas fa-folder w-4 h-4 text-white"></i>
                                </div>
                                <span class="font-medium text-white"><?= htmlspecialchars($category['category']) ?></span>
                            </div>
                            <span class="text-xs bg-yellow-500 text-yellow-900 px-2 py-1 rounded-full">
                                <?= $category['count'] ?>
                            </span>
                        </a>
                    </li>
                    <?php endwhile; ?>
                </ul>
                
                <!-- Premium Features Section -->
                <div class="mt-8 pt-6 border-t border-[#71B280]/30">
                    <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                        <i class="fas fa-crown mr-2 text-yellow-300"></i>
                        Premium Benefits
                    </h3>
                    <div class="space-y-2">
                        <div class="flex items-center text-white/80 text-sm">
                            <i class="fas fa-check text-green-400 mr-2 w-4 h-4"></i>
                            <span>Exclusive Premium Articles</span>
                        </div>
                        <div class="flex items-center text-white/80 text-sm">
                            <i class="fas fa-check text-green-400 mr-2 w-4 h-4"></i>
                            <span>Ad-Free Experience</span>
                        </div>
                        <div class="flex items-center text-white/80 text-sm">
                            <i class="fas fa-check text-green-400 mr-2 w-4 h-4"></i>
                            <span>Early Access to Content</span>
                        </div>
                        <div class="flex items-center text-white/80 text-sm">
                            <i class="fas fa-check text-green-400 mr-2 w-4 h-4"></i>
                            <span>Premium Support</span>
                        </div>
                    </div>
                </div>

                <!-- Trending Premium News -->
                <div class="mt-8 pt-6 border-t border-[#71B280]/30">
                    <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                        <i class="fas fa-fire mr-2 text-[#FF6B35]"></i>
                        Trending Premium
                    </h3>
                    <div class="space-y-3">
                        <?php while($trending = $trending_res->fetch_assoc()): ?>
                            <a href="view-news.php?id=<?= $trending['id'] ?>" class="block">
                                <div class="flex items-center space-x-3 p-3 rounded-lg hover:bg-[#71B280]/10 transition-colors duration-200">
                                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-[#FF6B35] to-[#FF4757] flex items-center justify-center">
                                        <i class="fas fa-fire w-4 h-4 text-white"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-medium text-sm text-white line-clamp-2"><?= htmlspecialchars($trending['title']) ?></p>
                                        <div class="flex items-center gap-2 mt-1">
                                            <span class="text-xs text-[#71B280]">
                                                <i class="fas fa-eye"></i> <?= $trending['view_count'] ?? 0 ?>
                                            </span>
                                            <span class="text-xs text-yellow-300">
                                                <i class="fas fa-bookmark"></i> <?= $trending['bookmark_count'] ?? 0 ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        <?php endwhile; ?>
                    </div>
                </div>

                <!-- Random Premium News -->
                <div class="mt-8 pt-6 border-t border-[#71B280]/30">
                    <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                        <i class="fas fa-random mr-2 text-[#71B280]"></i>
                        Premium Picks
                    </h3>
                    <div class="space-y-3">
                        <?php 
                        $random_premium_res->data_seek(0);
                        while($random = $random_premium_res->fetch_assoc()): 
                        ?>
                            <a href="view-news.php?id=<?= $random['id'] ?>" class="block">
                                <div class="flex items-center space-x-3 p-3 rounded-lg hover:bg-[#71B280]/10 transition-colors duration-200">
                                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-yellow-500 to-yellow-600 flex items-center justify-center">
                                        <i class="fas fa-crown w-4 h-4 text-white"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-medium text-sm text-white line-clamp-2"><?= htmlspecialchars($random['title']) ?></p>
                                        <p class="text-xs text-yellow-300 mt-1"><?= htmlspecialchars($random['category']) ?></p>
                                    </div>
                                </div>
                            </a>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content with fixed header and sidebar margins -->
        <div class="flex-1 content-with-fixed" id="mainContent">
            <div class="p-6 md:p-8">
                <!-- Mobile Menu Button -->
                <div class="md:hidden flex justify-between items-center mb-6">
                    <button id="openSidebar" class="bg-gradient-to-r from-yellow-500 to-yellow-600 text-white p-2 rounded-lg">
                        <i class="fas fa-bars w-5 h-5"></i>
                    </button>
                    <h1 class="text-xl font-bold gold-gradient-text">Premium News Hub</h1>
                </div>

                <!-- Welcome Section -->
                <div class="bg-gradient-to-r from-[#134E5E] via-yellow-600 to-yellow-500 rounded-2xl p-6 text-white mb-8 card-shadow animate-fadeIn">
                    <div class="flex flex-col md:flex-row items-center justify-between">
                        <div>
                            <h1 class="text-2xl md:text-3xl font-bold mb-2">Welcome, <?= htmlspecialchars($user['name'] ?? 'Premium Member') ?>!</h1>
                            <p class="text-white/90">
                                <?php if ($selected_category && $selected_category !== 'All'): ?>
                                    Exploring premium articles in <strong><?= htmlspecialchars($selected_category) ?></strong>
                                <?php elseif (!empty($search_query)): ?>
                                    Searching premium news for "<?= htmlspecialchars($search_query) ?>"
                                <?php else: ?>
                                    Browse exclusive premium news articles in random order
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="mt-4 md:mt-0 flex flex-col md:flex-row items-center space-y-3 md:space-y-0 md:space-x-4">
                            <div class="flex space-x-4">
                                <div class="text-center px-4 py-2 bg-white/20 rounded-xl backdrop-blur-sm">
                                    <p class="text-2xl font-bold"><?= $total_premium_news ?></p>
                                    <p class="text-sm opacity-90">Premium Articles</p>
                                </div>
                                <div class="text-center px-4 py-2 bg-white/20 rounded-xl backdrop-blur-sm">
                                    <p class="text-2xl font-bold"><?= $total_bookmarks ?></p>
                                    <p class="text-sm opacity-90">Bookmarks</p>
                                </div>
                                <div class="text-center px-4 py-2 bg-white/20 rounded-xl backdrop-blur-sm">
                                    <p class="text-2xl font-bold"><?= $total_pages ?></p>
                                    <p class="text-sm opacity-90">Pages</p>
                                </div>
                            </div>
                            <?php if(empty($search_query)): ?>
                            <button onclick="reshufflePremiumNews()" class="shuffle-btn">
                                <i class="fas fa-random"></i> Shuffle Premium
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Page Title and Results Count -->
                <div class="flex flex-col md:flex-row md:items-center justify-between mb-8">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800 mb-2" id="pageTitle">
                            <?php 
                            if (!empty($search_query)) {
                                echo "Premium Search: \"" . htmlspecialchars($search_query) . "\"";
                            } elseif ($selected_category) {
                                echo "Premium " . htmlspecialchars($selected_category) . " News";
                            } else {
                                echo "All Premium News";
                            }
                            ?>
                        </h1>
                        <p class="text-gray-600" id="pageSubtitle">
                            <?php 
                            if (!empty($search_query)) {
                                echo "Searching premium articles only";
                            } elseif ($selected_category && $selected_category !== 'All') {
                                echo "Exclusive premium content in " . htmlspecialchars($selected_category);
                            } else {
                                echo "Exclusive premium articles from all categories";
                            }
                            ?>
                        </p>
                    </div>
                    
                    <div id="resultsCount" class="mt-4 md:mt-0 inline-block bg-gradient-to-r from-yellow-100 to-yellow-50 text-yellow-800 px-4 py-2 rounded-full font-medium border border-yellow-200">
                        Showing <?= min($limit, $premium_res->num_rows) ?> of <?= $total_premium_news ?> premium articles
                        <?php if(empty($search_query)): ?>
                            <span class="ml-2 text-yellow-600">
                                <i class="fas fa-random"></i> Random
                            </span>
                        <?php endif; ?>
                        <span class="ml-2 text-yellow-600">
                            <i class="fas fa-crown"></i> Premium
                        </span>
                    </div>
                </div>

                <!-- News Grid -->
                <div id="newsGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php 
                    $premium_res->data_seek(0);
                    $counter = 0;
                    while($news = $premium_res->fetch_assoc()): 
                        $counter++;
                        $is_bookmarked = in_array($news['id'], $bookmarked_news);
                    ?>
                    <div class="bg-white rounded-2xl overflow-hidden card-shadow premium-hover-lift premium-glow animate-fadeIn" style="animation-delay: <?= $counter * 0.1 ?>s;">
                        <!-- Premium Badge -->
                        <div class="premium-badge">
                            <i class="fas fa-crown"></i> PREMIUM
                        </div>
                        
                        <!-- News Image -->
                        <?php 
                        $image_path = $news['image'];
                        if(!empty($image_path)): 
                            $web_path = $image_path;
                            if (strpos($web_path, '/') !== 0) {
                                $web_path = '/' . $web_path;
                            }
                            $web_path = preg_replace('#/+#', '/', $web_path);
                        ?>
                            <div class="relative h-48 overflow-hidden">
                                <img src="<?= htmlspecialchars($web_path) ?>" 
                                     alt="<?= htmlspecialchars($news['title']) ?>"
                                     class="w-full h-full object-cover transition-transform duration-500 hover:scale-105"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="absolute inset-0 bg-gradient-to-t from-[#134E5E]/60 to-transparent"></div>
                                <div class="w-full h-48 bg-gradient-to-br from-[#134E5E] to-yellow-600 flex items-center justify-center text-white" style="display:none;">
                                    <i class="fas fa-crown text-4xl opacity-70"></i>
                                </div>
                                <div class="absolute top-4 left-4">
                                    <span class="bg-gradient-to-r from-yellow-500 to-yellow-600 text-white text-xs font-semibold px-3 py-1 rounded-full">
                                        <?= htmlspecialchars(strtoupper($news['category'])) ?>
                                    </span>
                                </div>
                                <div class="absolute top-4 right-14">
                                    <button onclick="toggleBookmark(<?= $news['id'] ?>)" 
                                            class="bookmark-btn bg-white/20 backdrop-blur-sm p-2 rounded-full hover:bg-white/30 transition-all duration-200"
                                            id="bookmark-<?= $news['id'] ?>"
                                            data-bookmarked="<?= $is_bookmarked ? 'true' : 'false' ?>">
                                        <i class="fas fa-bookmark w-4 h-4 <?= $is_bookmarked ? 'bookmarked text-yellow-300' : 'text-white' ?>"></i>
                                    </button>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="relative h-48 bg-gradient-to-br from-[#134E5E] to-yellow-600 flex items-center justify-center text-white">
                                <i class="fas fa-crown text-4xl opacity-70"></i>
                                <div class="absolute top-4 left-4">
                                    <span class="bg-gradient-to-r from-yellow-500 to-yellow-600 text-white text-xs font-semibold px-3 py-1 rounded-full">
                                        <?= htmlspecialchars(strtoupper($news['category'])) ?>
                                    </span>
                                </div>
                                <div class="absolute top-4 right-14">
                                    <button onclick="toggleBookmark(<?= $news['id'] ?>)" 
                                            class="bookmark-btn bg-white/20 backdrop-blur-sm p-2 rounded-full hover:bg-white/30 transition-all duration-200"
                                            id="bookmark-<?= $news['id'] ?>"
                                            data-bookmarked="<?= $is_bookmarked ? 'true' : 'false' ?>">
                                        <i class="fas fa-bookmark w-4 h-4 <?= $is_bookmarked ? 'bookmarked text-yellow-300' : 'text-white' ?>"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- News Content -->
                        <div class="p-6">
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-xs text-gray-500 flex items-center">
                                    <i class="fas fa-calendar-alt w-3 h-3 mr-1"></i>
                                    <?= date('M d, Y', strtotime($news['created_at'])) ?>
                                </span>
                                <span class="text-xs text-gray-500 flex items-center">
                                    <i class="fas fa-user w-3 h-3 mr-1"></i>
                                    <?= htmlspecialchars($news['author'] ?? 'NewsHub') ?>
                                </span>
                            </div>
                            
                            <h3 class="text-lg font-bold text-gray-800 mb-3 line-clamp-2"><?= htmlspecialchars($news['title']) ?></h3>
                            <p class="text-gray-600 mb-4 text-sm line-clamp-3"><?= htmlspecialchars(substr($news['content'], 0, 120)) ?>...</p>
                            
                            <div class="flex items-center justify-between">
                                <a href="view-news.php?id=<?= $news['id'] ?>" 
                                   class="inline-flex items-center bg-gradient-to-r from-yellow-500 to-yellow-600 text-white px-4 py-2 rounded-full font-medium hover:shadow-lg transition-all duration-200">
                                    <i class="fas fa-gem mr-2"></i>
                                    Read Exclusive
                                </a>
                                <span class="text-xs bg-gradient-to-r from-yellow-100 to-yellow-200 text-yellow-800 px-2 py-1 rounded-full">
                                    <i class="fas fa-crown mr-1"></i> Premium
                                </span>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>

                    <?php if($premium_res->num_rows == 0): ?>
                        <div class="col-span-full">
                            <div class="bg-white rounded-2xl p-12 text-center card-shadow animate-fadeIn">
                                <div class="w-20 h-20 mx-auto mb-6 rounded-full bg-gradient-to-br from-yellow-100 to-yellow-50 flex items-center justify-center">
                                    <i class="fas fa-crown text-yellow-500 text-2xl"></i>
                                </div>
                                <h3 class="text-xl font-bold text-gray-800 mb-3">No premium articles found</h3>
                                <p class="text-gray-600 mb-8 max-w-md mx-auto">
                                    <?php if (!empty($search_query)): ?>
                                        We couldn't find any premium articles matching "<?= htmlspecialchars($search_query) ?>".
                                    <?php elseif ($selected_category && $selected_category !== 'All'): ?>
                                        No premium articles available in <?= htmlspecialchars($selected_category) ?> category at the moment.
                                    <?php else: ?>
                                        No premium articles are currently available. New premium content is coming soon!
                                    <?php endif; ?>
                                </p>
                                <div class="space-x-4">
                                    <a href="premium-news.php" 
                                       class="inline-flex items-center bg-gradient-to-r from-[#134E5E] to-[#71B280] text-white px-6 py-3 rounded-full font-medium hover:shadow-lg transition-all duration-200">
                                        <i class="fas fa-sync mr-2"></i>
                                        Refresh Results
                                    </a>
                                    <a href="index.php" 
                                       class="inline-flex items-center bg-gradient-to-r from-gray-600 to-gray-700 text-white px-6 py-3 rounded-full font-medium hover:shadow-lg transition-all duration-200">
                                        <i class="fas fa-newspaper mr-2"></i>
                                        Browse Regular News
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if($total_pages > 1): ?>
                <div class="pagination mt-12">
                    <?php if($page > 1): ?>
                        <a href="premium-news.php?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="page-link">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                            <a href="premium-news.php?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                               class="page-link <?= $i == $page ? 'active' : '' ?>">
                                <?= $i ?>
                            </a>
                        <?php elseif($i == $page - 3 || $i == $page + 3): ?>
                            <span class="page-link disabled">...</span>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if($page < $total_pages): ?>
                        <a href="premium-news.php?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="page-link">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Footer -->
                <footer class="mt-12 pt-8 border-t border-gray-200">
                    <div class="bg-gradient-to-r from-[#134E5E] to-yellow-600 rounded-2xl p-8 text-white">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                            <div>
                                <div class="flex items-center space-x-2 mb-4">
                                    <i class="fas fa-crown text-yellow-300"></i>
                                    <h3 class="text-xl font-bold">Premium News Hub</h3>
                                </div>
                                <p class="text-white/80 text-sm">Exclusive premium content for our valued members. Quality journalism, in-depth analysis, ad-free experience.</p>
                                <div class="mt-3 inline-flex items-center bg-gradient-to-r from-yellow-400 to-yellow-500 text-yellow-900 px-3 py-1 rounded-full text-sm font-bold">
                                    <i class="fas fa-crown mr-1"></i> Premium Member
                                </div>
                            </div>
                            <div>
                                <h4 class="font-semibold mb-4">Quick Links</h4>
                                <ul class="space-y-2 text-sm">
                                    <li><a href="index.php" class="hover:text-yellow-300 transition-colors">Home</a></li>
                                    <li><a href="premium-news.php" class="hover:text-yellow-300 transition-colors">Premium News</a></li>
                                    <li><a href="bookmarks.php" class="hover:text-yellow-300 transition-colors">Bookmarks</a></li>
                                    <li><a href="profile.php" class="hover:text-yellow-300 transition-colors">Profile</a></li>
                                </ul>
                            </div>
                            <div>
                                <h4 class="font-semibold mb-4">Premium Features</h4>
                                <ul class="space-y-2 text-sm">
                                    <li class="flex items-center">
                                        <i class="fas fa-check-circle text-yellow-300 mr-2"></i>
                                        Exclusive Premium Articles
                                    </li>
                                    <li class="flex items-center">
                                        <i class="fas fa-check-circle text-yellow-300 mr-2"></i>
                                        Ad-Free Experience
                                    </li>
                                    <li class="flex items-center">
                                        <i class="fas fa-check-circle text-yellow-300 mr-2"></i>
                                        Early Access
                                    </li>
                                    <li class="flex items-center">
                                        <i class="fas fa-check-circle text-yellow-300 mr-2"></i>
                                        Premium Support
                                    </li>
                                </ul>
                            </div>
                            <div>
                                <h4 class="font-semibold mb-4">Stats</h4>
                                <ul class="space-y-2 text-sm">
                                    <li>Premium Articles: <?= $total_premium_news ?></li>
                                    <li>Your Bookmarks: <?= $total_bookmarks ?></li>
                                    <li>Total Pages: <?= $total_pages ?></li>
                                    <li>Status: <span class="text-yellow-300">Premium Member</span></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </footer>
            </div>
        </div>
    </div>

    <!-- Back to Top Button -->
    <button id="backToTop" title="Back to Top">
        <i class="fas fa-arrow-up"></i>
    </button>
    
    <script>
        // Back to Top Button Logic
        document.addEventListener('DOMContentLoaded', function() {
            const backToTopBtn = document.getElementById('backToTop');
            
            if (!backToTopBtn) return;

            window.addEventListener('scroll', function() {
                if (window.scrollY > 700) {         
                    backToTopBtn.classList.add('show');
                } else {
                    backToTopBtn.classList.remove('show');
                }
            });

            backToTopBtn.addEventListener('click', function(e) {
                e.preventDefault();
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });
        });

        // Bookmark Function (Same as index.php)
        async function toggleBookmark(newsId) {
            const btn = document.getElementById(`bookmark-${newsId}`);
            const icon = btn.querySelector('i');
            const isCurrentlyBookmarked = btn.getAttribute('data-bookmarked') === 'true';
            
            if (btn.classList.contains('processing')) return;
            btn.classList.add('processing');
            
            btn.classList.remove('bookmark-pop');
            void btn.offsetWidth;
            btn.classList.add('bookmark-pop');
            
            if (isCurrentlyBookmarked) {
                btn.setAttribute('data-bookmarked', 'false');
                icon.classList.remove('text-yellow-300', 'bookmarked');
                icon.classList.add('text-white');
            } else {
                btn.setAttribute('data-bookmarked', 'true');
                icon.classList.add('text-yellow-300', 'bookmarked');
                icon.classList.remove('text-white');
            }
            
            try {
                const response = await fetch('bookmarks.php', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        news_id: newsId
                    })
                });

                const result = await response.json();

                if (result.status !== 'success') {
                    if (isCurrentlyBookmarked) {
                        btn.setAttribute('data-bookmarked', 'true');
                        icon.classList.add('text-yellow-300', 'bookmarked');
                        icon.classList.remove('text-white');
                    } else {
                        btn.setAttribute('data-bookmarked', 'false');
                        icon.classList.remove('text-yellow-300', 'bookmarked');
                        icon.classList.add('text-white');
                    }
                    // Show toast or alert
                    alert(result.message || 'Action failed');
                    return;
                }

                // Success - show feedback
                if (result.bookmarked) {
                    // Optional: Show success message
                } else {
                    // Optional: Show removed message
                }

                // Update bookmark count in header if needed
                const bookmarkCountElement = document.querySelector('a[href="bookmarks.php"]');
                if (bookmarkCountElement) {
                    const currentText = bookmarkCountElement.textContent;
                    const match = currentText.match(/\((\d+)\)/);
                    if (match) {
                        const currentCount = parseInt(match[1]);
                        const newCount = result.bookmarked ? currentCount + 1 : currentCount - 1;
                        bookmarkCountElement.innerHTML = bookmarkCountElement.innerHTML.replace(
                            /\(\d+\)/, 
                            `(${newCount})`
                        );
                    }
                }

            } catch (e) {
                console.error('Bookmark error:', e);
                if (isCurrentlyBookmarked) {
                    btn.setAttribute('data-bookmarked', 'true');
                    icon.classList.add('text-yellow-300', 'bookmarked');
                    icon.classList.remove('text-white');
                } else {
                    btn.setAttribute('data-bookmarked', 'false');
                    icon.classList.remove('text-yellow-300', 'bookmarked');
                    icon.classList.add('text-white');
                }
                alert('Network error occurred');
            } finally {
                setTimeout(() => {
                    btn.classList.remove('processing', 'bookmark-pop');
                }, 300);
            }
        }

        // Reshuffle Premium News Function
        async function reshufflePremiumNews() {
            try {
                // Generate new random seed
                const response = await fetch('ajax/generate_premium_seed.php');
                const data = await response.json();
                
                if (data.success) {
                    // Reload page with new seed
                    const url = new URL(window.location.href);
                    url.searchParams.set('reshuffle', Date.now());
                    window.location.href = url.toString();
                } else {
                    throw new Error('Failed to shuffle');
                }
            } catch (error) {
                console.error('Shuffle error:', error);
                alert('Failed to shuffle premium news');
            }
        }

        // Mobile sidebar functionality
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const openSidebarBtn = document.getElementById('openSidebar');
            const closeSidebarBtn = document.getElementById('closeSidebar');
            const mobileOverlay = document.getElementById('mobileOverlay');
            
            if (openSidebarBtn) {
                openSidebarBtn.addEventListener('click', function() {
                    sidebar.classList.add('mobile-open');
                    mobileOverlay.classList.add('active');
                    document.body.style.overflow = 'hidden';
                });
            }
            
            if (closeSidebarBtn) {
                closeSidebarBtn.addEventListener('click', closeSidebar);
            }
            
            if (mobileOverlay) {
                mobileOverlay.addEventListener('click', closeSidebar);
            }
            
            function closeSidebar() {
                sidebar.classList.remove('mobile-open');
                mobileOverlay.classList.remove('active');
                document.body.style.overflow = '';
            }
            
            const sidebarLinks = sidebar.querySelectorAll('a');
            sidebarLinks.forEach(link => {
                link.addEventListener('click', closeSidebar);
            });

            // Search functionality
            const searchInput = document.getElementById('searchInput');
            const mobileSearchInput = document.getElementById('mobileSearchInput');
            
            function performSearch(query) {
                if (query.trim() !== '') {
                    const url = new URL(window.location.href);
                    url.searchParams.set('search', query);
                    url.searchParams.delete('page');
                    window.location.href = url.toString();
                }
            }
            
            if (searchInput) {
                searchInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        performSearch(this.value);
                    }
                });
            }
            
            if (mobileSearchInput) {
                mobileSearchInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        performSearch(this.value);
                    }
                });
            }

            // Auto-refresh random seed after 30 minutes
            setTimeout(() => {
                fetch('ajax/refresh_premium_seed.php');
            }, 30 * 60 * 1000);
        });
    </script>
</body>
</html>