<?php
session_start();
require '../admin/config.php';

// Check if author is logged in
if (!isset($_SESSION['author_id']) || $_SESSION['author_role'] !== 'author') {
    header("Location: author_login.php");
    exit;
}

$author_id = $_SESSION['author_id'];

// Get categories from database
$categories = $conn->query("SELECT * FROM categories ORDER BY name");

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $category = trim($_POST['category']);
    $status = 'pending'; // Default status for author submissions
    
    // Validate
    if (empty($title) || empty($content) || empty($category)) {
        $error = "Please fill all required fields!";
    } else {
        // Handle image upload
        $image_name = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $file_type = $_FILES['image']['type'];
            
            if (in_array($file_type, $allowed_types)) {
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);

// सिर्फ filename
$file_name = 'article_' . time() . '_' . $author_id . '.' . $ext;

// server path
$upload_path = '../uploads/news/' . $file_name;

// DB path (web use ke liye)
$image_name = 'uploads/news/' . $file_name;
                
                // Create directory if doesn't exist
                if (!is_dir('../uploads/news/')) {
                    mkdir('../uploads/news/', 0755, true);
                }
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    // Image uploaded successfully
                } else {
                    $error = "Failed to upload image!";
                }
            } else {
                $error = "Only JPG, PNG, GIF, and WebP images are allowed!";
            }
        }
        
        if (!$error) {
            // Check if category exists in database, if not, use provided value
            $cat_check = $conn->prepare("SELECT name FROM categories WHERE name = ?");
            $cat_check->bind_param("s", $category);
            $cat_check->execute();
            $cat_check->store_result();
            
            if ($cat_check->num_rows === 0) {
                // Insert new category if it doesn't exist
                $insert_cat = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
                $insert_cat->bind_param("s", $category);
                $insert_cat->execute();
            }
            
            // Insert article
            $stmt = $conn->prepare("
                INSERT INTO news (title, content, category, image, author_id, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->bind_param("ssssss", $title, $content, $category, $image_name, $author_id, $status);
            
            if ($stmt->execute()) {
                $article_id = $conn->insert_id;
                
                // Update author's article count
                $conn->query("UPDATE authors SET total_articles = total_articles + 1 WHERE id = $author_id");
                
                $success = "Article submitted successfully! It will be reviewed by admin.";
                // Clear form
                $_POST = array();
            } else {
                $error = "Failed to save article: " . $stmt->error;
            }
        }
    }
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">2
    <title>Write Article - Author Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Include Quill Editor -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #27AE60 0%, #219653 100%);
            color: white;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            padding: 1.5rem 1rem;
        }
        .main-content {
            margin-left: 260px;
            padding: 2rem;
            min-height: 100vh;
        }
        .header {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
            border-left: 5px solid #27AE60;
        }
        .card {
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border: none;
        }
        .form-control, .form-select {
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.75rem 1rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: #27AE60;
            box-shadow: 0 0 0 3px rgba(39, 174, 96, 0.2);
        }
        .btn-submit {
            background: linear-gradient(135deg, #27AE60 0%, #219653 100%);
            border: none;
            padding: 0.75rem 2rem;
            font-weight: 600;
        }
        .btn-submit:hover {
            background: linear-gradient(135deg, #219653 0%, #1e874b 100%);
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
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
        }
    </style>
</head>
<body>

  <!-- Include Sidebar -->
    <?php include 'author_sidebar.php'; ?>  

    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1 class="mb-2">Write New Article</h1>
            <p class="text-muted mb-0">Create and publish your news articles</p>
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
                                   value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>"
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
                                    <?php echo (isset($_POST['category']) && $_POST['category'] == $cat['name']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                                <?php 
                                    endwhile;
                                } else {
                                    // Default categories if none in database
                                    $default_cats = ["Technology", "Politics", "Sports", "Entertainment", "Business", "Health", "Education"];
                                    foreach($default_cats as $cat):
                                ?>
                                <option value="<?php echo $cat; ?>"><?php echo $cat; ?></option>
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
                            <small class="text-muted">Max size: 5MB, Formats: JPG, PNG, GIF, WebP</small>
                            <div id="imagePreview" class="mt-2" style="display: none;">
                                <img id="previewImage" src="#" alt="Preview" style="max-width: 200px; max-height: 150px; border-radius: 8px;">
                            </div>
                        </div>
                        
                        <div class="col-12 mb-4">
                            <label class="form-label fw-semibold">Content *</label>
                            <div id="editor"></div>
                            <textarea name="content" id="content" hidden required><?php echo isset($_POST['content']) ? htmlspecialchars($_POST['content']) : ''; ?></textarea>
                        </div>
                        
                        <div class="col-12">
                            <div class="d-flex justify-content-between">
                                <button type="submit" class="btn btn-submit text-white">
                                    <i class="fas fa-paper-plane me-2"></i>Submit for Review
                                </button>
                                <button type="button" class="btn btn-outline-secondary" id="saveDraft">
                                    <i class="fas fa-save me-2"></i>Save as Draft
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Tips Card -->
        <div class="card mt-4">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-lightbulb text-warning me-2"></i>Writing Tips</h5>
                <ul class="mb-0">
                    <li>Use clear and engaging titles to attract readers</li>
                    <li>Add relevant images to make your article more appealing</li>
                    <li>Proofread your content before submitting</li>
                    <li>Articles will be reviewed by admin before publishing</li>
                    <li>Minimum content length: 300 characters</li>
                </ul>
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
        
        // Set initial content if exists
        <?php if(isset($_POST['content']) && !empty($_POST['content'])): ?>
        quill.root.innerHTML = `<?php echo addslashes($_POST['content']); ?>`;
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
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Submitting...';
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
                timestamp: new Date().toISOString()
            };
            localStorage.setItem('article_draft', JSON.stringify(draft));
            
            alert('Draft saved locally! You can continue later.');
        });
        
        // Load draft if exists
        window.addEventListener('load', function() {
            const savedDraft = localStorage.getItem('article_draft');
            if (savedDraft) {
                if (confirm('You have a saved draft. Would you like to load it?')) {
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