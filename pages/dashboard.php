<?php
declare(strict_types=1);

require_once __DIR__ . '/../dao/config.php';
require_login();

$user = current_user();
$items = (new ProductDAO($db))->byUser((int) $user['id']);

$pageTitle = 'My posted items';
require __DIR__ . '/header.php';
?>
<section class="container py-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
        <div>
            <span class="eyebrow">Seller dashboard</span>
            <h1 class="mt-2 mb-0">Welcome, <?= e($user['full_name']) ?></h1>
            <p class="text-secondary mb-0">Manage the items you have posted to the marketplace.</p>
        </div>
        <a class="btn btn-primary rounded-pill px-4" href="item_form.php"><i class="bi bi-plus-lg me-1"></i> Add Item</a>
    </div>

    <div class="surface-card p-2 p-md-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>ID</th><th>Category</th><th>Description</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td class="fw-semibold"><?= (int) $item['id'] ?></td>
                        <td><?= e($item['category_name']) ?></td>
                        <td>
                            <div class="fw-semibold"><?= e($item['name']) ?></div>
                            <div class="small text-secondary"><?= e($item['brand']) ?> — <?= e($item['description']) ?></div>
                        </td>
                        <td><?= e(money($item['price'])) ?></td>
                        <td><?= (int) $item['stock'] ?></td>
                        <td><span class="badge rounded-pill <?= $item['status'] === 'Available' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= e($item['status']) ?></span></td>
                        <td>
                            <div class="d-flex gap-2">
                                <a class="btn btn-sm btn-outline-info" href="item_form.php?edit=<?= (int) $item['id'] ?>" aria-label="Edit <?= e($item['name']) ?>"><i class="bi bi-pencil"></i></a>
                                <a class="btn btn-sm btn-outline-danger" href="../process/itemdeleteprocess.php?id=<?= (int) $item['id'] ?>" onclick="return confirm('Do you really want to remove this item?');" aria-label="Remove <?= e($item['name']) ?>"><i class="bi bi-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($items === []): ?>
                    <tr><td colspan="7" class="text-center text-secondary py-4">You have not posted any items yet. Use “Add Item” to list your first part.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
