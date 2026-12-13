<?php
/**
 * Admin sign-in.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

if (admin_signed_in()) {
    redirect('admin/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    if (!csrf_valid()) {
        $error = 'Your session has expired. Please try again.';
    } elseif (!is_spam() && is_string($password) && password_verify($password, ADMIN_PASSWORD_HASH)) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        $_SESSION['csrf']  = bin2hex(random_bytes(32));
        redirect('admin/index.php');
    } else {
        sleep(1);                           // slows down guessing
        $error = 'This password is not correct.';
    }
}

admin_header('Sign in');
?>
<div class="admin-login">
    <?= logo('logo-mark') ?>
    <h1 class="h2">The office</h1>
    <form method="post" novalidate>
        <?= form_guard() ?>
        <?= field(['name' => 'password', 'label' => 'Password', 'type' => 'password', 'required' => true, 'error' => $error, 'attrs' => ['autocomplete' => 'current-password', 'autofocus' => 'autofocus']]) ?>
        <button type="submit" class="btn btn--primary btn--wide">Sign In</button>
    </form>
</div>
<?php
admin_footer();
