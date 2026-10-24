<?php
session_start();
require '../admin/config.php';

if (empty($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$history_id = $data['history_id'] ?? 0;
$user_id = $_SESSION['user_id'];

if ($history_id > 0) {
    // Verify ownership before deleting
    $verify = $conn->prepare("SELECT id FROM login_history WHERE id = ? AND user_id = ?");
    $verify->bind_param("ii", $history_id, $user_id);
    $verify->execute();
    $verify_result = $verify->get_result();
    
    if ($verify_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized action']);
        exit;
    }
    
    $delete = $conn->prepare("DELETE FROM login_history WHERE id = ?");
    $delete->bind_param("i", $history_id);
    
    if ($delete->execute()) {
        echo json_encode(['success' => true, 'message' => 'History entry removed']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to remove entry']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid history ID']);
}
?>