<?php
require_once __DIR__ . '/config/database.php';

if (empty($_COOKIE[session_name()])) {
    header('Cache-Control: public, s-maxage=60, stale-while-revalidate=300');
    header('Location: guest-feed.php', true, 302);
    exit;
}

session_start();

if (empty($_SESSION['user_id'])) {
    header("Location: guest-feed.php");
    exit;
}

if (isset($_GET['action']) && in_array($_GET['action'], ['generate_seed', 'refresh_seed'], true)) {
    $_SESSION['random_seed'] = random_int(1, 1000000);
    json_response(['success' => true, 'seed' => (int)$_SESSION['random_seed']]);
}

// Get user info
$user_id = (int)$_SESSION['user_id'];
$user_query = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user_result = $user_query->get_result();
$user = $user_result->fetch_assoc();
$user_query->close();

// Create a session-based seed for consistent random ordering across pagination
if (!isset($_SESSION['random_seed'])) {
    $_SESSION['random_seed'] = random_int(1, 1000000);
}
$random_seed = (int)$_SESSION['random_seed'];

// Fetch category & search from URL
$selected_category = $_GET['cat'] ?? null;
$search_query = trim($_GET['search'] ?? '');

// Calculate offset for pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 35;
$offset = ($page - 1) * $limit;

// Fetch news based on selected category, search query or all news
$where_conditions = [];
$params = [];
$types = '';

if ($selected_category && $selected_category !== 'All') {
    $where_conditions[] = "n.category = ?";
    $params[] = $selected_category;
    $types .= 's';
}

if ($search_query !== '') {
    $where_conditions[] = "(n.title LIKE ? OR n.content LIKE ? OR n.category LIKE ? OR COALESCE(a.name, n.author, '') LIKE ?)";
    $like = "%$search_query%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'ssss';
}

$whereSql = "WHERE n.status = 'published'";
if (!empty($where_conditions)) {
    $whereSql .= " AND " . implode(" AND ", $where_conditions);
}

// Count total matching rows with prepared statement (join authors only when search references author name)
$count_from = $search_query !== ''
    ? "FROM news n LEFT JOIN authors a ON n.author_id = a.id"
    : "FROM news n";
$count_query = "SELECT COUNT(*) as total $count_from $whereSql";
if (!empty($params)) {
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->bind_param($types, ...$params);
    $count_stmt->execute();
    $total_news = (int)($count_stmt->get_result()->fetch_assoc()['total'] ?? 0);
    $count_stmt->close();
} else {
    $total_news = (int)($conn->query($count_query)->fetch_assoc()['total'] ?? 0);
}
$total_pages = max(1, (int)ceil($total_news / $limit));
if ($page > $total_pages) {
    $page = $total_pages;
    $offset = ($page - 1) * $limit;
}

// Build main query with explicit columns (no SELECT * or full-body payload)
$query = "
    SELECT n.id,
           n.title,
           LEFT(COALESCE(n.content, ''), 320) AS content,
           n.category,
           n.created_at,
           n.image,
           COALESCE(a.name, n.author, 'NewsHub') AS display_author
    FROM news n
    LEFT JOIN authors a ON n.author_id = a.id
    $whereSql
";
if ($search_query === '') {
    $query .= " ORDER BY (n.created_at >= NOW() - INTERVAL 36 HOUR) DESC, CASE WHEN n.created_at >= NOW() - INTERVAL 36 HOUR THEN UNIX_TIMESTAMP(n.created_at) ELSE 0 END DESC, RAND($random_seed) LIMIT ? OFFSET ?";
} else {
    $query .= " ORDER BY n.created_at DESC LIMIT ? OFFSET ?";
}

$stmt = $conn->prepare($query);
$bindTypes = $types . 'ii';
$bindParams = array_merge($params, [$limit, $offset]);
$stmt->bind_param($bindTypes, ...$bindParams);
$stmt->execute();
$news_res = $stmt->get_result();

// Get user's bookmarked news
$bookmarked_news = [];
$bookmark_stmt = $conn->prepare("SELECT news_id FROM bookmarks WHERE user_id = ?");
$bookmark_stmt->bind_param("i", $user_id);
$bookmark_stmt->execute();
$bookmark_result = $bookmark_stmt->get_result();
while ($row = $bookmark_result->fetch_assoc()) {
    $bookmarked_news[] = (int)$row['news_id'];
}
$bookmark_stmt->close();

$total_bookmarks = count($bookmarked_news);

// Get user's reading stats
$total_comments = 0;
if ($comment_stmt = $conn->prepare("SELECT COUNT(*) as total FROM comments WHERE user_id = ?")) {
    $comment_stmt->bind_param("i", $user_id);
    $comment_stmt->execute();
    $total_comments = (int)($comment_stmt->get_result()->fetch_assoc()['total'] ?? 0);
    $comment_stmt->close();
}

// Get random news for sidebar (explicit minimal columns)
$random_news_query = "
    SELECT n.id, n.title, n.category
    FROM news n
    WHERE n.status = 'published'
    ORDER BY RAND()
    LIMIT 8
";
$random_news_res = $conn->query($random_news_query);

// Get trending news (pre-aggregated derived joins instead of SELECT * + per-row N+1 subqueries)
$trending_query = "
    SELECT n.id,
           n.title,
           COALESCE(v.cnt, 0) AS view_count,
           COALESCE(b.cnt, 0) AS bookmark_count
    FROM news n
    LEFT JOIN (
        SELECT news_id, COUNT(*) AS cnt FROM views GROUP BY news_id
    ) v ON v.news_id = n.id
    LEFT JOIN (
        SELECT news_id, COUNT(*) AS cnt FROM bookmarks GROUP BY news_id
    ) b ON b.news_id = n.id
    WHERE n.status = 'published'
    ORDER BY view_count DESC, bookmark_count DESC, n.created_at DESC
    LIMIT 6
";
$trending_res = $conn->query($trending_query);

// Categories array with updated working FontAwesome icons
$categories = [
    "All" => "newspaper",  // Show all news
    "World" => "globe",
    "Business" => "briefcase",
    "Technology" => "laptop-code",
    "Health" => "heart-pulse",
    "Entertainment" => "film",
    "Sports" => "futbol",
    "Environment" => "leaf",
    "Science" => "flask",
    "Politics" => "landmark"
];

// If it's an AJAX request, return JSON and exit
$is_ajax = isset($_GET['ajax']) || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
if ($is_ajax) {
    $news_data = [];
    while ($news = $news_res->fetch_assoc()) {
        $web_path = resolve_media_url($news['image'] ?? '', 'assets/images/news-fallback.svg');

        $news_data[] = [
            'id' => (int)$news['id'],
            'title' => e($news['title']),
            'content' => e(mb_substr(strip_tags($news['content']), 0, 100)) . '...',
            'category' => e(strtoupper($news['category'])),
            'date' => date('M d, Y', strtotime($news['created_at'])),
            'image' => $web_path,
            'is_bookmarked' => in_array((int)$news['id'], $bookmarked_news, true),
            'author' => e($news['display_author'] ?? ($news['author'] ?? 'NewsHub'))
        ];
    }

    header('Content-Type: application/json');
    echo json_encode([
        'news' => $news_data,
        'count' => $news_res->num_rows,
        'total' => $total_news,
        'page' => $page,
        'total_pages' => $total_pages,
        'search_query' => $search_query,
        'selected_category' => $selected_category
    ]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>News Hub - Stay Informed</title>
    <?= nh_render_seo_meta([
        'title'       => 'NewsHub India — Personalized News Dashboard',
        'description' => 'Read breaking Indian and global news across Business, Technology, Science, Health, Sports, Politics, and Entertainment.',
        'url'         => nh_seo_url(''),
    ]) ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <?php include_once __DIR__ . '/includes/theme-motion.php'; ?>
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

        /* Logout Modal Styles */
        .logout-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(4px);
            animation: fadeIn 0.3s ease;
        }

        .logout-modal.show {
            display: flex;
        }

        .logout-modal-content {
            background: white;
            border-radius: 24px;
            padding: 32px;
            width: 90%;
            max-width: 400px;
            box-shadow: 0 25px 50px rgba(19, 78, 94, 0.25);
            animation: slideUp 0.4s ease;
            border: 1px solid rgba(113, 178, 128, 0.2);
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .logout-modal-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 24px;
            background: linear-gradient(135deg, rgba(19, 78, 94, 0.1) 0%, rgba(46, 139, 87, 0.14) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 4px solid rgba(113, 178, 128, 0.35);
        }

        .logout-modal-icon i {
            font-size: 32px;
            background: linear-gradient(135deg, #134E5E 0%, #2E8B57 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .logout-modal-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--dark-green);
            text-align: center;
            margin-bottom: 12px;
        }

        .logout-modal-text {
            color: var(--text-light);
            text-align: center;
            line-height: 1.5;
            margin-bottom: 32px;
            font-size: 15px;
        }

        .logout-modal-buttons {
            display: flex;
            gap: 16px;
            margin-top: 8px;
        }

        .logout-modal-cancel {
            flex: 1;
            padding: 14px 20px;
            border: 2px solid var(--light-green);
            border-radius: 12px;
            background: white;
            color: var(--dark-green);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 15px;
        }

        .logout-modal-cancel:hover {
            background: var(--light-bg);
            transform: translateY(-2px);
        }

        .logout-modal-confirm {
            flex: 1;
            padding: 14px 20px;
            background: linear-gradient(135deg, var(--dark-green) 0%, var(--light-green) 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 15px;
            box-shadow: 0 4px 15px rgba(19, 78, 94, 0.3);
        }

        .logout-modal-confirm:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(113, 178, 128, 0.4);
        }

        .logout-modal-confirm:active {
            transform: translateY(0);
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
            background: var(--gradient-bg);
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

        /* Mobile adjustment */
        @media (max-width: 768px) {
            #backToTop {
                bottom: 20px;
                right: 20px;
                width: 48px;
                height: 48px;
            }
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

        /* Toast Container */
        .toast-container {
            position: fixed;
            top: 90px;
            right: 20px;
            z-index: 9999;
        }

        .toast {
            background: white;
            border-radius: 16px;
            padding: 18px;
            min-width: 300px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            margin-bottom: 14px;
            display: flex;
            gap: 14px;
            border-left: 5px solid;
            transform: translateX(120%);
            transition: transform 0.4s ease;
        }

        .toast.show {
            transform: translateX(0);
        }

        .toast.success {
            border-left-color: #10b981;
        }

        .toast.error {
            border-left-color: #ef4444;
        }

        .toast.info {
            border-left-color: #3b82f6;
        }

        .toast-icon {
            font-size: 22px;
        }

        .toast.success .toast-icon {
            color: #10b981;
        }

        .toast.error .toast-icon {
            color: #ef4444;
        }

        .toast.info .toast-icon {
            color: #3b82f6;
        }

        .toast-content {
            flex: 1;
        }

        .toast-title {
            font-weight: 600;
            margin-bottom: 4px;
        }

        .toast-message {
            font-size: 14px;
            color: #555;
        }

        .toast-close {
            background: none;
            border: none;
            cursor: pointer;
            color: #999;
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
            background: linear-gradient(180deg, #0a2f3a 0%, #134E5E 65%, #175c6d 100%);
            border-right: 1px solid rgba(156, 203, 134, 0.16);
        }

        /* Grid / List View Switcher */
        .nh-view-switcher {
            display: inline-flex;
            align-items: center;
            background: #fff;
            border: 1.5px solid #cfe5d3;
            border-radius: 9999px;
            padding: 3px;
            gap: 4px;
        }

        .nh-view-btn {
            border: none;
            background: transparent;
            color: #5D737E;
            padding: 6px 14px;
            border-radius: 9999px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }

        .nh-view-btn.active {
            background: linear-gradient(135deg, #134E5E, #71B280);
            color: #fff;
        }

        #newsGrid.nh-feed-list {
            grid-template-columns: 1fr !important;
        }

        #newsGrid.nh-feed-list>div:not(.col-span-full) {
            display: grid;
            grid-template-columns: 280px 1fr;
        }

        #newsGrid.nh-feed-list>div:not(.col-span-full)>div:first-child {
            height: 100% !important;
            min-height: 210px;
        }

        @media (max-width: 768px) {
            #newsGrid.nh-feed-list>div:not(.col-span-full) {
                grid-template-columns: 1fr;
            }

            #newsGrid.nh-feed-list>div:not(.col-span-full)>div:first-child {
                height: 192px !important;
                min-height: 192px;
            }
        }

        .content-with-fixed {
            margin-left: 280px;
            margin-top: 64px;
            min-height: calc(100vh - 64px);
            transition: margin-left 0.3s ease;
        }

        /* Notification Dropdown Styles */
        .notif-dropdown {
            position: absolute;
            right: 0;
            top: 40px;
            width: 360px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
            z-index: 1000;
            display: none;
            overflow: hidden;
            border: 1px solid rgba(113, 178, 128, 0.2);
        }

        .notif-dropdown.show {
            display: block;
            animation: dropdownFade 0.3s ease;
        }

        @keyframes dropdownFade {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .notif-header {
            padding: 15px 20px;
            background: linear-gradient(135deg, #134E5E, #71B280);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .notif-header h4 {
            font-size: 1rem;
            font-weight: 600;
            margin: 0;
        }

        .mark-all-read {
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.9);
            cursor: pointer;
            transition: all 0.3s;
        }

        .mark-all-read:hover {
            color: white;
            text-decoration: underline;
        }

        .notif-list {
            max-height: 400px;
            overflow-y: auto;
        }

        .notif-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: all 0.3s;
            background: white;
        }

        .notif-item.unread {
            background: #f0f9ff;
        }

        .notif-item:hover {
            background: #f9f9f9;
            transform: translateX(5px);
        }

        .notif-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #71B280, #9CCB86);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            flex-shrink: 0;
        }

        .notif-content {
            flex: 1;
        }

        .notif-title {
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 4px;
            font-size: 0.9rem;
        }

        .notif-message {
            font-size: 0.8rem;
            color: #64748b;
            margin-bottom: 4px;
        }

        .notif-time {
            font-size: 0.7rem;
            color: #94a3b8;
        }

        .notif-footer {
            padding: 12px 20px;
            text-align: center;
            border-top: 1px solid #e2e8f0;
            background: #f8fafc;
        }

        .notif-footer a {
            color: #71B280;
            font-size: 0.85rem;
            text-decoration: none;
            font-weight: 500;
        }

        .notif-footer a:hover {
            color: #134E5E;
        }

        .notif-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ef4444;
            color: white;
            font-size: 0.7rem;
            padding: 2px 6px;
            border-radius: 20px;
            min-width: 18px;
            text-align: center;
            display: none;
        }

        .notif-badge.show {
            display: block;
        }

        /* Bell Animation */
        @keyframes bellRing {
            0% {
                transform: rotate(0);
            }

            25% {
                transform: rotate(15deg);
            }

            50% {
                transform: rotate(-15deg);
            }

            75% {
                transform: rotate(5deg);
            }

            100% {
                transform: rotate(0);
            }
        }

        .bell-ring {
            animation: bellRing 0.5s ease;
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

        @keyframes pulse {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0.5;
            }
        }

        .animate-pulse {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        /* Loading skeleton */
        .skeleton {
            background: linear-gradient(90deg, #f0f7f1 25%, #e4ede6 50%, #f0f7f1 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
        }

        @keyframes loading {
            0% {
                background-position: 200% 0;
            }

            100% {
                background-position: -200% 0;
            }
        }

        /* Bookmark animation */
        @keyframes bookmarkPop {
            0% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.3);
            }

            100% {
                transform: scale(1);
            }
        }

        .bookmark-pop {
            animation: bookmarkPop 0.3s ease;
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

            .notif-dropdown {
                width: 320px;
                right: -10px;
            }
        }

        /* Smooth transitions */
        .transition-all {
            transition: all 0.3s ease;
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
            color: #FBBF24 !important;
        }

        /* Loading spinner */
        .loading-spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #71B280;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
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
            min-width: 44px;
            min-height: 44px;
            padding: 0 10px;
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
            background: var(--gradient-bg);
            color: white;
            border: none;
        }

        .page-link.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Random Shuffle Button */
        .shuffle-btn {
            background: linear-gradient(135deg, #134E5E 0%, #2E8B57 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .shuffle-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(19, 78, 94, 0.28);
        }

        .shuffle-btn:active {
            transform: translateY(0);
        }
    </style>
</head>

<body class="bg-gray-50">
    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- Fixed Header -->
    <div class="header-fixed">
        <nav class="bg-[#134E5E] text-white shadow-lg">
            <div class="container mx-auto px-4 py-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-4">
                        <div class="flex items-center space-x-2">
                            <a href="index.php" class="flex items-center space-x-2 hover:opacity-80 transition">
                                <i class="fas fa-tree w-6 h-6 text-[#71B280]"></i>
                                <h1 class="text-xl font-bold">News Hub</h1>
                            </a>
                        </div>
                        <div class="hidden md:flex space-x-1">
                            <?php
                            $limited_categories = array_slice($categories, 0, 6);
                            foreach ($limited_categories as $cat_name => $icon):
                                if ($cat_name === "All") $class = 'bg-[#71B280] text-white';
                                else $class = 'hover:bg-[#71B280]/20';
                            ?>
                                <a href="index.php?cat=<?= urlencode($cat_name) ?>"
                                    class="px-3 py-1 rounded-full text-sm transition-colors duration-200 <?= $class ?> <?= ($selected_category == $cat_name) ? 'bg-[#71B280]/30' : '' ?>">
                                    <?= htmlspecialchars($cat_name) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="flex items-center space-x-4">
                        <!-- Search Bar -->
                        <div class="relative hidden md:block">
                            <input type="text"
                                name="search"
                                id="searchInput"
                                value="<?= htmlspecialchars($search_query) ?>"
                                placeholder="Search news..."
                                class="bg-white/10 text-white placeholder-white/70 px-4 py-2 rounded-full focus:outline-none focus:ring-2 focus:ring-[#71B280] pl-10 w-64"
                                autocomplete="off">
                            <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-white/70 w-4 h-4"></i>
                        </div>

                        <!-- Notification Bell -->
                        <div class="relative">
                            <button onclick="toggleNotifications()" class="relative focus:outline-none group" id="bellButton">
                                <i class="fas fa-bell text-xl group-hover:text-[#71B280] transition-colors"></i>
                                <span id="notifBadge" class="notif-badge">0</span>
                            </button>

                            <!-- Notification Dropdown -->
                            <div id="notifDropdown" class="notif-dropdown">
                                <div class="notif-header">
                                    <h4><i class="fas fa-bell mr-2"></i>Notifications</h4>
                                    <span class="mark-all-read" onclick="markAllAsRead()">Mark all as read</span>
                                </div>
                                <div id="notifList" class="notif-list">
                                    <div class="p-4 text-center text-gray-500">
                                        <i class="fas fa-spinner fa-spin mr-2"></i>Loading...
                                    </div>
                                </div>
                                <div class="notif-footer" style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                                    <a href="user/notifications.php">View all <i class="fas fa-arrow-right ml-1"></i></a>
                                    <a href="user/profile.php#preferences-section" style="color:#5D737E;font-size:0.8rem;"><i class="fas fa-sliders-h mr-1"></i>Mute / Digest</a>
                                </div>
                            </div>
                        </div>

                        <!-- User Profile -->
                        <div class="relative group">
                            <button class="flex items-center space-x-2 focus:outline-none">
                                <div class="w-9 h-9 rounded-full bg-gradient-to-br from-[#71B280] to-[#9CCB86] flex items-center justify-center text-white font-semibold shadow-md">
                                    <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
                                </div>
                                <span class="hidden md:inline text-sm font-medium"><?= htmlspecialchars($user['name'] ?? 'User') ?></span>
                                <i class="fas fa-chevron-down w-4 h-4 hidden md:block"></i>
                            </button>

                            <!-- Dropdown Menu -->
                            <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-2 z-50 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200">
                                <div class="px-4 py-3 border-b border-gray-100">
                                    <p class="text-sm font-semibold text-gray-800"><?= htmlspecialchars($user['name'] ?? 'User') ?></p>
                                    <p class="text-xs text-gray-600 truncate"><?= htmlspecialchars($user['email'] ?? '') ?></p>
                                </div>
                                <a href="user/profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-user mr-2"></i> My Profile
                                </a>
                                <a href="user/bookmarks.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-bookmark mr-2"></i> My Bookmarks (<?= $total_bookmarks ?>)
                                </a>
                                <a href="trending.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-fire mr-2"></i> Trending News
                                </a>
                                <a href="user/reading-history.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-history mr-2"></i> Reading History
                                </a>
                                <a href="user/notifications.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-bell mr-2"></i> Notifications
                                </a>
                                <a href="user/login-history.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fa-solid fa-user-shield mr-2"></i> Login History
                                </a>
                                <a href="user/change-password.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-key mr-2"></i> Change Password
                                </a>
                                <button type="button"
                                    onclick="openLogoutModal()"
                                    class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-gray-50">
                                    <i class="fas fa-sign-out-alt mr-2"></i> Logout
                                </button>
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
                            placeholder="Search news..."
                            class="w-full bg-white/10 text-white placeholder-white/70 px-4 py-2.5 text-base rounded-full focus:outline-none focus:ring-2 focus:ring-[#71B280] pl-10"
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
                    <h2 class="text-xl font-bold text-white">Categories</h2>
                    <button id="closeSidebar" class="md:hidden text-white">
                        <i class="fas fa-times w-5 h-5"></i>
                    </button>
                </div>
                <ul class="space-y-2">
                    <?php foreach ($categories as $cat_name => $icon): ?>
                        <li>
                            <a href="index.php?cat=<?= urlencode($cat_name) ?>"
                                class="flex items-center gap-3 p-3 rounded-lg hover:bg-[#71B280]/20 <?= ($selected_category == $cat_name) ? 'bg-[#71B280]/30 shadow-md' : '' ?> transition-all duration-200 group">
                                <div class="p-2 rounded-lg bg-[#71B280]/30 group-hover:bg-[#71B280]/40 transition-all duration-200">
                                    <i class="fas fa-<?= $icon ?> w-4 h-4 text-white"></i>
                                </div>
                                <span class="font-medium text-white"><?= htmlspecialchars($cat_name) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <!-- Trending News Section -->
                <div class="mt-8 pt-6 border-t border-[#71B280]/30">
                    <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                        <i class="fas fa-fire mr-2 text-[#9CCB86]"></i>
                        Trending Now
                    </h3>
                    <div class="space-y-3">
                        <?php while ($trending = $trending_res->fetch_assoc()): ?>
                            <a href="article.php?id=<?= $trending['id'] ?>" class="block">
                                <div class="flex items-center space-x-3 p-3 rounded-lg hover:bg-[#71B280]/10 transition-colors duration-200">
                                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-[#134E5E] to-[#2E8B57] border border-[#71B280]/40 flex items-center justify-center">
                                        <i class="fas fa-fire w-4 h-4 text-white"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-medium text-sm text-white line-clamp-2"><?= htmlspecialchars($trending['title']) ?></p>
                                        <div class="flex items-center gap-2 mt-1">
                                            <span class="text-xs text-[#71B280]">
                                                <i class="fas fa-eye"></i> <?= $trending['view_count'] ?? 0 ?>
                                            </span>
                                            <span class="text-xs text-[#FFD166]">
                                                <i class="fas fa-bookmark"></i> <?= $trending['bookmark_count'] ?? 0 ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        <?php endwhile; ?>
                    </div>
                </div>

                <!-- Random News Section -->
                <div class="mt-8 pt-6 border-t border-[#71B280]/30">
                    <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                        <i class="fas fa-random mr-2 text-[#71B280]"></i>
                        Random Picks
                    </h3>
                    <div class="space-y-3">
                        <?php
                        // Reset pointer for random news
                        $random_news_res->data_seek(0);
                        while ($random = $random_news_res->fetch_assoc()):
                        ?>
                            <a href="article.php?id=<?= $random['id'] ?>" class="block">
                                <div class="flex items-center space-x-3 p-3 rounded-lg hover:bg-[#71B280]/10 transition-colors duration-200">
                                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-[#71B280] to-[#9CCB86] flex items-center justify-center">
                                        <i class="fas fa-newspaper w-4 h-4 text-white"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-medium text-sm text-white line-clamp-2"><?= htmlspecialchars($random['title']) ?></p>
                                        <p class="text-xs text-[#71B280] mt-1"><?= htmlspecialchars($random['category']) ?></p>
                                    </div>
                                </div>
                            </a>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content with fixed header and sidebar margins -->
        <div class="flex-1 min-w-0 content-with-fixed" id="mainContent">
            <div class="p-4 sm:p-6 md:p-8">
                <!-- Mobile Menu Button -->
                <div class="md:hidden flex justify-between items-center mb-5">
                    <button id="openSidebar" aria-label="Open categories menu" class="bg-[#134E5E] text-white min-w-[44px] min-h-[44px] p-2.5 rounded-lg inline-flex items-center justify-center">
                        <i class="fas fa-bars w-5 h-5"></i>
                    </button>
                    <h1 class="text-xl font-bold gradient-text">News Hub</h1>
                </div>

                <!-- Welcome Section with Shuffle Button -->
                <div class="bg-gradient-to-r from-[#134E5E] to-[#71B280] rounded-2xl p-5 sm:p-6 text-white mb-8 card-shadow animate-fadeIn">
                    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                        <div class="min-w-0">
                            <h1 class="text-2xl md:text-3xl font-bold mb-2">Welcome back, <?= htmlspecialchars($user['name'] ?? 'Reader') ?>!</h1>
                            <p class="text-white/90">
                                <?php if ($selected_category && $selected_category !== 'All'): ?>
                                    Exploring <?= htmlspecialchars($selected_category) ?> news
                                <?php elseif (!empty($search_query)): ?>
                                    Search results for "<?= htmlspecialchars($search_query) ?>"
                                <?php else: ?>
                                    Browse all news articles in random order
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="w-full md:w-auto mt-2 md:mt-0 flex flex-col md:flex-row items-stretch md:items-center gap-3 md:gap-4">
                            <div class="grid grid-cols-3 gap-2 sm:flex sm:gap-3">
                                <div class="text-center px-3 py-2 bg-white/20 rounded-xl backdrop-blur-sm">
                                    <p class="text-xl sm:text-2xl font-bold"><?= $total_news ?></p>
                                    <p class="text-xs sm:text-sm opacity-90">Total News</p>
                                </div>
                                <div class="text-center px-3 py-2 bg-white/20 rounded-xl backdrop-blur-sm">
                                    <p class="text-xl sm:text-2xl font-bold"><?= $total_bookmarks ?></p>
                                    <p class="text-xs sm:text-sm opacity-90">Bookmarks</p>
                                </div>
                                <div class="text-center px-3 py-2 bg-white/20 rounded-xl backdrop-blur-sm">
                                    <p class="text-xl sm:text-2xl font-bold"><?= $total_pages ?></p>
                                    <p class="text-xs sm:text-sm opacity-90">Pages</p>
                                </div>
                            </div>
                            <?php if (empty($search_query)): ?>
                                <button onclick="reshuffleNews()" class="shuffle-btn justify-center min-h-[44px]">
                                    <i class="fas fa-random"></i> Shuffle News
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
                                echo "Search Results for: \"" . htmlspecialchars($search_query) . "\"";
                            } elseif ($selected_category) {
                                echo ($selected_category === 'All') ? "All News Articles " : "News in " . htmlspecialchars($selected_category);
                            } else {
                                echo "All News Articles ";
                            }
                            ?>
                        </h1>
                        <p class="text-gray-600" id="pageSubtitle">
                            <?php
                            if (!empty($search_query)) {
                                echo "Showing results matching your search query";
                            } elseif ($selected_category && $selected_category !== 'All') {
                                echo "Stay updated with the latest in " . htmlspecialchars($selected_category);
                            } else {
                                echo "Discover news articles from various categories";
                            }
                            ?>
                        </p>
                    </div>

                    <div class="mt-4 md:mt-0 flex flex-wrap items-center gap-3">
                        <div id="resultsCount" class="inline-block bg-[#F0F7F1] text-[#134E5E] px-4 py-2 rounded-full font-medium">
                            Showing <?= min($limit, $news_res->num_rows) ?> of <?= $total_news ?> articles
                            <?php if (empty($search_query)): ?>
                                <span class="ml-2 text-[#71B280]">
                                    <i class="fas fa-random"></i> Random
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="nh-view-switcher" role="group" aria-label="Article Layout View">
                            <button type="button" class="nh-view-btn active" data-feed-view="grid" onclick="setFeedView('grid')">
                                <i class="fas fa-th-large"></i> Grid
                            </button>
                            <button type="button" class="nh-view-btn" data-feed-view="list" onclick="setFeedView('list')">
                                <i class="fas fa-list"></i> List
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Loading Spinner -->
                <div id="loadingSpinner" class="hidden flex flex-col items-center justify-center py-12">
                    <div class="relative">
                        <div class="loading-spinner"></div>
                    </div>
                    <p class="text-gray-600 mt-4">Loading news articles...</p>
                </div>

                <!-- News Grid -->
                <div id="newsGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php
                    // Reset pointer for news
                    $news_res->data_seek(0);
                    $counter = 0;
                    while ($news = $news_res->fetch_assoc()):
                        $counter++;
                        $is_bookmarked = in_array($news['id'], $bookmarked_news);
                    ?>
                        <div class="bg-white rounded-2xl overflow-hidden card-shadow hover-lift animate-fadeIn" style="animation-delay: <?= $counter * 0.1 ?>s;">
                            <!-- News Image -->
                            <?php
                            $web_path = resolve_media_url($news['image'] ?? '', 'assets/images/news-fallback.svg');
                            $fallback_svg = app_url('assets/images/news-fallback.svg');
                            ?>
                            <div class="relative h-48 overflow-hidden bg-[#0a2f3a]">
                                <img src="<?= htmlspecialchars($web_path) ?>"
                                    alt="<?= htmlspecialchars($news['title']) ?>"
                                    class="w-full h-full object-cover transition-transform duration-500 hover:scale-105"
                                    onerror="this.onerror=null; this.src='<?= htmlspecialchars($fallback_svg) ?>';">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent pointer-events-none"></div>
                                <div class="absolute top-4 left-4">
                                    <span class="bg-[#134E5E] text-white text-xs font-semibold px-3 py-1 rounded-full">
                                        <?= htmlspecialchars(strtoupper($news['category'])) ?>
                                    </span>
                                </div>
                                <div class="absolute top-4 right-4">
                                    <button onclick="toggleBookmark(<?= $news['id'] ?>)"
                                        class="bookmark-btn bg-white/20 backdrop-blur-sm p-2 rounded-full hover:bg-white/30 transition-all duration-200"
                                        id="bookmark-<?= $news['id'] ?>"
                                        data-bookmarked="<?= $is_bookmarked ? 'true' : 'false' ?>">
                                        <i class="fas fa-bookmark w-4 h-4 <?= $is_bookmarked ? 'bookmarked text-yellow-400' : 'text-white' ?>"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- News Content -->
                            <div class="p-6">
                                <div class="flex items-center justify-between mb-3">
                                    <span class="text-xs text-gray-500 flex items-center">
                                        <i class="fas fa-calendar-alt w-3 h-3 mr-1"></i>
                                        <?= date('M d, Y', strtotime($news['created_at'])) ?>
                                    </span>
                                    <span class="text-xs text-gray-500 flex items-center">
                                        <i class="fas fa-user w-3 h-3 mr-1"></i>
                                        <?= htmlspecialchars($news['display_author'] ?? 'NewsHub') ?>
                                    </span>
                                </div>

                                <h3 class="text-lg font-bold text-gray-800 mb-3 line-clamp-2"><?= htmlspecialchars($news['title']) ?></h3>
                                <p class="text-gray-600 mb-4 text-sm line-clamp-3"><?= htmlspecialchars(substr($news['content'], 0, 120)) ?>...</p>

                                <div class="flex items-center justify-between">
                                    <a href="article.php?id=<?= $news['id'] ?>"
                                        class="inline-flex items-center text-[#134E5E] font-medium hover:text-[#71B280] transition-colors duration-200">
                                        Read Full Story
                                        <i class="fas fa-arrow-right w-4 h-4 ml-2"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>

                    <?php if ($news_res->num_rows == 0): ?>
                        <div class="col-span-full">
                            <div class="bg-white rounded-2xl p-12 text-center card-shadow animate-fadeIn">
                                <div class="w-20 h-20 mx-auto mb-6 rounded-full bg-gradient-to-br from-[#F0F7F1] to-[#E4EDE6] flex items-center justify-center">
                                    <i class="fas fa-search text-[#71B280] text-2xl"></i>
                                </div>
                                <h3 class="text-xl font-bold text-gray-800 mb-3">No news articles found</h3>
                                <p class="text-gray-600 mb-8 max-w-md mx-auto">
                                    <?php if (!empty($search_query)): ?>
                                        We couldn't find any articles matching "<?= htmlspecialchars($search_query) ?>". Try different keywords or browse all news.
                                    <?php elseif ($selected_category && $selected_category !== 'All'): ?>
                                        No articles available in <?= htmlspecialchars($selected_category) ?> category at the moment.
                                    <?php else: ?>
                                        No news articles are currently available.
                                    <?php endif; ?>
                                </p>
                                <a href="index.php"
                                    class="inline-flex items-center bg-gradient-to-r from-[#134E5E] to-[#71B280] text-white px-6 py-3 rounded-full font-medium hover:shadow-lg transition-all duration-200">
                                    <i class="fas fa-newspaper mr-2"></i>
                                    Browse All News
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination mt-12">
                        <?php if ($page > 1): ?>
                            <a href="index.php?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="page-link">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                <a href="index.php?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"
                                    class="page-link <?= $i == $page ? 'active' : '' ?>">
                                    <?= $i ?>
                                </a>
                            <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                <span class="page-link disabled">...</span>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                            <a href="index.php?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="page-link">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Footer -->
                <footer class="mt-12 pt-8 border-t border-gray-200">
                    <div class="bg-gradient-to-r from-[#134E5E] to-[#71B280] rounded-2xl p-8 text-white">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                            <div>
                                <div class="flex items-center space-x-2 mb-4">
                                    <i class="fas fa-tree text-[#9CCB86]"></i>
                                    <h3 class="text-xl font-bold">News Hub</h3>
                                </div>
                                <p class="text-white/80 text-sm">Your complete source for news from around the world. No limits, just news.</p>
                            </div>
                            <div>
                                <h4 class="font-semibold mb-4">Quick Links</h4>
                                <ul class="space-y-2 text-sm">
                                    <li><a href="index.php" class="hover:text-[#9CCB86] transition-colors">All News</a></li>
                                    <li><a href="trending.php" class="hover:text-[#9CCB86] transition-colors">Trending</a></li>
                                    <li><a href="user/bookmarks.php" class="hover:text-[#9CCB86] transition-colors">Bookmarks</a></li>
                                    <li><a href="user/profile.php" class="hover:text-[#9CCB86] transition-colors">Profile</a></li>
                                    <li><a href="user/notifications.php" class="hover:text-[#9CCB86] transition-colors">Notifications</a></li>
                                </ul>
                            </div>
                            <div>
                                <h4 class="font-semibold mb-4">Categories</h4>
                                <ul class="space-y-2 text-sm">
                                    <?php foreach (array_slice($categories, 1, 5) as $cat_name => $icon): ?>
                                        <li><a href="index.php?cat=<?= urlencode($cat_name) ?>" class="hover:text-[#9CCB86] transition-colors"><?= htmlspecialchars($cat_name) ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <div>
                                <h4 class="font-semibold mb-4">Stats</h4>
                                <ul class="space-y-2 text-sm">
                                    <li>Total Articles: <?= $total_news ?></li>
                                    <li>Your Bookmarks: <?= $total_bookmarks ?></li>
                                    <li>Total Pages: <?= $total_pages ?></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </footer>
            </div>
        </div>
    </div>

    <!-- Logout Confirmation Modal -->
    <div id="logoutModal" class="logout-modal">
        <div class="logout-modal-content">
            <div class="logout-modal-icon">
                <i class="fas fa-sign-out-alt"></i>
            </div>
            <h2 class="logout-modal-title">Logout Confirmation</h2>
            <p class="logout-modal-text">
                Are you sure you want to logout? You'll need to sign in again to access your bookmarks and personalized content.
            </p>
            <div class="logout-modal-buttons">
                <button type="button" class="logout-modal-cancel" onclick="closeLogoutModal()">
                    <i class="fas fa-times mr-2"></i> Cancel
                </button>
                <form id="logoutForm" action="user/logout.php" method="POST" style="display: none;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="logout" value="1">
                </form>
                <button type="button" class="logout-modal-confirm" onclick="submitLogout()">
                    <i class="fas fa-sign-out-alt mr-2"></i> Logout
                </button>
            </div>
        </div>
    </div>

    <!-- Back to Top Button -->
    <button id="backToTop" title="Back to Top">
        <i class="fas fa-arrow-up"></i>
    </button>

    <script>
        // ========== NOTIFICATION SYSTEM ==========
        let notificationInterval = null;
        let lastUnreadCount = 0;

        function toggleNotifications() {
            const dropdown = document.getElementById('notifDropdown');
            dropdown.classList.toggle('show');
            if (dropdown.classList.contains('show')) {
                loadNotifications();
            }
        }

        const CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;

        async function loadNotifications() {
            try {
                const response = await fetch('api/notifications.php?action=fetch');
                const data = await response.json();

                const notifList = document.getElementById('notifList');
                const badge = document.getElementById('notifBadge');

                // Update badge
                if (data.unread > 0) {
                    badge.textContent = data.unread;
                    badge.classList.add('show');
                    // Animate bell if new notifications
                    if (data.unread > lastUnreadCount) {
                        const bell = document.querySelector('#bellButton i');
                        bell.classList.add('bell-ring');
                        setTimeout(() => bell.classList.remove('bell-ring'), 500);
                        showToast('New notification received!', 'info');
                    }
                    lastUnreadCount = data.unread;
                } else {
                    badge.classList.remove('show');
                }

                // Build notifications list
                if (data.notifications.length === 0) {
                    notifList.innerHTML = `
                        <div class="p-8 text-center text-gray-500">
                            <i class="fas fa-bell-slash text-3xl mb-2 opacity-50"></i>
                            <p>No notifications yet</p>
                            <p class="text-xs">New notifications will appear here</p>
                        </div>
                    `;
                    return;
                }

                let html = '';
                data.notifications.forEach(notif => {
                    const isUnread = notif.is_read == 0;
                    html += `
                        <div class="notif-item ${isUnread ? 'unread' : ''}" onclick="openNotification(${notif.id}, ${notif.news_id || 0})">
                            <div class="notif-icon">
                                <i class="fas fa-${notif.type === 'admin_broadcast' ? 'bullhorn' : (notif.type === 'new_news' ? 'newspaper' : 'bell')}"></i>
                            </div>
                            <div class="notif-content">
                                <div class="notif-title">${escapeHtml(notif.title)}</div>
                                <div class="notif-message">${escapeHtml(notif.message)}</div>
                                <div class="notif-time">${notif.created_at}</div>
                            </div>
                            ${isUnread ? '<div class="w-2 h-2 bg-green-500 rounded-full mt-2"></div>' : ''}
                        </div>
                    `;
                });

                notifList.innerHTML = html;

            } catch (error) {
                console.error('Error loading notifications:', error);
                document.getElementById('notifList').innerHTML = `
                    <div class="p-4 text-center text-red-500">
                        <i class="fas fa-exclamation-circle mr-2"></i>Error loading notifications
                    </div>
                `;
            }
        }

        function openNotification(notifId, newsId) {
            // Mark as read
            fetch('api/notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-Token': CSRF_TOKEN
                },
                body: `action=mark_read&id=${encodeURIComponent(notifId)}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
            });

            // Update badge count
            const badge = document.getElementById('notifBadge');
            const currentCount = parseInt(badge.textContent) || 0;
            if (currentCount > 0) {
                badge.textContent = currentCount - 1;
                if (badge.textContent === '0') {
                    badge.classList.remove('show');
                }
            }

            // Close dropdown
            document.getElementById('notifDropdown').classList.remove('show');

            // Open news
            if (newsId) {
                window.location.href = `article.php?id=${newsId}`;
            }
        }

        async function markAllAsRead() {
            try {
                await fetch('api/notifications.php?action=mark_all_read', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-CSRF-Token': CSRF_TOKEN
                    },
                    body: `action=mark_all_read&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
                });
                loadNotifications();
                document.getElementById('notifBadge').classList.remove('show');
                showToast('All notifications marked as read', 'success');
            } catch (error) {
                console.error('Error marking all as read:', error);
            }
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Start auto-refresh for notifications
        function startNotificationCheck() {
            if (notificationInterval) clearInterval(notificationInterval);
            notificationInterval = setInterval(() => {
                if (document.hidden) return;
                fetch('api/notifications.php?action=fetch', { cache: 'no-store' })
                    .then(res => res.json())
                    .then(data => {
                        const badge = document.getElementById('notifBadge');
                        if (data.unread > 0) {
                            badge.textContent = data.unread;
                            badge.classList.add('show');
                            if (data.unread > lastUnreadCount) {
                                const bell = document.querySelector('#bellButton i');
                                if (bell) {
                                    bell.classList.add('bell-ring');
                                    setTimeout(() => bell.classList.remove('bell-ring'), 500);
                                }
                                showToast('New message from NewsHub!', 'info');
                            }
                            lastUnreadCount = data.unread;
                        } else {
                            badge.classList.remove('show');
                            lastUnreadCount = 0;
                        }
                        const dropdown = document.getElementById('notifDropdown');
                        if (dropdown && dropdown.classList.contains('show')) {
                            loadNotifications();
                        }
                    })
                    .catch(err => console.error('Error checking notifications:', err));
            }, 10000);
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            const dropdown = document.getElementById('notifDropdown');
            const bellButton = document.querySelector('#bellButton');
            if (dropdown && !dropdown.contains(e.target) && !bellButton?.contains(e.target)) {
                dropdown.classList.remove('show');
            }
        });

        // ========== LOGOUT MODAL FUNCTIONS ==========
        function openLogoutModal() {
            const modal = document.getElementById('logoutModal');
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        function closeLogoutModal() {
            const modal = document.getElementById('logoutModal');
            modal.classList.remove('show');
            document.body.style.overflow = '';
        }

        function submitLogout() {
            closeLogoutModal();
            showToast('Logging out...', 'info', 1000);
            setTimeout(() => {
                document.getElementById('logoutForm').submit();
            }, 800);
        }

        // Close modal with ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeLogoutModal();
                const notifDropdown = document.getElementById('notifDropdown');
                if (notifDropdown) notifDropdown.classList.remove('show');
            }
        });

        // Close modal when clicking outside
        document.addEventListener('click', function(e) {
            const modal = document.getElementById('logoutModal');
            if (e.target === modal) {
                closeLogoutModal();
            }
        });

        // ========== BACK TO TOP BUTTON ==========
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

        // ========== TOAST NOTIFICATION ==========
        function showToast(message, type = 'success', duration = 3000) {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');

            toast.className = `toast ${type}`;
            toast.innerHTML = `
                <div class="toast-icon">
                    <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'exclamation' : 'info'}-circle"></i>
                </div>
                <div class="toast-content">
                    <div class="toast-title">${type === 'success' ? 'Success!' : type === 'error' ? 'Error!' : 'Info!'}</div>
                    <div class="toast-message">${escapeHtml(String(message))}</div>
                </div>
                <button class="toast-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            `;

            container.appendChild(toast);
            setTimeout(() => toast.classList.add('show'), 10);

            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }, duration);
        }

        // ========== BOOKMARK FUNCTION ==========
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
                icon.classList.remove('text-yellow-400', 'bookmarked');
                icon.classList.add('text-white');
            } else {
                btn.setAttribute('data-bookmarked', 'true');
                icon.classList.add('text-yellow-400', 'bookmarked');
                icon.classList.remove('text-white');
            }

            try {
                const response = await fetch('user/bookmarks.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': CSRF_TOKEN
                    },
                    body: JSON.stringify({
                        news_id: newsId,
                        csrf_token: CSRF_TOKEN
                    })
                });

                const result = await response.json();

                if (result.status !== 'success') {
                    if (isCurrentlyBookmarked) {
                        btn.setAttribute('data-bookmarked', 'true');
                        icon.classList.add('text-yellow-400', 'bookmarked');
                        icon.classList.remove('text-white');
                    } else {
                        btn.setAttribute('data-bookmarked', 'false');
                        icon.classList.remove('text-yellow-400', 'bookmarked');
                        icon.classList.add('text-white');
                    }
                    showToast(result.message || 'Action failed', 'error');
                    return;
                }

                if (result.bookmarked) {
                    showToast('Bookmark added successfully!', 'success');
                } else {
                    showToast('Bookmark removed successfully!', 'info');
                }

                const bookmarkCountElement = document.querySelector('a[href="user/bookmarks.php"]');
                if (bookmarkCountElement) {
                    const currentText = bookmarkCountElement.textContent;
                    const match = currentText.match(/\((\d+)\)/);
                    if (match) {
                        const currentCount = parseInt(match[1]);
                        const newCount = result.bookmarked ? currentCount + 1 : currentCount - 1;
                        bookmarkCountElement.innerHTML = bookmarkCountElement.innerHTML.replace(/\(\d+\)/, `(${newCount})`);
                    }
                }
            } catch (e) {
                console.error('Bookmark error:', e);
                if (isCurrentlyBookmarked) {
                    btn.setAttribute('data-bookmarked', 'true');
                    icon.classList.add('text-yellow-400', 'bookmarked');
                    icon.classList.remove('text-white');
                } else {
                    btn.setAttribute('data-bookmarked', 'false');
                    icon.classList.remove('text-yellow-400', 'bookmarked');
                    icon.classList.add('text-white');
                }
                showToast('Network error occurred', 'error');
            } finally {
                setTimeout(() => {
                    btn.classList.remove('processing', 'bookmark-pop');
                }, 300);
            }
        }

        // ========== RESHUFFLE NEWS FUNCTION ==========
        async function reshuffleNews() {
            try {
                const newsGrid = document.getElementById('newsGrid');
                const oldContent = newsGrid.innerHTML;
                newsGrid.innerHTML = `
                    <div class="col-span-full text-center py-12">
                        <div class="loading-spinner mx-auto"></div>
                        <p class="text-gray-600 mt-4">Shuffling news articles...</p>
                    </div>
                `;

                const response = await fetch('index.php?action=generate_seed');
                const data = await response.json();

                if (data.success) {
                    const url = new URL(window.location.href);
                    url.searchParams.set('reshuffle', Date.now());
                    window.location.href = url.toString();
                } else {
                    throw new Error('Failed to shuffle');
                }
            } catch (error) {
                console.error('Shuffle error:', error);
                showToast('Failed to shuffle news', 'error');
            }
        }

        // ========== MOBILE SIDEBAR FUNCTIONALITY ==========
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
                fetch('index.php?action=refresh_seed');
            }, 30 * 60 * 1000);

            // Feed Grid / List view switcher
            window.setFeedView = function(mode) {
                const grid = document.getElementById('newsGrid');
                if (grid) {
                    grid.classList.toggle('nh-feed-list', mode === 'list');
                }
                document.querySelectorAll('[data-feed-view]').forEach(btn => {
                    btn.classList.toggle('active', btn.dataset.feedView === mode);
                });
                localStorage.setItem('nh_feed_view', mode);
            };
            setFeedView(localStorage.getItem('nh_feed_view') || 'grid');

            // Start notification checker
            startNotificationCheck();
        });
    </script>
</body>

</html>