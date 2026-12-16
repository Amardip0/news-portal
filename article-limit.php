<?php
session_start();
require_once __DIR__ . '/config/database.php';

$article_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get article title for better messaging
$article_title = '';
if ($article_id > 0) {
    $stmt = $conn->prepare("SELECT title FROM news WHERE id = ? AND status = 'published'");
    $stmt->bind_param("i", $article_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $article = $res->fetch_assoc();
    if ($article) {
        $article_title = $article['title'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Article Limit Reached - NewsHub</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .limit-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 500px;
            width: 100%;
            text-align: center;
            box-shadow: 0 20px 40px rgba(10, 47, 58, 0.2);
            border-top: 5px solid #9CCB86;
        }
        
        .limit-icon {
            font-size: 64px;
            color: #134E5E;
            margin-bottom: 20px;
        }
        
        .limit-title {
            font-size: 28px;
            color: #134E5E;
            margin-bottom: 15px;
            font-weight: 700;
        }
        
        .limit-message {
            color: #5D737E;
            line-height: 1.6;
            margin-bottom: 30px;
            font-size: 16px;
        }
        
        .article-title {
            background: #F0F7F1;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            border-left: 4px solid #71B280;
            text-align: left;
        }
        
        .article-title span {
            font-weight: 600;
            color: #134E5E;
        }
        
        .buttons-container {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .btn {
            padding: 15px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s;
        }
        
        .btn-login {
            background: linear-gradient(135deg, #134E5E 0%, #2E8B57 100%);
            color: white;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(19, 78, 94, 0.25);
        }
        
        .btn-register {
            background: linear-gradient(135deg, #71B280 0%, #9CCB86 100%);
            color: #0a2f3a;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(113, 178, 128, 0.35);
        }
        
        .btn-guest {
            background: #F0F7F1;
            color: #134E5E;
            border: 1px solid #cce3d0;
        }
        
        .btn-guest:hover {
            background: #e1efe3;
        }
        
        .viewed-count {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 10px;
            padding: 15px;
            color: #856404;
            margin-bottom: 20px;
        }
        
        .viewed-count strong {
            font-size: 20px;
            display: block;
            margin-bottom: 5px;
        }
        
        .features-list {
            text-align: left;
            margin-bottom: 25px;
            padding-left: 20px;
        }
        
        .features-list li {
            margin-bottom: 10px;
            color: #666;
        }
        
        .features-list i {
            color: #10b981;
            margin-right: 10px;
        }
        
        @media (max-width: 480px) {
            .limit-container {
                padding: 30px 20px;
            }
            
            .limit-title {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="limit-container">
        <div class="limit-icon">
            <i class="fas fa-lock"></i>
        </div>
        
        <h1 class="limit-title">Article Limit Reached</h1>
        
        <div class="viewed-count">
            <strong><?= isset($_SESSION['guest_view_count']) ? $_SESSION['guest_view_count'] : 15 ?>/15 Articles</strong>
            You've viewed your maximum of 15 free articles.
        </div>
        
        <?php if(!empty($article_title)): ?>
        <div class="article-title">
            <i class="fas fa-newspaper"></i>
            Article: <span><?= htmlspecialchars($article_title) ?></span>
        </div>
        <?php endif; ?>
        
        <p class="limit-message">
            To continue reading this article and get unlimited access to all news, 
            please login or create a free account.
        </p>
        
        <div class="buttons-container">
            <a href="user/login.php?redirect=<?= urlencode('view-news.php?id=' . $article_id) ?>" class="btn btn-login">
                <i class="fas fa-sign-in-alt"></i> Login to Continue
            </a>
            
            <a href="user/register.php?redirect=<?= urlencode('view-news.php?id=' . $article_id) ?>" class="btn btn-register">
                <i class="fas fa-user-plus"></i> Create Free Account
            </a>
            
            <a href="index.php" class="btn btn-guest">
                <i class="fas fa-home"></i> Browse Free Articles
            </a>
        </div>
        
        <div style="text-align: left;">
            <h3 style="margin-bottom: 15px; color: #333; font-size: 18px;">With a free account you can:</h3>
            <ul class="features-list">
                <li><i class="fas fa-check-circle"></i> Read unlimited articles</li>
                <li><i class="fas fa-check-circle"></i> Bookmark your favorite news</li>
                <li><i class="fas fa-check-circle"></i> Comment on articles</li>
                <li><i class="fas fa-check-circle"></i> Get personalized recommendations</li>
                <li><i class="fas fa-check-circle"></i> Save reading preferences</li>
            </ul>
        </div>
        
        <p style="color: #94a3b8; font-size: 14px; margin-top: 20px;">
            <i class="fas fa-shield-alt"></i> Your data is secure with us
        </p>
    </div>
</body>
</html>