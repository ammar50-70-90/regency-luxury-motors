<?php
/**
 * Footer, modals, floating elements and shared scripts.
 * Extra scripts for a page: $page['scripts'] = ['collection', 'car', ...];
 */

declare(strict_types=1);
?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="site-footer__top">
            <div class="site-footer__brand">
                <?= logo('logo-mark', 'site-footer__mark') ?>
                <p><?= e(t('A private gallery for exceptional automobiles, in the heart of Beirut since 2008.')) ?></p>
                <div class="site-footer__social">
                    <a class="icon-btn" href="<?= e(URL_INSTAGRAM) ?>" target="_blank" rel="noopener" aria-label="<?= e(t('Instagram')) ?>"><?= icon('instagram', 20) ?></a>
                    <a class="icon-btn" href="<?= e(URL_LINKEDIN) ?>" target="_blank" rel="noopener" aria-label="<?= e(t('LinkedIn')) ?>"><?= icon('linkedin', 20) ?></a>
                </div>
            </div>

            <nav class="site-footer__column" aria-label="<?= e(t('Collection by category')) ?>">
                <h2 class="label"><?= e(t('Collection')) ?></h2>
                <?php foreach (CATEGORIES as $category): ?>
                    <a href="<?= e(url('collection.php?category=' . rawurlencode($category))) ?>"><?= e(t($category)) ?></a>
                <?php endforeach; ?>
            </nav>

            <nav class="site-footer__column" aria-label="<?= e(t('Services')) ?>">
                <h2 class="label"><?= e(t('Services')) ?></h2>
                <a href="<?= e(url('services.php#sourcing')) ?>"><?= e(t('Acquisition')) ?></a>
                <a href="<?= e(url('services.php#trade-in')) ?>"><?= e(t('Trade-In')) ?></a>
                <a href="<?= e(url('services.php#finance')) ?>"><?= e(t('Bespoke Finance')) ?></a>
                <a href="<?= e(url('services.php#delivery')) ?>"><?= e(t('Global Delivery')) ?></a>
                <a href="<?= e(url('services.php#aftercare')) ?>"><?= e(t('Aftercare')) ?></a>
            </nav>

            <nav class="site-footer__column" aria-label="<?= e(t('The House')) ?>">
                <h2 class="label"><?= e(t('The House')) ?></h2>
                <a href="<?= e(url('about.php')) ?>"><?= e(t('Our story')) ?></a>
                <a href="<?= e(url('about.php#team')) ?>"><?= e(t('Consultants')) ?></a>
                <a href="<?= e(url('studio.php')) ?>"><?= e(t('3D Studio')) ?></a>
                <a href="<?= e(url('account.php')) ?>"><?= e(t('My account')) ?></a>
                <a href="<?= e(url('favorites.php')) ?>"><?= e(t('Private Selection')) ?></a>
                <a href="<?= e(url('compare.php')) ?>"><?= e(t('Compare')) ?></a>
            </nav>

            <div class="site-footer__column">
                <h2 class="label"><?= e(t('Contact')) ?></h2>
                <a href="<?= e(URL_MAPS) ?>" target="_blank" rel="noopener"><?= e(t('Regency House')) ?><br><?= e(t('Foch Street, Beirut')) ?></a>
                <a href="tel:<?= e(str_replace(' ', '', SITE_PHONE)) ?>" dir="ltr"><?= e(SITE_PHONE) ?></a>
                <a href="mailto:<?= e(SITE_EMAIL) ?>" dir="ltr"><?= e(SITE_EMAIL) ?></a>
            </div>
        </div>

        <div class="site-footer__updates">
            <div>
                <h2 class="site-footer__title"><?= e(t('Private Updates')) ?></h2>
                <p><?= e(t('A short letter when something worth knowing arrives. Never more than once a month.')) ?></p>
            </div>
            <form class="newsletter" action="<?= e(url('api/newsletter.php')) ?>" method="post" novalidate data-ajax-form>
                <?= form_guard() ?>
                <div class="field">
                    <label for="newsletter-email" class="sr-only"><?= e(t('Email address')) ?></label>
                    <div class="newsletter__row">
                        <input type="email" id="newsletter-email" name="email" placeholder="<?= e(t('Your email address')) ?>" required maxlength="120" autocomplete="email" aria-describedby="newsletter-email-error">
                        <button type="submit" class="link-arrow"><span><?= e(t('Subscribe')) ?></span><?= icon('arrow', 18) ?></button>
                    </div>
                    <p class="field__error" id="newsletter-email-error" role="alert"></p>
                </div>
                <p class="form-status" data-form-status role="status"></p>
            </form>
        </div>

        <div class="site-footer__base">
            <p>© 2026 <?= e(t(SITE_NAME)) ?></p>
            <a class="site-footer__admin" href="<?= e(url('admin/')) ?>"><?= e(t('Admin')) ?></a>
            <button type="button" class="site-footer__up" data-back-to-top><?= e(t('Back to top')) ?> <?= icon('arrow-up', 16) ?></button>
        </div>
    </div>
</footer>

<?php require __DIR__ . '/modals.php'; ?>

<a class="whatsapp" href="https://wa.me/<?= e(SITE_WHATSAPP) ?>" target="_blank" rel="noopener" aria-label="<?= e(t('Write to us on WhatsApp')) ?>"><?= icon('whatsapp', 24) ?></a>

<aside class="compare-bar" data-compare-bar aria-label="<?= e(t('Cars selected for comparison')) ?>" hidden>
    <div class="container compare-bar__inner">
        <div class="compare-bar__cars" data-compare-cars></div>
        <div class="compare-bar__actions">
            <a class="btn btn--primary" href="<?= e(url('compare.php')) ?>" data-compare-link><?= e(t('Compare')) ?></a>
            <button type="button" class="text-btn" data-compare-clear><?= e(t('Clear')) ?></button>
        </div>
    </div>
</aside>

<div class="cookie" data-cookie hidden>
    <p><?= e(t('We use essential cookies and your browser\'s storage to remember your language and selection.')) ?></p>
    <button type="button" class="text-btn" data-cookie-accept><?= e(t('Accept')) ?></button>
</div>

<div class="toasts" data-toasts role="status" aria-live="polite"></div>

<?php if (is_arabic()): ?>
<script type="application/json" id="texts"><?= js_texts() ?></script>
<?php endif; ?>
<script src="<?= e(asset('js/main.js')) ?>" defer></script>
<?php foreach ($page['scripts'] ?? [] as $script): ?>
<script src="<?= e(asset("js/$script.js")) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
