<?php
$pageTitle = $pageTitle ?? 'Computer parts, chosen with care';
$signedInUser = current_user();
$flashMessage = take_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#07111f">
    <title><?= e($pageTitle) ?> · SiliconVault</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark site-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand brand-mark" href="index.php"><span class="brand-symbol"><i class="bi bi-cpu-fill"></i></span> SiliconVault</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#siteNavigation" aria-controls="siteNavigation" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="siteNavigation">
            <form class="nav-search mx-lg-auto my-3 my-lg-0" action="index.php" method="get">
                <i class="bi bi-search"></i>
                <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" aria-label="Search products" placeholder="Search processors, GPUs, memory...">
            </form>
            <div class="navbar-nav align-items-lg-center gap-lg-2">
                <a class="nav-link" href="index.php#catalog">Shop</a>
                <a class="nav-link cart-link" href="cart.php"><i class="bi bi-bag"></i> Cart <span class="cart-count"><?= cart_count() ?></span></a>
                <?php if ($signedInUser !== null && $signedInUser['role'] === 'admin'): ?>
                    <a class="nav-link" href="admin/dashboard.php">Admin</a>
                <?php elseif ($signedInUser !== null): ?>
                    <a class="nav-link" href="my_orders.php">My orders</a>
                <?php endif; ?>
                <?php if ($signedInUser !== null): ?>
                    <form action="logout.php" method="post" class="ms-lg-1">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-outline-light rounded-pill px-3" type="submit">Sign out</button>
                    </form>
                <?php else: ?>
                    <a class="nav-link" href="login.php">Sign in</a>
                    <a class="btn btn-sm btn-gradient rounded-pill px-3" href="register.php">Create account</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main>
<?php if ($flashMessage !== null): ?>
    <div class="container pt-3">
        <div class="alert alert-<?= e($flashMessage['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flashMessage['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    </div>
<?php endif; ?>
