<?php
require_once __DIR__ . '/../config/database.php';
session_start();
require_once __DIR__ . '/../config/oauth.php';

$redirectTo = safe_redirect_target($_GET['redirect'] ?? '', 'index.php');
$cfg = nh_github_oauth_config();

if (!$cfg['configured']) {
    $q = '?oauth_error=gh_not_configured';
    if ($redirectTo !== 'index.php') {
        $q .= '&redirect=' . rawurlencode($redirectTo);
    }
    header('Location: login.php' . $q);
    exit;
}

$state = nh_oauth_create_signed_state($redirectTo);

$authUrl = 'https://github.com/login/oauth/authorize?' . http_build_query([
    'client_id'    => $cfg['client_id'],
    'redirect_uri' => $cfg['redirect_uri'],
    'scope'        => 'read:user user:email',
    'state'        => $state,
]);

header('Location: ' . $authUrl);
exit;
