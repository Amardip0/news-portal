<?php
session_start();
require 'admin/config.php';

if(isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    
    // Update last logout time in login_history
    $logout_stmt = $conn->prepare("
        UPDATE login_history 
        SET logout_time = NOW() 
        WHERE user_id = ? 
        AND logout_time IS NULL 
        ORDER BY login_time DESC 
        LIMIT 1
    ");
    $logout_stmt->bind_param("i", $user_id);
    $logout_stmt->execute();
}

// Clear all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to login page
header("Location: login.php");
exit;
?>