<?php
session_start();

if (isset($_GET['index']) && isset($_SESSION['cart'])) {
    $index = (int)$_GET['index'];
    if (isset($_SESSION['cart'][$index])) {
        unset($_SESSION['cart'][$index]);
        // Re-index array to fill gaps
        $_SESSION['cart'] = array_values($_SESSION['cart']);
    }
}

// Redirect back
if (isset($_GET['from']) && $_GET['from'] === 'checkout') {
    header("Location: checkout.php");
} else {
    header("Location: cart.php");
}
exit();
