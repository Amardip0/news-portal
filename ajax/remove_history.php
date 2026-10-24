<?php
session_start();
require '../admin/config.php';

if (empty($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$news_id = $data['news_id'] ?? 0;
$user_id = $_SESSION['user_id'];

if ($news_id > 0) {
    $delete = $conn->prepare("DELETE FROM reading_history WHERE user_id = ? AND news_id = ?");
    $delete->bind_param("ii", $user_id, $news_id);
    
    if ($delete->execute()) {
        echo json_encode(['success' => true, 'message' => 'Article removed from history']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to remove article']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid article ID']);
}
?>