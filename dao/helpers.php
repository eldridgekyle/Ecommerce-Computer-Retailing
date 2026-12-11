<?php
declare(strict_types=1);

// Session bootstrap + shared helpers. Required by dao/config.php, which every
// page and process file loads first (the oopcrud pattern).

$isSecureConnection = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params([
    'httponly' => true,
    'secure' => $isSecureConnection,
    'samesite' => 'Lax',
]);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function e(mixed $value): string
{
    if (!is_scalar($value) && $value !== null) {
        $value = '';
    }

    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}

// Relative prefix from the current script back to the project root
// (pages/* = '../', pages/admin/* = '../../', root index.php = '').
function site_prefix(): string
{
    $directory = trim((string) dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
    $depth = $directory === '' ? 0 : substr_count($directory, '/') + 1;

    return str_repeat('../', $depth);
}

function site_url(string $path): string
{
    return site_prefix() . ltrim($path, '/');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!is_string($submittedToken) || !hash_equals(csrf_token(), $submittedToken)) {
        http_response_code(403);
        exit('Your form session expired. Go back, reload the page, and try again.');
    }
}

function set_flash(string $message, string $type = 'info'): void
{
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

function take_flash(): ?array
{
    if (!isset($_SESSION['flash_message'])) {
        return null;
    }

    $flash = [
        'message' => $_SESSION['flash_message'],
        'type' => $_SESSION['flash_type'] ?? 'info',
    ];

    unset($_SESSION['flash_message'], $_SESSION['flash_type']);
    return $flash;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (current_user() === null) {
        set_flash('Please sign in to continue.', 'warning');
        redirect(site_url('pages/login.php'));
    }
}

function require_role(string $requiredRole): void
{
    if (current_user() === null) {
        set_flash('Please sign in to continue.', 'warning');
        redirect(site_url('pages/login.php'));
    }

    if ((current_user()['role'] ?? '') !== $requiredRole) {
        set_flash('You do not have access to that page.', 'danger');
        redirect(site_url('pages/marketplace.php'));
    }
}

function money(mixed $amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

function cart_count(): int
{
    $cart = $_SESSION['cart'] ?? [];
    $count = 0;

    if (!is_array($cart)) {
        return $count;
    }

    foreach ($cart as $quantity) {
        $count += max(0, (int) $quantity);
    }

    return $count;
}

function product_image(?string $imagePath): string
{
    if ($imagePath === null || $imagePath === '') {
        return 'img/product-placeholder.svg';
    }

    return $imagePath;
}

function status_class(string $status): string
{
    return match ($status) {
        'Pending' => 'text-bg-warning',
        'Processing' => 'text-bg-info',
        'Shipped' => 'text-bg-primary',
        'Delivered' => 'text-bg-success',
        'Cancelled' => 'text-bg-secondary',
        default => 'text-bg-light',
    };
}

// Validates and stores an uploaded product image under img/uploads/products/.
// Returns the web-relative path, or null when no file was submitted.
function store_product_image(array $uploadedFile): ?string
{
    if (($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (($uploadedFile['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image upload did not finish. Please try again.');
    }

    $temporaryPath = (string) ($uploadedFile['tmp_name'] ?? '');
    $fileSize = (int) ($uploadedFile['size'] ?? 0);

    if ($fileSize < 1 || $fileSize > 3 * 1024 * 1024 || !is_uploaded_file($temporaryPath)) {
        throw new RuntimeException('Choose an image under 3 MB and try again.');
    }

    $imageDetails = getimagesize($temporaryPath);
    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if ($imageDetails === false || !isset($allowedTypes[$mimeType])) {
        throw new RuntimeException('Use a valid JPG, PNG, or WebP image.');
    }

    $uploadDirectory = __DIR__ . '/../img/uploads/products/';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('The product image folder is not writable.');
    }

    $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
    if (!move_uploaded_file($temporaryPath, $uploadDirectory . $fileName)) {
        throw new RuntimeException('The image could not be saved.');
    }

    return 'img/uploads/products/' . $fileName;
}

function remove_product_image(?string $imagePath): void
{
    if ($imagePath === null || !str_starts_with($imagePath, 'img/uploads/products/')) {
        return;
    }

    $fileName = basename($imagePath);
    if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $fileName)) {
        return;
    }

    $fullPath = __DIR__ . '/../img/uploads/products/' . $fileName;
    if (is_file($fullPath)) {
        unlink($fullPath);
    }
}

function stash_old(array $data): void
{
    $_SESSION['old_input'] = $data;
}

function pull_old(): ?array
{
    $old = $_SESSION['old_input'] ?? null;
    unset($_SESSION['old_input']);

    return is_array($old) ? $old : null;
}

// Validates product fields posted by the item/admin forms. Returns
// [values, error|null, categoryId, stock]; error is '' when valid.
function validate_product_input(array $post, CategoryDAO $categories): array
{
    $values = [
        'name' => trim((string) ($post['name'] ?? '')),
        'brand' => trim((string) ($post['brand'] ?? '')),
        'category_id' => (string) ($post['category_id'] ?? ''),
        'description' => trim((string) ($post['description'] ?? '')),
        'specifications' => trim((string) ($post['specifications'] ?? '')),
        'price' => trim((string) ($post['price'] ?? '')),
        'stock' => trim((string) ($post['stock'] ?? '0')),
        'status' => (string) ($post['status'] ?? 'Available'),
    ];

    $categoryId = filter_var($values['category_id'], FILTER_VALIDATE_INT);
    $stock = filter_var($values['stock'], FILTER_VALIDATE_INT);
    $validPrice = preg_match('/^\d{1,10}(\.\d{1,2})?$/D', $values['price']) === 1;

    $error = '';
    if ($values['name'] === '' || mb_strlen($values['name']) > 180) {
        $error = 'Enter a product name no longer than 180 characters.';
    } elseif ($values['brand'] === '' || mb_strlen($values['brand']) > 100) {
        $error = 'Enter a brand no longer than 100 characters.';
    } elseif (!$categoryId || !$categories->exists($categoryId)) {
        $error = 'Choose a valid product category.';
    } elseif ($values['description'] === '' || mb_strlen($values['description']) > 10000) {
        $error = 'Enter a product description under 10,000 characters.';
    } elseif ($values['specifications'] === '' || mb_strlen($values['specifications']) > 8000) {
        $error = 'Enter technical specifications under 8,000 characters.';
    } elseif (!$validPrice) {
        $error = 'Enter a price with up to two decimal places.';
    } elseif ($stock === false || $stock < 0 || $stock > 2147483647) {
        $error = 'Enter a valid non-negative stock count.';
    } elseif (!in_array($values['status'], ['Available', 'Sold'], true)) {
        $error = 'Choose a valid item status.';
    }

    return [$values, $error, $categoryId, $stock];
}
