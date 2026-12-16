<?php
// logout.php
session_start();

// Clear author session variables only (preserve user/admin sessions if active in same browser)
unset(
    $_SESSION['author_id'],
    $_SESSION['author_name'],
    $_SESSION['author_email'],
    $_SESSION['author_status'],
    $_SESSION['author_role'],
    $_SESSION['profile_pic']
);

if (empty($_SESSION)) {
    session_destroy();
}

// Redirect to author login page
header("Location: login.php");
exit;
