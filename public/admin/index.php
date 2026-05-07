<?php
// Include required files for DB and Security
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../bootstrap.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Security Check
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// Fetch Stats
$total_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$total_sales = $pdo->query("SELECT SUM(total_amount) FROM orders")->fetchColumn() ?: 0;
$pending_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'")->fetchColumn();
$low_stock = $pdo->query("SELECT COUNT(*) FROM products WHERE qty < 10")->fetchColumn();

// Fetch Recent Orders (Last 10)
$recent_orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 10")->fetchAll();
?>

<?php include_once __DIR__ . '/../../views/admin/layouts/header.php'; ?>

<!-- Dashboard Overview -->
<div class="page-header-block">
    <h1 class="page-title">Dashboard Overview</h1>
    <span class="date-display" style="color: var(--admin-text-light); font-size: 13px;">
        <i class="fa-regular fa-calendar" style="margin-right:8px;"></i>
        <?php echo date('F j, Y'); ?>
    </span>
</div>

<div class="stat-cards-grid">
    <div class="stat-card">
        <div class="stat-icon primary">
            <i class="fa-solid fa-cart-shopping"></i>
        </div>
        <div class="stat-details">
            <h4>Total Orders</h4>
            <div class="stat-number"><?php echo number_format($total_orders); ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon success">
            <i class="fa-solid fa-dollar-sign"></i>
        </div>
        <div class="stat-details">
            <h4>Total Sales</h4>
            <div class="stat-number">$<?php echo number_format($total_sales, 2); ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon warning">
            <i class="fa-solid fa-truck-fast"></i>
        </div>
        <div class="stat-details">
            <h4>Pending Shipments</h4>
            <div class="stat-number"><?php echo number_format($pending_orders); ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon danger">
            <i class="fa-solid fa-box-open"></i>
        </div>
        <div class="stat-details">
            <h4>Low Stock Items</h4>
            <div class="stat-number"><?php echo number_format($low_stock); ?></div>
        </div>
    </div>
</div>

<div class="admin-panel">
    <div class="panel-header">
        <div class="panel-title">Recent Orders</div>
        <a href="orders.php" class="btn-admin-action" style="text-decoration:none;">View All Orders</a>
    </div>
    <div class="panel-body">
        <div class="table-responsive">
            <table class="admin-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($recent_orders)): ?>
                        <tr><td colspan="6" style="text-align:center; padding:20px;">No orders found.</td></tr>
                    <?php else: ?>
                        <?php foreach($recent_orders as $order): ?>
                        <tr>
                            <td>#<?php echo $order['id']; ?></td>
                            <td><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></td>
                            <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                            <td>
                                <span class="status-badge <?php echo strtolower($order['status']); ?>">
                                    <?php echo $order['status']; ?>
                                </span>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                            <td>
                                <a href="order-detail.php?id=<?php echo $order['id']; ?>" class="action-btn-view">
                                    <i class="fa-solid fa-eye"></i> View
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../views/admin/layouts/footer.php'; ?>
