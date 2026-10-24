<?php
// debug_session.php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Session Debug</h1>";

echo "<h3>PHP Session Info:</h3>";
echo "Session ID: " . session_id() . "<br>";
echo "Session Name: " . session_name() . "<br>";
echo "Session Status: " . session_status() . "<br>";

echo "<h3>Session Data:</h3>";
echo "<pre>";
if (empty($_SESSION)) {
    echo "SESSION IS EMPTY";
} else {
    print_r($_SESSION);
}
echo "</pre>";

echo "<h3>Cookies:</h3>";
echo "<pre>";
print_r($_COOKIE);
echo "</pre>";

echo "<h3>Links:</h3>";
echo "<ul>";
echo "<li><a href='author_login.php'>Author Login</a></li>";
echo "<li><a href='author_dashboard.php'>Author Dashboard</a></li>";
echo "<li><a href='author_logout.php'>Logout</a></li>";
echo "</ul>";
?>