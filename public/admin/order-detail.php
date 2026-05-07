<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../config/database.php';

// Security Check
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$order_id) {
    die("Invalid Order ID.");
}

// Fetch Order
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    die("Order not found.");
}

// Fetch Order Items
$stmt_items = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmt_items->execute([$order_id]);
$items = $stmt_items->fetchAll();

// Formatting values
$dateObj = new DateTime($order['created_at']);
$dateCreated = $dateObj->format('Y-m-d');
$timeCreated = $dateObj->format('H:i');
$timeH = $dateObj->format('H');
$timeM = $dateObj->format('i');

$paymentMethod = $order['payment_method'] ?? 'Credit Card';
?>

<?php include_once __DIR__ . '/../../views/admin/layouts/header.php'; ?>

<style>
.wc-order-details-page {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
    color: #3c434a;
    font-size: 13px;
    background: #f0f0f1;
    padding: 20px;
    min-height: calc(100vh - 60px);
}

.wc-panel {
    background: #fff;
    border: 1px solid #c3c4c7;
    margin-bottom: 20px;
}

.wc-panel-header {
    padding: 15px 20px;
    border-bottom: 1px solid #f0f0f1;
}

.wc-panel-header h2 {
    margin: 0;
    font-size: 18px;
    font-weight: 600;
    color: #1d2327;
}

.wc-panel-header p {
    margin: 5px 0 0;
    color: #646970;
    font-size: 13px;
}

.wc-panel-body {
    padding: 20px;
}

/* 3 Columns Layout */
.wc-3cols {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 30px;
}

.wc-col h3 {
    font-size: 14px;
    font-weight: 600;
    margin: 0 0 15px;
    color: #1d2327;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.wc-col h3 .edit-icon {
    color: #a7aaad;
    cursor: pointer;
    font-size: 12px;
}

.wc-form-group {
    margin-bottom: 15px;
}

.wc-form-group label {
    display: block;
    color: #646970;
    margin-bottom: 5px;
    font-size: 12px;
}

.wc-input-row {
    display: flex;
    align-items: center;
    gap: 5px;
}

.wc-input {
    padding: 5px 8px;
    border: 1px solid #8c8f94;
    border-radius: 3px;
    font-size: 13px;
    color: #3c434a;
    width: 100%;
}

.wc-address p {
    margin: 0 0 5px;
    line-height: 1.5;
    color: #3c434a;
}

.wc-address a {
    color: #2271b1;
    text-decoration: none;
}

/* Items Table */
.wc-items-table {
    width: 100%;
    border-collapse: collapse;
}

.wc-items-table th {
    padding: 10px 15px;
    background: #fbfbfc;
    border-bottom: 1px solid #f0f0f1;
    text-align: left;
    color: #a7aaad;
    font-weight: 400;
}

.wc-items-table td {
    padding: 15px;
    border-bottom: 1px solid #f0f0f1;
    vertical-align: top;
}

.item-thumb {
    width: 40px;
    height: 40px;
    background: #f0f0f1;
    border: 1px solid #dcdcde;
    border-radius: 3px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #a7aaad;
}

.item-name {
    color: #2271b1;
    text-decoration: none;
    font-weight: 600;
}

.item-meta {
    color: #646970;
    font-size: 12px;
    margin-top: 5px;
}

.wc-totals-block {
    width: 300px;
    float: right;
    margin-top: 20px;
    padding-right: 15px;
}

.wc-total-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #f0f0f1;
}

.wc-total-row:last-child {
    border-bottom: none;
}

.wc-total-row strong {
    color: #1d2327;
}

.wc-table-actions {
    padding: 15px;
    background: #fbfbfc;
    border-top: 1px solid #f0f0f1;
    display: flex;
    justify-content: space-between;
    align-items: center;
    clear: both;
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
}

.wc-btn-primary {
    background: #2271b1;
    color: #fff;
    border-color: #2271b1;
}

.wc-btn-primary:hover {
    background: #135e96;
    color: #fff;
}

.clearfix::after {
    content: "";
    clear: both;
    display: table;
}

.admin-layout-content {
    padding: 0 !important;
}
</style>

<div class="wc-orders-page wc-order-details-page">
    
    <!-- Top Details Panel -->
    <div class="wc-panel">
        <div class="wc-panel-header">
            <h2>Order <?php echo $order['order_number']; ?> details</h2>
            <p>Payment via <?php echo $paymentMethod; ?>. Customer IP: 127.0.0.1</p>
        </div>
        <div class="wc-panel-body wc-3cols">
            
            <!-- General Column -->
            <div class="wc-col">
                <h3>General</h3>
                
                <div class="wc-form-group">
                    <label>Date created:</label>
                    <div class="wc-input-row">
                        <input type="date" class="wc-input" value="<?php echo $dateCreated; ?>" style="width: 140px;">
                        <span>@</span>
                        <input type="text" class="wc-input" value="<?php echo $timeH; ?>" style="width: 40px; text-align: center;">
                        <span>:</span>
                        <input type="text" class="wc-input" value="<?php echo $timeM; ?>" style="width: 40px; text-align: center;">
                    </div>
                </div>

                <div class="wc-form-group">
                    <label>Status:</label>
                    <select class="wc-input">
                        <option selected>On hold</option>
                        <option>Processing</option>
                        <option>Completed</option>
                        <option>Cancelled</option>
                    </select>
                </div>

                <div class="wc-form-group">
                    <label>Customer:</label>
                    <select class="wc-input">
                        <option selected>Guest</option>
                    </select>
                </div>
            </div>

            <!-- Billing Column -->
            <div class="wc-col wc-address">
                <h3>Billing <i class="fa-solid fa-pencil edit-icon"></i></h3>
                <p>
                    <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?><br>
                    <?php echo htmlspecialchars($order['address']); ?><br>
                    <?php echo htmlspecialchars($order['city']); ?>, <?php echo htmlspecialchars($order['state']); ?> <?php echo htmlspecialchars($order['zip']); ?>, USA
                </p>
                <br>
                <p><strong>Email address:</strong><br><a href="mailto:<?php echo htmlspecialchars($order['email']); ?>"><?php echo htmlspecialchars($order['email']); ?></a></p>
                <p><strong>Phone:</strong><br><a href="tel:<?php echo htmlspecialchars($order['phone']); ?>"><?php echo htmlspecialchars($order['phone']); ?></a></p>
            </div>

            <!-- Shipping Column -->
            <div class="wc-col wc-address">
                <h3>Shipping <i class="fa-solid fa-pencil edit-icon"></i></h3>
                <p>
                    <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?><br>
                    <?php echo htmlspecialchars($order['address']); ?><br>
                    <?php echo htmlspecialchars($order['city']); ?>, <?php echo htmlspecialchars($order['state']); ?> <?php echo htmlspecialchars($order['zip']); ?>, USA
                </p>
            </div>

        </div>
    </div>

    <!-- Items Panel -->
    <div class="wc-panel">
        <table class="wc-items-table">
            <thead>
                <tr>
                    <th colspan="2">Item</th>
                    <th style="width: 100px; text-align:right;">Price</th>
                    <th style="width: 80px; text-align:center;">Qty</th>
                    <th style="width: 100px; text-align:right;">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($items as $item): ?>
                <tr>
                    <td style="width: 50px;">
                        <div class="item-thumb">
                            <i class="fa-regular fa-image"></i>
                        </div>
                    </td>
                    <td>
                        <a href="#" class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></a>
                    </td>
                    <td style="text-align:right;">$<?php echo number_format($item['price'], 2); ?></td>
                    <td style="text-align:center;">&times; <?php echo $item['quantity']; ?></td>
                    <td style="text-align:right; font-weight:600;">$<?php echo number_format($item['total'], 2); ?></td>
                </tr>
                <?php endforeach; ?>

                <!-- Shipping Row -->
                <tr>
                    <td style="text-align:center; color:#a7aaad;"><i class="fa-solid fa-truck"></i></td>
                    <td>
                        <span style="color:#3c434a; font-weight:600;">Standard Shipping:</span>
                    </td>
                    <td></td>
                    <td></td>
                    <td style="text-align:right; font-weight:600;">$<?php echo number_format($order['shipping_cost'], 2); ?></td>
                </tr>
            </tbody>
        </table>

        <!-- Totals Wrapper -->
        <div class="clearfix" style="border-top: 1px solid #f0f0f1;">
            <div class="wc-totals-block">
                <div class="wc-total-row">
                    <span style="color:#646970;">Items Subtotal:</span>
                    <strong>$<?php echo number_format($order['subtotal'], 2); ?></strong>
                </div>
                <?php if($order['discount'] > 0): ?>
                <div class="wc-total-row">
                    <span style="color:#646970;">Discount:</span>
                    <strong style="color:#e31e24;">-$<?php echo number_format($order['discount'], 2); ?></strong>
                </div>
                <?php endif; ?>
                <div class="wc-total-row">
                    <span style="color:#646970;">Shipping:</span>
                    <strong>$<?php echo number_format($order['shipping_cost'], 2); ?></strong>
                </div>
                <div class="wc-total-row">
                    <span style="color:#646970;">Order Total:</span>
                    <strong style="font-size:16px;">$<?php echo number_format($order['total_amount'], 2); ?></strong>
                </div>
            </div>
        </div>

        <div class="wc-table-actions">
            <div style="display:flex; gap:5px;">
                <button class="wc-btn">Add item(s)</button>
                <button class="wc-btn">Apply coupon</button>
                <button class="wc-btn">Refund</button>
            </div>
            <div>
                <button class="wc-btn wc-btn-primary">Recalculate</button>
            </div>
        </div>

    </div>
</div>

<?php include_once __DIR__ . '/../../views/admin/layouts/footer.php'; ?>
