<?php
require_once __DIR__ . '/../config/database.php';
session_start();
require_once __DIR__ . '/../config/mail.php';

$adminRow = require_admin_auth($conn, 'login.php');

$authorsList = [];
$aRes = $conn->query("SELECT id, name, email FROM authors WHERE author_status IN ('approved','active') ORDER BY name ASC");
while ($aRes && ($r = $aRes->fetch_assoc())) {
    $authorsList[] = $r;
}

$usersList = [];
$uRes = $conn->query("SELECT id, name, email FROM users ORDER BY name ASC LIMIT 200");
while ($uRes && ($r = $uRes->fetch_assoc())) {
    $usersList[] = $r;
}

$recentArticles = [];
$nRes = $conn->query("SELECT id, title, category FROM news WHERE status = 'published' ORDER BY created_at DESC LIMIT 40");
while ($nRes && ($nr = $nRes->fetch_assoc())) {
    $recentArticles[] = $nr;
}

$cfg = get_mailer_config();
$resendReady = !empty($cfg['resend_api_key']);
$smtpReady = ($cfg['smtp_user'] !== '' && $cfg['smtp_pass'] !== '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Real-Time Broadcast &amp; Email â€” Admin Console</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#F0F7F1]">
    <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>

    <div class="main-content">
        <div class="max-w-7xl mx-auto">
            <div class="nh-page-hero">
                <div>
                    <span class="nh-hero-pill"><i class="fas fa-bullhorn"></i> Live Communications</span>
                    <h1>Real-Time Messages &amp; Email Hub</h1>
                    <p>Choose ready-made templates and pick exact Authors or Readers to message and email instantly.</p>
                </div>
                <div class="nh-hero-actions">
                    <span class="nh-hero-btn" style="cursor:default;">
                        <span class="inline-block w-2 h-2 rounded-full bg-[#9CCB86] animate-pulse"></span>
                        <span id="livePulseClock">Live Sync</span>
                    </span>
                    <a href="dashboard.php" class="nh-hero-btn nh-hero-btn-solid"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
                <div class="stat-card bg-white rounded-2xl p-5 border border-[#d8e9dc] shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-[#5D737E]">Approved Authors</div>
                        <div class="text-2xl font-extrabold text-[#134E5E] mt-1" id="statAuthors"><?= count($authorsList) ?></div>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-[#134E5E] to-[#2E8B57] text-white flex items-center justify-center">
                        <i class="fas fa-pen-nib"></i>
                    </div>
                </div>
                <div class="stat-card bg-white rounded-2xl p-5 border border-[#d8e9dc] shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-[#5D737E]">Registered Readers</div>
                        <div class="text-2xl font-extrabold text-[#134E5E] mt-1" id="statUsers"><?= count($usersList) ?></div>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-[#134E5E] to-[#2E8B57] text-white flex items-center justify-center">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="stat-card bg-white rounded-2xl p-5 border border-[#d8e9dc] shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-[#5D737E]">Sender Mail Config</div>
                        <div class="text-sm font-bold text-[#134E5E] mt-1" id="statSmtp">
                            <?= $resendReady
                                ? 'Resend API (' . e($cfg['resend_from_email']) . ')' . ($smtpReady ? ' + SMTP Fallback' : '')
                                : ($smtpReady ? 'Live SMTP (' . e($cfg['smtp_user']) . ')' : 'Dev Mail Log (Set RESEND_API_KEY or SMTP)') ?>
                        </div>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-[#71B280] to-[#9CCB86] text-[#07222b] flex items-center justify-center">
                        <i class="fas fa-envelope-open-text"></i>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Composer with Templates + Multi-Author Selection -->
                <div class="lg:col-span-6">
                    <div class="bg-white rounded-2xl p-6 shadow-sm border border-[#d8e9dc] nh-surface-card">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                            <h2 class="text-lg font-extrabold text-[#134E5E] flex items-center gap-2">
                                <i class="fas fa-paper-plane text-[#2E8B57]"></i> Compose Message &amp; Email
                            </h2>
                            <button type="button" onclick="saveCurrentAsTemplate()"
                                    class="px-3 py-1.5 rounded-lg bg-[#F0F7F1] text-[#134E5E] text-xs font-bold border border-[#cce3d0] hover:bg-[#e1efe3]">
                                <i class="fas fa-bookmark mr-1"></i> Save as Template
                            </button>
                        </div>

                        <div id="broadcastAlert" class="hidden mb-4 p-3.5 rounded-xl text-sm font-semibold"></div>

                        <!-- Quick Templates Strip -->
                        <div class="mb-4 p-3.5 rounded-xl bg-[#f6fbf7] border border-[#dcece0]">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-[#134E5E]">
                                    <i class="fas fa-magic text-[#2E8B57] mr-1"></i> Ready-Made Templates
                                </span>
                                <span class="text-[11px] text-[#5D737E]">Click any template to auto-fill</span>
                            </div>
                            <div id="templatePills" class="flex flex-wrap gap-1.5">
                                <span class="text-xs text-gray-500">Loading templates...</span>
                            </div>
                        </div>

                        <form id="broadcastForm" class="space-y-4">
                            <div>
                                <label class="block text-sm font-semibold text-[#134E5E] mb-1.5">Who should receive this?</label>
                                <select id="audienceSelect" class="w-full px-3.5 py-2.5 rounded-xl border border-[#cce3d0] bg-[#fbfdfb] text-sm font-semibold text-[#102a33]">
                                    <option value="selected_authors">Select Specific Authors (Checkboxes)</option>
                                    <option value="authors">All Approved Authors</option>
                                    <option value="category_fans">Readers by Favorite Category (Event / Topic Alert)</option>
                                    <option value="selected_users">Select Specific Readers (Checkboxes)</option>
                                    <option value="users">All Registered Readers</option>
                                    <option value="all">Everyone (All Authors + All Readers)</option>
                                </select>
                            </div>

                            <!-- Favorite Category Target -->
                            <div id="categoryFansWrap" class="hidden p-3.5 rounded-xl border border-[#cce3d0] bg-[#fbfdfb]">
                                <label class="block text-xs font-bold text-[#134E5E] mb-1.5">Target Favorite Category</label>
                                <select id="targetCategorySelect" class="w-full px-3 py-2 rounded-lg border border-[#d8e9dc] bg-white text-sm">
                                    <option value="Technology">Technology</option>
                                    <option value="Business">Business</option>
                                    <option value="World">World</option>
                                    <option value="Sports">Sports</option>
                                    <option value="Health">Health</option>
                                    <option value="Entertainment">Entertainment</option>
                                    <option value="Politics">Politics</option>
                                    <option value="Science">Science</option>
                                    <option value="Education">Education</option>
                                </select>
                            </div>

                            <!-- Multi-Select Author Box -->
                            <div id="multiAuthorWrap" class="p-3.5 rounded-xl border border-[#cce3d0] bg-[#fbfdfb]">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <span class="text-xs font-bold text-[#134E5E]">
                                        Pick Authors <span id="authorSelectedCount" class="ml-1 px-2 py-0.5 rounded-full bg-[#134E5E] text-white text-[11px]">0 selected</span>
                                    </span>
                                    <div class="flex items-center gap-2 text-xs">
                                        <button type="button" onclick="toggleAllCheckboxes('author-chk', true)" class="text-[#2E8B57] font-bold hover:underline">Select All</button>
                                        <span class="text-gray-300">|</span>
                                        <button type="button" onclick="toggleAllCheckboxes('author-chk', false)" class="text-gray-500 font-semibold hover:underline">Clear</button>
                                    </div>
                                </div>
                                <input type="text" id="authorSearchInput" placeholder="Search author by name or email..."
                                       oninput="filterRecipientList('authorSearchInput', '#authorCheckboxList .rec-item')"
                                       class="w-full px-3 py-1.5 mb-2 rounded-lg border border-[#d8e9dc] bg-white text-xs">
                                <div id="authorCheckboxList" class="max-h-44 overflow-y-auto space-y-1 pr-1">
                                    <?php foreach ($authorsList as $au): ?>
                                        <label class="rec-item flex items-center gap-2.5 p-2 rounded-lg hover:bg-[#eef7f0] cursor-pointer text-xs border border-transparent hover:border-[#d8e9dc]"
                                               data-search="<?= e(strtolower($au['name'] . ' ' . $au['email'])) ?>">
                                            <input type="checkbox" class="author-chk w-4 h-4 accent-[#2E8B57]" value="<?= (int)$au['id'] ?>" onchange="updateSelectedBadges()">
                                            <span class="flex-1 min-w-0">
                                                <span class="block font-bold text-[#134E5E] truncate"><?= e($au['name']) ?></span>
                                                <span class="block text-gray-500 truncate"><?= e($au['email']) ?></span>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Multi-Select Reader Box -->
                            <div id="multiUserWrap" class="hidden p-3.5 rounded-xl border border-[#cce3d0] bg-[#fbfdfb]">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <span class="text-xs font-bold text-[#134E5E]">
                                        Pick Readers <span id="userSelectedCount" class="ml-1 px-2 py-0.5 rounded-full bg-[#134E5E] text-white text-[11px]">0 selected</span>
                                    </span>
                                    <div class="flex items-center gap-2 text-xs">
                                        <button type="button" onclick="toggleAllCheckboxes('user-chk', true)" class="text-[#2E8B57] font-bold hover:underline">Select All</button>
                                        <span class="text-gray-300">|</span>
                                        <button type="button" onclick="toggleAllCheckboxes('user-chk', false)" class="text-gray-500 font-semibold hover:underline">Clear</button>
                                    </div>
                                </div>
                                <input type="text" id="userSearchInput" placeholder="Search reader by name or email..."
                                       oninput="filterRecipientList('userSearchInput', '#userCheckboxList .rec-item')"
                                       class="w-full px-3 py-1.5 mb-2 rounded-lg border border-[#d8e9dc] bg-white text-xs">
                                <div id="userCheckboxList" class="max-h-44 overflow-y-auto space-y-1 pr-1">
                                    <?php foreach ($usersList as $ur): ?>
                                        <label class="rec-item flex items-center gap-2.5 p-2 rounded-lg hover:bg-[#eef7f0] cursor-pointer text-xs border border-transparent hover:border-[#d8e9dc]"
                                               data-search="<?= e(strtolower($ur['name'] . ' ' . $ur['email'])) ?>">
                                            <input type="checkbox" class="user-chk w-4 h-4 accent-[#2E8B57]" value="<?= (int)$ur['id'] ?>" onchange="updateSelectedBadges()">
                                            <span class="flex-1 min-w-0">
                                                <span class="block font-bold text-[#134E5E] truncate"><?= e($ur['name']) ?></span>
                                                <span class="block text-gray-500 truncate"><?= e($ur['email']) ?></span>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-[#134E5E] mb-1.5">Subject / Title</label>
                                <input type="text" id="broadcastTitle" maxlength="255" required
                                       placeholder="e.g., Urgent Story Assignment"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-[#cce3d0] bg-[#fbfdfb] text-sm">
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="block text-sm font-semibold text-[#134E5E]">Message Body</label>
                                    <span class="text-[11px] text-[#2E8B57] font-semibold">Use <code>{name}</code> for auto greeting</span>
                                </div>
                                <textarea id="broadcastMessage" rows="6" required
                                          placeholder="Write message or click a template above..."
                                          class="w-full px-3.5 py-2.5 rounded-xl border border-[#cce3d0] bg-[#fbfdfb] text-sm"></textarea>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 p-3.5 rounded-xl bg-[#f6fbf7] border border-[#dcece0]">
                                <div>
                                    <label class="block text-xs font-bold text-[#134E5E] mb-1">Attach Story Link (Optional)</label>
                                    <select id="linkedNewsId" class="w-full px-3 py-2 rounded-lg border border-[#d8e9dc] bg-white text-xs">
                                        <option value="0">None (Link to Main Feed / Studio)</option>
                                        <?php foreach ($recentArticles as $na): ?>
                                            <option value="<?= (int)$na['id'] ?>">[<?= e($na['category']) ?>] <?= e(mb_substr($na['title'], 0, 55)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-[#134E5E] mb-1">Email Button Text (CTA)</label>
                                    <input type="text" id="ctaLabelInput" placeholder="e.g., Read Story Now / Join Event"
                                           class="w-full px-3 py-2 rounded-lg border border-[#d8e9dc] bg-white text-xs">
                                </div>
                            </div>

                            <label class="flex items-center gap-2.5 text-sm text-[#102a33] font-medium cursor-pointer select-none">
                                <input type="checkbox" id="sendEmailCheck" checked class="w-4 h-4 accent-[#2E8B57]">
                                <span>Send real-time Email via PHPMailer alongside Dashboard notification</span>
                            </label>

                            <button type="submit" id="sendBroadcastBtn"
                                    class="w-full py-3 rounded-xl bg-gradient-to-r from-[#134E5E] to-[#2E8B57] text-white font-bold text-sm hover:opacity-95 transition shadow-md flex items-center justify-center gap-2">
                                <i class="fas fa-bolt"></i>
                                <span>Send to Selected Recipients</span>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Live Broadcast Feed & History -->
                <div class="lg:col-span-6">
                    <div class="bg-white rounded-2xl p-6 shadow-sm border border-[#d8e9dc] nh-surface-card">
                        <div class="flex items-center justify-between gap-3 mb-4">
                            <h2 class="text-lg font-extrabold text-[#134E5E] flex items-center gap-2">
                                <i class="fas fa-stream text-[#2E8B57]"></i> Sent Broadcast History
                            </h2>
                            <button type="button" onclick="loadBroadcastState()"
                                    class="px-3.5 py-1.5 rounded-lg bg-[#F0F7F1] text-[#134E5E] text-xs font-bold border border-[#cce3d0] hover:bg-[#e1efe3]">
                                <i class="fas fa-sync-alt mr-1"></i> Refresh
                            </button>
                        </div>

                        <div id="broadcastHistoryList" class="space-y-3 max-h-[680px] overflow-y-auto pr-1">
                            <div class="text-center py-10 text-gray-500 text-sm">Loading history...</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;
        let cachedTemplates = [];

        function escHtml(s) {
            const d = document.createElement('div');
            d.textContent = s == null ? '' : String(s);
            return d.innerHTML;
        }

        const audienceSelect = document.getElementById('audienceSelect');
        function syncAudiencePanels() {
            const v = audienceSelect.value;
            document.getElementById('multiAuthorWrap').classList.toggle('hidden', v !== 'selected_authors');
            document.getElementById('multiUserWrap').classList.toggle('hidden', v !== 'selected_users');
            document.getElementById('categoryFansWrap').classList.toggle('hidden', v !== 'category_fans');
        }
        audienceSelect.addEventListener('change', syncAudiencePanels);
        syncAudiencePanels();

        function filterRecipientList(inputId, itemSelector) {
            const q = (document.getElementById(inputId).value || '').trim().toLowerCase();
            document.querySelectorAll(itemSelector).forEach(el => {
                const hay = el.dataset.search || '';
                el.style.display = (q === '' || hay.includes(q)) ? 'flex' : 'none';
            });
        }

        function toggleAllCheckboxes(cls, checked) {
            document.querySelectorAll('.' + cls).forEach(cb => {
                const row = cb.closest('.rec-item');
                if (!checked || !row || row.style.display !== 'none') {
                    cb.checked = checked;
                }
            });
            updateSelectedBadges();
        }

        function updateSelectedBadges() {
            const aCnt = document.querySelectorAll('.author-chk:checked').length;
            const uCnt = document.querySelectorAll('.user-chk:checked').length;
            document.getElementById('authorSelectedCount').textContent = aCnt + ' selected';
            document.getElementById('userSelectedCount').textContent = uCnt + ' selected';
        }

        function applyTemplate(tplId) {
            const tpl = cachedTemplates.find(t => Number(t.id) === Number(tplId));
            if (!tpl) return;
            document.getElementById('broadcastTitle').value = tpl.title;
            document.getElementById('broadcastMessage').value = tpl.message;
            document.querySelectorAll('.tpl-pill-btn').forEach(b => {
                const active = Number(b.dataset.tplId) === Number(tplId);
                b.className = 'tpl-pill-btn inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition border ' +
                    (active ? 'bg-[#134E5E] text-white border-[#134E5E]' : 'bg-white text-[#134E5E] border-[#cce3d0] hover:bg-[#e8f5eb]');
            });
        }

        async function saveCurrentAsTemplate() {
            const title = document.getElementById('broadcastTitle').value.trim();
            const message = document.getElementById('broadcastMessage').value.trim();
            if (!title || !message) {
                showAlert(false, 'Enter Subject and Message first before saving as a template.');
                return;
            }
            const name = prompt('Enter a short template name (e.g., "Festival Greeting"):');
            if (!name || !name.trim()) return;
            const aud = audienceSelect.value;
            const category = (aud === 'users' || aud === 'selected_users') ? 'reader' : (aud === 'all' ? 'general' : 'author');

            const res = await fetch('../api/admin-broadcast.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
                body: JSON.stringify({ csrf_token: CSRF_TOKEN, action: 'save_template', name: name.trim(), category, title, message })
            });
            const d = await res.json();
            if (d && d.success) {
                showAlert(true, `Template "${name.trim()}" saved!`);
                loadBroadcastState();
            } else {
                showAlert(false, (d && d.error) ? d.error : 'Could not save template.');
            }
        }

        async function deleteTemplate(id, ev) {
            ev.stopPropagation();
            const res = await fetch('../api/admin-broadcast.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
                body: JSON.stringify({ csrf_token: CSRF_TOKEN, action: 'delete_template', id })
            });
            const d = await res.json();
            if (d && d.success) loadBroadcastState();
        }

        function showAlert(ok, msg) {
            const box = document.getElementById('broadcastAlert');
            box.className = 'mb-4 p-3.5 rounded-xl text-sm font-semibold ' + (ok
                ? 'bg-green-50 border border-green-200 text-green-800'
                : 'bg-red-50 border border-red-200 text-red-800');
            box.textContent = msg;
            box.classList.remove('hidden');
        }

        document.getElementById('broadcastForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const audience = audienceSelect.value;
            const authorIds = Array.from(document.querySelectorAll('.author-chk:checked')).map(c => Number(c.value));
            const userIds   = Array.from(document.querySelectorAll('.user-chk:checked')).map(c => Number(c.value));

            const btn = document.getElementById('sendBroadcastBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Dispatching...</span>';

            try {
                const res = await fetch('../api/admin-broadcast.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
                    body: JSON.stringify({
                        csrf_token: CSRF_TOKEN,
                        action: 'send',
                        audience: audience,
                        author_ids: authorIds,
                        user_ids: userIds,
                        target_category: document.getElementById('targetCategorySelect').value,
                        news_id: Number(document.getElementById('linkedNewsId').value || 0),
                        cta_label: document.getElementById('ctaLabelInput').value.trim(),
                        title: document.getElementById('broadcastTitle').value.trim(),
                        message: document.getElementById('broadcastMessage').value.trim(),
                        send_email: document.getElementById('sendEmailCheck').checked ? 1 : 0
                    })
                });
                const data = await res.json();
                if (data && data.success) {
                    const emailNote = document.getElementById('sendEmailCheck').checked
                        ? ` | Emails: ${data.email_sent_count} sent` + (data.smtp_configured ? '' : ' (dev log)')
                        : '';
                    showAlert(true, `Delivered to ${data.in_app_count} selected inbox(es)${emailNote}.`);
                    loadBroadcastState();
                } else {
                    showAlert(false, (data && data.error) ? data.error : 'Failed to send broadcast.');
                }
            } catch (err) {
                showAlert(false, 'Network error while sending broadcast.');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-bolt"></i><span>Send to Selected Recipients</span>';
            }
        });

        async function deleteBroadcast(id) {
            try {
                const res = await fetch('../api/admin-broadcast.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
                    body: JSON.stringify({ csrf_token: CSRF_TOKEN, action: 'delete', id: id })
                });
                const d = await res.json();
                if (d && d.success) loadBroadcastState();
            } catch (e) {}
        }

        function audienceLabel(aud) {
            const map = {
                all: 'Everyone',
                authors: 'All Authors',
                selected_authors: 'Selected Authors',
                users: 'All Readers',
                selected_users: 'Selected Readers',
                category_fans: 'Topic / Event Fans',
                single_author: 'Direct Author',
                single_user: 'Direct Reader'
            };
            return map[aud] || aud;
        }

        async function loadBroadcastState() {
            try {
                const res = await fetch('../api/admin-broadcast.php', { cache: 'no-store' });
                const data = await res.json();
                if (!data || !data.success) return;

                document.getElementById('statAuthors').textContent = data.authors_count;
                document.getElementById('statUsers').textContent = data.users_count;
                document.getElementById('livePulseClock').textContent = 'Synced ' + data.server_time;

                cachedTemplates = data.templates || [];
                const pillsWrap = document.getElementById('templatePills');
                if (cachedTemplates.length > 0) {
                    pillsWrap.innerHTML = cachedTemplates.map(t => `
                        <button type="button" data-tpl-id="${t.id}" onclick="applyTemplate(${t.id})"
                                class="tpl-pill-btn inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition border bg-white text-[#134E5E] border-[#cce3d0] hover:bg-[#e8f5eb]">
                            <i class="fas ${t.category === 'reader' ? 'fa-newspaper' : (t.category === 'general' ? 'fa-cog' : 'fa-pen-nib')} text-[#2E8B57]"></i>
                            <span>${escHtml(t.name)}</span>
                            ${t.is_default == 0 ? `<span onclick="deleteTemplate(${t.id}, event)" title="Remove custom template" class="ml-1 text-red-500 hover:text-red-700">&times;</span>` : ''}
                        </button>
                    `).join('');
                }

                const wrap = document.getElementById('broadcastHistoryList');
                if (!data.broadcasts || data.broadcasts.length === 0) {
                    wrap.innerHTML = '<div class="text-center py-10 text-gray-500 text-sm">No broadcasts sent yet.</div>';
                    return;
                }

                wrap.innerHTML = data.broadcasts.map(b => `
                    <div class="p-4 rounded-xl border border-[#e3efe6] bg-[#fafdfb] hover:bg-[#f2f9f4] transition">
                        <div class="flex items-start justify-between gap-2 mb-1.5">
                            <div>
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#134E5E] text-white mr-2">
                                    ${escHtml(audienceLabel(b.audience))}
                                </span>
                                <span class="font-bold text-[#134E5E] text-sm">${escHtml(b.title)}</span>
                            </div>
                            <button type="button" onclick="deleteBroadcast(${b.id})" title="Delete log"
                                    class="text-gray-400 hover:text-red-600 text-xs px-1.5 py-0.5">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                        <p class="text-sm text-gray-600 mb-2 whitespace-pre-line">${escHtml(b.message)}</p>
                        <div class="flex flex-wrap items-center justify-between text-xs text-gray-500 gap-2">
                            <span>
                                <i class="fas fa-bell text-[#2E8B57] mr-1"></i> ${b.in_app_count} in-app
                                &nbsp;&bull;&nbsp;
                                <i class="fas fa-envelope text-[#134E5E] mr-1"></i> ${b.email_sent_count} emails
                            </span>
                            <span>${escHtml(b.created_at)} &bull; By ${escHtml(b.admin_name)}</span>
                        </div>
                    </div>
                `).join('');
            } catch (e) {}
        }

        loadBroadcastState();
        setInterval(loadBroadcastState, 12000);
    </script>
</body>
</html>
