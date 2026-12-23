<?php
/**
 * Centralized Mailer Configuration (Resend API + PHPMailer SMTP Fallback)
 *
 * Reads RESEND_API_KEY and SMTP settings from environment variables first,
 * then falls back to protected `config/mail_credentials.php`.
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$autoloadPath = dirname(__DIR__) . '/vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}

if (!function_exists('get_mailer_config')) {
    function get_mailer_config()
    {
        $fileCfg = [];
        $credFile = __DIR__ . '/mail_credentials.php';
        if (file_exists($credFile)) {
            $loaded = require $credFile;
            if (is_array($loaded)) {
                $fileCfg = $loaded;
            }
        }

        $resendKey  = trim((string)(getenv('RESEND_API_KEY') ?: ($fileCfg['resend_api_key'] ?? '')));
        $resendFrom = trim((string)(getenv('RESEND_FROM_EMAIL') ?: ($fileCfg['resend_from_email'] ?? '')));
        $smtpHost = getenv('SMTP_HOST') ?: ($fileCfg['smtp_host'] ?? 'smtp.gmail.com');
        $smtpPort = (int)(getenv('SMTP_PORT') ?: ($fileCfg['smtp_port'] ?? 587));
        $smtpEnc  = strtolower(trim((string)(getenv('SMTP_ENCRYPTION') ?: ($fileCfg['smtp_encryption'] ?? 'tls'))));
        $smtpUser = trim((string)(getenv('SMTP_USER') ?: ($fileCfg['smtp_user'] ?? '')));
        $smtpPass = (string)(getenv('SMTP_PASS') ?: ($fileCfg['smtp_pass'] ?? ''));
        $fromEmail = trim((string)(getenv('SMTP_FROM_EMAIL') ?: ($fileCfg['from_email'] ?? '')));
        if ($fromEmail === '') {
            $fromEmail = $smtpUser !== '' ? $smtpUser : 'no-reply@amardip.me';
        }
        if ($resendFrom === '') {
            $resendFrom = 'news@amardip.me';
        }
        $fromName = trim((string)(getenv('SMTP_FROM_NAME') ?: ($fileCfg['from_name'] ?? 'NewsHub')));
        $adminNotify = trim((string)(getenv('ADMIN_NOTIFY_EMAIL') ?: ($fileCfg['admin_notify_email'] ?? '')));
        if ($adminNotify === '') {
            $adminNotify = $smtpUser !== '' ? $smtpUser : 'admin@amardip.me';
        }

        return [
            'resend_api_key'     => $resendKey,
            'resend_from_email'  => $resendFrom,
            'smtp_host'          => $smtpHost,
            'smtp_port'          => $smtpPort,
            'smtp_encryption'    => $smtpEnc,
            'smtp_user'          => $smtpUser,
            'smtp_pass'          => $smtpPass,
            'from_email'         => $fromEmail,
            'from_name'          => $fromName,
            'admin_notify_email' => $adminNotify,
        ];
    }
}

if (!function_exists('nh_send_via_resend')) {
    /**
     * Send an email via Resend REST API using cURL (works on local WAMP and Vercel PHP).
     *
     * @return array ['success' => bool, 'error' => string, 'id' => string]
     */
    function nh_send_via_resend(array $cfg, $toEmail, $toName, $subject, $htmlBody, $replyToEmail = '', $replyToName = '')
    {
        $apiKey = (string)($cfg['resend_api_key'] ?? '');
        if ($apiKey === '' || !function_exists('curl_init')) {
            return ['success' => false, 'error' => 'Resend API unavailable', 'id' => ''];
        }

        $fromName  = trim((string)($cfg['from_name'] ?? 'NewsHub')) ?: 'NewsHub';
        $fromEmail = trim((string)($cfg['resend_from_email'] ?? 'news@amardip.me')) ?: 'news@amardip.me';
        $recipient = $toName !== '' ? (str_replace(['<', '>'], '', $toName) . " <{$toEmail}>") : $toEmail;

        $payload = [
            'from'    => "{$fromName} <{$fromEmail}>",
            'to'      => [$recipient],
            'subject' => (string)$subject,
            'html'    => (string)$htmlBody,
            'text'    => trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", (string)$htmlBody))),
        ];
        if ($replyToEmail !== '' && filter_var($replyToEmail, FILTER_VALIDATE_EMAIL)) {
            $payload['reply_to'] = $replyToName !== ''
                ? (str_replace(['<', '>'], '', $replyToName) . " <{$replyToEmail}>")
                : $replyToEmail;
        }

        $ch = curl_init('https://api.resend.com/emails');
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload),
        ];

        foreach ([
            (string)ini_get('curl.cainfo'),
            (string)ini_get('openssl.cafile'),
            '/etc/ssl/certs/ca-certificates.crt',
            '/etc/pki/tls/certs/ca-bundle.crt',
            '/etc/ssl/cert.pem',
        ] as $caPath) {
            $caPath = trim($caPath);
            if ($caPath !== '' && is_file($caPath)) {
                $opts[CURLOPT_CAINFO] = $caPath;
                break;
            }
        }
        if (empty($opts[CURLOPT_CAINFO]) && defined('CURLSSLOPT_NATIVE_CA')) {
            $opts[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
        }

        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!is_string($raw) || $raw === '') {
            return ['success' => false, 'error' => $err ?: 'Empty Resend response', 'id' => ''];
        }
        $decoded = json_decode($raw, true);
        if ($code >= 200 && $code < 300 && !empty($decoded['id'])) {
            return ['success' => true, 'error' => '', 'id' => (string)$decoded['id']];
        }
        $msg = is_array($decoded) ? (string)($decoded['message'] ?? ($decoded['name'] ?? "HTTP {$code}")) : "HTTP {$code}";
        return ['success' => false, 'error' => $msg, 'id' => ''];
    }
}

if (!function_exists('send_app_email')) {
    /**
     * Send an email via Resend API first (when RESEND_API_KEY is configured),
     * falling back automatically to PHPMailer SMTP or protected dev mail log.
     *
     * @return array ['success' => bool, 'error' => string, 'dev_fallback' => bool, 'provider' => string]
     */
    function send_app_email($toEmail, $toName, $subject, $htmlBody, $replyToEmail = '', $replyToName = '')
    {
        $cfg = get_mailer_config();

        if (!empty($cfg['resend_api_key'])) {
            $resendRes = nh_send_via_resend($cfg, $toEmail, $toName, $subject, $htmlBody, $replyToEmail, $replyToName);
            if (!empty($resendRes['success'])) {
                return ['success' => true, 'error' => '', 'dev_fallback' => false, 'provider' => 'resend'];
            }
            error_log('Resend send error (falling back to SMTP if configured): ' . ($resendRes['error'] ?? 'unknown'));
        }

        $smtpUser = $cfg['smtp_user'];
        $smtpPass = $cfg['smtp_pass'];

        // If SMTP credentials are not configured, log to protected dev log instead of crashing
        if ($smtpUser === '' || $smtpPass === '' || !class_exists(PHPMailer::class)) {
            $logDir = dirname(__DIR__) . '/logs';
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }
            $entry = sprintf(
                "[%s] To: %s <%s> | Subject: %s\n%s\n%s\n",
                date('Y-m-d H:i:s'),
                $toName,
                $toEmail,
                $subject,
                strip_tags($htmlBody),
                str_repeat('-', 60)
            );
            @file_put_contents($logDir . '/mail_dev.log', $entry, FILE_APPEND);
            return ['success' => true, 'error' => '', 'dev_fallback' => true];
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $cfg['smtp_host'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $smtpUser;
            $mail->Password   = $smtpPass;
            $mail->SMTPSecure = ($cfg['smtp_encryption'] === 'ssl')
                ? PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $cfg['smtp_port'];
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom($cfg['from_email'], $cfg['from_name']);
            $mail->addAddress($toEmail, $toName);
            if ($replyToEmail !== '' && filter_var($replyToEmail, FILTER_VALIDATE_EMAIL)) {
                $mail->addReplyTo($replyToEmail, $replyToName !== '' ? $replyToName : $replyToEmail);
            }
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $htmlBody)));

            $mail->send();
            return ['success' => true, 'error' => '', 'dev_fallback' => false];
        } catch (Exception $e) {
            error_log('Mail send error: ' . $mail->ErrorInfo);
            return ['success' => false, 'error' => 'Unable to send email right now. Please try again later.', 'dev_fallback' => false];
        }
    }
}

if (!function_exists('nh_build_branded_email_html')) {
    /**
     * Build a fully customized Forest Green HTML email with direct clickable CTA into NewsHub.
     */
    function nh_build_branded_email_html(array $opts)
    {
        $badge      = e($opts['badge'] ?? 'NewsHub India Update');
        $headline   = e($opts['headline'] ?? 'Latest Update from NewsHub');
        $greeting   = e($opts['greeting'] ?? 'Hello Reader,');
        $bodyHtml   = (string)($opts['body_html'] ?? '');
        $imageUrl   = trim((string)($opts['image_url'] ?? ''));
        $ctaLabel   = e($opts['cta_label'] ?? 'Open on NewsHub');
        $ctaUrl     = e($opts['cta_url'] ?? app_full_url('index.php'));
        $manageUrl  = e($opts['manage_url'] ?? app_full_url('user/profile.php#preferences-section'));
        $metaItems  = is_array($opts['meta'] ?? null) ? $opts['meta'] : [];

        $imgBlock = '';
        if ($imageUrl !== '' && preg_match('#^https?://#i', $imageUrl)) {
            $safeImg = e($imageUrl);
            $imgBlock = "<div style='margin:0 0 18px;border-radius:12px;overflow:hidden;border:1px solid #d8e9dc;'>
                <a href='{$ctaUrl}' style='display:block;text-decoration:none;'>
                    <img src='{$safeImg}' alt='{$headline}' style='width:100%;max-height:240px;object-fit:cover;display:block;'>
                </a>
            </div>";
        }

        $metaBlock = '';
        if (!empty($metaItems)) {
            $cells = '';
            foreach ($metaItems as $k => $v) {
                $cells .= "<span style='display:inline-block;margin:0 12px 6px 0;padding:4px 10px;background:#edf6ef;border:1px solid #cfe4d4;border-radius:999px;font-size:12px;color:#134E5E;'><strong>" . e($k) . ":</strong> " . e($v) . "</span>";
            }
            $metaBlock = "<div style='margin:10px 0 16px;'>{$cells}</div>";
        }

        $year = date('Y');
        return "
        <!DOCTYPE html>
        <html lang='en'>
        <body style='margin:0;padding:24px 12px;background:#f0f7f1;font-family:Segoe UI,Arial,sans-serif;color:#102a33;'>
            <div style='max-width:620px;margin:0 auto;background:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #d8e9dc;box-shadow:0 14px 34px rgba(19,78,94,0.12);'>
                <div style='background:linear-gradient(135deg,#07222b 0%,#134E5E 58%,#2E8B57 100%);padding:26px 28px;color:#ffffff;'>
                    <div style='font-size:11px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:#9CCB86;margin-bottom:8px;'>{$badge}</div>
                    <h1 style='margin:0;font-size:22px;line-height:1.3;color:#ffffff;font-weight:800;'>{$headline}</h1>
                </div>
                <div style='padding:26px 28px;'>
                    <p style='margin:0 0 14px;font-size:15px;font-weight:600;color:#134E5E;'>{$greeting}</p>
                    {$metaBlock}
                    {$imgBlock}
                    <div style='background:#f6fbf7;border-left:4px solid #2E8B57;padding:15px 17px;border-radius:10px;font-size:14.5px;line-height:1.65;color:#1f3b44;margin-bottom:22px;'>
                        {$bodyHtml}
                    </div>
                    <div style='text-align:center;margin:22px 0 16px;'>
                        <a href='{$ctaUrl}' style='display:inline-block;padding:13px 28px;border-radius:12px;background:linear-gradient(135deg,#134E5E 0%,#2E8B57 100%);color:#ffffff;font-weight:700;font-size:15px;text-decoration:none;box-shadow:0 8px 20px rgba(19,78,94,0.22);'>
                            {$ctaLabel} &rarr;
                        </a>
                    </div>
                    <p style='margin:0;font-size:12px;color:#5D737E;text-align:center;word-break:break-all;'>
                        Direct link: <a href='{$ctaUrl}' style='color:#2E8B57;'>{$ctaUrl}</a>
                    </p>
                </div>
                <div style='background:#f7fbf8;border-top:1px solid #e4f0e7;padding:16px 24px;text-align:center;font-size:12px;color:#5D737E;'>
                    <p style='margin:0 0 6px;'>&copy; {$year} NewsHub India &bull; Trusted Digital Desk (Mumbai, India)</p>
                    <p style='margin:0;'>
                        <a href='{$manageUrl}' style='color:#134E5E;font-weight:700;text-decoration:underline;'>Manage Favorite Categories &amp; Email Alerts</a>
                    </p>
                </div>
            </div>
        </body>
        </html>";
    }
}

if (!function_exists('nh_notify_users_for_published_news')) {
    /**
     * Real-time notification + customized email to users interested in this article's category (or all news).
     *
     * @return array ['notified' => int, 'emailed' => int]
     */
    function nh_notify_users_for_published_news($conn, $newsId)
    {
        $summary = ['notified' => 0, 'emailed' => 0];
        $newsId = (int)$newsId;
        if (!($conn instanceof mysqli) || $newsId <= 0) {
            return $summary;
        }

        ensure_user_preferences_columns($conn);

        $st = $conn->prepare("
            SELECT n.id, n.title, n.category, n.content, n.short_desc, n.image, n.created_at,
                   COALESCE(a.name, 'NewsHub Editorial Desk') AS author_name
            FROM news n
            LEFT JOIN authors a ON n.author_id = a.id
            WHERE n.id = ? AND n.status = 'published'
            LIMIT 1
        ");
        if (!$st) {
            return $summary;
        }
        $st->bind_param('i', $newsId);
        $st->execute();
        $news = $st->get_result()->fetch_assoc();
        $st->close();

        if (!$news) {
            return $summary;
        }

        $category = trim((string)($news['category'] ?? 'General'));
        $catLower = strtolower($category);
        $excerptSrc = trim((string)($news['short_desc'] ?? '')) !== ''
            ? $news['short_desc']
            : strip_tags((string)$news['content']);
        $excerpt = mb_substr(preg_replace('/\s+/', ' ', trim($excerptSrc)), 0, 210) . '...';

        $articleUrl = app_full_url('article.php?id=' . $newsId);
        $imgUrl = '';
        if (!empty($news['image'])) {
            $relOrAbs = resolve_media_url($news['image'], 'assets/images/news-fallback.svg');
            if (strpos($relOrAbs, 'news-fallback.svg') === false) {
                $imgUrl = preg_match('#^https?://#i', $relOrAbs) ? $relOrAbs : app_full_url(ltrim(str_replace(app_base_path() . '/', '', $relOrAbs), '/'));
            }
        }

        // Prevent duplicate alerts for the same article + user
        $alreadySentUsers = [];
        if (table_exists($conn, 'notifications')) {
            if ($chk = $conn->prepare("SELECT DISTINCT user_id FROM notifications WHERE news_id = ?")) {
                $chk->bind_param('i', $newsId);
                $chk->execute();
                $cr = $chk->get_result();
                while ($cr && ($crow = $cr->fetch_assoc())) {
                    $alreadySentUsers[(int)$crow['user_id']] = true;
                }
                $chk->close();
            }
        }

        $uRes = $conn->query("SELECT id, name, email, favorite_categories, email_alerts, is_subscribed, notification_mode, in_app_alerts FROM users");
        if (!$uRes) {
            return $summary;
        }

        $insNotif = table_exists($conn, 'notifications')
            ? $conn->prepare("INSERT INTO notifications (user_id, news_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, ?, 'new_news', 0, NOW())")
            : null;

        @set_time_limit(120);
        $notifTitle = "New in {$category}: " . mb_substr($news['title'], 0, 90);
        $notifMsg   = mb_substr($excerpt, 0, 160);

        $todayNotifCounts = [];
        if (table_exists($conn, 'notifications')) {
            $tcRes = $conn->query("SELECT user_id, COUNT(*) AS cnt FROM notifications WHERE type = 'new_news' AND DATE(created_at) = CURDATE() GROUP BY user_id");
            while ($tcRes && ($tcr = $tcRes->fetch_assoc())) {
                $todayNotifCounts[(int)$tcr['user_id']] = (int)$tcr['cnt'];
            }
        }

        while ($u = $uRes->fetch_assoc()) {
            $uid = (int)$u['id'];
            if (isset($alreadySentUsers[$uid])) {
                continue;
            }
            $mode = strtolower(trim((string)($u['notification_mode'] ?? 'digest')));
            if (!in_array($mode, ['digest', 'instant', 'off'], true)) {
                $mode = 'digest';
            }
            if ($mode === 'off') {
                continue;
            }
            $wantsInApp = !isset($u['in_app_alerts']) || ((int)$u['in_app_alerts'] === 1);
            $todayCnt = $todayNotifCounts[$uid] ?? 0;

            $favRaw = trim((string)($u['favorite_categories'] ?? ''));
            $favs = $favRaw !== '' ? json_decode($favRaw, true) : [];
            $hasExplicitFavs = is_array($favs) && count($favs) > 0;

            $matchesFav = true;
            if ($hasExplicitFavs) {
                $favLower = array_map(fn($c) => strtolower(trim((string)$c)), $favs);
                $matchesFav = in_array('all', $favLower, true) || in_array($catLower, $favLower, true);
            }

            if (!$matchesFav) {
                continue;
            }

            // Cap in-app per-article alerts (max 3/day in digest mode, max 8/day in instant mode) to prevent notification fatigue
            $dailyBellCap = ($mode === 'instant') ? 8 : 3;
            if ($insNotif && $wantsInApp && $todayCnt < $dailyBellCap) {
                $insNotif->bind_param('iiss', $uid, $newsId, $notifTitle, $notifMsg);
                if ($insNotif->execute()) {
                    $summary['notified']++;
                    $todayNotifCounts[$uid] = $todayCnt + 1;
                }
            }

            // Only send per-article instant emails when user explicitly selected 'instant' mode (capped at 5/day)
            $wantsEmail = ($mode === 'instant')
                && ($todayCnt < 5)
                && ((int)($u['email_alerts'] ?? 1) === 1)
                && ((int)($u['is_subscribed'] ?? 1) === 1);
            if ($wantsEmail && !empty($u['email']) && filter_var($u['email'], FILTER_VALIDATE_EMAIL)) {
                $uName = trim((string)($u['name'] ?? 'Reader')) ?: 'Reader';
                $html = nh_build_branded_email_html([
                    'badge'     => $hasExplicitFavs ? "Favorite Category Alert • {$category}" : "Breaking News • {$category}",
                    'headline'  => $news['title'],
                    'greeting'  => "Hi {$uName}, a new story matching your interests is live!",
                    'body_html' => e($excerpt),
                    'image_url' => $imgUrl,
                    'meta'      => [
                        'Category'  => $category,
                        'By'        => $news['author_name'],
                        'Published' => date('M d, Y h:i A', strtotime($news['created_at'])) . ' IST',
                    ],
                    'cta_label' => 'Read Full Story',
                    'cta_url'   => $articleUrl,
                ]);
                $mRes = send_app_email($u['email'], $uName, "[{$category}] " . $news['title'], $html);
                if (!empty($mRes['success'])) {
                    $summary['emailed']++;
                }
            }
        }

        if ($insNotif) {
            $insNotif->close();
        }
        return $summary;
    }
}

if (!function_exists('nh_issue_user_email_verification')) {
    /**
     * Generates a 6-digit email verification OTP (+15 min) and emails OTP + 1-click verification link.
     */
    function nh_issue_user_email_verification($conn, $userId, $email, $name, $redirectTo = 'index.php')
    {
        $userId = (int)$userId;
        $email = trim((string)$email);
        $name = trim((string)$name) ?: 'Reader';
        if (!($conn instanceof mysqli) || $userId <= 0 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'mail_sent' => false, 'mail_error' => 'Invalid recipient'];
        }

        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = date('Y-m-d H:i:s', time() + 900);

        $stmt = $conn->prepare("UPDATE users SET otp_code = ?, otp_expire = ? WHERE id = ?");
        if (!$stmt) {
            return ['success' => false, 'mail_sent' => false, 'mail_error' => 'Could not prepare verification token'];
        }
        $stmt->bind_param('ssi', $otp, $expiresAt, $userId);
        $saved = $stmt->execute();
        $stmt->close();

        if (!$saved) {
            return ['success' => false, 'mail_sent' => false, 'mail_error' => 'Could not save verification code'];
        }

        $verifyQuery = 'user/verify-email.php?email=' . rawurlencode($email) . '&code=' . rawurlencode($otp);
        if ($redirectTo !== '' && $redirectTo !== 'index.php') {
            $verifyQuery .= '&redirect=' . rawurlencode($redirectTo);
        }
        $verifyUrl = app_full_url($verifyQuery);

        $bodyHtml = 'Use the 6-digit verification code below to confirm your email address and activate your NewsHub Reader account:<br><br>'
            . '<div style="display:inline-block;padding:12px 24px;background:#eef5f2;border:1.5px solid #134E5E;border-radius:10px;'
            . 'font-size:26px;font-weight:800;letter-spacing:6px;color:#134E5E;font-family:monospace;">' . e($otp) . '</div>'
            . '<br><br>This code expires in <strong>15 minutes</strong>. You can also verify immediately using the button below.';

        $html = nh_build_branded_email_html([
            'badge'     => 'Email Verification',
            'headline'  => 'Verify Your NewsHub Reader Account',
            'greeting'  => 'Hello ' . e($name) . ',',
            'body_html' => $bodyHtml,
            'meta'      => [
                'Account' => $email,
                'Expires' => '15 minutes',
            ],
            'cta_label' => 'Verify Email Now',
            'cta_url'   => $verifyUrl,
        ]);

        $mailRes = send_app_email($email, $name, 'Verify Your Email — NewsHub India', $html);

        return [
            'success'    => true,
            'mail_sent'  => !empty($mailRes['success']),
            'mail_error' => (string)($mailRes['error'] ?? ''),
        ];
    }
}
