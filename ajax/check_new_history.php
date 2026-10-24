<?php
session_start();
require '../admin/config.php';

if (empty($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$last_check = $_SESSION['last_history_check'] ?? time() - 300; // Default 5 minutes ago

$check = $conn->prepare("
    SELECT COUNT(*) as new_count 
    FROM reading_history 
    WHERE user_id = ? AND read_at > FROM_UNIXTIME(?)
");
$check->bind_param("ii", $user_id, $last_check);
$check->execute();
$result = $check->get_result();
$new_count = $result->fetch_assoc()['new_count'] ?? 0;

// Update last check time
$_SESSION['last_history_check'] = time();

echo json_encode([
    'success' => true,
    'new_count' => $new_count,
    'last_check' => date('Y-m-d H:i:s', $last_check)
]);
?>