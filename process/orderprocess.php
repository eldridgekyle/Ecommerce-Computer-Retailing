<?php
declare(strict_types=1);

require_once __DIR__ . '/../dao/config.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../pages/admin/orders.php');
}

verify_csrf();
$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
$newStatus = (string) ($_POST['status'] ?? '');
$orderStatuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];

if (!$orderId || !in_array($newStatus, $orderStatuses, true)) {
    set_flash('Choose a valid order and status.', 'warning');
    redirect('../pages/admin/orders.php');
}

try {
    (new OrderDAO($db))->setStatus($orderId, $newStatus);
    set_flash('Order #' . $orderId . ' status updated to ' . $newStatus . '.', 'success');
} catch (Throwable $exception) {
    set_flash(
        $exception instanceof RuntimeException ? $exception->getMessage() : 'The order status could not be updated.',
        'warning'
    );
}

redirect('../pages/admin/orders.php');
