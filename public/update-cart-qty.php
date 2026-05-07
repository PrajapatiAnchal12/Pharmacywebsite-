<?php
session_start();

if (isset($_GET['index']) && isset($_GET['action']) && isset($_SESSION['cart'])) {
    $index = (int)$_GET['index'];
    $action = $_GET['action'];

    if (isset($_SESSION['cart'][$index])) {
        if ($action === 'increase') {
            $_SESSION['cart'][$index]['qty']++;
        } elseif ($action === 'decrease') {
            if ($_SESSION['cart'][$index]['qty'] > 1) {
                $_SESSION['cart'][$index]['qty']--;
            }
        }
    }
}

// Redirect back
if (isset($_GET['from']) && $_GET['from'] === 'checkout') {
    header("Location: checkout.php");
} else {
    header("Location: cart.php");
}
exit();
