<?php
session_start();
require 'admin/config.php';

if (empty($_SESSION['user_id'])) {
    echo json_encode(['count' => 0]);
    exit;
}

$user_id = $_SESSION['user_id'];

$count_query = $conn->prepare("
    SELECT COUNT(*) as total 
    FROM reading_history 
    WHERE user_id = ?
");
$count_query->bind_param("i", $user_id);
$count_query->execute();
$count_result = $count_query->get_result();
$total_data = $count_result->fetch_assoc();

echo json_encode(['count' => $total_data['total'] ?? 0]);
exit;
?>