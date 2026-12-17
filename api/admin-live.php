<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$adminRow = require_admin_auth($conn, '../admin/login.php', true);

$mode = (string)($_GET['mode'] ?? 'full');

$pending_authors = (int)($conn->query("SELECT COUNT(*) AS cnt FROM authors WHERE author_status = 'pending'")->fetch_assoc()['cnt'] ?? 0);
$pending_news    = (int)($conn->query("SELECT COUNT(*) AS cnt FROM news WHERE status = 'pending'")->fetch_assoc()['cnt'] ?? 0);

if ($mode === 'sidebar') {
    json_response([
        'success'         => true,
        'pending_authors' => $pending_authors,
        'pending_news'    => $pending_news,
        'server_time'     => date('H:i:s'),
    ]);
}

$total_news     = (int)($conn->query("SELECT COUNT(*) AS cnt FROM news")->fetch_assoc()['cnt'] ?? 0);
$published_news = (int)($conn->query("SELECT COUNT(*) AS cnt FROM news WHERE status = 'published'")->fetch_assoc()['cnt'] ?? 0);
$total_users    = (int)($conn->query("SELECT COUNT(*) AS cnt FROM users")->fetch_assoc()['cnt'] ?? 0);
$total_authors  = (int)($conn->query("SELECT COUNT(*) AS cnt FROM authors")->fetch_assoc()['cnt'] ?? 0);
$total_comments = (int)($conn->query("SELECT COUNT(*) AS cnt FROM comments")->fetch_assoc()['cnt'] ?? 0);
$total_views    = (int)($conn->query("SELECT COUNT(*) AS cnt FROM views")->fetch_assoc()['cnt'] ?? 0);

$today_news  = (int)($conn->query("SELECT COUNT(*) AS cnt FROM news WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['cnt'] ?? 0);
$today_users = (int)($conn->query("SELECT COUNT(*) AS cnt FROM users WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['cnt'] ?? 0);

json_response([
    'success'         => true,
    'pending_authors' => $pending_authors,
    'pending_news'    => $pending_news,
    'stats'           => [
        'total_news'      => $total_news,
        'published_news'  => $published_news,
        'total_users'     => $total_users,
        'total_authors'   => $total_authors,
        'total_comments'  => $total_comments,
        'total_views'     => $total_views,
        'today_news'      => $today_news,
        'today_users'     => $today_users,
    ],
    'server_time' => date('Y-m-d H:i:s'),
]);
