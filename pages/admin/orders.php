<?php
declare(strict_types=1);

require_once __DIR__ . '/../../dao/config.php';
require_role('admin');

$orderStatuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
$orders = (new OrderDAO($db))->allWithItems();

$pageTitle = 'Orders';
require __DIR__ . '/../admin_header.php';
?>
<section class="container py-5">
    <div class="section-heading">
        <span class="eyebrow">Customer activity</span>
        <h1 class="mt-2">Orders</h1>
        <p>Review order details and keep customers updated on delivery progress.</p>
    </div>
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
                        <form method="post" action="../../process/orderprocess.php" class="d-flex flex-wrap gap-2 align-items-center">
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
<?php require __DIR__ . '/../admin_footer.php'; ?>
