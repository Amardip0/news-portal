<?php
/**
 * Central Database Configuration
 */

$db_host = getenv('DB_HOST') ?: 'localhost';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$db_name = getenv('DB_NAME') ?: 'newsnest_hub';

// Keep legacy variable names in case any script inspects them
$host = $db_host;
$user = $db_user;
$pass = $db_pass;
$db   = $db_name;

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    error_log('Database connection failed: ' . $conn->connect_error);
    if (
        !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
    ) {
        header('Content-Type: application/json', true, 500);
        echo json_encode(['success' => false, 'error' => 'Database connection failed.']);
        exit;
    }
    http_response_code(500);
    die('Service temporarily unavailable. Please try again later.');
}

$conn->set_charset('utf8mb4');

require_once __DIR__ . '/helpers.php';
