<?php
declare(strict_types=1);

require_once __DIR__ . '/../dao/config.php';
require_login();

if ((current_user()['role'] ?? '') !== 'customer') {
    set_flash('Checkout is available to customer accounts.', 'warning');
    redirect('../pages/marketplace.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../pages/checkout.php');
}

verify_csrf();
$cart = $_SESSION['cart'] ?? [];
$shippingAddress = trim((string) ($_POST['shipping_address'] ?? ''));
$paymentMethod = (string) ($_POST['payment_method'] ?? '');
$paymentMethods = ['COD', 'GCash', 'Card'];

$fail = static function (string $message) use ($shippingAddress, $paymentMethod): never {
    stash_old(['shipping_address' => $shippingAddress, 'payment_method' => $paymentMethod]);
    set_flash($message, 'warning');
    redirect('../pages/checkout.php');
};

if ($cart === []) {
    set_flash('Add a part to your cart before checking out.', 'info');
    redirect('../pages/cart.php');
}

if ($shippingAddress === '' || mb_strlen($shippingAddress) < 10 || mb_strlen($shippingAddress) > 1000) {
    $fail('Enter a complete shipping address between 10 and 1,000 characters.');
} elseif (!in_array($paymentMethod, $paymentMethods, true)) {
    $fail('Choose one of the available payment methods.');
}

try {
    $orderId = (new OrderDAO($db))->createWithItems(
        (int) current_user()['id'],
        $shippingAddress,
        $paymentMethod,
        $cart
    );
} catch (Throwable $exception) {
    $fail('We could not place your order. Check your cart and try again.');
}

unset($_SESSION['cart']);
set_flash('Order placed successfully. Your order number is #' . $orderId . '.', 'success');
redirect('../pages/my_orders.php');
