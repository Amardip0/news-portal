<?php
require_once __DIR__ . '/../config/database.php';
session_start();

// Admin authentication check
$adminRow = require_admin_auth($conn, 'login.php');

// Get statistics for analytics
$total_articles = $conn->query("SELECT COUNT(*) as count FROM news")->fetch_assoc()['count'];
$total_published = $conn->query("SELECT COUNT(*) as count FROM news WHERE status='published'")->fetch_assoc()['count'];
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_authors = $conn->query("SELECT COUNT(*) as count FROM authors")->fetch_assoc()['count'];
$total_comments = $conn->query("SELECT COUNT(*) as count FROM comments")->fetch_assoc()['count'];
$total_views = $conn->query("SELECT SUM(view_count) as total FROM (SELECT COUNT(*) as view_count FROM views GROUP BY news_id) as v")->fetch_assoc()['total'] ?? 0;

// Get today's stats
$today = date('Y-m-d');
$today_articles = $conn->query("SELECT COUNT(*) as count FROM news WHERE DATE(created_at) = '$today'")->fetch_assoc()['count'];
$today_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = '$today'")->fetch_assoc()['count'];

// Get monthly stats
$month_start = date('Y-m-01');
$month_articles = $conn->query("SELECT COUNT(*) as count FROM news WHERE created_at >= '$month_start'")->fetch_assoc()['count'];
$month_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE created_at >= '$month_start'")->fetch_assoc()['count'];

// Get popular articles
$popular_articles = $conn->query("
    SELECT n.id, n.title, n.category, n.created_at, 
           COUNT(v.id) as view_count,
           COUNT(DISTINCT c.id) as comment_count
    FROM news n
    LEFT JOIN views v ON n.id = v.news_id
    LEFT JOIN comments c ON n.id = c.news_id
    WHERE n.status = 'published'
    GROUP BY n.id
    ORDER BY view_count DESC
    LIMIT 10
");

// Get active authors
$active_authors = $conn->query("
    SELECT a.id, a.name, a.email, 
           COUNT(n.id) as article_count,
           SUM(v.view_count) as total_views
    FROM authors a
    LEFT JOIN news n ON a.id = n.author_id
    LEFT JOIN (
        SELECT news_id, COUNT(*) as view_count 
        FROM views 
        GROUP BY news_id
    ) v ON n.id = v.news_id
    GROUP BY a.id
    ORDER BY article_count DESC
    LIMIT 10
");

// Get user growth data (last 30 days)
$growth_data = $conn->query("
    SELECT DATE(created_at) as date, COUNT(*) as count
    FROM users
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date
");

// Get category distribution
$category_stats = $conn->query("
    SELECT category, COUNT(*) as count,
           ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM news), 1) as percentage
    FROM news
    WHERE status = 'published'
    GROUP BY category
    ORDER BY count DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Dashboard - Admin Panel</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --dark-green: #134E5E;
            --light-green: #71B280;
            --light-bg: #F0F7F1;
        }

        .stat-card {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            transition: all 0.3s ease;
            border: 1px solid #e5e7eb;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(19, 78, 94, 0.15);
        }

        .gradient-bg {
            background: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
        }

        .card-shadow {
            box-shadow: 0 10px 40px rgba(19, 78, 94, 0.1);
        }

        .trend-up {
            color: #10b981;
        }

        .trend-down {
            color: #ef4444;
        }
    </style>
</head>
<body class="bg-[#F0F7F1]">
    <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>
    
    <div class="main-content">
        <div class="p-6">
            <!-- Unified Forest Green Page Hero -->
            <div class="nh-page-hero">
                <div>
                    <span class="nh-hero-pill"><i class="fas fa-chart-line"></i> Platform Intelligence</span>
                    <h1>Analytics Dashboard</h1>
                    <p>Track article reach, reader growth, and engagement metrics in real time.</p>
                </div>
                <div class="nh-hero-actions">
                    <a href="dashboard.php" class="nh-hero-btn"><i class="fas fa-tachometer-alt"></i> Overview</a>
                    <a href="manage-news.php" class="nh-hero-btn nh-hero-btn-solid"><i class="fas fa-newspaper"></i> Manage News</a>
                </div>
            </div>

            <!-- Overview Stats -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="stat-card">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Articles</p>
                            <h3 class="text-2xl font-bold text-gray-900 mt-1"><?= number_format($total_articles) ?></h3>
                            <div class="flex items-center mt-2">
                                <span class="text-sm <?= $month_articles > 0 ? 'trend-up' : 'trend-down' ?>">
                                    <i class="fas fa-arrow-<?= $month_articles > 0 ? 'up' : 'down' ?> mr-1"></i>
                                    <?= $month_articles ?> this month
                                </span>
                            </div>
                        </div>
                        <div class="w-12 h-12 rounded-xl gradient-bg flex items-center justify-center">
                            <i class="fas fa-newspaper text-white text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Users</p>
                            <h3 class="text-2xl font-bold text-gray-900 mt-1"><?= number_format($total_users) ?></h3>
                            <div class="flex items-center mt-2">
                                <span class="text-sm <?= $today_users > 0 ? 'trend-up' : 'trend-down' ?>">
                                    <i class="fas fa-arrow-<?= $today_users > 0 ? 'up' : 'down' ?> mr-1"></i>
                                    <?= $today_users ?> today
                                </span>
                            </div>
                        </div>
                        <div class="w-12 h-12 rounded-xl gradient-bg flex items-center justify-center">
                            <i class="fas fa-users text-white text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Views</p>
                            <h3 class="text-2xl font-bold text-gray-900 mt-1"><?= number_format($total_views) ?></h3>
                            <div class="flex items-center mt-2">
                                <span class="text-sm text-gray-600">
                                    <i class="fas fa-chart-line mr-1"></i>
                                    All time
                                </span>
                            </div>
                        </div>
                        <div class="w-12 h-12 rounded-xl gradient-bg flex items-center justify-center">
                            <i class="fas fa-eye text-white text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Engagement Rate</p>
                            <h3 class="text-2xl font-bold text-gray-900 mt-1">
                                <?= $total_views > 0 ? round(($total_comments * 100) / $total_views, 2) : 0 ?>%
                            </h3>
                            <div class="flex items-center mt-2">
                                <span class="text-sm text-gray-600">
                                    <i class="fas fa-comments mr-1"></i>
                                    <?= number_format($total_comments) ?> comments
                                </span>
                            </div>
                        </div>
                        <div class="w-12 h-12 rounded-xl gradient-bg flex items-center justify-center">
                            <i class="fas fa-comment-dots text-white text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                <!-- User Growth Chart -->
                <div class="bg-white rounded-2xl p-6 card-shadow">
                    <h3 class="text-xl font-bold text-gray-900 mb-6">User Growth (Last 30 Days)</h3>
                    <div class="h-80">
                        <canvas id="userGrowthChart"></canvas>
                    </div>
                </div>

                <!-- Category Distribution -->
                <div class="bg-white rounded-2xl p-6 card-shadow">
                    <h3 class="text-xl font-bold text-gray-900 mb-6">Category Distribution</h3>
                    <div class="h-80">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Popular Articles -->
            <div class="bg-white rounded-2xl p-6 card-shadow mb-8">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-bold text-gray-900">Most Popular Articles</h3>
                    <a href="manage-news.php" class="text-[#71B280] hover:text-[#134E5E] transition-colors">
                        View All <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="py-3 px-4 text-left text-sm font-semibold text-gray-700">Article</th>
                                <th class="py-3 px-4 text-left text-sm font-semibold text-gray-700">Category</th>
                                <th class="py-3 px-4 text-left text-sm font-semibold text-gray-700">Views</th>
                                <th class="py-3 px-4 text-left text-sm font-semibold text-gray-700">Comments</th>
                                <th class="py-3 px-4 text-left text-sm font-semibold text-gray-700">Published</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($article = $popular_articles->fetch_assoc()): 
                                $published_date = date('M d, Y', strtotime($article['created_at']));
                            ?>
                                <tr class="border-b border-gray-100 hover:bg-gray-50">
                                    <td class="py-3 px-4">
                                        <a href="news-details.php?id=<?= $article['id'] ?>" target="_blank" 
                                           class="font-medium text-gray-900 hover:text-[#71B280] transition-colors">
                                            <?= htmlspecialchars($article['title']) ?>
                                        </a>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="px-3 py-1 bg-gray-100 text-gray-700 rounded-full text-sm">
                                            <?= htmlspecialchars($article['category']) ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="flex items-center">
                                            <i class="fas fa-eye text-gray-400 mr-2"></i>
                                            <span class="font-medium"><?= number_format($article['view_count']) ?></span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="flex items-center">
                                            <i class="fas fa-comment text-gray-400 mr-2"></i>
                                            <span class="font-medium"><?= number_format($article['comment_count']) ?></span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-gray-600"><?= $published_date ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Active Authors -->
            <div class="bg-white rounded-2xl p-6 card-shadow">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-bold text-gray-900">Most Active Authors</h3>
                    <a href="manage-authors.php" class="text-[#71B280] hover:text-[#134E5E] transition-colors">
                        View All <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php while ($author = $active_authors->fetch_assoc()): ?>
                        <div class="p-4 border border-gray-200 rounded-xl hover:shadow-lg transition-shadow">
                            <div class="flex items-center space-x-4">
                                <div class="w-12 h-12 rounded-full gradient-bg flex items-center justify-center text-white font-bold text-lg">
                                    <?= strtoupper(substr($author['name'], 0, 1)) ?>
                                </div>
                                <div class="flex-1">
                                    <h4 class="font-semibold text-gray-900"><?= htmlspecialchars($author['name']) ?></h4>
                                    <p class="text-sm text-gray-600 truncate"><?= htmlspecialchars($author['email']) ?></p>
                                </div>
                            </div>
                            <div class="mt-4 grid grid-cols-2 gap-4">
                                <div class="text-center p-3 bg-gray-50 rounded-lg">
                                    <div class="text-2xl font-bold text-[#134E5E]"><?= $author['article_count'] ?></div>
                                    <div class="text-sm text-gray-600">Articles</div>
                                </div>
                                <div class="text-center p-3 bg-gray-50 rounded-lg">
                                    <div class="text-2xl font-bold text-[#71B280]"><?= number_format($author['total_views'] ?? 0) ?></div>
                                    <div class="text-sm text-gray-600">Total Views</div>
                                </div>
                            </div>
                            <a href="author-details.php?id=<?= $author['id'] ?>" 
                               class="block mt-4 text-center px-4 py-2 bg-[#134E5E] text-white rounded-lg hover:bg-[#0d3a47] transition-colors">
                                View Profile
                            </a>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-gradient-to-br from-[#134E5E] to-[#71B280] rounded-2xl p-6 text-white">
                    <h4 class="font-semibold mb-4">Content Status</h4>
                    <div class="space-y-3">
                        <div class="flex justify-between">
                            <span>Published</span>
                            <span class="font-bold"><?= number_format($total_published) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span>Pending Review</span>
                            <span class="font-bold"><?= number_format($total_articles - $total_published) ?></span>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-6 card-shadow">
                    <h4 class="font-semibold text-gray-900 mb-4">Daily Activity</h4>
                    <div class="space-y-3">
                        <div class="flex justify-between">
                            <span class="text-gray-600">New Articles Today</span>
                            <span class="font-bold text-gray-900"><?= $today_articles ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">New Users Today</span>
                            <span class="font-bold text-gray-900"><?= $today_users ?></span>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-6 card-shadow">
                    <h4 class="font-semibold text-gray-900 mb-4">Monthly Summary</h4>
                    <div class="space-y-3">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Articles This Month</span>
                            <span class="font-bold text-gray-900"><?= $month_articles ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Users This Month</span>
                            <span class="font-bold text-gray-900"><?= $month_users ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Prepare data for charts
        <?php
        $growth_dates = [];
        $growth_counts = [];
        while ($row = $growth_data->fetch_assoc()) {
            $growth_dates[] = date('M d', strtotime($row['date']));
            $growth_counts[] = (int)$row['count'];
        }
        $categories = [];
        $categoryCounts = [];
        while ($row = $category_stats->fetch_assoc()) {
            $categories[] = $row['category'];
            $categoryCounts[] = (int)$row['count'];
        }
        ?>
        const growthData = {
            labels: <?= json_encode($growth_dates) ?>,
            datasets: [{
                label: 'New Users',
                data: <?= json_encode($growth_counts) ?>,
                borderColor: '#134E5E',
                backgroundColor: 'rgba(19, 78, 94, 0.1)',
                fill: true,
                tension: 0.4
            }]
        };

        const categoryData = {
            labels: <?= json_encode($categories) ?>,
            datasets: [{
                data: <?= json_encode($categoryCounts) ?>,
                backgroundColor: [
                    '#134E5E', '#71B280', '#9CCB86', '#5D737E',
                    '#3B82F6', '#10B981', '#F59E0B', '#EF4444',
                    '#2E8B57', '#0D9488'
                ],
                borderWidth: 1
            }]
        };

        // Initialize charts
        document.addEventListener('DOMContentLoaded', function() {
            // User Growth Chart
            const growthCtx = document.getElementById('userGrowthChart').getContext('2d');
            new Chart(growthCtx, {
                type: 'line',
                data: growthData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0, 0, 0, 0.05)'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });

            // Category Chart
            const categoryCtx = document.getElementById('categoryChart').getContext('2d');
            new Chart(categoryCtx, {
                type: 'doughnut',
                data: categoryData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                boxWidth: 12,
                                padding: 20
                            }
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>