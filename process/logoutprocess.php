<?php
declare(strict_types=1);

require_once __DIR__ . '/../dao/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Use the sign out button to end your session.');
}

verify_csrf();
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $cookieOptions = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $cookieOptions['path'],
        'domain' => $cookieOptions['domain'],
        'secure' => $cookieOptions['secure'],
        'httponly' => $cookieOptions['httponly'],
        'samesite' => $cookieOptions['samesite'] ?? 'Lax',
    ]);
}

session_destroy();
redirect('../pages/login.php');
