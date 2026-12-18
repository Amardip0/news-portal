<?php
http_response_code(404);
header('X-Robots-Tag: noindex, nofollow');
$reqUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
$homeHref = (strpos($reqUri, '/New/') === 0 || $reqUri === '/New') ? '/New/' : '/';
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found | NewsHub India</title>
    <?php
    include_once __DIR__ . '/includes/seo-meta.php';
    if (function_exists('nh_render_seo_meta')) {
        echo nh_render_seo_meta([
            'title'       => '404 - Page Not Found | NewsHub India',
            'description' => 'The requested page could not be found on NewsHub India.',
            'url'         => nh_seo_origin() . '/',
        ]);
    }
    ?>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f5f7f6;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #134E5E;
            padding: 20px;
        }
        .card {
            max-width: 440px;
            width: 100%;
            background: #ffffff;
            border: 1px solid #e2e8e5;
            border-radius: 16px;
            padding: 36px 28px;
            text-align: center;
            box-shadow: 0 12px 32px rgba(19, 78, 94, 0.08);
        }
        .code {
            font-size: 56px;
            font-weight: 800;
            line-height: 1;
            margin: 0 0 10px;
            color: #134E5E;
        }
        h1 {
            margin: 0 0 10px;
            font-size: 20px;
            color: #1a2e28;
        }
        p {
            margin: 0 0 24px;
            font-size: 14px;
            color: #5c706a;
            line-height: 1.5;
        }
        a {
            display: inline-block;
            background: #134E5E;
            color: #ffffff;
            text-decoration: none;
            padding: 10px 22px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
        }
        a:hover { background: #0e3b47; }
    </style>
</head>
<body>
    <div class="card">
        <div class="code">404</div>
        <h1>Page Not Found</h1>
        <p>The page or resource you requested does not exist or cannot be accessed.</p>
        <a href="<?php echo htmlspecialchars($homeHref, ENT_QUOTES, 'UTF-8'); ?>">Return to NewsHub</a>
    </div>
</body>
</html>
