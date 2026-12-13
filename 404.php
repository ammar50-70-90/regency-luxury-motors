<?php
/**
 * Not found. Also included by car.php when the id does not exist.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

http_response_code(404);

$page = [
    'id'          => 'not-found',
    'title'       => t('Not found'),
    'description' => t('This lot is not in our collection.'),
];
require __DIR__ . '/includes/header.php';
?>

<section class="container not-found">
    <p class="label"><?= e(t('Error 404')) ?></p>
    <h1 class="h1"><?= e(t('This lot is not in our collection.')) ?></h1>
    <p><?= e(t('It may have found its owner, or the address may be mistyped.')) ?></p>
    <a class="btn btn--primary" href="<?= e(url('collection.php')) ?>"><?= e(t('Return to the Collection')) ?></a>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
