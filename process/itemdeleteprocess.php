<?php
declare(strict_types=1);

require_once __DIR__ . '/../dao/config.php';
require_login();

$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$userId = (int) current_user()['id'];
$products = new ProductDAO($db);

if (!$productId) {
    set_flash('That item could not be found.', 'warning');
    redirect('../pages/dashboard.php');
}

$imagePath = $products->findOwnedById($productId, $userId)['image_path'] ?? null;

try {
    if ($products->deleteOwned($productId, $userId) > 0) {
        remove_product_image($imagePath);
        set_flash('Item removed from the catalog.', 'success');
    } else {
        set_flash('That item could not be found.', 'warning');
    }
} catch (PDOException $exception) {
    set_flash('This item is part of an order and cannot be deleted.', 'warning');
}

redirect('../pages/dashboard.php');
