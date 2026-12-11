<?php
declare(strict_types=1);

require_once __DIR__ . '/../dao/config.php';
require_login();

if ((current_user()['role'] ?? '') !== 'customer') {
    set_flash('Checkout is available to customer accounts.', 'warning');
    redirect('marketplace.php');
}

$cart = $_SESSION['cart'] ?? [];
if ($cart === []) {
    set_flash('Add a part to your cart before checking out.', 'info');
    redirect('cart.php');
}

$paymentMethods = ['COD', 'GCash', 'Card'];
$productIds = array_values(array_filter(array_map('intval', array_keys($cart))));
$productsById = [];
$subtotal = 0.0;
$stockProblem = false;

foreach ((new ProductDAO($db))->byIds($productIds) as $product) {
    $productId = (int) $product['id'];
    $quantity = (int) ($cart[$productId] ?? 0);
    $product['quantity'] = $quantity;
    $product['line_total'] = (float) $product['price'] * $quantity;
    $product['stock_ok'] = $quantity > 0 && $quantity <= (int) $product['stock'] && (int) $product['stock'] > 0;
    if (!$product['stock_ok']) {
        $stockProblem = true;
    }
    $subtotal += $product['line_total'];
    $productsById[$productId] = $product;
}

if (count($productsById) !== count($cart)) {
    $stockProblem = true;
}

$old = pull_old();
$shippingAddress = (string) ($old['shipping_address'] ?? '');
$selectedPaymentMethod = (string) ($old['payment_method'] ?? 'COD');

$pageTitle = 'Checkout';
require __DIR__ . '/header.php';
?>
<section class="container py-5">
    <div class="section-heading">
        <span class="eyebrow">One last step</span>
        <h1 class="mt-2">Checkout</h1>
        <p>Your order will be saved securely and stock will update when it is placed.</p>
    </div>
    <?php if ($stockProblem): ?>
        <div class="alert alert-warning" role="alert">One or more parts have changed stock. <a href="cart.php">Review your cart</a> before continuing.</div>
    <?php endif; ?>
    <div class="row g-4 align-items-start">
        <div class="col-lg-7">
            <form method="post" action="../process/checkoutprocess.php" class="surface-card p-4 p-md-5">
                <?= csrf_field() ?>
                <h2 class="h4 mb-4">Shipping and payment</h2>
                <div class="mb-4">
                    <label class="form-label" for="shipping_address">Complete shipping address</label>
                    <textarea class="form-control" id="shipping_address" name="shipping_address" rows="4" maxlength="1000" required><?= e($shippingAddress) ?></textarea>
                    <div class="form-text text-secondary">Include house or unit number, street, city, and province.</div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="payment_method">Payment method</label>
                    <select class="form-select" id="payment_method" name="payment_method" required>
                        <?php foreach ($paymentMethods as $paymentMethod): ?>
                            <option value="<?= e($paymentMethod) ?>" <?= $selectedPaymentMethod === $paymentMethod ? 'selected' : '' ?>><?= e($paymentMethod) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn btn-primary rounded-pill px-4" type="submit" <?= $stockProblem ? 'disabled' : '' ?>>Place order <i class="bi bi-check2 ms-1"></i></button>
            </form>
        </div>
        <div class="col-lg-5">
            <div class="surface-card p-4">
                <h2 class="h5 mb-3">Order summary</h2>
                <?php foreach ($productsById as $item): ?>
                    <div class="d-flex justify-content-between gap-3 py-2 border-bottom border-secondary border-opacity-25">
                        <span><?= e($item['name']) ?> <span class="text-secondary">× <?= (int) $item['quantity'] ?></span></span>
                        <strong><?= e(money($item['line_total'])) ?></strong>
                    </div>
                <?php endforeach; ?>
                <div class="d-flex justify-content-between pt-3 fs-5"><strong>Subtotal</strong><strong><?= e(money($subtotal)) ?></strong></div>
                <p class="small text-secondary mt-3 mb-0">Payment selection is recorded with the order. This demo does not process card or wallet payments.</p>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
