<?php
require_once __DIR__ . '/../config/database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf()) {
    header('Location: ../index.php');
    exit;
}

if (isset($_SESSION['user_id'])) {
    $user_id = (int)$_SESSION['user_id'];
    $current_login_id = (int)($_SESSION['current_login_id'] ?? 0);

    if ($current_login_id > 0) {
        $logout_stmt = $conn->prepare("UPDATE login_history SET logout_time = NOW() WHERE id = ? AND user_id = ?");
        if ($logout_stmt) {
            $logout_stmt->bind_param('ii', $current_login_id, $user_id);
            $logout_stmt->execute();
            $logout_stmt->close();
        }
    } else {
        $logout_stmt = $conn->prepare("
            UPDATE login_history
            SET logout_time = NOW()
            WHERE user_id = ? AND logout_time IS NULL
            ORDER BY login_time DESC
            LIMIT 1
        ");
        if ($logout_stmt) {
            $logout_stmt->bind_param('i', $user_id);
            $logout_stmt->execute();
            $logout_stmt->close();
        }
    }
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

header('Location: login.php');
exit;
