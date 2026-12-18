<?php
// dashboard.php
require_once __DIR__ . '/../config/database.php';
session_start();

// Check if author is logged in and active/approved
$authorRow = require_author_auth($conn, 'login.php');
$author_id = (int)$authorRow['id'];

// Get dashboard statistics
$stmtStats = $conn->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) AS published_count,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_count
    FROM news
    WHERE author_id = ?
");
$stmtStats->bind_param("i", $author_id);
$stmtStats->execute();
$statsRow = $stmtStats->get_result()->fetch_assoc() ?: [];
$total_articles = (int)($statsRow['total'] ?? 0);
$published_articles = (int)($statsRow['published_count'] ?? 0);
$pending_articles = (int)($statsRow['pending_count'] ?? 0);

$stmtComments = $conn->prepare("
    SELECT COUNT(*) as total FROM comments c
    JOIN news n ON c.news_id = n.id
    WHERE n.author_id = ?
");
$stmtComments->bind_param("i", $author_id);
$stmtComments->execute();
$total_comments = (int)($stmtComments->get_result()->fetch_assoc()['total'] ?? 0);

// Recent articles with synchronized view counts
$stmtRecent = $conn->prepare("
    SELECT n.*, GREATEST(COALESCE(n.view_count, 0), COUNT(v.id)) AS total_views
    FROM news n
    LEFT JOIN views v ON v.news_id = n.id
    WHERE n.author_id = ?
    GROUP BY n.id
    ORDER BY n.created_at DESC
    LIMIT 5
");
$stmtRecent->bind_param("i", $author_id);
$stmtRecent->execute();
$recent_articles = $stmtRecent->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Author Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --dark-green: #134E5E;
            --light-green: #71B280;
            --light-bg: #F0F7F1;
            --white: #ffffff;
            --text-dark: #134E5E;
            --text-light: #5D737E;
            --gradient-bg: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
            --gradient-light: linear-gradient(135deg, #71B280 0%, #9CCB86 100%);
            --shadow: 0 4px 20px rgba(19, 78, 94, 0.1);
            --radius: 12px;
        }
        
        body {
            background: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }
        
        .main-content {
            margin-left: 280px;
            padding: 2rem;
            min-height: 100vh;
        }
        
        .dashboard-header {
            margin-bottom: 2rem;
        }
        
        .dashboard-header h1 {
            color: var(--text-dark);
            font-weight: 700;
        }
        
        .dashboard-header p {
            color: var(--text-light);
        }
        
        .stat-card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow);
            border-top: 4px solid var(--light-green);
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            font-size: 1.5rem;
            color: var(--white);
        }
        
        .stat-icon-1 { background: var(--gradient-bg); }
        .stat-icon-2 { background: var(--gradient-light); }
        .stat-icon-3 { background: linear-gradient(135deg, #9CCB86 0%, #C1E1C1 100%); }
        .stat-icon-4 { background: linear-gradient(135deg, #5D737E 0%, #8AA2A9 100%); }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--text-dark);
            line-height: 1;
        }
        
        .stat-label {
            color: var(--text-light);
            font-weight: 600;
            margin-top: 0.5rem;
        }
        
        .card {
            border: none;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
        }
        
        .card-header {
            background: var(--white);
            border-bottom: 1px solid rgba(19, 78, 94, 0.1);
            padding: 1.25rem 1.5rem;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        .quick-action-btn {
            background: var(--gradient-bg);
            color: var(--white);
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .quick-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(19, 78, 94, 0.3);
            color: var(--white);
        }
        
        .badge-approved {
            background: var(--gradient-light);
            color: var(--white);
        }
        
        .badge-pending {
            background: linear-gradient(135deg, #FFD166 0%, #FFE8A5 100%);
            color: var(--text-dark);
        }
        
        .article-link {
            color: var(--text-dark);
            text-decoration: none;
            font-weight: 600;
        }
        
        .article-link:hover {
            color: var(--light-green);
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .stat-number {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Include Sidebar -->
    <?php include __DIR__ . '/../includes/author-sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Unified Forest Green Hero Header -->
        <div class="nh-page-hero">
            <div>
                <span class="nh-hero-pill"><i class="fas fa-pen-nib"></i> Author Studio &bull; <span id="authorLiveSyncPill">Live Sync</span></span>
                <h1 id="authorGreetingHeading">Welcome back, <?php echo htmlspecialchars($_SESSION['author_name']); ?>!</h1>
                <p>Here's an overview of your published stories, engagement, and live admin notices.</p>
            </div>
            <div class="nh-hero-actions">
                <a href="#adminMessagesCard" class="nh-hero-btn"><i class="fas fa-inbox"></i> Inbox (<span id="heroUnreadCnt">0</span>)</a>
                <a href="my-articles.php" class="nh-hero-btn"><i class="fas fa-newspaper"></i> My Articles</a>
                <a href="write-article.php" class="nh-hero-btn nh-hero-btn-solid"><i class="fas fa-plus"></i> Write New Article</a>
            </div>
        </div>
        
        <!-- Stats Overview -->
        <div class="row mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon stat-icon-1">
                        <i class="fas fa-newspaper"></i>
                    </div>
                    <div class="stat-number" id="authorStatTotal"><?php echo $total_articles; ?></div>
                    <div class="stat-label">Total Articles</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon stat-icon-2">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number" id="authorStatPublished"><?php echo $published_articles; ?></div>
                    <div class="stat-label">Published</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon stat-icon-3">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number" id="authorStatPending"><?php echo $pending_articles; ?></div>
                    <div class="stat-label">Pending Review</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon stat-icon-4">
                        <i class="fas fa-comments"></i>
                    </div>
                    <div class="stat-number" id="authorStatComments"><?php echo $total_comments; ?></div>
                    <div class="stat-label">Total Comments</div>
                </div>
            </div>
        </div>
        
        <!-- Recent Articles & Quick Actions -->
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Articles</h5>
                        <a href="my-articles.php" class="btn btn-sm btn-outline-dark">View All</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Category</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Views</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($recent_articles->num_rows > 0): ?>
                                        <?php while($article = $recent_articles->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <a href="../article.php?id=<?php echo (int)$article['id']; ?>" class="article-link" target="_blank">
                                                    <?php echo e(mb_substr($article['title'], 0, 40)); ?>
                                                    <?php echo mb_strlen($article['title']) > 40 ? '...' : ''; ?>
                                                </a>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark">
                                                    <?php echo e($article['category']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d', strtotime($article['created_at'])); ?></td>
                                            <td>
                                                <span class="badge <?php echo $article['status'] === 'published' ? 'badge-approved' : 'badge-pending'; ?>">
                                                    <?php echo e(ucfirst($article['status'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo number_format((int)($article['total_views'] ?? 0)); ?>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-4 text-muted">
                                                <i class="fas fa-newspaper fa-2x mb-3"></i>
                                                <p>No articles yet. Start writing!</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Real-Time Admin Messages & Notifications Inbox -->
                <div class="card mt-3" id="adminMessagesCard">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h5 class="mb-0">
                            <i class="fas fa-inbox me-2 text-success"></i>Admin Messages &amp; Alerts
                            <span class="badge bg-success ms-1" id="authorInboxUnreadBadge">0</span>
                        </h5>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-success" onclick="authorInboxMarkAll()">
                                <i class="fas fa-check-double me-1"></i>Mark All Read
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="nhRefreshAuthorInbox()">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body" id="authorInboxList" style="max-height:360px;overflow-y:auto;">
                        <div class="text-center text-muted py-3">Loading live messages...</div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="write-article.php" class="btn btn-lg btn-outline-dark mb-2">
                                <i class="fas fa-edit me-2"></i>Write New Article
                            </a>
                            <a href="my-articles.php" class="btn btn-lg btn-outline-dark mb-2">
                                <i class="fas fa-list me-2"></i>Manage Articles
                            </a>
                            <a href="settings.php" class="btn btn-lg btn-outline-dark mb-2">
                                <i class="fas fa-cog me-2"></i>Preferences
                            </a>
                            <a href="profile.php" class="btn btn-lg btn-outline-dark">
                                <i class="fas fa-user-cog me-2"></i>Edit Profile
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-lightbulb me-2"></i>Tips & Suggestions</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-light border-0 mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <strong>Best Time to Publish:</strong> 10 AM - 2 PM
                        </div>
                        <div class="alert alert-light border-0 mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <strong>Optimal Length:</strong> 800-1200 words
                        </div>
                        <div class="alert alert-light border-0">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <strong>Engagement Tip:</strong> Add at least 2 images
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const AUTHOR_CSRF_TOKEN = <?php echo json_encode(csrf_token()); ?>;

        function escAuthorHtml(s) {
            const d = document.createElement('div');
            d.textContent = s == null ? '' : String(s);
            return d.innerHTML;
        }

        // Update greeting based on time
        function updateGreeting() {
            const hour = new Date().getHours();
            const greeting = document.getElementById('authorGreetingHeading');
            if (greeting) {
                let timeGreeting = '';
                if (hour < 12) timeGreeting = 'Good morning';
                else if (hour < 18) timeGreeting = 'Good afternoon';
                else timeGreeting = 'Good evening';

                const name = <?php echo json_encode($_SESSION['author_name'] ?? 'Author'); ?>;
                greeting.textContent = `${timeGreeting}, ${name}!`;
            }
        }

        async function authorInboxAction(action, id = 0) {
            try {
                await fetch('../api/author-live.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': AUTHOR_CSRF_TOKEN },
                    body: JSON.stringify({ csrf_token: AUTHOR_CSRF_TOKEN, action: action, id: id })
                });
                nhRefreshAuthorInbox();
            } catch (e) {}
        }

        function authorInboxMarkAll() {
            return authorInboxAction('mark_all_read', 0);
        }

        async function nhRefreshAuthorInbox() {
            try {
                const res = await fetch('../api/author-live.php', { cache: 'no-store' });
                if (!res.ok) return;
                const data = await res.json();
                if (!data || !data.success) return;

                const setEl = (id, val) => {
                    const el = document.getElementById(id);
                    if (el && val !== undefined) el.textContent = Number(val).toLocaleString();
                };
                setEl('authorStatTotal', data.total_articles);
                setEl('authorStatPublished', data.published_articles);
                setEl('authorStatPending', data.pending_articles);
                setEl('heroUnreadCnt', data.unread_notifications);
                setEl('authorInboxUnreadBadge', data.unread_notifications);

                const syncEl = document.getElementById('authorLiveSyncPill');
                if (syncEl && data.server_time) {
                    syncEl.textContent = 'Synced ' + data.server_time;
                }

                const listEl = document.getElementById('authorInboxList');
                if (!listEl) return;
                const items = data.notifications || [];
                if (items.length === 0) {
                    listEl.innerHTML = '<div class="text-center text-muted py-4"><i class="fas fa-bell-slash fa-2x mb-2 opacity-50"></i><p class="mb-0">No messages from Admin yet.</p></div>';
                    return;
                }

                listEl.innerHTML = items.map(n => {
                    const unread = Number(n.is_read) === 0;
                    return `
                        <div class="p-3 mb-2 rounded-3 border ${unread ? 'border-success bg-light' : 'border-light bg-white'}" style="${unread ? 'border-left:4px solid #2E8B57 !important;' : ''}">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="fw-bold text-dark">
                                        ${escAuthorHtml(n.title)}
                                        ${unread ? '<span class="badge bg-success ms-1" style="font-size:0.7rem;">NEW</span>' : ''}
                                    </div>
                                    <p class="mb-1 text-muted small">${escAuthorHtml(n.message)}</p>
                                    <small class="text-secondary"><i class="far fa-clock me-1"></i>${escAuthorHtml(n.created_at)}</small>
                                </div>
                                <div class="d-flex gap-1 flex-shrink-0">
                                    ${unread ? `<button type="button" class="btn btn-sm btn-outline-success" title="Mark read" onclick="authorInboxAction('mark_read', ${n.id})"><i class="fas fa-check"></i></button>` : ''}
                                    <button type="button" class="btn btn-sm btn-outline-danger" title="Dismiss" onclick="authorInboxAction('delete', ${n.id})"><i class="fas fa-trash"></i></button>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
            } catch (e) {}
        }

        updateGreeting();
        nhRefreshAuthorInbox();
        setInterval(function () {
            if (!document.hidden) nhRefreshAuthorInbox();
        }, 8000);
    </script>
</body>
</html>