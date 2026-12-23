<?php
/**
 * Automated Daily Real News Aggregator & Digest Notifier
 *
 * Fetches verified live headlines from curated RSS feeds across all NewsHub categories,
 * deduplicates against existing stories, publishes 10+ fresh articles per run, creates
 * real-time in-app notifications, and emails a single branded Daily Briefing digest to
 * opted-in readers matching their favorite categories.
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/mail.php';

if (!function_exists('ensure_auto_news_schema')) {
    function ensure_auto_news_schema(mysqli $conn): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        if (!column_exists($conn, 'news', 'source_url')) {
            @$conn->query("ALTER TABLE news ADD COLUMN source_url VARCHAR(512) NULL");
        }
        if (!column_exists($conn, 'news', 'source_name')) {
            @$conn->query("ALTER TABLE news ADD COLUMN source_name VARCHAR(100) NULL");
        }
        if (!column_exists($conn, 'news', 'source_hash')) {
            @$conn->query("ALTER TABLE news ADD COLUMN source_hash CHAR(64) NULL");
            @$conn->query("ALTER TABLE news ADD INDEX idx_news_source_hash (source_hash)");
        }

        if (!table_exists($conn, 'auto_news_logs')) {
            @$conn->query("
                CREATE TABLE IF NOT EXISTS auto_news_logs (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    run_key VARCHAR(64) NOT NULL,
                    trigger_source VARCHAR(32) NOT NULL DEFAULT 'vercel_schedule',
                    fetched_count INT NOT NULL DEFAULT 0,
                    published_count INT NOT NULL DEFAULT 0,
                    skipped_duplicates INT NOT NULL DEFAULT 0,
                    notified_users INT NOT NULL DEFAULT 0,
                    emailed_users INT NOT NULL DEFAULT 0,
                    status VARCHAR(24) NOT NULL DEFAULT 'success',
                    details_json TEXT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_auto_news_run_key (run_key),
                    INDEX idx_auto_news_created (created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    }
}

if (!function_exists('nh_auto_news_feeds')) {
    /**
     * Curated real-world RSS feeds mapped cleanly to NewsHub's 9 canonical categories.
     */
    function nh_auto_news_feeds(): array
    {
        return [
            [
                'category' => 'World',
                'source'   => 'BBC World',
                'url'      => 'https://feeds.bbci.co.uk/news/world/rss.xml',
            ],
            [
                'category' => 'Politics',
                'source'   => 'The Hindu',
                'url'      => 'https://www.thehindu.com/news/national/feeder/default.rss',
            ],
            [
                'category' => 'Business',
                'source'   => 'BBC Business',
                'url'      => 'https://feeds.bbci.co.uk/news/business/rss.xml',
            ],
            [
                'category' => 'Technology',
                'source'   => 'BBC Technology',
                'url'      => 'https://feeds.bbci.co.uk/news/technology/rss.xml',
            ],
            [
                'category' => 'Science',
                'source'   => 'BBC Science',
                'url'      => 'https://feeds.bbci.co.uk/news/science_and_environment/rss.xml',
            ],
            [
                'category' => 'Health',
                'source'   => 'BBC Health',
                'url'      => 'https://feeds.bbci.co.uk/news/health/rss.xml',
            ],
            [
                'category' => 'Sports',
                'source'   => 'NDTV Sports',
                'url'      => 'https://feeds.feedburner.com/ndtvsports-latest',
            ],
            [
                'category' => 'Entertainment',
                'source'   => 'Times of India',
                'url'      => 'https://timesofindia.indiatimes.com/rssfeeds/1081479906.cms',
            ],
            [
                'category' => 'Environment',
                'source'   => 'Mongabay',
                'url'      => 'https://news.mongabay.com/feed/',
            ],
            [
                'category' => 'World',
                'source'   => 'NDTV Top Stories',
                'url'      => 'https://feeds.feedburner.com/ndtvnews-top-stories',
            ],
            [
                'category' => 'Politics',
                'source'   => 'NDTV India',
                'url'      => 'https://feeds.feedburner.com/ndtvnews-india-news',
            ],
            [
                'category' => 'Business',
                'source'   => 'NDTV Profit',
                'url'      => 'https://feeds.feedburner.com/ndtvprofit-latest',
            ],
            [
                'category' => 'Sports',
                'source'   => 'BBC Sport',
                'url'      => 'https://feeds.bbci.co.uk/sport/rss.xml',
            ],
            [
                'category' => 'Entertainment',
                'source'   => 'BBC Entertainment',
                'url'      => 'https://feeds.bbci.co.uk/news/entertainment_and_arts/rss.xml',
            ],
        ];
    }
}

if (!function_exists('nh_auto_news_curl_handle')) {
    function nh_auto_news_curl_handle(string $url, int $timeout = 8)
    {
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 4,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/rss+xml, application/xml, text/xml;q=0.9, */*;q=0.8',
                'User-Agent: Mozilla/5.0 (compatible; NewsHubIndiaBot/1.0)',
            ],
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

        curl_setopt_array($ch, $opts);
        return $ch;
    }
}

if (!function_exists('nh_auto_news_fetch_feeds_multi')) {
    /**
     * Fetch all RSS feeds in parallel via curl_multi so 14 sources finish in ~1-2s.
     */
    function nh_auto_news_fetch_feeds_multi(array $feeds, int $timeout = 8): array
    {
        if (!function_exists('curl_init') || empty($feeds)) {
            return [];
        }
        if (!function_exists('curl_multi_init')) {
            $out = [];
            foreach ($feeds as $idx => $feed) {
                $ch = nh_auto_news_curl_handle((string)$feed['url'], $timeout);
                $body = curl_exec($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                $out[$idx] = (is_string($body) && $code >= 200 && $code < 300) ? $body : '';
            }
            return $out;
        }

        $mh = curl_multi_init();
        $handles = [];
        foreach ($feeds as $idx => $feed) {
            $ch = nh_auto_news_curl_handle((string)$feed['url'], $timeout);
            $handles[$idx] = $ch;
            curl_multi_add_handle($mh, $ch);
        }

        $running = null;
        do {
            $status = curl_multi_exec($mh, $running);
            if ($running > 0) {
                curl_multi_select($mh, 0.2);
            }
        } while ($running > 0 && $status === CURLM_OK);

        $out = [];
        foreach ($handles as $idx => $ch) {
            $body = curl_multi_getcontent($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $out[$idx] = (is_string($body) && $code >= 200 && $code < 300) ? $body : '';
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
        return $out;
    }
}

if (!function_exists('nh_auto_news_clean_url')) {
    function nh_auto_news_clean_url(string $url): string
    {
        $url = trim($url);
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return '';
        }
        $parts = @parse_url($url);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return '';
        }
        $scheme = strtolower((string)$parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return '';
        }
        $clean = $scheme . '://' . $parts['host'] . ($parts['path'] ?? '');
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $q);
            foreach (array_keys($q) as $k) {
                if (preg_match('/^(utm_|at_medium|at_campaign|fbclid|gclid|ocid)/i', (string)$k)) {
                    unset($q[$k]);
                }
            }
            if (!empty($q)) {
                $clean .= '?' . http_build_query($q);
            }
        }
        return $clean;
    }
}

if (!function_exists('nh_auto_news_extract_image')) {
    function nh_auto_news_extract_image(SimpleXMLElement $item): string
    {
        $img = '';
        if (isset($item->enclosure['url'])) {
            $type = strtolower((string)($item->enclosure['type'] ?? ''));
            if ($type === '' || strpos($type, 'image/') === 0) {
                $img = (string)$item->enclosure['url'];
            }
        }
        if ($img === '') {
            $media = $item->children('http://search.yahoo.com/mrss/');
            if (isset($media->content)) {
                foreach ($media->content as $mc) {
                    $attrs = $mc->attributes();
                    if (!empty($attrs['url'])) {
                        $img = (string)$attrs['url'];
                        break;
                    }
                }
            }
            if ($img === '' && isset($media->thumbnail)) {
                $attrs = $media->thumbnail->attributes();
                if (!empty($attrs['url'])) {
                    $img = (string)$attrs['url'];
                }
            }
        }
        if ($img === '') {
            $rawDesc = (string)$item->description;
            $contentNs = $item->children('http://purl.org/rss/1.0/modules/content/');
            $rawEncoded = isset($contentNs->encoded) ? (string)$contentNs->encoded : '';
            if (preg_match('/<img[^>]+src=["\'](https?:\/\/[^"\']+)["\']/i', $rawDesc . ' ' . $rawEncoded, $m)) {
                $img = $m[1];
            }
        }

        $img = trim(html_entity_decode($img, ENT_QUOTES, 'UTF-8'));
        if ($img === '' || !filter_var($img, FILTER_VALIDATE_URL)) {
            return '';
        }
        if (stripos($img, 'http://') === 0) {
            $img = 'https://' . substr($img, 7);
        }
        // Upgrade BBC 240px thumbnails to crisp 976px editorial cards
        if (strpos($img, 'ichef.bbci.co.uk/ace/standard/240/') !== false) {
            $img = str_replace('/ace/standard/240/', '/ace/standard/976/', $img);
        }
        if (strlen($img) > 250) {
            $noQuery = strtok($img, '?');
            $img = ($noQuery && strlen($noQuery) <= 250) ? $noQuery : '';
        }
        return $img;
    }
}

if (!function_exists('nh_auto_news_clean_text')) {
    function nh_auto_news_clean_text(string $raw): string
    {
        $raw = preg_replace('/<script\b[^>]*>.*?<\/script>/is', ' ', $raw);
        $raw = preg_replace('/<style\b[^>]*>.*?<\/style>/is', ' ', $raw);
        $raw = str_replace(['</p>', '<br>', '<br/>', '<br />', '</li>'], "\n", $raw);
        $text = strip_tags($raw);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+/", ' ', $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);
        return trim((string)$text);
    }
}

if (!function_exists('nh_parse_rss_feed_items')) {
    function nh_parse_rss_feed_items(array $feedMeta, string $xmlRaw, int $maxPerFeed = 8): array
    {
        if ($xmlRaw === '') {
            return [];
        }

        libxml_use_internal_errors(true);
        $xml = @simplexml_load_string($xmlRaw, 'SimpleXMLElement', LIBXML_NOCDATA);
        libxml_clear_errors();
        if (!$xml || !isset($xml->channel->item)) {
            return [];
        }

        $items = [];
        $cutoff = time() - (7 * 86400);
        foreach ($xml->channel->item as $it) {
            if (count($items) >= $maxPerFeed) {
                break;
            }
            $title = nh_auto_news_clean_text((string)$it->title);
            $link  = nh_auto_news_clean_url((string)$it->link);
            if ($title === '' || mb_strlen($title) < 18 || $link === '') {
                continue;
            }
            // Skip promotional shopping/deal posts
            if (preg_match('/\b(flipkart|amazon\s+sale|big\s+billion\s+days|best\s+deals|discount\s+code|coupon)\b/i', $title)) {
                continue;
            }

            $pubTs = strtotime((string)$it->pubDate);
            if ($pubTs !== false && $pubTs < $cutoff) {
                continue;
            }
            $pubDateSql = ($pubTs !== false && $pubTs <= time() + 3600)
                ? date('Y-m-d H:i:s', $pubTs)
                : date('Y-m-d H:i:s');

            $desc = nh_auto_news_clean_text((string)$it->description);
            $contentNs = $it->children('http://purl.org/rss/1.0/modules/content/');
            $encoded = isset($contentNs->encoded) ? nh_auto_news_clean_text((string)$contentNs->encoded) : '';

            $bodyText = mb_strlen($encoded) > mb_strlen($desc) ? $encoded : $desc;
            if (mb_strlen($bodyText) < 40) {
                continue;
            }

            $img = nh_auto_news_extract_image($it);
            if ($img === '') {
                continue;
            }

            $excerpt = mb_substr(preg_replace('/\s+/', ' ', $desc !== '' ? $desc : $bodyText), 0, 210);
            if (mb_strlen($excerpt) >= 205) {
                $excerpt .= '...';
            }

            $formattedContent = $bodyText . "\n\n"
                . "Key Details & Attribution\n"
                . "• Category: " . $feedMeta['category'] . "\n"
                . "• Reported Source: " . $feedMeta['source'] . "\n"
                . "• Published: " . date('M d, Y h:i A', strtotime($pubDateSql)) . " IST";

            $items[] = [
                'title'          => mb_substr($title, 0, 240),
                'category'       => $feedMeta['category'],
                'source_name'    => $feedMeta['source'],
                'source_url'     => mb_substr($link, 0, 500),
                'source_hash'    => hash('sha256', $link),
                'image'          => $img,
                'short_desc'     => $excerpt,
                'summary'        => $excerpt,
                'content'        => $formattedContent,
                'published_date' => $pubDateSql,
                'tags'           => $feedMeta['category'] . ', ' . $feedMeta['source'] . ', Daily Wire',
            ];
        }

        return $items;
    }
}

if (!function_exists('nh_dispatch_auto_news_notifications')) {
    /**
     * Create per-article in-app notifications and send ONE personalized Daily Briefing
     * digest email per subscribed reader for all newly imported stories.
     */
    function nh_dispatch_auto_news_notifications(mysqli $conn, array $articleIds, bool $sendEmailDigest = true): array
    {
        $stats = [
            'notified_users'        => 0,
            'notifications_created' => 0,
            'emailed_users'         => 0,
            'email_failures'        => 0,
        ];

        $ids = array_values(array_unique(array_filter(array_map('intval', $articleIds), fn($id) => $id > 0)));
        if (empty($ids)) {
            return $stats;
        }

        ensure_user_preferences_columns($conn);

        $inList = implode(',', $ids);
        $articles = [];
        $nRes = $conn->query("
            SELECT id, title, category, short_desc, content, image, source_name, created_at
            FROM news
            WHERE id IN ({$inList}) AND status = 'published'
            ORDER BY FIELD(id, {$inList})
        ");
        while ($nRes && ($row = $nRes->fetch_assoc())) {
            $articles[] = $row;
        }
        if (empty($articles)) {
            return $stats;
        }

        $alreadyNotified = [];
        if (table_exists($conn, 'notifications')) {
            $chkRes = $conn->query("SELECT user_id, news_id FROM notifications WHERE news_id IN ({$inList})");
            while ($chkRes && ($cr = $chkRes->fetch_assoc())) {
                $alreadyNotified[(int)$cr['user_id'] . ':' . (int)$cr['news_id']] = true;
            }
        }

        $insNotif = table_exists($conn, 'notifications')
            ? $conn->prepare("INSERT INTO notifications (user_id, news_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, ?, 'new_news', 0, NOW())")
            : null;

        $uRes = $conn->query("SELECT id, name, email, favorite_categories, email_alerts, is_subscribed, notification_mode, in_app_alerts FROM users");
        if (!$uRes) {
            if ($insNotif) {
                $insNotif->close();
            }
            return $stats;
        }

        @set_time_limit(180);

        while ($u = $uRes->fetch_assoc()) {
            $uid = (int)$u['id'];
            $mode = strtolower(trim((string)($u['notification_mode'] ?? 'digest')));
            if (!in_array($mode, ['digest', 'instant', 'off'], true)) {
                $mode = 'digest';
            }
            if ($mode === 'off') {
                continue;
            }
            $wantsInApp = !isset($u['in_app_alerts']) || ((int)$u['in_app_alerts'] === 1);

            $favRaw = trim((string)($u['favorite_categories'] ?? ''));
            $favs = $favRaw !== '' ? json_decode($favRaw, true) : [];
            $hasExplicitFavs = is_array($favs) && count($favs) > 0;
            $favLower = $hasExplicitFavs ? array_map(fn($c) => strtolower(trim((string)$c)), $favs) : [];

            $matchedForUser = [];
            foreach ($articles as $art) {
                $nid = (int)$art['id'];
                if (isset($alreadyNotified[$uid . ':' . $nid])) {
                    continue;
                }
                $catLower = strtolower(trim((string)($art['category'] ?? 'General')));
                $matches = !$hasExplicitFavs || in_array('all', $favLower, true) || in_array($catLower, $favLower, true);
                if (!$matches) {
                    continue;
                }
                $matchedForUser[] = $art;
            }

            if (empty($matchedForUser)) {
                continue;
            }

            $countMatched = count($matchedForUser);
            $createdForUser = 0;

            if ($insNotif && $wantsInApp) {
                if ($mode === 'instant' && $countMatched <= 3) {
                    foreach ($matchedForUser as $art) {
                        $nid = (int)$art['id'];
                        $notifTitle = "New in {$art['category']}: " . mb_substr((string)$art['title'], 0, 88);
                        $notifMsg = trim((string)($art['short_desc'] ?? '')) !== ''
                            ? mb_substr((string)$art['short_desc'], 0, 160)
                            : mb_substr(strip_tags((string)$art['content']), 0, 160);
                        $insNotif->bind_param('iiss', $uid, $nid, $notifTitle, $notifMsg);
                        if ($insNotif->execute()) {
                            $stats['notifications_created']++;
                            $createdForUser++;
                        }
                    }
                } else {
                    // Bundled digest notification: 1 clean summary alert instead of flooding 10-12 separate ones
                    $lead = $matchedForUser[0];
                    $leadId = (int)$lead['id'];
                    $catsList = array_values(array_unique(array_map(fn($a) => (string)$a['category'], $matchedForUser)));
                    $catsPreview = implode(', ', array_slice($catsList, 0, 3))
                        . (count($catsList) > 3 ? ' & ' . (count($catsList) - 3) . ' more' : '');
                    $notifTitle = $countMatched === 1
                        ? "New in {$lead['category']}: " . mb_substr((string)$lead['title'], 0, 88)
                        : "Daily Briefing: {$countMatched} Fresh Stories ({$catsPreview})";
                    $notifMsg = $countMatched === 1
                        ? (trim((string)($lead['short_desc'] ?? '')) !== '' ? mb_substr((string)$lead['short_desc'], 0, 160) : mb_substr(strip_tags((string)$lead['content']), 0, 160))
                        : ('Top pick: ' . mb_substr((string)$lead['title'], 0, 95) . ' (+' . ($countMatched - 1) . ' more today)');
                    $insNotif->bind_param('iiss', $uid, $leadId, $notifTitle, $notifMsg);
                    if ($insNotif->execute()) {
                        $stats['notifications_created']++;
                        $createdForUser++;
                    }
                }
            }

            $wantsEmail = $sendEmailDigest
                && ((int)($u['email_alerts'] ?? 1) === 1)
                && ((int)($u['is_subscribed'] ?? 1) === 1);

            if ($createdForUser > 0 || $wantsEmail) {
                $stats['notified_users']++;
            }

            if ($wantsEmail && !empty($u['email']) && filter_var($u['email'], FILTER_VALIDATE_EMAIL)) {
                $uName = trim((string)($u['name'] ?? 'Reader')) ?: 'Reader';
                $cardsHtml = '';

                foreach (array_slice($matchedForUser, 0, 15) as $idx => $item) {
                    $artUrl = e(app_full_url('article.php?id=' . (int)$item['id']));
                    $catLabel = e((string)$item['category']);
                    $srcLabel = e((string)($item['source_name'] ?: 'NewsHub Wire'));
                    $titleTxt = e((string)$item['title']);
                    $descSrc  = trim((string)($item['short_desc'] ?? '')) !== ''
                        ? (string)$item['short_desc']
                        : strip_tags((string)$item['content']);
                    $descTxt  = e(mb_substr(preg_replace('/\s+/', ' ', $descSrc), 0, 145) . '...');

                    $imgHtml = '';
                    $rawImg = trim((string)($item['image'] ?? ''));
                    if ($rawImg !== '' && preg_match('#^https?://#i', $rawImg)) {
                        $safeImg = e($rawImg);
                        $imgHtml = "<td width='108' valign='top' style='padding-right:12px;'>
                            <a href='{$artUrl}' style='display:block;'>
                                <img src='{$safeImg}' alt='' width='100' height='74' style='width:100px;height:74px;object-fit:cover;border-radius:10px;display:block;border:1px solid #d8e9dc;'>
                            </a>
                        </td>";
                    }

                    $num = $idx + 1;
                    $cardsHtml .= "
                    <div style='background:#ffffff;border:1px solid #dcece0;border-radius:12px;padding:12px;margin-bottom:12px;'>
                        <table width='100%' cellpadding='0' cellspacing='0' border='0'>
                            <tr>
                                {$imgHtml}
                                <td valign='top'>
                                    <div style='font-size:11px;font-weight:700;color:#2E8B57;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:4px;'>
                                        #{$num} &bull; {$catLabel} &bull; {$srcLabel}
                                    </div>
                                    <a href='{$artUrl}' style='display:block;font-size:15px;font-weight:800;color:#134E5E;text-decoration:none;line-height:1.35;margin-bottom:5px;'>
                                        {$titleTxt}
                                    </a>
                                    <div style='font-size:12.5px;color:#4a636d;line-height:1.45;'>{$descTxt}</div>
                                </td>
                            </tr>
                        </table>
                    </div>";
                }

                $bodyHtml = "<p style='margin:0 0 14px;color:#1f3b44;'>Here is your curated NewsHub Daily Briefing with <strong>{$countMatched} fresh real-world stor" . ($countMatched === 1 ? 'y' : 'ies') . "</strong> matching your feed preferences:</p>" . $cardsHtml;

                $digestHtml = nh_build_branded_email_html([
                    'badge'     => 'Daily Real News Briefing',
                    'headline'  => date('M d, Y') . ' — ' . $countMatched . ' Top Stories for You',
                    'greeting'  => 'Good day ' . $uName . ',',
                    'body_html' => $bodyHtml,
                    'meta'      => [
                        'Stories' => $countMatched . ' New',
                        'Edition' => date('d M Y') . ' IST',
                    ],
                    'cta_label' => 'Open NewsHub Feed',
                    'cta_url'   => app_full_url('index.php'),
                ]);

                $subject = "NewsHub Daily Briefing (" . date('M d') . ") — {$countMatched} Top Real Stories";
                $mailRes = send_app_email($u['email'], $uName, $subject, $digestHtml);
                if (!empty($mailRes['success'])) {
                    $stats['emailed_users']++;
                } else {
                    $stats['email_failures']++;
                }
            }
        }

        if ($insNotif) {
            $insNotif->close();
        }

        return $stats;
    }
}

if (!function_exists('nh_run_auto_news_sync')) {
    /**
     * Fetch live RSS news across categories, insert unique stories, and notify users.
     */
    function nh_run_auto_news_sync(mysqli $conn, array $options = []): array
    {
        ensure_auto_news_schema($conn);

        $targetCount     = max(1, min(25, (int)($options['limit'] ?? 12)));
        $triggerSource   = trim((string)($options['trigger'] ?? 'vercel_schedule')) ?: 'vercel_schedule';
        $sendEmailDigest = array_key_exists('send_email', $options) ? (bool)$options['send_email'] : true;
        $forceRun        = !empty($options['force']);
        $todayKey        = date('Y-m-d');

        // Idempotent guard for automated daily schedule so retries don't double-import or double-email
        if (!$forceRun && $triggerSource === 'vercel_schedule') {
            $todayAutoRes = $conn->query("
                SELECT COUNT(*) AS cnt
                FROM news
                WHERE source_hash IS NOT NULL
                  AND DATE(created_at) = CURDATE()
            ");
            $todayAutoCount = (int)($todayAutoRes ? ($todayAutoRes->fetch_assoc()['cnt'] ?? 0) : 0);
            if ($todayAutoCount >= 10) {
                return [
                    'success'            => true,
                    'skipped_daily_cap'  => true,
                    'message'            => "Already synced {$todayAutoCount} auto-news stories today ({$todayKey}).",
                    'fetched_count'      => 0,
                    'published_count'    => 0,
                    'skipped_duplicates' => 0,
                    'notified_users'     => 0,
                    'emailed_users'      => 0,
                    'articles'           => [],
                ];
            }
        }

        $feeds = nh_auto_news_feeds();
        $rawFeeds = nh_auto_news_fetch_feeds_multi($feeds, 8);
        $buckets = [];
        $fetchedTotal = 0;

        foreach ($feeds as $idx => $feed) {
            $xmlRaw = (string)($rawFeeds[$idx] ?? '');
            $items = nh_parse_rss_feed_items($feed, $xmlRaw, 6);
            $fetchedTotal += count($items);
            if (!empty($items)) {
                $cat = $feed['category'];
                if (!isset($buckets[$cat])) {
                    $buckets[$cat] = [];
                }
                foreach ($items as $it) {
                    $buckets[$cat][] = $it;
                }
            }
        }

        // Round-robin across categories so the daily 10+ batch covers every section evenly
        $orderedCandidates = [];
        $catKeys = array_keys($buckets);
        $round = 0;
        while (count($orderedCandidates) < ($targetCount * 3) && !empty($catKeys)) {
            $addedThisRound = false;
            foreach ($catKeys as $ck) {
                if (isset($buckets[$ck][$round])) {
                    $orderedCandidates[] = $buckets[$ck][$round];
                    $addedThisRound = true;
                }
            }
            if (!$addedThisRound) {
                break;
            }
            $round++;
        }

        $checkHashStmt  = $conn->prepare("SELECT id FROM news WHERE source_hash = ? LIMIT 1");
        $checkTitleStmt = $conn->prepare("SELECT id FROM news WHERE LOWER(TRIM(title)) = LOWER(TRIM(?)) LIMIT 1");
        $insertStmt     = $conn->prepare("
            INSERT INTO news (
                title, content, summary, short_desc, category, image, image_url,
                tags, source_name, source_url, source_hash,
                status, published_date, approved_at, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'published', ?, NOW(), NOW())
        ");

        $insertedIds = [];
        $insertedArticles = [];
        $skippedDuplicates = 0;
        $seenBatchHashes = [];
        $seenBatchTitles = [];

        foreach ($orderedCandidates as $item) {
            if (count($insertedIds) >= $targetCount) {
                break;
            }

            $hashKey = (string)$item['source_hash'];
            $titleKey = strtolower(trim((string)$item['title']));
            if (isset($seenBatchHashes[$hashKey]) || isset($seenBatchTitles[$titleKey])) {
                $skippedDuplicates++;
                continue;
            }
            $seenBatchHashes[$hashKey] = true;
            $seenBatchTitles[$titleKey] = true;

            $exists = false;
            if ($checkHashStmt) {
                $checkHashStmt->bind_param('s', $hashKey);
                $checkHashStmt->execute();
                if ($checkHashStmt->get_result()->num_rows > 0) {
                    $exists = true;
                }
            }
            if (!$exists && $checkTitleStmt) {
                $checkTitleStmt->bind_param('s', $item['title']);
                $checkTitleStmt->execute();
                if ($checkTitleStmt->get_result()->num_rows > 0) {
                    $exists = true;
                }
            }
            if ($exists) {
                $skippedDuplicates++;
                continue;
            }

            if ($insertStmt) {
                $insertStmt->bind_param(
                    'ssssssssssss',
                    $item['title'],
                    $item['content'],
                    $item['summary'],
                    $item['short_desc'],
                    $item['category'],
                    $item['image'],
                    $item['image'],
                    $item['tags'],
                    $item['source_name'],
                    $item['source_url'],
                    $item['source_hash'],
                    $item['published_date']
                );
                if ($insertStmt->execute()) {
                    $newId = (int)$insertStmt->insert_id;
                    $insertedIds[] = $newId;
                    $insertedArticles[] = [
                        'id'       => $newId,
                        'title'    => $item['title'],
                        'category' => $item['category'],
                        'source'   => $item['source_name'],
                    ];
                }
            }
        }

        if ($checkHashStmt) {
            $checkHashStmt->close();
        }
        if ($checkTitleStmt) {
            $checkTitleStmt->close();
        }
        if ($insertStmt) {
            $insertStmt->close();
        }

        $notifySummary = nh_dispatch_auto_news_notifications($conn, $insertedIds, $sendEmailDigest);
        $publishedCount = count($insertedIds);
        $status = $publishedCount > 0 ? 'success' : ($fetchedTotal > 0 ? 'no_new_items' : 'failed');

        $detailsJson = json_encode([
            'target_count' => $targetCount,
            'send_email'   => $sendEmailDigest,
            'articles'     => $insertedArticles,
        ]);

        if ($logStmt = $conn->prepare("
            INSERT INTO auto_news_logs (
                run_key, trigger_source, fetched_count, published_count, skipped_duplicates,
                notified_users, emailed_users, status, details_json
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ")) {
            $runKey = $todayKey . '_' . substr(bin2hex(random_bytes(4)), 0, 8);
            $logStmt->bind_param(
                'ssiiiiiss',
                $runKey,
                $triggerSource,
                $fetchedTotal,
                $publishedCount,
                $skippedDuplicates,
                $notifySummary['notified_users'],
                $notifySummary['emailed_users'],
                $status,
                $detailsJson
            );
            $logStmt->execute();
            $logStmt->close();
        }

        return [
            'success'               => ($status !== 'failed'),
            'skipped_daily_cap'     => false,
            'message'               => $publishedCount > 0
                ? "Published {$publishedCount} real news articles, notified {$notifySummary['notified_users']} reader(s), and emailed {$notifySummary['emailed_users']} digest(s)."
                : ($fetchedTotal > 0 ? 'Feeds checked cleanly; all recent headlines were already published.' : 'Could not fetch any RSS items right now.'),
            'fetched_count'         => $fetchedTotal,
            'published_count'       => $publishedCount,
            'skipped_duplicates'    => $skippedDuplicates,
            'notified_users'        => $notifySummary['notified_users'],
            'notifications_created' => $notifySummary['notifications_created'],
            'emailed_users'         => $notifySummary['emailed_users'],
            'email_failures'        => $notifySummary['email_failures'],
            'articles'              => $insertedArticles,
        ];
    }
}
