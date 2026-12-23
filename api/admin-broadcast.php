<?php
require_once __DIR__ . '/../config/database.php';
session_start();
require_once __DIR__ . '/../config/mail.php';

$adminRow = require_admin_auth($conn, '../admin/login.php', true);
$admin_id = (int)$adminRow['id'];

if (!function_exists('ensure_admin_broadcasts_table')) {
    function ensure_admin_broadcasts_table($conn)
    {
        static $done = false;
        if ($done || !($conn instanceof mysqli)) {
            return;
        }
        $done = true;
        $conn->query("
            CREATE TABLE IF NOT EXISTS `admin_broadcasts` (
                `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `admin_id` INT NOT NULL,
                `audience` VARCHAR(32) NOT NULL DEFAULT 'all',
                `target_id` INT NULL,
                `title` VARCHAR(255) NOT NULL,
                `message` TEXT NOT NULL,
                `send_email` TINYINT(1) NOT NULL DEFAULT 1,
                `in_app_count` INT NOT NULL DEFAULT 0,
                `email_sent_count` INT NOT NULL DEFAULT 0,
                `email_fail_count` INT NOT NULL DEFAULT 0,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY `idx_created` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $conn->query("
            CREATE TABLE IF NOT EXISTS `broadcast_templates` (
                `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(120) NOT NULL,
                `category` ENUM('author','reader','general') NOT NULL DEFAULT 'author',
                `title` VARCHAR(255) NOT NULL,
                `message` TEXT NOT NULL,
                `is_default` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $cntRes = $conn->query("SELECT COUNT(*) AS cnt FROM broadcast_templates");
        $cnt = (int)($cntRes ? ($cntRes->fetch_assoc()['cnt'] ?? 0) : 0);
        if ($cnt === 0) {
            $defaults = [
                [
                    'Breaking News Assignment',
                    'author',
                    'Urgent Story Assignment â€” Breaking Desk',
                    "Hi {name},\n\nWe have an urgent developing story on the NewsHub Breaking Desk. Please prepare and submit your verified draft (minimum 300 words with reliable sources and cover image) at your earliest convenience today.\n\nIf you need desk support, reply to editorial@amardip.me or call +91 22 4890 1201.\n\nRegards,\nNewsHub Editorial Desk"
                ],
                [
                    'Article Approved & Published',
                    'author',
                    'Your Article Is Now Live on NewsHub India!',
                    "Hi {name},\n\nGreat work! Your recently submitted story has passed editorial review and is now published live on NewsHub India.\n\nReaders can now discover, rate, and comment on your report. Keep the quality journalism coming!\n\nWarm regards,\nNewsHub Editorial Team"
                ],
                [
                    'Story Revision Requested',
                    'author',
                    'Editorial Feedback: Minor Revision Required',
                    "Hi {name},\n\nThank you for your recent submission to NewsHub. Before we approve it for publication, our desk team requests a quick update:\n\n1. Tighten the headline for clarity.\n2. Verify the primary source citation and dates.\n3. Ensure an accurate high-resolution cover image is attached.\n\nPlease edit your article in Author Studio -> My Articles so we can publish it right away.\n\nBest,\nNewsHub Editorial Review"
                ],
                [
                    'Author Onboarding Welcome',
                    'author',
                    'Welcome to NewsHub India Author Studio',
                    "Hi {name},\n\nWelcome aboard as a verified contributor at NewsHub India!\n\nYou can draft stories anytime from Author Studio -> Write Article. All submissions go through a quick editorial verification before going live.\n\nDesk Hours: Monâ€“Sat, 9:00 AM â€“ 7:00 PM IST\nSupport: editorial@amardip.me | +91 22 4890 1201\n\nHappy reporting!"
                ],
                [
                    'Monthly Editorial Briefing',
                    'author',
                    'Monthly Newsroom Sync â€” Schedule Notice',
                    "Hi {name},\n\nOur monthly editorial planning briefing is scheduled for this Saturday at 11:00 AM IST. We will cover upcoming beat priorities, fact-checking standards, and top-performing topic insights.\n\nPlease share any story pitches you would like reviewed by Friday evening.\n\nRegards,\nManaging Editor, NewsHub India"
                ],
                [
                    'Scheduled Maintenance Alert',
                    'general',
                    'Scheduled Platform Maintenance Window (IST)',
                    "Hi {name},\n\nNewsHub will undergo brief scheduled server maintenance this Sunday between 2:00 AM and 2:30 AM IST to keep reading and publishing fast and reliable.\n\nPlease save any draft work before 2:00 AM IST. Thank you for your cooperation.\n\nNewsHub Operations Team"
                ],
                [
                    'Weekly Reader Digest',
                    'reader',
                    'Top Stories This Week on NewsHub India',
                    "Hi {name},\n\nCatch up on the most-read and top-rated stories trending on NewsHub India this week across Technology, Business, World, and Sports.\n\nLog in anytime to bookmark your favorites and join reader discussions.\n\nHappy reading,\nNewsHub India"
                ],
            ];
            $ins = $conn->prepare("INSERT INTO broadcast_templates (name, category, title, message, is_default) VALUES (?, ?, ?, ?, 1)");
            if ($ins) {
                foreach ($defaults as $tpl) {
                    $ins->bind_param('ssss', $tpl[0], $tpl[1], $tpl[2], $tpl[3]);
                    $ins->execute();
                }
                $ins->close();
            }
        }
    }
}

ensure_admin_broadcasts_table($conn);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $rows = [];
    $res = $conn->query("
        SELECT b.*, COALESCE(a.name, 'Admin') AS admin_name
        FROM admin_broadcasts b
        LEFT JOIN admin a ON b.admin_id = a.id
        ORDER BY b.created_at DESC
        LIMIT 25
    ");
    while ($res && ($r = $res->fetch_assoc())) {
        $rows[] = [
            'id'               => (int)$r['id'],
            'admin_name'       => $r['admin_name'],
            'audience'         => $r['audience'],
            'target_id'        => $r['target_id'] ? (int)$r['target_id'] : null,
            'title'            => $r['title'],
            'message'          => $r['message'],
            'send_email'       => (int)$r['send_email'],
            'in_app_count'     => (int)$r['in_app_count'],
            'email_sent_count' => (int)$r['email_sent_count'],
            'email_fail_count' => (int)$r['email_fail_count'],
            'created_at'       => date('M d, Y h:i A', strtotime($r['created_at'])),
        ];
    }

    $templates = [];
    $tRes = $conn->query("SELECT id, name, category, title, message, is_default FROM broadcast_templates ORDER BY is_default DESC, id ASC");
    while ($tRes && ($tr = $tRes->fetch_assoc())) {
        $templates[] = [
            'id'         => (int)$tr['id'],
            'name'       => $tr['name'],
            'category'   => $tr['category'],
            'title'      => $tr['title'],
            'message'    => $tr['message'],
            'is_default' => (int)$tr['is_default'],
        ];
    }

    $authorsCnt = (int)($conn->query("SELECT COUNT(*) AS c FROM authors WHERE author_status IN ('approved','active')")->fetch_assoc()['c'] ?? 0);
    $usersCnt   = (int)($conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'] ?? 0);
    $cfg = get_mailer_config();

    json_response([
        'success'         => true,
        'broadcasts'      => $rows,
        'templates'       => $templates,
        'authors_count'   => $authorsCnt,
        'users_count'     => $usersCnt,
        'smtp_configured' => ($cfg['smtp_user'] !== '' && $cfg['smtp_pass'] !== ''),
        'server_time'     => date('H:i:s'),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Method not allowed'], 405);
}

$raw = file_get_contents('php://input');
$data = $raw ? json_decode($raw, true) : null;
if (!is_array($data)) {
    $data = $_POST;
}

$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? '');
if (!verify_csrf($token)) {
    json_response(['success' => false, 'error' => 'Security token expired. Refresh and try again.'], 403);
}

$action = (string)($data['action'] ?? 'send');

if ($action === 'delete') {
    $bid = (int)($data['id'] ?? 0);
    if ($bid <= 0) {
        json_response(['success' => false, 'error' => 'Invalid broadcast ID'], 400);
    }
    $del = $conn->prepare("DELETE FROM admin_broadcasts WHERE id = ?");
    $del->bind_param('i', $bid);
    $del->execute();
    $del->close();
    json_response(['success' => true]);
}

if ($action === 'save_template') {
    $tplName  = trim((string)($data['name'] ?? ''));
    $tplCat   = in_array($data['category'] ?? 'author', ['author', 'reader', 'general'], true) ? $data['category'] : 'author';
    $tplTitle = trim((string)($data['title'] ?? ''));
    $tplMsg   = trim((string)($data['message'] ?? ''));
    if ($tplName === '' || $tplTitle === '' || $tplMsg === '') {
        json_response(['success' => false, 'error' => 'Template name, subject, and message are required.'], 400);
    }
    $st = $conn->prepare("INSERT INTO broadcast_templates (name, category, title, message, is_default) VALUES (?, ?, ?, ?, 0)");
    $st->bind_param('ssss', $tplName, $tplCat, $tplTitle, $tplMsg);
    $ok = $st->execute();
    $newTid = (int)$st->insert_id;
    $st->close();
    json_response(['success' => $ok, 'id' => $newTid]);
}

if ($action === 'delete_template') {
    $tid = (int)($data['id'] ?? 0);
    if ($tid <= 0) {
        json_response(['success' => false, 'error' => 'Invalid template ID'], 400);
    }
    $del = $conn->prepare("DELETE FROM broadcast_templates WHERE id = ? AND is_default = 0");
    $del->bind_param('i', $tid);
    $del->execute();
    $affected = $del->affected_rows;
    $del->close();
    if ($affected === 0) {
        json_response(['success' => false, 'error' => 'Default newsroom templates cannot be deleted.'], 400);
    }
    json_response(['success' => true]);
}

$allowedAudiences = ['all', 'authors', 'users', 'selected_authors', 'selected_users', 'category_fans', 'single_author', 'single_user'];
$audience   = in_array($data['audience'] ?? '', $allowedAudiences, true) ? $data['audience'] : '';
$target_id  = isset($data['target_id']) ? (int)$data['target_id'] : 0;
$targetCat  = trim((string)($data['target_category'] ?? ''));
$linkedNewsId = isset($data['news_id']) ? (int)$data['news_id'] : 0;
$ctaLabel   = trim((string)($data['cta_label'] ?? ''));
$ctaPath    = trim((string)($data['cta_path'] ?? ''));
$author_ids = array_values(array_unique(array_filter(array_map('intval', is_array($data['author_ids'] ?? null) ? $data['author_ids'] : []), fn($x) => $x > 0)));
$user_ids   = array_values(array_unique(array_filter(array_map('intval', is_array($data['user_ids'] ?? null) ? $data['user_ids'] : []), fn($x) => $x > 0)));
$title      = trim((string)($data['title'] ?? ''));
$message    = trim((string)($data['message'] ?? ''));
$send_email = !empty($data['send_email']) ? 1 : 0;

ensure_user_preferences_columns($conn);

if ($audience === '' || $title === '' || $message === '') {
    json_response(['success' => false, 'error' => 'Audience, subject, and message are all required.'], 400);
}
if (mb_strlen($title) > 255) {
    json_response(['success' => false, 'error' => 'Subject must be 255 characters or less.'], 400);
}

@set_time_limit(120);

$authorTargets = [];
$userTargets   = [];

if ($audience === 'all' || $audience === 'authors') {
    $resA = $conn->query("SELECT id, name, email FROM authors WHERE author_status IN ('approved','active')");
    while ($resA && ($row = $resA->fetch_assoc())) {
        $authorTargets[] = $row;
    }
} elseif ($audience === 'selected_authors') {
    if (empty($author_ids)) {
        json_response(['success' => false, 'error' => 'Please select at least one author.'], 400);
    }
    $inList = implode(',', $author_ids);
    $resA = $conn->query("SELECT id, name, email FROM authors WHERE id IN ({$inList})");
    while ($resA && ($row = $resA->fetch_assoc())) {
        $authorTargets[] = $row;
    }
} elseif ($audience === 'single_author') {
    if ($target_id <= 0) {
        json_response(['success' => false, 'error' => 'Please select an author.'], 400);
    }
    $st = $conn->prepare("SELECT id, name, email FROM authors WHERE id = ? LIMIT 1");
    $st->bind_param('i', $target_id);
    $st->execute();
    if ($row = $st->get_result()->fetch_assoc()) {
        $authorTargets[] = $row;
    }
    $st->close();
}

if ($audience === 'all' || $audience === 'users') {
    $resU = $conn->query("SELECT id, name, email FROM users");
    while ($resU && ($row = $resU->fetch_assoc())) {
        $userTargets[] = $row;
    }
} elseif ($audience === 'selected_users') {
    if (empty($user_ids)) {
        json_response(['success' => false, 'error' => 'Please select at least one reader.'], 400);
    }
    $inList = implode(',', $user_ids);
    $resU = $conn->query("SELECT id, name, email FROM users WHERE id IN ({$inList})");
    while ($resU && ($row = $resU->fetch_assoc())) {
        $userTargets[] = $row;
    }
} elseif ($audience === 'category_fans') {
    if ($targetCat === '') {
        json_response(['success' => false, 'error' => 'Please choose a favorite category.'], 400);
    }
    $catLower = strtolower($targetCat);
    $resU = $conn->query("SELECT id, name, email, favorite_categories, email_alerts, is_subscribed FROM users");
    while ($resU && ($row = $resU->fetch_assoc())) {
        if ((int)($row['email_alerts'] ?? 1) === 0 || (int)($row['is_subscribed'] ?? 1) === 0) {
            continue;
        }
        $favs = !empty($row['favorite_categories']) ? (json_decode((string)$row['favorite_categories'], true) ?: []) : [];
        if (empty($favs)) {
            $userTargets[] = $row;
        } else {
            $favLower = array_map(fn($c) => strtolower(trim((string)$c)), $favs);
            if (in_array('all', $favLower, true) || in_array($catLower, $favLower, true)) {
                $userTargets[] = $row;
            }
        }
    }
} elseif ($audience === 'single_user') {
    if ($target_id <= 0) {
        json_response(['success' => false, 'error' => 'Please select a reader.'], 400);
    }
    $st = $conn->prepare("SELECT id, name, email FROM users WHERE id = ? LIMIT 1");
    $st->bind_param('i', $target_id);
    $st->execute();
    if ($row = $st->get_result()->fetch_assoc()) {
        $userTargets[] = $row;
    }
    $st->close();
}

if (empty($authorTargets) && empty($userTargets)) {
    json_response(['success' => false, 'error' => 'No matching recipients found.'], 404);
}

$personalize = static function ($text, $recipientName) {
    $name = trim((string)$recipientName) !== '' ? trim((string)$recipientName) : 'Team Member';
    return str_replace(['{name}', '{NAME}'], $name, $text);
};

$inAppCount = 0;
$emailSent  = 0;
$emailFail  = 0;

if (!empty($authorTargets) && table_exists($conn, 'author_notifications')) {
    $aIns = $conn->prepare("INSERT INTO author_notifications (author_id, title, message, is_read) VALUES (?, ?, ?, 0)");
    foreach ($authorTargets as $au) {
        $aid = (int)$au['id'];
        $pTitle = $personalize($title, $au['name'] ?? 'Author');
        $pMsg   = $personalize($message, $au['name'] ?? 'Author');
        $aIns->bind_param('iss', $aid, $pTitle, $pMsg);
        if ($aIns->execute()) {
            $inAppCount++;
        }
    }
    $aIns->close();
}

if (!empty($userTargets) && table_exists($conn, 'notifications')) {
    $newsIdOrNull = $linkedNewsId > 0 ? $linkedNewsId : null;
    $uIns = $conn->prepare("INSERT INTO notifications (user_id, news_id, title, message, type, is_read) VALUES (?, ?, ?, ?, 'admin_broadcast', 0)");
    foreach ($userTargets as $ur) {
        $uid = (int)$ur['id'];
        $pTitle = $personalize($title, $ur['name'] ?? 'Reader');
        $pMsg   = $personalize($message, $ur['name'] ?? 'Reader');
        $uIns->bind_param('iiss', $uid, $newsIdOrNull, $pTitle, $pMsg);
        if ($uIns->execute()) {
            $inAppCount++;
        }
    }
    $uIns->close();
}

if ($send_email) {
    $allEmails = [];
    foreach ($authorTargets as $au) {
        if (!empty($au['email'])) {
            $allEmails[$au['email']] = ['name' => $au['name'] ?: 'Contributor', 'role' => 'author'];
        }
    }
    foreach ($userTargets as $ur) {
        if (!empty($ur['email']) && !isset($allEmails[$ur['email']])) {
            $allEmails[$ur['email']] = ['name' => $ur['name'] ?: 'Reader', 'role' => 'user'];
        }
    }

    $resolvedCtaUrl = '';
    if ($linkedNewsId > 0) {
        $resolvedCtaUrl = app_full_url('article.php?id=' . $linkedNewsId);
    } elseif ($ctaPath !== '') {
        $resolvedCtaUrl = app_full_url($ctaPath);
    } elseif ($audience === 'category_fans' && $targetCat !== '') {
        $resolvedCtaUrl = app_full_url('index.php?cat=' . urlencode($targetCat));
    }

    foreach ($allEmails as $toEmail => $info) {
        $toName = $info['name'];
        $pTitle = $personalize($title, $toName);
        $pMsg   = $personalize($message, $toName);
        $defaultUrl = $info['role'] === 'author'
            ? app_full_url('author/dashboard.php')
            : app_full_url('index.php');
        $targetCta = $resolvedCtaUrl !== '' ? $resolvedCtaUrl : $defaultUrl;
        $label = $ctaLabel !== '' ? $ctaLabel : ($linkedNewsId > 0 ? 'Read Full Story' : ($info['role'] === 'author' ? 'Open Author Studio' : 'Visit NewsHub Live'));

        $meta = ['Desk' => 'NewsHub India'];
        if ($targetCat !== '') {
            $meta['Topic'] = $targetCat;
        }
        $meta['Sent'] = date('M d, Y h:i A') . ' IST';

        $html = nh_build_branded_email_html([
            'badge'     => $targetCat !== '' ? "Topic & Event Alert â€¢ {$targetCat}" : 'NewsHub Official Alert & Event',
            'headline'  => $pTitle,
            'greeting'  => "Hello {$toName},",
            'body_html' => nl2br(e($pMsg)),
            'meta'      => $meta,
            'cta_label' => $label,
            'cta_url'   => $targetCta,
        ]);
        $mailRes = send_app_email($toEmail, $toName, '[NewsHub] ' . $pTitle, $html);
        if (!empty($mailRes['success'])) {
            $emailSent++;
        } else {
            $emailFail++;
        }
    }
}

$targetOrNull = in_array($audience, ['single_author', 'single_user'], true) ? $target_id : null;
$logStmt = $conn->prepare("
    INSERT INTO admin_broadcasts (admin_id, audience, target_id, title, message, send_email, in_app_count, email_sent_count, email_fail_count)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
");
$logStmt->bind_param('isisssiii', $admin_id, $audience, $targetOrNull, $title, $message, $send_email, $inAppCount, $emailSent, $emailFail);
$logStmt->execute();
$newId = (int)$logStmt->insert_id;
$logStmt->close();

if (table_exists($conn, 'admin_logs')) {
    $detail = "Broadcast #{$newId} to {$audience} (In-app: {$inAppCount}, Email: {$emailSent})";
    if ($al = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details) VALUES (?, 'Broadcast Message', ?)")) {
        $al->bind_param('is', $admin_id, $detail);
        $al->execute();
        $al->close();
    }
}

$cfg = get_mailer_config();
json_response([
    'success'          => true,
    'id'               => $newId,
    'in_app_count'     => $inAppCount,
    'email_sent_count' => $emailSent,
    'email_fail_count' => $emailFail,
    'smtp_configured'  => ($cfg['smtp_user'] !== '' && $cfg['smtp_pass'] !== ''),
]);
