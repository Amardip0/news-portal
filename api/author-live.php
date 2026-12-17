<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$authorRow = require_author_auth($conn, '../author/login.php', true);
$author_id = (int)$authorRow['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    $json = $raw ? json_decode($raw, true) : [];
    if (!is_array($json)) {
        $json = [];
    }
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ($json['csrf_token'] ?? ''));
    if (!verify_csrf($token)) {
        json_response(['success' => false, 'message' => 'Invalid CSRF token'], 403);
    }

    $action = (string)($_POST['action'] ?? ($json['action'] ?? ''));
    if (table_exists($conn, 'author_notifications')) {
        if ($action === 'mark_all_read') {
            $stmt = $conn->prepare("UPDATE author_notifications SET is_read = 1 WHERE author_id = ?");
            $stmt->bind_param('i', $author_id);
            $stmt->execute();
            $stmt->close();
            json_response(['success' => true]);
        }
        $nid = (int)($_POST['id'] ?? ($json['id'] ?? 0));
        if ($action === 'mark_read' && $nid > 0) {
            $stmt = $conn->prepare("UPDATE author_notifications SET is_read = 1 WHERE id = ? AND author_id = ?");
            $stmt->bind_param('ii', $nid, $author_id);
            $stmt->execute();
            $stmt->close();
            json_response(['success' => true]);
        }
        if ($action === 'delete' && $nid > 0) {
            $stmt = $conn->prepare("DELETE FROM author_notifications WHERE id = ? AND author_id = ?");
            $stmt->bind_param('ii', $nid, $author_id);
            $stmt->execute();
            $stmt->close();
            json_response(['success' => true]);
        }
    }
    json_response(['success' => false, 'message' => 'Invalid action'], 400);
}

$statsStmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_articles,
        SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) AS published_articles,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_articles,
        COALESCE(SUM(GREATEST(COALESCE(views, 0), COALESCE(view_count, 0))), 0) AS total_views
    FROM news
    WHERE author_id = ?
");
$statsStmt->bind_param('i', $author_id);
$statsStmt->execute();
$statsRow = $statsStmt->get_result()->fetch_assoc() ?: [];
$statsStmt->close();

$unread = 0;
$notifications = [];
if (table_exists($conn, 'author_notifications')) {
    $uStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM author_notifications WHERE author_id = ? AND is_read = 0");
    $uStmt->bind_param('i', $author_id);
    $uStmt->execute();
    $unread = (int)($uStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
    $uStmt->close();

    $nStmt = $conn->prepare("SELECT id, title, message, is_read, created_at FROM author_notifications WHERE author_id = ? ORDER BY created_at DESC LIMIT 20");
    $nStmt->bind_param('i', $author_id);
    $nStmt->execute();
    $nRes = $nStmt->get_result();
    while ($nRes && ($row = $nRes->fetch_assoc())) {
        $notifications[] = [
            'id'         => (int)$row['id'],
            'title'      => $row['title'],
            'message'    => $row['message'],
            'is_read'    => (int)$row['is_read'],
            'created_at' => date('M d, H:i', strtotime($row['created_at'])),
        ];
    }
    $nStmt->close();
}

json_response([
    'success'              => true,
    'total_articles'       => (int)($statsRow['total_articles'] ?? 0),
    'published_articles'   => (int)($statsRow['published_articles'] ?? 0),
    'pending_articles'     => (int)($statsRow['pending_articles'] ?? 0),
    'total_views'          => (int)($statsRow['total_views'] ?? 0),
    'unread_notifications' => $unread,
    'notifications'        => $notifications,
    'server_time'          => date('H:i:s'),
]);
