<?php
session_start();
require 'admin/config.php';

if (empty($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $news_id = intval($data['news_id'] ?? 0);
    
    if ($news_id > 0) {
        $delete_query = $conn->prepare("DELETE FROM reading_history WHERE user_id = ? AND news_id = ?");
        $delete_query->bind_param("ii", $user_id, $news_id);
        
        if ($delete_query->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Removed from history']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to remove']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid news ID']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}
exit;
?>