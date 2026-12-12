<?php
declare(strict_types=1);

require_once __DIR__ . '/../dao/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../pages/register.php');
}

verify_csrf();
$fullName = trim((string) ($_POST['full_name'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');
$passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');

$error = '';
if ($fullName === '' || mb_strlen($fullName) > 120) {
    $error = 'Enter a name no longer than 120 characters.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
    $error = 'Enter a valid email address.';
} elseif ($password !== $passwordConfirmation) {
    $error = 'The password confirmation does not match.';
} elseif (!preg_match('/^(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])[A-Za-z0-9]{5,20}$/', $password)) {
    // Lab 3 complexity rule: 1 uppercase, 1 lowercase, 1 number, no special chars/spaces, 5-20 chars.
    $error = 'Password must be 5-20 characters with at least 1 uppercase, 1 lowercase and 1 number, and no spaces or special characters.';
} else {
    try {
        (new UserDAO($db))->create($fullName, $email, password_hash($password, PASSWORD_DEFAULT), 'customer');
        set_flash('Your account is ready. Sign in to start shopping.', 'success');
        redirect('../pages/login.php');
    } catch (PDOException $exception) {
        $error = $exception->getCode() === '23000'
            ? 'An account with that email address already exists.'
            : 'We could not create your account. Please try again.';
    }
}

stash_old(['full_name' => $fullName, 'email' => $email]);
set_flash($error, 'danger');
redirect('../pages/register.php');
