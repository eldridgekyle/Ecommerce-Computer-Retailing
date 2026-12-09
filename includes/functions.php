<?php
declare(strict_types=1);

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
        redirect('login.php');
    }
}

function require_role(string $requiredRole): void
{
    if (current_user() === null) {
        set_flash('Please sign in to continue.', 'warning');
        redirect('../login.php');
    }

    if ((current_user()['role'] ?? '') !== $requiredRole) {
        set_flash('You do not have access to that page.', 'danger');
        redirect('../index.php');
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
        return 'assets/images/product-placeholder.svg';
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
