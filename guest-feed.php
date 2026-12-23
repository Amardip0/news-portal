<?php
require_once __DIR__ . '/config/database.php';

$is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
$has_client_state_cookie = !empty($_COOKIE[session_name()]) || !empty($_COOKIE['nh_guest_tid']);
$is_public_cacheable_get = (
    in_array(strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')), ['GET', 'HEAD'], true)
    && !$is_ajax
    && !$has_client_state_cookie
);

if ($is_public_cacheable_get) {
    // Serve cacheable public news listing without Set-Cookie or private session CSRF tokens
    if (!headers_sent()) {
        header_remove('Pragma');
        header_remove('Expires');
        header('Cache-Control: public, s-maxage=60, stale-while-revalidate=300');
    }
    $guest_feed_seed = (int)floor(time() / 3600);
    $guest_state = [
        'tracker_key'   => 'public',
        'feed_seed'     => $guest_feed_seed,
        'article_ids'   => [],
        'count'         => 0,
        'remaining'     => GUEST_MAX_FREE_ARTICLES,
        'max'           => GUEST_MAX_FREE_ARTICLES,
        'limit_reached' => false,
    ];
} else {
    session_start();
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }
    // Persistent anti-refresh / anti-incognito guest quota & deterministic feed seed
    $guest_state = nh_guest_get_state($conn);
    $guest_feed_seed = (int)$guest_state['feed_seed'];
}

$guest_preview_limit = GUEST_FEED_PREVIEW_LIMIT;

// Initialize all variables first
$selected_category = isset($_GET['cat']) ? $_GET['cat'] : '';
$search_query = isset($_GET['search']) ? $_GET['search'] : '';

// For AJAX requests
if ($is_ajax) {
    $search_query = isset($_POST['search']) ? $_POST['search'] : '';
    $selected_category = isset($_POST['cat']) ? $_POST['cat'] : '';
}

// Initialize query variables
$news_res = null;
$total_news = 0;
$today_news = 0;

try {
    // Fetch news based on selected category, search query or all news
    $where_conditions = ["status = 'published'"];
    $params = [];
    $types = '';

    if ($selected_category && $selected_category !== 'All' && $selected_category !== '') {
        $where_conditions[] = "category = ?";
        $params[] = $selected_category;
        $types .= 's';
    }

    if (!empty($search_query)) {
        $where_conditions[] = "(title LIKE ? OR content LIKE ? OR category LIKE ?)";
        $params[] = "%$search_query%";
        $params[] = "%$search_query%";
        $params[] = "%$search_query%";
        $types .= 'sss';
    }

    // Deterministic seeded preview with explicit columns (avoids SELECT * and full-body content transfer)
    $query = "SELECT id, title, LEFT(COALESCE(content, ''), 320) AS content, category, created_at, image FROM news WHERE " . implode(" AND ", $where_conditions);
    $query .= " ORDER BY (created_at >= NOW() - INTERVAL 36 HOUR) DESC, CASE WHEN created_at >= NOW() - INTERVAL 36 HOUR THEN UNIX_TIMESTAMP(created_at) ELSE 0 END DESC, RAND(" . $guest_feed_seed . ") LIMIT " . $guest_preview_limit;

    // Prepare and execute the query
    if (!empty($params)) {
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $news_res = $stmt->get_result();
    } else {
        $news_res = $conn->query($query);
    }

    // Combined single-pass published + today count (sargable date range)
    $stats_result = $conn->query("
        SELECT COUNT(*) AS total,
               COALESCE(SUM(created_at >= CURDATE() AND created_at < CURDATE() + INTERVAL 1 DAY), 0) AS today_total
        FROM news
        WHERE status = 'published'
    ");
    if ($stats_result && ($stats_data = $stats_result->fetch_assoc())) {
        $total_news = (int)$stats_data['total'];
        $today_news = (int)$stats_data['today_total'];
    }

} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    // Set defaults to prevent errors
    $total_news = 0;
    $today_news = 0;
    $news_res = null;
}

// Categories array
$categories = [
    "All" => "home",
    "World" => "globe",
    "Business" => "chart-line",
    "Technology" => "microchip",
    "Health" => "heartbeat",
    "Entertainment" => "film",
    "Sports" => "trophy"
];

// AJAX response
if ($is_ajax) {
    $news_data = [];
    if ($news_res) {
        while ($news = $news_res->fetch_assoc()) {
            $img = resolve_media_url($news['image'] ?? '', 'assets/images/news-fallback.svg');
            $news_data[] = [
                'id'       => (int)$news['id'],
                'title'    => $news['title'],
                'content'  => substr(strip_tags($news['content']), 0, 100) . '...',
                'category' => strtoupper($news['category']),
                'date'     => date('M d, Y', strtotime($news['created_at'])),
                'image'    => $img,
            ];
        }
    }

    json_response([
        'news'            => $news_data,
        'count'           => count($news_data),
        'total_news'      => (int)$total_news,
        'today_news'      => (int)$today_news,
        'guest_remaining' => (int)$guest_state['remaining'],
        'guest_max'       => (int)$guest_state['max'],
    ]);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= !empty($selected_category) && $selected_category !== 'All' ? htmlspecialchars($selected_category) . ' News — NewsHub India' : 'NewsHub India — Read Latest Verified News' ?></title>
    <?= nh_render_seo_meta([
        'title'       => !empty($selected_category) && $selected_category !== 'All'
            ? $selected_category . ' News — NewsHub India'
            : 'NewsHub India — Verified Journalism & Real-Time Coverage',
        'description' => 'Read the latest breaking news across India and the world—Business, Technology, Science, Health, Politics, Environment, and Sports on NewsHub India.',
        'url'         => (!empty($selected_category) && $selected_category !== 'All')
            ? nh_seo_url('guest-feed.php?cat=' . urlencode($selected_category))
            : nh_seo_url(''),
    ]) ?>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <?php include_once __DIR__ . '/includes/theme-motion.php'; ?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        body {
            display: flex;
            min-height: 100vh;
            background: linear-gradient(135deg, #f0f7f1 0%, #e8f5e9 100%);
        }

        /* Sidebar Styles - Forest Green Theme */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #134E5E 0%, #0a2f3a 100%);
            color: white;
            padding: 20px;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 2px 0 15px rgba(19, 78, 94, 0.1);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 24px;
            font-weight: bold;
            color: white;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(113, 178, 128, 0.3);
        }

        .logo i {
            color: #71b280;
        }

        .guest-badge {
            background: rgba(113, 178, 128, 0.2);
            color: #a8d5b5;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            display: inline-block;
            margin-bottom: 25px;
            border: 1px solid rgba(113, 178, 128, 0.3);
            backdrop-filter: blur(10px);
        }

        .section-title {
            font-size: 16px;
            font-weight: 600;
            color: #94a3b8;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Categories */
        .categories-list {
            list-style: none;
            margin-bottom: 30px;
        }

        .categories-list li {
            margin-bottom: 8px;
        }

        .categories-list a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: 10px;
            color: #cbd5e1;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }

        .categories-list a:hover {
            background: rgba(113, 178, 128, 0.15);
            color: #ffffff;
            border-color: rgba(113, 178, 128, 0.3);
            transform: translateX(5px);
        }

        .categories-list a.active {
            background: linear-gradient(135deg, #134E5E 0%, #71b280 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(19, 78, 94, 0.3);
            border: 1px solid rgba(113, 178, 128, 0.5);
        }

        .categories-list a i {
            width: 20px;
            text-align: center;
            color: #71b280;
        }

        .categories-list a.active i {
            color: white;
        }

        /* Stats Box in Sidebar */
        .stats-box {
            background: rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            border: 1px solid rgba(113, 178, 128, 0.2);
            backdrop-filter: blur(10px);
        }

        .stat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid rgba(113, 178, 128, 0.2);
        }

        .stat-item:last-child {
            border-bottom: none;
        }

        .stat-label {
            color: #a8d5b5;
            font-size: 14px;
        }

        .stat-value {
            font-weight: 600;
            color: white;
        }

        /* Free Access Box */
        .free-access-box {
            background: linear-gradient(135deg, rgba(113, 178, 128, 0.15) 0%, rgba(19, 78, 94, 0.15) 100%);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            border-left: 4px solid #71b280;
            backdrop-filter: blur(10px);
        }

        .free-access-box h3 {
            color: #71b280;
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .free-access-box p {
            color: #cbd5e1;
            font-size: 14px;
            line-height: 1.4;
        }

        /* Login Buttons */
        .auth-buttons {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(113, 178, 128, 0.3);
        }

        .btn-login,
        .btn-register {
            width: 100%;
            padding: 14px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            margin-bottom: 12px;
            border: none;
            font-size: 14px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            letter-spacing: 0.5px;
        }

        .btn-login {
            background: linear-gradient(135deg, #11998e 0%, #134E5E 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(17, 153, 142, 0.3);
        }

        .btn-login:hover {
            background: linear-gradient(135deg, #0d7a6f 0%, #0a2f3a 100%);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(17, 153, 142, 0.4);
        }

        .btn-register {
            background: linear-gradient(135deg, #134E5E 0%, #0a2f3a 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(19, 78, 94, 0.3);
        }

        .btn-register:hover {
            background: linear-gradient(135deg, #0a2f3a 0%, #051c23 100%);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(19, 78, 94, 0.4);
        }

        /* Main Content */
        .main-content {
            flex: 1;
            min-width: 0;
            max-width: 100%;
            margin-left: 280px;
            padding: 25px;
            min-height: 100vh;
        }

        .mobile-topbar {
            display: none;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 16px;
            background: linear-gradient(135deg, #0a2f3a 0%, #134E5E 100%);
            color: #ffffff;
            border-radius: 14px;
            margin-bottom: 18px;
            box-shadow: 0 6px 20px rgba(10, 47, 58, 0.18);
        }

        .mobile-topbar-left {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .mobile-menu-btn {
            min-width: 44px;
            min-height: 44px;
            border-radius: 10px;
            border: 1px solid rgba(156, 203, 134, 0.45);
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            cursor: pointer;
            flex-shrink: 0;
        }

        .mobile-topbar-brand {
            font-weight: 800;
            font-size: clamp(0.94rem, 0.82rem + 1vw, 1.12rem);
            color: #ffffff;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        @media (max-width: 400px) {
            .mobile-topbar {
                padding: 10px 12px;
                gap: 8px;
            }
            .mobile-topbar-left {
                gap: 8px;
            }
            .mobile-topbar-login {
                padding: 0 12px;
                font-size: 0.85rem;
            }
        }

        .mobile-topbar-login {
            min-height: 44px;
            padding: 0 16px;
            border-radius: 10px;
            background: linear-gradient(135deg, #71B280 0%, #9CCB86 100%);
            color: #07222b;
            font-weight: 700;
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
        }

        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(7, 34, 43, 0.56);
            backdrop-filter: blur(2px);
            z-index: 995;
        }

        .sidebar-backdrop.open {
            display: block;
        }

        .sidebar-close-btn {
            display: none;
            margin-left: auto;
            min-width: 44px;
            min-height: 44px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.25);
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
            font-size: 1.1rem;
            cursor: pointer;
            align-items: center;
            justify-content: center;
        }

        /* Header */
        .main-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #71b280;
        }

        .main-header h1 {
            background: linear-gradient(135deg, #134E5E 0%, #11998e 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 32px;
            font-weight: 700;
        }

        .articles-count {
            background: white;
            padding: 10px 20px;
            border-radius: 25px;
            font-size: 14px;
            color: #134E5E;
            box-shadow: 0 4px 15px rgba(19, 78, 94, 0.1);
            border: 1px solid #71b280;
            font-weight: 600;
        }

        /* Search Box with Live Search */
        .search-container {
            position: relative;
            width: 300px;
            margin-bottom: 30px;
        }

        .search-box {
            width: 100%;
            padding: 14px 20px 14px 50px;
            border: 2px solid #e8f5e9;
            border-radius: 25px;
            font-size: 14px;
            outline: none;
            transition: all 0.3s ease;
            background: white;
            color: #134E5E;
        }

        .search-box:focus {
            border-color: #71b280;
            box-shadow: 0 0 0 4px rgba(113, 178, 128, 0.2);
        }

        .search-icon {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #71b280;
            font-size: 16px;
        }

        .search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 2px solid #71b280;
            border-radius: 12px;
            margin-top: 10px;
            box-shadow: 0 8px 25px rgba(19, 78, 94, 0.15);
            max-height: 400px;
            overflow-y: auto;
            display: none;
            z-index: 1000;
        }

        .search-results.active {
            display: block;
        }

        .search-result-item {
            padding: 14px 20px;
            border-bottom: 1px solid #f0f7f1;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .search-result-item:hover {
            background: #f0f7f1;
        }

        .search-result-item:last-child {
            border-bottom: none;
        }

        .search-result-category {
            background: linear-gradient(135deg, #134E5E 0%, #71b280 100%);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .search-result-title {
            font-weight: 500;
            color: #134E5E;
            flex: 1;
        }

        .no-results {
            padding: 30px;
            text-align: center;
            color: #71b280;
        }

        .no-results i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        /* Stats Cards in Main Content */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(19, 78, 94, 0.1);
            transition: all 0.4s ease;
            border: 1px solid #e8f5e9;
        }

        .stat-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 15px 35px rgba(19, 78, 94, 0.2);
        }

        .stat-card-1 {
            border-left: 6px solid #134E5E;
        }

        .stat-card-2 {
            border-left: 6px solid #11998e;
        }

        .stat-card-3 {
            border-left: 6px solid #71b280;
        }

        .stat-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .stat-card-title {
            color: #134E5E;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-card-icon {
            color: #71b280;
            font-size: 28px;
        }

        .stat-card-value {
            font-size: 36px;
            font-weight: 800;
            color: #134E5E;
            margin-bottom: 10px;
        }

        .stat-card-subtitle {
            font-size: 14px;
            color: #71b280;
            font-weight: 500;
        }

        /* News Grid */
        .news-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }

        .article-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(19, 78, 94, 0.1);
            transition: all 0.4s ease;
            border: 1px solid #e8f5e9;
        }

        .article-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(19, 78, 94, 0.2);
        }

        .article-image {
            height: 220px;
            background: linear-gradient(135deg, #e8f5e9 0%, #f0f7f1 100%);
            position: relative;
            overflow: hidden;
        }

        .article-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .article-card:hover .article-image img {
            transform: scale(1.1);
        }

        .article-category {
            position: absolute;
            top: 15px;
            left: 15px;
            background: linear-gradient(135deg, #134E5E 0%, #71b280 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 12px rgba(19, 78, 94, 0.3);
        }

        .article-content {
            padding: 25px;
        }

        .article-date {
            color: #71b280;
            font-size: 13px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }

        .article-title {
            font-size: 20px;
            font-weight: 700;
            color: #134E5E;
            margin-bottom: 15px;
            line-height: 1.4;
        }

        .article-excerpt {
            color: #666;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 20px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .read-more {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: #134E5E;
            font-weight: 600;
            font-size: 14px;
            text-decoration: none;
            padding: 12px 24px;
            background: linear-gradient(135deg, #e8f5e9 0%, #f0f7f1 100%);
            border-radius: 10px;
            transition: all 0.3s ease;
            border: 2px solid #71b280;
        }

        .read-more:hover {
            background: linear-gradient(135deg, #134E5E 0%, #11998e 100%);
            color: white;
            transform: translateX(5px);
            box-shadow: 0 6px 20px rgba(19, 78, 94, 0.3);
        }

        /* Empty State */
        .empty-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(19, 78, 94, 0.1);
            border: 2px dashed #71b280;
        }

        .empty-state-icon {
            font-size: 64px;
            color: #71b280;
            margin-bottom: 25px;
            opacity: 0.7;
        }

        .empty-state-title {
            font-size: 24px;
            color: #134E5E;
            margin-bottom: 15px;
            font-weight: 700;
        }

        .empty-state-text {
            color: #71b280;
            margin-bottom: 30px;
            font-size: 16px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Loading Spinner */
        .loading-spinner {
            display: none;
            text-align: center;
            padding: 40px;
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 4px solid #f0f7f1;
            border-top: 4px solid #71b280;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }
            100% {
                transform: rotate(360deg);
            }
        }

        /* Login Prompt */
        .login-prompt {
            background: linear-gradient(135deg, #ffffff 0%, #f0f7f1 100%);
            border-radius: 20px;
            padding: 50px;
            text-align: center;
            box-shadow: 0 15px 35px rgba(19, 78, 94, 0.15);
            margin-top: 60px;
            border: 2px solid #71b280;
            position: relative;
            overflow: hidden;
        }

        .login-prompt::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, #134E5E 0%, #71b280 100%);
        }

        .login-prompt-title {
            font-size: 32px;
            background: linear-gradient(135deg, #134E5E 0%, #11998e 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 20px;
            font-weight: 800;
        }

        .login-prompt-text {
            color: #134E5E;
            margin-bottom: 40px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.8;
            font-size: 16px;
        }

        .login-prompt-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
        }

        /* Footer */
        .footer {
            background: linear-gradient(135deg, #0a2f3a 0%, #051c23 100%);
            color: white;
            padding: 50px 0 30px;
            margin-top: 80px;
            position: relative;
        }

        .footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, #134E5E 0%, #71b280 100%);
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 25px;
        }

        .footer-links {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 40px;
            margin-bottom: 40px;
        }

        .footer-section h4 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #71b280;
        }

        .footer-section ul {
            list-style: none;
        }

        .footer-section ul li {
            margin-bottom: 12px;
        }

        .footer-section ul li a {
            color: #a8d5b5;
            text-decoration: none;
            font-size: 15px;
            transition: all 0.3s ease;
            display: inline-block;
        }

        .footer-section ul li a:hover {
            color: white;
            transform: translateX(5px);
        }

        .footer-bottom {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid rgba(113, 178, 128, 0.3);
            color: #a8d5b5;
            font-size: 14px;
        }

        /* Mobile Responsive */
        @media (max-width: 1024px) {
            body {
                display: block;
            }

            .mobile-topbar {
                display: flex;
            }

            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.28s ease;
                max-width: 85vw;
            }

            .sidebar.mobile-open {
                transform: translateX(0);
            }

            .sidebar-close-btn {
                display: inline-flex;
            }

            .main-content {
                margin-left: 0;
                padding: 16px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .news-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
                gap: 20px;
            }

            .footer-links {
                grid-template-columns: repeat(2, 1fr);
                gap: 30px;
            }
        }

        @media (max-width: 768px) {
            .main-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 14px;
            }

            .main-header h1 {
                font-size: clamp(1.5rem, 1.15rem + 1.5vw, 2rem);
            }

            .search-container {
                width: 100%;
            }

            .search-box {
                font-size: 16px;
                min-height: 46px;
            }

            .category-link,
            .btn-login,
            .btn-register,
            .read-more {
                min-height: 44px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .news-grid {
                grid-template-columns: 1fr;
            }

            .login-prompt-buttons {
                flex-direction: column;
                gap: 12px;
            }

            .login-prompt-buttons .btn-login,
            .login-prompt-buttons .btn-register {
                width: 100% !important;
            }

            .login-prompt {
                padding: 28px 18px;
            }

            .login-prompt-title {
                font-size: 1.55rem;
            }

            .footer-links {
                grid-template-columns: 1fr;
                gap: 30px;
            }

            .footer-section {
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .main-content {
                padding: 12px;
            }

            .article-card {
                margin-bottom: 16px;
            }

            .article-content {
                padding: 18px;
            }

            .article-title {
                font-size: 1.12rem;
            }

            .articles-count {
                width: 100%;
                padding: 10px 14px;
                font-size: 13px;
            }

            .stat-card {
                padding: 18px;
            }

            .stat-card-value {
                font-size: 28px;
            }

            .back-to-top {
                right: 16px;
                bottom: 16px;
                width: 46px;
                height: 46px;
            }
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 10px;
        }

        ::-webkit-scrollbar-track {
            background: #f0f7f1;
            border-radius: 5px;
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #134E5E 0%, #71b280 100%);
            border-radius: 5px;
            border: 2px solid #f0f7f1;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #0a2f3a 0%, #11998e 100%);
        }

        /* Selection Styling */
        ::selection {
            background-color: rgba(113, 178, 128, 0.3);
            color: #134E5E;
        }

        /* Focus States */
        *:focus {
            outline: 2px solid #71b280;
            outline-offset: 3px;
        }

        /* Smooth Scroll */
        html {
            scroll-behavior: smooth;
        }

        /* Back to Top Button */
        .back-to-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #134E5E 0%, #71b280 100%);
            color: white;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            box-shadow: 0 4px 15px rgba(19, 78, 94, 0.3);
            transition: all 0.3s ease;
            z-index: 999;
            opacity: 0;
            visibility: hidden;
        }

        .back-to-top.show {
            opacity: 1;
            visibility: visible;
        }

        .back-to-top:hover {
            transform: translateY(-5px) scale(1.1);
            box-shadow: 0 8px 25px rgba(19, 78, 94, 0.4);
        }
    </style>
</head>

<body>
    <div class="sidebar-backdrop" id="guestSidebarBackdrop" aria-hidden="true"></div>

    <!-- Sidebar -->
    <div class="sidebar" id="guestSidebar">
        <div class="logo">
            <i class="fas fa-newspaper"></i>
            NewsHub
            <span class="nh-a-footprint" title="NewsHub Edition" style="margin-left:auto;">A</span>
            <button type="button" class="sidebar-close-btn" id="guestSidebarClose" style="margin-left:8px;" aria-label="Close navigation menu">
                <i class="fas fa-times"></i>
            </button>
        </div>
<!--

        <div class="guest-badge">
            <i class="fas fa-leaf"></i> Forest Green Theme
        </div>
    -->

        <!-- Categories -->
        <h3 class="section-title">Categories</h3>
        <ul class="categories-list">
            <li>
                <a href="?" class="category-link <?= !$selected_category ? 'active' : '' ?>" data-category="">
                    <i class="fas fa-home"></i>
                    All News
                </a>
            </li>
            <li>
                <a href="?cat=World" class="category-link <?= $selected_category == 'World' ? 'active' : '' ?>" data-category="World">
                    <i class="fas fa-globe"></i>
                    World
                </a>
            </li>
            <li>
                <a href="?cat=Business" class="category-link <?= $selected_category == 'Business' ? 'active' : '' ?>" data-category="Business">
                    <i class="fas fa-chart-line"></i>
                    Business
                </a>
            </li>
            <li>
                <a href="?cat=Technology" class="category-link <?= $selected_category == 'Technology' ? 'active' : '' ?>" data-category="Technology">
                    <i class="fas fa-microchip"></i>
                    Technology
                </a>
            </li>
            <li>
                <a href="?cat=Health" class="category-link <?= $selected_category == 'Health' ? 'active' : '' ?>" data-category="Health">
                    <i class="fas fa-heartbeat"></i>
                    Health
                </a>
            </li>
            <li>
                <a href="?cat=Entertainment" class="category-link <?= $selected_category == 'Entertainment' ? 'active' : '' ?>" data-category="Entertainment">
                    <i class="fas fa-film"></i>
                    Entertainment
                </a>
            </li>
            <li>
                <a href="?cat=Sports" class="category-link <?= $selected_category == 'Sports' ? 'active' : '' ?>" data-category="Sports">
                    <i class="fas fa-trophy"></i>
                    Sports
                </a>
            </li>
        </ul>

        <!-- Quick Stats 
        <h3 class="section-title">Quick Stats</h3>
        <div class="stats-box" id="sidebarStats">
            <div class="stat-item">
                <span class="stat-label">Total Articles</span>
                <span class="stat-value"><?= $total_news ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Today's News</span>
                <span class="stat-value"><?= $today_news ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Free Access</span>
                <span class="stat-value">25 Articles</span>
            </div>
        </div>

        <!-- Free Access Box 
        <div class="free-access-box">
            <h3>Forest Green Theme</h3>
            <p>Experience news in a fresh, nature-inspired environment with our Forest Green theme.</p>
        </div>
-->
        <!-- Guest Quota Status -->
        <div style="margin:18px 0;padding:14px 16px;border-radius:12px;background:rgba(255,255,255,0.1);border:1px solid rgba(156,203,134,0.35);color:#ffffff;">
            <div style="font-size:.75rem;text-transform:uppercase;letter-spacing:.06em;color:#9CCB86;font-weight:700;margin-bottom:4px;">
                <i class="fas fa-shield-alt"></i> Guest Reading Pass
            </div>
            <div style="font-size:1.05rem;font-weight:800;">
                <?= (int)$guest_state['count'] ?> / <?= (int)$guest_state['max'] ?> Articles Read
            </div>
            <div style="font-size:.82rem;opacity:.88;margin-top:4px;">
                <?= $guest_state['limit_reached'] ? 'Free limit reached â€” Sign in to continue.' : ((int)$guest_state['remaining'] . ' free articles left (24h window)') ?>
            </div>
        </div>

        <!-- Login Buttons -->
        <div class="auth-buttons">
            <button class="btn-login" onclick="window.location.href='user/login.php'">
                <i class="fas fa-sign-in-alt"></i> Login
            </button>
            <button class="btn-register" onclick="window.location.href='user/register.php'">
                <i class="fas fa-user-plus"></i> Register
            </button>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="mobile-topbar">
            <div class="mobile-topbar-left">
                <button type="button" class="mobile-menu-btn" id="guestMenuBtn" aria-label="Open categories and login menu" aria-expanded="false">
                    <i class="fas fa-bars"></i>
                </button>
                <span class="mobile-topbar-brand"><i class="fas fa-newspaper" style="color:#9CCB86;margin-right:6px;"></i>NewsHub India</span>
                <span class="nh-a-footprint" title="NewsHub Edition">A</span>
            </div>
            <a href="user/login.php" class="mobile-topbar-login">
                <i class="fas fa-sign-in-alt"></i> Login
            </a>
        </div>

        <!-- Header -->
        <div class="main-header">
            <h1 id="pageTitle">
                <?php
                if (!empty($search_query)) {
                    echo "Search: \"" . htmlspecialchars($search_query) . "\"";
                } elseif ($selected_category && $selected_category !== 'All' && $selected_category !== '') {
                    echo htmlspecialchars($selected_category) . " News";
                } else {
                    echo "Latest News";
                }
                ?>
            </h1>

            <div class="articles-count" id="articlesCount">
                <?php
                $count = $news_res ? $news_res->num_rows : 0;
                if (!empty($search_query) || ($selected_category && $selected_category !== 'All' && $selected_category !== '')) {
                    echo $count . " preview article" . ($count != 1 ? 's' : '') . " &bull; " . (int)$guest_state['remaining'] . "/" . (int)$guest_state['max'] . " free reads left";
                } else {
                    echo "Guest Preview (" . $count . " locked cards) &bull; " . (int)$guest_state['remaining'] . "/" . (int)$guest_state['max'] . " free reads left";
                }
                ?>   
            </div>
        </div>

        <?php if ($guest_state['limit_reached']): ?>
            <div style="background:linear-gradient(135deg,#07222b 0%,#134E5E 100%);color:#fff;padding:18px 22px;border-radius:14px;margin-bottom:22px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;box-shadow:0 10px 25px rgba(19,78,94,0.18);">
                <div>
                    <div style="font-weight:800;font-size:1.05rem;margin-bottom:4px;">
                        <i class="fas fa-lock" style="color:#9CCB86;margin-right:8px;"></i>15/15 Free Guest Articles Reached
                    </div>
                    <div style="font-size:.9rem;opacity:.9;">
                        You have completed your 15 free article reads for this 24-hour window. Log in or create a free account for unlimited access.
                    </div>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <a href="user/login.php" style="background:#71B280;color:#07222b;padding:10px 18px;border-radius:10px;font-weight:700;text-decoration:none;">Sign In</a>
                    <a href="user/register.php" style="background:rgba(255,255,255,0.16);color:#fff;padding:10px 18px;border-radius:10px;font-weight:700;text-decoration:none;border:1px solid rgba(255,255,255,0.28);">Create Free Account</a>
                </div>
            </div>
        <?php endif; ?>

        <!-- Search Box with Live Search -->
        <div class="search-container">
            <i class="fas fa-search search-icon"></i>
            <input type="text"
                id="searchInput"
                value="<?= htmlspecialchars($search_query ?? '') ?>"
                placeholder="Search news articles..."
                class="search-box"
                autocomplete="off">
            <input type="hidden" id="currentCategory" value="<?= htmlspecialchars($selected_category ?? '') ?>">

            <!-- Live Search Results -->
            <div class="search-results" id="searchResults"></div>
        </div>

        <!-- Loading Spinner -->
        <div class="loading-spinner" id="loadingSpinner">
            <div class="spinner"></div>
            <p>Loading news...</p>
        </div>

        <!-- Stats Cards 
        <div class="stats-grid" id="mainStats">
            <div class="stat-card stat-card-1">
                <div class="stat-card-header">
                    <div class="stat-card-title">Total Articles</div>
                    <i class="fas fa-newspaper stat-card-icon"></i>
                </div>
                <div class="stat-card-value"><?= $total_news ?></div>
                <div class="stat-card-subtitle"><?= $today_news ?> new today</div>
            </div>

            <div class="stat-card stat-card-2">
                <div class="stat-card-header">
                    <div class="stat-card-title">Today's News</div>
                    <i class="fas fa-calendar-day stat-card-icon"></i>
                </div>
                <div class="stat-card-value"><?= $today_news ?></div>
                <div class="stat-card-subtitle">Fresh content daily</div>
            </div>

            <div class="stat-card stat-card-3">
                <div class="stat-card-header">
                    <div class="stat-card-title">Forest Theme</div>
                    <i class="fas fa-leaf stat-card-icon"></i>
                </div>
                <div class="stat-card-value">Active</div>
                <div class="stat-card-subtitle">Nature-inspired design</div>
            </div>
        </div>
-->
        <!-- News Grid -->
        <div class="news-grid" id="newsGrid">
            <?php
            $article_count = 0;
            if ($news_res && $news_res->num_rows > 0):
                while ($news = $news_res->fetch_assoc()):
                    $article_count++;
            ?>
                    <div class="article-card">
                        <div class="article-image">
                            <?php
                                $image_path = resolve_media_url($news['image'] ?? '', 'assets/images/news-fallback.svg');
                                $fallback_svg = app_url('assets/images/news-fallback.svg');
                            ?>
                            <img src="<?= htmlspecialchars($image_path) ?>"
                                alt="<?= htmlspecialchars($news['title']) ?>"
                                onerror="this.onerror=null; this.src='<?= htmlspecialchars($fallback_svg) ?>';">
                            <div class="article-category"><?= htmlspecialchars(strtoupper($news['category'])) ?></div>
                        </div>

                        <div class="article-content">
                            <div class="article-date">
                                <i class="far fa-calendar"></i>
                                <?= date('M d, Y', strtotime($news['created_at'])) ?>
                            </div>

                            <h3 class="article-title"><?= htmlspecialchars($news['title']) ?></h3>

                            <p class="article-excerpt"><?= htmlspecialchars(substr($news['content'], 0, 150)) ?>...</p>

                            <a href="article.php?id=<?= $news['id'] ?>" class="read-more">
                                Read More
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                <?php
                endwhile;
            else:
                ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-newspaper"></i>
                    </div>
                    <h3 class="empty-state-title">No articles found</h3>
                    <p class="empty-state-text">
                        <?php if (!empty($search_query)): ?>
                            No results found for "<?= htmlspecialchars($search_query) ?>". Try different keywords.
                        <?php elseif ($selected_category && $selected_category !== ''): ?>
                            No articles found in <?= htmlspecialchars($selected_category) ?> category.
                        <?php else: ?>
                            No news articles available at the moment.
                        <?php endif; ?>
                    </p>
                    <a href="?" class="read-more" style="margin: 0 auto;">
                        <i class="fas fa-home"></i>
                        View All News
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Login Prompt -->
        <div class="login-prompt">
            <h2 class="login-prompt-title">Want unlimited access?</h2>
            <p class="login-prompt-text">
                Read all articles, save bookmarks, get personalized news recommendations,
                and comment on articles by creating a free account. Experience the full potential
                of our Forest Green themed news platform.
            </p>
            <div class="login-prompt-buttons">
                <button class="btn-login" onclick="window.location.href='user/login.php'" style="width: auto; padding: 15px 40px; font-size: 16px;">
                    <i class="fas fa-sign-in-alt"></i> Login Now
                </button>
                <button class="btn-register" onclick="window.location.href='user/register.php'" style="width: auto; padding: 15px 40px; font-size: 16px;">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
            </div>
        </div>
        <!-- 
        <div class="footer">
            <div class="footer-content">
                <div class="footer-links">
                    <div class="footer-section">
                        <h4>NewsHub</h4>
                        <ul>
                            <li><a href="?">Home</a></li>
                            <li><a href="?cat=World">World News</a></li>
                            <li><a href="?cat=Technology">Tech News</a></li>
                            <li><a href="?cat=Business">Business</a></li>
                        </ul>
                    </div>
                    <div class="footer-section">
                        <h4>Categories</h4>
                        <ul>
                            <li><a href="?cat=Health">Health</a></li>
                            <li><a href="?cat=Entertainment">Entertainment</a></li>
                            <li><a href="?cat=Sports">Sports</a></li>
                            <li><a href="?">All Categories</a></li>
                        </ul>
                    </div>
                    <div class="footer-section">
                        <h4>Account</h4>
                        <ul>
                            <li><a href="user/login.php">Login</a></li>
                            <li><a href="user/register.php">Register</a></li>
                            <li><a href="#">Profile</a></li>
                            <li><a href="#">Settings</a></li>
                        </ul>
                    </div>
                    <div class="footer-section">
                        <h4>Company</h4>
                        <ul>
                            <li><a href="#">About Us</a></li>
                            <li><a href="#">Contact</a></li>
                            <li><a href="#">Privacy Policy</a></li>
                            <li><a href="#">Terms of Service</a></li>
                        </ul>
                    </div>
                </div>
                <div class="footer-bottom">
                    <p>&copy; 2026 NewsHub - Forest Green Theme. All rights reserved.</p>
                    <p>Experience news in a fresh, nature-inspired environment.</p>
                </div>
            </div>
        </div>
    </div>
                        -->
    <!-- Back to Top Button -->
    <button class="back-to-top" id="backToTop">
        <i class="fas fa-arrow-up"></i>
    </button>

    <script>
        // Back to Top Button
        const backToTop = document.getElementById('backToTop');
        
        window.addEventListener('scroll', () => {
            if (window.pageYOffset > 300) {
                backToTop.classList.add('show');
            } else {
                backToTop.classList.remove('show');
            }
        });
        
        backToTop.addEventListener('click', () => {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });

        // Rest of JavaScript code remains the same...
        // (Your existing JavaScript code for search, category switching, etc.)
        let searchTimeout;
        let currentCategory = document.getElementById('currentCategory').value;
        let isSearching = false;

        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.category-link').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const category = this.dataset.category;
                    currentCategory = category;
                    document.getElementById('currentCategory').value = category;

                    document.querySelectorAll('.category-link').forEach(l => {
                        l.classList.remove('active');
                    });
                    this.classList.add('active');

                    loadNews('', category);
                });
            });

            const searchInput = document.getElementById('searchInput');
            const searchResults = document.getElementById('searchResults');

            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                const query = this.value.trim();

                if (query.length >= 2) {
                    searchTimeout = setTimeout(() => {
                        performLiveSearch(query);
                    }, 300);
                } else {
                    searchResults.classList.remove('active');
                }
            });

            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                    searchResults.classList.remove('active');
                }
            });
        });

        function performLiveSearch(query) {
            const searchResults = document.getElementById('searchResults');

            if (query.length < 2) {
                searchResults.innerHTML = '';
                searchResults.classList.remove('active');
                return;
            }

            searchResults.innerHTML = `
                <div class="search-result-item">
                    <div class="spinner" style="width: 20px; height: 20px; border-width: 2px;"></div>
                    <span style="color: #71b280;">Searching...</span>
                </div>
            `;
            searchResults.classList.add('active');

            fetch(window.location.pathname, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new URLSearchParams({
                        search: query,
                        cat: currentCategory
                    })
                })
                .then(response => response.json())
                .then(data => {
                    updateSearchResults(data, query);
                })
                .catch(error => {
                    console.error('Search error:', error);
                    searchResults.innerHTML = '<div class="no-results">Search failed. Please try again.</div>';
                });
        }

        function escapeGuestHtml(str) {
            const div = document.createElement('div');
            div.textContent = str == null ? '' : String(str);
            return div.innerHTML;
        }

        function updateSearchResults(data, query) {
            const searchResults = document.getElementById('searchResults');

            if (data.news.length === 0) {
                searchResults.innerHTML = `
                    <div class="no-results">
                        <i class="fas fa-search"></i>
                        <p>No results found for "${escapeGuestHtml(query)}"</p>
                    </div>
                `;
                return;
            }

            let html = '';
            data.news.forEach(item => {
                html += `
                    <div class="search-result-item" onclick="selectSearchResult(${Number(item.id)})">
                        <span class="search-result-category">${escapeGuestHtml(item.category)}</span>
                        <span class="search-result-title">${escapeGuestHtml(item.title)}</span>
                    </div>
                `;
            });

            searchResults.innerHTML = html;
        }

        function selectSearchResult(id) {
            window.location.href = `article.php?id=${encodeURIComponent(id)}`;
        }

        function loadNews(searchQuery = '', category = '') {
            if (isSearching) return;
            isSearching = true;

            const loadingSpinner = document.getElementById('loadingSpinner');
            const newsGrid = document.getElementById('newsGrid');
            const searchResults = document.getElementById('searchResults');

            loadingSpinner.style.display = 'block';
            newsGrid.innerHTML = '';
            searchResults.classList.remove('active');

            if (searchQuery) {
                document.getElementById('searchInput').value = searchQuery;
            }

            fetch(window.location.pathname, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new URLSearchParams({
                        search: searchQuery,
                        cat: category
                    })
                })
                .then(response => response.json())
                .then(data => {
                    updateNewsGrid(data, searchQuery, category);
                    updatePageInfo(data, searchQuery, category);
                    isSearching = false;
                })
                .catch(error => {
                    console.error('Error loading news:', error);
                    newsGrid.innerHTML = `
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <h3 class="empty-state-title">Error loading news</h3>
                        <p class="empty-state-text">Please try again later.</p>
                        <button onclick="loadNews('', '')" class="read-more" style="margin: 0 auto;">
                            <i class="fas fa-redo"></i>
                            Retry
                        </button>
                    </div>
                `;
                    loadingSpinner.style.display = 'none';
                    isSearching = false;
                });
        }

        function updateNewsGrid(data, searchQuery = '', category = '') {
            const newsGrid = document.getElementById('newsGrid');
            const loadingSpinner = document.getElementById('loadingSpinner');

            loadingSpinner.style.display = 'none';

            if (data.news.length === 0) {
                let message = '';
                if (searchQuery) {
                    message = `No results found for "${escapeGuestHtml(searchQuery)}"`;
                } else if (category) {
                    message = `No articles found in ${escapeGuestHtml(category)} category`;
                } else {
                    message = 'No news articles available at the moment';
                }

                newsGrid.innerHTML = `
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <i class="fas fa-newspaper"></i>
                        </div>
                        <h3 class="empty-state-title">No articles found</h3>
                        <p class="empty-state-text">${message}</p>
                        <a href="?" class="read-more" style="margin: 0 auto;">
                            <i class="fas fa-home"></i>
                            View All News
                        </a>
                    </div>
                `;
                return;
            }

            let html = '';
            data.news.forEach((item) => {
                const imageUrl = item.image ? escapeGuestHtml(item.image) : <?= json_encode(app_url('assets/images/news-fallback.svg')) ?>;
                const fallbackSvg = <?= json_encode(app_url('assets/images/news-fallback.svg')) ?>;
                html += `
                    <div class="article-card">
                        <div class="article-image">
                            <img src="${imageUrl}" alt="${escapeGuestHtml(item.title)}" onerror="this.onerror=null; this.src='${fallbackSvg}';">
                            <div class="article-category">${escapeGuestHtml(item.category)}</div>
                        </div>
                        
                        <div class="article-content">
                            <div class="article-date">
                                <i class="far fa-calendar"></i>
                                ${escapeGuestHtml(item.date)}
                            </div>
                            
                            <h3 class="article-title">${escapeGuestHtml(item.title)}</h3>
                            
                            <p class="article-excerpt">${escapeGuestHtml(item.content)}</p>
                            
                            <a href="article.php?id=${encodeURIComponent(item.id)}" class="read-more">
                                Read More
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                `;
            });

            newsGrid.innerHTML = html;
        }

        function updatePageInfo(data, searchQuery = '', category = '') {
            const pageTitle = document.getElementById('pageTitle');
            const articlesCount = document.getElementById('articlesCount');
            const mainStats = document.getElementById('mainStats');
            const sidebarStats = document.getElementById('sidebarStats');

            if (searchQuery) {
                pageTitle.textContent = `Search: "${searchQuery}"`;
            } else if (category) {
                pageTitle.textContent = `${category} News`;
            } else {
                pageTitle.textContent = 'Latest News';
            }

            if (searchQuery || category) {
                articlesCount.textContent = `${data.count} preview article${data.count !== 1 ? 's' : ''} â€¢ ${data.guest_remaining}/${data.guest_max} free reads left`;
            } else {
                articlesCount.textContent = `Guest Preview (${data.count} locked cards) â€¢ ${data.guest_remaining}/${data.guest_max} free reads left`;
            }

            if (mainStats) {
                mainStats.innerHTML = `
                    <div class="stat-card stat-card-1">
                        <div class="stat-card-header">
                            <div class="stat-card-title">Total Articles</div>
                            <i class="fas fa-newspaper stat-card-icon"></i>
                        </div>
                        <div class="stat-card-value">${data.total_news}</div>
                        <div class="stat-card-subtitle">${data.today_news} new today</div>
                    </div>
                    
                    <div class="stat-card stat-card-2">
                        <div class="stat-card-header">
                            <div class="stat-card-title">Today's News</div>
                            <i class="fas fa-calendar-day stat-card-icon"></i>
                        </div>
                        <div class="stat-card-value">${data.today_news}</div>
                        <div class="stat-card-subtitle">fresh content daily</div>
                    </div>
                    
                    <div class="stat-card stat-card-3">
                        <div class="stat-card-header">
                            <div class="stat-card-title">Forest Theme</div>
                            <i class="fas fa-leaf stat-card-icon"></i>
                        </div>
                        <div class="stat-card-value">Active</div>
                        <div class="stat-card-subtitle">nature-inspired design</div>
                    </div>
                `;
            }

            if (sidebarStats) {
                sidebarStats.innerHTML = `
                    <div class="stat-item">
                        <span class="stat-label">Total Articles</span>
                        <span class="stat-value">${data.total_news}</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Today's News</span>
                        <span class="stat-value">${data.today_news}</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Free Access</span>
                        <span class="stat-value">15 Articles</span>
                    </div>
                `;
            }
        }

        function clearSearch() {
            document.getElementById('searchInput').value = '';
            document.getElementById('searchResults').classList.remove('active');
            loadNews('', currentCategory);
        }

        (function () {
            const sidebar = document.getElementById('guestSidebar');
            const backdrop = document.getElementById('guestSidebarBackdrop');
            const openBtn = document.getElementById('guestMenuBtn');
            const closeBtn = document.getElementById('guestSidebarClose');
            if (!sidebar || !backdrop || !openBtn) return;

            function setOpen(open) {
                sidebar.classList.toggle('mobile-open', open);
                backdrop.classList.toggle('open', open);
                openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            }

            openBtn.addEventListener('click', () => setOpen(true));
            if (closeBtn) closeBtn.addEventListener('click', () => setOpen(false));
            backdrop.addEventListener('click', () => setOpen(false));
            sidebar.querySelectorAll('.category-link').forEach(link => {
                link.addEventListener('click', () => {
                    if (window.innerWidth <= 1024) setOpen(false);
                });
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') setOpen(false);
            });
        })();
    </script>
    <?php include_once __DIR__ . '/includes/staff-shortcut.php'; ?>
</body>
</html> 