<?php
// my-articles.php
session_start();
require_once __DIR__ . '/../config/database.php';

$authorRow = require_author_auth($conn, 'login.php');
$author_id = (int)$authorRow['id'];
$action_success = '';
$action_error = '';

// Handle article delete (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_article_id'])) {
    if (!verify_csrf()) {
        $action_error = "Invalid security token. Please refresh and try again.";
    } else {
        $del_id = (int)$_POST['delete_article_id'];
        if ($del_id > 0) {
            $del_stmt = $conn->prepare("DELETE FROM news WHERE id = ? AND author_id = ?");
            $del_stmt->bind_param("ii", $del_id, $author_id);
            if ($del_stmt->execute() && $del_stmt->affected_rows > 0) {
                $action_success = "Article deleted successfully.";
            } else {
                $action_error = "Article could not be deleted.";
            }
        }
    }
}

// Search and filter
$search = trim((string)($_GET['search'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$category = trim((string)($_GET['category'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

$whereSql = "author_id = ?";
$types = "i";
$params = [$author_id];

if ($search !== '') {
    $whereSql .= " AND (title LIKE ? OR content LIKE ?)";
    $like = '%' . $search . '%';
    $types .= "ss";
    $params[] = $like;
    $params[] = $like;
}

if ($status !== '' && $status !== 'all') {
    $whereSql .= " AND status = ?";
    $types .= "s";
    $params[] = $status;
}

if ($category !== '' && $category !== 'all') {
    $whereSql .= " AND category = ?";
    $types .= "s";
    $params[] = $category;
}

// Count total matching articles
$countSql = "SELECT COUNT(*) AS total FROM news WHERE {$whereSql}";
$countStmt = $conn->prepare($countSql);
$countStmt->bind_param($types, ...$params);
$countStmt->execute();
$total_filtered = (int)($countStmt->get_result()->fetch_assoc()['total'] ?? 0);
$total_pages = max(1, (int)ceil($total_filtered / $per_page));
if ($page > $total_pages) {
    $page = $total_pages;
    $offset = ($page - 1) * $per_page;
}

$listSql = "SELECT * FROM news WHERE {$whereSql} ORDER BY created_at DESC LIMIT ? OFFSET ?";
$listTypes = $types . "ii";
$listParams = array_merge($params, [$per_page, $offset]);
$listStmt = $conn->prepare($listSql);
$listStmt->bind_param($listTypes, ...$listParams);
$listStmt->execute();
$articles = $listStmt->get_result();

// Get categories
$catStmt = $conn->prepare("SELECT DISTINCT category FROM news WHERE author_id = ? ORDER BY category");
$catStmt->bind_param("i", $author_id);
$catStmt->execute();
$categories = $catStmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Articles - Author Panel</title>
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
        }
        
        .main-content {
            margin-left: 280px;
            padding: 2rem;
            min-height: 100vh;
        }
        
        .articles-header {
            background: var(--white);
            border-radius: var(--radius);
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
        }
        
        .filter-card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow);
        }
        
        .article-card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow);
            border-left: 4px solid var(--light-green);
            transition: all 0.3s ease;
        }
        
        .article-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(19, 78, 94, 0.15);
        }
        
        .article-status {
            padding: 0.25rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .status-approved {
            background: rgba(113, 178, 128, 0.2);
            color: var(--dark-green);
        }
        
        .status-pending {
            background: rgba(255, 193, 7, 0.2);
            color: #856404;
        }
        
        .status-draft {
            background: rgba(108, 117, 125, 0.2);
            color: #495057;
        }
        
        .article-actions .btn {
            padding: 0.25rem 0.75rem;
            font-size: 0.85rem;
        }
        
        .search-box {
            position: relative;
        }
        
        .search-box input {
            padding-left: 2.5rem;
            border-radius: 25px;
            border: 2px solid #dee2e6;
        }
        
        .search-box i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
        }
        
        .no-articles {
            text-align: center;
            padding: 3rem 1rem;
        }
        
        .no-articles i {
            font-size: 3rem;
            color: var(--light-green);
            margin-bottom: 1rem;
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/author-sidebar.php'; ?>
    
    <div class="main-content">
        <?php if ($action_success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?php echo e($action_success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($action_error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo e($action_error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <div class="articles-header">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h1 class="h2 mb-2">My Articles</h1>
                    <p class="text-muted mb-0">Manage and track all your articles</p>
                </div>
                <a href="write-article.php" class="btn btn-lg" style="background: var(--gradient-bg); color: white;">
                    <i class="fas fa-plus me-2"></i>New Article
                </a>
            </div>
            
            <!-- Search and Filter -->
            <form method="GET" class="row g-3">
                <div class="col-md-6">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" class="form-control" placeholder="Search articles..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="all">All Status</option>
                        <option value="published" <?php echo $status === 'published' ? 'selected' : ''; ?>>Published</option>
                        <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="draft" <?php echo $status === 'draft' ? 'selected' : ''; ?>>Draft</option>
                        <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="category" class="form-select">
                        <option value="all">All Categories</option>
                        <?php while($cat = $categories->fetch_assoc()): ?>
                            <option value="<?php echo e($cat['category']); ?>" 
                                    <?php echo $category === $cat['category'] ? 'selected' : ''; ?>>
                                <?php echo e($cat['category']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-12">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-dark">
                            <i class="fas fa-filter me-2"></i>Apply Filters
                        </button>
                        <a href="my-articles.php" class="btn btn-outline-dark">Clear Filters</a>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Articles List -->
        <?php if ($articles->num_rows > 0): ?>
            <?php while($article = $articles->fetch_assoc()): 
                $statusKey = $article['status'] === 'published' ? 'approved' : $article['status'];
                $status_class = 'status-' . preg_replace('/[^a-z]/', '', strtolower($statusKey));
            ?>
            <div class="article-card">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <div class="d-flex align-items-start mb-2">
                            <div class="flex-grow-1">
                                <h5 class="mb-1">
                                    <a href="../view-news.php?id=<?php echo (int)$article['id']; ?>" 
                                       class="text-decoration-none text-dark" target="_blank">
                                        <?php echo e($article['title']); ?>
                                    </a>
                                </h5>
                                <div class="d-flex align-items-center gap-3 mb-2">
                                    <span class="badge bg-light text-dark">
                                        <?php echo e($article['category']); ?>
                                    </span>
                                    <small class="text-muted">
                                        <i class="far fa-calendar me-1"></i>
                                        <?php echo date('M d, Y', strtotime($article['created_at'])); ?>
                                    </small>
                                    <small class="text-muted">
                                        <i class="far fa-clock me-1"></i>
                                        <?php echo date('h:i A', strtotime($article['created_at'])); ?>
                                    </small>
                                </div>
                                <p class="text-muted mb-0">
                                    <?php echo e(mb_substr(strip_tags($article['content']), 0, 150)); ?>...
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="article-status <?php echo $status_class; ?>">
                                <?php echo ucfirst($article['status']); ?>
                            </span>
                            <div class="article-actions">
                                <a href="edit-article.php?id=<?php echo $article['id']; ?>" 
                                   class="btn btn-sm btn-outline-dark" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="analytics.php?article=<?php echo $article['id']; ?>" 
                                   class="btn btn-sm btn-outline-info" title="Analytics">
                                    <i class="fas fa-chart-line"></i>
                                </a>
                                <button class="btn btn-sm btn-outline-danger" 
                                        onclick="confirmDelete(<?php echo $article['id']; ?>)" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo max(1, $page - 1); ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&category=<?php echo urlencode($category); ?>">Previous</a>
                    </li>
                    <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                    <li class="page-item <?php echo $p === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $p; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&category=<?php echo urlencode($category); ?>"><?php echo $p; ?></a>
                    </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo min($total_pages, $page + 1); ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&category=<?php echo urlencode($category); ?>">Next</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="no-articles">
                <i class="fas fa-newspaper"></i>
                <h3 class="h5 mb-2">No articles found</h3>
                <p class="text-muted mb-4">
                    <?php echo !empty($search) ? 'No articles match your search criteria.' : 'You haven\'t written any articles yet.'; ?>
                </p>
                <a href="write-article.php" class="btn btn-lg" style="background: var(--gradient-bg); color: white;">
                    <i class="fas fa-plus me-2"></i>Create Your First Article
                </a>
            </div>
        <?php endif; ?>
    </div>

    <form method="POST" id="deleteArticleForm" style="display:none;">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="delete_article_id" id="deleteArticleId" value="">
    </form>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmDelete(articleId) {
            if (confirm('Are you sure you want to delete this article? This action cannot be undone.')) {
                document.getElementById('deleteArticleId').value = articleId;
                document.getElementById('deleteArticleForm').submit();
            }
        }
    </script>
</body>
</html>