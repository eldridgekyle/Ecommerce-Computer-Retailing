<?php
declare(strict_types=1);

require_once __DIR__ . '/../dao/config.php';

if (current_user() !== null) {
    redirect(current_user()['role'] === 'admin' ? 'admin/dashboard.php' : 'marketplace.php');
}

$old = pull_old();
$fullName = (string) ($old['full_name'] ?? '');
$email = (string) ($old['email'] ?? '');

$pageTitle = 'Create an account';
require __DIR__ . '/header.php';
?>
<section class="container auth-shell">
    <div class="auth-card">
        <span class="eyebrow">Join the community</span>
        <h1 class="mt-2">Create your account</h1>
        <p class="text-secondary mb-4">Save time at checkout and follow your orders.</p>
        <form method="post" action="../process/registerprocess.php">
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
                <input class="form-control" id="password" name="password" type="password" minlength="5" maxlength="20"
                       pattern="(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])[A-Za-z0-9]{5,20}"
                       title="5-20 characters, at least 1 uppercase, 1 lowercase, 1 number; no spaces or special characters"
                       autocomplete="new-password" required aria-describedby="pwd-requirements">
                <div class="form-text text-secondary" id="pwd-requirements">5–20 characters, at least 1 uppercase, 1 lowercase, and 1 number. No spaces or special characters.</div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password_confirmation">Confirm password</label>
                <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="5" maxlength="20" autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary w-100 rounded-pill py-2" type="submit">Create account</button>
        </form>
        <p class="text-secondary text-center mt-4 mb-0">Already registered? <a href="login.php">Sign in</a></p>
    </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
