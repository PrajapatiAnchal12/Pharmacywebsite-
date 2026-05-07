<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

$error_msg = '';
$success_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $slug = trim($_POST['slug']);
    $category = trim($_POST['category']);
    $author = trim($_POST['author']);
    $excerpt = trim($_POST['excerpt']);
    $content = trim($_POST['content']);
    $status = isset($_POST['status']) ? (int)$_POST['status'] : 1;

    // File Upload for Blog Image
    $image_url_destination = '';
    if (isset($_FILES['blog_image']) && $_FILES['blog_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../assets/uploads/blogs/';
        if (!is_dir($upload_dir)) { mkdir($upload_dir, 0755, true); }
        
        $file_name = time() . '_' . preg_replace('/[^a-zA-Z0-9.-]/', '_', basename($_FILES['blog_image']['name']));
        $target_file = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['blog_image']['tmp_name'], $target_file)) {
            $image_url_destination = 'assets/uploads/blogs/' . $file_name;
        } else {
            $error_msg = "Failed to move uploaded image file.";
        }
    }

    if (empty($title) || empty($slug)) {
        $error_msg = "Title and Slug are required.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO blogs (title, slug, category, author, excerpt, content, image_url, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $slug, $category, $author, $excerpt, $content, $image_url_destination, $status]);
            
            $_SESSION['flash_success'] = "Professional Blog Post created successfully!";
            header("Location: blogs.php");
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error_msg = "Bummer! A blog with this slug already exists.";
            } else {
                $error_msg = "Database error: " . $e->getMessage();
            }
        }
    }
}
?>

<?php include_once __DIR__ . '/../../views/admin/layouts/header.php'; ?>

<!-- Summernote Lite CSS -->
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
<style>
    .note-editor.note-frame { border: 1px solid var(--admin-border); border-radius: 8px; overflow: hidden; }
    .note-toolbar { background: #f8fafc; border-bottom: 1px solid var(--admin-border); }
</style>

<div class="page-header-block">
    <div style="display:flex; align-items:center; gap:15px;">
        <a href="blogs.php" class="btn-admin-action" style="background:#fff; color:var(--admin-text-main); border:1px solid var(--admin-border);"><i class="fa-solid fa-arrow-left"></i> Back</a>
        <div>
            <h1 class="page-title">Add Professional Blog</h1>
        </div>
    </div>
</div>

<div class="admin-form-container">
    <form action="" method="POST" enctype="multipart/form-data">
        
        <?php if($error_msg): ?>
            <div style="background: rgba(227, 30, 36, 0.1); color: var(--admin-accent); padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: 600;">
                <i class="fa-solid fa-circle-exclamation" style="margin-right: 8px;"></i> <?php echo htmlspecialchars($error_msg); ?>
            </div>
        <?php endif; ?>

        <div class="admin-row">
            <!-- Left Side: Main Content -->
            <div class="admin-col-8">
                <div class="admin-panel" style="margin-bottom:25px;">
                    <div class="panel-header" style="border-left: 4px solid var(--admin-primary);">
                        <div class="panel-title"><i class="fa-solid fa-pen-to-square" style="color:var(--admin-primary); margin-right:8px;"></i> Article Content</div>
                    </div>
                    <div class="panel-body">
                        <div class="admin-form-group">
                            <label for="title">Article Title <span style="color:var(--admin-primary);">*</span></label>
                            <input type="text" name="title" id="title" placeholder="e.g., The Future of Digital Health" required>
                        </div>

                        <div class="admin-form-group">
                            <label for="slug">URL Slug <span style="color:var(--admin-primary);">*</span></label>
                            <div style="display:flex; align-items:center; background:#f8fafc; border:1px solid var(--admin-border); border-radius:8px; overflow:hidden;">
                                <span style="padding:0 15px; color:#64748b; font-size:13px; font-weight:600; background:#f1f5f9; height:100%; display:flex; align-items:center; border-right:1px solid var(--admin-border);">/blog/</span>
                                <input type="text" name="slug" id="slug" style="border:none; border-radius:0; box-shadow:none;" placeholder="future-of-digital-health" required>
                            </div>
                        </div>

                        <div class="admin-form-group">
                            <label for="excerpt">Short Excerpt (Brief Summary)</label>
                            <textarea name="excerpt" id="excerpt" rows="2" placeholder="Brief summary for search results..."></textarea>
                        </div>

                        <div class="admin-form-group">
                            <label for="content">Main Article Content</label>
                            <textarea name="content" id="content" placeholder="Write your full article here..."></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Side: Meta Data -->
            <div class="admin-col-4">
                <div class="admin-panel" style="margin-bottom:25px;">
                    <div class="panel-header" style="border-left: 4px solid var(--admin-primary);">
                        <div class="panel-title"><i class="fa-solid fa-gear" style="color:var(--admin-primary); margin-right:8px;"></i> Settings</div>
                    </div>
                    <div class="panel-body">
                        <div class="admin-form-group">
                            <label for="status">Post Status</label>
                            <select name="status" id="status">
                                <option value="1">Active / Published</option>
                                <option value="0">Draft / Hidden</option>
                            </select>
                        </div>

                        <div class="admin-form-group">
                            <label for="category" style="display:flex; justify-content:space-between; align-items:center;">
                                Category
                                <button type="button" id="add-cat-btn" style="background:var(--admin-primary); color:#fff; border:none; border-radius:4px; width:22px; height:22px; font-size:12px; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:0.3s;" title="Add New Category">
                                    <i class="fa-solid fa-plus"></i>
                                </button>
                            </label>
                            <select name="category" id="category">
                                <?php
                                try {
                                    $cat_query = $pdo->query("SELECT name FROM blog_categories ORDER BY name ASC");
                                    while($cat_row = $cat_query->fetch()) {
                                        echo '<option value="'.htmlspecialchars($cat_row['name']).'">'.htmlspecialchars($cat_row['name']).'</option>';
                                    }
                                } catch (PDOException $e) {}
                                ?>
                            </select>
                        </div>

                        <div class="admin-form-group">
                            <label for="author">Author Name</label>
                            <input type="text" name="author" id="author" value="Super Admin">
                        </div>
                    </div>
                </div>

                <div class="admin-panel" style="margin-bottom:25px;">
                    <div class="panel-header" style="border-left: 4px solid var(--admin-primary);">
                        <div class="panel-title"><i class="fa-solid fa-image" style="color:var(--admin-primary); margin-right:8px;"></i> Banner Image</div>
                    </div>
                    <div class="panel-body">
                        <div class="image-upload-wrapper" onclick="document.getElementById('blog_image').click();" style="border:2px dashed var(--admin-border); border-radius:12px; padding:30px; text-align:center; cursor:pointer; transition:0.3s; background:#fcfcfc;">
                            <input type="file" name="blog_image" id="blog_image" style="display:none;" accept="image/*">
                            <div id="upload-placeholder">
                                <i class="fa-solid fa-cloud-arrow-up" style="font-size:32px; color:var(--admin-text-light); margin-bottom:10px;"></i>
                                <p style="font-size:13px; font-weight:600; color:var(--admin-text-main);">Tap to upload banner</p>
                                <span style="font-size:11px; color:var(--admin-text-light);">Optimal size: 1200x600px</span>
                            </div>
                            <img id="image-preview" src="#" alt="Preview" style="display:none; width:100%; border-radius:8px; box-shadow:var(--admin-shadow);">
                        </div>
                    </div>
                </div>

                <div style="margin-top:10px;">
                    <button type="submit" class="admin-btn btn-primary" style="width:100%; padding:15px; font-size:15px; letter-spacing:0.5px;">
                        <i class="fa-solid fa-paper-plane"></i> Publish Blog Post
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Category Modal Style -->
<style>
.cat-modal-overlay {
    position: fixed; top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(0,0,0,0.5); display: none; align-items: center; justify-content: center; z-index: 1000;
}
.cat-modal {
    background: #fff; padding: 25px; border-radius: 12px; width: 400px; box-shadow: 0 10px 25px rgba(0,0,0,0.2);
}
.cat-modal h3 { margin-bottom: 15px; font-size: 18px; color: #1e293b; }
.cat-modal input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; margin-bottom: 20px; }
.cat-modal-actions { display: flex; gap: 10px; justify-content: flex-end; }
</style>

<div class="cat-modal-overlay" id="catModal">
    <div class="cat-modal">
        <h3>Add New Category</h3>
        <input type="text" id="new-cat-name" placeholder="Enter category name...">
        <div class="cat-modal-actions">
            <button type="button" class="admin-btn" style="background:#f1f5f9; color:#1e293b;" onclick="closeCatModal()">Cancel</button>
            <button type="button" class="admin-btn btn-primary" id="save-cat-btn">Save Category</button>
        </div>
    </div>
</div>

<!-- JQuery & Summernote Lite JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>

<script>
$(document).ready(function() {
    // Summernote
    $('#content').summernote({
        placeholder: 'Write your full article here...',
        tabsize: 2, height: 400,
        toolbar: [
          ['style', ['style']], ['font', ['bold', 'underline', 'clear']], ['color', ['color']],
          ['para', ['ul', 'ol', 'paragraph']], ['table', ['table']], ['insert', ['link', 'picture', 'video']],
          ['view', ['fullscreen', 'codeview', 'help']]
        ]
    });

    // Category Modal
    $('#add-cat-btn').on('click', function() {
        $('#catModal').css('display', 'flex');
        $('#new-cat-name').focus();
    });

    $('#save-cat-btn').on('click', function() {
        const name = $('#new-cat-name').val().trim();
        if(!name) return alert('Please enter a category name');

        $.ajax({
            url: 'ajax/add-category.php',
            method: 'POST',
            data: { name: name },
            success: function(response) {
                if(response.success) {
                    $('#category').append(`<option value="${name}" selected>${name}</option>`);
                    closeCatModal();
                } else {
                    alert(response.message);
                }
            }
        });
    });
});

function closeCatModal() {
    $('#catModal').hide();
    $('#new-cat-name').val('');
}
</script>

<script>
// Auto-generate slug from title
document.getElementById('title').addEventListener('input', function() {
    let title = this.value;
    let slug = title.toLowerCase()
        .replace(/[^a-z0-9\s-]/g, '')
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-');
    document.getElementById('slug').value = slug;
});

// Image preview
document.getElementById('blog_image').addEventListener('change', function() {
    const file = this.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('image-preview').src = e.target.result;
            document.getElementById('image-preview').style.display = 'block';
            document.querySelector('.upload-placeholder').style.display = 'none';
        }
        reader.readAsDataURL(file);
    }
});

document.getElementById('image-upload-zone').addEventListener('click', function() {
    document.getElementById('blog_image').click();
});
</script>

<?php include_once __DIR__ . '/../../views/admin/layouts/footer.php'; ?>
