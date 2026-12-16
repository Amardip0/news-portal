<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$user = require_user_auth($conn, '../user/login.php', true);
$user_id = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

$raw = file_get_contents('php://input');
$data = $raw ? json_decode($raw, true) : [];
if (!is_array($data)) {
    $data = [];
}

$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ($data['csrf_token'] ?? ''));
if (!verify_csrf($token)) {
    json_response(['success' => false, 'message' => 'Invalid CSRF token'], 403);
}

$action = (string)($_GET['action'] ?? ($_POST['action'] ?? ($data['action'] ?? '')));

if ($action === 'clear') {
    $current_login_id = (int)($_SESSION['current_login_id'] ?? 0);
    if ($current_login_id > 0) {
        $delete = $conn->prepare("DELETE FROM login_history WHERE user_id = ? AND id != ?");
        $delete->bind_param('ii', $user_id, $current_login_id);
    } else {
        $delete = $conn->prepare("DELETE FROM login_history WHERE user_id = ?");
        $delete->bind_param('i', $user_id);
    }

    if ($delete->execute()) {
        json_response(['success' => true, 'message' => 'Login history cleared (current session preserved)']);
    }
    json_response(['success' => false, 'message' => 'Failed to clear history'], 500);
}

if ($action === 'remove') {
    $history_id = (int)($data['history_id'] ?? ($_POST['history_id'] ?? 0));
    if ($history_id <= 0) {
        json_response(['success' => false, 'message' => 'Invalid history ID'], 400);
    }
    $delete = $conn->prepare("DELETE FROM login_history WHERE id = ? AND user_id = ?");
    $delete->bind_param('ii', $history_id, $user_id);
    if ($delete->execute() && $delete->affected_rows > 0) {
        json_response(['success' => true, 'message' => 'History entry removed']);
    }
    json_response(['success' => false, 'message' => 'History entry not found'], 404);
}

json_response(['success' => false, 'message' => 'Invalid action'], 400);
