<?php
declare(strict_types=1);

require_once __DIR__ . '/../dao/config.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cart = $_SESSION['cart'];
$productIds = array_values(array_filter(array_map('intval', array_keys($cart))));
$cartItems = [];
$subtotal = 0.0;
$stockProblem = false;

if ($productIds !== []) {
    $productsById = [];
    foreach ((new ProductDAO($db))->byIds($productIds) as $product) {
        $productsById[(int) $product['id']] = $product;
    }

    foreach ($cart as $productId => $quantity) {
        $productId = (int) $productId;
        if (!isset($productsById[$productId])) {
            unset($_SESSION['cart'][$productId]);
            continue;
        }

        $product = $productsById[$productId];
        $quantity = max(1, (int) $quantity);
        $product['quantity'] = $quantity;
        $product['line_total'] = (float) $product['price'] * $quantity;
        $product['stock_ok'] = $quantity <= (int) $product['stock'] && (int) $product['stock'] > 0;

        if (!$product['stock_ok']) {
            $stockProblem = true;
        }

        $subtotal += $product['line_total'];
        $cartItems[] = $product;
    }
}

$pageTitle = 'Your cart';
require __DIR__ . '/header.php';
?>
<section class="container py-5">
    <div class="section-heading">
        <span class="eyebrow">Your build list</span>
        <h1 class="mt-2">Shopping cart</h1>
    </div>

    <?php if ($cartItems === []): ?>
        <div class="empty-state">
            <i class="bi bi-bag"></i>
            <h2>Your cart is empty</h2>
            <p class="text-secondary">Explore the catalog and find a part for your build.</p>
            <a class="btn btn-primary rounded-pill px-4" href="marketplace.php">Browse parts</a>
        </div>
    <?php else: ?>
        <?php if ($stockProblem): ?>
            <div class="alert alert-warning" role="alert">One or more quantities are above current stock. Update them before checkout.</div>
        <?php endif; ?>
        <div class="row g-4 align-items-start">
            <div class="col-lg-8">
                <div class="surface-card p-2 p-md-3">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>Part</th><th>Price</th><th>Quantity</th><th>Total</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($cartItems as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="<?= $root ?><?= e(product_image($item['image_path'])) ?>" alt="" width="62" height="52" class="rounded object-fit-cover">
                                            <div><a class="text-decoration-none fw-semibold" href="product.php?id=<?= (int) $item['id'] ?>"><?= e($item['name']) ?></a><div class="small text-secondary"><?= e($item['brand']) ?></div>
                                                <?php if (!$item['stock_ok']): ?><div class="small text-warning">Only <?= (int) $item['stock'] ?> available</div><?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= e(money($item['price'])) ?></td>
                                    <td>
                                        <form method="post" action="../process/cartprocess.php" class="d-flex gap-2">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                            <input class="form-control form-control-sm" style="width: 76px" type="number" name="quantity" min="1" max="<?= max(1, (int) $item['stock']) ?>" value="<?= (int) $item['quantity'] ?>" aria-label="Quantity for <?= e($item['name']) ?>">
                                            <button class="btn btn-sm btn-outline-info" type="submit" aria-label="Update quantity"><i class="bi bi-arrow-repeat"></i></button>
                                        </form>
                                    </td>
                                    <td class="fw-semibold"><?= e(money($item['line_total'])) ?></td>
                                    <td>
                                        <form method="post" action="../process/cartprocess.php">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                            <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Remove <?= e($item['name']) ?>"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="surface-card p-4">
                    <h2 class="h5">Order summary</h2>
                    <div class="d-flex justify-content-between my-4"><span class="text-secondary">Subtotal</span><strong><?= e(money($subtotal)) ?></strong></div>
                    <p class="small text-secondary">Shipping details are collected during checkout.</p>
                    <?php if ($stockProblem): ?>
                        <button class="btn btn-secondary w-100 rounded-pill" type="button" disabled>Update stock quantities first</button>
                    <?php else: ?>
                        <a class="btn btn-primary w-100 rounded-pill" href="checkout.php">Continue to checkout <i class="bi bi-arrow-right ms-1"></i></a>
                    <?php endif; ?>
                    <a class="btn btn-link w-100 mt-2 text-decoration-none" href="marketplace.php#catalog">Continue shopping</a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/footer.php'; ?>
