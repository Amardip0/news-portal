<?php
session_start();
require 'admin/config.php';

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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        
        .limit-icon {
            font-size: 64px;
            color: #ff6b6b;
            margin-bottom: 20px;
        }
        
        .limit-title {
            font-size: 28px;
            color: #333;
            margin-bottom: 15px;
            font-weight: 700;
        }
        
        .limit-message {
            color: #666;
            line-height: 1.6;
            margin-bottom: 30px;
            font-size: 16px;
        }
        
        .article-title {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            border-left: 4px solid #667eea;
            text-align: left;
        }
        
        .article-title span {
            font-weight: 600;
            color: #333;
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
            background: linear-gradient(135deg, #10b981 0%, #047857 100%);
            color: white;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(16, 185, 129, 0.3);
        }
        
        .btn-register {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
            color: white;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(139, 92, 246, 0.3);
        }
        
        .btn-guest {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }
        
        .btn-guest:hover {
            background: #e2e8f0;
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
            <a href="login.php?redirect=view-news.php?id=<?= $article_id ?>" class="btn btn-login">
                <i class="fas fa-sign-in-alt"></i> Login to Continue
            </a>
            
            <a href="register.php?redirect=view-news.php?id=<?= $article_id ?>" class="btn btn-register">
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