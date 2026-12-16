<?php
session_start();

// Clear admin session variables without clobbering unrelated sessions
unset(
    $_SESSION['admin'],
    $_SESSION['admin_id'],
    $_SESSION['admin_email'],
    $_SESSION['admin_name'],
    $_SESSION['admin_role']
);

if (empty($_SESSION['user_id']) && empty($_SESSION['author_id'])) {
    session_destroy();
}

header("Location: login.php");
exit;
