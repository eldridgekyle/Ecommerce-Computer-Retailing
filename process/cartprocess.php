<?php
declare(strict_types=1);

require_once __DIR__ . '/../dao/config.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../pages/cart.php');
}

verify_csrf();
$action = (string) ($_POST['action'] ?? '');
$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$products = new ProductDAO($db);

if ($action === 'add') {
    $requestedQuantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
    $product = $productId ? $products->find($productId) : null;

    if (!$product) {
        set_flash('That part could not be found.', 'warning');
        redirect('../pages/marketplace.php');
    }

    $currentCartQuantity = (int) ($_SESSION['cart'][$productId] ?? 0);

    if (!$requestedQuantity || $requestedQuantity < 1) {
        set_flash('Choose a quantity of at least one.', 'warning');
    } elseif ((int) $product['stock'] < 1) {
        set_flash('This part is currently out of stock.', 'warning');
    } elseif ($currentCartQuantity + $requestedQuantity > (int) $product['stock']) {
        set_flash('Your cart quantity cannot exceed the available stock.', 'warning');
    } else {
        $_SESSION['cart'][$productId] = $currentCartQuantity + $requestedQuantity;
        set_flash('Added to your cart.', 'success');
        redirect('../pages/cart.php');
    }

    redirect('../pages/product.php?id=' . (int) $productId);
}

if (!$productId || !isset($_SESSION['cart'][$productId])) {
    set_flash('That cart item could not be found.', 'warning');
    redirect('../pages/cart.php');
}

if ($action === 'remove') {
    unset($_SESSION['cart'][$productId]);
    set_flash('Item removed from your cart.', 'success');
    redirect('../pages/cart.php');
}

if ($action === 'update') {
    $newQuantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
    $availableStock = $products->stockOf($productId);

    if ($availableStock === null) {
        unset($_SESSION['cart'][$productId]);
        set_flash('This product is no longer available and was removed.', 'warning');
    } elseif (!$newQuantity || $newQuantity < 1) {
        set_flash('Enter a quantity of at least one.', 'warning');
    } elseif ($newQuantity > $availableStock) {
        set_flash('The requested quantity is higher than available stock.', 'warning');
    } else {
        $_SESSION['cart'][$productId] = $newQuantity;
        set_flash('Cart quantity updated.', 'success');
    }
}

redirect('../pages/cart.php');
