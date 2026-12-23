<?php
require_once __DIR__ . '/../config/database.php';
session_start();
require_once __DIR__ . '/../config/auto-news.php';

$adminRow = require_admin_auth($conn, 'login.php');
ensure_auto_news_schema($conn);

$todayAutoCount = (int)($conn->query("
    SELECT COUNT(*) AS cnt
    FROM news
    WHERE source_hash IS NOT NULL AND DATE(created_at) = CURDATE()
")->fetch_assoc()['cnt'] ?? 0);

$totalAutoCount = (int)($conn->query("
    SELECT COUNT(*) AS cnt
    FROM news
    WHERE source_hash IS NOT NULL
")->fetch_assoc()['cnt'] ?? 0);

$subscribedReaders = (int)($conn->query("
    SELECT COUNT(*) AS cnt
    FROM users
    WHERE email_alerts = 1 AND is_subscribed = 1
")->fetch_assoc()['cnt'] ?? 0);

$logs = [];
$logRes = $conn->query("SELECT * FROM auto_news_logs ORDER BY created_at DESC LIMIT 12");
while ($logRes && ($r = $logRes->fetch_assoc())) {
    $logs[] = $r;
}

$recentAutoNews = [];
$newsRes = $conn->query("
    SELECT id, title, category, source_name, source_url, created_at
    FROM news
    WHERE source_hash IS NOT NULL
    ORDER BY created_at DESC
    LIMIT 12
");
while ($newsRes && ($nr = $newsRes->fetch_assoc())) {
    $recentAutoNews[] = $nr;
}

$feeds = nh_auto_news_feeds();
$cronSecretSet = strlen(trim((string)(getenv('CRON_SECRET') ?: ''))) >= 16;
$mailCfg = get_mailer_config();
$resendReady = !empty($mailCfg['resend_api_key']);
$smtpReady = ($mailCfg['smtp_user'] !== '' && $mailCfg['smtp_pass'] !== '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Auto-News Sync &amp; Digest — Admin Console</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#F0F7F1]">
    <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>

    <div class="main-content">
        <div class="max-w-7xl mx-auto">
            <div class="nh-page-hero">
                <div>
                    <span class="nh-hero-pill"><i class="fas fa-rss"></i> Automated Editorial Wire</span>
                    <h1>Daily Real News &amp; Reader Digest</h1>
                    <p>Automatically imports 10+ verified real-world stories daily across 9 categories, notifies matching readers in-app, and emails their Daily Briefing.</p>
                </div>
                <div class="nh-hero-actions">
                    <span class="nh-hero-btn" style="cursor:default;">
                        <i class="fas fa-clock text-[#9CCB86]"></i> Daily 08:00 AM IST
                    </span>
                    <a href="dashboard.php" class="nh-hero-btn nh-hero-btn-solid"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
                <div class="bg-white rounded-2xl p-5 border border-[#d8e9dc] shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-[#5D737E]">Today's Auto Stories</div>
                        <div class="text-2xl font-extrabold text-[#134E5E] mt-1" id="todayAutoVal"><?= $todayAutoCount ?> <span class="text-xs font-semibold text-[#2E8B57]">/ 10+ target</span></div>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-[#134E5E] to-[#2E8B57] text-white flex items-center justify-center">
                        <i class="fas fa-bolt"></i>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-5 border border-[#d8e9dc] shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-[#5D737E]">Total Wire Articles</div>
                        <div class="text-2xl font-extrabold text-[#134E5E] mt-1" id="totalAutoVal"><?= $totalAutoCount ?></div>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-[#134E5E] to-[#2E8B57] text-white flex items-center justify-center">
                        <i class="fas fa-newspaper"></i>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-5 border border-[#d8e9dc] shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-[#5D737E]">Digest Subscribers</div>
                        <div class="text-2xl font-extrabold text-[#134E5E] mt-1"><?= $subscribedReaders ?></div>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-[#134E5E] to-[#2E8B57] text-white flex items-center justify-center">
                        <i class="fas fa-bell"></i>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-5 border border-[#d8e9dc] shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-[#5D737E]">Automation Health</div>
                        <div class="text-xs font-bold mt-1.5 space-y-1">
                            <div class="<?= $cronSecretSet ? 'text-[#2E8B57]' : 'text-amber-600' ?>">
                                <i class="fas <?= $cronSecretSet ? 'fa-check-circle' : 'fa-exclamation-triangle' ?> mr-1"></i>
                                CRON_SECRET <?= $cronSecretSet ? 'Active' : 'Missing' ?>
                            </div>
                            <div class="<?= ($resendReady || $smtpReady) ? 'text-[#2E8B57]' : 'text-amber-600' ?>">
                                <i class="fas <?= ($resendReady || $smtpReady) ? 'fa-check-circle' : 'fa-exclamation-triangle' ?> mr-1"></i>
                                <?= $resendReady ? 'Resend + SMTP Ready' : ($smtpReady ? 'SMTP Ready' : 'Mail Not Configured') ?>
                            </div>
                        </div>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-[#71B280] to-[#9CCB86] text-[#07222b] flex items-center justify-center">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
                <!-- Instant Sync Panel -->
                <div class="lg:col-span-5">
                    <div class="bg-white rounded-2xl p-6 border border-[#d8e9dc] shadow-sm">
                        <h2 class="text-lg font-extrabold text-[#134E5E] mb-2 flex items-center gap-2">
                            <i class="fas fa-sync-alt text-[#2E8B57]"></i> Run Real News Sync Now
                        </h2>
                        <p class="text-sm text-[#5D737E] mb-4">
                            Vercel runs this automatically every morning at <strong>08:00 AM IST</strong>. You can also trigger an immediate sync below anytime.
                        </p>

                        <div id="syncAlert" class="hidden mb-4 p-3.5 rounded-xl text-sm font-semibold"></div>

                        <form id="syncForm" class="space-y-4">
                            <div>
                                <label for="syncLimit" class="block text-xs font-bold uppercase tracking-wider text-[#134E5E] mb-1.5">Articles to Import</label>
                                <select id="syncLimit" class="w-full rounded-xl border border-[#cde3d1] px-3.5 py-2.5 text-sm font-semibold text-[#134E5E] bg-[#f9fcf9]">
                                    <option value="10">10 Real Stories (Minimum Daily)</option>
                                    <option value="12" selected>12 Real Stories (Recommended)</option>
                                    <option value="15">15 Real Stories</option>
                                    <option value="20">20 Real Stories</option>
                                </select>
                            </div>

                            <label class="flex items-center gap-3 p-3.5 rounded-xl bg-[#F0F7F1] border border-[#cde3d1] cursor-pointer">
                                <input type="checkbox" id="syncSendEmail" checked class="w-4 h-4 accent-[#134E5E]">
                                <div>
                                    <div class="text-sm font-bold text-[#134E5E]">Email Daily Briefing Digest</div>
                                    <div class="text-xs text-[#5D737E]">Sends 1 personalized HTML digest email per opted-in reader (plus instant in-app bell alerts).</div>
                                </div>
                            </label>

                            <button type="submit" id="syncBtn"
                                    class="w-full py-3 px-5 rounded-xl bg-gradient-to-r from-[#134E5E] to-[#2E8B57] text-white font-bold text-sm shadow-md hover:opacity-95 transition flex items-center justify-center gap-2">
                                <i class="fas fa-bolt"></i>
                                <span>Fetch &amp; Publish Real News Now</span>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Active RSS Sources -->
                <div class="lg:col-span-7">
                    <div class="bg-white rounded-2xl p-6 border border-[#d8e9dc] shadow-sm">
                        <h2 class="text-lg font-extrabold text-[#134E5E] mb-3 flex items-center gap-2">
                            <i class="fas fa-globe-asia text-[#2E8B57]"></i> Curated Live RSS Sources (<?= count($feeds) ?> Feeds)
                        </h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-[310px] overflow-y-auto pr-1">
                            <?php foreach ($feeds as $f): ?>
                                <div class="p-3 rounded-xl bg-[#f7fbf8] border border-[#dcece0] flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="text-xs font-extrabold text-[#2E8B57] uppercase"><?= e($f['category']) ?></div>
                                        <div class="text-sm font-bold text-[#134E5E] truncate"><?= e($f['source']) ?></div>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full bg-[#e6f3ea] text-[#134E5E] text-[11px] font-bold shrink-0">Active</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Run History -->
            <div class="bg-white rounded-2xl p-6 border border-[#d8e9dc] shadow-sm mb-6">
                <h2 class="text-lg font-extrabold text-[#134E5E] mb-4 flex items-center gap-2">
                    <i class="fas fa-history text-[#2E8B57]"></i> Recent Sync Runs
                </h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead>
                            <tr class="border-b border-[#e4efe6] text-xs uppercase text-[#5D737E]">
                                <th class="py-2.5 pr-4">Time</th>
                                <th class="py-2.5 pr-4">Trigger</th>
                                <th class="py-2.5 pr-4">Fetched</th>
                                <th class="py-2.5 pr-4">Published</th>
                                <th class="py-2.5 pr-4">Duplicates Skipped</th>
                                <th class="py-2.5 pr-4">Users Notified</th>
                                <th class="py-2.5 pr-4">Emails Sent</th>
                                <th class="py-2.5">Status</th>
                            </tr>
                        </thead>
                        <tbody id="logsTbody">
                            <?php if (empty($logs)): ?>
                                <tr><td colspan="8" class="py-6 text-center text-[#5D737E]">No automated sync runs recorded yet. Click "Fetch &amp; Publish Real News Now" to run your first batch.</td></tr>
                            <?php else: ?>
                                <?php foreach ($logs as $lg): ?>
                                    <tr class="border-b border-[#f0f7f1]">
                                        <td class="py-2.5 pr-4 font-semibold text-[#134E5E] whitespace-nowrap"><?= e(date('M d, h:i A', strtotime((string)$lg['created_at']))) ?></td>
                                        <td class="py-2.5 pr-4"><span class="px-2 py-0.5 rounded-md bg-[#eef5f0] text-[#134E5E] text-xs font-bold"><?= e($lg['trigger_source']) ?></span></td>
                                        <td class="py-2.5 pr-4"><?= (int)$lg['fetched_count'] ?></td>
                                        <td class="py-2.5 pr-4 font-bold text-[#2E8B57]"><?= (int)$lg['published_count'] ?></td>
                                        <td class="py-2.5 pr-4"><?= (int)$lg['skipped_duplicates'] ?></td>
                                        <td class="py-2.5 pr-4"><?= (int)$lg['notified_users'] ?></td>
                                        <td class="py-2.5 pr-4"><?= (int)$lg['emailed_users'] ?></td>
                                        <td class="py-2.5">
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $lg['status'] === 'success' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' ?>">
                                                <?= e(strtoupper((string)$lg['status'])) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recently Imported Real Articles -->
            <div class="bg-white rounded-2xl p-6 border border-[#d8e9dc] shadow-sm">
                <h2 class="text-lg font-extrabold text-[#134E5E] mb-4 flex items-center gap-2">
                    <i class="fas fa-newspaper text-[#2E8B57]"></i> Latest Auto-Imported Stories
                </h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead>
                            <tr class="border-b border-[#e4efe6] text-xs uppercase text-[#5D737E]">
                                <th class="py-2.5 pr-4">Headline</th>
                                <th class="py-2.5 pr-4">Category</th>
                                <th class="py-2.5 pr-4">Source</th>
                                <th class="py-2.5 pr-4">Imported</th>
                                <th class="py-2.5">View</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentAutoNews)): ?>
                                <tr><td colspan="5" class="py-6 text-center text-[#5D737E]">No auto-imported stories yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($recentAutoNews as $art): ?>
                                    <tr class="border-b border-[#f0f7f1]">
                                        <td class="py-2.5 pr-4 font-semibold text-[#134E5E]"><?= e($art['title']) ?></td>
                                        <td class="py-2.5 pr-4"><span class="px-2 py-0.5 rounded-full bg-[#eef5f0] text-[#2E8B57] text-xs font-bold"><?= e($art['category']) ?></span></td>
                                        <td class="py-2.5 pr-4 text-[#5D737E]"><?= e($art['source_name'] ?: 'Wire') ?></td>
                                        <td class="py-2.5 pr-4 whitespace-nowrap text-[#5D737E]"><?= e(date('M d, h:i A', strtotime((string)$art['created_at']))) ?></td>
                                        <td class="py-2.5 whitespace-nowrap">
                                            <a href="../article.php?id=<?= (int)$art['id'] ?>" target="_blank" class="text-[#2E8B57] font-bold hover:underline">
                                                Open <i class="fas fa-external-link-alt text-xs"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        const csrfToken = <?= json_encode(csrf_token()) ?>;
        const syncForm = document.getElementById('syncForm');
        const syncBtn = document.getElementById('syncBtn');
        const syncAlert = document.getElementById('syncAlert');

        syncForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            syncBtn.disabled = true;
            syncBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Fetching Live Feeds & Sending Alerts...</span>';
            syncAlert.className = 'hidden';

            try {
                const res = await fetch('../api/auto-news.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken
                    },
                    body: JSON.stringify({
                        limit: parseInt(document.getElementById('syncLimit').value, 10) || 12,
                        send_email: document.getElementById('syncSendEmail').checked,
                        csrf_token: csrfToken
                    })
                });
                const data = await res.json();
                syncAlert.className = data.success
                    ? 'mb-4 p-3.5 rounded-xl text-sm font-semibold bg-green-50 text-green-800 border border-green-200'
                    : 'mb-4 p-3.5 rounded-xl text-sm font-semibold bg-red-50 text-red-800 border border-red-200';
                syncAlert.textContent = data.message || (data.success ? 'Sync finished!' : 'Sync failed.');
                if (data.success) {
                    setTimeout(() => window.location.reload(), 1600);
                }
            } catch (err) {
                syncAlert.className = 'mb-4 p-3.5 rounded-xl text-sm font-semibold bg-red-50 text-red-800 border border-red-200';
                syncAlert.textContent = 'Network or server timeout occurred while syncing.';
            } finally {
                syncBtn.disabled = false;
                syncBtn.innerHTML = '<i class="fas fa-bolt"></i> <span>Fetch &amp; Publish Real News Now</span>';
            }
        });
    </script>
</body>
</html>
