<?php
/**
 * Shared by every page in /admin: sign-in guard, page frame, form helpers.
 */

declare(strict_types=1);

const ENGLISH_ONLY = true;                  // the admin panel is not translated, see lang()

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/components.php';

start_session();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

function admin_signed_in(): bool
{
    return ($_SESSION['admin'] ?? false) === true;
}

/** Every page except login.php calls this before anything else. */
function admin_guard(): void
{
    if (!admin_signed_in()) {
        redirect('admin/login.php');
    }
}

/** Remember a message for the next page and go there. */
function admin_done(string $path, string $message, bool $error = false): never
{
    flash('admin', [$message, $error]);
    redirect($path);
}

/** A small form with one button: the way every row action is sent. */
function admin_action(string $action, string $id, string $label, string $confirm = '', string $yes = 'Yes, delete'): string
{
    return '<form method="post"' . ($confirm === '' ? '' : ' data-confirm="' . e($confirm) . '" data-yes="' . e($yes) . '"') . '>'
        . '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'
        . '<input type="hidden" name="action" value="' . e($action) . '">'
        . '<input type="hidden" name="id" value="' . e($id) . '">'
        . '<button type="submit" class="text-btn">' . e($label) . '</button></form>';
}

function admin_header(string $title): void
{
    $notice = flash('admin');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title) ?> | <?= e(SITE_NAME) ?></title>
    <link rel="icon" href="<?= e(asset('assets/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&amp;family=Urbanist:wght@400;500;600&amp;display=swap">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <script src="<?= e(asset('js/theme.js')) ?>"></script>
</head>
<body class="admin">
<?php if (admin_signed_in()): ?>
<header class="admin-head">
    <div class="container">
        <a href="<?= e(url('admin/index.php')) ?>"><?= logo('logo', '', 'Regency Luxury Motors, dashboard') ?></a>
        <nav aria-label="Administration">
            <?= theme_toggle() ?>
            <a class="text-btn" href="<?= e(url()) ?>" target="_blank" rel="noopener">View site</a>
            <form action="<?= e(url('admin/logout.php')) ?>" method="post">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <button type="submit" class="text-btn">Log out</button>
            </form>
        </nav>
    </div>
</header>
<?php else: ?>
<?= theme_toggle('theme-toggle--corner') ?>
<?php endif; ?>
<main class="container">
    <?php if ($notice): ?>
        <p class="admin-notice<?= $notice[1] ? ' admin-notice--error' : '' ?>" role="status"><?= e($notice[0]) ?></p>
    <?php endif;
}

function admin_footer(): void
{
    ?>
</main>
<dialog class="admin-dialog" data-confirm-dialog aria-labelledby="confirm-text">
    <p class="h3" id="confirm-text" data-confirm-text></p>
    <div class="admin-dialog__actions">
        <button type="button" class="btn btn--primary" data-confirm-yes>Yes, delete</button>
        <button type="button" class="btn btn--secondary" data-confirm-no>No, go back</button>
    </div>
</dialog>
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</body>
</html>
    <?php
}
