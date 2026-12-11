<?php
declare(strict_types=1);

require_once __DIR__ . '/../dao/config.php';
require_login();

$userId = (int) current_user()['id'];
$products = new ProductDAO($db);
$categories = (new CategoryDAO($db))->allForSelect();

$editingItem = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: null;

if ($editId !== null) {
    $editingItem = $products->findOwnedById($editId, $userId);
    if (!$editingItem) {
        set_flash('That item could not be found.', 'warning');
        redirect('dashboard.php');
    }
}

$old = pull_old();
$values = [
    'name' => $old['name'] ?? $editingItem['name'] ?? '',
    'brand' => $old['brand'] ?? $editingItem['brand'] ?? '',
    'category_id' => $old['category_id'] ?? (isset($editingItem['category_id']) ? (string) $editingItem['category_id'] : ''),
    'description' => $old['description'] ?? $editingItem['description'] ?? '',
    'specifications' => $old['specifications'] ?? $editingItem['specifications'] ?? '',
    'price' => $old['price'] ?? (isset($editingItem['price']) ? (string) $editingItem['price'] : ''),
    'stock' => $old['stock'] ?? (isset($editingItem['stock']) ? (string) $editingItem['stock'] : '0'),
    'status' => $old['status'] ?? $editingItem['status'] ?? 'Available',
];

$pageTitle = $editingItem ? 'Edit item' : 'Add an item';
require __DIR__ . '/header.php';
?>
<section class="container auth-shell">
    <div class="auth-card" style="max-width: 760px;">
        <span class="eyebrow"><?= $editingItem ? 'Update listing' : 'New listing' ?></span>
        <h1 class="mt-2"><?= $editingItem ? 'Edit item' : 'Add an item' ?></h1>
        <p class="text-secondary mb-4">One specification per line. Images can be JPG, PNG, or WebP up to 3 MB.</p>
        <?php if ($editingItem && $editingItem['image_path']): ?>
            <img class="rounded mb-3" src="<?= $root ?><?= e($editingItem['image_path']) ?>" alt="<?= e($editingItem['name']) ?>" width="120" height="90" style="object-fit: cover">
        <?php endif; ?>
        <form method="post" action="../process/itemprocess.php" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <?php if ($editingItem): ?><input type="hidden" name="product_id" value="<?= (int) $editingItem['id'] ?>"><?php endif; ?>
            <div class="mb-3">
                <label class="form-label" for="name">Item name</label>
                <input class="form-control" id="name" name="name" maxlength="180" value="<?= e($values['name']) ?>" required>
            </div>
            <div class="row g-3">
                <div class="col-sm-6 mb-3">
                    <label class="form-label" for="brand">Brand</label>
                    <input class="form-control" id="brand" name="brand" maxlength="100" value="<?= e($values['brand']) ?>" required>
                </div>
                <div class="col-sm-6 mb-3">
                    <label class="form-label" for="category_id">Category</label>
                    <select class="form-select" id="category_id" name="category_id" required>
                        <option value="">Select category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>" <?= (string) $category['id'] === (string) $values['category_id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="description">Description</label>
                <textarea class="form-control" id="description" name="description" rows="3" maxlength="10000" required><?= e($values['description']) ?></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label" for="specifications">Technical specifications</label>
                <textarea class="form-control" id="specifications" name="specifications" rows="5" maxlength="8000" required><?= e($values['specifications']) ?></textarea>
            </div>
            <div class="row g-3">
                <div class="col-sm-4 mb-3">
                    <label class="form-label" for="price">Price in PHP</label>
                    <input class="form-control" id="price" name="price" type="number" min="0" step="0.01" value="<?= e($values['price']) ?>" required>
                </div>
                <div class="col-sm-4 mb-3">
                    <label class="form-label" for="stock">Stock count</label>
                    <input class="form-control" id="stock" name="stock" type="number" min="0" step="1" value="<?= e($values['stock']) ?>" required>
                </div>
                <div class="col-sm-4 mb-3">
                    <label class="form-label" for="status">Status</label>
                    <select class="form-select" id="status" name="status" required>
                        <option value="Available" <?= $values['status'] === 'Available' ? 'selected' : '' ?>>Available</option>
                        <option value="Sold" <?= $values['status'] === 'Sold' ? 'selected' : '' ?>>Sold</option>
                    </select>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="image">Item image</label>
                <input class="form-control" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
                <div class="form-text text-secondary">Leave empty to keep the current image or use the placeholder.</div>
            </div>
            <button class="btn btn-primary rounded-pill px-4" type="submit"><?= $editingItem ? 'Save changes' : 'Add item' ?></button>
            <a class="btn btn-outline-light rounded-pill px-4 ms-1" href="dashboard.php">Cancel</a>
        </form>
    </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
