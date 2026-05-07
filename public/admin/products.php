<?php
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
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$delete_id]);
        $_SESSION['flash_success'] = "Product deleted successfully.";
        header("Location: products.php");
        exit;
    } catch(PDOException $e) {
        $error_msg = "Error deleting product: " . $e->getMessage();
    }
}

// Handle Bulk Delete Request
if (isset($_POST['bulk_delete']) && !empty($_POST['product_ids'])) {
    $ids = $_POST['product_ids'];
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $_SESSION['flash_success'] = count($ids) . " products deleted successfully.";
        header("Location: products.php");
        exit;
    } catch(PDOException $e) {
        $error_msg = "Error performing bulk delete: " . $e->getMessage();
    }
}

// Fetch Products and Join with Categories
try {
    $stmt = $pdo->query("
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        ORDER BY p.created_at DESC
    ");
    $all_products = $stmt->fetchAll();
} catch(PDOException $e) {
    $all_products = [];
    $error_msg = "Could not fetch products. Have you created the 'products' table in the database?";
}
?>

<?php include_once __DIR__ . '/../../views/admin/layouts/header.php'; ?>

<div class="page-header-block">
    <h1 class="page-title">Products Management</h1>
    <a href="add-product.php" class="admin-btn btn-primary"><i class="fa-solid fa-plus"></i> Add New Product</a>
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

<div class="admin-panel">
    <div class="panel-header">
        <div class="panel-title">All Products</div>
        <div style="display: flex; gap: 10px; align-items: center;">
            <button type="submit" name="bulk_delete" form="bulk-action-form" class="admin-btn" style="background: var(--admin-accent); color: #fff; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600;">
                <i class="fa-solid fa-trash-can"></i> Delete Selected
            </button>
            <div class="header-search" style="width: 200px;">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" placeholder="Search...">
            </div>
        </div>
    </div>
    <form id="bulk-action-form" action="products.php" method="POST" onsubmit="return confirm('Are you sure you want to delete selected products?');">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width: 40px;"><input type="checkbox" id="select-all"></th>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Stock</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($all_products)): ?>
                <tr>
                    <td colspan="7" style="text-align:center; padding:30px; color:var(--admin-text-light);">No products found. Add your first product to see it here.</td>
                </tr>
                <?php else: ?>
                    <?php foreach($all_products as $p): ?>
                    <tr>
                        <td><input type="checkbox" name="product_ids[]" value="<?php echo $p['id']; ?>" class="product-checkbox"></td>
                        <td>
                            <?php 
                                $img = $p['image_url'] ?? '';
                                if (!empty($img) && strpos($img, 'http') !== 0) {
                                    if (strpos($img, '/public/') === 0) { 
                                        $img = substr($img, 8); 
                                    }
                                    // Prepend ../ since we are in the admin folder
                                    $img = '../' . ltrim($img, '/');
                                }
                            ?>
                            <?php if(!empty($img)): ?>
                                <img src="<?php echo htmlspecialchars($img); ?>" alt="Product" style="width:40px; height:40px; object-fit:cover; border-radius:4px; border:1px solid var(--admin-border);">
                            <?php else: ?>
                                <div style="width:40px; height:40px; background:var(--admin-bg); display:flex; align-items:center; justify-content:center; border-radius:4px; border:1px solid var(--admin-border);">
                                    <i class="fa-regular fa-image" style="color:#cbd5e1;"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($p['name']); ?></strong>
                            <div style="color:var(--admin-text-light); font-size:11px; margin-top:2px;">Slug: <?php echo htmlspecialchars($p['slug']); ?></div>
                        </td>

                        <td>
                            <strong style="color: <?php echo $p['qty'] < 10 ? 'var(--admin-accent)' : 'inherit'; ?>"><?php echo (int)$p['qty']; ?></strong>
                        </td>
                        <td><?php echo htmlspecialchars($p['category_name'] ? $p['category_name'] : 'Uncategorized'); ?></td>
                        <td>
                            <?php if($p['status'] == 1): ?>
                                <span class="badge badge-success">Active</span>
                            <?php else: ?>
                                <span class="badge" style="background:#e2e8f0; color:#64748b;">Draft</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-links">
                                <a href="edit-product.php?id=<?php echo $p['id']; ?>"><i class="fa-solid fa-pen-to-square"></i></a>
                                <a href="products.php?delete=<?php echo $p['id']; ?>" onclick="return confirm('Delete this product permanently?');" style="color:var(--admin-accent);"><i class="fa-solid fa-trash-can"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div style="padding: 15px; border-top: 1px solid var(--admin-border);">
        <button type="submit" name="bulk_delete" class="admin-btn" style="background: var(--admin-accent); color: #fff; border: none; padding: 8px 15px; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: 600;">
            <i class="fa-solid fa-trash-can" style="margin-right: 5px;"></i> Delete Selected
        </button>
    </div>
    </form>
</div>

<script>
    // Select All Checkboxes
    const selectAll = document.getElementById('select-all');
    const checkboxes = document.querySelectorAll('.product-checkbox');
    
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(cb => {
                cb.checked = this.checked;
            });
        });
    }
</script>

<?php include_once __DIR__ . '/../../views/admin/layouts/footer.php'; ?>
