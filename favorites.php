<?php
/**
 * Private Selection: saved cars, kept in the visitor's browser (localStorage)
 * and rendered by js/main.js from /api/cars.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$page = [
    'id'          => 'favorites',
    'title'       => t('Your Private Selection'),
    'description' => t('The automobiles you have saved from the Regency collection.'),
];
require __DIR__ . '/includes/header.php';
?>

<header class="page-head">
    <div class="container page-head__inner">
        <h1 class="h1"><?= e(t('Your Private Selection')) ?></h1>
        <p class="page-head__count" data-selection-count aria-live="polite"></p>
    </div>
</header>

<section class="container selection" data-selection>
    <noscript><p class="empty__title"><?= e(t('Please enable JavaScript to see the cars you have saved.')) ?></p></noscript>

    <div data-selection-filled hidden>
        <ul class="selection__list" data-selection-list></ul>
        <div class="selection__actions">
            <button type="button" class="btn btn--primary" data-selection-send><?= e(t('Send my selection to a consultant')) ?></button>
            <button type="button" class="text-btn" data-selection-clear><?= e(t('Clear selection')) ?></button>
        </div>
    </div>

    <div class="empty" data-selection-empty hidden>
        <p class="empty__title"><?= e(t('Your selection is empty.')) ?></p>
        <a class="btn btn--primary" href="<?= e(url('collection.php')) ?>"><?= e(t('Explore the Collection')) ?></a>
    </div>
</section>

<template id="selection-item">
    <li class="selected">
        <a class="selected__media" data-link tabindex="-1" aria-hidden="true"></a>
        <div class="selected__text">
            <p class="label" data-lot></p>
            <h2 class="selected__name"><a data-link data-name></a></h2>
            <p class="card__facts" data-facts></p>
        </div>
        <p class="selected__price" data-price></p>
        <button type="button" class="text-btn" data-remove><?= e(t('Remove')) ?></button>
    </li>
</template>

<?php require __DIR__ . '/includes/footer.php'; ?>
