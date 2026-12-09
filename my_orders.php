<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login();

if ((current_user()['role'] ?? '') !== 'customer') {
    set_flash('Order history is available to customer accounts.', 'info');
    redirect('admin/orders.php');
}

$orderStatement = $pdo->prepare(
    'SELECT o.id, o.shipping_address, o.payment_method, o.status, o.created_at,
            oi.product_name, oi.quantity, oi.unit_price
     FROM orders o
     LEFT JOIN order_items oi ON oi.order_id = o.id
     WHERE o.user_id = :user_id
     ORDER BY o.created_at DESC, o.id DESC, oi.id'
);
$orderStatement->execute(['user_id' => (int) current_user()['id']]);
$orders = [];

foreach ($orderStatement->fetchAll() as $row) {
    $orderId = (int) $row['id'];
    if (!isset($orders[$orderId])) {
        $orders[$orderId] = [
            'id' => $orderId,
            'payment_method' => $row['payment_method'],
            'status' => $row['status'],
            'created_at' => $row['created_at'],
            'items' => [],
            'total' => 0.0,
        ];
    }

    if ($row['product_name'] !== null) {
        $orders[$orderId]['items'][] = $row['product_name'] . ' × ' . (int) $row['quantity'];
        $orders[$orderId]['total'] += (float) $row['unit_price'] * (int) $row['quantity'];
    }
}

$pageTitle = 'My orders';
require __DIR__ . '/includes/header.php';
?>
<section class="container py-5">
    <div class="section-heading">
        <span class="eyebrow">Your purchases</span>
        <h1 class="mt-2">Order history</h1>
        <p>Check the items and status for each of your orders.</p>
    </div>
    <?php if ($orders === []): ?>
        <div class="empty-state">
            <i class="bi bi-receipt"></i>
            <h2>No orders yet</h2>
            <p class="text-secondary">When you place an order, its details will appear here.</p>
            <a class="btn btn-primary rounded-pill px-4" href="index.php">Browse parts</a>
        </div>
    <?php else: ?>
        <div class="surface-card p-2 p-md-3">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td class="fw-semibold">#<?= (int) $order['id'] ?></td>
                            <td><?= e(date('M j, Y', strtotime($order['created_at']))) ?></td>
                            <td>
                                <ul class="mb-0 ps-3">
                                    <?php foreach ($order['items'] as $itemName): ?><li><?= e($itemName) ?></li><?php endforeach; ?>
                                </ul>
                            </td>
                            <td class="fw-semibold"><?= e(money($order['total'])) ?></td>
                            <td><?= e($order['payment_method']) ?></td>
                            <td><span class="badge rounded-pill <?= e(status_class($order['status'])) ?>"><?= e($order['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
