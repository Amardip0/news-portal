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

if (!function_exists('resolve_media_url')) {
    /**
     * Normalize stored media/image paths (handles legacy '/new/uploads/...', 'uploads/...', etc.)
     */
    function resolve_media_url($path, $default = 'uploads/news/1.jpg')
    {
        $path = trim((string)($path ?? ''));
        if ($path === '') {
            $path = $default;
        }

        if (preg_match('#^https?://#i', $path) || strpos($path, 'data:') === 0) {
            return $path;
        }

        // Strip legacy hardcoded '/new/' or '/New/' prefix
        $clean = preg_replace('#^/?new/#i', '', $path);
        $clean = ltrim($clean, '/');

        // If just a filename was stored, try common upload folders
        if (strpos($clean, '/') === false) {
            $appRoot = dirname(__DIR__);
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
            // If DB points to uploads/articles/... that doesn't exist, check uploads/news/... and vice versa
            $appRoot = dirname(__DIR__);
            if (!file_exists($appRoot . '/' . $clean)) {
                $basename = basename($clean);
                if (file_exists($appRoot . '/uploads/news/' . $basename)) {
                    $clean = 'uploads/news/' . $basename;
                } elseif (file_exists($appRoot . '/uploads/articles/' . $basename)) {
                    $clean = 'uploads/articles/' . $basename;
                }
            }
        }

        return app_url($clean);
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
        if ($target === '' || preg_match('#^(https?:)?//#i', $target) || strpos($target, "\n") !== false || strpos($target, "\r") !== false) {
            return $fallback;
        }
        $base = app_base_path();
        if ($base !== '' && stripos($target, $base . '/') === 0) {
            $target = substr($target, strlen($base) + 1);
        }
        return ltrim($target, '/');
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

        if ($mime !== '' && !in_array($mime, $allowedExtMap[$ext], true)) {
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

if (!function_exists('table_exists')) {
    function table_exists($conn, $tableName)
    {
        $stmt = $conn->prepare("SHOW TABLES LIKE ?");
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
            http_response_code(403);
            die('Forbidden: Superadmin permission required.');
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
        $authorId = (int)($_SESSION['author_id'] ?? 0);
        if ($authorId <= 0 || ($_SESSION['author_role'] ?? '') !== 'author') {
            if ($isJson) {
                json_response(['success' => false, 'error' => 'Unauthorized'], 401);
            }
            header('Location: ' . $loginUrl);
            exit;
        }

        $stmt = $conn->prepare("SELECT id, name, email, author_status, profile_picture FROM authors WHERE id = ? LIMIT 1");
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
            unset($_SESSION['author_id'], $_SESSION['author_name'], $_SESSION['author_email'], $_SESSION['author_status'], $_SESSION['author_role'], $_SESSION['profile_pic']);
            if ($isJson) {
                json_response(['success' => false, 'error' => 'Author account not active'], 403);
            }
            header('Location: ' . $loginUrl);
            exit;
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
            header('Location: ' . $loginUrl);
            exit;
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
            header('Location: ' . $loginUrl);
            exit;
        }

        return $userRow;
    }
}

if (!function_exists('column_exists')) {
    function column_exists($conn, $tableName, $columnName)
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $tableName)) {
            return false;
        }
        $stmt = $conn->prepare("SHOW COLUMNS FROM `{$tableName}` LIKE ?");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('s', $columnName);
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
            http_response_code(403);
            die('Forbidden: Superadmin permission required.');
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
        $authorId = (int)($_SESSION['author_id'] ?? 0);
        if ($authorId <= 0 || ($_SESSION['author_role'] ?? '') !== 'author') {
            if ($isJson) {
                json_response(['success' => false, 'error' => 'Unauthorized'], 401);
            }
            header('Location: ' . $loginUrl);
            exit;
        }

        $stmt = $conn->prepare("SELECT id, name, email, author_status, profile_picture FROM authors WHERE id = ? LIMIT 1");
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
            unset($_SESSION['author_id'], $_SESSION['author_name'], $_SESSION['author_email'], $_SESSION['author_status'], $_SESSION['author_role'], $_SESSION['profile_pic']);
            if ($isJson) {
                json_response(['success' => false, 'error' => 'Author account not active'], 403);
            }
            header('Location: ' . $loginUrl);
            exit;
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
            header('Location: ' . $loginUrl);
            exit;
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
            header('Location: ' . $loginUrl);
            exit;
        }

        return $userRow;
    }
}
