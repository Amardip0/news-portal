<?php
session_start();
require '../admin/config.php';

if (empty($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$response = ['success' => true, 'new_articles' => 0];

// Get total articles read
$query = $conn->prepare("SELECT COUNT(DISTINCT news_id) as total FROM reading_history WHERE user_id = ?");
$query->bind_param("i", $user_id);
$query->execute();
$result = $query->get_result();
$total = $result->fetch_assoc()['total'] ?? 0;

// Get today's count
$today = $conn->prepare("SELECT COUNT(*) as count FROM reading_history WHERE user_id = ? AND DATE(read_at) = CURDATE()");
$today->bind_param("i", $user_id);
$today->execute();
$today_result = $today->get_result();
$today_count = $today_result->fetch_assoc()['count'] ?? 0;

// Get categories count
$categories = $conn->prepare("
    SELECT COUNT(DISTINCT n.category) as count 
    FROM reading_history rh 
    JOIN news n ON rh.news_id = n.id 
    WHERE rh.user_id = ?
");
$categories->bind_param("i", $user_id);
$categories->execute();
$cat_result = $categories->get_result();
$cat_count = $cat_result->fetch_assoc()['count'] ?? 0;

// Get streak (last 7 days)
$streak = $conn->prepare("
    SELECT COUNT(DISTINCT DATE(read_at)) as streak 
    FROM reading_history 
    WHERE user_id = ? AND read_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
");
$streak->bind_param("i", $user_id);
$streak->execute();
$streak_result = $streak->get_result();
$streak_days = $streak_result->fetch_assoc()['streak'] ?? 0;

// Check for new articles since last check
$last_check = $_SESSION['last_history_check'] ?? 0;
$new_articles = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM reading_history 
    WHERE user_id = ? AND read_at > FROM_UNIXTIME(?)
");
$new_articles->bind_param("ii", $user_id, $last_check);
$new_articles->execute();
$new_result = $new_articles->get_result();
$new_count = $new_result->fetch_assoc()['count'] ?? 0;

// Update last check time
$_SESSION['last_history_check'] = time();

$response['stats'] = [
    'total_articles' => $total,
    'today_count' => $today_count,
    'categories' => $cat_count,
    'streak' => $streak_days
];

$response['new_articles'] = $new_count;

echo json_encode($response);
?>