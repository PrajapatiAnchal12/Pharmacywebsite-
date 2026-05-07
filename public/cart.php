<?php
require_once __DIR__ . '/../config/database.php';
$breadcrumbs = [
    ['text' => 'Home', 'url' => 'index.php'],
    ['text' => 'Shop', 'url' => 'shop.php'],
    ['text' => 'Cart', 'current' => true]
];
include_once __DIR__ . '/../views/layouts/header.php';

// Cart Logic
$cartItems = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
$cartSubtotal = 0;
foreach ($cartItems as $item) {
    $cartSubtotal += ($item['price'] * $item['qty']);
}

// Shipping Cost Logic (Default FedEx)
$shippingCost = 50.00;
if (isset($_POST['shipping']) && $_POST['shipping'] == 'usps') {
    $shippingCost = 35.00;
}

// Coupon Logic
$discount = 0;
$applied_coupon = $_SESSION['applied_coupon'] ?? null;
if ($applied_coupon) {
    if ($applied_coupon['discount_type'] == 'percentage') {
        $discount = ($cartSubtotal * $applied_coupon['discount_value']) / 100;
    } else {
        $discount = $applied_coupon['discount_value'];
    }
}

$grandTotal = $cartSubtotal - $discount + $shippingCost;
?>

<div class="cart-page">
    <div class="container">
        <?php if (empty($cartItems)): ?>
            <div class="cart-notification" style="border-top: 3px solid #e31e24; background-color: #fff5f5;">
                <div class="success-msg">
                    <i class="fa-solid fa-circle-exclamation" style="color: #e31e24;"></i>
                    <span>Your cart is currently empty.</span>
                </div>
                <a href="shop.php" class="btn-continue">Return to shop</a>
            </div>
        <?php else: ?>
            <!-- Success/Error Notifications -->
            <?php if(isset($_SESSION['flash_success'])): ?>
                <div class="cart-notification" style="border-top: 3px solid #10b981; background: #f0fdf4;">
                    <div class="success-msg" style="color: #10b981;">
                        <i class="fa-solid fa-circle-check"></i>
                        <span><?php echo $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?></span>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if(isset($_SESSION['flash_error'])): ?>
                <div class="cart-notification" style="border-top: 3px solid #e31e24; background: #fff5f5;">
                    <div class="success-msg" style="color: #e31e24;">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span><?php echo $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <div class="cart-notification">
                <div class="success-msg">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>Review your selected items and proceed to checkout.</span>
                </div>
                <a href="shop.php" class="btn-continue">Continue shopping</a>
            </div>

            <div class="product-detail-flex">
                <!-- Main Cart Content -->
                <div class="detail-main">
                    <div class="cart-table-wrapper">
                        <table class="cart-table">
                            <thead>
                                <tr>
                                    <th></th>
                                    <th></th>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cartItems as $index => $item): ?>
                                <?php $itemSubtotal = $item['price'] * $item['qty']; ?>
                                <tr>
                                    <td class="remove-item">
                                        <a href="cart-actions.php?action=remove&index=<?php echo $index; ?>" style="color:inherit; text-decoration:none;">&times;</a>
                                    </td>
                                    <td>
                                        <div class="cart-p-thumb">
                                            <a href="product/<?php echo $item['slug']; ?>/">
                                                <img src="<?php echo $item['img']; ?>" alt="Product">
                                            </a>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="product/<?php echo $item['slug']; ?>/" class="cart-p-name"><?php echo $item['name']; ?></a>
                                    </td>
                                    <td class="cart-p-price">$<?php echo number_format($item['price'], 2); ?></td>
                                    <td>
                                        <div class="qty-selector">
                                            <button class="qty-btn" onclick="window.location.href='cart-actions.php?action=decrease&index=<?php echo $index; ?>'">-</button>
                                            <input type="text" value="<?php echo $item['qty']; ?>" class="qty-input-dynamic" readonly>
                                            <button class="qty-btn" onclick="window.location.href='cart-actions.php?action=increase&index=<?php echo $index; ?>'">+</button>
                                        </div>
                                    </td>
                                    <td class="cart-p-subtotal">$<?php echo number_format($itemSubtotal, 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Action Row -->
                    <div class="cart-actions">
                        <form id="couponForm" class="coupon-group">
                            <input type="text" name="coupon_code" id="couponInput" placeholder="Coupon code" class="coupon-input" value="<?php echo $applied_coupon['code'] ?? ''; ?>">
                            <button type="submit" class="btn-apply-coupon" id="applyCouponBtn">Apply coupon</button>
                        </form>
                        <button class="btn-update-cart" onclick="window.location.reload();">Update cart</button>
                    </div>

                    <!-- Cart Totals -->
                    <form method="POST">
                    <div class="cart-totals-section">
                        <h2>Cart totals</h2>
                        <div class="total-row">
                            <span class="label">Subtotal</span>
                            <span class="value">$<?php echo number_format($cartSubtotal, 2); ?></span>
                        </div>
                        <?php if($discount > 0): ?>
                        <div class="total-row" style="color: #10b981; font-weight: 600;">
                            <span class="label">Discount (<?php echo htmlspecialchars($applied_coupon['code']); ?>) <a href="cart-actions.php?action=remove_coupon" style="color: #e31e24; font-size: 10px; margin-left: 5px;">[Remove]</a></span>
                            <span class="value">-$<?php echo number_format($discount, 2); ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="total-row">
                            <span class="label">Shipment</span>
                            <div class="shipping-options">
                                <label class="shipping-item">
                                    FedEx First Overnight&reg;: <b>$50.00</b>
                                    <input type="radio" name="shipping" value="fedex" onchange="this.form.submit()" <?php echo ($shippingCost == 50) ? 'checked' : ''; ?>>
                                </label>
                                <label class="shipping-item">
                                    USPS Priority Mail Express&reg;: <b>$35.00</b>
                                    <input type="radio" name="shipping" value="usps" onchange="this.form.submit()" <?php echo ($shippingCost == 35) ? 'checked' : ''; ?>>
                                </label>
                            </div>
                        </div>
                        <div class="total-row total-final">
                            <span class="label">Total</span>
                            <span class="value">$<?php echo number_format($grandTotal, 2); ?></span>
                        </div>
                        <button type="button" class="btn-checkout" onclick="window.location.href='checkout.php'">Proceed to checkout</button>
                    </div>
                    </form>
                </div>

                <!-- Sidebar Reused -->
                <?php include_once __DIR__ . '/../views/layouts/sidebar.php'; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // AJAX Coupon Handling
        const couponForm = document.getElementById('couponForm');
        if (couponForm) {
            couponForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const couponCode = document.getElementById('couponInput').value;
                const btn = document.getElementById('applyCouponBtn');
                const originalText = btn.innerText;
                
                btn.innerText = 'Applying...';
                btn.disabled = true;

                const formData = new FormData();
                formData.append('coupon_code', couponCode);

                fetch('cart-actions.php?action=apply_coupon&ajax=1', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        // Success: Reload to show new totals
                        window.location.reload();
                    } else {
                        alert(data.message);
                        btn.innerText = originalText;
                        btn.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    btn.innerText = originalText;
                    btn.disabled = false;
                });
            });
        }
    });
</script>

<?php
include_once __DIR__ . '/../views/layouts/footer.php';
?>
