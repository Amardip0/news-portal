<?php
require_once __DIR__ . '/../config/database.php';
session_start();
require_once __DIR__ . '/../config/oauth.php';
require_once __DIR__ . '/../config/mail.php';

ensure_user_auth_columns($conn);

function nh_gh_oauth_fail(string $code, string $redirectTo = 'index.php'): void
{
    $url = 'login.php?oauth_error=' . rawurlencode($code);
    if ($redirectTo !== '' && $redirectTo !== 'index.php') {
        $url .= '&redirect=' . rawurlencode($redirectTo);
    }
    header('Location: ' . $url);
    exit;
}

$cfg = nh_github_oauth_config();
if (!$cfg['configured']) {
    nh_gh_oauth_fail('gh_not_configured');
}

if (!empty($_GET['error'])) {
    nh_gh_oauth_fail('cancelled');
}

$stateRes = nh_oauth_verify_signed_state((string)($_GET['state'] ?? ''));
if (empty($stateRes['valid'])) {
    security_log('github_oauth_invalid_state', ['ip' => get_client_ip()]);
    nh_gh_oauth_fail('state');
}
$redirectTo = $stateRes['redirect'];

$authCode = trim((string)($_GET['code'] ?? ''));
if ($authCode === '') {
    nh_gh_oauth_fail('token', $redirectTo);
}

$tokenRes = nh_oauth_http_request('https://github.com/login/oauth/access_token', [
    'client_id'     => $cfg['client_id'],
    'client_secret' => $cfg['client_secret'],
    'code'          => $authCode,
    'redirect_uri'  => $cfg['redirect_uri'],
]);

if (empty($tokenRes['access_token'])) {
    security_log('github_oauth_token_failed', ['error' => $tokenRes['error'] ?? 'missing_token']);
    nh_gh_oauth_fail('token', $redirectTo);
}

$accessToken = (string)$tokenRes['access_token'];
$profile = nh_oauth_http_request('https://api.github.com/user', null, $accessToken);
$githubId = trim((string)($profile['id'] ?? ''));
$fullName = trim((string)($profile['name'] ?? ($profile['login'] ?? '')));

// Resolve primary verified GitHub email (required even when user email is private)
$emails = nh_oauth_http_request('https://api.github.com/user/emails', null, $accessToken);
$email = '';
$emailVerified = false;
if (is_array($emails) && empty($emails['error'])) {
    foreach ($emails as $entry) {
        if (!is_array($entry) || empty($entry['email'])) {
            continue;
        }
        if (!empty($entry['verified']) && !empty($entry['primary'])) {
            $email = trim((string)$entry['email']);
            $emailVerified = true;
            break;
        }
        if (!empty($entry['verified']) && $email === '') {
            $email = trim((string)$entry['email']);
            $emailVerified = true;
        }
    }
}
if ($email === '' && !empty($profile['email']) && filter_var((string)$profile['email'], FILTER_VALIDATE_EMAIL)) {
    $email = trim((string)$profile['email']);
    $emailVerified = true;
}

if ($githubId === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$emailVerified) {
    nh_gh_oauth_fail('unverified', $redirectTo);
}

$user = nh_oauth_upsert_reader($conn, 'github', $githubId, $email, $fullName);
if (!$user) {
    nh_gh_oauth_fail('account', $redirectTo);
}

nh_complete_reader_login($conn, $user);
header('Location: ' . app_url($redirectTo));
exit;
