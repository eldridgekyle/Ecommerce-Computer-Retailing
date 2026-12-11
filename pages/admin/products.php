<?php
declare(strict_types=1);

require_once __DIR__ . '/../../dao/config.php';
require_role('admin');

$productsDao = new ProductDAO($db);
$categories = (new CategoryDAO($db))->allForSelect();

$editingProduct = null;
$editProductId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: null;

if ($editProductId !== null) {
    $editingProduct = $productsDao->find($editProductId);
    if (!$editingProduct) {
        set_flash('That product could not be found.', 'warning');
        redirect('products.php');
    }
}

$old = pull_old();
$formValues = [
    'name' => $old['name'] ?? $editingProduct['name'] ?? '',
    'brand' => $old['brand'] ?? $editingProduct['brand'] ?? '',
    'category_id' => $old['category_id'] ?? (isset($editingProduct['category_id']) ? (string) $editingProduct['category_id'] : ''),
    'description' => $old['description'] ?? $editingProduct['description'] ?? '',
    'specifications' => $old['specifications'] ?? $editingProduct['specifications'] ?? '',
    'price' => $old['price'] ?? (isset($editingProduct['price']) ? (string) $editingProduct['price'] : ''),
    'stock' => $old['stock'] ?? (isset($editingProduct['stock']) ? (string) $editingProduct['stock'] : '0'),
    'status' => $old['status'] ?? $editingProduct['status'] ?? 'Available',
];

$products = $productsDao->allForAdmin();

$pageTitle = 'Products';
require __DIR__ . '/../admin_header.php';
?>
<section class="container py-5">
    <div class="section-heading">
        <span class="eyebrow">Catalog management</span>
        <h1 class="mt-2">Products</h1>
        <p>Add parts, update technical details, and keep stock counts current.</p>
    </div>

    <div class="row g-4 align-items-start">
        <div class="col-xl-5">
            <div class="surface-card p-4">
                <h2 class="h4"><?= $editingProduct ? 'Edit product' : 'Add a product' ?></h2>
                <p class="small text-secondary">Use one specification per line. Images can be JPG, PNG, or WebP up to 3 MB.</p>
                <?php if ($editingProduct && $editingProduct['image_path']): ?>
                    <img class="rounded mb-3" src="<?= $root ?><?= e($editingProduct['image_path']) ?>" alt="<?= e($editingProduct['name']) ?>" width="120" height="90" style="object-fit: cover">
                <?php endif; ?>
                <form method="post" action="../../process/productprocess.php" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="<?= $editingProduct ? 'update' : 'create' ?>">
                    <?php if ($editingProduct): ?><input type="hidden" name="product_id" value="<?= (int) $editingProduct['id'] ?>"><?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label" for="name">Product name</label>
                        <input class="form-control" id="name" name="name" maxlength="180" value="<?= e($formValues['name']) ?>" required>
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6 mb-3">
                            <label class="form-label" for="brand">Brand</label>
                            <input class="form-control" id="brand" name="brand" maxlength="100" value="<?= e($formValues['brand']) ?>" required>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <label class="form-label" for="category_id">Category</label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">Select category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int) $category['id'] ?>" <?= (string) $category['id'] === (string) $formValues['category_id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3" maxlength="10000" required><?= e($formValues['description']) ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="specifications">Technical specifications</label>
                        <textarea class="form-control" id="specifications" name="specifications" rows="5" maxlength="8000" required><?= e($formValues['specifications']) ?></textarea>
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-4 mb-3">
                            <label class="form-label" for="price">Price in PHP</label>
                            <input class="form-control" id="price" name="price" type="number" min="0" step="0.01" value="<?= e($formValues['price']) ?>" required>
                        </div>
                        <div class="col-sm-4 mb-3">
                            <label class="form-label" for="stock">Stock count</label>
                            <input class="form-control" id="stock" name="stock" type="number" min="0" step="1" value="<?= e($formValues['stock']) ?>" required>
                        </div>
                        <div class="col-sm-4 mb-3">
                            <label class="form-label" for="status">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="Available" <?= $formValues['status'] === 'Available' ? 'selected' : '' ?>>Available</option>
                                <option value="Sold" <?= $formValues['status'] === 'Sold' ? 'selected' : '' ?>>Sold</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="image">Product image</label>
                        <input class="form-control" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
                        <div class="form-text text-secondary">Leave empty to keep the current image or use the placeholder.</div>
                    </div>
                    <button class="btn btn-primary rounded-pill px-4" type="submit"><?= $editingProduct ? 'Save changes' : 'Add product' ?></button>
                    <?php if ($editingProduct): ?><a class="btn btn-outline-light rounded-pill px-4 ms-1" href="products.php">Cancel</a><?php endif; ?>
                </form>
            </div>
        </div>
        <div class="col-xl-7">
            <div class="surface-card p-2 p-md-3">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?= $root ?><?= e(product_image($product['image_path'])) ?>" alt="" width="55" height="48" class="rounded object-fit-cover">
                                        <div><div class="fw-semibold"><?= e($product['name']) ?></div><div class="small text-secondary"><?= e($product['brand']) ?></div></div>
                                    </div>
                                </td>
                                <td><?= e($product['category_name']) ?></td>
                                <td><?= e(money($product['price'])) ?></td>
                                <td><span class="<?= (int) $product['stock'] <= 5 ? 'text-warning' : '' ?>"><?= (int) $product['stock'] ?></span></td>
                                <td><?= e($product['status']) ?></td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a class="btn btn-sm btn-outline-info" href="products.php?edit=<?= (int) $product['id'] ?>" aria-label="Edit <?= e($product['name']) ?>"><i class="bi bi-pencil"></i></a>
                                        <form method="post" action="../../process/productprocess.php">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                            <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete <?= e($product['name']) ?>"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($products === []): ?><tr><td colspan="6" class="text-center text-secondary py-4">No products have been added yet.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../admin_footer.php'; ?>
