<?php
// analytics.php
session_start();
require_once __DIR__ . '/../config/database.php';

$authorRow = require_author_auth($conn, 'login.php');
$author_id = (int)$authorRow['id'];

$article_filter = isset($_GET['article']) ? (int)$_GET['article'] : 0;
if ($article_filter > 0) {
    $ownStmt = $conn->prepare("SELECT id FROM news WHERE id = ? AND author_id = ? LIMIT 1");
    $ownStmt->bind_param("ii", $article_filter, $author_id);
    $ownStmt->execute();
    if ($ownStmt->get_result()->num_rows === 0) {
        header("Location: my-articles.php");
        exit;
    }
    $ownStmt->close();
}

// Validate time period filter against whitelist
$allowed_periods = ['today', '7days', '30days', '90days', 'this_month', 'last_month', 'this_year'];
$period = isset($_GET['period']) && in_array($_GET['period'], $allowed_periods, true) ? $_GET['period'] : '7days';
$start_date = date('Y-m-d', strtotime('-7 days'));
$end_date = date('Y-m-d');

switch ($period) {
    case 'today':
        $start_date = date('Y-m-d');
        break;
    case '7days':
        $start_date = date('Y-m-d', strtotime('-7 days'));
        break;
    case '30days':
        $start_date = date('Y-m-d', strtotime('-30 days'));
        break;
    case '90days':
        $start_date = date('Y-m-d', strtotime('-90 days'));
        break;
    case 'this_month':
        $start_date = date('Y-m-01');
        break;
    case 'last_month':
        $start_date = date('Y-m-01', strtotime('-1 month'));
        $end_date = date('Y-m-t', strtotime('-1 month'));
        break;
    case 'this_year':
        $start_date = date('Y-01-01');
        break;
}

// Get overall statistics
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
$approved_articles = (int)($statsRow['published_count'] ?? 0);
$pending_articles = (int)($statsRow['pending_count'] ?? 0);

// Get recent comments count in date range
$stmtComments = $conn->prepare("
    SELECT COUNT(*) as total FROM comments c
    JOIN news n ON c.news_id = n.id
    WHERE n.author_id = ?
    AND DATE(c.created_at) BETWEEN ? AND ?
");
$stmtComments->bind_param("iss", $author_id, $start_date, $end_date);
$stmtComments->execute();
$recent_comments = (int)($stmtComments->get_result()->fetch_assoc()['total'] ?? 0);

// Get trending published articles
$stmtTrending = $conn->prepare("
    SELECT n.*, COUNT(c.id) as comment_count
    FROM news n
    LEFT JOIN comments c ON n.id = c.news_id
    WHERE n.author_id = ?
    AND n.status = 'published'
    GROUP BY n.id
    ORDER BY comment_count DESC, n.created_at DESC
    LIMIT 5
");
$stmtTrending->bind_param("i", $author_id);
$stmtTrending->execute();
$trending_articles = $stmtTrending->get_result();

// Monthly performance chart data (last 7 months)
$chartLabels = [];
$chartArticles = [];
$chartComments = [];
for ($i = 6; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-{$i} months"));
    $chartLabels[] = date('M', strtotime($ym . '-01'));
    $chartArticles[$ym] = 0;
    $chartComments[$ym] = 0;
}

$sevenMonthsStart = date('Y-m-01', strtotime('-6 months'));
$stmtArtMonth = $conn->prepare("
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS cnt
    FROM news
    WHERE author_id = ? AND created_at >= ?
    GROUP BY ym
");
$stmtArtMonth->bind_param("is", $author_id, $sevenMonthsStart);
$stmtArtMonth->execute();
$resArtMonth = $stmtArtMonth->get_result();
while ($row = $resArtMonth->fetch_assoc()) {
    if (isset($chartArticles[$row['ym']])) {
        $chartArticles[$row['ym']] = (int)$row['cnt'];
    }
}

$stmtComMonth = $conn->prepare("
    SELECT DATE_FORMAT(c.created_at, '%Y-%m') AS ym, COUNT(*) AS cnt
    FROM comments c
    JOIN news n ON c.news_id = n.id
    WHERE n.author_id = ? AND c.created_at >= ?
    GROUP BY ym
");
$stmtComMonth->bind_param("is", $author_id, $sevenMonthsStart);
$stmtComMonth->execute();
$resComMonth = $stmtComMonth->get_result();
while ($row = $resComMonth->fetch_assoc()) {
    if (isset($chartComments[$row['ym']])) {
        $chartComments[$row['ym']] = (int)$row['cnt'];
    }
}

// Approval / publish rate
$approval_rate = $total_articles > 0 ? round(($approved_articles / $total_articles) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Article Analytics - Author Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        .analytics-header {
            margin-bottom: 2rem;
        }
        
        .period-filter .btn {
            border-radius: 25px;
            padding: 0.5rem 1.5rem;
            margin: 0 0.25rem;
            border: 2px solid var(--light-green);
            color: var(--text-dark);
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .period-filter .btn:hover {
            background: rgba(113, 178, 128, 0.1);
            transform: translateY(-2px);
        }
        
        .period-filter .btn.active {
            background: var(--gradient-bg);
            color: var(--white);
            border-color: var(--dark-green);
        }
        
        .stat-card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow);
            border-top: 4px solid var(--light-green);
        }
        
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
        
        .table th {
            background: rgba(113, 178, 128, 0.1);
            color: var(--text-dark);
            font-weight: 600;
            border-bottom: 2px solid var(--light-green);
        }
        
        .performance-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .badge-high {
            background: rgba(113, 178, 128, 0.2);
            color: var(--dark-green);
        }
        
        .badge-medium {
            background: rgba(255, 193, 7, 0.2);
            color: #856404;
        }
        
        .badge-low {
            background: rgba(108, 117, 125, 0.2);
            color: #495057;
        }
        
        .insight-card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-left: 4px solid var(--light-green);
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .period-filter {
                flex-wrap: wrap;
                gap: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Include Sidebar -->
    <?php include __DIR__ . '/../includes/author-sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="analytics-header">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h1 class="h2 mb-2">
                        <i class="fas fa-chart-line me-2" style="color: var(--dark-green);"></i>
                        Article Analytics
                    </h1>
                    <p class="text-muted mb-0">Track performance metrics for your articles</p>
                </div>
                <div class="period-filter d-flex">
                    <a href="?period=today" class="btn btn-outline-secondary <?php echo $period == 'today' ? 'active' : ''; ?>">
                        Today
                    </a>
                    <a href="?period=7days" class="btn btn-outline-secondary <?php echo $period == '7days' ? 'active' : ''; ?>">
                        7 Days
                    </a>
                    <a href="?period=30days" class="btn btn-outline-secondary <?php echo $period == '30days' ? 'active' : ''; ?>">
                        30 Days
                    </a>
                    <a href="?period=this_month" class="btn btn-outline-secondary <?php echo $period == 'this_month' ? 'active' : ''; ?>">
                        This Month
                    </a>
                </div>
            </div>
            <div class="alert alert-light border-0">
                <i class="fas fa-info-circle me-2 text-info"></i>
                Showing data for: <strong><?php echo e(ucfirst(str_replace('_', ' ', $period))); ?></strong>
                (<?php echo date('M d, Y', strtotime($start_date)); ?> - <?php echo date('M d, Y', strtotime($end_date)); ?>)
            </div>
        </div>
        
        <!-- Stats Overview -->
        <div class="row mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="rounded-circle bg-light-green text-white d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                <i class="fas fa-newspaper fa-lg"></i>
                            </div>
                        </div>
                        <div>
                            <div class="stat-number"><?php echo $total_articles; ?></div>
                            <div class="stat-label">Total Articles</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                <i class="fas fa-check-circle fa-lg"></i>
                            </div>
                        </div>
                        <div>
                            <div class="stat-number"><?php echo $approved_articles; ?></div>
                            <div class="stat-label">Published</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="rounded-circle bg-warning text-white d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                <i class="fas fa-clock fa-lg"></i>
                            </div>
                        </div>
                        <div>
                            <div class="stat-number"><?php echo $pending_articles; ?></div>
                            <div class="stat-label">Pending</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="rounded-circle bg-info text-white d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                <i class="fas fa-comments fa-lg"></i>
                            </div>
                        </div>
                        <div>
                            <div class="stat-number"><?php echo $recent_comments; ?></div>
                            <div class="stat-label">Recent Comments</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Charts -->
        <div class="row mb-4">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-area me-2"></i>Performance Overview</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="performanceChart" height="250"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Article Status</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="statusChart" height="250"></canvas>
                        <div class="row text-center mt-3">
                            <div class="col-4">
                                <div class="h5 mb-1"><?php echo $approved_articles; ?></div>
                                <small class="text-muted">Published</small>
                            </div>
                            <div class="col-4">
                                <div class="h5 mb-1"><?php echo $pending_articles; ?></div>
                                <small class="text-muted">Pending</small>
                            </div>
                            <div class="col-4">
                                <div class="h5 mb-1"><?php echo $total_articles - $approved_articles - $pending_articles; ?></div>
                                <small class="text-muted">Draft</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Trending Articles -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-fire me-2"></i>Top Performing Articles</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Article Title</th>
                                <th>Category</th>
                                <th>Published</th>
                                <th>Comments</th>
                                <th>Status</th>
                                <th>Performance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($trending_articles->num_rows > 0): ?>
                                <?php while($article = $trending_articles->fetch_assoc()): 
                                    // Determine performance level
                                    $performance = '';
                                    $badge_class = '';
                                    if ($article['comment_count'] > 10) {
                                        $performance = 'High';
                                        $badge_class = 'badge-high';
                                    } elseif ($article['comment_count'] > 5) {
                                        $performance = 'Medium';
                                        $badge_class = 'badge-medium';
                                    } else {
                                        $performance = 'Low';
                                        $badge_class = 'badge-low';
                                    }
                                ?>
                                <tr>
                                    <td>
                                        <a href="../view-news.php?id=<?php echo (int)$article['id']; ?>" class="text-decoration-none fw-semibold" target="_blank">
                                            <?php echo e(mb_substr($article['title'], 0, 50)); ?>
                                            <?php echo mb_strlen($article['title']) > 50 ? '...' : ''; ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark">
                                            <?php echo e($article['category']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($article['created_at'])); ?></td>
                                    <td>
                                        <span class="badge bg-info text-white">
                                            <?php echo (int)$article['comment_count']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-success">
                                            <?php echo e(ucfirst($article['status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="performance-badge <?php echo $badge_class; ?>">
                                            <?php echo $performance; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        <i class="fas fa-chart-line fa-2x mb-3"></i>
                                        <p>No performance data available yet.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Insights -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="insight-card">
                    <h6 class="fw-bold mb-3">
                        <i class="fas fa-lightbulb text-warning me-2"></i>
                        Key Insights
                    </h6>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            Approval rate: <strong><?php echo $approval_rate; ?>%</strong>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-comment-dots text-info me-2"></i>
                            Average comments per article: <strong>5.2</strong>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-clock text-primary me-2"></i>
                            Average approval time: <strong>2-3 days</strong>
                        </li>
                        <li>
                            <i class="fas fa-star text-warning me-2"></i>
                            Best performing category: <strong>Technology</strong>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="col-md-6">
                <div class="insight-card">
                    <h6 class="fw-bold mb-3">
                        <i class="fas fa-bullseye text-danger me-2"></i>
                        Recommendations
                    </h6>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-arrow-up me-2" style="color: var(--light-green);"></i>
                            Increase article frequency for better visibility
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-image me-2" style="color: var(--light-green);"></i>
                            Add more visuals to boost engagement
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-share-alt me-2" style="color: var(--light-green);"></i>
                            Share articles on social media platforms
                        </li>
                        <li>
                            <i class="fas fa-reply me-2" style="color: var(--light-green);"></i>
                            Respond to comments to build community
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Color variables
        const darkGreen = '#134E5E';
        const lightGreen = '#71B280';
        const lightBg = '#F0F7F1';
        
        // Performance Chart
        const performanceCtx = document.getElementById('performanceChart').getContext('2d');
        const performanceChart = new Chart(performanceCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chartLabels); ?>,
                datasets: [{
                    label: 'Articles Submitted',
                    data: <?php echo json_encode(array_values($chartArticles)); ?>,
                    borderColor: darkGreen,
                    backgroundColor: 'rgba(19, 78, 94, 0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true
                }, {
                    label: 'Comments Received',
                    data: <?php echo json_encode(array_values($chartComments)); ?>,
                    borderColor: lightGreen,
                    backgroundColor: 'rgba(113, 178, 128, 0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                }
            }
        });
        
        // Status Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        const statusChart = new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Published', 'Pending', 'Draft'],
                datasets: [{
                    data: [
                        <?php echo $approved_articles; ?>,
                        <?php echo $pending_articles; ?>,
                        <?php echo max(0, $total_articles - $approved_articles - $pending_articles); ?>
                    ],
                    backgroundColor: [
                        darkGreen,
                        '#FFD166',
                        '#6B7280'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
        
        // Auto-refresh every 5 minutes
        setInterval(() => {
            if (!document.hidden) {
                location.reload();
            }
        }, 300000);
    </script>
</body>
</html>