<?php
declare(strict_types=1);

require_once __DIR__ . '/../dao/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../pages/login.php');
}

verify_csrf();
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');

$users = new UserDAO($db);
$user = $users->findByEmail($email);

if ($user && password_verify($password, $user['password_hash'])) {
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'full_name' => $user['full_name'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
    set_flash('Welcome back, ' . $user['full_name'] . '.', 'success');
    redirect($user['role'] === 'admin' ? '../pages/admin/dashboard.php' : '../pages/marketplace.php');
}

stash_old(['email' => $email]);
set_flash('The email or password is incorrect.', 'danger');
redirect('../pages/login.php');
