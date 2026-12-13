<?php
/**
 * Home
 */

declare(strict_types=1);

/* "php -S" without router.php sends unknown addresses here: show the 404 page. */
if (PHP_SAPI === 'cli-server' && !in_array(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), ['/', '/index.php'], true)) {
    require __DIR__ . '/404.php';
    exit;
}

require_once __DIR__ . '/includes/functions.php';

$page = [
    'id'          => 'home',
    'title'       => '',
    'description' => t('Regency Luxury Motors, a private gallery in Downtown Beirut presenting exceptional automobiles by appointment.'),
    'overlay'     => true,
];
require __DIR__ . '/includes/header.php';

$featured = array_values(array_filter(all_cars(), fn ($car) => $car['featured']));

/* One photograph per category: [car id, horizontal focus of the narrow crop, photograph number (0 is the first)] */
$tiles = [
    'SUV'          => ['mercedes-amg-g-63', '62%'],
    'Coupé'        => ['porsche-911-turbo-s', '78%'],
    'Grand Tourer' => ['aston-martin-vanquish', '80%'],
    'Supercar'     => ['lamborghini-revuelto', '58%'],
    'Hypercar'     => ['bugatti-chiron-super-sport', '22%'],
    'Limousine'    => ['mercedes-maybach-s-680', '78%'],
];

$services = [
    ['acquisition', 'Acquisition', 'We find the car you have in mind, including the ones never advertised.'],
    ['trade', 'Trade-In', 'A fair figure for your present car, agreed in a single visit.'],
    ['finance', 'Bespoke Finance', 'Terms written around you, arranged quietly with our partner banks.'],
    ['delivery', 'Global Delivery', 'Enclosed transport, customs and papers, to any door in the world.'],
];

$figures = [
    [18, '', 'Years'],
    [1200, '+', 'Cars Delivered'],
    [34, '', 'Countries'],
    [1, '', 'Standard'],
];

$testimonials = [
    ['They rang me once in eleven months. It was to say they had found the car. They had.', 'K.H., Beirut'],
    ['I have bought cars in Geneva, London and Dubai. Foch Street is where I was asked the better questions.', 'R.A., Geneva'],
    ['My father bought from them, then I did. Nobody has ever tried to sell either of us anything.', 'N.S., Achrafieh'],
];
?>

<div class="loader" data-loader aria-hidden="true"><?= logo('logo-mark', 'loader__mark') ?></div>

<section class="hero">
    <img class="hero__image"
         src="<?= e(asset('assets/site/hero-g63.webp')) ?>"
         srcset="<?= e(asset('assets/site/hero-g63-1400.webp')) ?> 1400w, <?= e(asset('assets/site/hero-g63.webp')) ?> 2400w"
         sizes="(max-width: 767px) 122vw, (max-width: 1023px) and (orientation: portrait) 110vw, 74vw"
         width="2400" height="1383" alt="<?= e(t('Matte black 2024 Mercedes-AMG G 63 under a single studio light')) ?>" fetchpriority="high">
    <div class="container hero__content">
        <h1 class="hero__title">
            <span class="line"><span><?= e(t('Exceptional')) ?></span></span>
            <span class="line"><span><?= e(t('automobiles.')) ?></span></span>
            <span class="line"><span><?= e(t('Privately')) ?></span></span>
            <span class="line"><span><?= e(t('presented.')) ?></span></span>
        </h1>
        <div class="hero__actions">
            <a class="btn btn--primary" href="<?= e(url('collection.php')) ?>"><?= e(t('Enter the Collection')) ?></a>
            <button type="button" class="btn btn--secondary" data-open="booking"><?= e(t('Book a Private Viewing')) ?></button>
        </div>
    </div>
    <a class="link-arrow hero__car" href="<?= e(url('car.php?id=mercedes-amg-g-63')) ?>"><span><?= e(t('%s, Lot %s', '2024 Mercedes-AMG G 63', '12')) ?></span><?= icon('arrow', 18) ?></a>
    <a class="hero__scroll" href="#now-showing"><span><?= e(t('Scroll')) ?></span></a>
</section>

<section class="section section--flush-right" id="now-showing">
    <div class="container section-head">
        <div>
            <p class="label label--number"><?= e(t('01 — Now Showing')) ?></p>
            <h2 class="h2"><?= e(t('On the floor this season')) ?></h2>
        </div>
        <div class="slider-nav">
            <button type="button" class="icon-btn" data-slide="-1" aria-label="<?= e(t('Previous car')) ?>"><?= icon('arrow-left', 26) ?></button>
            <button type="button" class="icon-btn" data-slide="1" aria-label="<?= e(t('Next car')) ?>"><?= icon('arrow', 26) ?></button>
        </div>
    </div>

    <div class="showing" data-slider>
        <ul class="showing__track" data-slider-track tabindex="0" aria-label="<?= e(t('Featured cars')) ?>">
            <?php foreach ($featured as $car): ?>
                <li class="showing__slide">
                    <a class="showing__link" href="<?= e(car_url($car)) ?>" draggable="false">
                        <span class="showing__media"><?= car_image($car, 0, '(min-width: 1080px) 900px, 88vw') ?></span>
                        <span class="showing__info">
                            <span class="label"><?= e(t('Lot %s', $car['lot'])) ?></span>
                            <span class="showing__name"><?= e($car['brand']) ?> <em><?= e($car['model']) ?></em></span>
                            <span class="showing__price"><?= e(car_price($car)) ?></span>
                            <span class="link-arrow"><span><?= e(t('View Lot')) ?></span><?= icon('arrow', 18) ?></span>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="container showing__progress">
            <span data-slider-current>01</span>
            <span class="showing__line"><span data-slider-bar style="width: <?= 100 / max(1, count($featured)) ?>%"></span></span>
            <span><?= sprintf('%02d', count($featured)) ?></span>
        </div>
    </div>
</section>

<section class="section section--flush-top">
    <div class="container">
        <a class="studio-card" href="<?= e(url('studio.php')) ?>" data-reveal>
            <img src="<?= e(asset('assets/site/studio-1.jpg')) ?>" width="1400" height="950" alt="<?= e(t('3D model of the Mercedes-AMG G 63 with its doors open')) ?>" loading="lazy" decoding="async">
            <span class="studio-card__text">
                <span class="label label--number"><?= e(t('02 — 3D Studio')) ?></span>
                <span class="h2"><?= e(t('Walk around the G 63')) ?></span>
                <span><?= e(t('Turn it, open the doors, lift the bonnet and sit behind the wheel.')) ?></span>
                <span class="btn btn--primary"><?= e(t('Open the 3D Studio')) ?></span>
            </span>
        </a>
    </div>
</section>

<section class="section section--mist">
    <div class="container">
        <div class="section-head" data-reveal>
            <div>
                <p class="label label--number"><?= e(t('03 — Browse by Character')) ?></p>
                <h2 class="h2"><?= e(t('Six temperaments')) ?></h2>
            </div>
            <p class="section-head__text"><?= e(t('Some cars are for arriving, others for leaving early. Begin with the one that sounds like you.')) ?></p>
        </div>
        <ul class="characters" data-reveal>
            <?php foreach ($tiles as $category => $tile):
                [$id, $focus] = $tile;
                $car   = find_car($id);
                $count = count(array_filter(all_cars(), fn ($c) => $c['category'] === $category)); ?>
                <li>
                    <a class="character" href="<?= e(url('collection.php?category=' . rawurlencode($category))) ?>" style="--focus: <?= e($focus) ?>">
                        <?= $car ? car_image($car, $tile[2] ?? 0, '(min-width: 1080px) 640px, 50vw') : '' ?>
                        <span class="character__text">
                            <span class="character__name"><?= e(t($category)) ?></span>
                            <span class="character__count"><?= e(count_label($count, 'car', 'cars')) ?></span>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="section">
    <div class="container split">
        <figure class="split__media" data-reveal>
            <img src="<?= e(asset('assets/site/house-beirut.jpg')) ?>" width="1400" height="1120" alt="<?= e(t('Restored stone building with arched balconies in Downtown Beirut')) ?>" loading="lazy" decoding="async">
        </figure>
        <div class="split__text" data-reveal>
            <p class="label label--number"><?= e(t('04 — The House')) ?></p>
            <h2 class="h2"><?= e(t('A gallery first. A dealership second.')) ?></h2>
            <p><?= e(t('Since 2008 we have kept a single floor on Foch Street and never more than a handful of cars upon it. Each is chosen, inspected and lived with before it is shown.')) ?></p>
            <p><?= e(t('There are no flags outside and no figures in the window. Ring the bell; someone who knows the cars will open the door.')) ?></p>
            <?= arrow_link(url('about.php'), 'Discover the House') ?>
        </div>
    </div>
</section>

<section class="section section--line">
    <div class="container">
        <div class="section-head" data-reveal>
            <div>
                <p class="label label--number"><?= e(t('05 — Services')) ?></p>
                <h2 class="h2"><?= e(t('Everything around the car')) ?></h2>
            </div>
            <?= arrow_link(url('services.php'), 'All Services') ?>
        </div>
        <ul class="services-row" data-reveal>
            <?php foreach ($services as [$icon, $name, $text]): ?>
                <li>
                    <?= icon($icon, 34) ?>
                    <h3 class="h4"><?= e(t($name)) ?></h3>
                    <p><?= e(t($text)) ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="figures" aria-label="<?= e(t('The house in figures')) ?>">
    <div class="container">
        <dl class="figures__list">
            <?php foreach ($figures as [$number, $suffix, $label]): ?>
                <div>
                    <dt><?= e(t($label)) ?></dt>
                    <dd><bdi dir="ltr"><span data-count="<?= $number ?>"><?= number_format($number) ?></span><?= e($suffix) ?></bdi></dd>
                </div>
            <?php endforeach; ?>
        </dl>
    </div>
</section>

<section class="section testimonial" aria-label="<?= e(t('From our clients')) ?>" data-quotes>
    <div class="container">
        <div class="testimonial__quotes">
            <?php foreach ($testimonials as $i => [$quote, $author]): ?>
                <blockquote class="testimonial__quote<?= $i === 0 ? ' is-active' : '' ?>" data-quote<?= $i === 0 ? '' : ' aria-hidden="true"' ?>>
                    <p><?= e(t('“%s”', t($quote))) ?></p>
                    <footer>— <?= e(t($author)) ?></footer>
                </blockquote>
            <?php endforeach; ?>
        </div>
        <div class="testimonial__dots">
            <?php foreach ($testimonials as $i => $testimonial): ?>
                <button type="button" data-quote-dot aria-label="<?= e(t('Show quote %s of %s', $i + 1, count($testimonials))) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>></button>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section--wine invitation">
    <div class="container invitation__inner" data-reveal>
        <h2 class="invitation__title"><?= e(t('Some cars are never listed.')) ?><br><?= e(t('Ask us.')) ?></h2>
        <a class="btn btn--primary" href="<?= e(url('contact.php')) ?>"><?= e(t('Speak to a Consultant')) ?></a>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
