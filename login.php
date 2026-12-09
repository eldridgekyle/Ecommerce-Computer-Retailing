<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (current_user() !== null) {
    redirect(current_user()['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php');
}

$email = '';
$loginError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    $userStatement = $pdo->prepare(
        'SELECT id, full_name, email, password_hash, role
         FROM users
         WHERE email = :email
         LIMIT 1'
    );
    $userStatement->execute(['email' => $email]);
    $user = $userStatement->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        set_flash('Welcome back, ' . $user['full_name'] . '.', 'success');
        redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php');
    }

    $loginError = 'The email or password is incorrect.';
}

$pageTitle = 'Sign in';
require __DIR__ . '/includes/header.php';
?>
<section class="container auth-shell">
    <div class="auth-card">
        <span class="eyebrow">Welcome back</span>
        <h1 class="mt-2">Sign in to SiliconVault</h1>
        <p class="text-secondary mb-4">Manage your account and keep your build moving.</p>
        <?php if ($loginError !== ''): ?><div class="alert alert-danger" role="alert"><?= e($loginError) ?></div><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="email">Email address</label>
                <input class="form-control" id="email" name="email" type="email" maxlength="190" value="<?= e($email) ?>" autocomplete="email" required>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary w-100 rounded-pill py-2" type="submit">Sign in</button>
        </form>
        <p class="text-secondary text-center mt-4 mb-0">New to the shop? <a href="register.php">Create an account</a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
