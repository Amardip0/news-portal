<?php
require_once __DIR__ . '/../config/database.php';
session_start();
require_once __DIR__ . '/../config/google_oauth.php';

$redirectTo = safe_redirect_target($_GET['redirect'] ?? '', 'index.php');
$cfg = nh_google_oauth_config();

if (!$cfg['configured']) {
    $q = '?oauth_error=not_configured';
    if ($redirectTo !== 'index.php') {
        $q .= '&redirect=' . rawurlencode($redirectTo);
    }
    header('Location: login.php' . $q);
    exit;
}

$state = nh_google_create_signed_state($redirectTo);

$authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
    'client_id'     => $cfg['client_id'],
    'redirect_uri'  => $cfg['redirect_uri'],
    'response_type' => 'code',
    'scope'         => 'openid email profile',
    'access_type'   => 'online',
    'prompt'        => 'select_account',
    'state'         => $state,
]);

header('Location: ' . $authUrl);
exit;
