<?php
session_start();
require 'admin/config.php';

if (empty($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $delete_query = $conn->prepare("DELETE FROM reading_history WHERE user_id = ?");
    $delete_query->bind_param("i", $user_id);
    
    if ($delete_query->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'History cleared successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to clear history']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}
exit;
?>