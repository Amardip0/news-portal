<?php
// edit_article.php
session_start();
require '../admin/config.php';

if (!isset($_SESSION['author_id']) || $_SESSION['author_role'] !== 'author') {
    header("Location: author_login.php");
    exit;
}

$author_id = $_SESSION['author_id'];
$article_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($article_id <= 0) {
    header("Location: my_articles.php");
    exit;
}

// Check if article belongs to this author
$stmt = $conn->prepare("SELECT * FROM news WHERE id = ? AND author_id = ?");
$stmt->bind_param("ii", $article_id, $author_id);
$stmt->execute();
$result = $stmt->get_result();
$article = $result->fetch_assoc();

if (!$article) {
    $_SESSION['error'] = "Article not found or you don't have permission to edit it.";
    header("Location: my_articles.php");
    exit;
}

// Get categories
$categories = $conn->query("SELECT * FROM categories ORDER BY name");

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $category = trim($_POST['category']);
    $status = $article['status']; // Keep original status unless admin changes it
    
    // Validate
    if (empty($title) || empty($content) || empty($category)) {
        $error = "Please fill all required fields!";
    } else {
        // Handle image upload
        $image_name = $article['image']; // Keep old image by default
        
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $file_type = $_FILES['image']['type'];
            
            if (in_array($file_type, $allowed_types)) {
                // Delete old image if exists
                if (!empty($article['image']) && file_exists('../uploads/articles/' . $article['image'])) {
                    unlink('../uploads/articles/' . $article['image']);
                }
                
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $image_name = '/uploads/news/article_' . time() . '_' . $author_id . '.' . $ext;
                $upload_path = '../uploads/articles/' . $image_name;
                
                // Create directory if doesn't exist
                if (!is_dir('../uploads/articles/')) {
                    mkdir('../uploads/articles/', 0755, true);
                }
                
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $error = "Failed to upload image!";
                    $image_name = $article['image']; // Revert to old image
                }
            } else {
                $error = "Only JPG, PNG, GIF, and WebP images are allowed!";
            }
        }
        
        if (!$error) {
            // Check if category exists in database, if not, insert it
            $cat_check = $conn->prepare("SELECT name FROM categories WHERE name = ?");
            $cat_check->bind_param("s", $category);
            $cat_check->execute();
            $cat_check->store_result();
            
            if ($cat_check->num_rows === 0) {
                $insert_cat = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
                $insert_cat->bind_param("s", $category);
                $insert_cat->execute();
            }
            
            // Update article
            $stmt = $conn->prepare("
                UPDATE news SET 
                title = ?, 
                content = ?, 
                category = ?, 
                image = ?, 
                updated_at = NOW() 
                WHERE id = ? AND author_id = ?
            ");
            $stmt->bind_param("ssssii", $title, $content, $category, $image_name, $article_id, $author_id);
            
            if ($stmt->execute()) {
                $success = "Article updated successfully!";
                // Refresh article data
                $stmt = $conn->prepare("SELECT * FROM news WHERE id = ? AND author_id = ?");
                $stmt->bind_param("ii", $article_id, $author_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $article = $result->fetch_assoc();
            } else {
                $error = "Failed to update article: " . $stmt->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Article - Author Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Include Quill Editor -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <style>
        :root {
            --dark-green: #134E5E;
            --light-green: #71B280;
            --light-bg: #F0F7F1;
            --white: #ffffff;
            --gradient-bg: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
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
        
        .header {
            background: var(--white);
            border-radius: var(--radius);
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            border-left: 4px solid var(--light-green);
        }
        
        .card {
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            border: none;
        }
        
        .form-control, .form-select {
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.75rem 1rem;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--light-green);
            box-shadow: 0 0 0 3px rgba(113, 178, 128, 0.2);
        }
        
        .btn-primary {
            background: var(--gradient-bg);
            border: none;
            padding: 0.75rem 2rem;
            font-weight: 600;
        }
        
        .btn-primary:hover {
            opacity: 0.9;
        }
        
        #editor {
            height: 400px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
        }
        
        .ql-toolbar {
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
            border-color: #e2e8f0 !important;
        }
        
        .ql-container {
            border-bottom-left-radius: 10px;
            border-bottom-right-radius: 10px;
            border-color: #e2e8f0 !important;
        }
        
        .image-preview {
            max-width: 200px;
            max-height: 150px;
            border-radius: 8px;
            border: 2px solid #e2e8f0;
        }
        
        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'author_sidebar.php'; ?>
    
    <div class="main-content">
        <div class="header">
            <h1 class="mb-2">Edit Article</h1>
            <p class="text-muted mb-0">Update your article details</p>
        </div>
        
        <?php if($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data" id="articleForm">
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label fw-semibold">Article Title *</label>
                            <input type="text" class="form-control" name="title" required 
                                   value="<?php echo htmlspecialchars($article['title'] ?? ''); ?>"
                                   placeholder="Enter article title" maxlength="255">
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Category *</label>
                            <select class="form-select" name="category" required id="categorySelect">
                                <option value="">Select Category</option>
                                <?php 
                                if ($categories->num_rows > 0) {
                                    while($cat = $categories->fetch_assoc()): 
                                ?>
                                <option value="<?php echo htmlspecialchars($cat['name']); ?>" 
                                    <?php echo (isset($article['category']) && $article['category'] == $cat['name']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                                <?php 
                                    endwhile;
                                } else {
                                    $default_cats = ["Technology", "Politics", "Sports", "Entertainment", "Business", "Health", "Education"];
                                    foreach($default_cats as $cat):
                                ?>
                                <option value="<?php echo $cat; ?>" <?php echo (isset($article['category']) && $article['category'] == $cat) ? 'selected' : ''; ?>>
                                    <?php echo $cat; ?>
                                </option>
                                <?php 
                                    endforeach;
                                }
                                ?>
                            </select>
                            <small class="text-muted">Can't find your category? Type it in the box below</small>
                        </div>
                        
                        <div class="col-12 mb-3">
                            <label class="form-label fw-semibold">New Category (Optional)</label>
                            <input type="text" class="form-control" id="newCategory" 
                                   placeholder="Type new category here (will be created automatically)">
                        </div>
                        
                        <div class="col-12 mb-3">
                            <label class="form-label fw-semibold">Featured Image</label>
                            <input type="file" class="form-control" name="image" accept="image/*" id="imageUpload">
                            <small class="text-muted">Leave empty to keep current image. Max size: 5MB, Formats: JPG, PNG, GIF, WebP</small>
                            
                            <?php if(!empty($article['image'])): ?>
                            <div class="mt-2">
                                <p class="mb-1">Current Image:</p>
                                <img src="../uploads/articles/<?php echo htmlspecialchars($article['image']); ?>" 
                                     alt="Current Image" class="image-preview" 
                                     onerror="this.style.display='none'">
                            </div>
                            <?php endif; ?>
                            
                            <div id="imagePreview" class="mt-2" style="display: none;">
                                <p class="mb-1">New Image Preview:</p>
                                <img id="previewImage" src="#" alt="Preview" class="image-preview">
                            </div>
                        </div>
                        
                        <div class="col-12 mb-4">
                            <label class="form-label fw-semibold">Content *</label>
                            <div id="editor"></div>
                            <textarea name="content" id="content" hidden required><?php echo htmlspecialchars($article['content'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <a href="my_articles.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-arrow-left me-2"></i>Back to Articles
                                    </a>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-outline-warning" id="saveDraft">
                                        <i class="fas fa-save me-2"></i>Save as Draft
                                    </button>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-sync-alt me-2"></i>Update Article
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Article Info -->
        <div class="card mt-4">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-info-circle text-info me-2"></i>Article Information</h5>
                <div class="row">
                    <div class="col-md-3">
                        <p class="mb-1"><strong>Status:</strong></p>
                        <span class="badge bg-<?php 
                            echo $article['status'] == 'approved' ? 'success' : 
                                   ($article['status'] == 'pending' ? 'warning' : 'secondary'); 
                        ?>">
                            <?php echo ucfirst($article['status']); ?>
                        </span>
                    </div>
                    <div class="col-md-3">
                        <p class="mb-1"><strong>Created:</strong></p>
                        <span><?php echo date('M d, Y', strtotime($article['created_at'])); ?></span>
                    </div>
                    <div class="col-md-3">
                        <p class="mb-1"><strong>Last Updated:</strong></p>
                        <span><?php echo $article['updated_at'] ? date('M d, Y', strtotime($article['updated_at'])) : 'Never'; ?></span>
                    </div>
                    <div class="col-md-3">
                        <p class="mb-1"><strong>Article ID:</strong></p>
                        <span>#<?php echo $article['id']; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quill Editor -->
    <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Initialize Quill editor
        var quill = new Quill('#editor', {
            theme: 'snow',
            modules: {
                toolbar: [
                    [{ 'header': [1, 2, 3, false] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                    ['link', 'image', 'video'],
                    ['clean']
                ]
            },
            placeholder: 'Write your article content here...'
        });
        
        // Set initial content
        <?php if(isset($article['content']) && !empty($article['content'])): ?>
        quill.root.innerHTML = `<?php echo addslashes($article['content']); ?>`;
        <?php endif; ?>
        
        // Update hidden textarea with editor content
        quill.on('text-change', function() {
            document.getElementById('content').value = quill.root.innerHTML;
        });
        
        // Form submission validation
        document.getElementById('articleForm').addEventListener('submit', function(e) {
            const title = document.querySelector('input[name="title"]').value;
            const category = document.getElementById('categorySelect').value;
            const newCategory = document.getElementById('newCategory').value;
            const content = quill.getText().trim();
            const contentHtml = quill.root.innerHTML;
            
            // Check content length
            if (content.length < 50) {
                e.preventDefault();
                alert('Article content should be at least 50 characters!');
                return false;
            }
            
            // Check title length
            if (title.length < 10) {
                e.preventDefault();
                alert('Title should be at least 10 characters!');
                return false;
            }
            
            // Handle new category
            if (category === '' && newCategory !== '') {
                document.getElementById('categorySelect').value = newCategory;
                const newOption = document.createElement('option');
                newOption.value = newCategory;
                newOption.text = newCategory;
                newOption.selected = true;
                document.getElementById('categorySelect').add(newOption);
            } else if (category === '' && newCategory === '') {
                e.preventDefault();
                alert('Please select or enter a category!');
                return false;
            }
            
            // Ensure content is set
            document.getElementById('content').value = contentHtml;
            
            // Show loading
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Updating...';
            submitBtn.disabled = true;
        });
        
        // Image preview
        document.getElementById('imageUpload').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('previewImage').src = e.target.result;
                    document.getElementById('imagePreview').style.display = 'block';
                }
                reader.readAsDataURL(file);
            } else {
                document.getElementById('imagePreview').style.display = 'none';
            }
        });
        
        // New category input
        document.getElementById('newCategory').addEventListener('input', function(e) {
            if (e.target.value.trim() !== '') {
                document.getElementById('categorySelect').value = '';
            }
        });
        
        // Category select
        document.getElementById('categorySelect').addEventListener('change', function(e) {
            if (e.target.value !== '') {
                document.getElementById('newCategory').value = '';
            }
        });
        
        // Save draft
        document.getElementById('saveDraft').addEventListener('click', function() {
            const content = quill.root.innerHTML;
            document.getElementById('content').value = content;
            
            // Save to localStorage
            const draft = {
                title: document.querySelector('input[name="title"]').value,
                category: document.getElementById('categorySelect').value,
                content: content,
                timestamp: new Date().toISOString(),
                articleId: <?php echo $article_id; ?>
            };
            localStorage.setItem('article_draft_<?php echo $article_id; ?>', JSON.stringify(draft));
            
            alert('Draft saved locally! You can continue later.');
        });
        
        // Load draft if exists
        window.addEventListener('load', function() {
            const savedDraft = localStorage.getItem('article_draft_<?php echo $article_id; ?>');
            if (savedDraft) {
                if (confirm('You have a saved draft for this article. Would you like to load it?')) {
                    const draft = JSON.parse(savedDraft);
                    document.querySelector('input[name="title"]').value = draft.title;
                    if (draft.category) {
                        document.getElementById('categorySelect').value = draft.category;
                    }
                    quill.root.innerHTML = draft.content;
                    document.getElementById('content').value = draft.content;
                }
            }
        });
    </script>
</body>
</html>