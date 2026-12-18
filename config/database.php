<?php
/**
 * Central Database Configuration (Local WAMP + TiDB Cloud Serverless + Vercel / Render / Docker)
 *
 * Reads credentials from environment variables (`MYSQL_URL` / `DATABASE_URL` or
 * `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, `DB_NAME`, `DB_SSL`, `DB_SSL_CA`),
 * optionally loading a local gitignored `.env` file for development.
 */

if (!function_exists('nh_load_local_env')) {
    function nh_load_local_env($envPath)
    {
        static $loaded = false;
        if ($loaded || !is_file($envPath) || !is_readable($envPath)) {
            return;
        }
        $loaded = true;
        $lines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return;
        }
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                continue;
            }
            [$k, $v] = explode('=', $line, 2);
            $k = trim($k);
            $v = trim($v);
            if ($k === '' || (getenv($k) !== false && getenv($k) !== '')) {
                continue;
            }
            if ((str_starts_with($v, '"') && str_ends_with($v, '"')) || (str_starts_with($v, "'") && str_ends_with($v, "'"))) {
                $v = substr($v, 1, -1);
            }
            @putenv("{$k}={$v}");
            $_ENV[$k] = $v;
        }
    }
}

nh_load_local_env(dirname(__DIR__) . '/.env');

$db_host = getenv('DB_HOST') ?: 'localhost';
$db_port = (int)(getenv('DB_PORT') ?: 3306);
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$db_name = getenv('DB_NAME') ?: 'newsnest_hub';

$sslEnvVal = strtolower(trim((string)(getenv('DB_SSL') ?: '')));
$useSsl    = in_array($sslEnvVal, ['1', 'true', 'yes', 'required'], true);
$sslCa     = trim((string)(getenv('DB_SSL_CA') ?: ''));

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
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $qParams);
            $qSsl = strtolower((string)($qParams['ssl'] ?? ($qParams['ssl-mode'] ?? ($qParams['sslmode'] ?? ''))));
            if (in_array($qSsl, ['1', 'true', 'required', 'verify_ca', 'verify_identity'], true)) {
                $useSsl = true;
            }
        }
    }
}

// TiDB Cloud Serverless (port 4000 / tidbcloud.com) always enforces TLS
if (!$useSsl && (stripos($db_host, 'tidbcloud.com') !== false || $db_port === 4000)) {
    $useSsl = true;
}

// Keep legacy variable names in case any script inspects them
$host = $db_host;
$user = $db_user;
$pass = $db_pass;
$db   = $db_name;

mysqli_report(MYSQLI_REPORT_OFF);

if (!function_exists('nh_open_mysqli_connection')) {
    /**
     * Open a MySQLi connection using the resolved host/port/SSL parameters.
     */
    function nh_open_mysqli_connection(array $cfg): ?mysqli
    {
        $link = @mysqli_init();
        if (!$link) {
            return null;
        }
        $flags = 0;
        @$link->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);

        if (!empty($cfg['use_ssl'])) {
            $sslCa = (string)($cfg['ssl_ca'] ?? '');
            if ($sslCa === '') {
                foreach ([
                    __DIR__ . '/tidb-ca.pem',             // Bundled ISRG Root X1 for TiDB Cloud (Windows/Vercel/Render)
                    '/etc/ssl/certs/ca-certificates.crt', // Debian / Ubuntu / Render / Docker
                    '/etc/pki/tls/certs/ca-bundle.crt',   // Amazon Linux / Vercel PHP / RHEL
                    '/etc/ssl/cert.pem',                  // Alpine / macOS
                ] as $sysCa) {
                    if (is_file($sysCa)) {
                        $sslCa = $sysCa;
                        break;
                    }
                }
            }

            if ($sslCa !== '' && is_file($sslCa)) {
                @$link->ssl_set(null, null, $sslCa, null, null);
                $flags = MYSQLI_CLIENT_SSL;
            } else {
                @$link->ssl_set(null, null, null, null, null);
                $flags = MYSQLI_CLIENT_SSL | MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT;
            }
        }

        @$link->real_connect(
            $cfg['host'],
            $cfg['user'],
            $cfg['pass'],
            $cfg['name'],
            (int)$cfg['port'],
            null,
            $flags
        );
        if (!$link->connect_error) {
            @$link->set_charset('utf8mb4');
        }
        return $link;
    }
}

$nhDbConnConfig = [
    'host'    => $db_host,
    'user'    => $db_user,
    'pass'    => $db_pass,
    'name'    => $db_name,
    'port'    => $db_port,
    'use_ssl' => $useSsl,
    'ssl_ca'  => $sslCa,
];

$conn = nh_open_mysqli_connection($nhDbConnConfig);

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
require_once __DIR__ . '/../includes/seo-meta.php';
require_once __DIR__ . '/session.php';
nh_register_db_session_handler($conn, $nhDbConnConfig);
require_once __DIR__ . '/security.php';
