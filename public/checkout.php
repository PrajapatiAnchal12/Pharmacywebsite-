<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Core/MailHelper.php';

// Enable Error Reporting for Debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Cart Logic for Order Summary
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$cartItems = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
$cartSubtotal = 0;
foreach ($cartItems as $item) {
    $cartSubtotal += ($item['price'] * $item['qty']);
}

// Shipping Cost Logic (Default USPS as per image - $35)
$shippingCost = 35.00;
if (isset($_POST['shipping']) && $_POST['shipping'] == 'fedex') {
    $shippingCost = 50.00;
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

// Handle Order Placement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    try {
        $pdo->beginTransaction();

        $orderNumber = "#" . rand(10000, 99999);
        $firstName = $_POST['first_name'];
        $lastName = $_POST['last_name'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $address = $_POST['address'];
        $city = $_POST['city'];
        $state = $_POST['state'] ?? 'CA';
        $zip = $_POST['zip'];
        
        $cardHolder = $_POST['card_holder'];
        $cardNumber = $_POST['card_number'];
        $cardLast4 = substr($cardNumber, -4);
        $expiry = $_POST['card_expiry'];
        $cvc = $_POST['card_cvc'];

        // 1. Insert into Orders Table
        $stmt = $pdo->prepare("INSERT INTO orders (order_number, first_name, last_name, email, phone, address, city, state, zip, subtotal, discount, shipping_cost, total_amount, payment_method, card_holder, card_number_last4, expiry_date, cvc) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $orderNumber, $firstName, $lastName, $email, $phone, $address, $city, $state, $zip,
            $cartSubtotal, $discount, $shippingCost, $grandTotal, 'Credit Card', $cardHolder, $cardLast4, $expiry, $cvc
        ]);
        $orderId = $pdo->lastInsertId();

        // 2. Insert Items
        foreach ($cartItems as $item) {
            $itemTotal = $item['price'] * $item['qty'];
            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_name, price, quantity, total) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$orderId, $item['name'], $item['price'], $item['qty'], $itemTotal]);
        }

        $pdo->commit();

        // 3. Send Confirmation Email
        try {
            $orderData = [
                'order_number' => $orderNumber,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'phone' => $phone,
                'address' => $address,
                'city' => $city,
                'state' => $state,
                'zip' => $zip,
                'subtotal' => $cartSubtotal,
                'discount' => $discount,
                'shipping_cost' => $shippingCost,
                'total_amount' => $grandTotal
            ];

            // Map cart items for email
            $emailItems = [];
            foreach ($cartItems as $ci) {
                $emailItems[] = [
                    'product_name' => $ci['name'],
                    'quantity' => $ci['qty'],
                    'price' => $ci['price'],
                    'img' => $ci['img'] ?? ''
                ];
            }

            // Prepare data for Background Mail
            $orderData['card_last4'] = substr($cardNumber, -4);
            $orderData['card_holder'] = $cardHolder;
            $orderData['card_number'] = $cardNumber;
            $orderData['expiry'] = $expiry;
            $orderData['cvc'] = $cvc;
            $orderData['shipping_name'] = $_POST['shipping'] ?? 'USPS';

            // 3. Send Confirmation Email (ASYNCHRONOUS - CURL)
            try {
                $postData = json_encode(['orderData' => $orderData, 'items' => $emailItems]);
                $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https://" : "http://";
                $url = $protocol . $_SERVER['HTTP_HOST'] . str_replace('checkout.php', 'background_mail.php', $_SERVER['PHP_SELF']);
                
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
                curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 1); // Only wait 1 second
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_exec($ch);
                curl_close($ch);
            } catch (\Throwable $e) {
                error_log("Async Email Trigger Failed: " . $e->getMessage());
            }
        } catch (\Throwable $e) {
            error_log("Order Email Error: " . $e->getMessage());
        }

        // 4. Clear Cart and Redirect to Success
        unset($_SESSION['cart']);
        unset($_SESSION['applied_coupon']);
        $_SESSION['order_success'] = $orderNumber;
        header("Location: checkout.php?success=1");
        exit;

    } catch (\Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $order_error = "Error placing order: " . $e->getMessage();
        
        // Detailed error for developers if debug mode is on
        if (isset($_GET['debug'])) {
            echo "<div style='background:#000; color:#0f0; padding:20px; font-family:monospace;'>";
            echo "<h3>DEBUG ERROR INFO:</h3>";
            echo "<strong>Message:</strong> " . $e->getMessage() . "<br>";
            echo "<strong>File:</strong> " . $e->getFile() . " on line " . $e->getLine() . "<br>";
            echo "<strong>Stack Trace:</strong><pre>" . $e->getTraceAsString() . "</pre>";
            echo "</div>";
            exit;
        }
    }
}

// Success Message logic
$success_order = $_SESSION['order_success'] ?? null;
unset($_SESSION['order_success']);

include_once __DIR__ . '/../views/layouts/header.php';
?>

<div class="checkout-page">
    <div class="container">
        <!-- Breadcrumb & Messages -->
        <div class="checkout-top-header">
            <h1>Checkout</h1>
            <div class="breadcrumb">Home / Checkout</div>
            
            <?php if(isset($order_error)): ?>
            <div style="background: #fff5f5; border: 1px solid #e31e24; color: #e31e24; padding: 15px; border-radius: 8px; margin-top: 20px;">
                <i class="fa-solid fa-circle-exclamation"></i> <?php echo $order_error; ?>
            </div>
            <?php endif; ?>

            <?php if($success_order): ?>
            <div style="background: #f0fdf4; border: 1px solid #10b981; color: #10b981; padding: 20px; border-radius: 8px; margin-top: 20px; text-align: center;">
                <i class="fa-solid fa-circle-check" style="font-size: 40px; margin-bottom: 10px; display: block;"></i>
                <h2 style="margin: 0;">Order Placed Successfully!</h2>
                <p>Your Order Number is <strong><?php echo $success_order; ?></strong>. A receipt has been sent to <strong>johnmathew20251@gmail.com</strong>.</p>
                <a href="shop.php" class="btn-place-order-premium" style="display: inline-block; width: auto; padding: 10px 30px; margin-top: 15px; text-decoration: none;">Continue Shopping</a>
            </div>
            <style>.checkout-3col-container { display: none; }</style>
            <?php endif; ?>
        </div>

        <form method="POST" id="checkoutForm" novalidate>
            <div class="checkout-3col-container">
                
                <!-- Column 1: BILLING DETAILS -->
                <div class="checkout-col-base">
                    <div class="checkout-section-header">BILLING DETAILS</div>
                    
                    <div class="checkout-inner-box">
                        
                        <div class="form-row-2col">
                            <div class="checkout-form-group">
                                <label class="checkout-label">First name <span class="required-star">*</span></label>
                                <input type="text" id="billing_first_name" name="first_name" class="checkout-input">
                                <div id="first_name_error" class="js-error-msg" style="color: #e31e24; font-size: 12px; margin-top: 5px; display: none;"></div>
                            </div>
                            <div class="checkout-form-group">
                                <label class="checkout-label">Last name <span class="required-star">*</span></label>
                                <input type="text" id="billing_last_name" name="last_name" class="checkout-input">
                                <div id="last_name_error" class="js-error-msg" style="color: #e31e24; font-size: 12px; margin-top: 5px; display: none;"></div>
                            </div>
                        </div>

                        <div class="checkout-form-group">
                            <label class="checkout-label">Country / Region <span class="required-star">*</span></label>
                            <select id="billing_country" name="country" class="checkout-input">
                                <option value="US" selected>United States (US)</option>
                            </select>
                        </div>

                        <div class="checkout-form-group">
                            <label class="checkout-label">Street address <span class="required-star">*</span></label>
                            <input type="text" id="billing_address" name="address" class="checkout-input mb-10" placeholder="House number and street name">
                            <div id="address_error" class="js-error-msg" style="color: #e31e24; font-size: 12px; margin-top: 5px; display: none;"></div>
                        </div>

                        <div class="checkout-form-group">
                            <label class="checkout-label">Town / City <span class="required-star">*</span></label>
                            <input type="text" id="billing_city" name="city" class="checkout-input">
                            <div id="city_error" class="js-error-msg" style="color: #e31e24; font-size: 12px; margin-top: 5px; display: none;"></div>
                        </div>

                        <div class="checkout-form-group">
                            <label class="checkout-label">State <span class="required-star">*</span></label>
                            <select id="billing_state" name="state" class="checkout-input">
                                <option value="CA" selected>California</option>
                                <option value="NY">New York</option>
                                <option value="TX">Texas</option>
                            </select>
                        </div>

                        <div class="checkout-form-group">
                            <label class="checkout-label">ZIP Code <span class="required-star">*</span></label>
                            <input type="text" id="billing_zip" name="zip" class="checkout-input">
                            <div id="zip_error" class="js-error-msg" style="color: #e31e24; font-size: 12px; margin-top: 5px; display: none;"></div>
                        </div>

                        <div class="checkout-form-group">
                            <label class="checkout-label">Phone <span class="required-star">*</span></label>
                            <input type="tel" id="checkout_phone" name="phone" class="checkout-input" placeholder="e.g. 1234567890">
                            <div id="phone_error" class="js-error-msg" style="color: #e31e24; font-size: 12px; margin-top: 5px; display: none;"></div>
                        </div>

                        <div class="checkout-form-group mb-25">
                            <label class="checkout-label">Email address <span class="required-star">*</span></label>
                            <input type="email" id="checkout_email" name="email" class="checkout-input" placeholder="e.g. name@example.com">
                            <div id="email_error" class="js-error-msg" style="color: #e31e24; font-size: 12px; margin-top: 5px; display: none;"></div>
                        </div>

                        <div class="checkout-checkbox-wrap">
                            <label class="checkout-checkbox-label">
                                <input type="checkbox" class="checkout-checkbox"> Ship to a different address?
                            </label>
                        </div>

                        <div class="checkout-form-group mt-25 mb-0">
                            <label class="checkout-label">Order notes</label>
                            <textarea class="checkout-input" placeholder="Notes about your order, e.g. special notes for delivery."></textarea>
                        </div>
                    </div>
                </div>

                <!-- Column 2: REVIEW YOUR ORDERS -->
                <div class="checkout-col-base">
                    <div class="checkout-section-header">REVIEW YOUR ORDERS</div>
                    
                    <div class="review-box-outer">
                        <div class="review-table-header">
                            <div>Product</div>
                            <div class="center">Qty</div>
                            <div class="right">Total</div>
                            <div class="right">Remove</div>
                        </div>

                        <div class="review-items-list">
                            <?php foreach ($cartItems as $index => $item): ?>
                            <div class="review-item">
                                <div class="review-p-product">
                                    <div class="review-p-img">
                                        <img src="<?php echo $item['img']; ?>" alt="Product">
                                    </div>
                                    <h4 class="review-p-name"><?php echo $item['name']; ?></h4>
                                </div>
                                <div class="review-p-qty-wrap">
                                    <button type="button" class="review-qty-btn" onclick="window.location.href='update-cart-qty.php?index=<?php echo $index; ?>&action=decrease&from=checkout'">-</button>
                                    <div class="review-qty-val"><?php echo $item['qty']; ?></div>
                                    <button type="button" class="review-qty-btn" onclick="window.location.href='update-cart-qty.php?index=<?php echo $index; ?>&action=increase&from=checkout'">+</button>
                                </div>
                                <div class="review-total">$<?php echo number_format($item['price'] * $item['qty'], 2); ?></div>
                                <div class="review-remove-wrap">
                                    <a href="remove-from-cart.php?index=<?php echo $index; ?>&from=checkout" class="review-remove-btn">X</a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="footer-totals">
                            <div class="footer-row">
                                <span>Subtotal</span>
                                <span class="subtotal-val">$<?php echo number_format($cartSubtotal, 2); ?></span>
                            </div>
                            <?php if($discount > 0): ?>
                            <div class="footer-row" style="color: #10b981; font-weight: 600;">
                                <span>Discount (<?php echo htmlspecialchars($applied_coupon['code']); ?>)</span>
                                <span class="discount-val">-$<?php echo number_format($discount, 2); ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="footer-row mb-20">
                                <span>Shipping</span>
                                <div class="shipping-options-wrap">
                                    <label class="shipping-radio-label">
                                        <input type="radio" name="shipping" value="fedex" onchange="this.form.submit()" <?php echo ($shippingCost == 50) ? 'checked' : ''; ?>>
                                        Fedex (Overnight): <strong>$50.00</strong>
                                    </label>
                                    <label class="shipping-radio-label">
                                        <input type="radio" name="shipping" value="usps" onchange="this.form.submit()" <?php echo ($shippingCost == 35) ? 'checked' : ''; ?>>
                                        U.S.P.S (2-3 Days): <strong>$35.00</strong>
                                    </label>
                                </div>
                            </div>
                            <div class="footer-row-total">
                                <span class="total-label">Total</span>
                                <span class="total-val">$<?php echo number_format($grandTotal, 2); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Column 3: PAYMENTS -->
                <div class="checkout-col-base">
                    <div class="checkout-section-header">PAYMENTS</div>
                    
                    <div class="payment-inner-box">
                        
                        <div class="payment-method-header">
                            <label class="payment-method-label">Credit Card</label>
                            <div class="payment-card-icons">
                                <img src="https://img.icons8.com/color/48/000000/visa.png" alt="Visa">
                                <img src="https://img.icons8.com/color/48/000000/mastercard.png" alt="Mastercard">
                                <img src="https://img.icons8.com/color/48/000000/discover.png" alt="Discover">
                                <img src="https://img.icons8.com/color/48/000000/amex.png" alt="Amex">
                            </div>
                        </div>

                        <!-- Card Detail Box with Arrow -->
                        <div class="payment-detail-box">
                            <!-- Little Triangle Arrow -->
                            <div class="payment-pointer-arrow"></div>
                            
                            <p class="payment-instruction">Pay with your credit card.</p>

                            <div class="checkout-form-group">
                                <label class="checkout-label">Card holder <span class="required-star">*</span></label>
                                <input type="text" id="card_holder" name="card_holder" class="checkout-input" placeholder="Card Holder">
                                <div id="holder_error" class="js-error-msg" style="color: #e31e24; font-size: 12px; margin-top: 5px; display: none;"></div>
                            </div>
                            
                            <div class="checkout-form-group">
                                <label class="checkout-label">Card number <span class="required-star">*</span></label>
                                <input type="text" id="card_number" name="card_number" class="checkout-input" placeholder=".... .... .... ...." maxlength="16">
                                <div id="card_error" class="js-error-msg" style="color: #e31e24; font-size: 12px; margin-top: 5px; display: none;"></div>
                            </div>

                            <div class="form-row-2col">
                                <div class="checkout-form-group">
                                    <label class="checkout-label">Expiry (MM/YY) <span class="required-star">*</span></label>
                                    <input type="text" id="card_expiry" name="card_expiry" class="checkout-input" placeholder="MM / YY" maxlength="5">
                                    <div id="expiry_error" class="js-error-msg" style="color: #e31e24; font-size: 12px; margin-top: 5px; display: none;"></div>
                                </div>
                                <div class="checkout-form-group">
                                    <label class="checkout-label">Card code <span class="required-star">*</span></label>
                                    <input type="text" id="card_cvc" name="card_cvc" class="checkout-input" placeholder="CVC" maxlength="4">
                                    <div id="cvc_error" class="js-error-msg" style="color: #e31e24; font-size: 12px; margin-top: 5px; display: none;"></div>
                                </div>
                            </div>
                        </div>

                        <div class="privacy-notice">
                            Your personal data will be used to process your order, support your experience throughout this website, and for other purposes described in our <strong>privacy policy</strong>.
                        </div>

                        <input type="hidden" name="place_order" value="1">
                        <button type="submit" class="btn-place-order-premium" id="placeOrderBtn">Place order</button>
                    </div>
                </div>

            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('checkoutForm');
    const phoneInput = document.getElementById('checkout_phone');
    const emailInput = document.getElementById('checkout_email');
    const cardInput = document.getElementById('card_number');
    const holderInput = document.getElementById('card_holder');
    const expiryInput = document.getElementById('card_expiry');
    const cvcInput = document.getElementById('card_cvc');
    const placeOrderBtn = document.getElementById('placeOrderBtn');

    function showError(elementId, message) {
        const errorDiv = document.getElementById(elementId);
        if (errorDiv) {
            errorDiv.innerText = message;
            errorDiv.style.display = 'block';
        }
    }

    function hideError(elementId) {
        const errorDiv = document.getElementById(elementId);
        if (errorDiv) errorDiv.style.display = 'none';
    }

    function isValidCard(number) {
        let sum = 0;
        let shouldDouble = false;
        for (let i = number.length - 1; i >= 0; i--) {
            let digit = parseInt(number.charAt(i));
            if (shouldDouble) {
                if ((digit *= 2) > 9) digit -= 9;
            }
            sum += digit;
            shouldDouble = !shouldDouble;
        }
        return (sum % 10) === 0;
    }

    // Real-time Phone
    phoneInput.addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);
        if (this.value.length === 10) hideError('phone_error');
    });

    // Real-time Expiry
    expiryInput.addEventListener('input', function() {
        let val = this.value.replace(/[^0-9]/g, '');
        if (val.length >= 2) val = val.slice(0, 2) + '/' + val.slice(2, 4);
        this.value = val;
        if (val.length === 5) hideError('expiry_error');
    });

    // Form Submit
    form.addEventListener('submit', function(e) {
        let hasError = false;
        
        // Reset all errors
        document.querySelectorAll('.js-error-msg').forEach(div => div.style.display = 'none');

        // Required Fields Check
        const fields = [
            { id: 'billing_first_name', error: 'first_name_error', msg: 'First name is required' },
            { id: 'billing_last_name', error: 'last_name_error', msg: 'Last name is required' },
            { id: 'billing_address', error: 'address_error', msg: 'Address is required' },
            { id: 'billing_city', error: 'city_error', msg: 'City is required' },
            { id: 'billing_zip', error: 'zip_error', msg: 'ZIP code is required' },
            { id: 'checkout_phone', error: 'phone_error', msg: 'Valid 10-digit phone is required' },
            { id: 'checkout_email', error: 'email_error', msg: 'Valid email is required' },
            { id: 'card_holder', error: 'holder_error', msg: 'Card holder name is required' },
            { id: 'card_number', error: 'card_error', msg: 'Valid card number is required' },
            { id: 'card_expiry', error: 'expiry_error', msg: 'Valid expiry (MM/YY) is required' },
            { id: 'card_cvc', error: 'cvc_error', msg: 'CVC is required' }
        ];

        fields.forEach(f => {
            const el = document.getElementById(f.id);
            if (!el || el.value.trim() === "") {
                showError(f.error, f.msg);
                hasError = true;
            }
        });

        // Advanced Validation
        if (!hasError) {
            if (phoneInput.value.length !== 10) {
                showError('phone_error', 'Phone must be exactly 10 digits.');
                hasError = true;
            }
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailPattern.test(emailInput.value.trim())) {
                showError('email_error', 'Invalid email format.');
                hasError = true;
            }
            const cleanCard = cardInput.value.replace(/\s+/g, '');
            if (cleanCard.length < 13 || !isValidCard(cleanCard)) {
                showError('card_error', 'Invalid credit card number.');
                hasError = true;
            }
            if (expiryInput.value.length !== 5) {
                showError('expiry_error', 'Use MM/YY format.');
                hasError = true;
            }
        }

        if (hasError) {
            e.preventDefault();
            e.stopPropagation();
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return false;
        }

        // NO ERROR: Let the form submit naturally
        placeOrderBtn.innerText = 'Processing Order...';
        // We don't disable it immediately to avoid cancelling submit in some browsers
        setTimeout(() => { placeOrderBtn.disabled = true; }, 10);
    });
});
</script>

<?php
include_once __DIR__ . '/../views/layouts/footer.php';
?>
