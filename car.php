<?php
/**
 * Single car page: /car.php?id=slug
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/components.php';

$car = find_car($_GET['id'] ?? null);
if (!$car) {
    require __DIR__ . '/404.php';
    exit;
}

$name      = car_name($car);
$available = $car['status'] === 'available';

$page = [
    'id'          => 'collection',
    'title'       => t('%s, Lot %s', $name, $car['lot']),
    'description' => t('%s (%s), %s, %s. %s. Shown privately in Beirut.', $name, $car['year'], car_text($car, 'exterior_color'), format_km($car['mileage_km']), car_price($car)),
    'image'       => "assets/cars/{$car['id']}/" . ($car['images'][0]['file'] ?? '1.jpg'),
    'scripts'     => ['car'],
];
require __DIR__ . '/includes/header.php';

$whatsapp = 'https://wa.me/' . SITE_WHATSAPP . '?text='
    . rawurlencode(t("Hello, I'm interested in Lot %s – %s.", $car['lot'], $name));

$specifications = [
    'Engine'       => car_text($car, 'engine'),
    'Power'        => format_power($car['power_hp']),
    '0 to 100'     => t('%s seconds', $car['acceleration_0_100']),
    'Top speed'    => t('%s km/h', $car['top_speed_kmh']),
    'Transmission' => car_text($car, 'transmission'),
    'Drivetrain'   => car_text($car, 'drivetrain'),
    'Exterior'     => car_text($car, 'exterior_color'),
    'Interior'     => car_text($car, 'interior'),
    'Mileage'      => format_km($car['mileage_km']),
];
?>

<div class="print-brand" aria-hidden="true">
    <?= logo('logo') ?>
    <p><?= e(t(SITE_ADDRESS)) ?><br><bdi><?= e(SITE_PHONE) ?></bdi> · <?= e(SITE_EMAIL) ?></p>
</div>

<nav class="container breadcrumb" aria-label="<?= e(t('Breadcrumb')) ?>">
    <ol>
        <li><a href="<?= e(url('collection.php')) ?>"><?= e(t('Collection')) ?></a></li>
        <li><a href="<?= e(url('collection.php?brand=' . rawurlencode($car['brand']))) ?>"><?= e($car['brand']) ?></a></li>
        <li aria-current="page"><bdi><?= e($car['model']) ?></bdi></li>
    </ol>
</nav>

<article class="container lot">
    <section class="gallery" data-gallery aria-label="<?= e(t('Photographs')) ?>">
        <?php if ($car['images']): ?>
            <button type="button" class="gallery__main" data-gallery-main aria-label="<?= e(t('Open full-screen view')) ?>">
                <?= car_image($car, 0, '(min-width: 1400px) 1320px, 100vw', true) ?>
            </button>
            <p class="gallery__caption" data-gallery-caption aria-live="polite"><?= e(image_caption($car['images'][0])) ?></p>
            <ul class="gallery__thumbs">
                <?php foreach ($car['images'] as $i => $image): ?>
                    <li>
                        <button type="button" data-gallery-thumb data-caption="<?= e(image_caption($image)) ?>" aria-label="<?= e(t('Show photograph %s: %s', $i + 1, t($image['view'] ?? 'View'))) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>>
                            <?= car_image($car, $i, '200px') ?>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="gallery__main"><?= car_plate($car) ?></div>
        <?php endif; ?>
    </section>

    <header class="lot__head">
        <div class="lot__title">
            <p class="label label--accent"><?= e(t('Lot %s', $car['lot'])) ?></p>
            <h1>
                <span class="lot__brand"><?= e($car['brand']) ?></span>
                <span class="lot__model"><bdi><?= e($car['model']) ?></bdi></span>
            </h1>
            <p class="lot__meta">
                <span><?= e($car['year']) ?></span>
                <span><?= e(t($car['category'])) ?></span>
                <span class="lot__status lot__status--<?= e($car['status']) ?>"><?= e(t(STATUSES[$car['status']])) ?></span>
            </p>
        </div>

        <div class="lot__panel">
            <p class="lot__price"><?= e(car_price($car)) ?></p>
            <div class="lot__actions">
                <?php if ($available): ?>
                    <?php if ($car['price_usd'] !== null): ?>
                        <a class="btn btn--primary" href="<?= e(url('purchase.php?id=' . rawurlencode($car['id']))) ?>"><?= e(t('Buy this Car')) ?></a>
                    <?php else: ?>
                        <button type="button" class="btn btn--primary" data-open="enquiry" data-car="<?= e($car['id']) ?>" data-subject="general"
                                data-message="<?= e(t('Please send me the price of the %s (Lot %s).', $name, $car['lot'])) ?>"><?= e(t('Request the Price')) ?></button>
                    <?php endif; ?>
                    <button type="button" class="btn btn--secondary" data-open="booking" data-car="<?= e($car['id']) ?>" data-type="test-drive"><?= e(t('Book a Test Drive')) ?></button>
                <?php else: ?>
                    <button type="button" class="btn btn--primary" data-open="enquiry" data-subject="sourcing"
                            data-message="<?= e(t('Please notify me when a car similar to the %s (Lot %s) becomes available.', $name, $car['lot'])) ?>"><?= e(t('Notify me of similar cars')) ?></button>
                <?php endif; ?>
            </div>
            <ul class="lot__tools">
                <?php if ($car['id'] === STUDIO_CAR): ?>
                    <li><a class="lot__studio" href="<?= e(url('studio.php')) ?>"><?= icon('cube', 20) ?><?= e(t('See it in 3D')) ?></a></li>
                <?php endif; ?>
                <li><a href="<?= e($whatsapp) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 20) ?><?= e(t('WhatsApp')) ?></a></li>
                <li><button type="button" data-favorite="<?= e($car['id']) ?>" aria-pressed="false"><?= icon('heart', 20) ?><span data-favorite-label><?= e(t('Save')) ?></span></button></li>
                <li><button type="button" data-compare-toggle="<?= e($car['id']) ?>" aria-pressed="false"><?= icon('compare', 20) ?><span data-compare-label><?= e(t('Compare')) ?></span></button></li>
                <li><button type="button" data-share="<?= e(t('%s, Lot %s', $name, $car['lot'])) ?>"><?= icon('share', 20) ?><?= e(t('Share')) ?></button></li>
                <li><button type="button" data-print><?= icon('brochure', 20) ?><?= e(t('Download Brochure')) ?></button></li>
            </ul>
        </div>
    </header>

    <section class="lot__story">
        <h2 class="label label--number"><?= e(t('The Story')) ?></h2>
        <div>
            <p class="lot__text"><?= e(car_text($car, 'story')) ?></p>
            <ul class="lot__highlights">
                <?php foreach (car_text($car, 'highlights') as $highlight): ?>
                    <li><?= e($highlight) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>

    <section class="lot__specs">
        <h2 class="label label--number"><?= e(t('Specifications')) ?></h2>
        <dl class="specs">
            <?php foreach ($specifications as $label => $value): ?>
                <div><dt><?= e(t($label)) ?></dt><dd><?= e($value) ?></dd></div>
            <?php endforeach; ?>
        </dl>
    </section>

    <?php if ($car['price_usd'] !== null && $car['status'] !== 'sold'): ?>
        <section class="lot__finance">
            <h2 class="label label--number"><?= e(t('Payment estimator')) ?></h2>
            <?= estimator($car) ?>
        </section>
    <?php endif; ?>
</article>

<section class="section section--line similar">
    <div class="container">
        <h2 class="h2"><?= e(t('You may also consider')) ?></h2>
        <div class="cards">
            <?php foreach (similar_cars($car) as $other): ?>
                <?= car_card($other) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<div class="lightbox" data-lightbox role="dialog" aria-modal="true" aria-label="<?= e(t('Photographs of the %s', $name)) ?>" hidden>
    <p class="lightbox__count" data-lightbox-count aria-live="polite"></p>
    <button type="button" class="icon-btn lightbox__close" data-lightbox-close aria-label="<?= e(t('Close')) ?>"><?= icon('close', 24) ?></button>
    <button type="button" class="icon-btn lightbox__prev" data-lightbox-step="-1" aria-label="<?= e(t('Previous photograph')) ?>"><?= icon('arrow-left', 28) ?></button>
    <img class="lightbox__image" data-lightbox-image src="data:," alt="" width="1600" height="1000">
    <button type="button" class="icon-btn lightbox__next" data-lightbox-step="1" aria-label="<?= e(t('Next photograph')) ?>"><?= icon('arrow', 28) ?></button>
    <p class="lightbox__caption" data-lightbox-caption></p>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
