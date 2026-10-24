<?php
session_start();
require 'config.php';

if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$admin_id = $_SESSION['admin'];

// Get admin info
$admin_query = $conn->prepare("SELECT name, email FROM admin WHERE id = ?");
$admin_query->bind_param("i", $admin_id);
$admin_query->execute();
$admin_result = $admin_query->get_result();
$admin = $admin_result->fetch_assoc();

$categories = ["Home", "World", "Business", "Technology", "Health", "Entertainment", "Sports", "Environment", "Science", "Politics"];
$error = '';
$success = '';

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $category = $_POST['category'];
    $content = trim($_POST['content']);
    $image_path = '';

    // Image upload
    if(isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $img_name = $_FILES['image']['name'];
        $img_tmp = $_FILES['image']['tmp_name'];
        $img_size = $_FILES['image']['size'];
        $img_ext = strtolower(pathinfo($img_name, PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if(!in_array($img_ext, $allowed_ext)) {
            $error = "Invalid image format! Only JPG, JPEG, PNG, GIF, WEBP are allowed.";
        } elseif($img_size > 5 * 1024 * 1024) {
            $error = "Image size too large! Maximum 5MB allowed.";
        } else {
            $new_name = uniqid() . '.' . $img_ext;
            $upload_dir = '../uploads/news/';
            if(!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $image_path = '/new/uploads/news/' . $new_name;
            if(move_uploaded_file($img_tmp, $upload_dir . $new_name)) {
                $success = "Image uploaded successfully!";
            } else {
                $error = "Failed to upload image.";
            }
        }
    }

    if(empty($title) || empty($category) || empty($content)) {
        $error = "All fields are required!";
    } elseif(!in_array($category, $categories)) {
        $error = "Invalid category selected!";
    } elseif(empty($error)) {
        // Insert news into database
        $insert_stmt = $conn->prepare("INSERT INTO news (title, category, content, image, created_at) VALUES (?, ?, ?, ?, NOW())");
        $insert_stmt->bind_param("ssss", $title, $category, $content, $image_path);
        
        if($insert_stmt->execute()) {
            $news_id = $insert_stmt->insert_id;
            
            // ========== SEND NOTIFICATIONS TO ALL USERS ==========
            // Get all users
            $users_result = $conn->query("SELECT id FROM users");
            
            if($users_result && $users_result->num_rows > 0) {
                $notification_title = "New Article Published!";
                $notification_message = "📰 " . substr($title, 0, 80) . (strlen($title) > 80 ? '...' : '');
                
                // Prepare notification insert
                $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, news_id, title, message, type, created_at) VALUES (?, ?, ?, ?, 'new_news', NOW())");
                
                // Send notification to each user
                while ($user = $users_result->fetch_assoc()) {
                    $notif_stmt->bind_param("iiss", $user['id'], $news_id, $notification_title, $notification_message);
                    $notif_stmt->execute();
                }
                $notif_stmt->close();
                
                $_SESSION['success_message'] = "News published and notifications sent to all " . $users_result->num_rows . " users!";
            } else {
                $_SESSION['success_message'] = "News published successfully!";
            }
            
            $insert_stmt->close();
            header("Location: manage-news.php");
            exit;
        } else {
            $error = "Failed to add news: " . $conn->error;
        }
    }
}

// Get stats for sidebar
$total_news = $conn->query("SELECT COUNT(*) AS total FROM news")->fetch_assoc()['total'];
$total_users = $conn->query("SELECT COUNT(*) AS total FROM users")->fetch_assoc()['total'];
$pending_authors = $conn->query("SELECT COUNT(*) AS total FROM authors WHERE author_status = 'pending'")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add News - Admin Dashboard</title>

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Segoe UI', system-ui, sans-serif;
    }

    :root {
        --dark-green: #134E5E;
        --light-green: #71B280;
        --light-bg: #F0F7F1;
        --white: #ffffff;
        --text-dark: #134E5E;
        --text-light: #5D737E;
        --border-radius: 16px;
        --box-shadow: 0 10px 30px rgba(19, 78, 94, 0.1);
        --transition: all 0.3s ease;
        --gradient-bg: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
    }

    body {
        background-color: var(--light-bg);
        color: var(--text-dark);
        min-height: 100vh;
    }

    /* Layout */
    .dashboard-container {
        display: flex;
        min-height: 100vh;
    }

    /* Sidebar */
    .sidebar {
        width: 280px;
        background: var(--dark-green);
        color: white;
        position: fixed;
        height: 100vh;
        overflow-y: auto;
        transition: var(--transition);
        z-index: 1000;
        box-shadow: 5px 0 25px rgba(19, 78, 94, 0.2);
    }

    .sidebar-header {
        padding: 30px 25px;
        border-bottom: 2px solid rgba(113, 178, 128, 0.3);
        margin-bottom: 20px;
    }

    .sidebar-header .logo {
        display: flex;
        align-items: center;
        gap: 15px;
        font-size: 1.8rem;
        font-weight: 700;
        color: white;
    }

    .sidebar-header .logo i {
        background: var(--light-green);
        width: 45px;
        height: 45px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        box-shadow: 0 5px 15px rgba(113, 178, 128, 0.3);
    }

    .sidebar-header .subtitle {
        font-size: 0.9rem;
        opacity: 0.8;
        margin-top: 5px;
        padding-left: 60px;
    }

    /* Navigation */
    .nav {
        padding: 0 15px;
    }

    .nav-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 15px 20px;
        margin-bottom: 8px;
        border-radius: 12px;
        color: rgba(255, 255, 255, 0.9);
        text-decoration: none;
        transition: var(--transition);
        font-weight: 500;
    }

    .nav-item:hover {
        background: rgba(113, 178, 128, 0.2);
        color: white;
        transform: translateX(5px);
    }

    .nav-item.active {
        background: var(--light-green);
        color: white;
        box-shadow: 0 5px 15px rgba(113, 178, 128, 0.3);
    }

    .nav-item i {
        font-size: 1.2rem;
        width: 24px;
        text-align: center;
    }

    .badge {
        background: var(--light-bg);
        color: var(--dark-green);
        font-size: 0.75rem;
        padding: 3px 10px;
        border-radius: 20px;
        font-weight: 700;
        margin-left: auto;
    }

    .logout-btn {
        margin: 30px 15px 20px;
        padding: 15px 20px;
        background: rgba(239, 68, 68, 0.9);
        color: white;
        border: none;
        border-radius: 12px;
        display: flex;
        align-items: center;
        gap: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
        width: calc(100% - 30px);
    }

    .logout-btn:hover {
        background: rgba(220, 38, 38, 1);
        transform: translateY(-2px);
    }

    /* Main Content */
    .main-content {
        flex: 1;
        margin-left: 280px;
        padding: 30px;
    }

    /* Header */
    .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding: 25px 30px;
        background: white;
        border-radius: var(--border-radius);
        box-shadow: var(--box-shadow);
        border-left: 6px solid var(--light-green);
    }

    .header-left h1 {
        font-size: 2rem;
        font-weight: 700;
        color: var(--dark-green);
        margin-bottom: 8px;
    }

    .admin-profile {
        display: flex;
        align-items: center;
        gap: 20px;
        background: white;
        padding: 12px 20px;
        border-radius: var(--border-radius);
        border: 2px solid rgba(113, 178, 128, 0.3);
    }

    .admin-avatar {
        width: 50px;
        height: 50px;
        background: var(--gradient-bg);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        font-size: 1.3rem;
    }

    /* Stats Cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        border-radius: var(--border-radius);
        padding: 25px;
        display: flex;
        align-items: center;
        gap: 20px;
        box-shadow: var(--box-shadow);
        transition: var(--transition);
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 35px rgba(19, 78, 94, 0.15);
    }

    .stat-icon {
        width: 60px;
        height: 60px;
        background: var(--gradient-bg);
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.5rem;
    }

    .stat-number {
        font-size: 1.8rem;
        font-weight: 700;
        color: var(--dark-green);
    }

    /* Form */
    .form-container {
        background: white;
        border-radius: var(--border-radius);
        padding: 30px;
        box-shadow: var(--box-shadow);
    }

    .form-title {
        font-size: 1.3rem;
        font-weight: 700;
        color: var(--dark-green);
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 2px solid var(--light-bg);
    }

    .form-group {
        margin-bottom: 20px;
    }

    label {
        display: block;
        font-weight: 600;
        color: var(--text-dark);
        margin-bottom: 8px;
    }

    label i {
        color: var(--light-green);
        margin-right: 8px;
    }

    input[type="text"],
    select,
    textarea {
        width: 100%;
        padding: 12px 15px;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        font-size: 1rem;
        transition: var(--transition);
    }

    input[type="text"]:focus,
    select:focus,
    textarea:focus {
        border-color: var(--light-green);
        outline: none;
        box-shadow: 0 0 0 3px rgba(113, 178, 128, 0.2);
    }

    textarea {
        resize: vertical;
        min-height: 200px;
    }

    /* File Upload */
    .file-upload-area {
        border: 2px dashed #cbd5e1;
        border-radius: 12px;
        padding: 30px;
        text-align: center;
        cursor: pointer;
        transition: var(--transition);
        background: var(--light-bg);
    }

    .file-upload-area:hover {
        border-color: var(--light-green);
        background: rgba(113, 178, 128, 0.05);
    }

    .file-upload-area i {
        font-size: 2.5rem;
        color: var(--light-green);
        margin-bottom: 10px;
    }

    #imageInput {
        display: none;
    }

    .image-preview {
        margin-top: 15px;
        display: none;
        position: relative;
    }

    .image-preview img {
        max-width: 200px;
        border-radius: 12px;
    }

    .remove-image {
        position: absolute;
        top: 5px;
        left: 165px;
        background: rgba(239, 68, 68, 0.9);
        color: white;
        border: none;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        cursor: pointer;
    }

    /* Buttons */
    .form-actions {
        display: flex;
        gap: 15px;
        margin-top: 25px;
    }

    .btn-submit {
        flex: 1;
        background: var(--gradient-bg);
        color: white;
        border: none;
        padding: 12px 20px;
        border-radius: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
    }

    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(19, 78, 94, 0.3);
    }

    .btn-cancel {
        flex: 1;
        background: white;
        color: var(--text-dark);
        border: 2px solid #e2e8f0;
        padding: 10px 20px;
        border-radius: 12px;
        font-weight: 600;
        text-decoration: none;
        text-align: center;
        transition: var(--transition);
    }

    .btn-cancel:hover {
        border-color: var(--light-green);
        color: var(--light-green);
    }

    /* Alerts */
    .alert {
        padding: 12px 20px;
        border-radius: 12px;
        margin-bottom: 20px;
    }

    .alert-error {
        background: #fee2e2;
        border-left: 4px solid #dc2626;
        color: #991b1b;
    }

    /* Tips */
    .tips-section {
        background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
        border-radius: var(--border-radius);
        padding: 25px;
        margin-top: 30px;
    }

    .tips-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-top: 15px;
    }

    .tip-card {
        background: white;
        padding: 12px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .tip-icon {
        width: 35px;
        height: 35px;
        background: var(--gradient-bg);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
    }

    /* Mobile */
    @media (max-width: 768px) {
        .sidebar {
            transform: translateX(-100%);
        }
        
        .sidebar.active {
            transform: translateX(0);
        }
        
        .main-content {
            margin-left: 0;
        }
        
        .menu-toggle {
            display: block;
        }
        
        .header {
            flex-direction: column;
            gap: 15px;
        }
    }

    .menu-toggle {
        display: none;
        position: fixed;
        top: 20px;
        left: 20px;
        z-index: 1001;
        background: var(--dark-green);
        color: white;
        width: 45px;
        height: 45px;
        border-radius: 12px;
        border: none;
        font-size: 1.2rem;
        cursor: pointer;
    }
</style>
</head>
<body>

<button class="menu-toggle" id="menuToggle">
    <i class="fas fa-bars"></i>
</button>

<div class="dashboard-container">
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <i class="fas fa-tree"></i>
                <span>News Hub</span>
            </div>
            <div class="subtitle">Admin Dashboard</div>
        </div>

        <nav class="nav">
            <a href="dashboard.php" class="nav-item">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            <a href="manage-news.php" class="nav-item">
                <i class="fas fa-newspaper"></i>
                <span>Manage News</span>
            </a>
            <a href="add-news.php" class="nav-item active">
                <i class="fas fa-plus-circle"></i>
                <span>Add News</span>
            </a>
            <a href="manage-users.php" class="nav-item">
                <i class="fas fa-users"></i>
                <span>Manage Users</span>
            </a>
            <a href="approve_authors.php" class="nav-item">
                <i class="fas fa-user-check"></i>
                <span>Author Applications</span>
                <?php if($pending_authors > 0): ?>
                <span class="badge"><?= $pending_authors ?></span>
                <?php endif; ?>
            </a>
            <a href="manage-authors.php" class="nav-item">
                <i class="fas fa-pen-nib"></i>
                <span>Manage Authors</span>
            </a>
            <a href="manage-comments.php" class="nav-item">
                <i class="fas fa-comments"></i>
                <span>Comments</span>
            </a>
        </nav>

        <button class="logout-btn" onclick="window.location.href='logout.php'">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </button>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <div class="header">
            <div class="header-left">
                <h1><i class="fas fa-pen-fancy"></i> Add News Article</h1>
                <p>Create and publish new content</p>
            </div>
            <div class="admin-profile">
                <div class="admin-avatar">
                    <?= strtoupper(substr($admin['name'] ?? 'A', 0, 1)) ?>
                </div>
                <div>
                    <strong><?= htmlspecialchars($admin['name'] ?? 'Admin') ?></strong>
                    <div><small><?= htmlspecialchars($admin['email'] ?? 'admin@example.com') ?></small></div>
                </div>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-newspaper"></i></div>
                <div><div class="stat-number"><?= $total_news ?></div><div>Total News</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div><div class="stat-number"><?= $total_users ?></div><div>Total Users</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
                <div><div class="stat-number"><?= $pending_authors ?></div><div>Pending Authors</div></div>
            </div>
        </div>

        <?php if($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <div class="form-container">
            <div class="form-title">
                <i class="fas fa-edit"></i> Article Details
            </div>

            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Article Title *</label>
                    <input type="text" name="title" required placeholder="Enter news title...">
                </div>

                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Category *</label>
                    <select name="category" required>
                        <option value="">-- Select Category --</option>
                        <?php foreach($categories as $cat): ?>
                        <option value="<?= $cat ?>"><?= $cat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Article Content *</label>
                    <textarea name="content" required placeholder="Write your news content here..."></textarea>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-image"></i> Featured Image</label>
                    <div class="file-upload-area" onclick="document.getElementById('imageInput').click()">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Click to upload image</p>
                        <small>JPG, PNG, GIF, WEBP • Max 5MB</small>
                    </div>
                    <input type="file" id="imageInput" name="image" accept="image/*" style="display: none;">
                    <div class="image-preview" id="imagePreview">
                        <img id="previewImg" src="#">
                        <button type="button" class="remove-image" onclick="removeImage()">×</button>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-paper-plane"></i> Publish Article
                    </button>
                    <a href="manage-news.php" class="btn-cancel">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>

        <div class="tips-section">
            <h3><i class="fas fa-lightbulb"></i> Writing Tips</h3>
            <div class="tips-grid">
                <div class="tip-card"><div class="tip-icon"><i class="fas fa-heading"></i></div><div>Catchy Headlines</div></div>
                <div class="tip-card"><div class="tip-icon"><i class="fas fa-chart-line"></i></div><div>Strong Opening</div></div>
                <div class="tip-card"><div class="tip-icon"><i class="fas fa-image"></i></div><div>Quality Images</div></div>
                <div class="tip-card"><div class="tip-icon"><i class="fas fa-check-circle"></i></div><div>Proofread</div></div>
            </div>
        </div>
    </main>
</div>

<script>
// Image preview
const imageInput = document.getElementById('imageInput');
const imagePreview = document.getElementById('imagePreview');
const previewImg = document.getElementById('previewImg');

imageInput.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            imagePreview.style.display = 'block';
        }
        reader.readAsDataURL(file);
    }
});

function removeImage() {
    imageInput.value = '';
    imagePreview.style.display = 'none';
    previewImg.src = '#';
}

// Mobile menu
document.getElementById('menuToggle').addEventListener('click', function() {
    document.getElementById('sidebar').classList.toggle('active');
});
</script>

</body>
</html>