<?php
require_once __DIR__ . '/../config/database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'csrf') {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    json_response(['success' => true, 'csrf_token' => csrf_token()]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Method not allowed'], 405);
}

$raw = file_get_contents('php://input');
$data = json_decode((string)$raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$token = (string)($data['csrf_token'] ?? '');
if ($token === '' || empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $token)) {
    json_response(['success' => false, 'error' => 'Security token expired. Refresh the page and try again.'], 403);
}

if (!empty($_SESSION['user_id']) && empty($_SESSION['admin_id']) && empty($_SESSION['author_id'])) {
    json_response(['success' => false, 'error' => 'Please sign out of your reader account before opening staff portals.'], 403);
}

$portal = ($data['portal'] ?? '') === 'admin' ? 'admin' : 'author';
$key = trim((string)($data['key'] ?? ''));
$remember = !isset($data['remember']) || !empty($data['remember']);

$rate = check_login_rate_limit($conn, $portal, 'staff-unlock:' . get_client_ip(), 8);
if ($rate['blocked']) {
    json_response(['success' => false, 'error' => "Too many attempts. Wait {$rate['wait_minutes']} minute(s)."], 429);
}

$expected = $portal === 'admin' ? ADMIN_PORTAL_KEY : AUTHOR_PORTAL_KEY;
if ($key === '' || !hash_equals($expected, $key)) {
    record_login_attempt($conn, $portal, 'staff-unlock:' . get_client_ip());
    security_log('staff_modal_invalid_key', ['portal' => $portal]);
    json_response(['success' => false, 'error' => 'Invalid staff access key.'], 401);
}

clear_login_attempts($conn, $portal, 'staff-unlock:' . get_client_ip());

if ($portal === 'admin') {
    $_SESSION['nh_admin_portal_ok'] = true;
    $_SESSION['nh_admin_portal_at'] = time();
    if ($remember) {
        nh_issue_staff_trust_cookie('admin');
    }
    json_response(['success' => true, 'redirect' => app_url('admin/login.php')]);
}

$_SESSION['nh_author_portal_ok'] = true;
$_SESSION['nh_author_portal_at'] = time();
if ($remember) {
    nh_issue_staff_trust_cookie('author');
}
json_response(['success' => true, 'redirect' => app_url('author/login.php')]);
