<?php
session_start();

if (isset($_GET['name']) && isset($_GET['price'])) {
    $name = $_GET['name'];
    $price = str_replace('$', '', $_GET['price']); // Remove $ sign for math
    $price = (float)$price;
    $img = isset($_GET['img']) ? $_GET['img'] : 'https://picsum.photos/300/300';

    // Initialize cart if not exists
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Check if item already exists
    $exists = false;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['name'] === $name) {
            $item['qty']++;
            $exists = true;
            break;
        }
    }

    if (!$exists) {
        $_SESSION['cart'][] = [
            'name' => $name,
            'price' => $price,
            'img' => $img,
            'qty' => 1
        ];
    }
}

// Redirect back to cart page
header("Location: cart.php");
exit();
