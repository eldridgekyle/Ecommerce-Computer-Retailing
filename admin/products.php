<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

function store_product_image(array $uploadedFile): ?string
{
    if (($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (($uploadedFile['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image upload did not finish. Please try again.');
    }

    $temporaryPath = (string) ($uploadedFile['tmp_name'] ?? '');
    $fileSize = (int) ($uploadedFile['size'] ?? 0);

    if ($fileSize < 1 || $fileSize > 3 * 1024 * 1024 || !is_uploaded_file($temporaryPath)) {
        throw new RuntimeException('Choose an image under 3 MB and try again.');
    }

    $imageDetails = getimagesize($temporaryPath);
    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if ($imageDetails === false || !isset($allowedTypes[$mimeType])) {
        throw new RuntimeException('Use a valid JPG, PNG, or WebP image.');
    }

    $uploadDirectory = __DIR__ . '/../assets/uploads/products/';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('The product image folder is not writable.');
    }

    $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
    if (!move_uploaded_file($temporaryPath, $uploadDirectory . $fileName)) {
        throw new RuntimeException('The image could not be saved.');
    }

    return 'assets/uploads/products/' . $fileName;
}

function remove_product_image(?string $imagePath): void
{
    if ($imagePath === null || !str_starts_with($imagePath, 'assets/uploads/products/')) {
        return;
    }

    $fileName = basename($imagePath);
    if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $fileName)) {
        return;
    }

    $fullPath = __DIR__ . '/../assets/uploads/products/' . $fileName;
    if (is_file($fullPath)) {
        unlink($fullPath);
    }
}

$categoriesStatement = $pdo->prepare('SELECT id, name FROM categories ORDER BY name');
$categoriesStatement->execute();
$categories = $categoriesStatement->fetchAll();
$formError = '';
$formValues = [
    'name' => '',
    'brand' => '',
    'category_id' => '',
    'description' => '',
    'specifications' => '',
    'price' => '',
    'stock' => '0',
];
$editingProduct = null;
$requestedEditId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editProductId = $requestedEditId ?: null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $postedProductId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

    if ($action === 'delete' && $postedProductId) {
        $imageStatement = $pdo->prepare('SELECT image_path FROM products WHERE id = :product_id');
        $imageStatement->execute(['product_id' => $postedProductId]);
        $imagePath = $imageStatement->fetchColumn();

        try {
            $deleteStatement = $pdo->prepare('DELETE FROM products WHERE id = :product_id');
            $deleteStatement->execute(['product_id' => $postedProductId]);

            if ($deleteStatement->rowCount() > 0) {
                remove_product_image($imagePath === false ? null : $imagePath);
                set_flash('Product removed from the catalog.', 'success');
            } else {
                set_flash('That product could not be found.', 'warning');
            }
        } catch (PDOException $exception) {
            set_flash('This product is part of an order and cannot be deleted.', 'warning');
        }

        redirect('products.php');
    }

    if ($action === 'create' || ($action === 'update' && $postedProductId)) {
        $editProductId = $action === 'update' ? $postedProductId : null;
        $formValues = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'brand' => trim((string) ($_POST['brand'] ?? '')),
            'category_id' => (string) ($_POST['category_id'] ?? ''),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'specifications' => trim((string) ($_POST['specifications'] ?? '')),
            'price' => trim((string) ($_POST['price'] ?? '')),
            'stock' => trim((string) ($_POST['stock'] ?? '')),
        ];

        $categoryId = filter_var($formValues['category_id'], FILTER_VALIDATE_INT);
        $stock = filter_var($formValues['stock'], FILTER_VALIDATE_INT);
        $validPrice = preg_match('/^\d{1,10}(\.\d{1,2})?$/D', $formValues['price']) === 1;
        $categoryCheck = $pdo->prepare('SELECT id FROM categories WHERE id = :category_id');
        $categoryCheck->execute(['category_id' => $categoryId ?: 0]);
        $categoryExists = $categoryCheck->fetchColumn() !== false;

        if ($formValues['name'] === '' || mb_strlen($formValues['name']) > 180) {
            $formError = 'Enter a product name no longer than 180 characters.';
        } elseif ($formValues['brand'] === '' || mb_strlen($formValues['brand']) > 100) {
            $formError = 'Enter a brand no longer than 100 characters.';
        } elseif (!$categoryId || !$categoryExists) {
            $formError = 'Choose a valid product category.';
        } elseif ($formValues['description'] === '' || mb_strlen($formValues['description']) > 10000) {
            $formError = 'Enter a product description under 10,000 characters.';
        } elseif ($formValues['specifications'] === '' || mb_strlen($formValues['specifications']) > 8000) {
            $formError = 'Enter technical specifications under 8,000 characters.';
        } elseif (!$validPrice) {
            $formError = 'Enter a price with up to two decimal places.';
        } elseif ($stock === false || $stock < 0 || $stock > 2147483647) {
            $formError = 'Enter a valid non-negative stock count.';
        }

        $existingImagePath = null;
        if ($formError === '' && $action === 'update') {
            $existingProductStatement = $pdo->prepare('SELECT image_path FROM products WHERE id = :product_id');
            $existingProductStatement->execute(['product_id' => $postedProductId]);
            $existingImagePath = $existingProductStatement->fetchColumn();
            if ($existingImagePath === false) {
                $formError = 'That product could not be found.';
            }
        }

        $newImagePath = null;
        if ($formError === '') {
            try {
                $newImagePath = store_product_image($_FILES['image'] ?? []);
                $imagePath = $newImagePath ?? ($existingImagePath === false ? null : $existingImagePath);

                if ($action === 'create') {
                    $saveStatement = $pdo->prepare(
                        'INSERT INTO products (category_id, name, brand, description, specifications, price, stock, image_path)
                         VALUES (:category_id, :name, :brand, :description, :specifications, :price, :stock, :image_path)'
                    );
                    $saveStatement->execute([
                        'category_id' => $categoryId,
                        'name' => $formValues['name'],
                        'brand' => $formValues['brand'],
                        'description' => $formValues['description'],
                        'specifications' => $formValues['specifications'],
                        'price' => $formValues['price'],
                        'stock' => $stock,
                        'image_path' => $imagePath,
                    ]);
                    set_flash('Product added to the catalog.', 'success');
                } else {
                    $saveStatement = $pdo->prepare(
                        'UPDATE products
                         SET category_id = :category_id, name = :name, brand = :brand,
                             description = :description, specifications = :specifications,
                             price = :price, stock = :stock, image_path = :image_path
                         WHERE id = :product_id'
                    );
                    $saveStatement->execute([
                        'category_id' => $categoryId,
                        'name' => $formValues['name'],
                        'brand' => $formValues['brand'],
                        'description' => $formValues['description'],
                        'specifications' => $formValues['specifications'],
                        'price' => $formValues['price'],
                        'stock' => $stock,
                        'image_path' => $imagePath,
                        'product_id' => $postedProductId,
                    ]);

                    if ($newImagePath !== null && is_string($existingImagePath)) {
                        remove_product_image($existingImagePath);
                    }
                    set_flash('Product details updated.', 'success');
                }

                redirect('products.php');
            } catch (Throwable $exception) {
                if ($newImagePath !== null) {
                    remove_product_image($newImagePath);
                }
                $formError = $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'The product could not be saved. Please check the values and try again.';
            }
        }
    } elseif ($action !== 'delete') {
        $formError = 'Choose a valid product action.';
    }
}

if ($editProductId !== null) {
    $editingStatement = $pdo->prepare('SELECT * FROM products WHERE id = :product_id');
    $editingStatement->execute(['product_id' => $editProductId]);
    $editingProduct = $editingStatement->fetch();

    if (!$editingProduct) {
        set_flash('That product could not be found.', 'warning');
        redirect('products.php');
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $formValues = [
            'name' => $editingProduct['name'],
            'brand' => $editingProduct['brand'],
            'category_id' => (string) $editingProduct['category_id'],
            'description' => $editingProduct['description'],
            'specifications' => $editingProduct['specifications'],
            'price' => (string) $editingProduct['price'],
            'stock' => (string) $editingProduct['stock'],
        ];
    }
}

$productsStatement = $pdo->prepare(
    'SELECT p.id, p.name, p.brand, p.price, p.stock, p.image_path, c.name AS category_name
     FROM products p
     JOIN categories c ON c.id = p.category_id
     ORDER BY p.name'
);
$productsStatement->execute();
$products = $productsStatement->fetchAll();

$pageTitle = 'Products';
require __DIR__ . '/../includes/admin_header.php';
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
                <?php if ($formError !== ''): ?><div class="alert alert-danger" role="alert"><?= e($formError) ?></div><?php endif; ?>
                <?php if ($editingProduct && $editingProduct['image_path']): ?>
                    <img class="rounded mb-3" src="../<?= e($editingProduct['image_path']) ?>" alt="<?= e($editingProduct['name']) ?>" width="120" height="90" style="object-fit: cover">
                <?php endif; ?>
                <form method="post" enctype="multipart/form-data">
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
                                    <option value="<?= (int) $category['id'] ?>" <?= (string) $category['id'] === $formValues['category_id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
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
                        <div class="col-sm-6 mb-3">
                            <label class="form-label" for="price">Price in PHP</label>
                            <input class="form-control" id="price" name="price" type="number" min="0" step="0.01" value="<?= e($formValues['price']) ?>" required>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <label class="form-label" for="stock">Stock count</label>
                            <input class="form-control" id="stock" name="stock" type="number" min="0" step="1" value="<?= e($formValues['stock']) ?>" required>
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
                        <thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="../<?= e(product_image($product['image_path'])) ?>" alt="" width="55" height="48" class="rounded object-fit-cover">
                                        <div><div class="fw-semibold"><?= e($product['name']) ?></div><div class="small text-secondary"><?= e($product['brand']) ?></div></div>
                                    </div>
                                </td>
                                <td><?= e($product['category_name']) ?></td>
                                <td><?= e(money($product['price'])) ?></td>
                                <td><span class="<?= (int) $product['stock'] <= 5 ? 'text-warning' : '' ?>"><?= (int) $product['stock'] ?></span></td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a class="btn btn-sm btn-outline-info" href="products.php?edit=<?= (int) $product['id'] ?>" aria-label="Edit <?= e($product['name']) ?>"><i class="bi bi-pencil"></i></a>
                                        <form method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                            <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete <?= e($product['name']) ?>"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($products === []): ?><tr><td colspan="5" class="text-center text-secondary py-4">No products have been added yet.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
