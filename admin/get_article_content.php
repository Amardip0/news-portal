<?php
session_start();
require 'config.php';

// Check if user is admin
if(!isset($_SESSION['admin'])) {
    die('Access denied');
}

$id = $_GET['id'] ?? 0;
$id = intval($id);

if($id > 0) {
    // Get article with author info
    $stmt = $conn->prepare("SELECT n.*, a.name as author_name FROM news n LEFT JOIN authors a ON n.author_id = a.id WHERE n.id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if($result->num_rows > 0) {
        $article = $result->fetch_assoc();
        
        echo '<div style="font-family: Arial, sans-serif;">';
        echo '<h2 style="color: #134E5E; margin-bottom: 10px;">' . htmlspecialchars($article['title']) . '</h2>';
        
        if(!empty($article['image'])) {
            echo '<img src="../uploads/articles/' . htmlspecialchars($article['image']) . '" style="max-width: 100%; height: auto; border-radius: 8px; margin-bottom: 20px;">';
        }
        
        echo '<div style="margin-bottom: 20px; padding: 10px; background: #f8f9fa; border-radius: 5px; font-size: 14px;">';
        echo '<p><strong>Author:</strong> ' . htmlspecialchars($article['author_name'] ?? 'Unknown') . '</p>';
        echo '<p><strong>Category:</strong> ' . htmlspecialchars($article['category']) . '</p>';
        echo '<p><strong>Submitted:</strong> ' . date('F j, Y', strtotime($article['created_at'])) . '</p>';
        
        if(isset($article['status'])) {
            echo '<p><strong>Status:</strong> ';
            switch($article['status']) {
                case 'pending': echo '<span style="background: #fff3cd; color: #856404; padding: 2px 8px; border-radius: 10px; font-size: 12px;">Pending</span>'; break;
                case 'draft': echo '<span style="background: #d1ecf1; color: #0c5460; padding: 2px 8px; border-radius: 10px; font-size: 12px;">Draft</span>'; break;
                case 'published': echo '<span style="background: #d4edda; color: #155724; padding: 2px 8px; border-radius: 10px; font-size: 12px;">Published</span>'; break;
                default: echo htmlspecialchars($article['status']);
            }
            echo '</p>';
        }
        echo '</div>';
        
        echo '<div style="line-height: 1.6;">' . nl2br(htmlspecialchars($article['content'])) . '</div>';
        
        if(!empty($article['summary'])) {
            echo '<div style="margin-top: 20px; padding: 15px; background: #e8f5e9; border-left: 4px solid #71B280; border-radius: 4px;">';
            echo '<h4 style="margin-top: 0; color: #134E5E;"><i class="fas fa-file-alt"></i> Summary</h4>';
            echo '<p>' . nl2br(htmlspecialchars($article['summary'])) . '</p>';
            echo '</div>';
        }
        
        echo '</div>';
    } else {
        echo '<div style="text-align: center; padding: 40px;">';
        echo '<i class="fas fa-exclamation-triangle fa-2x" style="color: #dc3545;"></i>';
        echo '<p style="color: #721c24; margin-top: 10px;">Article not found or has been deleted.</p>';
        echo '</div>';
    }
} else {
    echo '<div style="text-align: center; padding: 40px;">';
    echo '<i class="fas fa-exclamation-circle fa-2x" style="color: #ffc107;"></i>';
    echo '<p style="color: #856404; margin-top: 10px;">Invalid article ID.</p>';
    echo '</div>';
}
?>