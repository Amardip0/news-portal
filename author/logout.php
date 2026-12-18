<?php
// logout.php
require_once __DIR__ . '/../config/database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf()) {
    header("Location: dashboard.php");
    exit;
}

// Clear author session & stealth portal unlock (preserve unrelated sessions if any)
unset(
    $_SESSION['author_id'],
    $_SESSION['author_name'],
    $_SESSION['author_email'],
    $_SESSION['author_status'],
    $_SESSION['author_role'],
    $_SESSION['profile_pic'],
    $_SESSION['author_last_activity'],
    $_SESSION['nh_author_portal_ok'],
    $_SESSION['nh_author_portal_at']
);

if (empty($_SESSION)) {
    session_destroy();
}

header("Location: ../index.php");
exit;
