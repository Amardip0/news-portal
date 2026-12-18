<?php
/**
 * Centralized Server & Application Security Layer
 *
 * - HTTP Security Headers (XSS/Clickjacking/MIME-sniffing/Cache/Robots)
 * - Admin Portal Stealth Access Gate + Cross-Role Session Isolation
 * - DB-Backed Brute-Force Login Rate Limiting (`login_attempts`)
 * - Structured Security Event Logging (`logs/security.log`)
 */

if (!function_exists('ensure_portal_settings_table')) {
    function ensure_portal_settings_table($conn)
    {
        static $checked = false;
        if ($checked || !($conn instanceof mysqli)) {
            return;
        }
        $checked = true;
        $conn->query("
            CREATE TABLE IF NOT EXISTS `portal_settings` (
                `setting_key` VARCHAR(64) NOT NULL PRIMARY KEY,
                `setting_value` VARCHAR(255) NOT NULL,
                `updated_by` INT NULL,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
}

if (!function_exists('nh_fetch_portal_keys')) {
    function nh_fetch_portal_keys($conn)
    {
        $defaults = [
            'admin_portal_key'  => 'nh-adm-2026',
            'author_portal_key' => 'nh-auth-2026',
        ];
        if (!($conn instanceof mysqli)) {
            return $defaults;
        }
        ensure_portal_settings_table($conn);
        $res = @$conn->query("SELECT setting_key, setting_value FROM portal_settings WHERE setting_key IN ('admin_portal_key','author_portal_key')");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $val = trim((string)($row['setting_value'] ?? ''));
                if ($val !== '') {
                    $defaults[$row['setting_key']] = $val;
                }
            }
        }
        return $defaults;
    }
}

if (!function_exists('nh_save_portal_keys')) {
    function nh_save_portal_keys($conn, $adminKey, $authorKey, $adminId = null)
    {
        if (!($conn instanceof mysqli)) {
            return false;
        }
        ensure_portal_settings_table($conn);
        $stmt = $conn->prepare("
            INSERT INTO portal_settings (setting_key, setting_value, updated_by)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)
        ");
        if (!$stmt) {
            return false;
        }
        $k1 = 'admin_portal_key';
        $k2 = 'author_portal_key';
        $stmt->bind_param('ssi', $k1, $adminKey, $adminId);
        $ok1 = $stmt->execute();
        $stmt->bind_param('ssi', $k2, $authorKey, $adminId);
        $ok2 = $stmt->execute();
        $stmt->close();
        return $ok1 && $ok2;
    }
}

$nhLoadedPortalKeys = (isset($conn) && $conn instanceof mysqli) ? nh_fetch_portal_keys($conn) : [];

if (!defined('ADMIN_PORTAL_KEY')) {
    define('ADMIN_PORTAL_KEY', getenv('ADMIN_PORTAL_KEY') ?: ($nhLoadedPortalKeys['admin_portal_key'] ?? 'nh-adm-2026'));
}

if (!defined('AUTHOR_PORTAL_KEY')) {
    define('AUTHOR_PORTAL_KEY', getenv('AUTHOR_PORTAL_KEY') ?: ($nhLoadedPortalKeys['author_portal_key'] ?? 'nh-auth-2026'));
}

if (!defined('ADMIN_PORTAL_STEALTH_ENABLED')) {
    // When true, direct /admin/login.php requests without ?portal=<ADMIN_PORTAL_KEY> return 404.
    define('ADMIN_PORTAL_STEALTH_ENABLED', true);
}

if (!defined('AUTHOR_PORTAL_STEALTH_ENABLED')) {
    // When true, direct /author/login.php requests without ?portal=<AUTHOR_PORTAL_KEY> return 404.
    define('AUTHOR_PORTAL_STEALTH_ENABLED', true);
}

if (!defined('GUEST_MAX_FREE_ARTICLES')) {
    define('GUEST_MAX_FREE_ARTICLES', 15);
}

if (!defined('GUEST_FEED_PREVIEW_LIMIT')) {
    define('GUEST_FEED_PREVIEW_LIMIT', 5);
}

if (!defined('GUEST_LIMIT_WINDOW_SECONDS')) {
    define('GUEST_LIMIT_WINDOW_SECONDS', 86400);
}

if (!defined('ADMIN_ALLOWED_IPS')) {
    // Comma-separated IP allowlist via env (empty = allow all IPs that pass portal key & auth)
    define('ADMIN_ALLOWED_IPS', getenv('ADMIN_ALLOWED_IPS') ?: '');
}

if (!function_exists('get_client_ip')) {
    function get_client_ip()
    {
        $ip = trim((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));
        return $ip !== '' ? $ip : '0.0.0.0';
    }
}

if (!function_exists('security_log')) {
    function security_log($event, $context = [])
    {
        if (PHP_SAPI === 'cli' && empty($_SERVER['REQUEST_METHOD'])) {
            return;
        }
        $logDir = dirname(__DIR__) . '/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $payload = [
            'ts'    => date('Y-m-d H:i:s'),
            'ip'    => get_client_ip(),
            'event' => (string)$event,
            'uri'   => (string)($_SERVER['REQUEST_URI'] ?? ''),
            'ctx'   => $context,
        ];
        @file_put_contents(
            $logDir . '/security.log',
            json_encode($payload, JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }
}

if (!function_exists('send_security_headers')) {
    function send_security_headers()
    {
        $appEnv = strtolower(trim((string)(getenv('APP_ENV') ?: (getenv('VERCEL') || getenv('RENDER') ? 'production' : 'production'))));
        $isDebug = in_array($appEnv, ['local', 'development'], true) && ((string)(getenv('APP_DEBUG') ?: '0') === '1');
        if (!$isDebug && PHP_SAPI !== 'cli') {
            @ini_set('display_errors', '0');
            @ini_set('display_startup_errors', '0');
            @ini_set('log_errors', '1');
            @error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
        }

        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        header_remove('X-Powered-By');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        header('Cross-Origin-Opener-Policy: same-origin');
        if (function_exists('nh_is_https_request') && nh_is_https_request()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }

        $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
        $isSensitive = (
            strpos($script, '/admin/') !== false ||
            strpos($script, '/author/') !== false ||
            strpos($script, '/user/') !== false ||
            strpos($script, '/api/') !== false ||
            strpos($script, '/database/') !== false ||
            basename($script) === 'guest-feed.php' ||
            basename($script) === 'article.php' ||
            basename($script) === 'reading-limit.php'
        );

        if ($isSensitive) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
        }
        if (strpos($script, '/admin/') !== false || strpos($script, '/api/') !== false || strpos($script, '/database/') !== false) {
            header('X-Robots-Tag: noindex, nofollow, noarchive');
        }
    }
}

if (!function_exists('ensure_login_attempts_table')) {
    function ensure_login_attempts_table($conn)
    {
        static $checked = false;
        if ($checked || !($conn instanceof mysqli)) {
            return;
        }
        $checked = true;
        @$conn->query("
            CREATE TABLE IF NOT EXISTS `login_attempts` (
                `id` int NOT NULL AUTO_INCREMENT,
                `portal` enum('user','author','admin') NOT NULL DEFAULT 'user',
                `identifier` varchar(191) NOT NULL,
                `ip_address` varchar(45) NOT NULL,
                `attempted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_portal_ip_time` (`portal`, `ip_address`, `attempted_at`),
                KEY `idx_portal_ident_time` (`portal`, `identifier`, `attempted_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
}

if (!function_exists('check_login_rate_limit')) {
    /**
     * Enforce sliding-window login brute-force lockout (5 attempts / 15 min per identifier, 12 / 15 min per IP).
     *
     * @return array ['blocked' => bool, 'wait_minutes' => int]
     */
    function check_login_rate_limit($conn, $portal, $identifier, $maxAttempts = 5)
    {
        ensure_login_attempts_table($conn);
        $ip = get_client_ip();
        $ident = strtolower(trim((string)$identifier));
        $portal = in_array($portal, ['user', 'author', 'admin'], true) ? $portal : 'user';
        $maxAttempts = max(3, min(10, (int)$maxAttempts));

        // Prune stale attempts older than 24h opportunistically
        @$conn->query("DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)");

        $stmt = $conn->prepare("
            SELECT
                COUNT(CASE WHEN identifier = ? THEN 1 END) AS ident_hits,
                COUNT(*) AS ip_hits,
                TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(MAX(attempted_at), INTERVAL 15 MINUTE)) AS retry_sec
            FROM login_attempts
            WHERE portal = ?
              AND ip_address = ?
              AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)
        ");
        if (!$stmt) {
            return ['blocked' => false, 'wait_minutes' => 0];
        }
        $stmt->bind_param('sss', $ident, $portal, $ip);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $identHits = (int)($row['ident_hits'] ?? 0);
        $ipHits    = (int)($row['ip_hits'] ?? 0);
        $retrySec  = max(60, (int)($row['retry_sec'] ?? 900));

        if (($ident !== '' && $identHits >= $maxAttempts) || $ipHits >= max(12, $maxAttempts * 2)) {
            security_log('login_rate_limited', ['portal' => $portal, 'identifier' => $ident, 'hits' => max($identHits, $ipHits)]);
            return ['blocked' => true, 'wait_minutes' => (int)ceil($retrySec / 60)];
        }

        return ['blocked' => false, 'wait_minutes' => 0];
    }
}

if (!function_exists('record_login_attempt')) {
    function record_login_attempt($conn, $portal, $identifier)
    {
        ensure_login_attempts_table($conn);
        $ip = get_client_ip();
        $ident = substr(strtolower(trim((string)$identifier)), 0, 191);
        $portal = in_array($portal, ['user', 'author', 'admin'], true) ? $portal : 'user';

        $stmt = $conn->prepare("INSERT INTO login_attempts (portal, identifier, ip_address, attempted_at) VALUES (?, ?, ?, NOW())");
        if ($stmt) {
            $stmt->bind_param('sss', $portal, $ident, $ip);
            $stmt->execute();
            $stmt->close();
        }
        security_log('login_failed', ['portal' => $portal, 'identifier' => $ident]);
    }
}

if (!function_exists('clear_login_attempts')) {
    function clear_login_attempts($conn, $portal, $identifier)
    {
        ensure_login_attempts_table($conn);
        $ip = get_client_ip();
        $ident = strtolower(trim((string)$identifier));
        $portal = in_array($portal, ['user', 'author', 'admin'], true) ? $portal : 'user';

        $stmt = $conn->prepare("DELETE FROM login_attempts WHERE portal = ? AND ip_address = ? AND (identifier = ? OR ? = '')");
        if ($stmt) {
            $stmt->bind_param('ssss', $portal, $ip, $ident, $ident);
            $stmt->execute();
            $stmt->close();
        }
    }
}

if (!function_exists('nh_staff_cookie_secret')) {
    function nh_staff_cookie_secret()
    {
        return hash('sha256', 'nh-staff-device-secret-2026|' . ADMIN_PORTAL_KEY . '|' . AUTHOR_PORTAL_KEY);
    }
}

if (!function_exists('nh_issue_staff_trust_cookie')) {
    function nh_issue_staff_trust_cookie($portal)
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }
        $portal = $portal === 'admin' ? 'admin' : 'author';
        $cookieName = $portal === 'admin' ? 'nh_staff_admin' : 'nh_staff_author';
        $exp = time() + (30 * 86400);
        $uaTag = substr(hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? 'cli')), 0, 16);
        $payload = $portal . '|' . $exp . '|' . $uaTag;
        $sig = hash_hmac('sha256', $payload, nh_staff_cookie_secret());
        $val = $payload . '|' . $sig;
        setcookie($cookieName, $val, [
            'expires'  => $exp,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[$cookieName] = $val;
    }
}

if (!function_exists('nh_has_staff_trust_cookie')) {
    function nh_has_staff_trust_cookie($portal)
    {
        $portal = $portal === 'admin' ? 'admin' : 'author';
        $cookieName = $portal === 'admin' ? 'nh_staff_admin' : 'nh_staff_author';
        $raw = isset($_COOKIE[$cookieName]) ? (string)$_COOKIE[$cookieName] : '';
        if ($raw === '' || substr_count($raw, '|') !== 3) {
            return false;
        }
        [$p, $expStr, $uaTag, $sig] = explode('|', $raw, 4);
        $curUaTag = substr(hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? 'cli')), 0, 16);
        if ($p !== $portal || !ctype_digit($expStr) || (int)$expStr < time() || !hash_equals($curUaTag, $uaTag)) {
            return false;
        }
        $expected = hash_hmac('sha256', $p . '|' . $expStr . '|' . $uaTag, nh_staff_cookie_secret());
        return hash_equals($expected, $sig);
    }
}

if (!function_exists('render_stealth_404')) {
    function render_stealth_404()
    {
        http_response_code(404);
        header('X-Robots-Tag: noindex, nofollow');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>404 Not Found</title>'
            . '<style>body{font-family:system-ui,-apple-system,sans-serif;background:#f8fafc;color:#1e293b;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;}'
            . '.box{text-align:center;padding:40px 28px;max-width:440px;}'
            . 'h1{font-size:3rem;margin:0 0 8px;color:#134E5E;}p{color:#64748b;margin:0 0 22px;}'
            . 'a{display:inline-block;padding:10px 20px;background:#134E5E;color:#fff;text-decoration:none;border-radius:8px;font-weight:600;}</style>'
            . '</head><body><div class="box"><h1>404</h1><p>The page you are looking for could not be found.</p>'
            . '<a href="' . e(app_url('index.php')) . '">Return Home</a></div></body></html>';
        exit;
    }
}

if (!function_exists('enforce_admin_portal_access')) {
    /**
     * Multi-layer Admin Portal Guard:
     * 1) Optional IP allowlist
     * 2) Block logged-in readers or authors from accessing the Admin Login / Admin Console
     * 3) Stealth 404 gate unless unlocked with secret ?portal=<ADMIN_PORTAL_KEY> or already admin-authenticated
     */
    function enforce_admin_portal_access($isLoginPage = false, $isJson = false)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Optional IP allowlist check
        $allowedCsv = trim((string)ADMIN_ALLOWED_IPS);
        if ($allowedCsv !== '') {
            $allowed = array_filter(array_map('trim', explode(',', $allowedCsv)));
            if (!empty($allowed) && !in_array(get_client_ip(), $allowed, true)) {
                security_log('admin_ip_blocked', ['ip' => get_client_ip()]);
                if ($isJson) {
                    json_response(['success' => false, 'error' => 'Not found'], 404);
                }
                render_stealth_404();
            }
        }

        $hasAdminSession = !empty($_SESSION['admin']) && !empty($_SESSION['admin_id']);
        $hasReaderSession = !empty($_SESSION['user_id']);

        // Never allow an active reader session (without admin session) to open Admin Login or Admin Console
        if ($hasReaderSession && !$hasAdminSession) {
            security_log('admin_blocked_non_admin_session', [
                'user_id'   => $_SESSION['user_id'] ?? null,
                'author_id' => $_SESSION['author_id'] ?? null,
            ]);
            if ($isJson) {
                json_response(['success' => false, 'error' => 'Access denied'], 403);
            }
            render_stealth_404();
        }

        if (!ADMIN_PORTAL_STEALTH_ENABLED || $hasAdminSession) {
            return;
        }

        // Handle secret portal unlock key cleanly on admin/login.php
        if ($isLoginPage && isset($_GET['portal']) && is_string($_GET['portal'])) {
            if (hash_equals(ADMIN_PORTAL_KEY, trim($_GET['portal']))) {
                $_SESSION['nh_admin_portal_ok'] = true;
                $_SESSION['nh_admin_portal_at'] = time();
                nh_issue_staff_trust_cookie('admin');
                // Redirect once to strip secret token from URL/Referer history
                header('Location: login.php');
                exit;
            }
            security_log('admin_invalid_portal_key');
            render_stealth_404();
        }

        $unlocked = (
            !empty($_SESSION['nh_admin_portal_ok'])
            && ((time() - (int)($_SESSION['nh_admin_portal_at'] ?? 0)) <= 3600)
        ) || nh_has_staff_trust_cookie('admin');

        if (!$unlocked) {
            security_log('admin_stealth_blocked');
            if ($isJson) {
                json_response(['success' => false, 'error' => 'Unauthorized'], 401);
            }
            render_stealth_404();
        }
    }
}

if (!function_exists('enforce_author_portal_access')) {
    /**
     * Multi-layer Author Portal Guard (mirrors Admin Portal stealth):
     * 1) Block logged-in regular readers from accessing Author Login / Author Studio
     * 2) Stealth 404 gate unless unlocked with secret ?portal=<AUTHOR_PORTAL_KEY> or already author-authenticated
     */
    function enforce_author_portal_access($isLoginPage = false, $isJson = false)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $hasAuthorSession = !empty($_SESSION['author_id']) && ($_SESSION['author_role'] ?? '') === 'author';
        $hasAdminSession  = !empty($_SESSION['admin']) && !empty($_SESSION['admin_id']);
        $hasReaderOnlySession = !empty($_SESSION['user_id']) && !$hasAuthorSession && !$hasAdminSession;

        if ($hasReaderOnlySession) {
            security_log('author_blocked_reader_session', ['user_id' => $_SESSION['user_id'] ?? null]);
            if ($isJson) {
                json_response(['success' => false, 'error' => 'Access denied'], 403);
            }
            render_stealth_404();
        }

        if (!AUTHOR_PORTAL_STEALTH_ENABLED || $hasAuthorSession || $hasAdminSession) {
            return;
        }

        if ($isLoginPage && isset($_GET['portal']) && is_string($_GET['portal'])) {
            if (hash_equals(AUTHOR_PORTAL_KEY, trim($_GET['portal']))) {
                $_SESSION['nh_author_portal_ok'] = true;
                $_SESSION['nh_author_portal_at'] = time();
                nh_issue_staff_trust_cookie('author');
                header('Location: login.php');
                exit;
            }
            security_log('author_invalid_portal_key');
            render_stealth_404();
        }

        $unlocked = (
            !empty($_SESSION['nh_author_portal_ok'])
            && ((time() - (int)($_SESSION['nh_author_portal_at'] ?? 0)) <= 3600)
        ) || nh_has_staff_trust_cookie('author');

        if (!$unlocked) {
            security_log('author_stealth_blocked');
            if ($isJson) {
                json_response(['success' => false, 'error' => 'Unauthorized'], 401);
            }
            render_stealth_404();
        }
    }
}

if (!function_exists('ensure_guest_tracker_table')) {
    function ensure_guest_tracker_table($conn)
    {
        static $checked = false;
        if ($checked || !($conn instanceof mysqli)) {
            return;
        }
        $checked = true;
        $conn->query("
            CREATE TABLE IF NOT EXISTS `guest_reading_tracker` (
                `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `tracker_key` VARCHAR(64) NOT NULL,
                `ip_address` VARCHAR(45) NOT NULL,
                `feed_seed` INT NOT NULL DEFAULT 1,
                `article_ids` TEXT NULL,
                `view_count` INT NOT NULL DEFAULT 0,
                `window_start` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY `uniq_tracker_key` (`tracker_key`),
                KEY `idx_ip_window` (`ip_address`, `window_start`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
}

if (!function_exists('nh_guest_resolve_cookie_token')) {
    function nh_guest_resolve_cookie_token()
    {
        $secret = 'nh-guest-hmac-2026-in-' . ADMIN_PORTAL_KEY;
        $raw = isset($_COOKIE['nh_guest_tid']) ? (string)$_COOKIE['nh_guest_tid'] : '';
        if ($raw !== '' && strpos($raw, '.') !== false) {
            [$tok, $sig] = explode('.', $raw, 2);
            if (preg_match('/^[a-f0-9]{32}$/', $tok) && hash_equals(hash_hmac('sha256', $tok, $secret), $sig)) {
                return $tok;
            }
        }
        try {
            $tok = bin2hex(random_bytes(16));
        } catch (Throwable $e) {
            $tok = md5(uniqid('nhg', true) . microtime(true));
        }
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            $val = $tok . '.' . hash_hmac('sha256', $tok, $secret);
            setcookie('nh_guest_tid', $val, [
                'expires'  => time() + 2592000,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            $_COOKIE['nh_guest_tid'] = $val;
        }
        return $tok;
    }
}

if (!function_exists('nh_guest_get_state')) {
    /**
     * Persistent anti-refresh / anti-incognito / anti-cookie-wipe guest state.
     * Merges active 24h records matching EITHER the signed HttpOnly cookie OR client IP.
     */
    function nh_guest_get_state($conn)
    {
        $max = GUEST_MAX_FREE_ARTICLES;
        $defaultSeed = abs(crc32(get_client_ip() . '|' . date('Y-m-d'))) % 900000 + 1000;

        if (!($conn instanceof mysqli)) {
            $sessIds = array_values(array_unique(array_map('intval', $_SESSION['guest_viewed_articles'] ?? [])));
            $cnt = count($sessIds);
            return [
                'tracker_key'   => 'session',
                'feed_seed'     => $defaultSeed,
                'article_ids'   => $sessIds,
                'count'         => $cnt,
                'remaining'     => max(0, $max - $cnt),
                'max'           => $max,
                'limit_reached' => ($cnt >= $max),
            ];
        }

        ensure_guest_tracker_table($conn);

        $ip = get_client_ip();
        $cookieTok = nh_guest_resolve_cookie_token();
        $trackerKey = hash('sha256', 'cookie:' . $cookieTok);
        $cutoff = date('Y-m-d H:i:s', time() - GUEST_LIMIT_WINDOW_SECONDS);

        // Clean stale expired records opportunistically
        if (random_int(1, 20) === 1) {
            if ($cleanStmt = $conn->prepare("DELETE FROM guest_reading_tracker WHERE window_start < ?")) {
                $cleanStmt->bind_param('s', $cutoff);
                $cleanStmt->execute();
                $cleanStmt->close();
            }
        }

        // Load all active rows in the current 24h window matching either this cookie OR this IP
        $mergedIds = [];
        $chosenSeed = null;
        $hasCookieRow = false;

        if ($stmt = $conn->prepare("SELECT tracker_key, feed_seed, article_ids FROM guest_reading_tracker WHERE (tracker_key = ? OR ip_address = ?) AND window_start >= ? ORDER BY id ASC")) {
            $stmt->bind_param('sss', $trackerKey, $ip, $cutoff);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                if ($row['tracker_key'] === $trackerKey) {
                    $hasCookieRow = true;
                }
                if ($chosenSeed === null && (int)$row['feed_seed'] > 0) {
                    $chosenSeed = (int)$row['feed_seed'];
                }
                $decoded = json_decode((string)$row['article_ids'], true);
                if (is_array($decoded)) {
                    foreach ($decoded as $aid) {
                        $aidInt = (int)$aid;
                        if ($aidInt > 0 && !in_array($aidInt, $mergedIds, true)) {
                            $mergedIds[] = $aidInt;
                        }
                    }
                }
            }
            $stmt->close();
        }

        if ($chosenSeed === null) {
            $chosenSeed = random_int(1000, 999999);
        }

        // Also preserve any IDs already recorded in current PHP session
        if (!empty($_SESSION['guest_viewed_articles']) && is_array($_SESSION['guest_viewed_articles'])) {
            foreach ($_SESSION['guest_viewed_articles'] as $aid) {
                $aidInt = (int)$aid;
                if ($aidInt > 0 && !in_array($aidInt, $mergedIds, true)) {
                    $mergedIds[] = $aidInt;
                }
            }
        }

        if (count($mergedIds) > $max) {
            $mergedIds = array_slice($mergedIds, 0, $max);
        }

        $cnt = count($mergedIds);
        $idsJson = json_encode($mergedIds);

        if (!$hasCookieRow) {
            if ($ins = $conn->prepare("INSERT INTO guest_reading_tracker (tracker_key, ip_address, feed_seed, article_ids, view_count, window_start) VALUES (?, ?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE ip_address = VALUES(ip_address), feed_seed = VALUES(feed_seed), article_ids = VALUES(article_ids), view_count = VALUES(view_count)")) {
                $ins->bind_param('ssisi', $trackerKey, $ip, $chosenSeed, $idsJson, $cnt);
                $ins->execute();
                $ins->close();
            }
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['guest_viewed_articles'] = $mergedIds;
            $_SESSION['guest_view_count'] = $cnt;
            $_SESSION['guest_feed_seed'] = $chosenSeed;
        }

        return [
            'tracker_key'   => $trackerKey,
            'feed_seed'     => $chosenSeed,
            'article_ids'   => $mergedIds,
            'count'         => $cnt,
            'remaining'     => max(0, $max - $cnt),
            'max'           => $max,
            'limit_reached' => ($cnt >= $max),
        ];
    }
}

if (!function_exists('nh_guest_check_and_record_view')) {
    /**
     * Checks whether a guest can read $newsId under the 15-article cap and persists new reads in DB.
     */
    function nh_guest_check_and_record_view($conn, $newsId)
    {
        $newsId = (int)$newsId;
        $state = nh_guest_get_state($conn);

        if (in_array($newsId, $state['article_ids'], true)) {
            return ['allowed' => true, 'state' => $state];
        }

        if ($state['count'] >= $state['max']) {
            security_log('guest_limit_blocked', ['news_id' => $newsId, 'count' => $state['count']]);
            return ['allowed' => false, 'state' => $state];
        }

        $state['article_ids'][] = $newsId;
        $state['count'] = count($state['article_ids']);
        $state['remaining'] = max(0, $state['max'] - $state['count']);
        $state['limit_reached'] = ($state['count'] >= $state['max']);

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['guest_viewed_articles'] = $state['article_ids'];
            $_SESSION['guest_view_count'] = $state['count'];
        }

        if ($conn instanceof mysqli) {
            $idsJson = json_encode($state['article_ids']);
            $ip = get_client_ip();
            $cutoff = date('Y-m-d H:i:s', time() - GUEST_LIMIT_WINDOW_SECONDS);
            if ($upd = $conn->prepare("UPDATE guest_reading_tracker SET article_ids = ?, view_count = ? WHERE (tracker_key = ? OR ip_address = ?) AND window_start >= ?")) {
                $upd->bind_param('sisss', $idsJson, $state['count'], $state['tracker_key'], $ip, $cutoff);
                $upd->execute();
                $upd->close();
            }
        }

        return ['allowed' => true, 'state' => $state];
    }
}

send_security_headers();
