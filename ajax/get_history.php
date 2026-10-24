<?php
session_start();
require '../admin/config.php';

if (empty($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$view = isset($_GET['view']) ? $_GET['view'] : 'list';
$limit = ($view === 'card') ? 12 : 20;
$offset = ($page - 1) * $limit;

// Get total count
$count_query = $conn->prepare("
    SELECT COUNT(*) as total 
    FROM reading_history rh
    JOIN news n ON rh.news_id = n.id
    WHERE rh.user_id = ? AND n.status = 'approved'
");
$count_query->bind_param("i", $user_id);
$count_query->execute();
$count_result = $count_query->get_result();
$total_data = $count_result->fetch_assoc();
$total = $total_data['total'] ?? 0;
$total_pages = ceil($total / $limit);

// Get history data
$history_query = $conn->prepare("
    SELECT 
        rh.id as history_id,
        rh.read_at,
        n.id as news_id,
        n.title, 
        n.content, 
        n.summary,
        n.category, 
        n.image, 
        n.views,
        n.created_at as news_date,
        n.author_id,
        a.name as author_name,
        a.profile_picture as author_image
    FROM reading_history rh
    JOIN news n ON rh.news_id = n.id
    LEFT JOIN authors a ON n.author_id = a.id
    WHERE rh.user_id = ? AND n.status = 'published'
    ORDER BY rh.read_at DESC
    LIMIT ? OFFSET ?
");

$history_query->bind_param("iii", $user_id, $limit, $offset);
$history_query->execute();
$history_result = $history_query->get_result();

$history = [];
while ($row = $history_result->fetch_assoc()) {
    // Process image path
    if (!empty($row['image'])) {
        $image_path = $row['image'];
        if (strpos($image_path, '/') !== 0) {
            $image_path = '/' . $image_path;
        }
        $row['image'] = preg_replace('#/+#', '/', $image_path);
    }

    // If no summary, create one from content
    if (empty($row['summary'])) {
        $clean_content = strip_tags($row['content']);
        $row['summary'] = substr($clean_content, 0, 150) . (strlen($clean_content) > 150 ? '...' : '');
    }

    $history[] = $row;
}

echo json_encode([
    'success' => true,
    'history' => $history,
    'total' => $total,
    'total_pages' => $total_pages,
    'current_page' => $page
]);
