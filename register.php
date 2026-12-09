<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (current_user() !== null) {
    redirect(current_user()['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php');
}

$fullName = '';
$email = '';
$registrationError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');

    if ($fullName === '' || mb_strlen($fullName) > 120) {
        $registrationError = 'Enter a name no longer than 120 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $registrationError = 'Enter a valid email address.';
    } elseif (mb_strlen($password) < 8) {
        $registrationError = 'Choose a password with at least 8 characters.';
    } elseif ($password !== $passwordConfirmation) {
        $registrationError = 'The password confirmation does not match.';
    } else {
        try {
            $userStatement = $pdo->prepare(
                'INSERT INTO users (full_name, email, password_hash, role)
                 VALUES (:full_name, :email, :password_hash, :role)'
            );
            $userStatement->execute([
                'full_name' => $fullName,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role' => 'customer',
            ]);
            set_flash('Your account is ready. Sign in to start shopping.', 'success');
            redirect('login.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $registrationError = 'An account with that email address already exists.';
            } else {
                $registrationError = 'We could not create your account. Please try again.';
            }
        }
    }
}

$pageTitle = 'Create an account';
require __DIR__ . '/includes/header.php';
?>
<section class="container auth-shell">
    <div class="auth-card">
        <span class="eyebrow">Join the community</span>
        <h1 class="mt-2">Create your account</h1>
        <p class="text-secondary mb-4">Save time at checkout and follow your orders.</p>
        <?php if ($registrationError !== ''): ?><div class="alert alert-danger" role="alert"><?= e($registrationError) ?></div><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="full_name">Full name</label>
                <input class="form-control" id="full_name" name="full_name" maxlength="120" value="<?= e($fullName) ?>" autocomplete="name" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="email">Email address</label>
                <input class="form-control" id="email" name="email" type="email" maxlength="190" value="<?= e($email) ?>" autocomplete="email" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password_confirmation">Confirm password</label>
                <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary w-100 rounded-pill py-2" type="submit">Create account</button>
        </form>
        <p class="text-secondary text-center mt-4 mb-0">Already registered? <a href="login.php">Sign in</a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
