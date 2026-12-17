<?php
/**
 * Central Database Configuration (Local WAMP + Cloud PaaS: Render / Vercel / Docker)
 *
 * Supports:
 * - MYSQL_URL / DATABASE_URL (`mysql://user:pass@host:port/dbname`)
 * - Discrete DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME, DB_SSL / DB_SSL_CA
 */

$db_host = getenv('DB_HOST') ?: 'localhost';
$db_port = (int)(getenv('DB_PORT') ?: 3306);
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$db_name = getenv('DB_NAME') ?: 'newsnest_hub';

$dbUrl = getenv('MYSQL_URL') ?: (getenv('DATABASE_URL') ?: '');
if ($dbUrl !== '' && stripos($dbUrl, 'mysql://') === 0) {
    $parts = @parse_url($dbUrl);
    if (is_array($parts)) {
        if (!empty($parts['host'])) {
            $db_host = $parts['host'];
        }
        if (!empty($parts['port'])) {
            $db_port = (int)$parts['port'];
        }
        if (isset($parts['user'])) {
            $db_user = urldecode((string)$parts['user']);
        }
        if (isset($parts['pass'])) {
            $db_pass = urldecode((string)$parts['pass']);
        }
        if (!empty($parts['path'])) {
            $db_name = ltrim((string)$parts['path'], '/');
        }
    }
}

// Keep legacy variable names in case any script inspects them
$host = $db_host;
$user = $db_user;
$pass = $db_pass;
$db   = $db_name;

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @mysqli_init();
$useSsl = (getenv('DB_SSL') === '1' || strtolower((string)getenv('DB_SSL')) === 'true');
$sslCa  = trim((string)(getenv('DB_SSL_CA') ?: ''));
$flags  = 0;

if ($conn) {
    if ($sslCa !== '' && file_exists($sslCa)) {
        @$conn->ssl_set(null, null, $sslCa, null, null);
        $flags = MYSQLI_CLIENT_SSL;
    } elseif ($useSsl) {
        @$conn->ssl_set(null, null, null, null, null);
        $flags = MYSQLI_CLIENT_SSL | MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT;
    }
    @$conn->real_connect($db_host, $db_user, $db_pass, $db_name, $db_port, null, $flags);
}

if (!$conn || $conn->connect_error) {
    error_log('Database connection failed: ' . ($conn ? $conn->connect_error : 'mysqli_init failed'));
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
require_once __DIR__ . '/security.php';
