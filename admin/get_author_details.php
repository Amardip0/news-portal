<?php
session_start();
require 'config.php';

if(!isset($_SESSION['admin'])) {
    header('HTTP/1.0 403 Forbidden');
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['error' => 'Invalid author ID']);
    exit;
}

$author_id = intval($_GET['id']);

$query = "SELECT * FROM authors WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $author_id);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows === 0) {
    echo json_encode(['error' => 'Author not found']);
    exit;
}

$author = $result->fetch_assoc();

// Security: Don't expose password
unset($author['password']);

// Format dates
$author['formatted_created_at'] = date('M d, Y h:i A', strtotime($author['created_at']));
if($author['approved_at']) {
    $author['formatted_approved_at'] = date('M d, Y h:i A', strtotime($author['approved_at']));
}

header('Content-Type: application/json');
echo json_encode($author);
?>