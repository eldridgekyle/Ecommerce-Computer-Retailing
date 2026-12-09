<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$selectedCategoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT) ?: 0;
$searchTerm = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';

$categoryQuery = $pdo->prepare('SELECT id, name, slug FROM categories ORDER BY id');
$categoryQuery->execute();
$categories = $categoryQuery->fetchAll();

$productSql = 'SELECT p.id, p.name, p.brand, p.description, p.price, p.stock, p.image_path, c.name AS category_name
               FROM products p
               JOIN categories c ON c.id = p.category_id';
$conditions = [];
$parameters = [];

if ($selectedCategoryId > 0) {
    $conditions[] = 'p.category_id = :category_id';
    $parameters['category_id'] = $selectedCategoryId;
}

if ($searchTerm !== '') {
    $conditions[] = '(p.name LIKE :search_name OR p.brand LIKE :search_brand OR p.description LIKE :search_description)';
    $searchPattern = '%' . $searchTerm . '%';
    $parameters['search_name'] = $searchPattern;
    $parameters['search_brand'] = $searchPattern;
    $parameters['search_description'] = $searchPattern;
}

if ($conditions !== []) {
    $productSql .= ' WHERE ' . implode(' AND ', $conditions);
}

$productSql .= ' ORDER BY p.created_at DESC, p.id DESC';
$productStatement = $pdo->prepare($productSql);
$productStatement->execute($parameters);
$products = $productStatement->fetchAll();

$pageTitle = 'Computer parts, chosen with care';
require __DIR__ . '/includes/header.php';
?>
<section class="container">
    <div class="hero-shell">
        <div class="hero-content">
            <span class="eyebrow">Build something brilliant</span>
            <h1 class="hero-title">The right parts.<br><span class="gradient-text">A better build.</span></h1>
            <p class="hero-copy">Explore carefully picked processors, graphics cards, memory, and more. Find dependable parts for the PC you have in mind.</p>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <a class="btn btn-gradient rounded-pill px-4 py-2" href="#catalog">Explore the catalog <i class="bi bi-arrow-down-right ms-1"></i></a>
                <span class="hero-chip"><i class="bi bi-shield-check"></i> Secure checkout</span>
                <span class="hero-chip"><i class="bi bi-lightning-charge"></i> Real-time stock</span>
            </div>
            <div class="d-flex flex-wrap gap-5 mt-5">
                <div class="hero-stat"><strong><?= count($products) ?></strong> parts to explore</div>
                <div class="hero-stat"><strong>6</strong> hardware categories</div>
                <div class="hero-stat"><strong>PHP</strong> local pricing</div>
            </div>
        </div>
    </div>
</section>

<section class="container py-5" id="catalog">
    <div class="section-heading d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3">
        <div>
            <span class="eyebrow">Find your next upgrade</span>
            <h2 class="mt-2">Parts catalog</h2>
            <p>Browse the essentials and compare the details that matter.</p>
        </div>
        <span class="hero-chip"><i class="bi bi-box-seam"></i> <?= count($products) ?> result<?= count($products) === 1 ? '' : 's' ?></span>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-4">
        <?php $allProductsUrl = 'index.php' . ($searchTerm !== '' ? '?' . http_build_query(['q' => $searchTerm]) : '') . '#catalog'; ?>
        <a class="filter-pill <?= $selectedCategoryId === 0 ? 'active' : '' ?>" href="<?= e($allProductsUrl) ?>">All parts</a>
        <?php foreach ($categories as $category): ?>
            <?php
            $categoryParameters = ['category' => (int) $category['id']];
            if ($searchTerm !== '') {
                $categoryParameters['q'] = $searchTerm;
            }
            $categoryUrl = 'index.php?' . http_build_query($categoryParameters) . '#catalog';
            ?>
            <a class="filter-pill <?= $selectedCategoryId === (int) $category['id'] ? 'active' : '' ?>" href="<?= e($categoryUrl) ?>"><?= e($category['name']) ?></a>
        <?php endforeach; ?>
    </div>

    <?php if ($products === []): ?>
        <div class="empty-state">
            <i class="bi bi-search"></i>
            <h3>No parts found</h3>
            <p class="text-secondary mb-0">Try a different search or select another category.</p>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($products as $product): ?>
                <div class="col-sm-6 col-xl-4">
                    <article class="card product-card">
                        <a class="product-image-wrap d-block" href="product.php?id=<?= (int) $product['id'] ?>">
                            <img class="product-image" src="<?= e(product_image($product['image_path'])) ?>" alt="<?= e($product['name']) ?>">
                        </a>
                        <div class="card-body">
                            <span class="product-category"><?= e($product['category_name']) ?> · <?= e($product['brand']) ?></span>
                            <h3 class="product-title"><a class="text-decoration-none text-reset" href="product.php?id=<?= (int) $product['id'] ?>"><?= e($product['name']) ?></a></h3>
                            <p class="product-description"><?= e($product['description']) ?></p>
                            <div class="d-flex justify-content-between align-items-end mt-auto pt-2">
                                <div>
                                    <div class="product-price"><?= e(money($product['price'])) ?></div>
                                    <span class="stock-note <?= (int) $product['stock'] <= 5 ? 'stock-low' : '' ?>">
                                        <?= (int) $product['stock'] > 0 ? e($product['stock']) . ' in stock' : 'Out of stock' ?>
                                    </span>
                                </div>
                                <a class="btn btn-sm btn-outline-info rounded-pill px-3" href="product.php?id=<?= (int) $product['id'] ?>">View part <i class="bi bi-arrow-up-right"></i></a>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
