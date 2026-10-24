<?php
// Database configuration
$host = "localhost";     // WAMP default
$user = "root";          // WAMP default user
$pass = "";              // WAMP default password (empty)
$db   = "newsnest_hub";   // database name

// Create connection
$conn = new mysqli($host, $user, $pass, $db);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
