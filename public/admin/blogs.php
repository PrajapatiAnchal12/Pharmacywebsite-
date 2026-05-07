<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

// Handle Deletion
if (isset($_GET['delete_id'])) {
    $id = (int)$_GET['delete_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM blogs WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['flash_success'] = "Blog post deleted successfully.";
        header("Location: blogs.php");
        exit;
    } catch (PDOException $e) {
        $error_msg = "Error deleting post: " . $e->getMessage();
    }
}

// Handle Bulk Deletion
if (isset($_POST['bulk_delete']) && !empty($_POST['blog_ids'])) {
    $ids = $_POST['blog_ids'];
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    try {
        $stmt = $pdo->prepare("DELETE FROM blogs WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $_SESSION['flash_success'] = count($ids) . " posts deleted successfully.";
        header("Location: blogs.php");
        exit;
    } catch (PDOException $e) {
        $error_msg = "Error performing bulk delete.";
    }
}

// Fetch all blogs
try {
    $stmt = $pdo->query("SELECT * FROM blogs ORDER BY created_at DESC");
    $blogsList = $stmt->fetchAll();
} catch (PDOException $e) {
    $blogsList = [];
    $error_msg = "Database error: " . $e->getMessage();
}

include_once __DIR__ . '/../../views/admin/layouts/header.php';
?>

<div class="page-header-block">
    <div class="header-content">
        <h1 class="page-title">Blog Management</h1>
        <p class="page-subtitle">Manage all your articles and content updates here.</p>
    </div>
    <div class="header-actions">
        <a href="add-blog.php" class="btn-admin-primary">
            <i class="fa-solid fa-plus"></i> Add New Blog
        </a>
    </div>
</div>

<div class="admin-table-container">
    <?php if(isset($_SESSION['flash_success'])): ?>
        <div style="background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: 600;">
            <i class="fa-solid fa-circle-check" style="margin-right: 8px;"></i> <?php echo $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?>
        </div>
    <?php endif; ?>

    <div class="admin-panel">
        <div class="panel-header" style="border-left: 4px solid var(--admin-primary); display: flex; justify-content: space-between; align-items: center;">
            <div class="panel-title"><i class="fa-solid fa-list-ul" style="color:var(--admin-primary); margin-right:8px;"></i> Published Articles</div>
            <button type="submit" name="bulk_delete" form="bulk-action-form" class="admin-btn" style="background: var(--admin-accent); color: #fff; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600;">
                <i class="fa-solid fa-trash-can"></i> Delete Selected
            </button>
        </div>
        <form id="bulk-action-form" action="blogs.php" method="POST" onsubmit="return confirm('Are you sure you want to delete selected posts?');">
        <div class="panel-body" style="padding:0;">
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th width="40"><input type="checkbox" id="select-all"></th>
                            <th width="80">ID</th>
                            <th width="100">Banner</th>
                            <th>Title & Category</th>
                            <th>Author</th>
                            <th>Status Cat</th>
                            <th>Date</th>
                            <th width="100" class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($blogsList)): ?>
                        <tr>
                            <td colspan="8" class="text-center" style="padding:40px; color:var(--admin-text-light);">
                                No blog posts found.
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach($blogsList as $blog): ?>
                            <tr>
                                <td><input type="checkbox" name="blog_ids[]" value="<?php echo $blog['id']; ?>" class="blog-checkbox"></td>
                                <td style="color:var(--admin-text-light); font-weight:600;">#<?php echo $blog['id']; ?></td>
                                <td>
                                    <img src="../<?php echo !empty($blog['image_url']) ? $blog['image_url'] : 'assets/images/placeholder-blog.jpg'; ?>" 
                                         alt="Thumb" 
                                         style="width:60px; height:40px; object-fit:cover; border-radius:4px; border:1px solid var(--admin-border);">
                                </td>
                                <td>
                                    <div style="font-weight:600; color:var(--admin-text-main); margin-bottom:2px;"><?php echo htmlspecialchars($blog['title']); ?></div>
                                    <div style="font-size:12px; color:var(--admin-text-light);"><?php echo htmlspecialchars($blog['category']); ?></div>
                                </td>
                                <td>
                                    <div style="font-size:13px; font-weight:500;"><?php echo htmlspecialchars($blog['author']); ?></div>
                                </td>
                                <td>
                                    <?php if($blog['status'] == 1): ?>
                                        <span class="badge badge-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge" style="background:rgba(100, 116, 139, 0.1); color:#64748b;">Draft</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="font-size:13px; font-weight:500;"><?php echo date('M d, Y', strtotime($blog['created_at'])); ?></div>
                                </td>
                                <td class="text-right">
                                    <div class="action-links">
                                        <a href="edit-blog.php?id=<?php echo $blog['id']; ?>" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                                        <a href="?delete_id=<?php echo $blog['id']; ?>" 
                                           onclick="return confirm('MNC Security Delete: Are you sure?')" 
                                           style="color:#ef4444;" 
                                           title="Delete"><i class="fa-solid fa-trash-can"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="bulk-action-bar">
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
    const checkboxes = document.querySelectorAll('.blog-checkbox');
    
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(cb => {
                cb.checked = this.checked;
            });
        });
    }
</script>

<?php include_once __DIR__ . '/../../views/admin/layouts/footer.php'; ?>
