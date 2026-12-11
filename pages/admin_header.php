<?php
$pageTitle = $pageTitle ?? 'Admin panel';
$flashMessage = take_flash();
$root = site_prefix();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#07111f">
    <title><?= e($pageTitle) ?> · SiliconVault Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="<?= $root ?>bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= $root ?>bootstrap/icons/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= $root ?>assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark site-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand brand-mark" href="<?= $root ?>pages/admin/dashboard.php"><span class="brand-symbol"><i class="bi bi-cpu-fill"></i></span> SiliconVault <span class="admin-label">ADMIN</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavigation" aria-controls="adminNavigation" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNavigation">
            <div class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <a class="nav-link" href="<?= $root ?>pages/admin/dashboard.php">Dashboard</a>
                <a class="nav-link" href="<?= $root ?>pages/admin/products.php">Products</a>
                <a class="nav-link" href="<?= $root ?>pages/admin/orders.php">Orders</a>
                <a class="nav-link" href="<?= $root ?>pages/marketplace.php">View shop</a>
                <form action="<?= $root ?>process/logoutprocess.php" method="post" class="ms-lg-1">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm btn-outline-light rounded-pill px-3" type="submit">Sign out</button>
                </form>
            </div>
        </div>
    </div>
</nav>
<main class="admin-main">
<?php if ($flashMessage !== null): ?>
    <div class="container pt-3">
        <div class="alert alert-<?= e($flashMessage['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flashMessage['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    </div>
<?php endif; ?>
