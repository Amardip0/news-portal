<?php
require_once __DIR__ . '/../config/database.php';
session_start();
require_once __DIR__ . '/../config/oauth.php';
require_once __DIR__ . '/../config/mail.php';

ensure_user_auth_columns($conn);

function nh_oauth_fail(string $code, string $redirectTo = 'index.php'): void
{
    $url = 'login.php?oauth_error=' . rawurlencode($code);
    if ($redirectTo !== '' && $redirectTo !== 'index.php') {
        $url .= '&redirect=' . rawurlencode($redirectTo);
    }
    header('Location: ' . $url);
    exit;
}

$cfg = nh_google_oauth_config();
if (!$cfg['configured']) {
    nh_oauth_fail('not_configured');
}

if (!empty($_GET['error'])) {
    nh_oauth_fail('cancelled');
}

$stateRes = nh_oauth_verify_signed_state((string)($_GET['state'] ?? ''));
if (empty($stateRes['valid'])) {
    security_log('google_oauth_invalid_state', ['ip' => get_client_ip()]);
    nh_oauth_fail('state');
}
$redirectTo = $stateRes['redirect'];

$authCode = trim((string)($_GET['code'] ?? ''));
if ($authCode === '') {
    nh_oauth_fail('token', $redirectTo);
}

$tokenRes = nh_oauth_http_request('https://oauth2.googleapis.com/token', [
    'code'          => $authCode,
    'client_id'     => $cfg['client_id'],
    'client_secret' => $cfg['client_secret'],
    'redirect_uri'  => $cfg['redirect_uri'],
    'grant_type'    => 'authorization_code',
]);

if (empty($tokenRes['access_token'])) {
    security_log('google_oauth_token_failed', ['error' => $tokenRes['error'] ?? 'missing_token']);
    nh_oauth_fail('token', $redirectTo);
}

$profile = nh_oauth_http_request(
    'https://www.googleapis.com/oauth2/v3/userinfo',
    null,
    (string)$tokenRes['access_token']
);

$googleId = trim((string)($profile['sub'] ?? ''));
$email = trim((string)($profile['email'] ?? ''));
$emailVerified = !empty($profile['email_verified']);
$fullName = trim((string)($profile['name'] ?? ''));

if ($googleId === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$emailVerified) {
    nh_oauth_fail('unverified', $redirectTo);
}

$user = nh_oauth_upsert_reader($conn, 'google', $googleId, $email, $fullName);
if (!$user) {
    nh_oauth_fail('account', $redirectTo);
}

nh_complete_reader_login($conn, $user);
header('Location: ' . app_url($redirectTo));
exit;
