<?php
// author_logout.php
session_start();

// Destroy all session data
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to login page
header("Location: author_login.php");
exit;
?>