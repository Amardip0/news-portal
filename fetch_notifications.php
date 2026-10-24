<?php
session_start();
require 'admin/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['notifications' => [], 'unread' => 0]);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get notifications
$query = $conn->prepare("
    SELECT n.*, news.title as news_title 
    FROM notifications n
    LEFT JOIN news ON n.news_id = news.id
    WHERE n.user_id = ? 
    ORDER BY n.created_at DESC 
    LIMIT 20
");
$query->bind_param("i", $user_id);
$query->execute();
$result = $query->get_result();

$notifications = [];
while ($row = $result->fetch_assoc()) {
    $notifications[] = [
        'id' => $row['id'],
        'title' => $row['title'],
        'message' => $row['message'],
        'news_id' => $row['news_id'],
        'type' => $row['type'],
        'created_at' => date('M d, H:i', strtotime($row['created_at'])),
        'is_read' => $row['is_read']
    ];
}

// Count unread
$unread_query = $conn->prepare("SELECT COUNT(*) as unread FROM notifications WHERE user_id = ? AND is_read = 0");
$unread_query->bind_param("i", $user_id);
$unread_query->execute();
$unread_result = $unread_query->get_result();
$unread = $unread_result->fetch_assoc()['unread'];

echo json_encode([
    'notifications' => $notifications,
    'unread' => $unread
]);
?>