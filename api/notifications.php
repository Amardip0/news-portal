<?php
require_once __DIR__ . '/../config/database.php';
session_start();

$action = $_POST['action'] ?? ($_GET['action'] ?? 'fetch');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = require_user_auth($conn, '../user/login.php', true);
    $user_id = (int)$user['id'];

    $raw = file_get_contents('php://input');
    $jsonData = $raw ? json_decode($raw, true) : [];
    if (!is_array($jsonData)) {
        $jsonData = [];
    }
    if (!empty($jsonData['action'])) {
        $action = (string)$jsonData['action'];
    }

    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ($jsonData['csrf_token'] ?? ''));
    if (!verify_csrf($token)) {
        json_response(['success' => false, 'message' => 'Invalid CSRF token'], 403);
    }

    if ($action === 'mark_all_read') {
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $stmt->close();
        json_response(['success' => true]);
    }

    if ($action === 'clear_all') {
        $stmt = $conn->prepare("DELETE FROM notifications WHERE user_id = ?");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $stmt->close();
        json_response(['success' => true]);
    }

    if ($action === 'set_mode') {
        ensure_user_preferences_columns($conn);
        $mode = strtolower(trim((string)($_POST['mode'] ?? ($jsonData['mode'] ?? 'digest'))));
        if (!in_array($mode, ['digest', 'instant', 'off'], true)) {
            json_response(['success' => false, 'message' => 'Invalid mode'], 400);
        }
        $inApp = $mode === 'off' ? 0 : 1;
        $stmt = $conn->prepare("UPDATE users SET notification_mode = ?, in_app_alerts = ? WHERE id = ?");
        $stmt->bind_param('sii', $mode, $inApp, $user_id);
        $stmt->execute();
        $stmt->close();
        json_response(['success' => true, 'mode' => $mode]);
    }

    $notification_id = (int)($_POST['id'] ?? ($jsonData['id'] ?? 0));
    if ($notification_id > 0) {
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $notification_id, $user_id);
        $stmt->execute();
        $stmt->close();
    }
    json_response(['success' => true]);
}

if (empty($_SESSION['user_id'])) {
    json_response(['notifications' => [], 'unread' => 0]);
}

$user_id = (int)$_SESSION['user_id'];

$query = $conn->prepare("
    SELECT n.id, n.title, n.message, n.news_id, n.type, n.is_read, n.created_at, news.title AS news_title
    FROM notifications n
    LEFT JOIN news ON n.news_id = news.id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
    LIMIT 20
");
$query->bind_param('i', $user_id);
$query->execute();
$result = $query->get_result();

$notifications = [];
while ($row = $result->fetch_assoc()) {
    $notifications[] = [
        'id'         => (int)$row['id'],
        'title'      => $row['title'],
        'message'    => $row['message'],
        'news_id'    => $row['news_id'] ? (int)$row['news_id'] : null,
        'type'       => $row['type'],
        'created_at' => date('M d, H:i', strtotime($row['created_at'])),
        'is_read'    => (int)$row['is_read'],
    ];
}
$query->close();

$unread_query = $conn->prepare("SELECT COUNT(*) AS unread FROM notifications WHERE user_id = ? AND is_read = 0");
$unread_query->bind_param('i', $user_id);
$unread_query->execute();
$unread = (int)($unread_query->get_result()->fetch_assoc()['unread'] ?? 0);
$unread_query->close();

json_response([
    'notifications' => $notifications,
    'unread'        => $unread,
]);
