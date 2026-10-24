<?php
session_start();
require 'admin/config.php';

if (!isset($_SESSION['user_id'])) {
    exit;
}

$stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();

echo json_encode(['success' => true]);
?>