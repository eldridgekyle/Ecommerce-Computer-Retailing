<?php
declare(strict_types=1);

require_once __DIR__ . '/../dao/config.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../pages/admin/products.php');
}

verify_csrf();
$action = (string) ($_POST['action'] ?? '');
$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT) ?: null;
$products = new ProductDAO($db);
$categories = new CategoryDAO($db);

if ($action === 'delete' && $productId) {
    $imagePath = $products->imagePathOf($productId);

    try {
        if ($products->delete($productId) > 0) {
            remove_product_image($imagePath);
            set_flash('Product removed from the catalog.', 'success');
        } else {
            set_flash('That product could not be found.', 'warning');
        }
    } catch (PDOException $exception) {
        set_flash('This product is part of an order and cannot be deleted.', 'warning');
    }

    redirect('../pages/admin/products.php');
}

if ($action !== 'create' && $action !== 'update') {
    set_flash('Choose a valid product action.', 'warning');
    redirect('../pages/admin/products.php');
}

[$values, $error, $categoryId, $stock] = validate_product_input($_POST, $categories);

$existingImagePath = null;
if ($error === '' && $action === 'update') {
    if (!$productId) {
        $error = 'That product could not be found.';
    } else {
        $existingImagePath = $products->imagePathOf($productId);
        if ($existingImagePath === null && $products->find($productId) === null) {
            $error = 'That product could not be found.';
        }
    }
}

$newImagePath = null;
if ($error === '') {
    try {
        $newImagePath = store_product_image($_FILES['image'] ?? []);
        $data = [
            'category_id' => $categoryId,
            'name' => $values['name'],
            'brand' => $values['brand'],
            'description' => $values['description'],
            'specifications' => $values['specifications'],
            'price' => $values['price'],
            'stock' => $stock,
            'status' => $values['status'],
            'image_path' => $newImagePath ?? $existingImagePath,
        ];

        if ($action === 'create') {
            $data['user_id'] = (int) current_user()['id'];
            $products->create($data);
            set_flash('Product added to the catalog.', 'success');
        } else {
            $products->update($productId, $data);
            if ($newImagePath !== null) {
                remove_product_image($existingImagePath);
            }
            set_flash('Product details updated.', 'success');
        }

        redirect('../pages/admin/products.php');
    } catch (Throwable $exception) {
        if ($newImagePath !== null) {
            remove_product_image($newImagePath);
        }
        $error = $exception instanceof RuntimeException
            ? $exception->getMessage()
            : 'The product could not be saved. Please check the values and try again.';
    }
}

stash_old($values + ['product_id' => $productId]);
set_flash($error, 'danger');
redirect($action === 'update' && $productId ? '../pages/admin/products.php?edit=' . $productId : '../pages/admin/products.php');
