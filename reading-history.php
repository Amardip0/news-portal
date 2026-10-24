<?php
session_start();
require 'admin/config.php';

if (empty($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user info
$user_query = $conn->prepare("SELECT name, email, profile_picture FROM users WHERE id = ?");
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user_result = $user_query->get_result();
$user = $user_result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reading History - News Hub</title>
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
            --shadow: 0 10px 40px rgba(19, 78, 94, 0.1);
            --shadow-lg: 0 20px 60px rgba(19, 78, 94, 0.15);
            --radius: 16px;
        }

        body {
            background-color: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-dark);
        }

        /* Navigation */
        .main-nav {
            background: var(--gradient-bg);
            backdrop-filter: blur(10px);
            border-bottom: 2px solid rgba(113, 178, 128, 0.3);
        }

        .nav-logo {
            font-weight: 700;
            font-size: 1.5rem;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
            transition: all 0.3s ease;
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
        }

        .nav-link:hover {
            color: white;
            background: rgba(255, 255, 255, 0.1);
        }

        .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.2);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            border-radius: var(--radius);
            padding: 25px;
            text-align: center;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            border-top: 4px solid var(--light-green);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: var(--gradient-light);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            margin: 0 auto 20px;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark-green);
            line-height: 1;
            margin-bottom: 10px;
        }

        .stat-label {
            font-size: 0.9rem;
            color: var(--text-light);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }

        /* Article Cards */
        .article-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid #e2e8f0;
            height: 100%;
        }

        .article-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(19, 78, 94, 0.15);
            border-color: var(--light-green);
        }

        .article-image {
            height: 200px;
            width: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .article-card:hover .article-image {
            transform: scale(1.05);
        }

        .article-content {
            padding: 20px;
        }

        .category-badge {
            background: var(--gradient-light);
            color: white;
            font-size: 0.8rem;
            padding: 4px 12px;
            border-radius: 20px;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 12px;
        }

        .time-badge {
            background: rgba(19, 78, 94, 0.1);
            color: var(--dark-green);
            font-size: 0.8rem;
            padding: 4px 12px;
            border-radius: 20px;
        }

        .list-item {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid var(--light-green);
            transition: all 0.3s ease;
        }

        .list-item:hover {
            box-shadow: var(--shadow);
            transform: translateX(5px);
        }

        .view-toggle {
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 8px 16px;
            color: var(--text-dark);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .view-toggle.active {
            background: var(--light-green);
            color: white;
            border-color: var(--light-green);
        }

        .view-toggle:hover {
            border-color: var(--light-green);
        }

        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(113, 178, 128, 0.3);
            border-radius: 50%;
            border-top-color: var(--light-green);
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Toast Notification */
        #toastContainer {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 10000;
        }

        .toast {
            background: white;
            border-left: 4px solid var(--light-green);
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 10px;
            box-shadow: var(--shadow);
            min-width: 300px;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        /* Pagination */
        .pagination-btn {
            padding: 8px 16px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            color: var(--text-dark);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .pagination-btn:hover {
            background: var(--light-bg);
            border-color: var(--light-green);
        }

        .pagination-btn.active {
            background: var(--light-green);
            color: white;
            border-color: var(--light-green);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-icon {
            width: 100px;
            height: 100px;
            background: var(--light-bg);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        .empty-icon i {
            font-size: 48px;
            color: var(--light-green);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="main-nav navbar navbar-expand-lg sticky-top">
        <div class="container">
            <a class="nav-logo" href="index.php">
                <i class="fas fa-newspaper"></i>
                <span>News Hub</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon text-white"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-home me-1"></i> Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">
                            <i class="fas fa-user me-1"></i> Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="bookmarks.php">
                            <i class="fas fa-bookmark me-1"></i> Bookmarks
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="reading-history.php">
                            <i class="fas fa-history me-1"></i> History
                        </a>
                    </li>
                  <!-- <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i> Logout
                        </a>
                    </li> -->
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <!-- Page Header -->
        <div class="mb-5">
            <h1 class="display-6 fw-bold mb-3" style="color: var(--dark-green);">
                <i class="fas fa-history me-2"></i>Reading History
            </h1>
            <p class="text-muted mb-4">Track all the articles you've read on News Hub</p>
            
            <!-- View Toggle -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <span id="resultCount" class="text-muted">Loading...</span>
                </div>
                <div class="btn-group" role="group">
                    <button type="button" class="view-toggle active" data-view="list" onclick="setViewMode('list')">
                        <i class="fas fa-list"></i> List
                    </button>
                    <button type="button" class="view-toggle" data-view="card" onclick="setViewMode('card')">
                        <i class="fas fa-th-large"></i> Grid
                    </button>
                </div>
            </div>
        </div>

        <!-- Stats Section -->
        <div id="statsSection" class="stats-grid mb-5">
            <!-- Stats will be loaded via AJAX -->
            <div class="text-center py-5">
                <div class="loading mx-auto"></div>
                <p class="mt-3 text-muted">Loading statistics...</p>
            </div>
        </div>

        <!-- History Content -->
        <div class="card border-0 shadow-lg">
            <div class="card-header bg-transparent border-bottom py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold" style="color: var(--dark-green);">
                        <i class="fas fa-book-open me-2"></i>Recent Articles
                    </h5>
                    <button class="btn btn-outline-danger btn-sm" onclick="clearAllHistory()">
                        <i class="fas fa-trash-alt me-1"></i> Clear All
                    </button>
                </div>
            </div>
            <div class="card-body">
                <!-- Loading State -->
                <div id="loadingHistory" class="text-center py-5">
                    <div class="loading mx-auto"></div>
                    <p class="mt-3 text-muted">Loading your reading history...</p>
                </div>

                <!-- History Content -->
                <div id="historyContent" style="display: none;">
                    <!-- Content will be loaded via AJAX -->
                </div>

                <!-- Pagination -->
                <div id="paginationSection" class="mt-4 d-none">
                    <!-- Pagination will be loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div id="toastContainer"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentPage = 1;
        let currentViewMode = localStorage.getItem('history_view_mode') || 'list';
        let totalPages = 1;

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Set active view mode button
            setViewMode(currentViewMode);
            
            // Load initial data
            loadStats();
            loadHistory(currentPage, currentViewMode);
            
            // Setup auto-refresh every 30 seconds
            setInterval(() => {
                loadStats(true); // Silent refresh
            }, 30000);
        });

        // Set view mode
        function setViewMode(mode) {
            currentViewMode = mode;
            localStorage.setItem('history_view_mode', mode);
            
            // Update button states
            document.querySelectorAll('.view-toggle').forEach(btn => {
                btn.classList.remove('active');
                if (btn.dataset.view === mode) {
                    btn.classList.add('active');
                }
            });
            
            // Reload history with new view mode
            loadHistory(1, mode);
        }

        // Load statistics
        async function loadStats(silent = false) {
            try {
                const response = await fetch('ajax/get_history_stats.php');
                const data = await response.json();
                
                if (data.success) {
                    updateStatsUI(data.stats);
                    if (!silent && data.new_articles > 0) {
                        showToast(`📰 ${data.new_articles} new article${data.new_articles > 1 ? 's' : ''} added to history`, 'info');
                        // Auto-refresh history if new articles
                        loadHistory(currentPage, currentViewMode, true);
                    }
                }
            } catch (error) {
                if (!silent) showToast('Error loading statistics', 'error');
            }
        }

        // Update stats UI
        function updateStatsUI(stats) {
            const statsHtml = `
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <div class="stat-number">${stats.total_articles}</div>
                    <div class="stat-label">Total Articles</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-number">${stats.today_count}</div>
                    <div class="stat-label">Read Today</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-number">${stats.categories}</div>
                    <div class="stat-label">Categories</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-fire"></i>
                    </div>
                    <div class="stat-number">${stats.streak}</div>
                    <div class="stat-label">Day Streak</div>
                </div>
            `;
            
            document.getElementById('statsSection').innerHTML = statsHtml;
        }

        // Load history with pagination
        async function loadHistory(page = 1, viewMode = 'list', silent = false) {
            currentPage = page;
            
            try {
                // Show loading
                document.getElementById('loadingHistory').style.display = 'block';
                document.getElementById('historyContent').style.display = 'none';
                document.getElementById('paginationSection').classList.add('d-none');
                
                const response = await fetch(`ajax/get_history.php?page=${page}&view=${viewMode}`);
                const data = await response.json();
                
                if (data.success) {
                    // Hide loading
                    document.getElementById('loadingHistory').style.display = 'none';
                    
                    // Update result count
                    document.getElementById('resultCount').textContent = 
                        `Showing ${data.history.length} of ${data.total} articles`;
                    
                    // Update history content
                    updateHistoryUI(data.history, viewMode);
                    
                    // Update pagination
                    totalPages = data.total_pages;
                    updatePagination(page, data.total_pages);
                    
                    // Show content
                    document.getElementById('historyContent').style.display = 'block';
                    
                    if (!silent && page === 1) {
                        showToast('History loaded successfully', 'success');
                    }
                } else {
                    throw new Error(data.message || 'Failed to load history');
                }
            } catch (error) {
                document.getElementById('loadingHistory').style.display = 'none';
                document.getElementById('historyContent').innerHTML = `
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-exclamation-circle"></i>
                        </div>
                        <h4 class="mb-3" style="color: var(--dark-green);">Error Loading History</h4>
                        <p class="text-muted mb-4">${error.message}</p>
                        <button class="btn btn-primary" onclick="loadHistory(currentPage, currentViewMode)">
                            <i class="fas fa-redo me-1"></i> Try Again
                        </button>
                    </div>
                `;
                document.getElementById('historyContent').style.display = 'block';
                showToast('Failed to load history', 'error');
            }
        }

        // Update history UI based on view mode
        function updateHistoryUI(history, viewMode) {
            let html = '';
            
            if (history.length === 0) {
                html = `
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-history"></i>
                        </div>
                        <h4 class="mb-3" style="color: var(--dark-green);">No Reading History Yet</h4>
                        <p class="text-muted mb-4">Start reading articles to build your history!</p>
                        <a href="index.php" class="btn btn-primary">
                            <i class="fas fa-newspaper me-1"></i> Browse News
                        </a>
                    </div>
                `;
            } else if (viewMode === 'card') {
                // Grid/Card View
                html = '<div class="row g-4">';
                history.forEach(item => {
                    const readDate = new Date(item.read_at).toLocaleDateString('en-US', {
                        month: 'short',
                        day: 'numeric',
                        year: 'numeric'
                    });
                    
                    html += `
                        <div class="col-md-6 col-lg-4">
                            <div class="article-card" id="history-${item.news_id}">
                                ${item.image ? `
                                    <img src="${item.image}" alt="${item.title}" 
                                         class="article-image"
                                         onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAwIiBoZWlnaHQ9IjMwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iNDAwIiBoZWlnaHQ9IjMwMCIgZmlsbD0iI2YxZjVmOSIvPjx0ZXh0IHg9IjIwMCIgeT0iMTUwIiBmb250LWZhbWlseT0iQXJpYWwiIGZvbnQtc2l6ZT0iMTYiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZpbGw9IiM5NDk0OTQiPk5vIEltYWdlPC90ZXh0Pjwvc3ZnPg==';">` 
                                    : `
                                    <div class="article-image bg-light d-flex align-items-center justify-content-center">
                                        <i class="fas fa-newspaper fa-3x" style="color: var(--light-green);"></i>
                                    </div>`}
                                <div class="article-content">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="category-badge">${item.category}</span>
                                        <small class="time-badge">${readDate}</small>
                                    </div>
                                    <h5 class="fw-bold mb-2" style="color: var(--dark-green);">
                                        <a href="view-news.php?id=${item.news_id}" 
                                           class="text-decoration-none" 
                                           style="color: var(--dark-green);">
                                            ${item.title.substring(0, 60)}${item.title.length > 60 ? '...' : ''}
                                        </a>
                                    </h5>
                                    <p class="text-muted small mb-3">
                                        ${item.summary ? 
                                            item.summary.substring(0, 100) + (item.summary.length > 100 ? '...' : '') 
                                            : 
                                            item.content.replace(/<[^>]*>/g, '').substring(0, 100) + '...'}
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <i class="fas fa-eye me-1"></i> ${item.views} views
                                        </small>
                                        <div>
                                            <a href="view-news.php?id=${item.news_id}" 
                                               class="btn btn-sm btn-outline-primary me-2">
                                                <i class="fas fa-eye me-1"></i> Read
                                            </a>
                                            <button class="btn btn-sm btn-outline-danger" 
                                                    onclick="removeFromHistory(${item.news_id})">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
            } else {
                // List View
                history.forEach(item => {
                    const readDate = new Date(item.read_at).toLocaleDateString('en-US', {
                        month: 'short',
                        day: 'numeric',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                    
                    html += `
                        <div class="list-item" id="history-${item.news_id}">
                            <div class="row align-items-center">
                                <div class="col-md-2 mb-3 mb-md-0">
                                    ${item.image ? `
                                        <img src="${item.image}" alt="${item.title}" 
                                             class="img-fluid rounded"
                                             style="height: 120px; object-fit: cover;"
                                             onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTYwIiBoZWlnaHQ9IjEyMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTYwIiBoZWlnaHQ9IjEyMCIgZmlsbD0iI2YxZjVmOSIvPjx0ZXh0IHg9IjgwIiB5PSI2MCIgZm9udC1mYW1pbHk9IkFyaWFsIiBmb250LXNpemU9IjEyIiB0ZXh0LWFuY2hvcj0ibWlkZGxlIiBmaWxsPSIjOTQ5NDk0Ij5ObyBJbWFnZTwvdGV4dD48L3N2Zz4=';">` 
                                        : `
                                        <div class="bg-light rounded d-flex align-items-center justify-content-center" 
                                             style="height: 120px;">
                                            <i class="fas fa-newspaper fa-2x" style="color: var(--light-green);"></i>
                                        </div>`}
                                </div>
                                <div class="col-md-10">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <span class="category-badge me-2">${item.category}</span>
                                            <small class="text-muted">
                                                <i class="far fa-clock me-1"></i> ${readDate}
                                            </small>
                                        </div>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" 
                                                    type="button" data-bs-toggle="dropdown">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li>
                                                    <a class="dropdown-item" href="view-news.php?id=${item.news_id}">
                                                        <i class="fas fa-eye me-2"></i> Read Again
                                                    </a>
                                                </li>
                                                <li>
                                                    <button class="dropdown-item text-danger" 
                                                            onclick="removeFromHistory(${item.news_id})">
                                                        <i class="fas fa-trash-alt me-2"></i> Remove
                                                    </button>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                    <h5 class="fw-bold mb-2">
                                        <a href="view-news.php?id=${item.news_id}" 
                                           class="text-decoration-none" 
                                           style="color: var(--dark-green);">
                                            ${item.title}
                                        </a>
                                    </h5>
                                    <p class="text-muted mb-3">
                                        ${item.summary ? 
                                            item.summary.substring(0, 150) + (item.summary.length > 150 ? '...' : '') 
                                            : 
                                            item.content.replace(/<[^>]*>/g, '').substring(0, 150) + '...'}
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            ${item.author_name ? `<i class="fas fa-user me-1"></i> ${item.author_name} • ` : ''}
                                            <i class="fas fa-eye me-1"></i> ${item.views} views
                                        </small>
                                        <div>
                                            <a href="view-news.php?id=${item.news_id}" 
                                               class="btn btn-sm btn-primary me-2">
                                                <i class="fas fa-book-open me-1"></i> Read Article
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });
            }
            
            document.getElementById('historyContent').innerHTML = html;
        }

        // Update pagination
        function updatePagination(currentPage, totalPages) {
            if (totalPages <= 1) {
                document.getElementById('paginationSection').classList.add('d-none');
                return;
            }
            
            let paginationHtml = '<nav><ul class="pagination justify-content-center">';
            
            // Previous button
            if (currentPage > 1) {
                paginationHtml += `
                    <li class="page-item">
                        <a class="page-link pagination-btn" href="javascript:void(0)" 
                           onclick="loadHistory(${currentPage - 1}, currentViewMode)">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </li>
                `;
            }
            
            // Page numbers
            for (let i = 1; i <= totalPages; i++) {
                if (i === 1 || i === totalPages || (i >= currentPage - 2 && i <= currentPage + 2)) {
                    paginationHtml += `
                        <li class="page-item ${i === currentPage ? 'active' : ''}">
                            <a class="page-link pagination-btn ${i === currentPage ? 'active' : ''}" 
                               href="javascript:void(0)" onclick="loadHistory(${i}, currentViewMode)">
                                ${i}
                            </a>
                        </li>
                    `;
                } else if (i === currentPage - 3 || i === currentPage + 3) {
                    paginationHtml += '<li class="page-item disabled"><span class="page-link">...</span></li>';
                }
            }
            
            // Next button
            if (currentPage < totalPages) {
                paginationHtml += `
                    <li class="page-item">
                        <a class="page-link pagination-btn" href="javascript:void(0)" 
                           onclick="loadHistory(${currentPage + 1}, currentViewMode)">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                `;
            }
            
            paginationHtml += '</ul></nav>';
            document.getElementById('paginationSection').innerHTML = paginationHtml;
            document.getElementById('paginationSection').classList.remove('d-none');
        }

        // Remove article from history
        async function removeFromHistory(newsId) {
            if (!confirm('Are you sure you want to remove this article from your reading history?')) {
                return;
            }
            
            try {
                const response = await fetch('ajax/remove_history.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ news_id: newsId })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Remove from UI with animation
                    const element = document.getElementById(`history-${newsId}`);
                    if (element) {
                        element.style.opacity = '0';
                        element.style.transform = 'translateX(-20px)';
                        setTimeout(() => {
                            element.remove();
                            // Reload stats and history
                            loadStats();
                            loadHistory(currentPage, currentViewMode, true);
                            showToast('Article removed from history', 'success');
                        }, 300);
                    }
                } else {
                    throw new Error(data.message || 'Failed to remove article');
                }
            } catch (error) {
                showToast(error.message, 'error');
            }
        }

        // Clear all history
        async function clearAllHistory() {
            if (!confirm('Are you sure you want to clear ALL reading history? This action cannot be undone.')) {
                return;
            }
            
            try {
                const response = await fetch('ajax/clear_history.php', {
                    method: 'POST'
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showToast('All history cleared successfully', 'success');
                    // Reload everything
                    loadStats();
                    loadHistory(1, currentViewMode);
                } else {
                    throw new Error(data.message || 'Failed to clear history');
                }
            } catch (error) {
                showToast(error.message, 'error');
            }
        }

        // Show toast notification
        function showToast(message, type = 'success') {
            const toastContainer = document.getElementById('toastContainer');
            const toastId = 'toast-' + Date.now();
            
            const icon = {
                success: 'fas fa-check-circle',
                error: 'fas fa-exclamation-circle',
                warning: 'fas fa-exclamation-triangle',
                info: 'fas fa-info-circle'
            }[type];
            
            const color = {
                success: 'var(--light-green)',
                error: '#dc3545',
                warning: '#ffc107',
                info: '#0dcaf0'
            }[type];
            
            const toastHtml = `
                <div id="${toastId}" class="toast" style="border-left-color: ${color};">
                    <div class="d-flex align-items-center">
                        <i class="${icon} me-3" style="color: ${color}; font-size: 1.2rem;"></i>
                        <div class="flex-grow-1">
                            <strong>${type.charAt(0).toUpperCase() + type.slice(1)}!</strong>
                            <div class="text-muted small">${message}</div>
                        </div>
                        <button type="button" class="btn-close" onclick="this.closest('.toast').remove()"></button>
                    </div>
                </div>
            `;
            
            toastContainer.insertAdjacentHTML('afterbegin', toastHtml);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                const toast = document.getElementById(toastId);
                if (toast) {
                    toast.remove();
                }
            }, 5000);
        }

        // Check for new articles periodically
        setInterval(async () => {
            try {
                const response = await fetch('ajax/check_new_history.php');
                const data = await response.json();
                
                if (data.success && data.new_count > 0) {
                    showToast(`📰 ${data.new_count} new article${data.new_count > 1 ? 's' : ''} added`, 'info');
                    // Refresh stats and current page
                    loadStats(true);
                    loadHistory(currentPage, currentViewMode, true);
                }
            } catch (error) {
                console.error('Error checking for new history:', error);
            }
        }, 60000); // Check every minute
    </script>
</body>
</html>