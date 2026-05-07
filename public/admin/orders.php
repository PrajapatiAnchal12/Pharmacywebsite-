<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
use App\Core\Security;

// Security Check
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// Fetch all orders
try {
    $stmt = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC");
    $all_orders = $stmt->fetchAll();
    $total_orders = count($all_orders);
} catch (PDOException $e) {
    $all_orders = [];
    $total_orders = 0;
}

// Handle Bulk Deletion for Orders
if (isset($_POST['apply_bulk_action']) && !empty($_POST['order_ids'])) {
    $action = $_POST['bulk_action'] ?: ($_POST['bulk_action_bottom'] ?? '');
    if ($action == 'delete') {
        $ids = $_POST['order_ids'];
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        try {
            $stmt = $pdo->prepare("DELETE FROM orders WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            $_SESSION['flash_success'] = count($ids) . " orders deleted.";
            header("Location: orders.php");
            exit;
        } catch(PDOException $e) {
            // Handle error
        }
    }
}
?>

<?php include_once __DIR__ . '/../../views/admin/layouts/header.php'; ?>

<style>
/* WooCommerce Admin Styles */
.wc-orders-page {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
    color: #3c434a;
    font-size: 13px;
    background: #f0f0f1;
    padding: 20px;
    min-height: calc(100vh - 60px);
}

.wc-header-links {
    margin-bottom: 15px;
    font-size: 13px;
}

.wc-header-links a {
    color: #2271b1;
    text-decoration: none;
}

.wc-header-links a.current {
    color: #000;
    font-weight: 600;
}

.wc-header-links span {
    color: #646970;
}

.wc-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.wc-filters {
    display: flex;
    gap: 5px;
    align-items: center;
}

.wc-filters select, .wc-filters input[type="text"] {
    padding: 4px 8px;
    border: 1px solid #8c8f94;
    border-radius: 3px;
    font-size: 13px;
    line-height: 1.5;
    background: #fff;
    color: #3c434a;
}

.wc-btn {
    padding: 4px 10px;
    border: 1px solid #2271b1;
    background: #f6f7f7;
    color: #2271b1;
    border-radius: 3px;
    cursor: pointer;
    font-size: 13px;
    text-decoration: none;
}

.wc-btn:hover {
    background: #f0f0f1;
    border-color: #0a4b78;
    color: #0a4b78;
}

.wc-search {
    display: flex;
    gap: 5px;
}

.wc-table-wrapper {
    background: #fff;
    border: 1px solid #c3c4c7;
    border-radius: 3px;
    margin-top: 10px;
}

.wc-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
}

.wc-table th {
    padding: 10px;
    border-bottom: 1px solid #c3c4c7;
    color: #3c434a;
    font-weight: 400;
}

.wc-table td {
    padding: 12px 10px;
    border-bottom: 1px solid #f0f0f1;
    vertical-align: middle;
}

.wc-table tr:nth-child(even) {
    background: #f9f9f9;
}

.wc-table tr:hover {
    background: #f6f7f7;
}

.wc-table td.order-name {
    color: #2271b1;
    font-weight: 600;
}

.wc-status-badge {
    background: #f8e6a0; /* On hold yellow */
    color: #685a21;
    padding: 5px 12px;
    border-radius: 4px;
    font-weight: 600;
    font-size: 12px;
    display: inline-block;
}

.wc-pagination {
    display: flex;
    align-items: center;
    gap: 5px;
}

.wc-pagination .page-numbers {
    display: flex;
    gap: 3px;
}

.wc-pagination .page-btn {
    padding: 3px 8px;
    border: 1px solid #8c8f94;
    background: #f6f7f7;
    text-decoration: none;
    color: #3c434a;
    border-radius: 3px;
}

.wc-pagination .page-btn.current {
    background: #fff;
    border-color: #8c8f94;
}

/* Override global styles that might interfere */
.admin-layout-content {
    padding: 0 !important;
}
</style>

<div class="wc-orders-page">
    
    <div class="wc-header-links">
        <a href="#" class="current">All <span style="color:#646970;">(<?php echo $total_orders; ?>)</span></a> | 
        <a href="#">On hold <span>(<?php echo $total_orders; ?>)</span></a> | 
        <a href="#">Trash <span>(26)</span></a>
    </div>

    <form id="bulk-action-form" method="POST">
    <div class="wc-toolbar">
        <div class="wc-filters">
            <select name="bulk_action">
                <option value="">Bulk actions</option>
                <option value="delete">Move to Trash</option>
            </select>
            <button type="submit" name="apply_bulk_action" class="wc-btn">Apply</button>
            
            <select style="margin-left:10px;">
                <option>All dates</option>
            </select>
            
            <select>
                <option>All sales channels</option>
            </select>
            
            <select>
                <option>Filter by registered customer</option>
            </select>
            <button class="wc-btn">Filter</button>
        </div>

        <div class="wc-search">
            <input type="text" placeholder="">
            <button class="wc-btn">Search orders</button>
        </div>
    </div>

    <div style="display: flex; justify-content: flex-end; margin-bottom: 5px;">
        <div class="wc-pagination">
            <span><?php echo $total_orders; ?> items</span>
            <div class="page-numbers">
                <a href="#" class="page-btn" style="color:#a7aaad; border-color:#dcdcde;">&laquo;</a>
                <a href="#" class="page-btn" style="color:#a7aaad; border-color:#dcdcde;">&lsaquo;</a>
                <input type="text" value="1" style="width:30px; text-align:center; padding:3px; border:1px solid #8c8f94; border-radius: 3px;">
                <span>of 3</span>
                <a href="#" class="page-btn" style="color:#2271b1;">&rsaquo;</a>
                <a href="#" class="page-btn" style="color:#2271b1;">&raquo;</a>
            </div>
        </div>
    </div>

    <div class="wc-table-wrapper">
        <table class="wc-table">
            <thead>
                <tr>
                    <th style="width: 40px; padding-left: 20px;"><input type="checkbox" id="select-all" style="border: 1px solid #8c8f94; border-radius: 2px;"></th>
                    <th>Order <span style="font-size:10px; color:#8c8f94;">&#9650;&#9660;</span></th>
                    <th>Date <span style="font-size:10px; color:#8c8f94;">&#9650;&#9660;</span></th>
                    <th>Status</th>
                    <th><span style="font-size:10px; color:#8c8f94;">&#9650;&#9660;</span> Total</th>
                    <th>Origin</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($all_orders)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center; padding:30px;">No orders found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($all_orders as $o): ?>
                        <?php 
                            // Format date like "Apr 23, 2026"
                            $dateStr = date('M d, Y', strtotime($o['created_at']));
                            
                            // WooCommerce style name
                            $orderName = $o['order_number'] . " " . $o['first_name'] . " " . $o['last_name'];
                        ?>
                        <tr>
                            <td style="padding-left: 20px;"><input type="checkbox" name="order_ids[]" value="<?php echo $o['id']; ?>" class="order-checkbox" style="border: 1px solid #8c8f94; border-radius: 2px;"></td>
                            <td class="order-name">
                                <a href="order-detail.php?id=<?php echo $o['id']; ?>" style="color:#2271b1; text-decoration:none;">
                                    <?php echo htmlspecialchars($orderName); ?>
                                </a>
                            </td>
                            <td><?php echo $dateStr; ?></td>
                            <td>
                                <span class="wc-status-badge">On hold</span>
                            </td>
                            <td>$<?php echo number_format($o['total_amount'], 2); ?></td>
                            <td>Direct</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="wc-toolbar" style="margin-top: 15px;">
        <div class="wc-filters">
            <select name="bulk_action_bottom">
                <option value="">Bulk actions</option>
                <option value="delete">Move to Trash</option>
            </select>
            <button type="submit" name="apply_bulk_action" class="wc-btn">Apply</button>
        </div>
    </div>
    </form>
</div>

<script>
    // Select All Checkboxes
    const selectAll = document.getElementById('select-all');
    const checkboxes = document.querySelectorAll('.order-checkbox');
    
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(cb => {
                cb.checked = this.checked;
            });
        });
    }
</script>

<?php include_once __DIR__ . '/../../views/admin/layouts/footer.php'; ?>
