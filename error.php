<?php
/**
 * Centralized, DB-Independent Custom HTTP Error Page (400, 401, 402, 403, 404, 500)
 * Safe even when database connectivity fails. Never exposes stack traces, file paths, or SQL details.
 */

if (!function_exists('nh_error_esc')) {
    function nh_error_esc($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('nh_error_base_path')) {
    function nh_error_base_path(): string
    {
        if (function_exists('app_base_path')) {
            return app_base_path();
        }
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', rtrim((string)$_SERVER['DOCUMENT_ROOT'], '/\\')) : '';
        $appRoot = str_replace('\\', '/', rtrim(__DIR__, '/\\'));
        if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
            $rel = '/' . trim(substr($appRoot, strlen($docRoot)), '/');
            return $rel === '/' ? '' : $rel;
        }
        $reqUri = (string)($_SERVER['REQUEST_URI'] ?? '');
        if ($reqUri === '/New' || stripos($reqUri, '/New/') === 0) {
            return '/New';
        }
        return '';
    }
}

if (!function_exists('nh_error_safe_redirect')) {
    function nh_error_safe_redirect(string $raw, string $base): string
    {
        $raw = trim($raw);
        if (
            $raw === ''
            || strpos($raw, "\0") !== false
            || strpos($raw, "\n") !== false
            || strpos($raw, "\r") !== false
            || strpos($raw, '\\') !== false
            || preg_match('#^(https?:)?//#i', $raw)
        ) {
            return '';
        }
        $parsed = @parse_url($raw);
        if ($parsed === false || !empty($parsed['scheme']) || !empty($parsed['host'])) {
            return '';
        }
        $path = (string)($parsed['path'] ?? '');
        if ($base !== '' && stripos($path, $base . '/') === 0) {
            $path = substr($path, strlen($base));
        }
        $rel = ltrim($path, '/');
        if ($rel === '' || preg_match('#^(error\.php|404\.php|user/(login|logout)\.php|(admin|author)/login\.php)$#i', $rel)) {
            return '';
        }
        return $rel . (!empty($parsed['query']) ? '?' . $parsed['query'] : '');
    }
}

$rawCode = $nhErrorCode ?? ($_GET['code'] ?? null);
if ($rawCode === null && preg_match('#^/(?:New/)?error/(400|401|402|403|404|500)(?:/|\?|$)#i', (string)($_SERVER['REQUEST_URI'] ?? ''), $m)) {
    $rawCode = (int)$m[1];
}
if ($rawCode === null) {
    $rawCode = $_SERVER['REDIRECT_STATUS'] ?? 404;
}
$statusCode = (int)$rawCode;

$errorCatalog = [
    400 => [
        'title'   => 'Bad Request',
        'message' => 'Invalid request. Please check the URL and try again.',
        'badge'   => 'Request Error',
        'accent'  => '#f59e0b',
        'icon'    => 'fa-circle-exclamation',
    ],
    401 => [
        'title'   => 'Unauthorized',
        'message' => 'Please log in to access this page.',
        'badge'   => 'Sign In Required',
        'accent'  => '#0ea5e9',
        'icon'    => 'fa-user-lock',
    ],
    402 => [
        'title'   => 'Payment Required',
        'message' => 'This action or feature is currently restricted.',
        'badge'   => 'Restricted Access',
        'accent'  => '#f59e0b',
        'icon'    => 'fa-ban',
    ],
    403 => [
        'title'   => 'Forbidden',
        'message' => "You don't have permission to view this page.",
        'badge'   => 'Access Denied',
        'accent'  => '#ef4444',
        'icon'    => 'fa-shield-halved',
    ],
    404 => [
        'title'   => 'Not Found',
        'message' => "Sorry, the page or news article you're looking for doesn't exist.",
        'badge'   => 'Page Missing',
        'accent'  => '#71B280',
        'icon'    => 'fa-compass',
    ],
    500 => [
        'title'   => 'Internal Server Error',
        'message' => 'Something went wrong on our end. Please try again shortly.',
        'badge'   => 'Temporary Issue',
        'accent'  => '#ef4444',
        'icon'    => 'fa-server',
    ],
];

if (!isset($errorCatalog[$statusCode])) {
    $statusCode = 404;
}

$info = $errorCatalog[$statusCode];
$basePath = nh_error_base_path();
$homeHref = ($basePath === '' ? '' : $basePath) . '/index.php';

$rawOriginTarget = (string)($_GET['redirect'] ?? ($_SERVER['REDIRECT_URL'] ?? ($_SERVER['REQUEST_URI'] ?? '')));
$safeRelTarget = nh_error_safe_redirect($rawOriginTarget, $basePath);
$loginHref = ($basePath === '' ? '' : $basePath) . '/user/login.php?notice=login_required'
    . ($safeRelTarget !== '' ? '&redirect=' . rawurlencode($safeRelTarget) : '');
$switchAccountHref = ($basePath === '' ? '' : $basePath) . '/user/login.php';

http_response_code($statusCode);
if (!headers_sent()) {
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $statusCode ?> <?= nh_error_esc($info['title']) ?> | NewsHub India</title>
    <?php
    if (!function_exists('nh_render_seo_meta') && is_file(__DIR__ . '/includes/seo-meta.php')) {
        @include_once __DIR__ . '/includes/seo-meta.php';
    }
    if (function_exists('nh_render_seo_meta')) {
        echo nh_render_seo_meta([
            'title'       => $statusCode . ' ' . $info['title'] . ' — NewsHub India',
            'description' => $info['message'],
            'url'         => nh_seo_origin() . '/',
        ]);
    }
    ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,800;1,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --nh-deep: #07222b;
            --nh-forest: #134E5E;
            --nh-leaf: #2E8B57;
            --nh-sage: #71B280;
            --nh-mint: #9CCB86;
            --nh-bg: #F0F7F1;
            --nh-text: #102a33;
            --nh-muted: #5D737E;
            --nh-border: #d8e9dc;
            --err-accent: <?= nh_error_esc($info['accent']) ?>;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            min-height: 100dvh;
            background:
                radial-gradient(circle at 14% 18%, rgba(113, 178, 128, 0.22) 0%, transparent 45%),
                radial-gradient(circle at 86% 82%, rgba(46, 139, 87, 0.2) 0%, transparent 48%),
                linear-gradient(135deg, #07222b 0%, #0d3a47 52%, #134E5E 100%);
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: var(--nh-text);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 14px;
            overflow-wrap: break-word;
        }

        @keyframes nhErrEnter {
            from { opacity: 0; transform: translateY(16px) scale(0.985); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .nh-err-card {
            width: 100%;
            max-width: 560px;
            background: #ffffff;
            border-radius: 24px;
            border: 1px solid rgba(156, 203, 134, 0.35);
            box-shadow: 0 28px 68px rgba(4, 20, 26, 0.45);
            overflow: hidden;
            animation: nhErrEnter 0.45s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        .nh-err-head {
            background: linear-gradient(135deg, #082832 0%, #134E5E 65%, #1b6575 100%);
            color: #ffffff;
            padding: 26px 28px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .nh-err-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: #ffffff;
            font-weight: 800;
            font-size: 1.08rem;
        }

        .nh-err-mark {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: linear-gradient(135deg, #71B280, #9CCB86);
            color: #07222b;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-family: 'Playfair Display', Georgia, serif;
            font-style: italic;
            font-weight: 800;
            font-size: 1.15rem;
        }

        .nh-err-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.25);
            font-size: 0.76rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #e6f6ea;
        }

        .nh-err-body {
            padding: 34px 30px 30px;
            text-align: center;
        }

        .nh-err-icon-wrap {
            width: 72px;
            height: 72px;
            margin: 0 auto 18px;
            border-radius: 20px;
            background: var(--nh-bg);
            border: 2px solid var(--nh-border);
            color: var(--err-accent);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.9rem;
        }

        .nh-err-code {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: clamp(2.8rem, 2.2rem + 2.5vw, 4rem);
            font-weight: 800;
            line-height: 1;
            color: var(--nh-forest);
            margin-bottom: 8px;
        }

        .nh-err-title {
            font-size: clamp(1.25rem, 1.05rem + 0.8vw, 1.6rem);
            font-weight: 800;
            color: var(--nh-deep);
            margin-bottom: 10px;
        }

        .nh-err-msg {
            font-size: 0.98rem;
            line-height: 1.65;
            color: var(--nh-muted);
            max-width: 440px;
            margin: 0 auto 24px;
        }

        .nh-countdown-box {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            color: #075985;
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 0.88rem;
            font-weight: 600;
            margin-bottom: 22px;
        }

        .nh-cancel-link {
            background: none;
            border: none;
            color: #0369a1;
            font-weight: 700;
            text-decoration: underline;
            cursor: pointer;
            font-size: 0.85rem;
            padding: 4px 6px;
        }

        .nh-err-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }

        .nh-btn {
            min-height: 46px;
            padding: 11px 20px;
            border-radius: 12px;
            font-size: 0.94rem;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            border: none;
            transition: transform 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
        }

        .nh-btn:hover {
            transform: translateY(-1px);
        }

        .nh-btn-primary {
            background: linear-gradient(135deg, #134E5E 0%, #2E8B57 100%);
            color: #ffffff;
            box-shadow: 0 10px 24px rgba(19, 78, 94, 0.22);
        }

        .nh-btn-secondary {
            background: #f4faf5;
            color: var(--nh-forest);
            border: 1.5px solid var(--nh-border);
        }

        .nh-btn-secondary:hover {
            background: #e7f4ea;
            border-color: var(--nh-sage);
        }

        .nh-err-foot {
            border-top: 1px solid #eef5f0;
            padding: 14px 24px;
            text-align: center;
            font-size: 0.8rem;
            color: #78909c;
            background: #fafdfb;
        }

        @media (max-width: 480px) {
            .nh-err-head {
                padding: 20px 18px;
            }

            .nh-err-body {
                padding: 26px 18px 24px;
            }

            .nh-err-actions {
                flex-direction: column;
            }

            .nh-btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <main class="nh-err-card" role="main" aria-labelledby="nhErrTitle">
        <header class="nh-err-head">
            <a href="<?= nh_error_esc($homeHref) ?>" class="nh-err-brand">
                <span class="nh-err-mark">A</span>
                <span>NewsHub India</span>
            </a>
            <span class="nh-err-pill">
                <i class="fas <?= nh_error_esc($info['icon']) ?>"></i>
                <span>HTTP <?= $statusCode ?> &bull; <?= nh_error_esc($info['badge']) ?></span>
            </span>
        </header>

        <section class="nh-err-body">
            <div class="nh-err-icon-wrap" aria-hidden="true">
                <i class="fas <?= nh_error_esc($info['icon']) ?>"></i>
            </div>
            <div class="nh-err-code"><?= $statusCode ?></div>
            <h1 class="nh-err-title" id="nhErrTitle"><?= nh_error_esc($info['title']) ?></h1>
            <p class="nh-err-msg"><?= nh_error_esc($info['message']) ?></p>

            <?php if ($statusCode === 401): ?>
                <div class="nh-countdown-box" id="nh401Banner">
                    <i class="fas fa-spinner fa-spin" id="nh401Spinner"></i>
                    <span id="nh401Text">Redirecting you to Sign In in <strong id="nh401Seconds">3</strong>s…</span>
                    <button type="button" class="nh-cancel-link" id="nh401Cancel">Stay here</button>
                </div>
                <div class="nh-err-actions">
                    <a href="<?= nh_error_esc($loginHref) ?>" class="nh-btn nh-btn-primary">
                        <i class="fas fa-arrow-right-to-bracket"></i> Login Now
                    </a>
                    <a href="<?= nh_error_esc($homeHref) ?>" class="nh-btn nh-btn-secondary">
                        <i class="fas fa-home"></i> Go to Home
                    </a>
                    <button type="button" class="nh-btn nh-btn-secondary" onclick="nhGoBack()">
                        <i class="fas fa-arrow-left"></i> Go Back
                    </button>
                </div>
            <?php elseif ($statusCode === 403): ?>
                <div class="nh-err-actions">
                    <a href="<?= nh_error_esc($homeHref) ?>" class="nh-btn nh-btn-primary">
                        <i class="fas fa-home"></i> Back to Home
                    </a>
                    <a href="<?= nh_error_esc($switchAccountHref) ?>" class="nh-btn nh-btn-secondary">
                        <i class="fas fa-user-check"></i> Switch Account / Login
                    </a>
                    <button type="button" class="nh-btn nh-btn-secondary" onclick="nhGoBack()">
                        <i class="fas fa-arrow-left"></i> Go Back
                    </button>
                </div>
            <?php else: ?>
                <div class="nh-err-actions">
                    <a href="<?= nh_error_esc($homeHref) ?>" class="nh-btn nh-btn-primary">
                        <i class="fas fa-home"></i> Go to Home
                    </a>
                    <a href="<?= nh_error_esc($switchAccountHref) ?>" class="nh-btn nh-btn-secondary">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                    <button type="button" class="nh-btn nh-btn-secondary" onclick="nhGoBack()">
                        <i class="fas fa-arrow-left"></i> Go Back
                    </button>
                </div>
            <?php endif; ?>
        </section>

        <footer class="nh-err-foot">
            &copy; <?= date('Y') ?> NewsHub India &bull; Verified Digital Newsroom
        </footer>
    </main>

    <script>
        function nhGoBack() {
            if (window.history.length > 1) {
                window.history.back();
            } else {
                window.location.href = <?= json_encode($homeHref) ?>;
            }
        }

        <?php if ($statusCode === 401): ?>
        (function () {
            let seconds = 3;
            const targetUrl = <?= json_encode($loginHref) ?>;
            const secEl = document.getElementById('nh401Seconds');
            const textEl = document.getElementById('nh401Text');
            const spinnerEl = document.getElementById('nh401Spinner');
            const cancelBtn = document.getElementById('nh401Cancel');

            const timer = setInterval(function () {
                seconds--;
                if (secEl) secEl.textContent = String(Math.max(0, seconds));
                if (seconds <= 0) {
                    clearInterval(timer);
                    window.location.replace(targetUrl);
                }
            }, 1000);

            if (cancelBtn) {
                cancelBtn.addEventListener('click', function () {
                    clearInterval(timer);
                    if (spinnerEl) spinnerEl.style.display = 'none';
                    if (textEl) textEl.textContent = 'Auto-redirect paused. Click Login Now whenever you are ready.';
                    cancelBtn.style.display = 'none';
                });
            }
        })();
        <?php endif; ?>
    </script>
</body>
</html>
