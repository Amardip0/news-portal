<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$user = require_user_auth($conn, '../user/login.php', true);
$user_id = (int)$user['id'];

$raw = file_get_contents('php://input');
$data = $raw ? json_decode($raw, true) : [];
if (!is_array($data)) {
    $data = [];
}

$action = (string)($_GET['action'] ?? ($_POST['action'] ?? ($data['action'] ?? 'list')));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ($data['csrf_token'] ?? ''));
    if (!verify_csrf($token)) {
        json_response(['success' => false, 'message' => 'Invalid CSRF token'], 403);
    }

    if ($action === 'clear') {
        $stmt = $conn->prepare("DELETE FROM reading_history WHERE user_id = ?");
        $stmt->bind_param('i', $user_id);
        if ($stmt->execute()) {
            json_response(['success' => true, 'message' => 'History cleared successfully']);
        }
        json_response(['success' => false, 'message' => 'Failed to clear history'], 500);
    }

    if ($action === 'remove') {
        $news_id = (int)($data['news_id'] ?? ($_POST['news_id'] ?? 0));
        if ($news_id <= 0) {
            json_response(['success' => false, 'message' => 'Invalid news ID'], 400);
        }
        $stmt = $conn->prepare("DELETE FROM reading_history WHERE user_id = ? AND news_id = ?");
        $stmt->bind_param('ii', $user_id, $news_id);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            json_response(['success' => true, 'message' => 'Removed from history']);
        }
        json_response(['success' => false, 'message' => 'Entry not found or already removed'], 404);
    }

    json_response(['success' => false, 'message' => 'Invalid action'], 400);
}

if ($action === 'check') {
    if (!isset($_SESSION['last_history_poll'])) {
        $_SESSION['last_history_poll'] = time();
    }
    $last_check = (int)$_SESSION['last_history_poll'];

    $stmt = $conn->prepare("SELECT COUNT(*) AS new_count FROM reading_history WHERE user_id = ? AND read_at > FROM_UNIXTIME(?)");
    $stmt->bind_param('ii', $user_id, $last_check);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $new_count = (int)($row['new_count'] ?? 0);
    $stmt->close();

    $_SESSION['last_history_poll'] = time();
    json_response(['success' => true, 'new_count' => $new_count]);
}

if ($action === 'stats') {
    $query = $conn->prepare("SELECT COUNT(DISTINCT rh.news_id) AS total FROM reading_history rh JOIN news n ON rh.news_id = n.id WHERE rh.user_id = ? AND n.status = 'published'");
    $query->bind_param('i', $user_id);
    $query->execute();
    $total = (int)($query->get_result()->fetch_assoc()['total'] ?? 0);
    $query->close();

    $today = $conn->prepare("SELECT COUNT(DISTINCT news_id) AS count FROM reading_history WHERE user_id = ? AND DATE(read_at) = CURDATE()");
    $today->bind_param('i', $user_id);
    $today->execute();
    $today_count = (int)($today->get_result()->fetch_assoc()['count'] ?? 0);
    $today->close();

    $categories = $conn->prepare("SELECT COUNT(DISTINCT n.category) AS count FROM reading_history rh JOIN news n ON rh.news_id = n.id WHERE rh.user_id = ?");
    $categories->bind_param('i', $user_id);
    $categories->execute();
    $cat_count = (int)($categories->get_result()->fetch_assoc()['count'] ?? 0);
    $categories->close();

    $streak_stmt = $conn->prepare("SELECT DISTINCT DATE(read_at) AS read_day FROM reading_history WHERE user_id = ? ORDER BY read_day DESC LIMIT 60");
    $streak_stmt->bind_param('i', $user_id);
    $streak_stmt->execute();
    $streak_res = $streak_stmt->get_result();
    $days = [];
    while ($r = $streak_res->fetch_assoc()) {
        $days[$r['read_day']] = true;
    }
    $streak_stmt->close();

    $streak_days = 0;
    $cursor = new DateTime('today');
    if (!isset($days[$cursor->format('Y-m-d')])) {
        $cursor->modify('-1 day');
    }
    while (isset($days[$cursor->format('Y-m-d')])) {
        $streak_days++;
        $cursor->modify('-1 day');
    }

    $new_count = 0;
    if (isset($_SESSION['last_stats_check'])) {
        $last_check = (int)$_SESSION['last_stats_check'];
        $new_articles = $conn->prepare("SELECT COUNT(*) AS count FROM reading_history WHERE user_id = ? AND read_at > FROM_UNIXTIME(?)");
        $new_articles->bind_param('ii', $user_id, $last_check);
        $new_articles->execute();
        $new_count = (int)($new_articles->get_result()->fetch_assoc()['count'] ?? 0);
        $new_articles->close();
    }
    $_SESSION['last_stats_check'] = time();

    json_response([
        'success'      => true,
        'new_articles' => $new_count,
        'stats'        => [
            'total_articles' => $total,
            'today_count'    => $today_count,
            'categories'     => $cat_count,
            'streak'         => $streak_days,
        ],
    ]);
}

// Default: list history
$page = max(1, (int)($_GET['page'] ?? 1));
$view = (($_GET['view'] ?? 'list') === 'card') ? 'card' : 'list';
$limit = ($view === 'card') ? 12 : 20;
$offset = ($page - 1) * $limit;

$count_query = $conn->prepare("SELECT COUNT(*) AS total FROM reading_history rh JOIN news n ON rh.news_id = n.id WHERE rh.user_id = ? AND n.status = 'published'");
$count_query->bind_param('i', $user_id);
$count_query->execute();
$total = (int)($count_query->get_result()->fetch_assoc()['total'] ?? 0);
$total_pages = $total > 0 ? (int)ceil($total / $limit) : 1;
$count_query->close();

if ($page > $total_pages) {
    $page = $total_pages;
    $offset = ($page - 1) * $limit;
}

$history_query = $conn->prepare("
    SELECT
        rh.id AS history_id,
        rh.read_at,
        n.id AS news_id,
        n.title,
        n.content,
        n.summary,
        n.category,
        n.image,
        (SELECT COUNT(*) FROM views v WHERE v.news_id = n.id) AS views,
        n.created_at AS news_date,
        n.author_id,
        COALESCE(a.name, n.author, 'Editorial Team') AS author_name,
        a.profile_picture AS author_image
    FROM reading_history rh
    JOIN news n ON rh.news_id = n.id
    LEFT JOIN authors a ON n.author_id = a.id
    WHERE rh.user_id = ? AND n.status = 'published'
    ORDER BY rh.read_at DESC
    LIMIT ? OFFSET ?
");
$history_query->bind_param('iii', $user_id, $limit, $offset);
$history_query->execute();
$history_result = $history_query->get_result();

$history = [];
while ($row = $history_result->fetch_assoc()) {
    $row['image'] = resolve_media_url($row['image'] ?? '', 'assets/images/news-fallback.svg');
    $summarySource = !empty($row['summary']) ? $row['summary'] : $row['content'];
    $clean_summary = trim(strip_tags((string)$summarySource));
    if (strlen($clean_summary) > 150) {
        $clean_summary = substr($clean_summary, 0, 150) . '...';
    }
    $row['summary'] = $clean_summary;
    $row['content'] = trim(strip_tags((string)$row['content']));
    $row['views'] = (int)($row['views'] ?? 0);
    $history[] = $row;
}
$history_query->close();

json_response([
    'success'      => true,
    'history'      => $history,
    'total'        => $total,
    'total_pages'  => $total_pages,
    'current_page' => $page,
]);
