<?php
// Categories Management
session_start();
require_once __DIR__ . '/../../config/database.php';

$success_msg = '';
$error_msg = '';

if (isset($_SESSION['flash_success'])) {
    $success_msg = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

// Handle Delete Request
if (isset($_GET['delete'])) {
    $delete_id = (int) $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$delete_id]);
        $_SESSION['flash_success'] = "Category deleted successfully.";
        header("Location: categories.php");
        exit;
    } catch(PDOException $e) {
        $error_msg = "Error deleting category: " . $e->getMessage();
    }
}

// Handle Bulk Delete Request
if (isset($_POST['bulk_delete']) && !empty($_POST['category_ids'])) {
    $ids = $_POST['category_ids'];
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    try {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $_SESSION['flash_success'] = count($ids) . " categories deleted successfully.";
        header("Location: categories.php");
        exit;
    } catch(PDOException $e) {
        $error_msg = "Error performing bulk delete: " . $e->getMessage();
    }
}

// Handle Add/Edit Category Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $slug = trim($_POST['slug']);
    $description = trim($_POST['description']);
    $update_id = isset($_POST['update_id']) ? (int) $_POST['update_id'] : 0;

    if (empty($name) || empty($slug)) {
        $error_msg = "Name and Slug are required.";
    } else {
        // Handle File Upload
        $image_url_destination = '';
        if (isset($_FILES['category_image']) && $_FILES['category_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../assets/uploads/categories/';
            if (!is_dir($upload_dir)) { mkdir($upload_dir, 0755, true); }
            
            $file_ext = pathinfo($_FILES['category_image']['name'], PATHINFO_EXTENSION);
            $file_name = time() . '_' . $slug . '.' . $file_ext;
            $target_file = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['category_image']['tmp_name'], $target_file)) {
                $image_url_destination = 'assets/uploads/categories/' . $file_name;
            } else {
                $error_msg = "Failed to move uploaded image file.";
            }
        }

        try {
            if ($update_id > 0) {
                // UPDATE LOGIC
                $check = $pdo->prepare("SELECT id FROM categories WHERE slug = ? AND id != ?");
                $check->execute([$slug, $update_id]);
                if ($check->rowCount() > 0) {
                    $error_msg = "Another category with this slug already exists.";
                } else {
                    if (!empty($image_url_destination)) {
                        $stmt = $pdo->prepare("UPDATE categories SET name = ?, slug = ?, description = ?, image_url = ? WHERE id = ?");
                        $stmt->execute([$name, $slug, $description, $image_url_destination, $update_id]);
                    } else {
                        $stmt = $pdo->prepare("UPDATE categories SET name = ?, slug = ?, description = ? WHERE id = ?");
                        $stmt->execute([$name, $slug, $description, $update_id]);
                    }
                    $_SESSION['flash_success'] = "Category updated successfully!";
                    header("Location: categories.php");
                    exit;
                }
            } else {
                // INSERT LOGIC
                $check = $pdo->prepare("SELECT id FROM categories WHERE slug = ?");
                $check->execute([$slug]);
                if ($check->rowCount() > 0) {
                    $error_msg = "A category with this slug already exists.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO categories (name, slug, description, image_url) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$name, $slug, $description, $image_url_destination]);
                    $_SESSION['flash_success'] = "Category added successfully!";
                    header("Location: categories.php");
                    exit;
                }
            }
        } catch(PDOException $e) {
            $error_msg = "Database Error: " . $e->getMessage();
        }
    }
}

// Fetch single category if editing
$edit_category = null;
if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([$edit_id]);
        $edit_category = $stmt->fetch();
    } catch(PDOException $e) {
        $error_msg = "Could not fetch category for editing.";
    }
}

// Fetch Categories for Table
try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY created_at DESC");
    $all_categories = $stmt->fetchAll();
} catch(PDOException $e) {
    $all_categories = [];
    $error_msg = "Could not fetch categories. Is the database created?";
}

?>
<?php include_once __DIR__ . '/../../views/admin/layouts/header.php'; ?>

<div class="page-header-block">
    <h1 class="page-title">Categories</h1>
</div>

<?php if($success_msg): ?>
<div style="background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: 600;">
    <i class="fa-solid fa-circle-check" style="margin-right: 8px;"></i> <?php echo htmlspecialchars($success_msg); ?>
</div>
<?php endif; ?>

<?php if($error_msg): ?>
<div style="background: rgba(227, 30, 36, 0.1); color: var(--admin-accent); padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: 600;">
    <i class="fa-solid fa-circle-exclamation" style="margin-right: 8px;"></i> <?php echo htmlspecialchars($error_msg); ?>
</div>
<?php endif; ?>

<div class="admin-row">
    <!-- Add/Edit Category Form -->
    <div class="admin-col-4">
        <div class="admin-panel">
            <div class="panel-header">
                <div class="panel-title"><?php echo $edit_category ? 'Edit Category' : 'Add New Category'; ?></div>
                <?php if($edit_category): ?>
                    <a href="categories.php" style="font-size: 12px; color: var(--admin-accent); text-decoration: underline;">Cancel</a>
                <?php endif; ?>
            </div>
            <div class="panel-body">
                <form action="categories.php" method="POST" enctype="multipart/form-data">
                    
                    <?php if($edit_category): ?>
                        <input type="hidden" name="update_id" value="<?php echo $edit_category['id']; ?>">
                    <?php endif; ?>

                    <div class="admin-form-group">
                        <label>Category Image</label>
                        <div style="display: flex; gap: 15px; align-items: center; margin-bottom: 10px;">
                            <div id="image_preview" style="width: 120px; height: 120px; border: 1px solid var(--admin-border); border-radius: 6px; display: flex; align-items: center; justify-content: center; background: #f8fafc; overflow: hidden;">
                                <?php if($edit_category && !empty($edit_category['image_url'])): ?>
                                    <img src="../<?php echo htmlspecialchars($edit_category['image_url']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                <?php else: ?>
                                    <i class="fa-solid fa-image" style="color: #cbd5e1; font-size: 24px;"></i>
                                <?php endif; ?>
                            </div>
                            <div style="flex: 1;">
                                <input type="file" name="category_image" id="category_image" accept="image/*" style="font-size: 13px;">
                                <small style="color: var(--admin-text-light); font-size: 11px; margin-top: 5px; display: block;">Recommended size: 300x300px</small>
                            </div>
                        </div>
                    </div>

                    <div class="admin-form-group">
                        <label>Name <span style="color:var(--admin-accent);">*</span></label>
                        <input type="text" id="cat-name" name="name" required placeholder="e.g. Health & Wellness" value="<?php echo $edit_category ? htmlspecialchars($edit_category['name']) : ''; ?>">
                        <small style="color: var(--admin-text-light); font-size: 11px; margin-top: 5px; display: block;">The name is how it appears on your site.</small>
                    </div>

                    <div class="admin-form-group">
                        <label>Slug <span style="color:var(--admin-accent);">*</span></label>
                        <input type="text" id="cat-slug" name="slug" required placeholder="e.g. health-wellness" value="<?php echo $edit_category ? htmlspecialchars($edit_category['slug']) : ''; ?>">
                        <small style="color: var(--admin-text-light); font-size: 11px; margin-top: 5px; display: block;">The "slug" is the URL-friendly version of the name.</small>
                    </div>

                    <div class="admin-form-group">
                        <label>Description</label>
                        <textarea name="description" rows="4"><?php echo $edit_category ? htmlspecialchars($edit_category['description']) : ''; ?></textarea>
                    </div>

                    <button type="submit" class="admin-btn btn-primary"><?php echo $edit_category ? 'Update Category' : 'Add New Category'; ?></button>
                </form>
            </div>
        </div>
    </div>

    <!-- Categories List Table -->
    <div class="admin-col-8">
        <div class="admin-panel">
            <div class="panel-header">
                <div class="panel-title">Category List</div>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <button type="submit" name="bulk_delete" form="bulk-action-form" class="admin-btn" style="background: var(--admin-accent); color: #fff; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600;">
                        <i class="fa-solid fa-trash-can"></i> Delete Selected
                    </button>
                    <div class="header-search" style="width: 180px;">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" placeholder="Search...">
                    </div>
                </div>
            </div>
            <form id="bulk-action-form" action="categories.php" method="POST" onsubmit="return confirm('Are you sure you want to delete selected categories?');">
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th style="width: 40px;"><input type="checkbox" id="select-all"></th>
                            <th style="width: 50px;">ID</th>
                            <th style="width: 80px;">Image</th>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Slug</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($all_categories)): ?>
                        <tr>
                            <td colspan="7" style="text-align:center; padding:30px; color:var(--admin-text-light);">No categories found. Start by adding one!</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach($all_categories as $cat): ?>
                            <tr>
                                <td><input type="checkbox" name="category_ids[]" value="<?php echo $cat['id']; ?>" class="category-checkbox"></td>
                                <td>#<?php echo $cat['id']; ?></td>
                                <td>
                                    <?php if(!empty($cat['image_url'])): ?>
                                        <img src="../<?php echo htmlspecialchars($cat['image_url']); ?>" style="width: 60px; height: 60px; border-radius: 4px; object-fit: cover; border: 1px solid var(--admin-border);">
                                    <?php else: ?>
                                        <div style="width: 60px; height: 60px; border-radius: 4px; background: #f8fafc; display: flex; align-items: center; justify-content: center; border: 1px solid var(--admin-border);">
                                            <i class="fa-solid fa-image" style="color: #cbd5e1; font-size: 14px;"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($cat['name']); ?></strong>
                                    <div class="action-links" style="margin-top:5px; font-size: 12px;">
                                        <a href="categories.php?edit=<?php echo $cat['id']; ?>">Edit</a> | 
                                        <a href="categories.php?delete=<?php echo $cat['id']; ?>" onclick="return confirm('Are you sure you want to delete this category?');" style="color:var(--admin-accent);">Delete</a>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($cat['description']); ?></td>
                                <td><?php echo htmlspecialchars($cat['slug']); ?></td>
                                <td><span class="badge badge-success">0 items</span></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div style="padding: 15px; border-top: 1px solid var(--admin-border); display: flex; align-items: center; gap: 15px;">
                <button type="submit" name="bulk_delete" class="admin-btn" style="background: var(--admin-accent); color: #fff; border: none; padding: 8px 15px; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: 600;">
                    <i class="fa-solid fa-trash-can" style="margin-right: 5px;"></i> Delete Selected
                </button>
            </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Select All Checkboxes
    const selectAll = document.getElementById('select-all');
    const checkboxes = document.querySelectorAll('.category-checkbox');
    
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(cb => {
                cb.checked = this.checked;
            });
        });
    }

    // JS for Category Auto-slug
    document.getElementById('cat-name').addEventListener('input', function() {
        document.getElementById('cat-slug').value = this.value.toLowerCase().trim().replace(/[^a-z0-9 -]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-');
    });

    // Image Preview
    document.getElementById('category_image').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('image_preview').innerHTML = `<img src="${e.target.result}" style="width: 100%; height: 100%; object-fit: cover;">`;
            }
            reader.readAsDataURL(file);
        }
    });
</script>

<?php include_once __DIR__ . '/../../views/admin/layouts/footer.php'; ?>
