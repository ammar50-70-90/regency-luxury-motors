<?php
/**
 * <head>, top bar, navigation and mobile menu.
 *
 * Each page sets $page before including this file:
 *   id          current section, marks the active navigation link
 *   title       browser title (the site name is added automatically)
 *   description meta description
 *   overlay     true when the header sits on top of a hero image
 *   image       optional share image, path from the project root
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/components.php';
require_once __DIR__ . '/customers.php';

lang();                                     // stores the chosen language in a cookie before any output
start_session();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

$page += ['id' => '', 'title' => '', 'description' => t(SITE_TAGLINE), 'overlay' => false, 'image' => 'assets/site/share.jpg'];

$navigation = [
    'collection' => ['Collection', 'collection.php'],
    'studio'     => ['3D Studio', 'studio.php'],
    'services'   => ['Services', 'services.php'],
    'about'      => ['The House', 'about.php'],
    'contact'    => ['Contact', 'contact.php'],
];
$title = $page['title'] === '' ? t('Regency Luxury Motors | Beirut') : $page['title'] . ' | ' . t(SITE_NAME);
?>
<!DOCTYPE html>
<html lang="<?= e(lang()) ?>" dir="<?= e(lang_dir()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e($page['description']) ?>">
    <meta name="theme-color" content="#F5F5F3">
    <meta property="og:title" content="<?= e($title) ?>">
    <meta property="og:description" content="<?= e($page['description']) ?>">
    <meta property="og:type" content="website">
    <meta property="og:image" content="<?= e(url($page['image'])) ?>">
    <?php foreach (array_keys(LANGUAGES) as $code): ?>
    <link rel="alternate" hreflang="<?= e($code) ?>" href="<?= e(lang_url($code)) ?>">
    <?php endforeach; ?>
    <link rel="icon" href="<?= e(asset('assets/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?<?= is_arabic() ? 'family=Alexandria:wght@400;500;600&amp;family=IBM+Plex+Sans+Arabic:wght@400;500;600;700' : 'family=Manrope:wght@400;500;600;700' ?>&amp;family=Urbanist:wght@400;500;600&amp;display=swap">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <script>document.documentElement.classList.add('js');</script>
    <script src="<?= e(asset('js/theme.js')) ?>"></script>
</head>
<body class="page-<?= e($page['id'] ?: 'plain') ?>" data-base="<?= e(BASE_PATH) ?>">

<a class="skip-link" href="#main"><?= e(t('Skip to content')) ?></a>

<header class="site-header<?= $page['overlay'] ? ' site-header--overlay' : '' ?>" data-header>
    <div class="topbar">
        <div class="container topbar__inner">
            <a href="<?= e(URL_MAPS) ?>" target="_blank" rel="noopener"><?= e(t(SITE_ADDRESS)) ?></a>
            <span class="topbar__hours"><?= e(t(SITE_HOURS)) ?></span>
            <a href="tel:<?= e(str_replace(' ', '', SITE_PHONE)) ?>" dir="ltr"><?= e(SITE_PHONE) ?></a>
        </div>
    </div>

    <div class="container nav">
        <a class="nav__logo" href="<?= e(url()) ?>" aria-label="<?= e(t('%s, home', t(SITE_NAME))) ?>">
            <?= logo('logo', 'nav__logo-full') ?>
            <?= logo('logo-mark', 'nav__logo-mark') ?>
        </a>

        <nav class="nav__links" aria-label="<?= e(t('Main')) ?>">
            <?php foreach ($navigation as $id => [$label, $path]): ?>
                <a href="<?= e(url($path)) ?>"<?= $page['id'] === $id ? ' aria-current="page"' : '' ?>><?= e(t($label)) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="nav__actions">
            <?= language_switch() ?>
            <?= theme_toggle() ?>
            <a class="nav__account" href="<?= e(url('account.php')) ?>" aria-label="<?= e(customer() ? t('My account') : t('Sign in or create an account')) ?>"<?= $page['id'] === 'account' ? ' aria-current="page"' : '' ?>><?= icon('user', 22) ?><span><?= e(customer() ? t('My account') : t('Sign in')) ?></span></a>
            <a class="nav__heart" href="<?= e(url('favorites.php')) ?>" aria-label="<?= e(t('Private Selection')) ?>"<?= $page['id'] === 'favorites' ? ' aria-current="page"' : '' ?>>
                <?= icon('heart', 22) ?>
                <span class="nav__count" data-favorites-count aria-live="polite">0</span>
            </a>
            <button type="button" class="btn btn--primary nav__book" data-open="booking"><?= e(t('Book a Private Viewing')) ?></button>
            <button type="button" class="nav__toggle" data-menu-open aria-label="<?= e(t('Open menu')) ?>" aria-expanded="false" aria-controls="mobile-menu">
                <span></span><span></span>
            </button>
        </div>
    </div>
</header>

<div class="mobile-menu" id="mobile-menu" data-menu role="dialog" aria-modal="true" aria-label="<?= e(t('Menu')) ?>" hidden>
    <div class="container mobile-menu__bar">
        <?= logo('logo-mark', 'mobile-menu__mark') ?>
        <button type="button" class="icon-btn" data-menu-close aria-label="<?= e(t('Close menu')) ?>"><?= icon('close', 24) ?></button>
    </div>
    <nav class="container mobile-menu__links" aria-label="<?= e(t('Mobile')) ?>">
        <a href="<?= e(url()) ?>"<?= $page['id'] === 'home' ? ' aria-current="page"' : '' ?>><?= e(t('Home')) ?></a>
        <?php foreach ($navigation as $id => [$label, $path]): ?>
            <a href="<?= e(url($path)) ?>"<?= $page['id'] === $id ? ' aria-current="page"' : '' ?>><?= e(t($label)) ?></a>
        <?php endforeach; ?>
        <a href="<?= e(url('favorites.php')) ?>"<?= $page['id'] === 'favorites' ? ' aria-current="page"' : '' ?>><?= e(t('Private Selection')) ?></a>
        <a href="<?= e(url('account.php')) ?>"<?= $page['id'] === 'account' ? ' aria-current="page"' : '' ?>><?= e(customer() ? t('My account') : t('Sign in')) ?></a>
    </nav>
    <div class="container mobile-menu__foot">
        <?= language_switch('lang-switch--wide') ?>
        <button type="button" class="btn btn--primary" data-open="booking"><?= e(t('Book a Private Viewing')) ?></button>
        <p><a href="tel:<?= e(str_replace(' ', '', SITE_PHONE)) ?>" dir="ltr"><?= e(SITE_PHONE) ?></a><br><?= e(t(SITE_HOURS)) ?></p>
    </div>
</div>

<main id="main" tabindex="-1">
