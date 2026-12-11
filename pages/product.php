<?php
declare(strict_types=1);

require_once __DIR__ . '/../dao/config.php';

$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$product = (new ProductDAO($db))->find($productId);

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Part not found';
    require __DIR__ . '/header.php';
    echo '<section class="container py-5"><div class="empty-state"><i class="bi bi-box"></i><h1>Part not found</h1><p class="text-secondary">That item may have been removed from the catalog.</p><a class="btn btn-primary rounded-pill px-4" href="marketplace.php">Back to shop</a></div></section>';
    require __DIR__ . '/footer.php';
    exit;
}

$specifications = array_filter(array_map('trim', explode("\n", (string) $product['specifications'])));
$pageTitle = $product['name'];
require __DIR__ . '/header.php';
?>
<section class="container py-5">
    <div class="row g-5 align-items-start">
        <div class="col-lg-6">
            <img class="detail-image" src="<?= $root ?><?= e(product_image($product['image_path'])) ?>" alt="<?= e($product['name']) ?>">
        </div>
        <div class="col-lg-6">
            <a class="text-decoration-none small" href="marketplace.php?category=<?= (int) $product['category_id'] ?>"><i class="bi bi-arrow-left"></i> <?= e($product['category_name']) ?></a>
            <div class="product-category mt-4"><?= e($product['brand']) ?> · <?= e($product['category_name']) ?></div>
            <h1 class="display-font mt-2 mb-3"><?= e($product['name']) ?></h1>
            <p class="text-secondary fs-5"><?= e($product['description']) ?></p>
            <div class="product-price display-font my-4"><?= e(money($product['price'])) ?></div>
            <p class="stock-note <?= (int) $product['stock'] <= 5 ? 'stock-low' : '' ?>">
                <i class="bi bi-box-seam me-1"></i>
                <?= (int) $product['stock'] > 0 ? e($product['stock']) . ' available' : 'Currently out of stock' ?>
            </p>
            <?php if ((int) $product['stock'] > 0): ?>
                <form method="post" action="../process/cartprocess.php" class="row g-2 align-items-end mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                    <div class="col-auto">
                        <label for="quantity" class="form-label">Quantity</label>
                        <input class="form-control" id="quantity" name="quantity" type="number" min="1" max="<?= (int) $product['stock'] ?>" value="1" required>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-primary rounded-pill px-4" type="submit"><i class="bi bi-bag-plus me-1"></i> Add to cart</button>
                    </div>
                </form>
            <?php endif; ?>
            <div class="surface-card p-4 mt-5">
                <h2 class="h5 mb-3">Technical specifications</h2>
                <ul class="spec-list mb-0">
                    <?php foreach ($specifications as $specification): ?>
                        <li><?= e($specification) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
