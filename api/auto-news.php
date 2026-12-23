<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auto-news.php';

if (PHP_SAPI === 'cli') {
    $limit = 12;
    $sendEmail = true;
    $force = false;
    foreach ($argv ?? [] as $arg) {
        if (strpos($arg, '--limit=') === 0) {
            $limit = (int)substr($arg, 8);
        } elseif ($arg === '--no-email') {
            $sendEmail = false;
        } elseif ($arg === '--force') {
            $force = true;
        }
    }
    $res = nh_run_auto_news_sync($conn, [
        'trigger'    => 'cli',
        'limit'      => $limit,
        'send_email' => $sendEmail,
        'force'      => $force,
    ]);
    echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(!empty($res['success']) ? 0 : 1);
}

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

// Admin on-demand sync via POST + CSRF
if ($method === 'POST') {
    session_start();
    $adminRow = require_admin_auth($conn, '../admin/login.php', true);

    $raw = file_get_contents('php://input');
    $jsonData = $raw ? json_decode($raw, true) : [];
    if (!is_array($jsonData)) {
        $jsonData = [];
    }

    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ($jsonData['csrf_token'] ?? ''));
    if (!verify_csrf($token)) {
        json_response(['success' => false, 'message' => 'Invalid CSRF security token.'], 403);
    }

    $limit = (int)($_POST['limit'] ?? ($jsonData['limit'] ?? 12));
    $sendEmail = isset($jsonData['send_email'])
        ? (bool)$jsonData['send_email']
        : (isset($_POST['send_email']) ? (bool)$_POST['send_email'] : true);

    $result = nh_run_auto_news_sync($conn, [
        'trigger'    => 'admin_manual',
        'limit'      => max(10, min(25, $limit)),
        'send_email' => $sendEmail,
        'force'      => true,
    ]);

    json_response($result, !empty($result['success']) ? 200 : 500);
}

// Scheduled Vercel execution (GET) protected by CRON_SECRET Bearer token
$cronSecret = trim((string)(getenv('CRON_SECRET') ?: ''));
$authHeader = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
if ($authHeader === '' && function_exists('getallheaders')) {
    foreach (getallheaders() as $hKey => $hVal) {
        if (strcasecmp((string)$hKey, 'Authorization') === 0) {
            $authHeader = (string)$hVal;
            break;
        }
    }
}

if ($cronSecret === '' || strlen($cronSecret) < 16 || !hash_equals('Bearer ' . $cronSecret, trim($authHeader))) {
    security_log('auto_news_unauthorized_access', ['ip' => get_client_ip()]);
    json_response(['success' => false, 'message' => 'Unauthorized'], 401);
}

$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 12;
$sendEmail = isset($_GET['send_email']) ? ($_GET['send_email'] !== '0') : true;

$result = nh_run_auto_news_sync($conn, [
    'trigger'    => 'vercel_schedule',
    'limit'      => max(10, min(25, $limit)),
    'send_email' => $sendEmail,
    'force'      => false,
]);

json_response($result, !empty($result['success']) ? 200 : 500);
