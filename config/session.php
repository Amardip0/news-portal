<?php
/**
 * Database-Backed PHP Session Handler (Stateless Cloud & Multi-Container Safe)
 *
 * Ensures admin, author, reader, and OAuth state sessions persist reliably
 * across Vercel Serverless Functions, Render containers, and local Apache.
 */

if (!class_exists('NhDbSessionHandler')) {
    class NhDbSessionHandler implements \SessionHandlerInterface
    {
        /** @var mysqli */
        private $conn;

        /** @var array */
        private $dbConfig;

        /** @var mysqli|null */
        private $fallbackConn = null;

        public function __construct(\mysqli $conn, array $dbConfig = [])
        {
            $this->conn = $conn;
            $this->dbConfig = $dbConfig;
        }

        private function getLiveConn(): ?\mysqli
        {
            foreach ([$this->conn, $this->fallbackConn] as $candidate) {
                if ($candidate instanceof \mysqli) {
                    try {
                        if ($candidate->thread_id) {
                            return $candidate;
                        }
                    } catch (\Throwable $e) {
                        // Connection was closed by script; try fallback below.
                    }
                }
            }

            if (!empty($this->dbConfig) && function_exists('nh_open_mysqli_connection')) {
                $fresh = nh_open_mysqli_connection($this->dbConfig);
                if ($fresh instanceof \mysqli && !$fresh->connect_error) {
                    $this->fallbackConn = $fresh;
                    return $this->fallbackConn;
                }
            }
            return null;
        }

        public function open(string $path, string $name): bool
        {
            $live = $this->getLiveConn();
            if ($live && function_exists('nh_ensure_sessions_table')) {
                nh_ensure_sessions_table($live);
            }
            return true;
        }

        public function close(): bool
        {
            return true;
        }

        public function read(string $id): string|false
        {
            $live = $this->getLiveConn();
            if (!$live) {
                return '';
            }
            try {
                $stmt = @$live->prepare('SELECT data FROM php_sessions WHERE id = ? LIMIT 1');
                if (!$stmt) {
                    return '';
                }
                $stmt->bind_param('s', $id);
                if (!$stmt->execute()) {
                    $stmt->close();
                    return '';
                }
                $data = '';
                $stmt->bind_result($rowData);
                if ($stmt->fetch() && $rowData !== null) {
                    $data = (string)$rowData;
                }
                $stmt->close();
                return $data;
            } catch (\Throwable $e) {
                return '';
            }
        }

        public function write(string $id, string $data): bool
        {
            $live = $this->getLiveConn();
            if (!$live) {
                return false;
            }
            $now = time();
            try {
                $stmt = @$live->prepare(
                    'INSERT INTO php_sessions (id, data, last_access) VALUES (?, ?, ?) ' .
                    'ON DUPLICATE KEY UPDATE data = VALUES(data), last_access = VALUES(last_access)'
                );
                if (!$stmt) {
                    return false;
                }
                $stmt->bind_param('ssi', $id, $data, $now);
                $ok = $stmt->execute();
                $stmt->close();
                return $ok;
            } catch (\Throwable $e) {
                return false;
            }
        }

        public function destroy(string $id): bool
        {
            $live = $this->getLiveConn();
            if (!$live) {
                return false;
            }
            try {
                $stmt = @$live->prepare('DELETE FROM php_sessions WHERE id = ?');
                if (!$stmt) {
                    return false;
                }
                $stmt->bind_param('s', $id);
                $ok = $stmt->execute();
                $stmt->close();
                return $ok;
            } catch (\Throwable $e) {
                return false;
            }
        }

        public function gc(int $max_lifetime): int|false
        {
            $live = $this->getLiveConn();
            if (!$live) {
                return false;
            }
            $cutoff = time() - max(60, $max_lifetime);
            try {
                $stmt = @$live->prepare('DELETE FROM php_sessions WHERE last_access < ?');
                if (!$stmt) {
                    return false;
                }
                $stmt->bind_param('i', $cutoff);
                $ok = $stmt->execute();
                $affected = $ok ? (int)$stmt->affected_rows : false;
                $stmt->close();
                return $affected;
            } catch (\Throwable $e) {
                return false;
            }
        }
    }
}

if (!function_exists('nh_is_https_request')) {
    function nh_is_https_request(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
            return true;
        }
        if ((string)($_SERVER['SERVER_PORT'] ?? '') === '443') {
            return true;
        }
        return false;
    }
}

if (!function_exists('nh_ensure_sessions_table')) {
    function nh_ensure_sessions_table($conn): bool
    {
        static $ensured = false;
        if ($ensured) {
            return true;
        }
        if (!($conn instanceof mysqli)) {
            return false;
        }
        $ok = @$conn->query("
            CREATE TABLE IF NOT EXISTS `php_sessions` (
                `id` VARCHAR(128) NOT NULL PRIMARY KEY,
                `data` MEDIUMTEXT NOT NULL,
                `last_access` INT UNSIGNED NOT NULL,
                KEY `idx_last_access` (`last_access`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        if ($ok) {
            $ensured = true;
            return true;
        }
        return false;
    }
}

if (!function_exists('nh_register_db_session_handler')) {
    /**
     * Configures hardened session cookies and registers the DB save handler
     * before `session_start()` runs.
     */
    function nh_register_db_session_handler($conn, array $dbConfig = []): void
    {
        static $registered = false;
        if ($registered || PHP_SAPI === 'cli' || session_status() !== PHP_SESSION_NONE) {
            return;
        }
        if (!($conn instanceof mysqli)) {
            return;
        }
        if (!headers_sent()) {
            @ini_set('session.use_strict_mode', '1');
            @ini_set('session.use_only_cookies', '1');
            @ini_set('session.gc_maxlifetime', '604800');
            @session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => '',
                'secure'   => nh_is_https_request(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        if (@session_set_save_handler(new NhDbSessionHandler($conn, $dbConfig), true)) {
            $registered = true;
        }
    }
}
