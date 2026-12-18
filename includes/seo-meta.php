<?php
/**
 * Shared SEO, Canonical URL, Favicon, Open Graph & Twitter Card Meta Tags
 */

if (!function_exists('nh_seo_esc')) {
    function nh_seo_esc($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('nh_seo_origin')) {
    function nh_seo_origin(): string
    {
        $appUrl = trim((string)(getenv('APP_URL') ?: ''));
        if ($appUrl !== '' && preg_match('#^https?://#i', $appUrl)) {
            $host = strtolower((string)parse_url($appUrl, PHP_URL_HOST));
            if ($host !== '' && !in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
                return preg_replace('#^http://#i', 'https://', rtrim($appUrl, '/'));
            }
        }

        $prodUrl = trim((string)(getenv('VERCEL_PROJECT_PRODUCTION_URL') ?: ''));
        if ($prodUrl !== '') {
            return 'https://' . preg_replace('#^https?://#i', '', rtrim($prodUrl, '/'));
        }

        $reqHost = strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? ''))));
        if (
            $reqHost !== ''
            && !in_array($reqHost, ['localhost', '127.0.0.1', '::1'], true)
            && strpos($reqHost, '-amardip1.vercel.app') === false
        ) {
            return 'https://' . $reqHost;
        }

        return 'https://adnews.vercel.app';
    }
}

if (!function_exists('nh_seo_url')) {
    function nh_seo_url(string $path = ''): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        $clean = preg_replace('#^/?new/#i', '', $path);
        $clean = ltrim((string)$clean, '/');
        return nh_seo_origin() . '/' . $clean;
    }
}

if (!function_exists('nh_seo_excerpt')) {
    function nh_seo_excerpt(string $rawText, int $maxLen = 160, string $fallback = 'Read verified breaking news, national updates, business, technology, and global coverage on NewsHub India.'): string
    {
        $plain = strip_tags($rawText);
        $plain = html_entity_decode($plain, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = trim((string)preg_replace('/\s+/u', ' ', $plain));
        if ($plain === '') {
            return $fallback;
        }
        if (function_exists('mb_strlen') && function_exists('mb_substr')) {
            if (mb_strlen($plain, 'UTF-8') <= $maxLen) {
                return $plain;
            }
            $slice = mb_substr($plain, 0, $maxLen - 3, 'UTF-8');
            $lastSpace = mb_strrpos($slice, ' ', 0, 'UTF-8');
            if ($lastSpace !== false && $lastSpace > (int)($maxLen * 0.6)) {
                $slice = mb_substr($slice, 0, $lastSpace, 'UTF-8');
            }
            return rtrim($slice, " \t\n\r.,;:-") . '...';
        }
        if (strlen($plain) <= $maxLen) {
            return $plain;
        }
        return rtrim(substr($plain, 0, $maxLen - 3)) . '...';
    }
}

if (!function_exists('nh_seo_resolve_image')) {
    function nh_seo_resolve_image(string $rawImage = ''): array
    {
        $bannerUrl = nh_seo_url('assets/images/og-banner.png');
        $rawImage = trim($rawImage);
        if ($rawImage === '' || stripos($rawImage, 'news-fallback.svg') !== false || preg_match('/\.svg(\?.*)?$/i', $rawImage)) {
            return ['url' => $bannerUrl, 'is_banner' => true];
        }

        if (preg_match('#^https?://#i', $rawImage)) {
            $host = strtolower((string)parse_url($rawImage, PHP_URL_HOST));
            if ($host !== '' && !in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
                $secure = preg_replace('#^http://#i', 'https://', $rawImage);
                return ['url' => $secure, 'is_banner' => false];
            }
            return ['url' => $bannerUrl, 'is_banner' => true];
        }

        $clean = ltrim((string)preg_replace('#^/?new/#i', '', $rawImage), '/');
        if ($clean === '') {
            return ['url' => $bannerUrl, 'is_banner' => true];
        }

        $appRoot = dirname(__DIR__);
        $localPath = null;
        if (strpos($clean, '/') === false) {
            foreach (['uploads/news/', 'uploads/articles/', 'assets/images/'] as $dir) {
                if (is_file($appRoot . '/' . $dir . $clean)) {
                    $localPath = $dir . $clean;
                    break;
                }
            }
        } elseif (is_file($appRoot . '/' . $clean)) {
            $localPath = $clean;
        } else {
            $base = basename($clean);
            foreach (['uploads/news/', 'uploads/articles/', 'assets/images/'] as $dir) {
                if (is_file($appRoot . '/' . $dir . $base)) {
                    $localPath = $dir . $base;
                    break;
                }
            }
        }

        if ($localPath !== null && !preg_match('/\.svg$/i', $localPath)) {
            return ['url' => nh_seo_url($localPath), 'is_banner' => false];
        }

        return ['url' => $bannerUrl, 'is_banner' => true];
    }
}

if (!function_exists('nh_render_seo_meta')) {
    /**
     * Render default or dynamic SEO, Favicon, Open Graph & Twitter Card tags inside <head>.
     */
    function nh_render_seo_meta(array $opts = []): string
    {
        $title = trim((string)($opts['title'] ?? 'NewsHub India — Verified Journalism & Real-Time Updates'));
        $description = nh_seo_excerpt((string)($opts['description'] ?? ''), 160);
        $type = trim((string)($opts['type'] ?? 'website'));
        $siteName = trim((string)($opts['site_name'] ?? 'NewsHub India'));

        $reqPath = (string)($_SERVER['REQUEST_URI'] ?? '');
        $defaultUrl = $reqPath !== '' ? nh_seo_url(parse_url($reqPath, PHP_URL_PATH) ?: '') : nh_seo_origin() . '/';
        $url = trim((string)($opts['url'] ?? $defaultUrl));
        if (!preg_match('#^https?://#i', $url)) {
            $url = nh_seo_url($url);
        }

        $imgInfo = nh_seo_resolve_image((string)($opts['image'] ?? ''));
        $imageUrl = $imgInfo['url'];
        $imageAlt = trim((string)($opts['image_alt'] ?? $title));

        $faviconHref = function_exists('app_url') ? app_url('assets/images/favicon.png') : '/assets/images/favicon.png';
        $appleHref = function_exists('app_url') ? app_url('assets/images/apple-touch-icon.png') : '/assets/images/apple-touch-icon.png';

        $lines = [
            '<meta name="description" content="' . nh_seo_esc($description) . '">',
            '<link rel="canonical" href="' . nh_seo_esc($url) . '">',
            '<meta name="theme-color" content="#134E5E">',
            '<link rel="icon" type="image/png" sizes="64x64" href="' . nh_seo_esc($faviconHref) . '">',
            '<link rel="shortcut icon" type="image/png" href="' . nh_seo_esc($faviconHref) . '">',
            '<link rel="apple-touch-icon" sizes="180x180" href="' . nh_seo_esc($appleHref) . '">',
            '<meta property="og:type" content="' . nh_seo_esc($type) . '">',
            '<meta property="og:site_name" content="' . nh_seo_esc($siteName) . '">',
            '<meta property="og:locale" content="en_IN">',
            '<meta property="og:title" content="' . nh_seo_esc($title) . '">',
            '<meta property="og:description" content="' . nh_seo_esc($description) . '">',
            '<meta property="og:url" content="' . nh_seo_esc($url) . '">',
            '<meta property="og:image" content="' . nh_seo_esc($imageUrl) . '">',
            '<meta property="og:image:secure_url" content="' . nh_seo_esc($imageUrl) . '">',
            '<meta property="og:image:alt" content="' . nh_seo_esc($imageAlt) . '">',
        ];

        if ($imgInfo['is_banner']) {
            $lines[] = '<meta property="og:image:width" content="1200">';
            $lines[] = '<meta property="og:image:height" content="630">';
        } elseif (!empty($opts['image_width']) && !empty($opts['image_height'])) {
            $lines[] = '<meta property="og:image:width" content="' . (int)$opts['image_width'] . '">';
            $lines[] = '<meta property="og:image:height" content="' . (int)$opts['image_height'] . '">';
        }

        if ($type === 'article') {
            if (!empty($opts['published_time'])) {
                $lines[] = '<meta property="article:published_time" content="' . nh_seo_esc($opts['published_time']) . '">';
            }
            if (!empty($opts['section'])) {
                $lines[] = '<meta property="article:section" content="' . nh_seo_esc($opts['section']) . '">';
            }
        }

        $lines[] = '<meta name="twitter:card" content="summary_large_image">';
        $lines[] = '<meta name="twitter:title" content="' . nh_seo_esc($title) . '">';
        $lines[] = '<meta name="twitter:description" content="' . nh_seo_esc($description) . '">';
        $lines[] = '<meta name="twitter:image" content="' . nh_seo_esc($imageUrl) . '">';

        return "    " . implode("\n    ", $lines) . "\n" . nh_render_vercel_analytics();
    }
}

if (!function_exists('nh_render_vercel_analytics')) {
    /**
     * Render official Vercel Web Analytics snippet once per page when deployed on Vercel.
     */
    function nh_render_vercel_analytics(): string
    {
        if (defined('NH_VERCEL_ANALYTICS_RENDERED')) {
            return '';
        }
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        $isVercel = ((string)(getenv('VERCEL') ?: '') !== '') || (strpos($host, 'vercel.app') !== false);
        if (!$isVercel) {
            return '';
        }
        define('NH_VERCEL_ANALYTICS_RENDERED', true);
        return "    <script>\n"
            . "        window.va = window.va || function () { (window.vaq = window.vaq || []).push(arguments); };\n"
            . "    </script>\n"
            . "    <script defer src=\"/_vercel/insights/script.js\"></script>\n";
    }
}
