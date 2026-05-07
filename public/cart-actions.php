<?php
/**
 * Cart Actions Handler
 * Handles: Add to Cart, Remove from Cart, Update Quantity
 * Uses PHP Sessions to store cart data
 */
session_start();
require_once __DIR__ . '/../config/database.php';

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {

    // ADD TO CART
    case 'add':
        $product_id = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
        $variation_id = isset($_POST['variation_id']) ? (int) $_POST['variation_id'] : 0;
        $qty = isset($_POST['qty']) ? max(1, (int) $_POST['qty']) : 1;

        if ($product_id <= 0) {
            header("Location: index.php"); exit;
        }

        // Fetch product from database
        try {
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();

            if (!$product) {
                header("Location: index.php"); exit;
            }

            $price = 0.00;
            $variation_name = '';

            // If no variation ID is provided, default to the first variation available
            if ($variation_id <= 0) {
                $first_var_stmt = $pdo->prepare("SELECT id, price, variation_name FROM product_variations WHERE product_id = ? ORDER BY price ASC LIMIT 1");
                $first_var_stmt->execute([$product_id]);
                $variation = $first_var_stmt->fetch();
                if ($variation) {
                    $variation_id = (int)$variation['id'];
                    $price = (float)$variation['price'];
                    $variation_name = $variation['variation_name'];
                }
            } else {
                // If a variation was selected, override the price
                $var_stmt = $pdo->prepare("SELECT * FROM product_variations WHERE id = ? AND product_id = ?");
                $var_stmt->execute([$variation_id, $product_id]);
                $variation = $var_stmt->fetch();
                if ($variation) {
                    $price = (float)$variation['price'];
                    $variation_name = $variation['variation_name'];
                }
            }

            // Build image path
            $img = $product['image_url'] ?? '';
            if (strpos($img, '/public/') === 0) {
                $img = substr($img, 8);
            }

            // Check if this exact product+variation combo already exists in cart
            $found = false;
            foreach ($_SESSION['cart'] as &$cartItem) {
                if ($cartItem['product_id'] == $product_id && $cartItem['variation_id'] == $variation_id) {
                    $cartItem['qty'] += $qty;
                    $found = true;
                    break;
                }
            }
            unset($cartItem);

            // If not found, add new entry
            if (!$found) {
                $final_var_name = $variation_name;
                if (!empty($final_var_name) && is_numeric($final_var_name)) {
                    $final_var_name .= ' Pills';
                }
                
                $_SESSION['cart'][] = [
                    'product_id'     => $product_id,
                    'variation_id'   => $variation_id,
                    'name'           => $product['name'] . ($final_var_name ? ' - ' . $final_var_name : ''),
                    'slug'           => $product['slug'],
                    'img'            => $img,
                    'price'          => $price,
                    'qty'            => $qty,
                ];
            }

            header("Location: cart.php");
            exit;

        } catch (PDOException $e) {
            die("Database error while adding to cart.");
        }
        break;

    // REMOVE FROM CART
    case 'remove':
        $index = isset($_GET['index']) ? (int) $_GET['index'] : -1;
        if (isset($_SESSION['cart'][$index])) {
            array_splice($_SESSION['cart'], $index, 1);
        }
        header("Location: cart.php");
        exit;
        break;

    // UPDATE QUANTITY
    case 'increase':
        $index = isset($_GET['index']) ? (int) $_GET['index'] : -1;
        if (isset($_SESSION['cart'][$index])) {
            $_SESSION['cart'][$index]['qty']++;
        }
        header("Location: cart.php");
        exit;
        break;

    // APPLY COUPON
    case 'apply_coupon':
        $coupon_code = isset($_POST['coupon_code']) ? strtoupper(trim($_POST['coupon_code'])) : '';
        $cart_subtotal = 0;
        foreach ($_SESSION['cart'] as $item) {
            $cart_subtotal += ($item['price'] * $item['qty']);
        }

        if (empty($coupon_code)) {
            $_SESSION['flash_error'] = "Please enter a coupon code.";
            header("Location: cart.php"); exit;
        }

        try {
            $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = ? AND status = 1 AND (expiry_date IS NULL OR expiry_date >= CURDATE())");
            $stmt->execute([$coupon_code]);
            $coupon = $stmt->fetch();

            if ($coupon) {
                if ($cart_subtotal < $coupon['min_order_amount']) {
                    $error = "Minimum order amount for this coupon is $" . number_format($coupon['min_order_amount'], 2);
                    if(isset($_GET['ajax'])) { echo json_encode(['status' => 'error', 'message' => $error]); exit; }
                    $_SESSION['flash_error'] = $error;
                } else {
                    $_SESSION['applied_coupon'] = $coupon;
                    $success = "Coupon '$coupon_code' applied successfully!";
                    if(isset($_GET['ajax'])) { echo json_encode(['status' => 'success', 'message' => $success]); exit; }
                    $_SESSION['flash_success'] = $success;
                }
            } else {
                $error = "Invalid or expired coupon code.";
                if(isset($_GET['ajax'])) { echo json_encode(['status' => 'error', 'message' => $error]); exit; }
                $_SESSION['flash_error'] = $error;
            }
        } catch (PDOException $e) {
            if(isset($_GET['ajax'])) { echo json_encode(['status' => 'error', 'message' => 'Database error.']); exit; }
            $_SESSION['flash_error'] = "Error applying coupon.";
        }
        header("Location: cart.php");
        exit;
        break;

    // REMOVE COUPON
    case 'remove_coupon':
        unset($_SESSION['applied_coupon']);
        $_SESSION['flash_success'] = "Coupon removed.";
        header("Location: cart.php");
        exit;
        break;

    case 'decrease':
        $index = isset($_GET['index']) ? (int) $_GET['index'] : -1;
        if (isset($_SESSION['cart'][$index])) {
            $_SESSION['cart'][$index]['qty']--;
            if ($_SESSION['cart'][$index]['qty'] <= 0) {
                array_splice($_SESSION['cart'], $index, 1);
            }
        }
        header("Location: cart.php");
        exit;
        break;

    default:
        header("Location: index.php");
        exit;
}
?>
