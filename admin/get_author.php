<?php
/*session_start();
require 'config.php';

// Check if user is admin
if(!isset($_SESSION['admin'])) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$author_id = $_GET['id'] ?? 0;

if(!$author_id) {
    echo json_encode(['error' => 'Author ID required']);
    exit;
}

// Get author details
$stmt = $conn->prepare("SELECT * FROM authors WHERE id = ?");
$stmt->bind_param("i", $author_id);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows > 0) {
    $author = $result->fetch_assoc();
    
    // Get additional statistics
    $stats_stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_news,
            SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published_news,
            SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_news,
            AVG(rating) as avg_rating,
            SUM(view_count) as total_views
        FROM news 
        WHERE author_id = ?
    ");
    $stats_stmt->bind_param("i", $author_id);
    $stats_stmt->execute();
    $stats_result = $stats_stmt->get_result();
    $stats = $stats_result->fetch_assoc();
    
    // Get recent articles
    $recent_stmt = $conn->prepare("
        SELECT id, title, category, status, created_at, view_count 
        FROM news 
        WHERE author_id = ? 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $recent_stmt->bind_param("i", $author_id);
    $recent_stmt->execute();
    $recent_result = $recent_stmt->get_result();
    $recent_articles = [];
    
    while($row = $recent_result->fetch_assoc()) {
        $recent_articles[] = $row;
    }
    
    $author['statistics'] = $stats;
    $author['recent_articles'] = $recent_articles;
    
    echo json_encode($author);
} else {
    echo json_encode(['error' => 'Author not found']);
}

$stmt->close();
$stats_stmt->close();
$recent_stmt->close();
$conn->close();*/











 
session_start();
require 'config.php';

header('Content-Type: application/json');

if(!isset($_SESSION['admin'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$id = intval($_GET['id'] ?? 0);

if(!$id){
    echo json_encode(['error'=>'Missing ID']);
    exit;
}

$stmt = $conn->prepare("
    SELECT id,name,email,phone,author_bio,expertise,author_status 
    FROM authors 
    WHERE id=?
");

$stmt->bind_param("i",$id);
$stmt->execute();

$res = $stmt->get_result();

if($row = $res->fetch_assoc()){
    echo json_encode($row);
}else{
    echo json_encode(['error'=>'Not found']);
}

$stmt->close();
$conn->close();



?>
