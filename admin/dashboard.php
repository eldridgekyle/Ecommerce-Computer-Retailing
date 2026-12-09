<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$revenueStatement = $pdo->prepare(
    "SELECT COALESCE(SUM(oi.quantity * oi.unit_price), 0)
     FROM orders o
     JOIN order_items oi ON oi.order_id = o.id
     WHERE o.status <> 'Cancelled'"
);
$revenueStatement->execute();
$totalRevenue = $revenueStatement->fetchColumn();

$orderCountStatement = $pdo->prepare('SELECT COUNT(*) FROM orders');
$orderCountStatement->execute();
$totalOrders = (int) $orderCountStatement->fetchColumn();

$lowStockStatement = $pdo->prepare('SELECT COUNT(*) FROM products WHERE stock <= :stock_limit');
$lowStockStatement->execute(['stock_limit' => 5]);
$lowStockCount = (int) $lowStockStatement->fetchColumn();

$recentOrdersStatement = $pdo->prepare(
    'SELECT o.id, o.created_at, o.status, o.payment_method, u.full_name,
            COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS order_total
     FROM orders o
     JOIN users u ON u.id = o.user_id
     LEFT JOIN order_items oi ON oi.order_id = o.id
     GROUP BY o.id, o.created_at, o.status, o.payment_method, u.full_name
     ORDER BY o.created_at DESC, o.id DESC
     LIMIT 8'
);
$recentOrdersStatement->execute();
$recentOrders = $recentOrdersStatement->fetchAll();

$pageTitle = 'Dashboard';
require __DIR__ . '/../includes/admin_header.php';
?>
<section class="container py-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
        <div>
            <span class="eyebrow">Store overview</span>
            <h1 class="mt-2 mb-0">Dashboard</h1>
        </div>
        <a class="btn btn-outline-info rounded-pill px-3" href="products.php"><i class="bi bi-plus-lg me-1"></i> Manage inventory</a>
    </div>

    <div class="row g-3 mb-5">
        <div class="col-sm-6 col-xl-3">
            <div class="metric-card">
                <div class="d-flex justify-content-between"><span class="metric-label">Revenue</span><span class="metric-icon"><i class="bi bi-currency-exchange"></i></span></div>
                <div class="metric-value"><?= e(money($totalRevenue)) ?></div>
                <div class="small text-secondary mt-2">Excludes cancelled orders</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="metric-card">
                <div class="d-flex justify-content-between"><span class="metric-label">Total orders</span><span class="metric-icon"><i class="bi bi-receipt"></i></span></div>
                <div class="metric-value"><?= $totalOrders ?></div>
                <div class="small text-secondary mt-2">Orders placed by customers</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="metric-card">
                <div class="d-flex justify-content-between"><span class="metric-label">Low-stock products</span><span class="metric-icon"><i class="bi bi-exclamation-triangle"></i></span></div>
                <div class="metric-value"><?= $lowStockCount ?></div>
                <div class="small text-secondary mt-2">Stock at or below 5 units</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="metric-card">
                <div class="d-flex justify-content-between"><span class="metric-label">Categories</span><span class="metric-icon"><i class="bi bi-grid"></i></span></div>
                <div class="metric-value">6</div>
                <div class="small text-secondary mt-2">Hardware departments</div>
            </div>
        </div>
    </div>

    <div class="section-heading d-flex justify-content-between align-items-end">
        <div><span class="eyebrow">Latest activity</span><h2 class="mt-2">Recent orders</h2></div>
        <a class="text-decoration-none" href="orders.php">View all <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="surface-card p-2 p-md-3">
        <?php if ($recentOrders === []): ?>
            <div class="empty-state border-0"><i class="bi bi-inbox"></i><h3>No orders yet</h3><p class="text-secondary mb-0">New customer orders will appear here.</p></div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Payment</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentOrders as $order): ?>
                        <tr>
                            <td class="fw-semibold">#<?= (int) $order['id'] ?></td>
                            <td><?= e($order['full_name']) ?></td>
                            <td><?= e(date('M j, Y', strtotime($order['created_at']))) ?></td>
                            <td><?= e($order['payment_method']) ?></td>
                            <td><?= e(money($order['order_total'])) ?></td>
                            <td><span class="badge rounded-pill <?= e(status_class($order['status'])) ?>"><?= e($order['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
