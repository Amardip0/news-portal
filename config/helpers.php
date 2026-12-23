<?php
/**
 * Shared Security, URL, Upload, and Formatting Helpers (PHP 7.4+ & 8.x compatible)
 */

if (!function_exists('e')) {
    function e($value)
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('app_base_path')) {
    /**
     * Dynamically detect the web base path of the project root (e.g. '/New' or '').
     */
    function app_base_path()
    {
        static $basePath = null;
        if ($basePath !== null) {
            return $basePath;
        }

        $envBase = getenv('APP_BASE_PATH');
        if ($envBase !== false && trim((string)$envBase) !== '') {
            $basePath = '/' . trim((string)$envBase, '/');
            if ($basePath === '/') {
                $basePath = '';
            }
            return $basePath;
        }

        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'], '/\\')) : '';
        $appRoot = str_replace('\\', '/', rtrim(dirname(__DIR__), '/\\'));

        if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
            $rel = substr($appRoot, strlen($docRoot));
            $basePath = '/' . trim($rel, '/');
            if ($basePath === '/') {
                $basePath = '';
            }
            return $basePath;
        }

        $basePath = '';
        return $basePath;
    }
}

if (!function_exists('app_url')) {
    function app_url($path = '')
    {
        $base = app_base_path();
        $path = ltrim((string)$path, '/');
        return ($base === '' ? '' : $base) . '/' . $path;
    }
}

if (!function_exists('app_public_origin')) {
    /**
     * Determine full origin (https://domain) across localhost WAMP, Render, Vercel, and proxies.
     */
    function app_public_origin()
    {
        foreach (['APP_URL', 'RENDER_EXTERNAL_URL'] as $envKey) {
            $v = trim((string)(getenv($envKey) ?: ''));
            if ($v !== '' && preg_match('#^https?://#i', $v)) {
                return rtrim($v, '/');
            }
        }
        $vercel = trim((string)(getenv('VERCEL_URL') ?: ''));
        if ($vercel !== '') {
            return 'https://' . preg_replace('#^https?://#i', '', rtrim($vercel, '/'));
        }

        $fwdProto = strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
        $isHttps = ($fwdProto === 'https') || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443);
        $scheme = $isHttps ? 'https' : 'http';
        $host = trim((string)($_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost')));
        if ($host === '') {
            $host = 'localhost';
        }
        return $scheme . '://' . $host;
    }
}

if (!function_exists('app_full_url')) {
    /**
     * Build an absolute clickable URL (for emails, redirects, and cloud deployments).
     */
    function app_full_url($path = '')
    {
        $pathStr = (string)$path;
        if (preg_match('#^https?://#i', $pathStr)) {
            return $pathStr;
        }

        // If an explicit cloud URL is configured, anchor links directly to it
        foreach (['APP_URL', 'RENDER_EXTERNAL_URL', 'VERCEL_URL'] as $envKey) {
            $envVal = trim((string)(getenv($envKey) ?: ''));
            if ($envVal !== '') {
                $baseUrl = rtrim($envVal, '/');
                if (!preg_match('#^https?://#i', $baseUrl)) {
                    $baseUrl = 'https://' . $baseUrl;
                }
                return $baseUrl . '/' . ltrim($pathStr, '/');
            }
        }

        return app_public_origin() . app_url($pathStr);
    }
}

if (!function_exists('ensure_user_preferences_columns')) {
    function ensure_user_preferences_columns($conn)
    {
        static $done = false;
        if ($done || !($conn instanceof mysqli)) {
            return;
        }
        $done = true;
        $c1 = @$conn->query("SHOW COLUMNS FROM users LIKE 'favorite_categories'");
        if ($c1 && $c1->num_rows === 0) {
            @$conn->query("ALTER TABLE users ADD COLUMN favorite_categories TEXT NULL");
        }
        $c2 = @$conn->query("SHOW COLUMNS FROM users LIKE 'email_alerts'");
        if ($c2 && $c2->num_rows === 0) {
            @$conn->query("ALTER TABLE users ADD COLUMN email_alerts TINYINT(1) NOT NULL DEFAULT 1");
        }
        $c3 = @$conn->query("SHOW COLUMNS FROM users LIKE 'notification_mode'");
        if ($c3 && $c3->num_rows === 0) {
            @$conn->query("ALTER TABLE users ADD COLUMN notification_mode VARCHAR(24) NOT NULL DEFAULT 'digest'");
        }
        $c4 = @$conn->query("SHOW COLUMNS FROM users LIKE 'in_app_alerts'");
        if ($c4 && $c4->num_rows === 0) {
            @$conn->query("ALTER TABLE users ADD COLUMN in_app_alerts TINYINT(1) NOT NULL DEFAULT 1");
        }
    }
}

if (!function_exists('resolve_media_url')) {
    /**
     * Normalize stored media/image paths and fall back to animated NewsHub editorial visual (never a random news photo).
     */
    function resolve_media_url($path, $default = 'assets/images/news-fallback.svg')
    {
        $path = trim((string)($path ?? ''));
        if ($path === '') {
            return app_url(ltrim((string)$default, '/'));
        }

        if (preg_match('#^https?://#i', $path) || strpos($path, 'data:') === 0) {
            return $path;
        }

        // Strip legacy hardcoded '/new/' or '/New/' prefix
        $clean = preg_replace('#^/?new/#i', '', $path);
        $clean = ltrim($clean, '/');

        // If just a filename was stored, try common upload folders
        $appRoot = dirname(__DIR__);
        if (strpos($clean, '/') === false) {
            if (file_exists($appRoot . '/uploads/news/' . $clean)) {
                $clean = 'uploads/news/' . $clean;
            } elseif (file_exists($appRoot . '/uploads/articles/' . $clean)) {
                $clean = 'uploads/articles/' . $clean;
            } elseif (file_exists($appRoot . '/uploads/profiles/' . $clean)) {
                $clean = 'uploads/profiles/' . $clean;
            } elseif (file_exists($appRoot . '/uploads/authors/' . $clean)) {
                $clean = 'uploads/authors/' . $clean;
            }
        } else {
            // If DB points to a subfolder file that moved or was normalized, search known folders
            if (!file_exists($appRoot . '/' . $clean)) {
                $basename = basename($clean);
                if (file_exists($appRoot . '/uploads/news/' . $basename)) {
                    $clean = 'uploads/news/' . $basename;
                } elseif (file_exists($appRoot . '/uploads/articles/' . $basename)) {
                    $clean = 'uploads/articles/' . $basename;
                } elseif (file_exists($appRoot . '/uploads/profiles/' . $basename)) {
                    $clean = 'uploads/profiles/' . $basename;
                } elseif (file_exists($appRoot . '/uploads/authors/' . $basename)) {
                    $clean = 'uploads/authors/' . $basename;
                }
            }
        }

        // Final safety fallback to animated editorial asset if file is missing on disk
        if ($clean === '' || !file_exists($appRoot . '/' . $clean)) {
            $clean = ltrim((string)$default, '/');
        }

        return app_url($clean);
    }
}

if (!function_exists('has_valid_media_file')) {
    function has_valid_media_file($path)
    {
        $path = trim((string)($path ?? ''));
        if ($path === '') {
            return false;
        }
        if (preg_match('#^https?://#i', $path) || strpos($path, 'data:') === 0) {
            return true;
        }
        $resolved = resolve_media_url($path, 'assets/images/news-fallback.svg');
        return strpos($resolved, 'news-fallback.svg') === false;
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field()
    {
        return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('verify_csrf')) {
    function verify_csrf($token = null)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if ($token === null) {
            $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        }
        if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }
}

if (!function_exists('json_response')) {
    function json_response($data, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data);
        exit;
    }
}

if (!function_exists('safe_redirect_target')) {
    /**
     * Prevent open redirects by allowing only local relative PHP paths.
     */
    function safe_redirect_target($target, $fallback = 'index.php')
    {
        $target = trim((string)$target);
        if (
            $target === ''
            || strpos($target, "\0") !== false
            || strpos($target, "\n") !== false
            || strpos($target, "\r") !== false
            || strpos($target, '\\') !== false
            || preg_match('#^(https?:|javascript:|data:|vbscript:)?//#i', $target)
        ) {
            return $fallback;
        }
        $parsed = @parse_url($target);
        if ($parsed === false || !empty($parsed['scheme']) || !empty($parsed['host']) || !empty($parsed['user'])) {
            return $fallback;
        }
        $path = (string)($parsed['path'] ?? '');
        $base = app_base_path();
        if ($base !== '' && stripos($path, $base . '/') === 0) {
            $path = substr($path, strlen($base) + 1);
        }
        $cleanPath = ltrim($path, '/');
        if (
            $cleanPath === ''
            || preg_match('#^(error\.php|404\.php|user/(login|logout|register)\.php|(admin|author)/login\.php)$#i', $cleanPath)
        ) {
            return $fallback;
        }
        return $cleanPath . (!empty($parsed['query']) ? '?' . $parsed['query'] : '');
    }
}

if (!function_exists('nh_current_relative_url')) {
    function nh_current_relative_url(string $fallback = 'index.php'): string
    {
        return safe_redirect_target((string)($_SERVER['REQUEST_URI'] ?? ''), $fallback);
    }
}

if (!function_exists('nh_redirect_to_login')) {
    function nh_redirect_to_login(string $loginUrl = 'user/login.php', string $notice = 'login_required'): void
    {
        $target = nh_current_relative_url('index.php');
        $sep = strpos($loginUrl, '?') !== false ? '&' : '?';
        $dest = $loginUrl . $sep . 'notice=' . rawurlencode($notice);
        if ($target !== '' && $target !== 'index.php') {
            $dest .= '&redirect=' . rawurlencode('/' . ltrim($target, '/'));
        }
        header('Location: ' . $dest, true, 302);
        exit;
    }
}

if (!function_exists('handle_image_upload')) {
    /**
     * Secure image upload using extension whitelist + finfo MIME verification + size check.
     * Returns ['success' => bool, 'filename' => string, 'error' => string]
     */
    function handle_image_upload($file, $targetDir, $prefix = 'img_', $maxBytes = 5242880)
    {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'filename' => '', 'error' => 'File upload failed.'];
        }
        if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
            $mb = round($maxBytes / (1024 * 1024), 1);
            return ['success' => false, 'filename' => '', 'error' => "Image must be smaller than {$mb}MB."];
        }

        $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
        $allowedExtMap = [
            'jpg'  => ['image/jpeg', 'image/pjpeg'],
            'jpeg' => ['image/jpeg', 'image/pjpeg'],
            'png'  => ['image/png'],
            'gif'  => ['image/gif'],
            'webp' => ['image/webp'],
        ];

        if (!isset($allowedExtMap[$ext])) {
            return ['success' => false, 'filename' => '', 'error' => 'Invalid file extension. Allowed: JPG, PNG, GIF, WEBP.'];
        }

        $mime = '';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
            }
        } elseif (function_exists('getimagesize')) {
            $info = @getimagesize($file['tmp_name']);
            $mime = $info['mime'] ?? '';
        }

        if ($mime === '' || !in_array($mime, $allowedExtMap[$ext], true)) {
            return ['success' => false, 'filename' => '', 'error' => 'Uploaded file content does not match an image format.'];
        }

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $filename = $prefix . bin2hex(random_bytes(8)) . '.' . $ext;
        $dest = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            return ['success' => false, 'filename' => '', 'error' => 'Failed to save uploaded file.'];
        }

        return ['success' => true, 'filename' => $filename, 'error' => ''];
    }
}

if (!function_exists('get_news_categories')) {
    /**
     * Canonical article categories sourced from database + core defaults (excludes 'Home'/'All').
     */
    function get_news_categories($conn)
    {
        $canonical = ['World', 'Business', 'Technology', 'Health', 'Sports', 'Entertainment', 'Science', 'Environment', 'Politics'];
        $found = [];
        if ($conn && table_exists($conn, 'categories')) {
            $res = $conn->query("SELECT name FROM categories ORDER BY name ASC");
            while ($res && ($row = $res->fetch_assoc())) {
                $name = trim((string)($row['name'] ?? ''));
                if ($name !== '' && strcasecmp($name, 'Home') !== 0 && strcasecmp($name, 'All') !== 0) {
                    $found[] = $name;
                }
            }
        }
        $merged = array_values(array_unique(array_merge($canonical, $found)));
        sort($merged, SORT_NATURAL | SORT_FLAG_CASE);
        return $merged;
    }
}

if (!function_exists('sync_author_article_count')) {
    /**
     * Synchronize authors.total_articles to actual published article count in news.
     */
    function sync_author_article_count($conn, $author_id)
    {
        $author_id = (int)$author_id;
        if (!$conn || $author_id <= 0) {
            return;
        }
        if ($stmt = $conn->prepare("UPDATE authors SET total_articles = (SELECT COUNT(*) FROM news WHERE author_id = ? AND status = 'published') WHERE id = ?")) {
            $stmt->bind_param('ii', $author_id, $author_id);
            $stmt->execute();
            $stmt->close();
        }
    }
}

if (!function_exists('table_exists')) {
    function table_exists($conn, $tableName)
    {
        if (!$conn || !preg_match('/^[a-zA-Z0-9_]+$/', (string)$tableName)) {
            return false;
        }
        $stmt = $conn->prepare("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('s', $tableName);
        $stmt->execute();
        $res = $stmt->get_result();
        $exists = $res && $res->num_rows > 0;
        $stmt->close();
        return $exists;
    }
}

if (!function_exists('require_admin_auth')) {
    /**
     * Enforce admin authentication, active DB status, and optional superadmin permission.
     *
     * @return array Verified admin row ['id', 'name', 'email', 'role', 'status', 'is_main_admin']
     */
    function require_admin_auth($conn, $loginUrl = 'login.php', $isJson = false, $requireSuperAdmin = false)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (function_exists('enforce_admin_portal_access')) {
            enforce_admin_portal_access(false, $isJson);
        }
        $adminId = (int)($_SESSION['admin_id'] ?? 0);
        if (empty($_SESSION['admin']) || $adminId <= 0) {
            if ($isJson) {
                json_response(['success' => false, 'error' => 'Unauthorized'], 401);
            }
            header('Location: ' . $loginUrl);
            exit;
        }

        $stmt = $conn->prepare("SELECT id, name, email, role, status, is_main_admin FROM admin WHERE id = ? LIMIT 1");
        $adminRow = null;
        if ($stmt) {
            $stmt->bind_param('i', $adminId);
            $stmt->execute();
            $res = $stmt->get_result();
            $adminRow = $res ? $res->fetch_assoc() : null;
            $stmt->close();
        }

        if (!$adminRow || strtolower((string)($adminRow['status'] ?? 'active')) !== 'active') {
            unset($_SESSION['admin'], $_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_email'], $_SESSION['admin_role']);
            if ($isJson) {
                json_response(['success' => false, 'error' => 'Admin account inactive or unauthorized'], 403);
            }
            header('Location: ' . $loginUrl);
            exit;
        }

        $isSuper = ($adminRow['role'] === 'superadmin') || ((int)($adminRow['is_main_admin'] ?? 0) === 1);
        if ($requireSuperAdmin && !$isSuper) {
            if ($isJson) {
                json_response(['success' => false, 'error' => 'Superadmin permission required'], 403);
            }
            $nhErrorCode = 403;
            require dirname(__DIR__) . '/error.php';
            exit;
        }

        $_SESSION['admin_role'] = $adminRow['role'] ?? 'admin';
        return $adminRow;
    }
}

if (!function_exists('require_author_auth')) {
    /**
     * Enforce author authentication and active/approved status in DB.
     */
    function require_author_auth($conn, $loginUrl = 'login.php', $isJson = false)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (function_exists('enforce_author_portal_access')) {
            enforce_author_portal_access(false, $isJson);
        }
        $authorId = (int)($_SESSION['author_id'] ?? 0);
        if ($authorId <= 0 || ($_SESSION['author_role'] ?? '') !== 'author') {
            if ($isJson) {
                json_response(['success' => false, 'error' => 'Unauthorized'], 401);
            }
            header('Location: ' . $loginUrl);
            exit;
        }

        $stmt = $conn->prepare("SELECT id, name, email, author_status, profile_picture, session_timeout FROM authors WHERE id = ? LIMIT 1");
        $authorRow = null;
        if ($stmt) {
            $stmt->bind_param('i', $authorId);
            $stmt->execute();
            $res = $stmt->get_result();
            $authorRow = $res ? $res->fetch_assoc() : null;
            $stmt->close();
        }

        $statusLower = strtolower((string)($authorRow['author_status'] ?? ''));
        if (!$authorRow || !in_array($statusLower, ['active', 'approved'], true)) {
            unset($_SESSION['author_id'], $_SESSION['author_name'], $_SESSION['author_email'], $_SESSION['author_status'], $_SESSION['author_role'], $_SESSION['profile_pic'], $_SESSION['author_last_activity']);
            if ($isJson) {
                json_response(['success' => false, 'error' => 'Author account not active'], 403);
            }
            header('Location: ' . $loginUrl);
            exit;
        }

        // Enforce author-configured session inactivity timeout
        $timeoutMins = max(5, (int)($authorRow['session_timeout'] ?? 60));
        $lastActivity = (int)($_SESSION['author_last_activity'] ?? time());
        if ((time() - $lastActivity) > ($timeoutMins * 60)) {
            unset($_SESSION['author_id'], $_SESSION['author_name'], $_SESSION['author_email'], $_SESSION['author_status'], $_SESSION['author_role'], $_SESSION['profile_pic'], $_SESSION['author_last_activity']);
            if ($isJson) {
                json_response(['success' => false, 'error' => 'Session expired due to inactivity'], 401);
            }
            header('Location: ' . $loginUrl);
            exit;
        }
        $_SESSION['author_last_activity'] = time();

        // Sync active session tracking if author_sessions table exists
        if (table_exists($conn, 'author_sessions')) {
            $sid = session_id();
            $ip  = function_exists('get_client_ip') ? get_client_ip() : ($_SERVER['REMOTE_ADDR'] ?? '');
            $ua  = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
            if ($sStmt = $conn->prepare("INSERT INTO author_sessions (author_id, session_id, ip_address, user_agent, last_active, created_at) VALUES (?, ?, ?, ?, NOW(), NOW()) ON DUPLICATE KEY UPDATE last_active = NOW(), ip_address = VALUES(ip_address), user_agent = VALUES(user_agent)")) {
                $sStmt->bind_param('isss', $authorId, $sid, $ip, $ua);
                $sStmt->execute();
                $sStmt->close();
            }
        }

        return $authorRow;
    }
}

if (!function_exists('require_user_auth')) {
    /**
     * Enforce logged-in reader authentication against users table.
     */
    function require_user_auth($conn, $loginUrl = 'user/login.php', $isJson = false)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            if ($isJson) {
                json_response(['success' => false, 'message' => 'Unauthorized'], 401);
            }
            nh_redirect_to_login($loginUrl);
        }

        $stmt = $conn->prepare("SELECT id, name, email, profile_picture FROM users WHERE id = ? LIMIT 1");
        $userRow = null;
        if ($stmt) {
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $res = $stmt->get_result();
            $userRow = $res ? $res->fetch_assoc() : null;
            $stmt->close();
        }

        if (!$userRow) {
            unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email']);
            if ($isJson) {
                json_response(['success' => false, 'message' => 'Unauthorized'], 401);
            }
            nh_redirect_to_login($loginUrl);
        }

        return $userRow;
    }
}

if (!function_exists('column_exists')) {
    function column_exists($conn, $tableName, $columnName)
    {
        if (!$conn || !preg_match('/^[a-zA-Z0-9_]+$/', (string)$tableName) || !preg_match('/^[a-zA-Z0-9_]+$/', (string)$columnName)) {
            return false;
        }
        $stmt = $conn->prepare("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('ss', $tableName, $columnName);
        $stmt->execute();
        $res = $stmt->get_result();
        $exists = $res && $res->num_rows > 0;
        $stmt->close();
        return $exists;
    }
}

if (!function_exists('ensure_user_auth_columns')) {
    /**
     * Ensures Reader verification and Google OAuth columns exist on `users`.
     */
    function ensure_user_auth_columns($conn)
    {
        static $done = false;
        if ($done || !($conn instanceof mysqli)) {
            return;
        }
        $done = true;
        if (!column_exists($conn, 'users', 'email_verified')) {
            @$conn->query("ALTER TABLE users ADD COLUMN email_verified TINYINT(1) DEFAULT 0");
        }
        if (!column_exists($conn, 'users', 'auth_provider')) {
            @$conn->query("ALTER TABLE users ADD COLUMN auth_provider VARCHAR(32) NOT NULL DEFAULT 'local'");
        }
        if (!column_exists($conn, 'users', 'google_id')) {
            @$conn->query("ALTER TABLE users ADD COLUMN google_id VARCHAR(128) DEFAULT NULL");
            @$conn->query("ALTER TABLE users ADD INDEX idx_users_google_id (google_id)");
        }
        if (!column_exists($conn, 'users', 'github_id')) {
            @$conn->query("ALTER TABLE users ADD COLUMN github_id VARCHAR(128) DEFAULT NULL");
            @$conn->query("ALTER TABLE users ADD INDEX idx_users_github_id (github_id)");
        }
        if (!column_exists($conn, 'users', 'has_local_password')) {
            @$conn->query("ALTER TABLE users ADD COLUMN has_local_password TINYINT(1) NOT NULL DEFAULT 1");
        }
    }
}

if (!function_exists('nh_complete_reader_login')) {
    /**
     * Finalizes a verified Reader session and records audit entry in `login_history`.
     */
    function nh_complete_reader_login($conn, array $user)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_name'] = (string)$user['name'];
        $_SESSION['user_email'] = (string)$user['email'];
        $_SESSION['user_role'] = $user['role'] ?? 'user';
        $_SESSION['profile_pic'] = $user['profile_picture'] ?? 'default_avatar.jpg';
        unset($_SESSION['pending_verify_email'], $_SESSION['verify_email_attempts'], $_SESSION['verify_resend_after']);

        $ip_address = function_exists('get_client_ip') ? get_client_ip() : ($_SERVER['REMOTE_ADDR'] ?? '');
        $user_agent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
        $location = ($ip_address === '127.0.0.1' || $ip_address === '::1') ? 'Local' : ($ip_address ?: 'Unknown');

        if ($conn instanceof mysqli) {
            if ($history_stmt = $conn->prepare("
                INSERT INTO login_history (user_id, ip_address, user_agent, location, status)
                VALUES (?, ?, ?, ?, 'success')
            ")) {
                $uid = (int)$user['id'];
                $history_stmt->bind_param('isss', $uid, $ip_address, $user_agent, $location);
                if ($history_stmt->execute()) {
                    $_SESSION['current_login_id'] = $history_stmt->insert_id;
                }
                $history_stmt->close();
            }

            if ($update_login = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")) {
                $uid = (int)$user['id'];
                $update_login->bind_param('i', $uid);
                $update_login->execute();
                $update_login->close();
            }
        }
    }
}
