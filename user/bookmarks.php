<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// AJAX request handle
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id'])) {
        json_response(['status' => 'error', 'message' => 'Not logged in'], 401);
    }

    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ($input['csrf_token'] ?? ''));
    if (!verify_csrf($token)) {
        json_response(['status' => 'error', 'message' => 'Invalid CSRF token'], 403);
    }

    $news_id = (int)($input['news_id'] ?? 0);
    $user_id = (int)$_SESSION['user_id'];

    if ($news_id <= 0) {
        json_response(['status' => 'error', 'message' => 'Invalid news ID'], 400);
    }

    try {
        $check_stmt = $conn->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND news_id = ?");
        $check_stmt->bind_param("ii", $user_id, $news_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $delete_stmt = $conn->prepare("DELETE FROM bookmarks WHERE user_id = ? AND news_id = ?");
            $delete_stmt->bind_param("ii", $user_id, $news_id);
            $ok = $delete_stmt->execute();
            $delete_stmt->close();
            $check_stmt->close();
            json_response([
                'status' => $ok ? 'success' : 'error',
                'bookmarked' => false,
                'message' => $ok ? 'Bookmark removed' : 'Failed to remove bookmark'
            ]);
        } else {
            $exists_stmt = $conn->prepare("SELECT id FROM news WHERE id = ? AND status = 'published'");
            $exists_stmt->bind_param("i", $news_id);
            $exists_stmt->execute();
            if ($exists_stmt->get_result()->num_rows === 0) {
                $exists_stmt->close();
                $check_stmt->close();
                json_response(['status' => 'error', 'message' => 'Article not found'], 404);
            }
            $exists_stmt->close();

            $insert_stmt = $conn->prepare("INSERT INTO bookmarks (user_id, news_id) VALUES (?, ?)");
            $insert_stmt->bind_param("ii", $user_id, $news_id);
            $ok = $insert_stmt->execute();
            $insert_stmt->close();
            $check_stmt->close();
            json_response([
                'status' => $ok ? 'success' : 'error',
                'bookmarked' => true,
                'message' => $ok ? 'Bookmark added' : 'Failed to add bookmark'
            ]);
        }
    } catch (Exception $e) {
        json_response(['status' => 'error', 'message' => 'Database error'], 500);
    }
}

// Normal page request
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

$user_stmt = $conn->prepare("SELECT name, email, profile_picture FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();

$list_stmt = $conn->prepare("
    SELECT n.*, b.created_at as bookmarked_date,
           (SELECT COUNT(*) FROM comments WHERE news_id = n.id) as comment_count,
           (SELECT COUNT(*) FROM views WHERE news_id = n.id) as view_count,
           COALESCE(a.name, n.author, 'NewsHub') as author_name
    FROM bookmarks b
    JOIN news n ON n.id = b.news_id
    LEFT JOIN authors a ON n.author_id = a.id
    WHERE b.user_id = ? AND n.status = 'published'
    ORDER BY b.created_at DESC
");
$list_stmt->bind_param("i", $user_id);
$list_stmt->execute();
$res = $list_stmt->get_result();

$stats_stmt = $conn->prepare("
    SELECT
        COUNT(*) as total,
        COUNT(DISTINCT n.category) as categories,
        DATE_FORMAT(MIN(b.created_at), '%b %d') as first_date,
        DATE_FORMAT(MAX(b.created_at), '%b %d') as last_date,
        (SELECT n2.category FROM news n2
         JOIN bookmarks b2 ON n2.id = b2.news_id
         WHERE b2.user_id = ?
         GROUP BY n2.category
         ORDER BY COUNT(*) DESC
         LIMIT 1) as favorite_category
    FROM bookmarks b
    JOIN news n ON n.id = b.news_id
    WHERE b.user_id = ?
");
$stats_stmt->bind_param("ii", $user_id, $user_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();
$stats_stmt->close();

$reading_stmt = $conn->prepare("
    SELECT
        COUNT(*) as total_articles,
        SUM(LENGTH(n.content) - LENGTH(REPLACE(n.content, ' ', '')) + 1) as total_words
    FROM bookmarks b
    JOIN news n ON n.id = b.news_id
    WHERE b.user_id = ?
");
$reading_stmt->bind_param("i", $user_id);
$reading_stmt->execute();
$reading_stats = $reading_stmt->get_result()->fetch_assoc();
$reading_stmt->close();
$estimated_time = ceil(($reading_stats['total_words'] ?? 0) / 200);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reading Library - News Hub</title>
    
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* ===== RESET & VARIABLES ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-dark: #0a2f3a;
            --primary: #134E5E;
            --primary-light: #71B280;
            --secondary-dark: #2E8B57;
            --secondary: #71B280;
            --secondary-light: #9CCB86;
            --accent-1: #9CCB86;
            --accent-2: #71B280;
            --light: #F0F7F1;
            --dark: #134E5E;
            --gray-100: #F3F6F4;
            --gray-200: #E2E8E5;
            --gray-300: #CBD5D0;
            --gray-400: #94A3A0;
            --gray-500: #64748B;
            --white: #FFFFFF;
            --shadow-sm: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            --shadow-md: 0 10px 15px -3px rgba(0, 0, 0, 0.05), 0 4px 6px -2px rgba(0, 0, 0, 0.02);
            --shadow-lg: 0 20px 25px -5px rgba(0, 0, 0, 0.05), 0 10px 10px -5px rgba(0, 0, 0, 0.01);
            --shadow-xl: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
            --shadow-2xl: 0 30px 60px -15px rgba(0, 0, 0, 0.15);
            --shadow-inner: inset 0 2px 4px 0 rgba(0, 0, 0, 0.02);
            --radius-sm: 8px;
            --radius-md: 16px;
            --radius-lg: 24px;
            --radius-xl: 32px;
            --radius-full: 9999px;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--light);
            color: var(--dark);
            line-height: 1.5;
            overflow-x: hidden;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            line-height: 1.2;
        }

        /* ===== ANIMATIONS ===== */
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(5deg); }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        @keyframes shimmer {
            0% { background-position: -1000px 0; }
            100% { background-position: 1000px 0; }
        }

        /* ===== CUSTOM SCROLLBAR ===== */
        ::-webkit-scrollbar {
            width: 10px;
        }

        ::-webkit-scrollbar-track {
            background: var(--gray-200);
            border-radius: var(--radius-full);
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: var(--radius-full);
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, var(--primary-dark), var(--secondary-dark));
        }

        /* ===== BACKGROUND ELEMENTS ===== */
        .bg-gradient {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 20% 20%, rgba(27, 94, 107, 0.03) 0%, transparent 40%),
                        radial-gradient(circle at 80% 70%, rgba(107, 143, 113, 0.03) 0%, transparent 40%);
            z-index: -1;
            pointer-events: none;
        }

        .floating-element {
            position: fixed;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-light), var(--secondary-light));
            opacity: 0.03;
            filter: blur(60px);
            z-index: -1;
            pointer-events: none;
            animation: float 15s infinite ease-in-out;
        }

        .floating-1 {
            width: 400px;
            height: 400px;
            top: -100px;
            left: -100px;
            animation-delay: 0s;
        }

        .floating-2 {
            width: 500px;
            height: 500px;
            bottom: -200px;
            right: -100px;
            animation-delay: 2s;
        }

        .floating-3 {
            width: 300px;
            height: 300px;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            animation-delay: 4s;
        }

        /* ===== HEADER ===== */
        .header {
            position: relative;
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            padding: 6rem 2rem 8rem;
            border-bottom-left-radius: var(--radius-xl);
            border-bottom-right-radius: var(--radius-xl);
            overflow: hidden;
        }

        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 30% 50%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
        }

        .header-particles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                radial-gradient(circle at 20% 30%, rgba(255, 255, 255, 0.1) 1px, transparent 1px),
                radial-gradient(circle at 80% 70%, rgba(255, 255, 255, 0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            pointer-events: none;
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            position: relative;
            z-index: 2;
            animation: fadeInUp 1s ease;
        }

        .header-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full);
            color: white;
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: slideIn 1s ease 0.2s both;
        }

        .header-badge i {
            font-size: 0.875rem;
        }

        .header-title {
            font-size: clamp(2.5rem, 5vw, 4rem);
            color: white;
            margin-bottom: 1rem;
            line-height: 1.1;
            animation: slideIn 1s ease 0.3s both;
        }

        .header-title span {
            background: linear-gradient(135deg, var(--accent-1), var(--accent-2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .header-subtitle {
            font-size: 1.125rem;
            color: rgba(255, 255, 255, 0.8);
            max-width: 600px;
            margin-bottom: 2.5rem;
            animation: slideIn 1s ease 0.4s both;
        }

        /* ===== STATS CARDS ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-top: 3rem;
            animation: fadeInUp 1s ease 0.5s both;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.3);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--accent-1), var(--accent-2));
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 800;
            color: white;
            margin-bottom: 0.25rem;
        }

        .stat-label {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.875rem;
            font-weight: 500;
        }

        /* ===== NAVIGATION ===== */
        .nav-container {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            padding: 1.5rem 2rem;
            z-index: 100;
        }

        .nav-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: white;
            text-decoration: none;
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            font-size: 1.5rem;
        }

        .logo i {
            font-size: 2rem;
            background: linear-gradient(135deg, var(--accent-1), var(--accent-2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .nav-menu {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 0.5rem;
            border-radius: var(--radius-full);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .nav-link {
            padding: 0.75rem 1.5rem;
            border-radius: var(--radius-full);
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-link:hover,
        .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .avatar {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, var(--accent-1), var(--accent-2));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.125rem;
            border: 2px solid rgba(255, 255, 255, 0.3);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .avatar:hover {
            transform: scale(1.05);
            border-color: white;
        }

        /* ===== MAIN CONTENT ===== */
        .main-content {
            max-width: 100%;
            margin: 0 auto 2rem;
            padding: 0;
            position: relative;
            z-index: 10;
        }

        .bookmarks-hero-stats {
            background: linear-gradient(135deg, #0a2f3a 0%, #134E5E 65%, #2E8B57 100%);
            border-radius: 20px;
            padding: 1.75rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-lg);
        }

        .bookmarks-hero-stats .stats-grid {
            margin-top: 0 !important;
        }

        /* ===== ACTION CARDS ===== */
        .action-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .action-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow-lg);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            animation: scaleIn 0.6s ease;
        }

        .action-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary), var(--accent-1));
            background-size: 200% 100%;
            animation: gradientShift 3s infinite;
        }

        .action-card:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: var(--shadow-2xl);
        }

        .action-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary-light), var(--secondary-light));
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .action-card h3 {
            font-size: 1.5rem;
            margin-bottom: 0.75rem;
            color: var(--dark);
        }

        .action-card p {
            color: var(--gray-500);
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }

        .action-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            border-radius: var(--radius-full);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(27, 94, 107, 0.4);
        }

        .action-btn i {
            transition: transform 0.3s ease;
        }

        .action-btn:hover i {
            transform: translateX(5px);
        }

        /* ===== BOOKMARKS HEADER ===== */
        .bookmarks-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .section-title {
            font-size: 2rem;
            color: var(--dark);
            position: relative;
            padding-left: 1rem;
        }

        .section-title::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 4px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: var(--radius-full);
        }

        .filter-group {
            display: flex;
            gap: 0.5rem;
            background: var(--white);
            padding: 0.5rem;
            border-radius: var(--radius-full);
            box-shadow: var(--shadow-sm);
        }

        .filter-btn {
            padding: 0.75rem 1.5rem;
            border: none;
            background: transparent;
            border-radius: var(--radius-full);
            color: var(--gray-500);
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .filter-btn:hover {
            color: var(--primary);
        }

        .filter-btn.active {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            box-shadow: var(--shadow-md);
        }

        /* ===== BOOKMARK CARDS ===== */
        .bookmarks-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1.5rem;
        }

        @media (max-width: 1180px) {
            .bookmarks-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 720px) {
            .bookmarks-grid {
                grid-template-columns: 1fr;
            }
        }

        .bookmarks-grid.list-view {
            grid-template-columns: 1fr;
        }

        .bookmarks-grid.list-view .bookmark-card {
            display: grid;
            grid-template-columns: 260px 1fr;
            align-items: stretch;
        }

        .bookmarks-grid.list-view .card-image {
            height: 100%;
            min-height: 200px;
        }

        @media (max-width: 768px) {
            .bookmarks-grid.list-view .bookmark-card {
                grid-template-columns: 1fr;
            }
            .bookmarks-grid.list-view .card-image {
                height: 200px;
                min-height: 200px;
            }
        }

        .bookmark-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            opacity: 0;
            animation: scaleIn 0.6s ease forwards;
        }

        .bookmark-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: var(--shadow-2xl);
        }

        .card-image {
            height: 200px;
            position: relative;
            overflow: hidden;
        }

        .card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.8s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .bookmark-card:hover .card-image img {
            transform: scale(1.1);
        }

        .image-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(to bottom, transparent 50%, rgba(0, 0, 0, 0.3));
        }

        .card-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full);
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: var(--shadow-md);
            z-index: 2;
        }

        .card-badge i {
            color: var(--accent-1);
        }

        .card-category {
            position: absolute;
            bottom: 1rem;
            left: 1rem;
            background: rgba(27, 94, 107, 0.9);
            backdrop-filter: blur(5px);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full);
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            z-index: 2;
        }

        .card-content {
            padding: 1.5rem;
        }

        .card-title {
            font-size: 1.25rem;
            margin-bottom: 0.75rem;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .card-title a {
            color: var(--dark);
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .card-title a:hover {
            color: var(--primary);
        }

        .card-excerpt {
            color: var(--gray-500);
            font-size: 0.875rem;
            line-height: 1.6;
            margin-bottom: 1.5rem;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .card-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--gray-200);
        }

        .author {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .author-avatar {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, var(--primary-light), var(--secondary-light));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.875rem;
        }

        .author-info h4 {
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
        }

        .author-info p {
            font-size: 0.75rem;
            color: var(--gray-500);
        }

        .stats {
            display: flex;
            gap: 1rem;
        }

        .stat {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.75rem;
            color: var(--gray-500);
        }

        .stat i {
            color: var(--accent-1);
        }

        .card-actions {
            display: flex;
            gap: 0.75rem;
        }

        .btn-read {
            flex: 1;
            padding: 0.875rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            border-radius: var(--radius-md);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            text-decoration: none;
        }

        .btn-read:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(27, 94, 107, 0.4);
        }

        .btn-remove {
            width: 50px;
            padding: 0.875rem;
            background: #FEE2E2;
            color: #DC2626;
            border: none;
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-remove:hover {
            background: #FECACA;
            transform: translateY(-2px);
        }

        /* ===== EMPTY STATE ===== */
        .empty-state {
            text-align: center;
            padding: 5rem 2rem;
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg);
            animation: scaleIn 0.6s ease;
        }

        .empty-icon {
            width: 120px;
            height: 120px;
            margin: 0 auto 2rem;
            position: relative;
        }

        .empty-icon-circle {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--primary-light), var(--secondary-light));
            border-radius: 50%;
            opacity: 0.1;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.1; }
            50% { transform: scale(1.1); opacity: 0.2; }
        }

        .empty-icon i {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 3rem;
            color: var(--primary);
        }

        .empty-state h3 {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: var(--dark);
        }

        .empty-state p {
            color: var(--gray-500);
            max-width: 500px;
            margin: 0 auto 2rem;
            font-size: 1.125rem;
        }

        .empty-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        /* ===== TOAST NOTIFICATION ===== */
        .toast-container {
            position: fixed;
            top: 2rem;
            right: 2rem;
            z-index: 1000;
        }

        .toast {
            background: var(--white);
            border-radius: var(--radius-lg);
            padding: 1rem 1.5rem;
            margin-bottom: 1rem;
            box-shadow: var(--shadow-xl);
            display: flex;
            align-items: center;
            gap: 1rem;
            transform: translateX(400px);
            transition: transform 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            border-left: 4px solid;
            min-width: 300px;
        }

        .toast.show {
            transform: translateX(0);
        }

        .toast.success { border-left-color: #10B981; }
        .toast.error { border-left-color: #EF4444; }
        .toast.info { border-left-color: #3B82F6; }

        .toast-icon {
            font-size: 1.5rem;
        }

        .toast.success .toast-icon { color: #10B981; }
        .toast.error .toast-icon { color: #EF4444; }
        .toast.info .toast-icon { color: #3B82F6; }

        .toast-content {
            flex: 1;
        }

        .toast-title {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.25rem;
        }

        .toast-message {
            font-size: 0.875rem;
            color: var(--gray-500);
        }

        .toast-close {
            color: var(--gray-400);
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.25rem;
            transition: color 0.3s ease;
        }

        .toast-close:hover {
            color: var(--dark);
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .nav-menu {
                display: none;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .bookmarks-grid {
                grid-template-columns: 1fr;
            }
            
            .bookmarks-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .filter-group {
                width: 100%;
            }
            
            .filter-btn {
                flex: 1;
                justify-content: center;
            }
            
            .empty-actions {
                flex-direction: column;
            }
            
            .toast-container {
                left: 1rem;
                right: 1rem;
            }
            
            .toast {
                min-width: auto;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .action-cards {
                grid-template-columns: 1fr;
            }
            
            .card-actions {
                flex-direction: column;
            }
            
            .btn-remove {
                width: 100%;
            }
        }

        /* ===== LOADING ANIMATION ===== */
        .skeleton {
            background: linear-gradient(90deg, var(--gray-200) 25%, var(--gray-100) 50%, var(--gray-200) 75%);
            background-size: 200% 100%;
            animation: shimmer 1.5s infinite;
        }
    </style>
</head>
<body class="nh-user-workspace">
    <?php include __DIR__ . '/../includes/user-sidebar.php'; ?>

    <div class="nh-user-main">
    <!-- Background Elements -->
    <div class="bg-gradient"></div>
    <div class="floating-element floating-1"></div>
    <div class="floating-element floating-2"></div>
    <div class="floating-element floating-3"></div>

    <!-- Compact Stats Overview -->
    <section class="bookmarks-hero-stats">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-bookmark"></i>
                </div>
                <div class="stat-value"><?= number_format($stats['total'] ?? 0) ?></div>
                <div class="stat-label">Saved Articles</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div class="stat-value"><?= $stats['categories'] ?? 0 ?></div>
                <div class="stat-label">Categories</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-value"><?= $estimated_time ?> min</div>
                <div class="stat-label">Reading Time</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-value"><?= $stats['favorite_category'] ?? 'None' ?></div>
                <div class="stat-label">Top Category</div>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Action Cards -->
        <div class="action-cards">
            <div class="action-card" style="animation-delay: 0.1s">
                <div class="action-icon">
                    <i class="fas fa-magnifying-glass"></i>
                </div>
                <h3>Discover More</h3>
                <p>Explore trending stories and save what matters to you. Fresh content added daily.</p>
                <a href="../index.php" class="action-btn">
                    Browse Articles <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            
            <div class="action-card" style="animation-delay: 0.2s">
                <div class="action-icon">
                    <i class="fas fa-chart-pie"></i>
                </div>
                <h3>Reading Insights</h3>
                <p>Track your reading patterns and discover your interests with detailed analytics.</p>
                <button class="action-btn" onclick="showStats()">
                    View Analytics <i class="fas fa-chart-line"></i>
                </button>
            </div>
            
            <div class="action-card" style="animation-delay: 0.3s">
                <div class="action-icon">
                    <i class="fas fa-download"></i>
                </div>
                <h3>Export Library</h3>
                <p>Download your bookmarks as PDF or JSON. Keep a backup or share your list.</p>
                <button class="action-btn" onclick="exportBookmarks()">
                    Export Now <i class="fas fa-file-export"></i>
                </button>
            </div>
        </div>

        <!-- Bookmarks Section -->
        <div class="bookmarks-header">
            <h2 class="section-title">Your Saved Articles</h2>
            
            <div class="d-flex flex-wrap align-items-center gap-3" style="display:flex;flex-wrap:wrap;align-items:center;gap:12px;">
                <div class="filter-group">
                    <button class="filter-btn active" onclick="filterBookmarks('all', this)">
                        <i class="fas fa-border-all"></i> All
                    </button>
                    <button class="filter-btn" onclick="filterBookmarks('recent', this)">
                        <i class="fas fa-clock"></i> Recent
                    </button>
                    <button class="filter-btn" onclick="filterBookmarks('popular', this)">
                        <i class="fas fa-fire"></i> Popular
                    </button>
                </div>

                <div class="nh-view-switcher" role="group" aria-label="View Mode">
                    <button type="button" class="nh-view-btn active" data-bm-view="grid" onclick="setBookmarkView('grid')">
                        <i class="fas fa-th-large"></i> Grid
                    </button>
                    <button type="button" class="nh-view-btn" data-bm-view="list" onclick="setBookmarkView('list')">
                        <i class="fas fa-list"></i> List
                    </button>
                </div>
            </div>
        </div>

        <?php if ($res->num_rows > 0): ?>
            <div class="bookmarks-grid" id="bookmarksGrid">
                <?php 
                $counter = 0;
                while($news = $res->fetch_assoc()): 
                    $counter++;
                    $bookmark_date = date('M d, Y', strtotime($news['bookmarked_date']));
                    $image_path = !empty($news['image']) ? resolve_media_url($news['image']) : '';
                    $author_initials = strtoupper(substr($news['author_name'] ?? 'N', 0, 2));
                ?>
                    <div class="bookmark-card" style="animation-delay: <?= $counter * 0.1 ?>s">
                        <div class="card-image">
                            <?php if(!empty($news['image'])): ?>
                                <img src="<?= htmlspecialchars($image_path) ?>" 
                                     alt="<?= htmlspecialchars($news['title']) ?>"
                                     loading="lazy"
                                     onerror="this.style.display='none'; this.parentElement.classList.add('no-image');">
                            <?php endif; ?>
                            <div class="image-overlay"></div>
                            
                            <div class="card-badge">
                                <i class="fas fa-bookmark"></i>
                                Saved <?= $bookmark_date ?>
                            </div>
                            
                            <div class="card-category">
                                <i class="fas fa-tag me-1"></i>
                                <?= htmlspecialchars(strtoupper($news['category'] ?? 'GENERAL')) ?>
                            </div>
                        </div>
                        
                        <div class="card-content">
                            <h3 class="card-title">
                                <a href="../view-news.php?id=<?= $news['id']; ?>">
                                    <?= htmlspecialchars($news['title']); ?>
                                </a>
                            </h3>
                            
                            <p class="card-excerpt">
                                <?= htmlspecialchars(substr(strip_tags($news['content']), 0, 180)); ?>...
                            </p>
                            
                            <div class="card-meta">
                                <div class="author">
                                    <div class="author-avatar">
                                        <?= $author_initials ?>
                                    </div>
                                    <div class="author-info">
                                        <h4><?= htmlspecialchars($news['author_name'] ?? 'News Hub') ?></h4>
                                        <p>
                                            <i class="far fa-calendar me-1"></i>
                                            <?= date('M d, Y', strtotime($news['created_at'])) ?>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="stats">
                                    <div class="stat">
                                        <i class="fas fa-eye"></i>
                                        <?= number_format($news['view_count'] ?? 0) ?>
                                    </div>
                                    <div class="stat">
                                        <i class="fas fa-comment"></i>
                                        <?= $news['comment_count'] ?? 0 ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-actions">
                                <a href="../view-news.php?id=<?= $news['id']; ?>" class="btn-read">
                                    <i class="fas fa-book-open"></i>
                                    Read Now
                                </a>
                                <button class="btn-remove" onclick="removeBookmark(<?= $news['id'] ?>, this)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <!-- Empty State -->
            <div class="empty-state">
                <div class="empty-icon">
                    <div class="empty-icon-circle"></div>
                    <i class="fas fa-book-open"></i>
                </div>
                
                <h3>Your Library Awaits</h3>
                <p>Start building your personal reading collection. Save articles that interest you and come back anytime.</p>
                
                <div class="empty-actions">
                    <a href="../index.php" class="action-btn">
                        <i class="fas fa-compass"></i>
                        Explore Articles
                    </a>
                    <a href="../index.php" class="action-btn" style="background: transparent; color: var(--primary); border: 2px solid var(--primary);">
                        <i class="fas fa-th-large"></i>
                        Browse Categories
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </main>
    </div><!-- /.nh-user-main -->

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <script>
        // Toast Notification System
        function showToast(message, type = 'success', duration = 5000) {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            
            const icons = {
                success: 'fa-check-circle',
                error: 'fa-exclamation-circle',
                info: 'fa-info-circle'
            };
            
            const titles = {
                success: 'Success!',
                error: 'Error!',
                info: 'Info'
            };
            
            const msgEl = document.createElement('div');
            msgEl.className = 'toast-message';
            msgEl.textContent = message;
            toast.innerHTML = `
                <div class="toast-icon">
                    <i class="fas ${icons[type] || icons.info}"></i>
                </div>
                <div class="toast-content">
                    <div class="toast-title">${titles[type] || titles.info}</div>
                </div>
                <button class="toast-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            `;
            toast.querySelector('.toast-content').appendChild(msgEl);
            
            container.appendChild(toast);
            
            // Trigger animation
            setTimeout(() => toast.classList.add('show'), 10);
            
            // Auto remove
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 400);
            }, duration);
        }

        // Remove Bookmark
        async function removeBookmark(newsId, button) {
            const card = button.closest('.bookmark-card');
            
            // Add removal animation
            card.style.transition = 'all 0.5s cubic-bezier(0.4, 0, 0.2, 1)';
            card.style.transform = 'scale(0.8)';
            card.style.opacity = '0';
            button.disabled = true;
            
            const csrfToken = <?= json_encode(csrf_token()) ?>;
            try {
                const response = await fetch('bookmarks.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken
                    },
                    body: JSON.stringify({ news_id: newsId, csrf_token: csrfToken })
                });
                
                const result = await response.json();
                
                if (result.status === 'success') {
                    showToast('Article removed from your library', 'success');
                    
                    setTimeout(() => {
                        card.remove();
                        
                        // Check if grid is empty
                        if (document.querySelectorAll('.bookmark-card').length === 0) {
                            location.reload();
                        }
                    }, 500);
                } else {
                    // Reset card
                    card.style.transform = '';
                    card.style.opacity = '';
                    button.disabled = false;
                    showToast(result.message, 'error');
                }
            } catch (error) {
                // Reset card
                card.style.transform = '';
                card.style.opacity = '';
                button.disabled = false;
                showToast('Network error occurred', 'error');
            }
        }

        // Filter Bookmarks
        function filterBookmarks(filter, button) {
            // Update active button
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            button.classList.add('active');
            
            const cards = document.querySelectorAll('.bookmark-card');
            
            cards.forEach((card, index) => {
                // Reset animation
                card.style.animation = 'none';
                card.offsetHeight; // Trigger reflow
                
                // Apply new animation with delay
                card.style.animation = `scaleIn 0.6s ease forwards`;
                card.style.animationDelay = `${index * 0.1}s`;
            });
            
            // Show filter message
            showToast(`Showing ${filter} bookmarks`, 'info', 2000);
        }

        // Export Bookmarks
        function exportBookmarks() {
            const cards = document.querySelectorAll('.bookmark-card');
            
            if (cards.length === 0) {
                showToast('No bookmarks to export', 'info');
                return;
            }
            
            const bookmarks = [];
            
            cards.forEach(card => {
                bookmarks.push({
                    title: card.querySelector('.card-title a').textContent.trim(),
                    category: card.querySelector('.card-category').textContent.replace('📁', '').trim(),
                    author: card.querySelector('.author-info h4').textContent.trim(),
                    date: card.querySelector('.author-info p').textContent.trim(),
                    savedDate: card.querySelector('.card-badge').textContent.replace('📌 Saved', '').trim()
                });
            });
            
            const dataStr = JSON.stringify(bookmarks, null, 2);
            const dataUri = 'data:application/json;charset=utf-8,'+ encodeURIComponent(dataStr);
            
            const link = document.createElement('a');
            link.setAttribute('href', dataUri);
            link.setAttribute('download', `news-hub-library-${new Date().toISOString().split('T')[0]}.json`);
            link.click();
            
            showToast('Library exported successfully!', 'success');
        }

        // Show Statistics
        function showStats() {
            const total = <?= (int)($stats['total'] ?? 0) ?>;
            const categories = <?= (int)($stats['categories'] ?? 0) ?>;
            const time = <?= (int)$estimated_time ?>;
            const favorite = <?= json_encode($stats['favorite_category'] ?? 'None') ?>;
            
            const statsMessage = `
                📊 Your Reading Analytics
                
                • Total Articles: ${total}
                • Categories: ${categories}
                • Reading Time: ${time} minutes
                • Favorite Category: ${favorite}
                • Collection Period: ${total > 0 ? 'Building knowledge' : 'Start saving!'}
            `;
            
            showToast(statsMessage, 'info', 6000);
        }

        // Smooth scroll to top
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        function setBookmarkView(mode) {
            const grid = document.getElementById('bookmarksGrid');
            if (grid) {
                grid.classList.toggle('list-view', mode === 'list');
            }
            document.querySelectorAll('[data-bm-view]').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.bmView === mode);
            });
            localStorage.setItem('nh_bookmarks_view', mode);
        }

        // Initialize animations and saved view preference
        document.addEventListener('DOMContentLoaded', () => {
            const savedView = localStorage.getItem('nh_bookmarks_view') || 'grid';
            setBookmarkView(savedView);
            const cards = document.querySelectorAll('.bookmark-card');
            cards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>