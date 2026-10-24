<?php
session_start();
require 'config.php';

if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

$categories = ['Home', 'World', 'Business', 'Technology', 'Health', 'Entertainment', 'Sports'];
$admin_id = $_SESSION['admin_id'] ?? 1; // Admin ID session se

$error = '';
$edit = false;
$edit_id = null;
$news_data = null;

// APPROVE/REJECT HANDLER
if(isset($_GET['action']) && isset($_GET['news_id'])) {
    $action = $_GET['action'];
    $news_id = intval($_GET['news_id']);
    
    $table_check = $conn->query("SHOW COLUMNS FROM news");
    $news_columns = [];
    while($col = $table_check->fetch_assoc()) {
        $news_columns[] = $col['Field'];
    }
    
    if(in_array('status', $news_columns) && in_array('approved_by', $news_columns)) {
        if($action === 'approve') {
            $status = 'published';
            $approved_by = $admin_id;
            $approved_at = date('Y-m-d H:i:s');
            
            $stmt = $conn->prepare("UPDATE news SET status=?, approved_by=?, approved_at=? WHERE id=?");
            $stmt->bind_param("sisi", $status, $approved_by, $approved_at, $news_id);
            
            if($stmt->execute()) {
                $_SESSION['message'] = "Article approved successfully!";
            } else {
                $_SESSION['error'] = "Error approving article: " . $stmt->error;
            }
        } 
        elseif($action === 'reject') {
            $status = 'rejected';
            $approved_by = $admin_id;
            $approved_at = date('Y-m-d H:i:s');
            
            $stmt = $conn->prepare("UPDATE news SET status=?, approved_by=?, approved_at=? WHERE id=?");
            $stmt->bind_param("sisi", $status, $approved_by, $approved_at, $news_id);
            
            if($stmt->execute()) {
                $_SESSION['message'] = "Article rejected successfully!";
            } else {
                $_SESSION['error'] = "Error rejecting article: " . $stmt->error;
            }
        }
        elseif($action === 'pending') {
            $status = 'pending';
            
            $stmt = $conn->prepare("UPDATE news SET status=? WHERE id=?");
            $stmt->bind_param("si", $status, $news_id);
            
            if($stmt->execute()) {
                $_SESSION['message'] = "Article marked as pending!";
            } else {
                $_SESSION['error'] = "Error updating article: " . $stmt->error;
            }
        }
    }
    
    header("Location: manage-news.php");
    exit;
}

// EDIT LOAD
if(isset($_GET['edit_id']) && $_GET['edit_id'] != '') {
    $edit = true;
    $edit_id = intval($_GET['edit_id']);
    if($edit_id > 0) {
        $stmt = $conn->prepare("SELECT * FROM news WHERE id=?");
        $stmt->bind_param("i", $edit_id);
        $stmt->execute();
        $res = $stmt->get_result();
        if($res->num_rows > 0) {
            $news_data = $res->fetch_assoc();
        } else {
            $error = "Article not found!";
            $edit = false;
        }
    }
}

// POST HANDLER with AUTO-APPROVAL
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Handle bulk approve
    if(isset($_POST['bulk_approve']) && isset($_POST['selected_news'])) {
        $selected_ids = $_POST['selected_news'];
        if(!empty($selected_ids)) {
            $table_check = $conn->query("SHOW COLUMNS FROM news");
            $news_columns = [];
            while($col = $table_check->fetch_assoc()) {
                $news_columns[] = $col['Field'];
            }
            
            if(in_array('status', $news_columns) && in_array('approved_by', $news_columns)) {
                $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
                $types = str_repeat('i', count($selected_ids));
                $status = 'published';
                $approved_by = $admin_id;
                $approved_at = date('Y-m-d H:i:s');
                
                $stmt = $conn->prepare("UPDATE news SET status=?, approved_by=?, approved_at=? WHERE id IN ($placeholders) AND status != 'published'");
                $bind_params = array_merge([$status, $approved_by, $approved_at], $selected_ids);
                $stmt->bind_param("sss".$types, ...$bind_params);
                
                if($stmt->execute()) {
                    $_SESSION['message'] = count($selected_ids) . " article(s) approved successfully.";
                    header("Location: manage-news.php");
                    exit;
                } else {
                    $error = "Error approving articles: " . $stmt->error;
                }
            }
        }
    }
    
    // Handle bulk delete
    if(isset($_POST['bulk_delete']) && isset($_POST['selected_news'])) {
        $selected_ids = $_POST['selected_news'];
        if(!empty($selected_ids)) {
            $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
            $types = str_repeat('i', count($selected_ids));
            
            $stmt = $conn->prepare("DELETE FROM news WHERE id IN ($placeholders)");
            $stmt->bind_param($types, ...$selected_ids);
            if($stmt->execute()) {
                $_SESSION['message'] = count($selected_ids) . " article(s) deleted successfully.";
                header("Location: manage-news.php");
                exit;
            } else {
                $error = "Error deleting articles: " . $stmt->error;
            }
        }
    }
    // Handle CREATE/UPDATE article
    else {
        $title = trim($_POST['title'] ?? '');
        $category = $_POST['category'] ?? '';
        $content = trim($_POST['content'] ?? '');
        
        // Check if news table has extra columns
        $table_check = $conn->query("SHOW COLUMNS FROM news");
        $news_columns = [];
        while($col = $table_check->fetch_assoc()) {
            $news_columns[] = $col['Field'];
        }
        
        $short_desc = '';
        $tags = '';
        $featured = 0;
        $breaking = 0;
        
        if(in_array('short_desc', $news_columns)) {
            $short_desc = trim($_POST['short_desc'] ?? '');
        }
        if(in_array('tags', $news_columns)) {
            $tags = trim($_POST['tags'] ?? '');
        }
        if(in_array('featured', $news_columns)) {
            $featured = isset($_POST['featured']) ? 1 : 0;
        }
        if(in_array('breaking', $news_columns)) {
            $breaking = isset($_POST['breaking']) ? 1 : 0;
        }
        
        // Set default image path
        $image_path = '';
        
        // If editing and already has image, keep it
        if($edit && isset($news_data['image']) && !empty($news_data['image'])) {
            $image_path = $news_data['image'];
        }
        
        // Check if new image is uploaded
        if(isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $img_name = $_FILES['image']['name'];
            $img_tmp = $_FILES['image']['tmp_name'];
            $img_ext = strtolower(pathinfo($img_name, PATHINFO_EXTENSION));
            $allowed_ext = ['jpg','jpeg','png','gif','webp'];
            
            if(in_array($img_ext, $allowed_ext)) {
                $new_name = uniqid() . '.' . $img_ext;
                
                // Upload directory path
                $upload_dir = realpath(__DIR__ . '/..') . '/uploads/news/';
                
                // Create directory if doesn't exist
                if(!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                // Move uploaded file
                $target_path = $upload_dir . $new_name;
                
                if(move_uploaded_file($img_tmp, $target_path)) {
                    // Store relative path for web access
                    $image_path = 'uploads/news/' . $new_name;
                } else {
                    $error = "Failed to upload image. Check folder permissions.";
                }
            } else {
                $error = "Invalid image format. Only JPG, PNG, GIF, WEBP allowed.";
            }
        }
        
        // If no error, save to database
        if(empty($error)) {
            if($title == '' || $category == '' || $content == '') {
                $error = "Title, Category and Content are required!";
            } else {
                // AUTO-APPROVAL LOGIC FOR ADMIN
                $is_admin = isset($_SESSION['admin']) && $_SESSION['admin'] == true;
                
                if($edit && $edit_id > 0) {
                    // UPDATE existing article - Auto-approved for admin
                    if(in_array('status', $news_columns) && in_array('approved_by', $news_columns)) {
                        if($is_admin) {
                            // Admin: Auto-approve
                            $status = 'published';
                            $approved_by = $admin_id;
                            $approved_at = date('Y-m-d H:i:s');
                            
                            $stmt = $conn->prepare("UPDATE news SET title=?, category=?, content=?, short_desc=?, tags=?, image=?, featured=?, breaking=?, status=?, approved_by=?, approved_at=? WHERE id=?");
                            $stmt->bind_param("ssssssiisssi", $title, $category, $content, $short_desc, $tags, $image_path, $featured, $breaking, $status, $approved_by, $approved_at, $edit_id);
                        } else {
                            // Regular user: Keep existing status
                            $stmt = $conn->prepare("UPDATE news SET title=?, category=?, content=?, short_desc=?, tags=?, image=?, featured=?, breaking=? WHERE id=?");
                            $stmt->bind_param("ssssssiii", $title, $category, $content, $short_desc, $tags, $image_path, $featured, $breaking, $edit_id);
                        }
                    } else {
                        // Simple update for basic news table
                        $stmt = $conn->prepare("UPDATE news SET title=?, category=?, content=?, image=? WHERE id=?");
                        $stmt->bind_param("ssssi", $title, $category, $content, $image_path, $edit_id);
                    }
                } else {
                    // INSERT new article - Auto-approved for admin
                    if(in_array('status', $news_columns) && in_array('approved_by', $news_columns)) {
                        if($is_admin) {
                            // Admin: Auto-approve immediately
                            $status = 'published';
                            $approved_by = $admin_id;
                            $approved_at = date('Y-m-d H:i:s');
                            $author_id_val = $admin_id;
                            
                            $stmt = $conn->prepare("INSERT INTO news (title, category, content, short_desc, tags, image, featured, breaking, author_id, status, approved_by, approved_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                            $stmt->bind_param("ssssssiiisis", $title, $category, $content, $short_desc, $tags, $image_path, $featured, $breaking, $author_id_val, $status, $approved_by, $approved_at);
                        } else {
                            // Regular user: Set as pending
                            $status = 'pending';
                            $author_id_val = $_SESSION['user_id'] ?? 0;
                            
                            $stmt = $conn->prepare("INSERT INTO news (title, category, content, short_desc, tags, image, featured, breaking, author_id, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                            $stmt->bind_param("ssssssiiis", $title, $category, $content, $short_desc, $tags, $image_path, $featured, $breaking, $author_id_val, $status);
                        }
                    } else {
                        // Simple insert for basic news table
                        $stmt = $conn->prepare("INSERT INTO news (title, category, content, image, created_at) VALUES (?, ?, ?, ?, NOW())");
                        $stmt->bind_param("ssss", $title, $category, $content, $image_path);
                    }
                }
                
                if($stmt->execute()) {
                    $message = $edit ? "Article updated successfully!" : "Article published successfully!";
                    
                    // Add auto-approval note for admin
                    if($is_admin && !$edit) {
                        $message .= " (Auto-Approved)";
                    }
                    
                    $_SESSION['message'] = $message;
                    header("Location: manage-news.php");
                    exit;
                } else {
                    $error = "Database error: " . $stmt->error;
                }
            }
        }
    }
}

// SINGLE DELETE
if(isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM news WHERE id=?");
    $stmt->bind_param("i", $id);
    if($stmt->execute()) {
        $_SESSION['message'] = "Article deleted successfully.";
    } else {
        $_SESSION['error'] = "Error deleting article: " . $stmt->error;
    }
    header("Location: manage-news.php");
    exit;
}

// FETCH ARTICLES FOR TABLE
$q = trim($_GET['q'] ?? '');
$filter_category = $_GET['category'] ?? '';
$filter_status = $_GET['status'] ?? '';

// Check if status column exists
$table_check = $conn->query("SHOW COLUMNS FROM news");
$news_columns = [];
while($col = $table_check->fetch_assoc()) {
    $news_columns[] = $col['Field'];
}

// Build query
$sql = "SELECT * FROM news WHERE 1=1";
$params = [];
$types = '';

if($q !== '') {
    $sql .= " AND (title LIKE ? OR content LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}

if($filter_category !== '' && in_array($filter_category, $categories)) {
    $sql .= " AND category = ?";
    $params[] = $filter_category;
    $types .= 's';
}

// Add status filter if status column exists
if($filter_status !== '' && in_array('status', $news_columns)) {
    $sql .= " AND status = ?";
    $params[] = $filter_status;
    $types .= 's';
}

$sql .= " ORDER BY created_at DESC LIMIT 100";

if($types) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $news_res = $stmt->get_result();
} else {
    $news_res = $conn->query($sql);
}

// Get counts
$total_news = $conn->query("SELECT COUNT(*) as total FROM news")->fetch_assoc()['total'] ?? 0;
$today_news = $conn->query("SELECT COUNT(*) as total FROM news WHERE DATE(created_at)=CURDATE()")->fetch_assoc()['total'] ?? 0;
$with_images = $conn->query("SELECT COUNT(*) as total FROM news WHERE image IS NOT NULL AND image != ''")->fetch_assoc()['total'] ?? 0;
$published_news = in_array('status', $news_columns) ? $conn->query("SELECT COUNT(*) as total FROM news WHERE status='published'")->fetch_assoc()['total'] ?? 0 : $total_news;
$pending_news = in_array('status', $news_columns) ? $conn->query("SELECT COUNT(*) as total FROM news WHERE status='pending'")->fetch_assoc()['total'] ?? 0 : 0;
$rejected_news = in_array('status', $news_columns) ? $conn->query("SELECT COUNT(*) as total FROM news WHERE status='rejected'")->fetch_assoc()['total'] ?? 0 : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage News - Admin Panel</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
/* Theme Variables */
:root {
    --dark-green: #134E5E;
    --light-green: #71B280;
    --light-bg: #F0F7F1;
    --white: #ffffff;
    --text-dark: #134E5E;
    --text-light: #5D737E;
    --gradient-bg: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
    --gradient-light: linear-gradient(135deg, #71B280 0%, #9CCB86 100%);
    --border-color: #c8e6c9;
    --card-bg: #ffffff;
    --sidebar-bg: #134E5E;
    --sidebar-hover: #1A5D6E;
    --sidebar-text: #ffffff;
    --sidebar-icon: #71B280;
    --danger: #dc3545;
    --warning: #ffc107;
    --success: #28a745;
    --info: #17a2b8;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

body {
    background-color: var(--light-bg);
    color: var(--text-dark);
    display: flex;
    min-height: 100vh;
}

/* Sidebar */
.sidebar {
    width: 280px;
    background: var(--sidebar-bg);
    color: var(--sidebar-text);
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    overflow-y: auto;
    box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
    z-index: 1000;
}

.sidebar-header {
    padding: 25px 20px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    background: var(--gradient-bg);
}

.sidebar-header h2 {
    font-size: 22px;
    margin-bottom: 5px;
    color: white;
    display: flex;
    align-items: center;
    gap: 10px;
}

.sidebar-header p {
    font-size: 12px;
    opacity: 0.9;
}

.sidebar-nav {
    padding: 20px 0;
}

.sidebar-nav a {
    display: flex;
    align-items: center;
    padding: 15px 25px;
    color: var(--sidebar-text);
    text-decoration: none;
    transition: all 0.3s ease;
    border-left: 4px solid transparent;
    font-size: 15px;
    margin: 2px 0;
}

.sidebar-nav a i {
    margin-right: 15px;
    width: 20px;
    text-align: center;
    color: var(--sidebar-icon);
    font-size: 16px;
}

.sidebar-nav a:hover {
    background: var(--sidebar-hover);
    border-left-color: var(--light-green);
    padding-left: 30px;
}

.sidebar-nav a.active {
    background: rgba(113, 178, 128, 0.2);
    border-left-color: var(--light-green);
    font-weight: 500;
    color: var(--light-green);
}

.sidebar-stats {
    padding: 20px;
    background: rgba(0, 0, 0, 0.15);
    margin: 20px;
    border-radius: 12px;
    font-size: 13px;
}

.stat-item {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    padding-bottom: 8px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.stat-item:last-child {
    margin-bottom: 0;
    border-bottom: none;
}

.sidebar-footer {
    padding: 20px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    text-align: center;
    font-size: 12px;
    opacity: 0.7;
}

/* Main Content */
.main-content {
    flex: 1;
    margin-left: 280px;
    padding: 20px;
    width: calc(100% - 280px);
}

/* Header */
.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    padding: 20px;
    background: var(--card-bg);
    border-radius: 12px;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
    border: 1px solid var(--border-color);
}

.header-left h1 {
    font-size: 24px;
    color: var(--text-dark);
    margin-bottom: 5px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.header-left p {
    color: var(--text-light);
    font-size: 14px;
}

.header-right {
    display: flex;
    gap: 10px;
    align-items: center;
}

.btn {
    padding: 8px 16px;
    border-radius: 6px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.3s ease;
    border: none;
    font-size: 14px;
}

.btn-back {
    background: var(--gradient-bg);
    color: white;
}

.btn-back:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(19, 78, 94, 0.3);
}

.btn-admin-badge {
    background: var(--success);
    color: white;
    padding: 6px 12px;
    font-size: 12px;
    border-radius: 20px;
}

/* Stats Cards */
.stats-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 25px;
}

.stat-card {
    background: var(--card-bg);
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
    border: 1px solid var(--border-color);
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 4px;
    background: var(--gradient-light);
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
}

.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 15px;
    font-size: 20px;
    color: white;
    background: var(--gradient-bg);
}

.stat-number {
    font-size: 28px;
    font-weight: 700;
    color: var(--text-dark);
    margin-bottom: 5px;
}

.stat-label {
    color: var(--text-light);
    font-size: 13px;
}

/* Message Alerts */
.alert {
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    border: 1px solid transparent;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border-color: #c3e6cb;
}

.alert-error {
    background: #f8d7da;
    color: #721c24;
    border-color: #f5c6cb;
}

.alert i {
    font-size: 16px;
}

/* Filter Section */
.filter-section {
    background: var(--card-bg);
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 25px;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
    border: 1px solid var(--border-color);
}

.section-title {
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--text-dark);
    margin-bottom: 20px;
    padding-bottom: 12px;
    border-bottom: 2px solid var(--border-color);
    font-size: 16px;
}

.section-title i {
    color: var(--light-green);
}

.filter-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
    align-items: end;
}

.form-group {
    margin-bottom: 0;
}

.form-group label {
    display: block;
    margin-bottom: 6px;
    color: var(--text-dark);
    font-weight: 500;
    font-size: 13px;
}

.form-control {
    width: 100%;
    padding: 10px 14px;
    border: 2px solid var(--border-color);
    border-radius: 6px;
    font-size: 14px;
    transition: all 0.3s ease;
    background: white;
}

.form-control:focus {
    outline: none;
    border-color: var(--light-green);
    box-shadow: 0 0 0 3px rgba(113, 178, 128, 0.1);
}

.btn-filter {
    background: var(--gradient-bg);
    color: white;
    border: none;
    padding: 10px 20px;
}

.btn-reset {
    background: var(--light-bg);
    color: var(--text-dark);
    border: 2px solid var(--border-color);
    padding: 10px 20px;
}

.btn-filter:hover, .btn-reset:hover {
    transform: translateY(-2px);
}

/* Form Card */
.form-card {
    background: var(--card-bg);
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
    border: 1px solid var(--border-color);
}

.form-title {
    display: flex;
    align-items: center;
    justify-content: space-between;
    color: var(--text-dark);
    font-size: 20px;
    margin-bottom: 20px;
    padding-bottom: 12px;
    border-bottom: 2px solid var(--border-color);
}

.form-title i {
    color: var(--light-green);
}

.form-title .admin-note {
    font-size: 14px;
    color: var(--success);
    background: rgba(40, 167, 69, 0.1);
    padding: 4px 10px;
    border-radius: 20px;
    font-weight: 500;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

@media (min-width: 768px) {
    .form-grid {
        grid-template-columns: 1fr 1fr;
    }
}

.form-row {
    margin-bottom: 15px;
}

.form-row.full {
    grid-column: 1 / -1;
}

.form-row label {
    display: block;
    margin-bottom: 6px;
    color: var(--text-dark);
    font-weight: 500;
    font-size: 14px;
}

.form-row label i {
    margin-right: 6px;
    color: var(--light-green);
}

.form-row .required::after {
    content: ' *';
    color: var(--danger);
}

/* Checkbox Styles */
.checkbox-group {
    display: flex;
    gap: 15px;
    margin-top: 10px;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    font-size: 14px;
}

.checkbox-label input[type="checkbox"] {
    width: 16px;
    height: 16px;
    accent-color: var(--light-green);
    cursor: pointer;
}

/* Image Preview */
.image-preview-container {
    margin-top: 15px;
}

.image-preview {
    width: 100%;
    max-width: 300px;
    border: 2px dashed var(--border-color);
    border-radius: 8px;
    padding: 15px;
    text-align: center;
    background: var(--light-bg);
    cursor: pointer;
    transition: all 0.3s ease;
}

.image-preview:hover {
    border-color: var(--light-green);
    background: rgba(113, 178, 128, 0.05);
}

.image-preview img {
    max-width: 100%;
    max-height: 150px;
    border-radius: 6px;
    margin-bottom: 10px;
}

.image-preview p {
    color: var(--text-light);
    font-size: 12px;
    margin: 5px 0;
}

/* Form Actions */
.form-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 25px;
    padding-top: 15px;
    border-top: 2px solid var(--border-color);
}

.action-left, .action-right {
    display: flex;
    gap: 10px;
}

.btn-submit {
    background: var(--gradient-bg);
    color: white;
    border: none;
    padding: 12px 24px;
    font-size: 15px;
    font-weight: 600;
}

.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(19, 78, 94, 0.3);
}

.btn-cancel {
    background: var(--light-bg);
    color: var(--text-dark);
    border: 2px solid var(--border-color);
    padding: 12px 24px;
}

.btn-cancel:hover {
    background: var(--border-color);
    transform: translateY(-2px);
}

.btn-delete-sm {
    background: var(--danger);
    color: white;
    border: none;
    padding: 12px 24px;
}

.btn-delete-sm:hover {
    background: #c82333;
    transform: translateY(-2px);
}

/* Status Badges */
.status-badge {
    padding: 4px 10px;
    border-radius: 15px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.badge-published {
    background: #d4edda;
    color: #155724;
}

.badge-pending {
    background: #fff3cd;
    color: #856404;
}

.badge-draft {
    background: #d1ecf1;
    color: #0c5460;
}

.badge-rejected {
    background: #f8d7da;
    color: #721c24;
}

/* Table Card */
.table-card {
    background: var(--card-bg);
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
    border: 1px solid var(--border-color);
    margin-bottom: 25px;
}

.table-header {
    background: var(--gradient-bg);
    color: white;
    padding: 20px 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.table-header h3 {
    font-size: 18px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.btn-add {
    background: rgba(255, 255, 255, 0.2);
    color: white;
    padding: 8px 16px;
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 6px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 14px;
}

.btn-add:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: translateY(-2px);
}

/* Bulk Actions */
.bulk-actions {
    background: var(--light-bg);
    padding: 12px 25px;
    border-bottom: 1px solid var(--border-color);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.bulk-left {
    display: flex;
    align-items: center;
    gap: 12px;
}

.bulk-left label {
    color: var(--text-dark);
    cursor: pointer;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 6px;
}

#selectedCount {
    color: var(--text-light);
    font-size: 14px;
}

.btn-delete {
    background: var(--danger);
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    font-size: 14px;
}

.btn-delete:hover {
    background: #c82333;
    transform: translateY(-2px);
}

.btn-approve-bulk {
    background: var(--success);
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    font-size: 14px;
}

.btn-approve-bulk:hover {
    background: #218838;
    transform: translateY(-2px);
}

/* Table */
.table-container {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 800px;
}

thead {
    background: var(--light-bg);
}

th {
    padding: 15px;
    text-align: left;
    color: var(--text-dark);
    font-weight: 600;
    border-bottom: 2px solid var(--border-color);
    font-size: 14px;
}

td {
    padding: 12px 15px;
    border-bottom: 1px solid var(--border-color);
    color: var(--text-dark);
    font-size: 14px;
    vertical-align: middle;
}

tbody tr:hover {
    background: rgba(113, 178, 128, 0.05);
}

/* Checkbox */
.checkbox-cell {
    width: 40px;
    text-align: center;
}

input[type="checkbox"] {
    width: 16px;
    height: 16px;
    accent-color: var(--light-green);
    cursor: pointer;
}

/* Badge */
.badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 15px;
    font-size: 12px;
    font-weight: 500;
    background: var(--light-bg);
    color: var(--text-dark);
    border: 1px solid var(--border-color);
}

/* Image Thumbnail */
.img-thumb {
    width: 60px;
    height: 40px;
    object-fit: cover;
    border-radius: 6px;
    border: 2px solid var(--border-color);
    transition: all 0.3s ease;
}

.img-thumb:hover {
    transform: scale(1.1);
    border-color: var(--light-green);
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}

.btn-action {
    padding: 6px 10px;
    border-radius: 5px;
    font-size: 12px;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    min-width: 60px;
    justify-content: center;
}

.btn-edit {
    background: var(--light-green);
    color: white;
}

.btn-edit:hover {
    background: var(--dark-green);
    transform: translateY(-2px);
}

.btn-delete-action {
    background: var(--danger);
    color: white;
}

.btn-delete-action:hover {
    background: #c82333;
    transform: translateY(-2px);
}

.btn-approve {
    background: var(--success);
    color: white;
}

.btn-approve:hover {
    background: #218838;
    transform: translateY(-2px);
}

.btn-reject {
    background: var(--danger);
    color: white;
}

.btn-reject:hover {
    background: #c82333;
    transform: translateY(-2px);
}

.btn-pending {
    background: var(--warning);
    color: #856404;
}

.btn-pending:hover {
    background: #e0a800;
    transform: translateY(-2px);
}

/* No Data */
.no-data {
    text-align: center;
    padding: 40px 20px;
    color: var(--text-light);
}

.no-data i {
    font-size: 36px;
    margin-bottom: 15px;
    color: var(--border-color);
    opacity: 0.5;
}

.no-data p:first-of-type {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 8px;
    color: var(--text-dark);
}

.no-data p:last-of-type {
    font-size: 13px;
    max-width: 300px;
    margin: 0 auto;
}

/* Responsive */
@media (max-width: 768px) {
    .sidebar {
        transform: translateX(-100%);
        transition: transform 0.3s ease;
        width: 280px;
    }
    
    .sidebar.active {
        transform: translateX(0);
    }
    
    .main-content {
        margin-left: 0;
        width: 100%;
        padding: 15px;
    }
    
    .mobile-menu-btn {
        display: flex;
        position: fixed;
        top: 15px;
        left: 15px;
        z-index: 1001;
        background: var(--gradient-bg);
        color: white;
        border: none;
        width: 45px;
        height: 45px;
        border-radius: 8px;
        font-size: 18px;
        cursor: pointer;
        align-items: center;
        justify-content: center;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
    }
    
    .header {
        flex-direction: column;
        gap: 15px;
        text-align: center;
        padding: 15px;
    }
    
    .form-actions {
        flex-direction: column;
        gap: 10px;
    }
    
    .action-left, .action-right {
        width: 100%;
        justify-content: center;
    }
    
    .bulk-actions {
        flex-direction: column;
        gap: 10px;
        align-items: stretch;
    }
    
    .bulk-left, .bulk-right {
        width: 100%;
        justify-content: space-between;
    }
}
</style>
</head>
<body>

<!-- Mobile Menu Button -->
<button class="mobile-menu-btn" onclick="toggleSidebar()" style="display: none;">
    <i class="fas fa-bars"></i>
</button>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h2><i class="fas fa-leaf"></i> News Admin</h2>
        <p>Admin Dashboard</p>
    </div>
    
    <nav class="sidebar-nav">
        <a href="dashboard.php">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
        
        <a href="manage-news.php" class="active">
            <i class="fas fa-newspaper"></i>
            <span>Manage News</span>
        </a>

        <a href="add-news.php" class="active">
            <i class="fas fa-newspaper"></i>
            <span>add  News</span>
        </a>
        
        <a href="?edit_id=new">
            <i class="fas fa-plus-circle"></i>
            <span>Edit News</span>
        </a>
        
        <?php if(file_exists('approve_news.php')): ?>
        <a href="approve_news.php">
            <i class="fas fa-check-circle"></i>
            <span>Approve News</span>
        </a>
        <?php endif; ?>
        
        <?php if(file_exists('manage-authors.php')): ?>
        <a href="manage-authors.php">
            <i class="fas fa-users"></i>
            <span>Authors</span>
        </a>
        <?php endif; ?>
        
        <?php if(file_exists('manage-comments.php')): ?>
        <a href="manage-comments.php">
            <i class="fas fa-comments"></i>
            <span>Comments</span>
        </a>
        <?php endif; ?>
        
        <a href="logout.php" style="margin-top: 20px; color: #ff6b6b;">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </nav>
    
    <div class="sidebar-stats">
        <div class="stat-item">
            <span>Total Articles:</span>
            <span style="color: var(--light-green); font-weight: bold;"><?= $total_news ?></span>
        </div>
        <div class="stat-item">
            <span>Published:</span>
            <span style="color: var(--success); font-weight: bold;"><?= $published_news ?></span>
        </div>
        <div class="stat-item">
            <span>Pending:</span>
            <span style="color: var(--warning); font-weight: bold;"><?= $pending_news ?></span>
        </div>
        <div class="stat-item">
            <span>Rejected:</span>
            <span style="color: var(--danger); font-weight: bold;"><?= $rejected_news ?></span>
        </div>
    </div>
    
    <div class="sidebar-footer">
        <p>© 2026 News Admin</p>
    </div>
</div>

<!-- Main Content -->
<div class="main-content">
    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <h1><i class="fas fa-newspaper"></i> News Management</h1>
            <p>Admin posts are auto-approved</p>
        </div>
        <div class="header-right">
            <span class="btn-admin-badge">
                <i class="fas fa-user-shield"></i> Admin Mode
            </span>
            <a href="dashboard.php" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Messages -->
    <?php if(isset($_SESSION['message'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?= htmlspecialchars($_SESSION['message']); unset($_SESSION['message']); ?>
        </div>
    <?php endif; ?>
    
    <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-container">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-newspaper"></i>
            </div>
            <div class="stat-number"><?= $total_news ?></div>
            <div class="stat-label">Total Articles</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-number"><?= $published_news ?></div>
            <div class="stat-label">Published</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-number"><?= $pending_news ?></div>
            <div class="stat-label">Pending</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-ban"></i>
            </div>
            <div class="stat-number"><?= $rejected_news ?></div>
            <div class="stat-label">Rejected</div>
        </div>
    </div>

    <!-- Filters -->
    <div class="filter-section">
        <div class="section-title">
            <i class="fas fa-filter"></i>
            <span>Filter Articles</span>
        </div>
        
        <form method="GET" class="filter-grid">
            <div class="form-group">
                <label>Search</label>
                <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" 
                       class="form-control" placeholder="Search title or content...">
            </div>
            
            <div class="form-group">
                <label>Category</label>
                <select name="category" class="form-control">
                    <option value="">All Categories</option>
                    <?php foreach($categories as $cat): ?>
                        <option value="<?= $cat ?>" <?= $filter_category===$cat?'selected':'' ?>><?= $cat ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <?php if(in_array('status', $news_columns)): ?>
            <div class="form-group">
                <label>Status</label>
                <select name="status" class="form-control">
                    <option value="">All Status</option>
                    <option value="published" <?= $filter_status=='published'?'selected':'' ?>>Published</option>
                    <option value="pending" <?= $filter_status=='pending'?'selected':'' ?>>Pending</option>
                    <option value="draft" <?= $filter_status=='draft'?'selected':'' ?>>Draft</option>
                    <option value="rejected" <?= $filter_status=='rejected'?'selected':'' ?>>Rejected</option>
                </select>
            </div>
            <?php endif; ?>
            
            <div class="form-group">
                <button type="submit" class="btn btn-filter">
                    <i class="fas fa-search"></i> Filter
                </button>
                <a href="manage-news.php" class="btn btn-reset">
                    <i class="fas fa-sync-alt"></i> Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Create/Edit Form -->
    <?php if(isset($_GET['edit_id'])): ?>
    <div class="form-card">
        <div class="form-title">
            <div>
                <i class="fas fa-<?= $edit?'edit':'plus' ?>"></i>
                <?= $edit?'Edit Article':'Create New Article' ?>
                <?php if(!$edit): ?>
                    <span class="admin-note">
                        <i class="fas fa-bolt"></i> Auto-Approved for Admin
                    </span>
                <?php endif; ?>
            </div>
            <?php if($edit): ?>
                <a href="manage-news.php" class="btn btn-cancel" style="padding: 6px 12px; font-size: 13px;">
                    <i class="fas fa-times"></i> Cancel
                </a>
            <?php endif; ?>
        </div>
        
        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data" id="newsForm">
            <!-- Basic Information -->
            <div class="form-grid">
                <div class="form-row">
                    <label class="required"><i class="fas fa-heading"></i> Title</label>
                    <input type="text" name="title" required 
                           value="<?= $edit?htmlspecialchars($news_data['title']??''):'' ?>" 
                           class="form-control" placeholder="Enter article title...">
                </div>
                
                <div class="form-row">
                    <label class="required"><i class="fas fa-tag"></i> Category</label>
                    <select name="category" required class="form-control">
                        <option value="">-- Select Category --</option>
                        <?php foreach($categories as $cat): ?>
                            <option value="<?= $cat ?>" 
                                <?= ($edit && isset($news_data['category']) && $news_data['category']==$cat)?'selected':'' ?>>
                                <?= $cat ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <!-- Short Description & Tags (if available) -->
            <?php if(in_array('short_desc', $news_columns)): ?>
            <div class="form-row full">
                <label><i class="fas fa-align-left"></i> Short Description</label>
                <textarea name="short_desc" rows="3" class="form-control" 
                          placeholder="Brief summary for preview..."><?= $edit?htmlspecialchars($news_data['short_desc']??''):'' ?></textarea>
            </div>
            <?php endif; ?>
            
            <?php if(in_array('tags', $news_columns)): ?>
            <div class="form-row full">
                <label><i class="fas fa-hashtag"></i> Tags</label>
                <input type="text" name="tags" class="form-control" 
                       value="<?= $edit?htmlspecialchars($news_data['tags']??''):'' ?>" 
                       placeholder="Enter tags separated by commas...">
            </div>
            <?php endif; ?>
            
            <!-- Advanced Features (if available) -->
            <?php if(in_array('featured', $news_columns) || in_array('breaking', $news_columns)): ?>
            <div class="form-row full" style="background: var(--light-bg); padding: 15px; border-radius: 8px;">
                <label style="margin-bottom: 10px;"><i class="fas fa-cogs"></i> Advanced Features</label>
                <div class="checkbox-group">
                    <?php if(in_array('featured', $news_columns)): ?>
                    <label class="checkbox-label">
                        <input type="checkbox" name="featured" value="1" <?= ($edit && isset($news_data['featured']) && $news_data['featured']==1)?'checked':'' ?>>
                        <i class="fas fa-star"></i> Featured Article
                    </label>
                    <?php endif; ?>
                    
                    <?php if(in_array('breaking', $news_columns)): ?>
                    <label class="checkbox-label">
                        <input type="checkbox" name="breaking" value="1" <?= ($edit && isset($news_data['breaking']) && $news_data['breaking']==1)?'checked':'' ?>>
                        <i class="fas fa-bolt"></i> Breaking News
                    </label>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Content -->
            <div class="form-row full">
                <label class="required"><i class="fas fa-edit"></i> Content</label>
                <textarea name="content" id="content" rows="10" required class="form-control" 
                          placeholder="Write your article content here..."><?= $edit?htmlspecialchars($news_data['content']??''):'' ?></textarea>
            </div>
            
            <!-- Image Upload -->
            <div class="form-row full">
                <label><i class="fas fa-image"></i> Featured Image</label>
                <input type="file" name="image" id="imageInput" accept="image/*" class="form-control" onchange="previewImage(event)">
                
                <div class="image-preview-container">
                    <div class="image-preview" id="imagePreview" onclick="document.getElementById('imageInput').click()">
                        <?php if($edit && isset($news_data['image']) && !empty($news_data['image'])): ?>
                            <img src="<?= htmlspecialchars($news_data['image']) ?>" id="previewImage">
                            <p>Current Image</p>
                            <p style="font-size: 11px; color: var(--text-light);">
                                <i class="fas fa-exchange-alt"></i> Click to change
                            </p>
                        <?php else: ?>
                            <i class="fas fa-cloud-upload-alt" style="font-size: 32px; color: var(--text-light); margin: 15px 0;"></i>
                            <p>Click to upload image</p>
                            <p style="font-size: 11px;">JPG, PNG, GIF, WEBP up to 5MB</p>
                            <img id="previewImage" style="display: none;">
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Admin Auto-Approval Notice -->
            <?php if(!$edit): ?>
            <div style="background: rgba(40, 167, 69, 0.1); padding: 12px; border-radius: 8px; margin: 15px 0; border-left: 4px solid var(--success);">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-bolt" style="color: var(--success);"></i>
                    <div>
                        <strong style="color: var(--success);">Auto-Approval Active</strong>
                        <p style="color: var(--text-dark); font-size: 13px; margin-top: 3px;">
                            As an administrator, your articles will be published immediately without requiring approval.
                        </p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Form Actions -->
            <div class="form-actions">
                <div class="action-left">
                    <button type="submit" class="btn btn-submit">
                        <i class="fas fa-paper-plane"></i>
                        <?= $edit?'Update Article':'Publish Article' ?>
                        <?php if(!$edit): ?>
                            <span style="font-size: 12px; margin-left: 5px; opacity: 0.8;">(Auto-Approved)</span>
                        <?php endif; ?>
                    </button>
                </div>
                
                <div class="action-right">
                    <?php if($edit): ?>
                        <a href="?delete_id=<?= $edit_id ?>" 
                           onclick="return confirm('Are you sure you want to delete this article?')"
                           class="btn btn-delete-sm" style="text-decoration: none;">
                            <i class="fas fa-trash"></i> Delete
                        </a>
                    <?php endif; ?>
                    
                    <button type="button" class="btn btn-cancel" onclick="clearForm()">
                        <i class="fas fa-times"></i> Clear
                    </button>
                </div>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <!-- Articles Table -->
    <div class="table-card">
        <div class="table-header">
            <h3><i class="fas fa-list"></i> All Articles (<?= $total_news ?>)</h3>
            <a href="?edit_id=new" class="btn btn-add">
                <i class="fas fa-plus"></i> Add New Article
            </a>
        </div>
        
        <!-- Bulk Actions -->
        <form method="POST" id="bulkForm">
            <div class="bulk-actions">
                <div class="bulk-left">
                    <label>
                        <input type="checkbox" id="selectAll">
                        Select All
                    </label>
                    <span id="selectedCount">0 selected</span>
                </div>
                <div class="bulk-right">
                    <?php if(in_array('status', $news_columns)): ?>
                    <button type="submit" name="bulk_approve" value="1" 
                            class="btn-approve-bulk" onclick="return confirmBulkApprove()">
                        <i class="fas fa-check-circle"></i> Approve Selected
                    </button>
                    <?php endif; ?>
                    <button type="submit" name="bulk_delete" value="1" 
                            class="btn-delete" onclick="return confirmBulkDelete()">
                        <i class="fas fa-trash"></i> Delete Selected
                    </button>
                </div>
            </div>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th class="checkbox-cell"></th>
                            <th>Title</th>
                            <th>Category</th>
                            <?php if(in_array('status', $news_columns)): ?>
                            <th>Status</th>
                            <?php endif; ?>
                            <th>Image</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($news_res->num_rows > 0): ?>
                            <?php while($news = $news_res->fetch_assoc()): ?>
                            <tr>
                                <td class="checkbox-cell">
                                    <input type="checkbox" name="selected_news[]" 
                                           value="<?= (int)$news['id'] ?>" 
                                           class="news-checkbox">
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: var(--text-dark); margin-bottom: 5px;">
                                        <?= htmlspecialchars($news['title']) ?>
                                        <?php if(isset($news['featured']) && $news['featured'] == 1): ?>
                                            <span style="background: gold; color: #856404; padding: 2px 6px; border-radius: 10px; font-size: 10px; margin-left: 5px;">
                                                <i class="fas fa-star"></i> Featured
                                            </span>
                                        <?php endif; ?>
                                        <?php if(isset($news['breaking']) && $news['breaking'] == 1): ?>
                                            <span style="background: #dc3545; color: white; padding: 2px 6px; border-radius: 10px; font-size: 10px; margin-left: 5px;">
                                                <i class="fas fa-bolt"></i> Breaking
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size: 13px; color: var(--text-light);">
                                        <?= htmlspecialchars(substr(strip_tags($news['content']), 0, 80)) ?>...
                                    </div>
                                </td>
                                <td>
                                    <span class="badge"><?= htmlspecialchars($news['category']) ?></span>
                                </td>
                                <?php if(in_array('status', $news_columns)): ?>
                                <td>
                                    <?php if($news['status'] == 'published'): ?>
                                        <span class="status-badge badge-published">
                                            <i class="fas fa-check-circle"></i> Published
                                        </span>
                                    <?php elseif($news['status'] == 'pending'): ?>
                                        <span class="status-badge badge-pending">
                                            <i class="fas fa-clock"></i> Pending
                                        </span>
                                    <?php elseif($news['status'] == 'draft'): ?>
                                        <span class="status-badge badge-draft">
                                            <i class="fas fa-edit"></i> Draft
                                        </span>
                                    <?php elseif($news['status'] == 'rejected'): ?>
                                        <span class="status-badge badge-rejected">
                                            <i class="fas fa-ban"></i> Rejected
                                        </span>
                                    <?php else: ?>
                                        <span class="badge"><?= htmlspecialchars($news['status'] ?? 'N/A') ?></span>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                                <td>
                                    <?php if(!empty($news['image'])): ?>
                                        <img src="<?= htmlspecialchars($news['image']) ?>" 
                                             class="img-thumb">
                                    <?php else: ?>
                                        <span style="color:#a0aec0; font-size:13px;">
                                            <i class="fas fa-image"></i> No Image
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="color: var(--text-dark); font-weight: 500;">
                                        <?= date('M d, Y', strtotime($news['created_at'])) ?>
                                    </div>
                                    <div style="font-size: 12px; color: var(--text-light);">
                                        <?= date('h:i A', strtotime($news['created_at'])) ?>
                                    </div>
                                    <?php if(isset($news['approved_at']) && !empty($news['approved_at'])): ?>
                                        <div style="font-size: 11px; color: var(--success);">
                                            <i class="fas fa-check"></i> Approved
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="?edit_id=<?= (int)$news['id'] ?>" 
                                           class="btn-action btn-edit">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        
                                        <?php if(in_array('status', $news_columns)): ?>
                                            <?php if($news['status'] != 'published'): ?>
                                                <a href="?action=approve&news_id=<?= (int)$news['id'] ?>" 
                                                   onclick="return confirm('Approve this article?')"
                                                   class="btn-action btn-approve">
                                                    <i class="fas fa-check"></i> Approve
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if($news['status'] != 'rejected'): ?>
                                                <a href="?action=reject&news_id=<?= (int)$news['id'] ?>" 
                                                   onclick="return confirm('Reject this article?')"
                                                   class="btn-action btn-reject">
                                                    <i class="fas fa-ban"></i> Reject
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if($news['status'] != 'pending' && $news['status'] != 'draft'): ?>
                                                <a href="?action=pending&news_id=<?= (int)$news['id'] ?>" 
                                                   onclick="return confirm('Mark this article as pending?')"
                                                   class="btn-action btn-pending">
                                                    <i class="fas fa-clock"></i> Pending
                                                </a>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        
                                        <a href="?delete_id=<?= (int)$news['id'] ?>" 
                                           onclick="return confirm('Are you sure you want to delete this article?')"
                                           class="btn-action btn-delete-action">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?= in_array('status', $news_columns) ? '7' : '6' ?>">
                                    <div class="no-data">
                                        <i class="fas fa-newspaper"></i>
                                        <p>No articles found</p>
                                        <p>Create your first article</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </form>
    </div>
</div>

<script>
// Image preview
function previewImage(event) {
    const input = event.target;
    const preview = document.getElementById('previewImage');
    const previewContainer = document.getElementById('imagePreview');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
            previewContainer.innerHTML = '';
            previewContainer.appendChild(preview);
            
            const fileName = input.files[0].name;
            const fileSize = (input.files[0].size / 1024 / 1024).toFixed(2);
            
            const info = document.createElement('p');
            info.innerHTML = `<strong>${fileName}</strong><br>${fileSize} MB`;
            info.style.color = 'var(--text-dark)';
            info.style.fontSize = '12px';
            info.style.marginTop = '10px';
            
            const changeText = document.createElement('p');
            changeText.innerHTML = '<i class="fas fa-exchange-alt"></i> Click to change';
            changeText.style.fontSize = '11px';
            changeText.style.color = 'var(--text-light)';
            changeText.style.marginTop = '5px';
            
            previewContainer.appendChild(info);
            previewContainer.appendChild(changeText);
        }
        
        reader.readAsDataURL(input.files[0]);
    }
}

// Clear form
function clearForm() {
    if (confirm('Are you sure you want to clear the form? All unsaved changes will be lost.')) {
        document.getElementById('newsForm').reset();
        document.getElementById('imagePreview').innerHTML = `
            <i class="fas fa-cloud-upload-alt" style="font-size: 32px; color: var(--text-light); margin: 15px 0;"></i>
            <p>Click to upload image</p>
            <p style="font-size: 11px;">JPG, PNG, GIF, WEBP up to 5MB</p>
            <img id="previewImage" style="display: none;">
        `;
    }
}

// Bulk Selection
document.getElementById('selectAll').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.news-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = this.checked;
    });
    updateSelectedCount();
});

// Update selected count
function updateSelectedCount() {
    const selectedCount = document.querySelectorAll('.news-checkbox:checked').length;
    document.getElementById('selectedCount').textContent = selectedCount + ' selected';
}

// Listen to checkbox changes
document.querySelectorAll('.news-checkbox').forEach(checkbox => {
    checkbox.addEventListener('change', updateSelectedCount);
});

// Confirm bulk approve
function confirmBulkApprove() {
    const selectedCount = document.querySelectorAll('.news-checkbox:checked').length;
    if (selectedCount === 0) {
        alert('Please select at least one article to approve.');
        return false;
    }
    return confirm(`Are you sure you want to approve ${selectedCount} selected article(s)?`);
}

// Confirm bulk delete
function confirmBulkDelete() {
    const selectedCount = document.querySelectorAll('.news-checkbox:checked').length;
    if (selectedCount === 0) {
        alert('Please select at least one article to delete.');
        return false;
    }
    return confirm(`Are you sure you want to delete ${selectedCount} selected article(s)? This action cannot be undone.`);
}

// Mobile sidebar toggle
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('active');
}

// Initialize selected count
updateSelectedCount();

// Show mobile menu button on small screens
function checkScreenSize() {
    const mobileBtn = document.querySelector('.mobile-menu-btn');
    if (window.innerWidth <= 768) {
        mobileBtn.style.display = 'flex';
    } else {
        mobileBtn.style.display = 'none';
        document.getElementById('sidebar').classList.remove('active');
    }
}

window.addEventListener('resize', checkScreenSize);
window.addEventListener('load', checkScreenSize);
</script>

</body>
</html>