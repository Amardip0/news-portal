<?php
/**
 * Shared OAuth 2.0 Helper for Reader Sign-In (Google & GitHub)
 *
 * Strictly manages Reader accounts in `users`. Never grants Admin or Author access.
 */

if (!function_exists('nh_oauth_state_secret')) {
    function nh_oauth_state_secret(): string
    {
        $stateSecret = trim((string)(getenv('OAUTH_STATE_SECRET') ?: ''));
        if ($stateSecret !== '') {
            return $stateSecret;
        }
        $fallbackSeed = (string)(getenv('DB_PASS') ?: 'nh_local_key')
            . '|' . (string)(getenv('GOOGLE_CLIENT_SECRET') ?: '')
            . '|' . (string)(getenv('GITHUB_CLIENT_SECRET') ?: 'nh_oauth_salt');
        return hash('sha256', $fallbackSeed);
    }
}

if (!function_exists('nh_validate_oauth_redirect_uri')) {
    function nh_validate_oauth_redirect_uri(string $uri): string
    {
        $uri = trim($uri);
        if ($uri === '' || !filter_var($uri, FILTER_VALIDATE_URL)) {
            return '';
        }
        $parts = parse_url($uri);
        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        $host = strtolower((string)($parts['host'] ?? ''));
        if ($scheme === 'https') {
            return $uri;
        }
        // Only permit plain HTTP for local WAMP development
        if ($scheme === 'http' && in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return $uri;
        }
        return '';
    }
}

if (!function_exists('nh_google_oauth_config')) {
    function nh_google_oauth_config(): array
    {
        $clientId = trim((string)(getenv('GOOGLE_CLIENT_ID') ?: ''));
        $clientSecret = trim((string)(getenv('GOOGLE_CLIENT_SECRET') ?: ''));
        $redirectUri = trim((string)(getenv('GOOGLE_REDIRECT_URI') ?: ''));
        if ($redirectUri === '' && function_exists('app_full_url')) {
            $redirectUri = app_full_url('user/google-callback.php');
        }
        $redirectUri = nh_validate_oauth_redirect_uri($redirectUri);

        return [
            'configured'    => ($clientId !== '' && $clientSecret !== '' && $redirectUri !== '' && strpos($clientId, 'your-google-client-id') === false),
            'client_id'     => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri'  => $redirectUri,
            'state_secret'  => nh_oauth_state_secret(),
        ];
    }
}

if (!function_exists('nh_github_oauth_config')) {
    function nh_github_oauth_config(): array
    {
        $clientId = trim((string)(getenv('GITHUB_CLIENT_ID') ?: ''));
        $clientSecret = trim((string)(getenv('GITHUB_CLIENT_SECRET') ?: ''));
        $redirectUri = trim((string)(getenv('GITHUB_REDIRECT_URI') ?: ''));
        if ($redirectUri === '' && function_exists('app_full_url')) {
            $redirectUri = app_full_url('user/github-callback.php');
        }
        $redirectUri = nh_validate_oauth_redirect_uri($redirectUri);

        return [
            'configured'    => ($clientId !== '' && $clientSecret !== '' && $redirectUri !== '' && strpos($clientId, 'your-github-client-id') === false),
            'client_id'     => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri'  => $redirectUri,
            'state_secret'  => nh_oauth_state_secret(),
        ];
    }
}

if (!function_exists('nh_base64url_encode')) {
    function nh_base64url_encode(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}

if (!function_exists('nh_base64url_decode')) {
    function nh_base64url_decode(string $b64): string|false
    {
        $padded = strtr($b64, '-_', '+/');
        $rem = strlen($padded) % 4;
        if ($rem > 0) {
            $padded .= str_repeat('=', 4 - $rem);
        }
        return base64_decode($padded, true);
    }
}

if (!function_exists('nh_oauth_create_signed_state')) {
    function nh_oauth_create_signed_state(string $redirectTo): string
    {
        if (!headers_sent() && session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $secret = nh_oauth_state_secret();
        $nonce = bin2hex(random_bytes(16));
        $_SESSION['oauth_nonce'] = $nonce;
        $_SESSION['google_oauth_nonce'] = $nonce;

        $payload = json_encode([
            'n' => $nonce,
            'r' => $redirectTo,
            't' => time(),
        ]);
        $encoded = nh_base64url_encode((string)$payload);
        $sig = hash_hmac('sha256', $encoded, $secret);
        $token = $encoded . '.' . $sig;

        $isHttps = function_exists('nh_is_https_request') ? nh_is_https_request() : false;
        @setcookie('nh_oauth_state', $token, [
            'expires'  => time() + 600,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        return $token;
    }
}

if (!function_exists('nh_oauth_verify_signed_state')) {
    function nh_oauth_verify_signed_state(string $stateParam): array
    {
        if (!headers_sent() && session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $secret = nh_oauth_state_secret();
        $cookieToken = (string)($_COOKIE['nh_oauth_state'] ?? '');
        $sessionNonce = (string)($_SESSION['oauth_nonce'] ?? ($_SESSION['google_oauth_nonce'] ?? ''));
        unset($_SESSION['oauth_nonce'], $_SESSION['google_oauth_nonce'], $_SESSION['google_oauth_redirect']);

        @setcookie('nh_oauth_state', '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => function_exists('nh_is_https_request') ? nh_is_https_request() : false,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        if ($stateParam === '' || strpos($stateParam, '.') === false) {
            return ['valid' => false, 'redirect' => 'index.php'];
        }

        [$encoded, $sig] = explode('.', $stateParam, 2);
        $expectedSig = hash_hmac('sha256', $encoded, $secret);
        if (!hash_equals($expectedSig, $sig)) {
            return ['valid' => false, 'redirect' => 'index.php'];
        }

        $json = nh_base64url_decode($encoded);
        $data = is_string($json) ? json_decode($json, true) : null;
        if (!is_array($data) || empty($data['n']) || empty($data['t'])) {
            return ['valid' => false, 'redirect' => 'index.php'];
        }

        if ((time() - (int)$data['t']) > 600 || (time() - (int)$data['t']) < -60) {
            return ['valid' => false, 'redirect' => 'index.php'];
        }

        $matchesSession = ($sessionNonce !== '' && hash_equals($sessionNonce, (string)$data['n']));
        $matchesCookie = ($cookieToken !== '' && hash_equals($cookieToken, $stateParam));
        if (!$matchesSession && !$matchesCookie) {
            return ['valid' => false, 'redirect' => 'index.php'];
        }

        $redirectTo = function_exists('safe_redirect_target')
            ? safe_redirect_target((string)($data['r'] ?? ''), 'index.php')
            : 'index.php';

        return ['valid' => true, 'redirect' => $redirectTo];
    }
}

if (!function_exists('nh_google_create_signed_state')) {
    function nh_google_create_signed_state(string $redirectTo): string
    {
        return nh_oauth_create_signed_state($redirectTo);
    }
}

if (!function_exists('nh_google_verify_signed_state')) {
    function nh_google_verify_signed_state(string $stateParam): array
    {
        return nh_oauth_verify_signed_state($stateParam);
    }
}

if (!function_exists('nh_oauth_http_request')) {
    function nh_oauth_http_request(string $url, array $postFields = null, ?string $bearerToken = null): array
    {
        if (!function_exists('curl_init')) {
            return ['error' => 'cURL extension is not available'];
        }

        $ch = curl_init($url);
        $headers = [
            'Accept: application/json',
            'User-Agent: NewsHub-India-OAuth/1.0',
        ];
        if ($bearerToken !== null && $bearerToken !== '') {
            $headers[] = 'Authorization: Bearer ' . $bearerToken;
        }

        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => $headers,
        ];

        $caBundle = '';
        foreach ([
            (string)ini_get('curl.cainfo'),
            (string)ini_get('openssl.cafile'),
            '/etc/ssl/certs/ca-certificates.crt',
            '/etc/pki/tls/certs/ca-bundle.crt',
            '/etc/ssl/cert.pem',
        ] as $caPath) {
            $caPath = trim($caPath);
            if ($caPath !== '' && is_file($caPath)) {
                $caBundle = $caPath;
                break;
            }
        }
        if ($caBundle !== '') {
            $opts[CURLOPT_CAINFO] = $caBundle;
        } elseif (defined('CURLSSLOPT_NATIVE_CA')) {
            $opts[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
        }

        if ($postFields !== null) {
            $opts[CURLOPT_POST] = true;
            $opts[CURLOPT_POSTFIELDS] = http_build_query($postFields);
        }

        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            return ['error' => $err ?: 'HTTP request failed'];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return ['error' => 'Invalid JSON response from provider', 'http_code' => $code];
        }

        if ($code >= 400 && empty($decoded['error'])) {
            $decoded['error'] = 'HTTP ' . $code;
        }
        return $decoded;
    }
}

if (!function_exists('nh_google_http_request')) {
    function nh_google_http_request(string $url, array $postFields = null, ?string $bearerToken = null): array
    {
        return nh_oauth_http_request($url, $postFields, $bearerToken);
    }
}

if (!function_exists('nh_oauth_upsert_reader')) {
    /**
     * Finds or creates a verified Reader row in `users` for Google or GitHub OAuth.
     * Preserves any password already chosen by the user (`has_local_password`).
     */
    function nh_oauth_upsert_reader(\mysqli $conn, string $provider, string $providerId, string $email, string $fullName): ?array
    {
        ensure_user_auth_columns($conn);

        $provider = ($provider === 'github') ? 'github' : 'google';
        $idCol = ($provider === 'github') ? 'github_id' : 'google_id';
        $fullName = trim($fullName) !== '' ? trim($fullName) : (strstr($email, '@', true) ?: 'NewsHub Reader');

        $stmt = $conn->prepare("SELECT * FROM users WHERE {$idCol} = ? OR email = ? LIMIT 1");
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('ss', $providerId, $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user) {
            $uid = (int)$user['id'];
            $existingProvider = trim((string)($user['auth_provider'] ?? ''));
            $finalProvider = ($existingProvider !== '' && $existingProvider !== 'local') ? $existingProvider : $provider;
            $upd = $conn->prepare("UPDATE users SET email_verified = 1, {$idCol} = ?, auth_provider = ?, otp_code = NULL, otp_expire = NULL WHERE id = ?");
            if ($upd) {
                $upd->bind_param('ssi', $providerId, $finalProvider, $uid);
                $upd->execute();
                $upd->close();
            }
            $user['email_verified'] = 1;
            $user[$idCol] = $providerId;
            return $user;
        }

        $randomSecretHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
        $ins = $conn->prepare("INSERT INTO users (name, email, password, email_verified, auth_provider, {$idCol}, has_local_password) VALUES (?, ?, ?, 1, ?, ?, 0)");
        if (!$ins) {
            return null;
        }
        $ins->bind_param('sssss', $fullName, $email, $randomSecretHash, $provider, $providerId);
        if (!$ins->execute()) {
            $ins->close();
            return null;
        }
        $newId = (int)$ins->insert_id;
        $ins->close();

        $fetch = $conn->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $fetch->bind_param('i', $newId);
        $fetch->execute();
        $created = $fetch->get_result()->fetch_assoc();
        $fetch->close();

        if ($created && function_exists('send_app_email') && function_exists('nh_build_branded_email_html')) {
            $label = $provider === 'github' ? 'GitHub Sign-In' : 'Google Sign-In';
            $welcomeHtml = nh_build_branded_email_html([
                'badge'     => 'Welcome Reader',
                'headline'  => 'Welcome to NewsHub India!',
                'greeting'  => 'Hello ' . e($fullName) . ',',
                'body_html' => "Your Reader account has been created and verified with {$label}. You can also set a local password anytime from Profile -> Change Password to log in with Email & Password.",
                'cta_label' => 'Start Reading News',
                'cta_url'   => app_full_url('index.php'),
            ]);
            @send_app_email($email, $fullName, 'Welcome to NewsHub India!', $welcomeHtml);
        }

        return $created ?: null;
    }
}

if (!function_exists('nh_render_oauth_buttons')) {
    /**
     * Renders Continue with Google & Continue with GitHub buttons cleanly.
     */
    function nh_render_oauth_buttons(string $redirectTo = 'index.php', string $marginBottom = '10px'): string
    {
        $gCfg = nh_google_oauth_config();
        $ghCfg = nh_github_oauth_config();
        $q = ($redirectTo !== '' && $redirectTo !== 'index.php') ? ('?redirect=' . rawurlencode($redirectTo)) : '';

        $gTitle = empty($gCfg['configured']) ? ' title="Add GOOGLE_CLIENT_ID &amp; GOOGLE_CLIENT_SECRET in .env / Vercel to activate"' : '';
        $ghTitle = empty($ghCfg['configured']) ? ' title="Add GITHUB_CLIENT_ID &amp; GITHUB_CLIENT_SECRET in .env / Vercel to activate"' : '';

        $gIcon = '<svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true" style="flex-shrink:0;">'
            . '<path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>'
            . '<path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>'
            . '<path fill="#FBBC05" d="M10.53 28.59a14.5 14.5 0 0 1 0-9.18l-7.98-6.19a24.0 24.0 0 0 0 0 21.56l7.98-6.19z"/>'
            . '<path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>'
            . '</svg>';

        $ghIcon = '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" style="flex-shrink:0;" fill="#111827">'
            . '<path d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.58.11.79-.25.79-.56 0-.28-.01-1.02-.02-2-3.2.7-3.88-1.54-3.88-1.54-.52-1.33-1.28-1.69-1.28-1.69-1.05-.72.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.77 2.71 1.26 3.37.96.1-.75.4-1.26.73-1.55-2.56-.29-5.25-1.28-5.25-5.69 0-1.26.45-2.29 1.19-3.09-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.18 1.18a11.1 11.1 0 0 1 5.79 0c2.21-1.49 3.18-1.18 3.18-1.18.63 1.59.23 2.76.11 3.05.74.8 1.19 1.83 1.19 3.09 0 4.42-2.7 5.39-5.27 5.68.41.36.78 1.06.78 2.14 0 1.55-.01 2.8-.01 3.18 0 .31.21.68.8.56A11.51 11.51 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5z"/>'
            . '</svg>';

        return '<div class="nh-oauth-stack" style="display:flex;flex-direction:column;gap:9px;margin-bottom:' . htmlspecialchars($marginBottom, ENT_QUOTES, 'UTF-8') . ';">'
            . '<a href="google-login.php' . htmlspecialchars($q, ENT_QUOTES, 'UTF-8') . '"' . $gTitle
            . ' class="nh-btn-secondary" style="background:#ffffff;border-color:#d1d5db;color:#1f2937;">'
            . $gIcon . '<span>Continue with Google</span></a>'
            . '<a href="github-login.php' . htmlspecialchars($q, ENT_QUOTES, 'UTF-8') . '"' . $ghTitle
            . ' class="nh-btn-secondary" style="background:#ffffff;border-color:#d1d5db;color:#1f2937;">'
            . $ghIcon . '<span>Continue with GitHub</span></a>'
            . '</div>';
    }
}

if (!function_exists('nh_render_google_auth_button')) {
    function nh_render_google_auth_button(string $redirectTo = 'index.php', string $marginBottom = '10px'): string
    {
        return nh_render_oauth_buttons($redirectTo, $marginBottom);
    }
}
