<?php
session_start();
require '../admin/config.php';

if (empty($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Delete all login history except current session
$delete = $conn->prepare("DELETE FROM login_history WHERE user_id = ?");
$delete->bind_param("i", $user_id);

if ($delete->execute()) {
    echo json_encode(['success' => true, 'message' => 'All login history cleared']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to clear history']);
}
?>