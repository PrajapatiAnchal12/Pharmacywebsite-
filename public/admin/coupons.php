<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
use App\Core\Security;

// Security Check (Basic session check)
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

$success_msg = '';
$error_msg = '';

// Handle Create Coupon
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_coupon'])) {
    Security::validateCSRFToken($_POST['csrf_token'] ?? '');

    $code = strtoupper(trim($_POST['code']));
    $type = $_POST['discount_type'];
    $value = (float) $_POST['discount_value'];
    $min_amt = (float) $_POST['min_order_amount'];
    $expiry = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;

    try {
        $stmt = $pdo->prepare("INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, expiry_date) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$code, $type, $value, $min_amt, $expiry]);
        $success_msg = "Coupon '$code' created successfully!";
    } catch (PDOException $e) {
        $error_msg = "Error creating coupon: " . $e->getMessage();
    }
}

// Handle Delete Coupon
if (isset($_GET['delete'])) {
    $delete_id = (int) $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM coupons WHERE id = ?");
        $stmt->execute([$delete_id]);
        $success_msg = "Coupon deleted successfully.";
    } catch (PDOException $e) {
        $error_msg = "Error deleting coupon.";
    }
}

// Handle Bulk Delete Request
if (isset($_POST['bulk_delete']) && !empty($_POST['coupon_ids'])) {
    $ids = $_POST['coupon_ids'];
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    try {
        $stmt = $pdo->prepare("DELETE FROM coupons WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $success_msg = count($ids) . " coupons deleted successfully.";
    } catch(PDOException $e) {
        $error_msg = "Error performing bulk delete.";
    }
}

// Fetch all coupons
try {
    $stmt = $pdo->query("SELECT * FROM coupons ORDER BY created_at DESC");
    $all_coupons = $stmt->fetchAll();
} catch (PDOException $e) {
    $all_coupons = [];
}
?>

<?php include_once __DIR__ . '/../../views/admin/layouts/header.php'; ?>

<div class="page-header-block">
    <h1 class="page-title">Coupons & Discounts</h1>
</div>

<?php if($success_msg): ?>
<div style="background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: 600;">
    <i class="fa-solid fa-circle-check" style="margin-right: 8px;"></i> <?php echo htmlspecialchars($success_msg); ?>
</div>
<?php endif; ?>

<?php if($error_msg): ?>
<div style="background: rgba(227, 30, 36, 0.1); color: #e31e24; padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: 600;">
    <i class="fa-solid fa-circle-exclamation" style="margin-right: 8px;"></i> <?php echo htmlspecialchars($error_msg); ?>
</div>
<?php endif; ?>

<div class="admin-grid-2" style="display: grid; grid-template-columns: 1fr 2fr; gap: 25px;">
    
    <!-- Add Coupon Form -->
    <div class="admin-panel">
        <div class="panel-header">
            <div class="panel-title">Add New Coupon</div>
        </div>
        <div class="panel-body" style="padding: 20px;">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                
                <div class="admin-form-group" style="margin-bottom: 15px;">
                    <label style="display:block; margin-bottom: 5px; font-weight:600;">Coupon Code</label>
                    <input type="text" name="code" required placeholder="e.g. SAVE20" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;">
                </div>

                <div class="admin-form-group" style="margin-bottom: 15px;">
                    <label style="display:block; margin-bottom: 5px; font-weight:600;">Discount Type</label>
                    <select name="discount_type" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;">
                        <option value="percentage">Percentage (%)</option>
                        <option value="fixed">Fixed Amount ($)</option>
                    </select>
                </div>

                <div class="admin-form-group" style="margin-bottom: 15px;">
                    <label style="display:block; margin-bottom: 5px; font-weight:600;">Discount Value</label>
                    <input type="number" step="0.01" name="discount_value" required placeholder="e.g. 25" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;">
                </div>

                <div class="admin-form-group" style="margin-bottom: 15px;">
                    <label style="display:block; margin-bottom: 5px; font-weight:600;">Min Order Amount</label>
                    <input type="number" step="0.01" name="min_order_amount" value="0.00" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;">
                </div>

                <div class="admin-form-group" style="margin-bottom: 15px;">
                    <label style="display:block; margin-bottom: 5px; font-weight:600;">Expiry Date (Optional)</label>
                    <input type="date" name="expiry_date" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;">
                </div>

                <button type="submit" name="add_coupon" class="admin-btn btn-primary" style="width:100%;">Create Coupon</button>
            </form>
        </div>
    </div>

    <!-- Coupons List -->
    <div class="admin-panel">
        <div class="panel-header" style="display: flex; justify-content: space-between; align-items: center;">
            <div class="panel-title">Active Coupons</div>
            <button type="submit" name="bulk_delete" form="bulk-action-form" class="admin-btn" style="background: var(--admin-accent); color: #fff; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600;">
                <i class="fa-solid fa-trash-can"></i> Delete Selected
            </button>
        </div>
        <form id="bulk-action-form" method="POST" onsubmit="return confirm('Are you sure you want to delete selected coupons?');">
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width: 40px;"><input type="checkbox" id="select-all"></th>
                        <th>Code</th>
                        <th>Discount</th>
                        <th>Min Order</th>
                        <th>Expiry</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($all_coupons)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center; padding:20px; color:#999;">No coupons found.</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach($all_coupons as $c): ?>
                        <tr>
                            <td><input type="checkbox" name="coupon_ids[]" value="<?php echo $c['id']; ?>" class="coupon-checkbox"></td>
                            <td><strong><?php echo htmlspecialchars($c['code']); ?></strong></td>
                            <td>
                                <?php if($c['discount_type'] == 'percentage'): ?>
                                    <?php echo (float)$c['discount_value']; ?>% Off
                                <?php else: ?>
                                    $<?php echo number_format($c['discount_value'], 2); ?> Off
                                <?php endif; ?>
                            </td>
                            <td>$<?php echo number_format($c['min_order_amount'], 2); ?></td>
                            <td><?php echo $c['expiry_date'] ? $c['expiry_date'] : 'Never'; ?></td>
                            <td>
                                <a href="coupons.php?delete=<?php echo $c['id']; ?>" onclick="return confirm('Delete this coupon?');" style="color:#e31e24;"><i class="fa-solid fa-trash"></i></a>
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

<script>
    // Select All Checkboxes
    const selectAll = document.getElementById('select-all');
    const checkboxes = document.querySelectorAll('.coupon-checkbox');
    
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(cb => {
                cb.checked = this.checked;
            });
        });
    }
</script>

<?php include_once __DIR__ . '/../../views/admin/layouts/footer.php'; ?>
