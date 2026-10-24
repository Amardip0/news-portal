<?php
session_start();
require 'admin/config.php';

if (!isset($_SESSION['user_id'])) {
    exit;
}

$notification_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($notification_id) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notification_id, $_SESSION['user_id']);
    $stmt->execute();
}

echo json_encode(['success' => true]);
?>