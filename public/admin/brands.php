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
        $stmt = $pdo->prepare("DELETE FROM brands WHERE id = ?");
        $stmt->execute([$delete_id]);
        $_SESSION['flash_success'] = "Brand deleted successfully.";
        header("Location: brands.php");
        exit;
    } catch(PDOException $e) {
        $error_msg = "Error deleting brand: " . $e->getMessage();
    }
}

// Handle Bulk Delete Request
if (isset($_POST['bulk_delete']) && !empty($_POST['brand_ids'])) {
    $ids = $_POST['brand_ids'];
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    try {
        $stmt = $pdo->prepare("DELETE FROM brands WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $_SESSION['flash_success'] = count($ids) . " brands deleted successfully.";
        header("Location: brands.php");
        exit;
    } catch(PDOException $e) {
        $error_msg = "Error performing bulk delete: " . $e->getMessage();
    }
}

// Handle Add/Edit Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $slug = trim($_POST['slug']);
    $update_id = isset($_POST['update_id']) ? (int) $_POST['update_id'] : 0;

    if (empty($name) || empty($slug)) {
        $error_msg = "Name and Slug are required.";
    } else {
        try {
            if ($update_id > 0) {
                // UPDATE LOGIC
                $check = $pdo->prepare("SELECT id FROM brands WHERE slug = ? AND id != ?");
                $check->execute([$slug, $update_id]);
                if ($check->rowCount() > 0) {
                    $error_msg = "Another brand with this slug already exists.";
                } else {
                    $stmt = $pdo->prepare("UPDATE brands SET name = ?, slug = ? WHERE id = ?");
                    $stmt->execute([$name, $slug, $update_id]);
                    $_SESSION['flash_success'] = "Brand updated successfully!";
                    header("Location: brands.php");
                    exit;
                }
            } else {
                // INSERT LOGIC
                $check = $pdo->prepare("SELECT id FROM brands WHERE slug = ?");
                $check->execute([$slug]);
                if ($check->rowCount() > 0) {
                    $error_msg = "A brand with this slug already exists.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO brands (name, slug) VALUES (?, ?)");
                    $stmt->execute([$name, $slug]);
                    $_SESSION['flash_success'] = "Brand added successfully!";
                    header("Location: brands.php");
                    exit;
                }
            }
        } catch(PDOException $e) {
            $error_msg = "Database Error: " . $e->getMessage();
        }
    }
}

// Fetch single record if editing
$edit_record = null;
if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM brands WHERE id = ?");
        $stmt->execute([$edit_id]);
        $edit_record = $stmt->fetch();
    } catch(PDOException $e) {
        $error_msg = "Could not fetch brand for editing.";
    }
}

// Fetch listing
try {
    $stmt = $pdo->query("SELECT * FROM brands ORDER BY name ASC");
    $all_records = $stmt->fetchAll();
} catch(PDOException $e) {
    $all_records = [];
}

?>
<?php include_once __DIR__ . '/../../views/admin/layouts/header.php'; ?>

<div class="page-header-block">
    <h1 class="page-title">Brands</h1>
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
    <div class="admin-col-4">
        <div class="admin-panel">
            <div class="panel-header">
                <div class="panel-title"><?php echo $edit_record ? 'Edit Brand' : 'Add New Brand'; ?></div>
                <?php if($edit_record): ?>
                    <a href="brands.php" style="font-size: 12px; color: var(--admin-accent); text-decoration: underline;">Cancel</a>
                <?php endif; ?>
            </div>
            <div class="panel-body">
                <form action="brands.php" method="POST">
                    <?php if($edit_record): ?>
                        <input type="hidden" name="update_id" value="<?php echo $edit_record['id']; ?>">
                    <?php endif; ?>

                    <div class="admin-form-group">
                        <label>Brand Name <span style="color:var(--admin-accent);">*</span></label>
                        <input type="text" id="cat-name" name="name" required value="<?php echo $edit_record ? htmlspecialchars($edit_record['name']) : ''; ?>">
                    </div>

                    <div class="admin-form-group">
                        <label>Slug <span style="color:var(--admin-accent);">*</span></label>
                        <input type="text" id="cat-slug" name="slug" required value="<?php echo $edit_record ? htmlspecialchars($edit_record['slug']) : ''; ?>">
                    </div>

                    <button type="submit" class="admin-btn btn-primary"><?php echo $edit_record ? 'Update Brand' : 'Add New Brand'; ?></button>
                </form>
            </div>
        </div>
    </div>

    <div class="admin-col-8">
        <div class="admin-panel">
            <div class="panel-header">
                <div class="panel-title">Brand List</div>
                <button type="submit" name="bulk_delete" form="bulk-action-form" class="admin-btn" style="background: var(--admin-accent); color: #fff; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600;">
                    <i class="fa-solid fa-trash-can"></i> Delete Selected
                </button>
            </div>
            <form id="bulk-action-form" action="brands.php" method="POST" onsubmit="return confirm('Are you sure you want to delete selected brands?');">
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th style="width: 40px;"><input type="checkbox" id="select-all"></th>
                            <th>ID</th>
                            <th>Brand Name</th>
                            <th>Slug</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($all_records)): ?>
                        <tr><td colspan="5" style="text-align:center; padding:30px;">No brands found</td></tr>
                        <?php else: ?>
                            <?php foreach($all_records as $rec): ?>
                            <tr>
                                <td><input type="checkbox" name="brand_ids[]" value="<?php echo $rec['id']; ?>" class="brand-checkbox"></td>
                                <td>#<?php echo $rec['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($rec['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($rec['slug']); ?></td>
                                <td>
                                    <a href="brands.php?edit=<?php echo $rec['id']; ?>">Edit</a> | 
                                    <a href="brands.php?delete=<?php echo $rec['id']; ?>" onclick="return confirm('Delete permanently?');" style="color:var(--admin-accent);">Delete</a>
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
    const checkboxes = document.querySelectorAll('.brand-checkbox');
    
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(cb => {
                cb.checked = this.checked;
            });
        });
    }

    // JS for Auto-slug
    const nameInput = document.getElementById('cat-name');
    const slugInput = document.getElementById('cat-slug');
    if(nameInput && slugInput) {
        nameInput.addEventListener('input', function() {
            slugInput.value = this.value.toLowerCase().trim().replace(/[^a-z0-9 -]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-');
        });
    }
</script>

<?php include_once __DIR__ . '/../../views/admin/layouts/footer.php'; ?>
