<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

$success_msg = '';
$error_msg = '';

$category_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if (!$category_id) {
    header("Location: categories.php");
    exit;
}

// Handle Update Request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $slug = trim($_POST['slug']);
    $description = trim($_POST['description']);

    if (empty($name) || empty($slug)) {
        $error_msg = "Name and Slug are required.";
    } else {
        try {
            // Check if slug belongs to another category
            $check = $pdo->prepare("SELECT id FROM categories WHERE slug = ? AND id != ?");
            $check->execute([$slug, $category_id]);
            if ($check->rowCount() > 0) {
                $error_msg = "Another category with this slug already exists.";
            } else {
                $stmt = $pdo->prepare("UPDATE categories SET name = ?, slug = ?, description = ? WHERE id = ?");
                $stmt->execute([$name, $slug, $description, $category_id]);
                $success_msg = "Category updated successfully!";
            }
        } catch(PDOException $e) {
            $error_msg = "Database Error: " . $e->getMessage();
        }
    }
}

// Fetch current category data
try {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$category_id]);
    $category = $stmt->fetch();
    
    if (!$category) {
        die("Category not found.");
    }
} catch(PDOException $e) {
    die("Database Error.");
}
?>

<?php include_once __DIR__ . '/../../views/admin/layouts/header.php'; ?>

<div class="page-header-block">
    <div style="display:flex; align-items:center; gap:15px;">
        <a href="categories.php" class="btn-admin-action" style="background:var(--admin-border); color:var(--admin-text-main);"><i class="fa-solid fa-arrow-left"></i> Back</a>
        <h1 class="page-title">Edit Category</h1>
    </div>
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

<div class="admin-row" style="justify-content:center;">
    <div class="admin-col-8">
        <div class="admin-panel">
            <div class="panel-header">
                <div class="panel-title">Update Information for #<?php echo $category['id']; ?></div>
            </div>
            <div class="panel-body">
                <form action="edit-category.php?id=<?php echo $category['id']; ?>" method="POST">
                    <div class="admin-form-group">
                        <label>Name <span style="color:var(--admin-accent);">*</span></label>
                        <input type="text" id="cat-name" name="name" value="<?php echo htmlspecialchars($category['name']); ?>" required>
                    </div>

                    <div class="admin-form-group">
                        <label>Slug <span style="color:var(--admin-accent);">*</span></label>
                        <input type="text" id="cat-slug" name="slug" value="<?php echo htmlspecialchars($category['slug']); ?>" required>
                    </div>

                    <div class="admin-form-group">
                        <label>Description</label>
                        <textarea name="description" rows="5"><?php echo htmlspecialchars($category['description']); ?></textarea>
                    </div>

                    <button type="submit" class="admin-btn btn-primary" style="padding:12px 25px;">Save Changes</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../views/admin/layouts/footer.php'; ?>
