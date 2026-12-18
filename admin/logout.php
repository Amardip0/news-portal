<?php
require_once __DIR__ . '/../config/database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf()) {
    header("Location: dashboard.php");
    exit;
}

// Clear admin session and stealth portal unlock cleanly
unset(
    $_SESSION['admin'],
    $_SESSION['admin_id'],
    $_SESSION['admin_email'],
    $_SESSION['admin_name'],
    $_SESSION['admin_role'],
    $_SESSION['nh_admin_portal_ok'],
    $_SESSION['nh_admin_portal_at']
);

if (empty($_SESSION['user_id']) && empty($_SESSION['author_id'])) {
    session_destroy();
}

header("Location: ../index.php");
exit;
