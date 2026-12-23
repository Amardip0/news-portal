<?php
require_once __DIR__ . '/../config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    nh_redirect_to_login('login.php');
}

$user_id = (int)$_SESSION['user_id'];
ensure_user_preferences_columns($conn);
$prefMessage = '';

// Handle notification actions (Mark All Read, Clear All, Switch Alert Mode) via POST+CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    if (isset($_POST['mark_all_read'])) {
        $update_stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $update_stmt->bind_param("i", $user_id);
        $update_stmt->execute();
        $update_stmt->close();
        header("Location: notifications.php");
        exit;
    } elseif (isset($_POST['clear_all'])) {
        $del_stmt = $conn->prepare("DELETE FROM notifications WHERE user_id = ?");
        $del_stmt->bind_param("i", $user_id);
        $del_stmt->execute();
        $del_stmt->close();
        header("Location: notifications.php");
        exit;
    } elseif (isset($_POST['set_notif_mode'])) {
        $newMode = strtolower(trim((string)($_POST['set_notif_mode'] ?? 'digest')));
        if (in_array($newMode, ['digest', 'instant', 'off'], true)) {
            $inAppVal = ($newMode === 'off') ? 0 : 1;
            $mStmt = $conn->prepare("UPDATE users SET notification_mode = ?, in_app_alerts = ?, updated_at = NOW() WHERE id = ?");
            $mStmt->bind_param("sii", $newMode, $inAppVal, $user_id);
            $mStmt->execute();
            $mStmt->close();
            $prefMessage = $newMode === 'off'
                ? 'News notifications muted. You will no longer receive news alerts or news emails.'
                : ($newMode === 'digest'
                    ? 'Switched to Daily Digest mode (max 1 clean summary alert + 1 daily briefing email).'
                    : 'Switched to Instant Alerts mode.');
        }
    }
}

$curMode = 'digest';
if ($uPref = $conn->prepare("SELECT notification_mode FROM users WHERE id = ? LIMIT 1")) {
    $uPref->bind_param("i", $user_id);
    $uPref->execute();
    $uRow = $uPref->get_result()->fetch_assoc();
    if ($uRow && in_array($uRow['notification_mode'] ?? '', ['digest', 'instant', 'off'], true)) {
        $curMode = (string)$uRow['notification_mode'];
    }
    $uPref->close();
}

// Fetch all notifications for user
$query = $conn->prepare("
    SELECT n.*, news.title AS news_title
    FROM notifications n
    LEFT JOIN news ON n.news_id = news.id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
");
$query->bind_param("i", $user_id);
$query->execute();
$result = $query->get_result();

$notifications = [];
$unreadCount = 0;
while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;
    if (empty($row['is_read'])) {
        $unreadCount++;
    }
}
$totalCount = count($notifications);
$readCount = max(0, $totalCount - $unreadCount);
$query->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications â€” NewsHub India</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .nh-notif-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 16px;
            margin-bottom: 22px;
        }
        .nh-notif-stat {
            background: #ffffff;
            border: 1px solid var(--nh-border, #d8e9dc);
            border-radius: 16px;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 8px 22px rgba(19, 78, 94, 0.08);
        }
        .nh-notif-stat h4 {
            margin: 0 0 4px;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #5D737E;
        }
        .nh-notif-stat .val {
            font-size: 1.7rem;
            font-weight: 800;
            color: #134E5E;
        }
        .nh-notif-stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: linear-gradient(135deg, #134E5E, #2E8B57);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
        }
        .nh-notif-card {
            background: #ffffff;
            border: 1px solid var(--nh-border, #d8e9dc);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 12px 30px rgba(19, 78, 94, 0.09);
        }
        .nh-notif-toolbar {
            padding: 16px 22px;
            border-bottom: 1px solid #e6f2e8;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            background: #f9fcf9;
        }
        .nh-filter-group {
            display: inline-flex;
            gap: 8px;
        }
        .nh-filter-btn {
            padding: 7px 14px;
            border-radius: 999px;
            border: 1px solid #cce3d0;
            background: #ffffff;
            color: #134E5E;
            font-size: 0.84rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .nh-filter-btn.active {
            background: linear-gradient(135deg, #134E5E, #2E8B57);
            color: #ffffff;
            border-color: transparent;
        }
        .nh-notif-item {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            padding: 18px 22px;
            text-decoration: none;
            color: inherit;
            border-bottom: 1px solid #eef6ef;
            transition: background-color 0.2s ease, transform 0.2s ease;
        }
        .nh-notif-item:last-child {
            border-bottom: none;
        }
        .nh-notif-item:hover {
            background: #f4faf5;
            transform: translateX(4px);
        }
        .nh-notif-item.unread {
            background: #f0f9f2;
            border-left: 4px solid #2E8B57;
        }
        .nh-notif-avatar {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: linear-gradient(135deg, #71B280, #9CCB86);
            color: #07222b;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            flex-shrink: 0;
        }
        .nh-notif-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 4px;
            flex-wrap: wrap;
        }
        .nh-notif-title {
            font-weight: 700;
            color: #134E5E;
            font-size: 0.98rem;
        }
        .nh-notif-time {
            font-size: 0.78rem;
            color: #5D737E;
        }
        .nh-notif-msg {
            margin: 0;
            font-size: 0.9rem;
            color: #3e5560;
            line-height: 1.5;
        }
        .nh-notif-link {
            margin-top: 8px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.82rem;
            font-weight: 700;
            color: #2E8B57;
        }
        .nh-empty-box {
            text-align: center;
            padding: 56px 24px;
            color: #5D737E;
        }
    </style>
</head>
<body class="nh-user-workspace">
    <?php include __DIR__ . '/../includes/user-sidebar.php'; ?>

    <div class="nh-user-main">
        <div class="nh-page-hero">
            <div>
                <span class="nh-hero-pill"><i class="fas fa-bell"></i> Reader Alerts</span>
                <h1>Notifications Center</h1>
                <p>Stay informed with breaking story releases, updates, and account alerts.</p>
            </div>
            <div class="nh-hero-actions">
                <?php if ($unreadCount > 0): ?>
                    <form method="POST" style="margin:0;">
                        <?= csrf_field() ?>
                        <button type="submit" name="mark_all_read" class="nh-hero-btn nh-hero-btn-solid" style="cursor:pointer;">
                            <i class="fas fa-check-double"></i> Mark All Read
                        </button>
                    </form>
                <?php endif; ?>
                <?php if ($totalCount > 0): ?>
                    <form method="POST" style="margin:0;" onsubmit="return confirm('Clear all notifications from your list?');">
                        <?= csrf_field() ?>
                        <button type="submit" name="clear_all" class="nh-hero-btn" style="cursor:pointer;">
                            <i class="fas fa-trash-alt"></i> Clear All
                        </button>
                    </form>
                <?php endif; ?>
                <a href="profile.php#preferences-section" class="nh-hero-btn">
                    <i class="fas fa-sliders-h"></i> Alert Preferences
                </a>
                <a href="../index.php" class="nh-hero-btn">
                    <i class="fas fa-newspaper"></i> Browse Feed
                </a>
            </div>
        </div>

        <?php if ($prefMessage !== ''): ?>
            <div style="margin-bottom:18px;padding:13px 18px;border-radius:14px;background:#eaf7ee;border:1px solid #b9e2c4;color:#134E5E;font-weight:700;font-size:0.9rem;">
                <i class="fas fa-check-circle" style="color:#2E8B57;margin-right:8px;"></i><?= e($prefMessage) ?>
            </div>
        <?php endif; ?>

        <div class="nh-notif-card" style="margin-bottom:20px;padding:16px 22px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <div>
                <div style="font-weight:800;color:#134E5E;font-size:0.96rem;">
                    <i class="fas fa-volume-up" style="color:#2E8B57;margin-right:6px;"></i> Notification Frequency Control
                </div>
                <div style="font-size:0.82rem;color:#5D737E;margin-top:2px;">
                    Switch to <strong>Daily Digest</strong> (1 clean summary instead of 10+ alerts) or <strong>Mute</strong> anytime.
                </div>
            </div>
            <form method="POST" style="display:flex;flex-wrap:wrap;gap:8px;margin:0;">
                <?= csrf_field() ?>
                <button type="submit" name="set_notif_mode" value="digest"
                        class="nh-filter-btn <?= $curMode === 'digest' ? 'active' : '' ?>">
                    <i class="fas fa-layer-group"></i> Daily Digest (Recommended)
                </button>
                <button type="submit" name="set_notif_mode" value="instant"
                        class="nh-filter-btn <?= $curMode === 'instant' ? 'active' : '' ?>">
                    <i class="fas fa-bolt"></i> Instant
                </button>
                <button type="submit" name="set_notif_mode" value="off"
                        class="nh-filter-btn <?= $curMode === 'off' ? 'active' : '' ?>"
                        style="<?= $curMode === 'off' ? 'background:#991b1b;border-color:#991b1b;' : '' ?>">
                    <i class="fas fa-bell-slash"></i> Mute News Alerts
                </button>
            </form>
        </div>

        <div class="nh-notif-stats">
            <div class="nh-notif-stat nh-surface-card">
                <div>
                    <h4>Total Alerts</h4>
                    <div class="val"><?= $totalCount ?></div>
                </div>
                <span class="nh-notif-stat-icon"><i class="fas fa-inbox"></i></span>
            </div>
            <div class="nh-notif-stat nh-surface-card">
                <div>
                    <h4>Unread</h4>
                    <div class="val"><?= $unreadCount ?></div>
                </div>
                <span class="nh-notif-stat-icon"><i class="fas fa-envelope-open-text"></i></span>
            </div>
            <div class="nh-notif-stat nh-surface-card">
                <div>
                    <h4>Read</h4>
                    <div class="val"><?= $readCount ?></div>
                </div>
                <span class="nh-notif-stat-icon"><i class="fas fa-check-circle"></i></span>
            </div>
        </div>

        <div class="nh-notif-card">
            <div class="nh-notif-toolbar">
                <div class="nh-filter-group" role="tablist">
                    <button type="button" class="nh-filter-btn active" onclick="filterNotifs('all', this)">All (<?= $totalCount ?>)</button>
                    <button type="button" class="nh-filter-btn" onclick="filterNotifs('unread', this)">Unread (<?= $unreadCount ?>)</button>
                </div>
                <span style="font-size:0.84rem;color:#5D737E;">
                    <i class="fas fa-sync-alt" style="color:#71B280;margin-right:4px;"></i> Synced with your reader account
                </span>
            </div>

            <div id="notifListWrap">
                <?php if ($totalCount > 0): ?>
                    <?php foreach ($notifications as $notif): ?>
                        <?php $isUnread = empty($notif['is_read']); ?>
                        <a href="<?= !empty($notif['news_id']) ? '../article.php?id=' . (int)$notif['news_id'] : '../index.php' ?>"
                           class="nh-notif-item <?= $isUnread ? 'unread' : '' ?>"
                           data-state="<?= $isUnread ? 'unread' : 'read' ?>">
                            <span class="nh-notif-avatar">
                                <i class="fas <?= $isUnread ? 'fa-bell' : 'fa-newspaper' ?>"></i>
                            </span>
                            <div style="flex:1;">
                                <div class="nh-notif-meta">
                                    <span class="nh-notif-title">
                                        <?= e($notif['title']) ?>
                                        <?php if ($isUnread): ?>
                                            <span style="margin-left:8px;padding:2px 8px;border-radius:999px;background:#2E8B57;color:#fff;font-size:0.7rem;">NEW</span>
                                        <?php endif; ?>
                                    </span>
                                    <span class="nh-notif-time">
                                        <i class="far fa-clock"></i> <?= date('M d, Y h:i A', strtotime($notif['created_at'])) ?>
                                    </span>
                                </div>
                                <p class="nh-notif-msg"><?= e($notif['message']) ?></p>
                                <?php if (!empty($notif['news_title'])): ?>
                                    <span class="nh-notif-link">
                                        <i class="fas fa-arrow-right"></i> <?= e(mb_substr($notif['news_title'], 0, 72)) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="nh-empty-box">
                        <i class="fas fa-bell-slash" style="font-size:3rem;color:#9CCB86;margin-bottom:12px;"></i>
                        <h3 style="color:#134E5E;margin:0 0 6px;">No notifications yet</h3>
                        <p style="margin:0 0 18px;">When breaking stories or account updates arrive, they will appear here.</p>
                        <a href="../index.php" class="nh-hero-btn nh-hero-btn-solid" style="display:inline-flex;">
                            <i class="fas fa-compass"></i> Explore Stories
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        let currentNotifFilter = 'all';
        function filterNotifs(mode, btn) {
            currentNotifFilter = mode;
            document.querySelectorAll('.nh-filter-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            document.querySelectorAll('#notifListWrap .nh-notif-item').forEach(item => {
                if (mode === 'unread' && item.dataset.state !== 'unread') {
                    item.style.display = 'none';
                } else {
                    item.style.display = 'flex';
                }
            });
        }

        function escReaderNotif(s) {
            const d = document.createElement('div');
            d.textContent = s == null ? '' : String(s);
            return d.innerHTML;
        }

        setInterval(async function () {
            if (document.hidden) return;
            try {
                const res = await fetch('../api/notifications.php?action=fetch', { cache: 'no-store' });
                if (!res.ok) return;
                const data = await res.json();
                if (!data || !Array.isArray(data.notifications)) return;
                const wrap = document.getElementById('notifListWrap');
                if (!wrap) return;
                if (data.notifications.length === 0) return;
                wrap.innerHTML = data.notifications.map(n => {
                    const isUnread = Number(n.is_read) === 0;
                    const hideStyle = (currentNotifFilter === 'unread' && !isUnread) ? 'display:none;' : '';
                    const href = n.news_id ? `../article.php?id=${Number(n.news_id)}` : '../index.php';
                    const icon = n.type === 'admin_broadcast' ? 'fa-bullhorn' : (isUnread ? 'fa-bell' : 'fa-newspaper');
                    return `
                        <a href="${href}" class="nh-notif-item ${isUnread ? 'unread' : ''}" data-state="${isUnread ? 'unread' : 'read'}" style="${hideStyle}">
                            <span class="nh-notif-avatar"><i class="fas ${icon}"></i></span>
                            <div style="flex:1;">
                                <div class="nh-notif-meta">
                                    <span class="nh-notif-title">
                                        ${escReaderNotif(n.title)}
                                        ${isUnread ? '<span style="margin-left:8px;padding:2px 8px;border-radius:999px;background:#2E8B57;color:#fff;font-size:0.7rem;">NEW</span>' : ''}
                                    </span>
                                    <span class="nh-notif-time"><i class="far fa-clock"></i> ${escReaderNotif(n.created_at)}</span>
                                </div>
                                <p class="nh-notif-msg">${escReaderNotif(n.message)}</p>
                            </div>
                        </a>
                    `;
                }).join('');
            } catch (e) {}
        }, 10000);
    </script>
</body>
</html>
