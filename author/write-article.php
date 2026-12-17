<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Check if author is logged in and active/approved
$authorRow = require_author_auth($conn, 'login.php');
$author_id = (int)$authorRow['id'];

// Get categories from database
$categories = $conn->query("SELECT * FROM categories ORDER BY name");

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = "Invalid security token. Please refresh the page and try again.";
    } else {
        $title = trim((string)($_POST['title'] ?? ''));
        $content = trim((string)($_POST['content'] ?? ''));
        $category = trim((string)($_POST['category'] ?? ''));
        $status = (($_POST['submit_action'] ?? '') === 'draft') ? 'draft' : 'pending';

        if ($title === '' || $content === '' || $category === '') {
            $error = "Please fill all required fields!";
        } else {
            // Handle image upload securely
            $image_name = '';
            if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $upload = handle_image_upload($_FILES['image'], __DIR__ . '/../uploads/news', 'article_', 5 * 1024 * 1024);
                if ($upload['success']) {
                    $image_name = 'uploads/news/' . $upload['filename'];
                } else {
                    $error = $upload['error'];
                }
            }

            if (!$error) {
                // Check if category exists in database; insert if new
                $cat_check = $conn->prepare("SELECT id FROM categories WHERE name = ? LIMIT 1");
                $cat_check->bind_param("s", $category);
                $cat_check->execute();
                $cat_check->store_result();

                if ($cat_check->num_rows === 0) {
                    $insert_cat = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
                    $insert_cat->bind_param("s", $category);
                    $insert_cat->execute();
                }

                // Insert article
                $stmt = $conn->prepare("
                    INSERT INTO news (title, content, category, image, author_id, status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->bind_param("ssssis", $title, $content, $category, $image_name, $author_id, $status);

                if ($stmt->execute()) {
                    sync_author_article_count($conn, $author_id);
                    $success = $status === 'draft'
                        ? "Article saved as draft!"
                        : "Article submitted successfully! It will be reviewed by admin.";
                    $_POST = [];
                } else {
                    $error = "Failed to save article. Please try again.";
                }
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
    <title>Write Article - Author Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Include Quill Editor -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <style>
        :root {
            --dark-green: #134E5E;
            --light-green: #71B280;
            --mint-green: #9CCB86;
            --light-bg: #F0F7F1;
        }
        body {
            background-color: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .main-content {
            margin-left: 280px;
            padding: 2rem;
            min-height: 100vh;
        }
        .header {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(19, 78, 94, 0.08);
            margin-bottom: 2rem;
            border-left: 5px solid var(--light-green);
        }
        .header h1 {
            color: var(--dark-green);
        }
        .card {
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(19, 78, 94, 0.08);
            border: none;
        }
        .form-control, .form-select {
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.75rem 1rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--light-green);
            box-shadow: 0 0 0 3px rgba(113, 178, 128, 0.25);
        }
        .btn-submit {
            background: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
            border: none;
            padding: 0.75rem 2rem;
            font-weight: 600;
        }
        .btn-submit:hover {
            background: linear-gradient(135deg, #0a2f3a 0%, #134E5E 100%);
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
        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
        }
    </style>
</head>
<body>

  <!-- Include Sidebar -->
    <?php include __DIR__ . '/../includes/author-sidebar.php'; ?>  

    <!-- Main Content -->
    <div class="main-content">
        <div class="nh-page-hero">
            <div>
                <span class="nh-hero-pill"><i class="fas fa-feather-pointed"></i> Story Composer</span>
                <h1>Write New Article</h1>
                <p>Draft and submit your story for editorial review in the NewsHub newsroom.</p>
            </div>
            <div class="nh-hero-actions">
                <a href="my-articles.php" class="nh-hero-btn"><i class="fas fa-newspaper"></i> My Articles</a>
                <a href="dashboard.php" class="nh-hero-btn nh-hero-btn-solid"><i class="fas fa-home"></i> Dashboard</a>
            </div>
        </div>
        
        <?php if($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo e($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo e($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data" id="articleForm">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="submit_action" id="submitAction" value="pending">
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
        <?php if(!empty($_POST['content'])): ?>
        quill.root.innerHTML = <?php echo json_encode((string)$_POST['content']); ?>;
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
            const cleanNewCategory = newCategory.trim();
            if (category === '' && cleanNewCategory !== '') {
                const newOption = document.createElement('option');
                newOption.value = cleanNewCategory;
                newOption.text = cleanNewCategory;
                newOption.selected = true;
                document.getElementById('categorySelect').add(newOption);
            } else if (category === '' && cleanNewCategory === '') {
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
            const catSelect = document.getElementById('categorySelect');
            if (e.target.value.trim() !== '') {
                catSelect.value = '';
                catSelect.required = false;
            } else {
                catSelect.required = true;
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