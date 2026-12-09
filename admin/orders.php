<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$orderStatuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
$updateMessage = '';
$updateMessageType = 'warning';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
    $newStatus = (string) ($_POST['status'] ?? '');

    if (!$orderId || !in_array($newStatus, $orderStatuses, true)) {
        $updateMessage = 'Choose a valid order and status.';
    } else {
        try {
            $pdo->beginTransaction();
            $orderLockStatement = $pdo->prepare('SELECT status FROM orders WHERE id = :order_id FOR UPDATE');
            $orderLockStatement->execute(['order_id' => $orderId]);
            $oldStatus = $orderLockStatement->fetchColumn();

            if ($oldStatus === false) {
                throw new RuntimeException('That order could not be found.');
            }

            if ($oldStatus !== $newStatus && $newStatus === 'Cancelled') {
                $itemStatement = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = :order_id');
                $itemStatement->execute(['order_id' => $orderId]);
                $restoreStockStatement = $pdo->prepare('UPDATE products SET stock = stock + :quantity WHERE id = :product_id');

                foreach ($itemStatement->fetchAll() as $item) {
                    $restoreStockStatement->execute([
                        'quantity' => (int) $item['quantity'],
                        'product_id' => (int) $item['product_id'],
                    ]);
                }
            } elseif ($oldStatus === 'Cancelled' && $newStatus !== 'Cancelled') {
                $itemStatement = $pdo->prepare(
                    'SELECT p.id AS product_id, p.stock, oi.quantity
                     FROM order_items oi
                     JOIN products p ON p.id = oi.product_id
                     WHERE oi.order_id = :order_id
                     ORDER BY p.id
                     FOR UPDATE'
                );
                $itemStatement->execute(['order_id' => $orderId]);
                $items = $itemStatement->fetchAll();

                foreach ($items as $item) {
                    if ((int) $item['stock'] < (int) $item['quantity']) {
                        throw new RuntimeException('Not enough stock is available to reopen this order.');
                    }
                }

                $decreaseStockStatement = $pdo->prepare('UPDATE products SET stock = stock - :quantity WHERE id = :product_id');
                foreach ($items as $item) {
                    $decreaseStockStatement->execute([
                        'quantity' => (int) $item['quantity'],
                        'product_id' => (int) $item['product_id'],
                    ]);
                }
            }

            $statusUpdateStatement = $pdo->prepare('UPDATE orders SET status = :status WHERE id = :order_id');
            $statusUpdateStatement->execute(['status' => $newStatus, 'order_id' => $orderId]);
            $pdo->commit();
            $updateMessage = 'Order #' . $orderId . ' status updated to ' . $newStatus . '.';
            $updateMessageType = 'success';
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $updateMessage = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'The order status could not be updated.';
        }
    }
}

$ordersStatement = $pdo->prepare(
    'SELECT o.id, o.user_id, o.shipping_address, o.payment_method, o.status, o.created_at,
            u.full_name, u.email,
            oi.id AS item_id, oi.product_name, oi.quantity, oi.unit_price
     FROM orders o
     JOIN users u ON u.id = o.user_id
     LEFT JOIN order_items oi ON oi.order_id = o.id
     ORDER BY o.created_at DESC, o.id DESC, oi.id'
);
$ordersStatement->execute();
$orders = [];

foreach ($ordersStatement->fetchAll() as $row) {
    $orderId = (int) $row['id'];
    if (!isset($orders[$orderId])) {
        $orders[$orderId] = [
            'id' => $orderId,
            'shipping_address' => $row['shipping_address'],
            'payment_method' => $row['payment_method'],
            'status' => $row['status'],
            'created_at' => $row['created_at'],
            'full_name' => $row['full_name'],
            'email' => $row['email'],
            'items' => [],
            'total' => 0.0,
        ];
    }

    if ($row['item_id'] !== null) {
        $orders[$orderId]['items'][] = [
            'name' => $row['product_name'],
            'quantity' => (int) $row['quantity'],
            'unit_price' => (float) $row['unit_price'],
        ];
        $orders[$orderId]['total'] += (float) $row['unit_price'] * (int) $row['quantity'];
    }
}

$pageTitle = 'Orders';
require __DIR__ . '/../includes/admin_header.php';
?>
<section class="container py-5">
    <div class="section-heading">
        <span class="eyebrow">Customer activity</span>
        <h1 class="mt-2">Orders</h1>
        <p>Review order details and keep customers updated on delivery progress.</p>
    </div>
    <?php if ($updateMessage !== ''): ?>
        <div class="alert alert-<?= e($updateMessageType) ?>" role="alert"><?= e($updateMessage) ?></div>
    <?php endif; ?>
    <?php if ($orders === []): ?>
        <div class="empty-state"><i class="bi bi-receipt"></i><h2>No orders to show</h2><p class="text-secondary mb-0">Customer orders will appear here after checkout.</p></div>
    <?php else: ?>
        <div class="d-grid gap-3">
            <?php foreach ($orders as $order): ?>
                <article class="surface-card p-4">
                    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <h2 class="h5 mb-0">Order #<?= (int) $order['id'] ?></h2>
                                <span class="badge rounded-pill <?= e(status_class($order['status'])) ?>"><?= e($order['status']) ?></span>
                            </div>
                            <div class="small text-secondary mt-2"><?= e($order['full_name']) ?> · <?= e($order['email']) ?> · <?= e(date('M j, Y g:i A', strtotime($order['created_at']))) ?></div>
                        </div>
                        <form method="post" class="d-flex flex-wrap gap-2 align-items-center">
                            <?= csrf_field() ?>
                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                            <label class="visually-hidden" for="status-<?= (int) $order['id'] ?>">Order status</label>
                            <select class="form-select form-select-sm" id="status-<?= (int) $order['id'] ?>" name="status">
                                <?php foreach ($orderStatuses as $orderStatus): ?>
                                    <option value="<?= e($orderStatus) ?>" <?= $order['status'] === $orderStatus ? 'selected' : '' ?>><?= e($orderStatus) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-sm btn-primary rounded-pill px-3" type="submit">Update</button>
                        </form>
                    </div>
                    <div class="row g-3 mt-2">
                        <div class="col-lg-7">
                            <div class="small text-uppercase text-secondary fw-bold mb-2">Items</div>
                            <ul class="list-unstyled mb-0">
                                <?php foreach ($order['items'] as $item): ?>
                                    <li class="d-flex justify-content-between gap-3 py-1">
                                        <span><?= e($item['name']) ?> <span class="text-secondary">× <?= (int) $item['quantity'] ?></span></span>
                                        <span><?= e(money($item['unit_price'] * $item['quantity'])) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <div class="d-flex justify-content-between border-top border-secondary border-opacity-25 pt-2 mt-2 fw-semibold">
                                <span>Order total</span><span><?= e(money($order['total'])) ?></span>
                            </div>
                        </div>
                        <div class="col-lg-5 small">
                            <div class="text-uppercase text-secondary fw-bold mb-2">Delivery</div>
                            <div class="text-light"><?= nl2br(e($order['shipping_address'])) ?></div>
                            <div class="text-secondary mt-2">Payment: <?= e($order['payment_method']) ?></div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
