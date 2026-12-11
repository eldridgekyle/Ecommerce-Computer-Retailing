<?php
declare(strict_types=1);

require_once __DIR__ . '/../dao/config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../pages/dashboard.php');
}

verify_csrf();
$userId = (int) current_user()['id'];
$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT) ?: null;
$products = new ProductDAO($db);
$categories = new CategoryDAO($db);

[$values, $error, $categoryId, $stock] = validate_product_input($_POST, $categories);

$existingImagePath = null;
if ($error === '' && $productId !== null) {
    $existing = $products->findOwnedById($productId, $userId);
    if (!$existing) {
        $error = 'That item could not be found.';
    } else {
        $existingImagePath = $existing['image_path'];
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

        if ($productId === null) {
            $data['user_id'] = $userId;
            $products->create($data);
            set_flash('Item added to the catalog.', 'success');
        } else {
            $products->updateOwned($productId, $userId, $data);
            if ($newImagePath !== null) {
                remove_product_image($existingImagePath);
            }
            set_flash('Item details updated.', 'success');
        }

        redirect('../pages/dashboard.php');
    } catch (Throwable $exception) {
        if ($newImagePath !== null) {
            remove_product_image($newImagePath);
        }
        $error = $exception instanceof RuntimeException
            ? $exception->getMessage()
            : 'The item could not be saved. Please try again.';
    }
}

stash_old($values + ['product_id' => $productId]);
set_flash($error, 'danger');
redirect($productId !== null ? '../pages/item_form.php?edit=' . $productId : '../pages/item_form.php');
