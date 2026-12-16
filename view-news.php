<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$news_id = intval($_GET['id']);
$is_guest = !isset($_SESSION['user_id']);
$user = null;

if (!$is_guest) {
    $u_stmt = $conn->prepare("SELECT id, name, email FROM users WHERE id = ?");
    $u_stmt->bind_param("i", $_SESSION['user_id']);
    $u_stmt->execute();
    $user = $u_stmt->get_result()->fetch_assoc();
    $u_stmt->close();
}

// Fetch news with author details
$stmt = $conn->prepare("
    SELECT n.*, a.name as author_name, a.email as author_email
    FROM news n
    LEFT JOIN authors a ON n.author_id = a.id
    WHERE n.id = ? AND n.status = 'published'
");
$stmt->bind_param("i", $news_id);
$stmt->execute();
$news = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$news) {
    header("Location: index.php");
    exit;
}

// For GUEST users, track viewed articles
if ($is_guest) {
    if (!isset($_SESSION['guest_id'])) {
        $_SESSION['guest_id'] = 'guest_' . uniqid();
        $_SESSION['guest_viewed_articles'] = [];
        $_SESSION['guest_view_count'] = 0;
    }

    if (!in_array($news_id, $_SESSION['guest_viewed_articles'])) {
        $_SESSION['guest_viewed_articles'][] = $news_id;
        $_SESSION['guest_view_count'] = count($_SESSION['guest_viewed_articles']);

        if ($_SESSION['guest_view_count'] > 15) {
            array_pop($_SESSION['guest_viewed_articles']);
            $_SESSION['guest_view_count'] = count($_SESSION['guest_viewed_articles']);
            header("Location: article-limit.php?id=" . $news_id);
            exit;
        }
    }
}
// === READING HISTORY & VIEW TRACKING ===
$viewer_uid = $is_guest ? 0 : (int)$_SESSION['user_id'];
if (!$is_guest) {
    $history_query = $conn->prepare("
        INSERT INTO reading_history (user_id, news_id) 
        VALUES (?, ?) 
        ON DUPLICATE KEY UPDATE read_at = CURRENT_TIMESTAMP
    ");
    if ($history_query) {
        $history_query->bind_param("ii", $viewer_uid, $news_id);
        $history_query->execute();
        $history_query->close();
    }
}

// Record view once per browser session for GET loads to keep counts accurate across all tables
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!isset($_SESSION['nh_viewed_articles'])) {
        $_SESSION['nh_viewed_articles'] = [];
    }
    if (empty($_SESSION['nh_viewed_articles'][$news_id])) {
        $_SESSION['nh_viewed_articles'][$news_id] = true;
        if ($view_ins = $conn->prepare("INSERT INTO views (user_id, news_id) VALUES (?, ?)")) {
            $view_ins->bind_param("ii", $viewer_uid, $news_id);
            $view_ins->execute();
            $view_ins->close();
        }
        if ($vc_upd = $conn->prepare("UPDATE news SET view_count = COALESCE(view_count, 0) + 1, views = COALESCE(views, 0) + 1 WHERE id = ?")) {
            $vc_upd->bind_param("i", $news_id);
            $vc_upd->execute();
            $vc_upd->close();
        }
        if (!empty($news['author_id'])) {
            $authIdTmp = (int)$news['author_id'];
            if ($av_upd = $conn->prepare("UPDATE authors SET total_views = COALESCE(total_views, 0) + 1 WHERE id = ?")) {
                $av_upd->bind_param("i", $authIdTmp);
                $av_upd->execute();
                $av_upd->close();
            }
        }
        $news['view_count'] = (int)($news['view_count'] ?? 0) + 1;
        $news['views'] = (int)($news['views'] ?? 0) + 1;
    }
}

// Get synchronized article views count
$view_stmt = $conn->prepare("SELECT COUNT(*) as view_count FROM views WHERE news_id = ?");
$view_stmt->bind_param("i", $news_id);
$view_stmt->execute();
$views_table_count = (int)($view_stmt->get_result()->fetch_assoc()['view_count'] ?? 0);
$view_stmt->close();
$views = max($views_table_count, (int)($news['view_count'] ?? 0), (int)($news['views'] ?? 0));

// Handle star rating submission (AJAX or standard POST)
$rating_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_rating'])) {
    $isAjaxRating = !empty($_POST['ajax_rating']);
    if ($is_guest) {
        if ($isAjaxRating) json_response(['success' => false, 'message' => 'Please login to rate articles.'], 401);
        $rating_message = 'Please login to rate articles.';
    } elseif (!verify_csrf()) {
        if ($isAjaxRating) json_response(['success' => false, 'message' => 'Invalid security token.'], 403);
        $rating_message = 'Invalid security token.';
    } else {
        $rating_val = (int)($_POST['rating_value'] ?? 0);
        if ($rating_val < 1 || $rating_val > 5) {
            if ($isAjaxRating) json_response(['success' => false, 'message' => 'Rating must be between 1 and 5 stars.'], 400);
            $rating_message = 'Rating must be between 1 and 5 stars.';
        } else {
            $r_stmt = $conn->prepare("
                INSERT INTO article_ratings (news_id, user_id, rating)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE rating = VALUES(rating), updated_at = CURRENT_TIMESTAMP
            ");
            $r_stmt->bind_param("iii", $news_id, $viewer_uid, $rating_val);
            $r_stmt->execute();
            $r_stmt->close();

            // Recalculate news average rating
            $avg_stmt = $conn->prepare("SELECT COALESCE(ROUND(AVG(rating), 2), 0) AS avg_rating, COUNT(*) AS cnt FROM article_ratings WHERE news_id = ?");
            $avg_stmt->bind_param("i", $news_id);
            $avg_stmt->execute();
            $avg_row = $avg_stmt->get_result()->fetch_assoc();
            $avg_stmt->close();

            $new_avg = (float)($avg_row['avg_rating'] ?? 0);
            $new_cnt = (int)($avg_row['cnt'] ?? 0);
            if ($un_stmt = $conn->prepare("UPDATE news SET rating = ? WHERE id = ?")) {
                $un_stmt->bind_param("di", $new_avg, $news_id);
                $un_stmt->execute();
                $un_stmt->close();
            }

            // Recalculate author average rating across all their rated articles
            if (!empty($news['author_id'])) {
                $aid = (int)$news['author_id'];
                if ($au_avg = $conn->prepare("
                    UPDATE authors a
                    SET a.rating = COALESCE((
                        SELECT ROUND(AVG(ar.rating), 2)
                        FROM article_ratings ar
                        JOIN news n ON ar.news_id = n.id
                        WHERE n.author_id = ?
                    ), 0)
                    WHERE a.id = ?
                ")) {
                    $au_avg->bind_param("ii", $aid, $aid);
                    $au_avg->execute();
                    $au_avg->close();
                }
            }

            if ($isAjaxRating) {
                json_response([
                    'success' => true,
                    'avg_rating' => number_format($new_avg, 1),
                    'rating_count' => $new_cnt,
                    'user_rating' => $rating_val,
                    'message' => "Thanks! You rated this article {$rating_val}/5 stars."
                ]);
            }
            $rating_message = "Thanks! You rated this article {$rating_val}/5 stars.";
        }
    }
}

// Fetch live average rating & user rating
$avg_rating = (float)($news['rating'] ?? 0);
$rating_count = 0;
$user_rating = 0;
if ($rs_stmt = $conn->prepare("SELECT COALESCE(ROUND(AVG(rating), 2), 0) AS avg_rating, COUNT(*) AS cnt FROM article_ratings WHERE news_id = ?")) {
    $rs_stmt->bind_param("i", $news_id);
    $rs_stmt->execute();
    if ($rrow = $rs_stmt->get_result()->fetch_assoc()) {
        $rating_count = (int)($rrow['cnt'] ?? 0);
        if ($rating_count > 0) {
            $avg_rating = (float)$rrow['avg_rating'];
        }
    }
    $rs_stmt->close();
}
if (!$is_guest) {
    if ($ur_stmt = $conn->prepare("SELECT rating FROM article_ratings WHERE news_id = ? AND user_id = ? LIMIT 1")) {
        $ur_stmt->bind_param("ii", $news_id, $viewer_uid);
        $ur_stmt->execute();
        if ($urow = $ur_stmt->get_result()->fetch_assoc()) {
            $user_rating = (int)$urow['rating'];
        }
        $ur_stmt->close();
    }
}

// Check if user has bookmarked this news (only for logged-in users)
$is_bookmarked = false;
if (!$is_guest) {
    $bookmark_stmt = $conn->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND news_id = ?");
    $bookmark_stmt->bind_param("ii", $_SESSION['user_id'], $news_id);
    $bookmark_stmt->execute();
    $bookmark_res = $bookmark_stmt->get_result();
    $is_bookmarked = $bookmark_res->num_rows > 0;
}

// Handle bookmark toggle (only for logged-in users)
$bookmark_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bookmark'])) {
    if ($is_guest) {
        $bookmark_message = "Please login to bookmark articles.";
    } elseif (!verify_csrf()) {
        $bookmark_message = "Invalid security token.";
    } else {
        if ($is_bookmarked) {
            $delete_stmt = $conn->prepare("DELETE FROM bookmarks WHERE user_id = ? AND news_id = ?");
            $delete_stmt->bind_param("ii", $_SESSION['user_id'], $news_id);
            $delete_stmt->execute();
            $is_bookmarked = false;
            $bookmark_message = "Article removed from bookmarks!";
        } else {
            $insert_stmt = $conn->prepare("INSERT INTO bookmarks (user_id, news_id) VALUES (?, ?)");
            $insert_stmt->bind_param("ii", $_SESSION['user_id'], $news_id);
            $insert_stmt->execute();
            $is_bookmarked = true;
            $bookmark_message = "Article bookmarked successfully!";
        }
    }
}

// Handle new comment & own-comment delete (logged-in users, PRG pattern)
$comment_error = $_SESSION['nh_comment_error'] ?? '';
$comment_success = $_SESSION['nh_comment_success'] ?? '';
unset($_SESSION['nh_comment_error'], $_SESSION['nh_comment_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_comment_id'])) {
    if ($is_guest) {
        $_SESSION['nh_comment_error'] = "Please login to delete comments.";
    } elseif (!verify_csrf()) {
        $_SESSION['nh_comment_error'] = "Invalid security token. Please refresh and try again.";
    } else {
        $del_cid = (int)$_POST['delete_comment_id'];
        $del_stmt = $conn->prepare("DELETE FROM comments WHERE id = ? AND news_id = ? AND user_id = ?");
        $del_stmt->bind_param("iii", $del_cid, $news_id, $viewer_uid);
        if ($del_stmt->execute() && $del_stmt->affected_rows > 0) {
            $_SESSION['nh_comment_success'] = "Comment deleted successfully.";
        } else {
            $_SESSION['nh_comment_error'] = "Unable to delete comment.";
        }
        $del_stmt->close();
    }
    header("Location: view-news.php?id=" . $news_id . "#commentsSection");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment'])) {
    if ($is_guest) {
        $_SESSION['nh_comment_error'] = "Please login to post comments.";
    } elseif (!verify_csrf()) {
        $_SESSION['nh_comment_error'] = "Invalid security token. Please refresh and try again.";
    } else {
        $comment_text = trim($_POST['comment']);
        if (empty($comment_text)) {
            $_SESSION['nh_comment_error'] = "Comment cannot be empty.";
        } else {
            $comment_text = substr($comment_text, 0, 500);
            $stmt = $conn->prepare("INSERT INTO comments (news_id, user_id, comment, status) VALUES (?, ?, ?, 'approved')");
            $stmt->bind_param("iis", $news_id, $viewer_uid, $comment_text);
            if ($stmt->execute()) {
                $_SESSION['nh_comment_success'] = "Comment posted successfully!";
            } else {
                $_SESSION['nh_comment_error'] = "Failed to post comment. Please try again.";
            }
            $stmt->close();
        }
    }
    header("Location: view-news.php?id=" . $news_id . "#commentsSection");
    exit;
}

// Author published article count
$author_article_count = 1;
if (!empty($news['author_id'])) {
    $ac_stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM news WHERE author_id = ? AND status = 'published'");
    $ac_stmt->bind_param("i", $news['author_id']);
    $ac_stmt->execute();
    $author_article_count = (int)($ac_stmt->get_result()->fetch_assoc()['cnt'] ?? 1);
    $ac_stmt->close();
}

// Fetch approved comments with user details
$comments_stmt = $conn->prepare("
    SELECT c.*, u.name, u.email
    FROM comments c
    JOIN users u ON c.user_id = u.id
    WHERE c.news_id = ? AND COALESCE(c.status, 'approved') = 'approved'
    ORDER BY c.created_at DESC
");
$comments_stmt->bind_param("i", $news_id);
$comments_stmt->execute();
$comments_res = $comments_stmt->get_result();

// Get related news (only for logged-in users)
$related_res = null;
if (!$is_guest) {
    $related_stmt = $conn->prepare("
        SELECT id, title, image, category, created_at 
        FROM news 
        WHERE category = ? AND id != ? AND status = 'published'
        ORDER BY created_at DESC 
        LIMIT 4
    ");
    $related_stmt->bind_param("si", $news['category'], $news_id);
    $related_stmt->execute();
    $related_res = $related_stmt->get_result();
}

// Format dates
$news_date = date('F j, Y', strtotime($news['created_at']));
$news_time = date('h:i A', strtotime($news['created_at']));

// Get reading time (approx 200 words per minute)
$word_count = str_word_count(strip_tags($news['content']));
$reading_time = ceil($word_count / 200);
$reading_time = max(1, $reading_time); // Minimum 1 minute
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($news['title']) ?> - News Hub</title>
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

        /* Progress Bar */
        .reading-progress {
            position: fixed;
            top: 0;
            left: 0;
            height: 4px;
            background: var(--light-green);
            z-index: 1001;
            transition: width 0.3s ease;
        }

        /* Guest Notice Styling */
        .guest-notice {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-left: 4px solid #f59e0b;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.9; }
        }

        /* Disabled Features for Guests */
        .guest-disabled {
            position: relative;
            filter: grayscale(80%);
            opacity: 0.7;
            cursor: not-allowed;
        }

        .guest-disabled::after {
            content: "Login Required";
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            opacity: 0;
            transition: opacity 0.3s;
        }

        .guest-disabled:hover::after {
            opacity: 1;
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

        /* Category badge */
        .category-badge {
            position: relative;
            overflow: hidden;
            display: inline-block;
        }

        .category-badge::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            animation: shimmer 2s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        /* Article content styling */
        .article-content h2 {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark-green);
            margin: 2rem 0 1rem;
            border-left: 4px solid var(--light-green);
            padding-left: 1rem;
        }

        .article-content h3 {
            font-size: 1.4rem;
            font-weight: 600;
            color: var(--dark-green);
            margin: 1.5rem 0 0.75rem;
        }

        .article-content p {
            margin-bottom: 1.5rem;
            line-height: 1.8;
            color: #4a5568;
        }

        .article-content ul, .article-content ol {
            margin-bottom: 1.5rem;
            padding-left: 1.5rem;
        }

        .article-content li {
            margin-bottom: 0.5rem;
            line-height: 1.6;
        }

        .article-content blockquote {
            border-left: 4px solid var(--light-green);
            padding: 1rem 1.5rem;
            margin: 2rem 0;
            background: rgba(113, 178, 128, 0.1);
            font-style: italic;
            color: var(--dark-green);
        }

        /* Toast notification */
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }

        .toast {
            animation: slideIn 0.3s ease-out;
        }

        .toast.hide {
            animation: slideOut 0.3s ease-out;
        }

        /* Bookmark animation */
        @keyframes bookmarkPop {
            0% { transform: scale(1); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }

        .bookmark-animate {
            animation: bookmarkPop 0.3s ease;
        }
    </style>
</head>
<body>
    <!-- Reading Progress Bar -->
    <div class="reading-progress" id="readingProgress"></div>

    <!-- Fixed Navigation -->
    <nav class="fixed-nav">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Logo -->
                <a href="index.php" class="flex items-center space-x-2 text-white hover:text-[#9CCB86] transition-colors">
                    <i class="fas fa-globe text-xl"></i>
                    <span class="text-xl font-bold">News Hub</span>
                </a>

                <!-- Navigation Controls -->
                <div class="flex items-center space-x-4">
                    <!-- Guest Counter -->
                    <?php if ($is_guest): ?>
                        <div class="bg-white/10 backdrop-blur-sm px-4 py-2 rounded-full text-sm text-white">
                            <i class="fas fa-eye mr-1"></i>
                            <?= $_SESSION['guest_view_count'] ?? 0 ?>/15 articles
                        </div>
                    <?php endif; ?>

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
                                    <?= strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)) ?>
                                </div>
                            </button>
                            <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-2 z-50 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200">
                                <a href="user/profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-user mr-2"></i> Profile
                                </a>
                                <a href="user/bookmarks.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-bookmark mr-2"></i> Bookmarks
                                </a>
                                <a href="user/reading-history.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-history mr-2"></i> History
                                </a>
                                <div class="border-t border-gray-100 mt-2 pt-2">
                                    <a href="user/logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-gray-50">
                                        <i class="fas fa-sign-out-alt mr-2"></i> Logout
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="user/register.php" 
                           class="bg-gradient-to-r from-[#71B280] to-[#9CCB86] text-white px-6 py-2 rounded-full hover:shadow-lg transition-all duration-200">
                            <i class="fas fa-user-plus mr-2"></i> Create Account
                        </a>
                        <a href="user/login.php" 
                           class="bg-white/10 backdrop-blur-sm text-white px-6 py-2 rounded-full hover:bg-white/20 transition-all duration-200">
                            <i class="fas fa-sign-in-alt mr-2"></i> Login
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Toast Notification -->
    <div id="toast" class="fixed top-20 right-4 z-50 hidden">
        <div class="bg-white rounded-xl shadow-xl p-4 min-w-[300px] border-l-4">
            <div class="flex items-center space-x-3">
                <i id="toastIcon" class="fas fa-check-circle text-xl text-green-500"></i>
                <div class="flex-1">
                    <p id="toastMessage" class="font-medium text-gray-800"></p>
                </div>
                <button onclick="hideToast()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    </div>

    <div class="content-wrapper">
        <!-- Guest Notice -->
        <?php if ($is_guest): ?>
        <div class="mb-6 guest-notice rounded-xl p-6 card-shadow animate-fadeIn">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4">
                    <div class="w-12 h-12 rounded-full bg-gradient-to-br from-[#f59e0b] to-[#fbbf24] flex items-center justify-center">
                        <i class="fas fa-exclamation-triangle text-xl text-white"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">You're viewing as a Guest</h3>
                        <p class="text-gray-700">
                            <?php 
                            $remaining_views = 15 - ($_SESSION['guest_view_count'] ?? 0);
                            echo "You have <span class='font-bold text-[#134E5E]'>$remaining_views</span> free article views remaining.";
                            ?>
                        </p>
                    </div>
                </div>
                <div>
                    <a href="user/register.php" 
                       class="bg-gradient-to-r from-[#134E5E] to-[#71B280] text-white px-6 py-3 rounded-xl hover:shadow-lg transition-all duration-200 flex items-center">
                        <i class="fas fa-crown mr-2"></i>
                        Create Free Account
                    </a>
                    <p class="text-xs text-gray-600 text-center mt-2">Get unlimited access to all features</p>
                </div>
            </div>
            <div class="mt-4 grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="text-center p-3 bg-white/50 rounded-lg">
                    <i class="fas fa-bookmark text-[#134E5E] text-lg mb-1"></i>
                    <p class="text-sm font-medium text-gray-800">Save Articles</p>
                    <p class="text-xs text-gray-600">Bookmark & read later</p>
                </div>
                <div class="text-center p-3 bg-white/50 rounded-lg">
                    <i class="fas fa-comments text-[#134E5E] text-lg mb-1"></i>
                    <p class="text-sm font-medium text-gray-800">Join Discussions</p>
                    <p class="text-xs text-gray-600">Comment & engage</p>
                </div>
                <div class="text-center p-3 bg-white/50 rounded-lg">
                    <i class="fas fa-share-alt text-[#134E5E] text-lg mb-1"></i>
                    <p class="text-sm font-medium text-gray-800">Share Articles</p>
                    <p class="text-xs text-gray-600">Spread knowledge</p>
                </div>
                <div class="text-center p-3 bg-white/50 rounded-lg">
                    <i class="fas fa-newspaper text-[#134E5E] text-lg mb-1"></i>
                    <p class="text-sm font-medium text-gray-800">Related News</p>
                    <p class="text-xs text-gray-600">Personalized content</p>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Breadcrumb -->
        <div class="mb-6">
            <nav class="flex items-center space-x-2 text-sm text-gray-600">
                <a href="index.php" class="hover:text-[#71B280] transition-colors">Home</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <a href="index.php?cat=<?= urlencode($news['category']) ?>" class="hover:text-[#71B280] transition-colors">
                    <?= htmlspecialchars($news['category']) ?>
                </a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span class="text-gray-400"><?= htmlspecialchars(substr($news['title'], 0, 30)) ?>...</span>
            </nav>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Main Content -->
            <div class="lg:col-span-2">
                <!-- Article Header -->
                <div class="bg-white rounded-2xl p-8 card-shadow animate-fadeIn">
                    <!-- Category & Date -->
                    <div class="flex flex-wrap items-center justify-between mb-6">
                        <div class="flex items-center space-x-4">
                            <span class="category-badge bg-[#134E5E] text-white px-4 py-2 rounded-full text-sm font-semibold">
                                <?= htmlspecialchars(strtoupper($news['category'])) ?>
                            </span>
                            <span class="text-gray-500 text-sm flex items-center">
                                <i class="far fa-clock mr-1"></i> <?= $reading_time ?> min read
                            </span>
                        </div>
                        <div class="text-gray-500 text-sm">
                            <i class="far fa-calendar mr-1"></i> <?= $news_date ?>
                        </div>
                    </div>

                    <!-- Title -->
                    <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-6 leading-tight">
                        <?= htmlspecialchars($news['title']) ?>
                    </h1>

                    <!-- Author & Stats -->
                    <div class="flex items-center justify-between mb-8 pb-6 border-b border-gray-100">
                        <div class="flex items-center space-x-3">
                            <div class="w-12 h-12 rounded-full bg-gradient-to-br from-[#71B280] to-[#9CCB86] flex items-center justify-center text-white font-bold text-lg">
                                <?= strtoupper(substr($news['author_name'] ?? $news['author'] ?? 'N', 0, 1)) ?>
                            </div>
                            <div>
                                <div class="font-semibold text-gray-800">
                                    <?= htmlspecialchars($news['author_name'] ?? $news['author'] ?? 'News Hub') ?>
                                </div>
                                <div class="text-sm text-gray-500">News Reporter</div>
                            </div>
                        </div>
                        <div class="flex items-center space-x-5">
                            <div class="text-center">
                                <div class="text-2xl font-bold text-[#134E5E]" id="topViewsCount"><?= number_format($views) ?></div>
                                <div class="text-xs text-gray-500">Views</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-[#134E5E]" id="topAvgRating">
                                    <i class="fas fa-star text-amber-400 text-lg mr-1"></i><?= number_format($avg_rating, 1) ?>
                                </div>
                                <div class="text-xs text-gray-500" id="topRatingCount"><?= $rating_count ?> rating<?= $rating_count === 1 ? '' : 's' ?></div>
                            </div>
                            <?php if ($is_guest): ?>
                                <button onclick="showLoginPrompt('bookmark')" 
                                        class="w-12 h-12 rounded-full border-2 border-gray-300 text-gray-400 flex items-center justify-center cursor-not-allowed relative group">
                                    <i class="fas fa-bookmark text-lg"></i>
                                    <div class="absolute -top-10 left-1/2 transform -translate-x-1/2 bg-gray-900 text-white px-3 py-1 rounded-lg text-xs whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity">
                                        Login to bookmark
                                        <div class="absolute -bottom-1 left-1/2 transform -translate-x-1/2 w-2 h-2 bg-gray-900 rotate-45"></div>
                                    </div>
                                </button>
                            <?php else: ?>
                                <button onclick="toggleBookmark(<?= $news_id ?>)" 
                                        id="bookmarkBtn"
                                        class="w-12 h-12 rounded-full border-2 border-[#71B280] flex items-center justify-center transition-all duration-200 hover:bg-[#71B280] hover:text-white <?= $is_bookmarked ? 'bg-[#71B280] text-white' : 'text-[#71B280]' ?>">
                                    <i class="fas fa-bookmark text-lg"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Featured Image -->
                    <?php if (!empty($news['image'])):
                        $image_path = resolve_media_url($news['image']);
                    ?>
                        <div class="mb-8 rounded-xl overflow-hidden">
                            <img src="<?= htmlspecialchars($image_path) ?>"
                                 alt="<?= htmlspecialchars($news['title']) ?>"
                                 class="w-full h-auto max-h-[500px] object-cover hover:scale-105 transition-transform duration-700"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                            <div class="w-full h-64 bg-gradient-to-br from-[#71B280] to-[#9CCB86] flex items-center justify-center text-white hidden">
                                <div class="text-center">
                                    <i class="fas fa-image text-5xl mb-4 opacity-50"></i>
                                    <p class="text-lg font-medium">Featured Image</p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Article Content -->
                    <div class="article-content prose prose-lg max-w-none">
                        <?= nl2br(htmlspecialchars($news['content'])) ?>
                    </div>

                    <!-- Tags -->
                    <div class="mt-8 pt-6 border-t border-gray-100">
                        <div class="flex flex-wrap gap-2">
                            <?php 
                            $tags = explode(',', $news['tags'] ?? $news['category']);
                            foreach ($tags as $tag):
                                if (trim($tag)):
                            ?>
                                <span class="px-3 py-1 bg-gray-100 text-gray-700 rounded-full text-sm">
                                    <?= htmlspecialchars(trim($tag)) ?>
                                </span>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </div>
                    </div>

                    <!-- Article Rating Widget -->
                    <div class="mt-8 pt-6 border-t border-gray-100" id="ratingSection">
                        <div class="bg-[#F0F7F1] border border-[#cde3d1] rounded-xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <h3 class="text-lg font-bold text-[#134E5E] flex items-center gap-2">
                                    <i class="fas fa-star text-amber-400"></i>
                                    Rate This Article
                                </h3>
                                <p class="text-sm text-gray-600 mt-1" id="ratingSummaryText">
                                    Average Rating: <strong class="text-[#134E5E]" id="avgRatingDisplay"><?= number_format($avg_rating, 1) ?> / 5.0</strong>
                                    (<span id="ratingCountDisplay"><?= $rating_count ?></span> vote<?= $rating_count === 1 ? '' : 's' ?>)
                                </p>
                            </div>
                            <?php if (!$is_guest): ?>
                                <div class="flex flex-col sm:items-end gap-2">
                                    <div class="flex items-center gap-1" id="starRatingButtons" role="group" aria-label="Rate 1 to 5 stars">
                                        <?php for ($s = 1; $s <= 5; $s++): ?>
                                            <button type="button"
                                                    onclick="submitArticleRating(<?= $s ?>)"
                                                    data-star="<?= $s ?>"
                                                    class="star-rate-btn text-2xl transition-transform hover:scale-110 focus:outline-none <?= ($user_rating >= $s) ? 'text-amber-400' : 'text-gray-300' ?>"
                                                    title="Rate <?= $s ?> star<?= $s > 1 ? 's' : '' ?>">
                                                <i class="fas fa-star"></i>
                                            </button>
                                        <?php endfor; ?>
                                    </div>
                                    <span class="text-xs font-medium text-[#134E5E]" id="userRatingStatus">
                                        <?= $user_rating > 0 ? "Your rating: {$user_rating}/5 stars" : 'Click a star to submit your rating' ?>
                                    </span>
                                </div>
                            <?php else: ?>
                                <a href="user/login.php?redirect=<?= urlencode('view-news.php?id=' . $news_id) ?>"
                                   class="inline-flex items-center gap-2 bg-[#134E5E] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#0a2f3a] transition">
                                    <i class="fas fa-sign-in-alt"></i> Login to Rate
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Social Sharing (Only for logged-in users) -->
                    <?php if (!$is_guest): ?>
                        <div class="mt-8 pt-6 border-t border-gray-100">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Share this article</h3>
                            <div class="flex items-center space-x-3">
                                <?php
                                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
                                $share_url = urlencode($scheme . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? ''));
                                $share_title = urlencode($news['title']);
                                ?>
                                <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $share_url ?>" 
                                   target="_blank"
                                   class="w-10 h-10 rounded-full bg-blue-600 hover:bg-blue-700 text-white flex items-center justify-center transition-colors">
                                    <i class="fab fa-facebook-f"></i>
                                </a>
                                <a href="https://twitter.com/intent/tweet?url=<?= $share_url ?>&text=<?= $share_title ?>" 
                                   target="_blank"
                                   class="w-10 h-10 rounded-full bg-blue-400 hover:bg-blue-500 text-white flex items-center justify-center transition-colors">
                                    <i class="fab fa-twitter"></i>
                                </a>
                                <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?= $share_url ?>&title=<?= $share_title ?>" 
                                   target="_blank"
                                   class="w-10 h-10 rounded-full bg-blue-700 hover:bg-blue-800 text-white flex items-center justify-center transition-colors">
                                    <i class="fab fa-linkedin-in"></i>
                                </a>
                                <a href="whatsapp://send?text=<?= $share_title ?>%20<?= $share_url ?>" 
                                   target="_blank"
                                   class="w-10 h-10 rounded-full bg-green-500 hover:bg-green-600 text-white flex items-center justify-center transition-colors">
                                    <i class="fab fa-whatsapp"></i>
                                </a>
                                <button onclick="copyToClipboard()"
                                        class="w-10 h-10 rounded-full bg-gray-600 hover:bg-gray-700 text-white flex items-center justify-center transition-colors">
                                    <i class="fas fa-link"></i>
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Guest Sharing Notice -->
                        <div class="mt-8 pt-6 border-t border-gray-100">
                            <div class="bg-gray-50 rounded-xl p-6 text-center">
                                <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gradient-to-br from-gray-200 to-gray-300 flex items-center justify-center">
                                    <i class="fas fa-share-alt text-2xl text-gray-500"></i>
                                </div>
                                <h3 class="text-lg font-semibold text-gray-800 mb-2">Share this article</h3>
                                <p class="text-gray-600 mb-4">Create an account to share articles and save them for later</p>
                                <a href="user/register.php" 
                                   class="inline-flex items-center bg-gradient-to-r from-[#134E5E] to-[#71B280] text-white px-6 py-3 rounded-xl hover:shadow-lg transition-all duration-200">
                                    <i class="fas fa-user-plus mr-2"></i> Create Free Account
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Comments Section -->
                <?php if (!$is_guest): ?>
                    <div id="commentsSection" class="mt-8 bg-white rounded-2xl p-8 card-shadow animate-fadeIn">
                        <div class="flex items-center justify-between mb-6">
                            <h2 class="text-2xl font-bold text-gray-900">
                                Comments 
                                <span class="text-[#71B280]">(<?= $comments_res->num_rows ?>)</span>
                            </h2>
                            <button onclick="scrollToComments()" 
                                    class="text-[#71B280] hover:text-[#134E5E] transition-colors">
                                <i class="fas fa-arrow-down mr-1"></i> Jump to Comments
                            </button>
                        </div>

                        <?php if ($comment_success): ?>
                            <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-xl">
                                <div class="flex items-center space-x-3 text-green-700">
                                    <i class="fas fa-check-circle"></i>
                                    <span><?= htmlspecialchars($comment_success) ?></span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($comment_error): ?>
                            <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl">
                                <div class="flex items-center space-x-3 text-red-700">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <span><?= htmlspecialchars($comment_error) ?></span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Comment Form -->
                        <div id="commentForm" class="mb-8">
                            <?php if (!$is_guest): ?>
                                <form method="POST" class="space-y-4">
                                    <?= csrf_field() ?>
                                    <div>
                                        <textarea name="comment"
                                                  rows="4"
                                                  class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-[#71B280] focus:border-transparent resize-none"
                                                  placeholder="Share your thoughts on this article..."
                                                  maxlength="500"
                                                  required><?= isset($_POST['comment']) ? htmlspecialchars($_POST['comment']) : '' ?></textarea>
                                        <div class="text-right text-sm text-gray-500 mt-1">
                                            <span id="charCount">0</span>/500 characters
                                        </div>
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <button type="submit"
                                                class="bg-gradient-to-r from-[#134E5E] to-[#71B280] text-white px-8 py-3 rounded-xl hover:shadow-lg transition-all duration-200">
                                            <i class="fas fa-paper-plane mr-2"></i> Post Comment
                                        </button>
                                        <div class="flex items-center space-x-2 text-gray-500">
                                            <i class="fas fa-info-circle"></i>
                                            <span class="text-sm">Be respectful and constructive</span>
                                        </div>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>

                        <!-- Comments List -->
                        <div id="commentsList" class="space-y-6">
                            <?php if ($comments_res->num_rows > 0): ?>
                                <?php while ($comment = $comments_res->fetch_assoc()):
                                    $comment_date = date('M j, Y \a\t h:i A', strtotime($comment['created_at']));
                                    $initials = strtoupper(substr($comment['name'], 0, 2));
                                ?>
                                    <div class="comment-item p-4 bg-gray-50 rounded-xl hover-lift">
                                        <div class="flex space-x-4">
                                            <!-- Avatar -->
                                            <div class="flex-shrink-0">
                                                <div class="w-12 h-12 rounded-full bg-gradient-to-br from-[#71B280] to-[#9CCB86] flex items-center justify-center text-white font-bold">
                                                    <?= $initials ?>
                                                </div>
                                            </div>
                                            
                                            <!-- Comment Content -->
                                            <div class="flex-1">
                                                <div class="flex items-center justify-between mb-2">
                                                    <div>
                                                        <div class="font-semibold text-gray-800"><?= htmlspecialchars($comment['name']) ?></div>
                                                        <div class="text-sm text-gray-500">
                                                            <i class="far fa-clock mr-1"></i> <?= $comment_date ?>
                                                        </div>
                                                    </div>
                                                    <?php if (isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$comment['user_id']): ?>
                                                        <form method="POST" onsubmit="return confirm('Delete your comment?');" class="inline">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="delete_comment_id" value="<?= (int)$comment['id'] ?>">
                                                            <button type="submit" class="text-gray-400 hover:text-red-500 transition-colors" title="Delete Comment">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                                <p class="text-gray-700 leading-relaxed"><?= htmlspecialchars($comment['comment']) ?></p>
                                                
                                                <!-- Comment Actions -->
                                                <div class="mt-3 flex items-center space-x-4">
                                                    <button type="button"
                                                            onclick="replyToComment(<?= htmlspecialchars(json_encode($comment['name']), ENT_QUOTES, 'UTF-8') ?>)"
                                                            class="text-gray-500 hover:text-[#71B280] transition-colors text-sm">
                                                        <i class="far fa-comment mr-1"></i> Reply
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="text-center py-12">
                                    <i class="fas fa-comment-slash text-5xl text-gray-300 mb-4"></i>
                                    <h3 class="text-xl font-semibold text-gray-600 mb-2">No Comments Yet</h3>
                                    <p class="text-gray-500">Be the first to share your thoughts on this article!</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Guest Comments Notice -->
                    <div class="mt-8 bg-white rounded-2xl p-8 card-shadow animate-fadeIn">
                        <div class="text-center py-12">
                            <div class="w-20 h-20 mx-auto mb-6 rounded-full bg-gradient-to-br from-gray-200 to-gray-300 flex items-center justify-center">
                                <i class="fas fa-comments text-3xl text-gray-500"></i>
                            </div>
                            <h3 class="text-2xl font-bold text-gray-800 mb-3">Join the Conversation</h3>
                            <p class="text-gray-600 mb-8 max-w-md mx-auto">
                                Create a free account to read and post comments. Engage with other readers and share your perspective on this article.
                            </p>
                            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                                <a href="user/register.php" 
                                   class="bg-gradient-to-r from-[#134E5E] to-[#71B280] text-white px-8 py-3 rounded-xl hover:shadow-lg transition-all duration-200 flex items-center justify-center">
                                    <i class="fas fa-user-plus mr-2"></i> Create Free Account
                                </a>
                                <a href="user/login.php" 
                                   class="bg-white border-2 border-[#71B280] text-[#134E5E] px-8 py-3 rounded-xl hover:bg-[#F0F7F1] transition-all duration-200 flex items-center justify-center">
                                    <i class="fas fa-sign-in-alt mr-2"></i> Login to Comment
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="lg:col-span-1">
                <!-- Author Card -->
                <div class="bg-white rounded-2xl p-6 card-shadow sticky top-24 animate-fadeIn">
                    <div class="text-center mb-6">
                        <div class="w-20 h-20 mx-auto rounded-full bg-gradient-to-br from-[#71B280] to-[#9CCB86] flex items-center justify-center text-white text-2xl font-bold mb-4">
                            <?= strtoupper(substr($news['author_name'] ?? $news['author'] ?? 'N', 0, 1)) ?>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900"><?= htmlspecialchars($news['author_name'] ?? $news['author'] ?? 'News Reporter') ?></h3>
                        <p class="text-gray-600 mt-1">News Reporter</p>
                        <div class="mt-3 text-sm text-gray-500">
                            <i class="fas fa-newspaper mr-1"></i> Published on <?= $news_date ?>
                        </div>
                    </div>
                    
                    <div class="space-y-4">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-600">Articles Written</span>
                            <span class="font-semibold text-[#134E5E]"><?= (int)$author_article_count ?></span>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-600">Expertise</span>
                            <span class="font-semibold text-[#134E5E]"><?= htmlspecialchars($news['category']) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Related Articles (Only for logged-in users) -->
                <?php if (!$is_guest && $related_res && $related_res->num_rows > 0): ?>
                    <div class="mt-8 bg-white rounded-2xl p-6 card-shadow animate-fadeIn">
                        <h3 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                            <i class="fas fa-link text-[#71B280] mr-2"></i>
                            Related Articles
                        </h3>
                        <div class="space-y-4">
                            <?php while ($related = $related_res->fetch_assoc()):
                                $related_date = date('M j', strtotime($related['created_at']));
                            ?>
                                <a href="view-news.php?id=<?= $related['id'] ?>" class="block group">
                                    <div class="flex space-x-3 p-3 rounded-xl hover:bg-gray-50 transition-colors">
                                        <?php if (!empty($related['image'])):
                                            $related_image = resolve_media_url($related['image']);
                                        ?>
                                            <div class="flex-shrink-0">
                                                <div class="w-16 h-16 rounded-lg overflow-hidden bg-gray-200">
                                                    <img src="<?= htmlspecialchars($related_image) ?>" 
                                                         alt="<?= htmlspecialchars($related['title']) ?>"
                                                         class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300">
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        <div class="flex-1 min-w-0">
                                            <h4 class="font-medium text-gray-900 group-hover:text-[#71B280] transition-colors line-clamp-2">
                                                <?= htmlspecialchars($related['title']) ?>
                                            </h4>
                                            <div class="mt-1 flex items-center text-sm text-gray-500">
                                                <span class="truncate"><?= htmlspecialchars($related['category']) ?></span>
                                                <span class="mx-2">•</span>
                                                <span><?= $related_date ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            <?php endwhile; ?>
                        </div>
                    </div>
                <?php elseif ($is_guest): ?>
                    <!-- Guest Related Articles Notice -->
                    <div class="mt-8 bg-white rounded-2xl p-6 card-shadow animate-fadeIn">
                        <div class="text-center">
                            <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gradient-to-br from-gray-200 to-gray-300 flex items-center justify-center">
                                <i class="fas fa-newspaper text-2xl text-gray-500"></i>
                            </div>
                            <h3 class="text-lg font-bold text-gray-800 mb-2">Discover More Articles</h3>
                            <p class="text-gray-600 mb-4">Create an account to see personalized recommendations</p>
                            <a href="user/register.php" 
                               class="inline-flex items-center bg-gradient-to-r from-[#134E5E] to-[#71B280] text-white px-6 py-3 rounded-xl hover:shadow-lg transition-all duration-200">
                                <i class="fas fa-user-plus mr-2"></i> Get Personalized Feed
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Article Stats -->
                <div class="mt-8 bg-gradient-to-br from-[#134E5E] to-[#71B280] rounded-2xl p-6 card-shadow text-white animate-fadeIn">
                    <h3 class="text-xl font-bold mb-6 flex items-center">
                        <i class="fas fa-chart-line mr-2"></i>
                        Article Stats
                    </h3>
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <span>Reading Time</span>
                            <span class="font-bold"><?= $reading_time ?> min</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>Word Count</span>
                            <span class="font-bold"><?= number_format($word_count) ?></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>Views</span>
                            <span class="font-bold"><?= number_format($views) ?></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>Average Rating</span>
                            <span class="font-bold" id="sidebarAvgRating"><?= number_format($avg_rating, 1) ?> / 5.0</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>Comments</span>
                            <span class="font-bold"><?= $comments_res->num_rows ?></span>
                        </div>
                    </div>
                </div>

                <!-- Join Banner (For Guests) -->
                <?php if ($is_guest): ?>
                    <div class="mt-8 bg-white rounded-2xl p-6 card-shadow animate-fadeIn">
                        <div class="text-center">
                            <i class="fas fa-leaf text-4xl text-[#71B280] mb-4"></i>
                            <h3 class="text-xl font-bold text-gray-900 mb-2">Join NewsHub Free</h3>
                            <ul class="text-left space-y-2 mb-6">
                                <li class="flex items-center text-gray-700">
                                    <i class="fas fa-check-circle text-green-500 mr-2"></i>
                                    Unlimited article access
                                </li>
                                <li class="flex items-center text-gray-700">
                                    <i class="fas fa-check-circle text-green-500 mr-2"></i>
                                    Save & bookmark articles
                                </li>
                                <li class="flex items-center text-gray-700">
                                    <i class="fas fa-check-circle text-green-500 mr-2"></i>
                                    Comment, rate & engage
                                </li>
                                <li class="flex items-center text-gray-700">
                                    <i class="fas fa-check-circle text-green-500 mr-2"></i>
                                    Personalized recommendations
                                </li>
                            </ul>
                            <a href="user/register.php" 
                               class="w-full bg-gradient-to-r from-[#134E5E] to-[#71B280] text-white py-3 rounded-xl hover:shadow-lg transition-all duration-200 flex items-center justify-center font-semibold">
                                <i class="fas fa-user-plus mr-2"></i>
                                Create Free Account
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Quick Explore Card for logged-in users -->
                    <div class="mt-8 bg-white rounded-2xl p-6 card-shadow animate-fadeIn">
                        <div class="text-center">
                            <i class="fas fa-bookmark text-4xl text-[#71B280] mb-4"></i>
                            <h3 class="text-xl font-bold text-gray-900 mb-2">Your Reading Space</h3>
                            <p class="text-gray-600 mb-4">Revisit saved articles and track your reading activity anytime.</p>
                            <div class="space-y-2">
                                <a href="user/bookmarks.php" class="block w-full bg-gradient-to-r from-[#134E5E] to-[#71B280] text-white py-2.5 rounded-xl font-semibold hover:shadow-lg transition">
                                    View Saved Bookmarks
                                </a>
                                <a href="user/reading-history.php" class="block w-full border border-[#71B280] text-[#134E5E] py-2.5 rounded-xl font-semibold hover:bg-[#F0F7F1] transition">
                                    Reading History
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Footer -->
        <footer class="mt-12 pt-8 border-t border-gray-200">
            <div class="bg-gradient-to-r from-[#134E5E] to-[#71B280] rounded-2xl p-8 text-white">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                    <div>
                        <div class="flex items-center space-x-2 mb-4">
                            <i class="fas fa-globe text-2xl text-[#9CCB86]"></i>
                            <h3 class="text-2xl font-bold">News Hub</h3>
                        </div>
                        <p class="text-white/80">Stay informed with the latest news from around the world. Quality journalism, trusted sources.</p>
                    </div>
                    <div>
                        <h4 class="font-semibold mb-4">Quick Links</h4>
                        <ul class="space-y-2">
                            <li><a href="index.php" class="hover:text-[#9CCB86] transition-colors">Home</a></li>
                            <li><a href="trending.php" class="hover:text-[#9CCB86] transition-colors">Trending</a></li>
                            <li><a href="about.php" class="hover:text-[#9CCB86] transition-colors">About Us</a></li>
                            <li><a href="contact.php" class="hover:text-[#9CCB86] transition-colors">Contact</a></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-semibold mb-4">For Guests</h4>
                        <ul class="space-y-2">
                            <li><a href="user/register.php" class="hover:text-[#9CCB86] transition-colors">Create Account</a></li>
                            <li><a href="user/login.php" class="hover:text-[#9CCB86] transition-colors">Login</a></li>
                            <li><a href="trending.php" class="hover:text-[#9CCB86] transition-colors">Trending Stories</a></li>
                            <li><a href="about.php" class="hover:text-[#9CCB86] transition-colors">FAQ</a></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-semibold mb-4">Connect</h4>
                        <div class="flex space-x-3">
                            <a href="#" class="w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center transition-colors">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="#" class="w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center transition-colors">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="#" class="w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center transition-colors">
                                <i class="fab fa-instagram"></i>
                            </a>
                        </div>
                        <p class="text-sm mt-6 text-white/70">© <?= date('Y') ?> News Hub. All rights reserved.</p>
                    </div>
                </div>
            </div>
        </footer>
    </div>

    <script>
        // Reading Progress Bar
        window.addEventListener('scroll', function() {
            const winScroll = document.body.scrollTop || document.documentElement.scrollTop;
            const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            const scrolled = (winScroll / height) * 100;
            document.getElementById('readingProgress').style.width = scrolled + '%';
        });

        // Character counter for comment textarea
        const commentTextarea = document.querySelector('textarea[name="comment"]');
        const charCount = document.getElementById('charCount');
        
        if (commentTextarea && charCount) {
            commentTextarea.addEventListener('input', function() {
                const count = this.value.length;
                charCount.textContent = count;
                
                if (count > 500) {
                    this.value = this.value.substring(0, 500);
                    charCount.textContent = 500;
                    charCount.classList.add('text-red-500');
                } else {
                    charCount.classList.remove('text-red-500');
                }
            });
            
            // Initialize count
            charCount.textContent = commentTextarea.value.length;
        }

        // Auto-resize textarea
        if (commentTextarea) {
            commentTextarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
        }

        // Toast notification functions
        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            const toastIcon = document.getElementById('toastIcon');
            const toastMessage = document.getElementById('toastMessage');
            
            // Set icon and color based on type
            if (type === 'error') {
                toastIcon.className = 'fas fa-exclamation-circle text-xl text-red-500';
                toast.style.borderLeftColor = '#ef4444';
            } else if (type === 'warning') {
                toastIcon.className = 'fas fa-exclamation-triangle text-xl text-yellow-500';
                toast.style.borderLeftColor = '#f59e0b';
            } else if (type === 'info') {
                toastIcon.className = 'fas fa-info-circle text-xl text-blue-500';
                toast.style.borderLeftColor = '#3b82f6';
            } else {
                toastIcon.className = 'fas fa-check-circle text-xl text-green-500';
                toast.style.borderLeftColor = '#10b981';
            }
            
            toastMessage.textContent = message;
            toast.classList.remove('hidden');
            toast.classList.add('toast');
            
            // Auto hide after 5 seconds
            setTimeout(() => {
                hideToast();
            }, 5000);
        }

        function hideToast() {
            const toast = document.getElementById('toast');
            toast.classList.add('hide');
            setTimeout(() => {
                toast.classList.add('hidden');
                toast.classList.remove('toast', 'hide');
            }, 300);
        }

        // Bookmark functionality (for logged-in users)
        async function toggleBookmark(newsId) {
            const bookmarkBtn = document.getElementById('bookmarkBtn');
            const icon = bookmarkBtn.querySelector('i');
            const csrfToken = <?= json_encode(csrf_token()) ?>;

            try {
                const formData = new FormData();
                formData.append('bookmark', 'true');
                formData.append('news_id', newsId);
                formData.append('csrf_token', csrfToken);

                const response = await fetch('', {
                    method: 'POST',
                    body: formData
                });

                if (response.ok) {
                    if (bookmarkBtn.classList.contains('bg-[#71B280]')) {
                        bookmarkBtn.classList.remove('bg-[#71B280]', 'text-white');
                        bookmarkBtn.classList.add('text-[#71B280]');
                        icon.classList.remove('fa-solid');
                        icon.classList.add('fa-regular');
                        showToast('Bookmark removed', 'info');
                    } else {
                        bookmarkBtn.classList.add('bg-[#71B280]', 'text-white');
                        bookmarkBtn.classList.remove('text-[#71B280]');
                        icon.classList.remove('fa-regular');
                        icon.classList.add('fa-solid');
                        showToast('Article bookmarked!', 'success');
                    }

                    bookmarkBtn.classList.add('bookmark-animate');
                    setTimeout(() => {
                        bookmarkBtn.classList.remove('bookmark-animate');
                    }, 300);
                } else {
                    showToast('Failed to update bookmark', 'error');
                }
            } catch (error) {
                showToast('Network error occurred', 'error');
            }
        }

        // Show login prompt for guests
        function showLoginPrompt(feature) {
            let message = '';
            switch(feature) {
                case 'bookmark':
                    message = 'Login to save articles for later';
                    break;
                case 'comment':
                    message = 'Login to join the conversation';
                    break;
                case 'share':
                    message = 'Login to share articles';
                    break;
                case 'related':
                    message = 'Login to see personalized recommendations';
                    break;
                default:
                    message = 'Login to access this feature';
            }
            
            showToast(message, 'info');
            
            // Optionally redirect to login page after showing toast
            setTimeout(() => {
                window.location.href = 'user/login.php?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
            }, 2000);
        }

        // Copy link to clipboard (only for logged-in users)
        function copyToClipboard() {
            <?php if ($is_guest): ?>
                showLoginPrompt('share');
                return;
            <?php endif; ?>
            
            const url = window.location.href;
            navigator.clipboard.writeText(url).then(() => {
                showToast('Link copied to clipboard!', 'success');
            }).catch(err => {
                showToast('Failed to copy link', 'error');
            });
        }

        // Submit article star rating (AJAX)
        async function submitArticleRating(stars) {
            const csrfToken = <?= json_encode(csrf_token()) ?>;
            try {
                const formData = new FormData();
                formData.append('submit_rating', '1');
                formData.append('ajax_rating', '1');
                formData.append('rating_value', stars);
                formData.append('csrf_token', csrfToken);

                const res = await fetch('', { method: 'POST', body: formData });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    showToast((data && data.message) || 'Could not save rating', 'error');
                    return;
                }

                document.querySelectorAll('.star-rate-btn').forEach(btn => {
                    const val = parseInt(btn.dataset.star, 10);
                    btn.classList.toggle('text-amber-400', val <= stars);
                    btn.classList.toggle('text-gray-300', val > stars);
                });

                const avgEl = document.getElementById('avgRatingDisplay');
                const cntEl = document.getElementById('ratingCountDisplay');
                const topAvg = document.getElementById('topAvgRating');
                const topCnt = document.getElementById('topRatingCount');
                const sideAvg = document.getElementById('sidebarAvgRating');
                const statusEl = document.getElementById('userRatingStatus');

                if (avgEl) avgEl.textContent = `${data.avg_rating} / 5.0`;
                if (cntEl) cntEl.textContent = data.rating_count;
                if (topAvg) topAvg.innerHTML = `<i class="fas fa-star text-amber-400 text-lg mr-1"></i>${data.avg_rating}`;
                if (topCnt) topCnt.textContent = `${data.rating_count} rating${data.rating_count === 1 ? '' : 's'}`;
                if (sideAvg) sideAvg.textContent = `${data.avg_rating} / 5.0`;
                if (statusEl) statusEl.textContent = `Your rating: ${stars}/5 stars`;

                showToast(data.message, 'success');
            } catch (err) {
                showToast('Network error while submitting rating', 'error');
            }
        }

        // Pre-fill reply mention into comment box
        function replyToComment(authorName) {
            const textarea = document.querySelector('textarea[name="comment"]');
            if (!textarea) return;
            const prefix = `@${authorName} `;
            if (!textarea.value.startsWith(prefix)) {
                textarea.value = prefix + textarea.value;
            }
            textarea.dispatchEvent(new Event('input'));
            scrollToComments();
        }

        // Scroll to comments
        function scrollToComments() {
            const target = document.getElementById('commentForm') || document.getElementById('commentsSection');
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
            
            // Focus on textarea if logged in
            const textarea = document.querySelector('textarea[name="comment"]');
            if (textarea) {
                setTimeout(() => {
                    textarea.focus();
                }, 500);
            }
        }

        // Show bookmark message if exists
        <?php if ($bookmark_message): ?>
            showToast("<?= htmlspecialchars($bookmark_message) ?>", 'success');
        <?php endif; ?>

        // Show comment messages if exist
        <?php if ($comment_success): ?>
            showToast("<?= htmlspecialchars($comment_success) ?>", 'success');
        <?php endif; ?>

        <?php if ($comment_error): ?>
            showToast("<?= htmlspecialchars($comment_error) ?>", 'error');
        <?php endif; ?>

        // Initialize tooltips
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (!$is_guest): ?>
                // Add tooltips to social buttons (only for logged-in users)
                const tooltips = {
                    '.fa-facebook-f': 'Share on Facebook',
                    '.fa-twitter': 'Share on Twitter',
                    '.fa-linkedin-in': 'Share on LinkedIn',
                    '.fa-whatsapp': 'Share on WhatsApp',
                    '.fa-link': 'Copy article link'
                };
                
                Object.entries(tooltips).forEach(([selector, text]) => {
                    const element = document.querySelector(selector);
                    if (element) {
                        element.parentElement.title = text;
                    }
                });
            <?php endif; ?>
            
            // Scroll to comments if comment was just posted
            if (window.location.hash === '#comment') {
                scrollToComments();
            }
        });

        // Guest feature restriction handler
        <?php if ($is_guest): ?>
        document.addEventListener('click', function(e) {
            // Prevent clicking on disabled features
            if (e.target.closest('.guest-disabled') || 
                e.target.closest('button[onclick*="showLoginPrompt"]')) {
                e.preventDefault();
                e.stopPropagation();
                return;
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>