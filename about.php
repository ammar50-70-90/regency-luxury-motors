<?php
/**
 * The House: story, milestones, values and consultants.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$page = [
    'id'          => 'about',
    'title'       => t('The House'),
    'description' => t('The story of Regency Luxury Motors, a private automobile gallery founded in Beirut in 2008.'),
    'image'       => 'assets/site/showroom.jpg',
];
require __DIR__ . '/includes/header.php';

$milestones = [
    ['2008', 'A rented floor and three cars', 'The house opens on Foch Street. The first car sold, a Bentley, is still looked after by us.'],
    ['2013', 'The lower gallery', 'Storage for forty cars is built beneath the showroom, so that clients who travel need not worry about a battery.'],
    ['2019', 'The thousandth key', 'Our thousandth car is delivered by hand to a family in Geneva who had bought their first from us a decade earlier.'],
    ['2024', 'A quieter engine', 'The first fully electric motor car joins the collection. Nobody hears it arrive.'],
];

$values = [
    ['Discretion', 'Names, figures and addresses stay in the room. We publish neither our clients nor their cars.'],
    ['Provenance', 'Every car arrives with its history in order, or it does not arrive. We read every page before you do.'],
    ['Precision', 'One hundred and eighty points are checked by the same two people, in the same order, each time.'],
];

$team = [
    ['KR', 'Karim Rahal', 'Founder and Director'],
    ['LH', 'Leila Haddad', 'Head of Acquisitions'],
    ['MS', 'Marc Sursock', 'Senior Consultant'],
    ['NT', 'Nadine Tabet', 'Client Affairs and Delivery'],
];
?>

<header class="page-head page-head--tall">
    <div class="container page-head__inner">
        <h1 class="h1"><?= e(t('Opened in 2008.')) ?><br><?= e(t('Hardly advertised since.')) ?></h1>
    </div>
</header>

<figure class="wide-figure">
    <img src="<?= e(asset('assets/site/showroom.jpg')) ?>" width="1920" height="1000" alt="<?= e(t('Two cars facing the viewer in a quiet showroom with a polished floor')) ?>" fetchpriority="high">
</figure>

<section class="section">
    <div class="container story">
        <p class="story__lead"><?= e(t('Regency began with a simple objection: that the finest cars in the world were being sold under strip lights, beside a coffee machine.')) ?></p>
        <div class="story__text">
            <p><?= e(t('Karim Rahal had spent a decade buying cars for other people\'s collections when he took the lease on a stone building in Foch Street. He cleared the ground floor, painted it white, and put three cars in it. Then he closed the door and waited for the telephone.')) ?></p>
            <p><?= e(t('It is still more or less how we work. Cars are shown by appointment, one party at a time, in a room where nothing else competes for attention. Each has a lot number and a short note on why it is here. If we cannot write the note, we do not buy the car.')) ?></p>
            <p><?= e(t('Today four of us look after some two hundred families in Lebanon and abroad. Most were introduced by another client. We would like to keep it that way.')) ?></p>
        </div>
    </div>
</section>

<section class="section section--mist">
    <div class="container timeline">
        <h2 class="h2 timeline__title"><?= e(t('Four dates worth keeping')) ?></h2>
        <ol class="timeline__list">
            <?php foreach ($milestones as [$year, $title, $text]): ?>
                <li data-reveal>
                    <p class="timeline__year"><?= e($year) ?></p>
                    <div>
                        <h3 class="h4"><?= e(t($title)) ?></h3>
                        <p><?= e(t($text)) ?></p>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<section class="section">
    <div class="container values">
        <h2 class="sr-only"><?= e(t('Values')) ?></h2>
        <?php foreach ($values as [$name, $text]): ?>
            <div class="value" data-reveal>
                <h3 class="value__name"><?= e(t($name)) ?></h3>
                <p><?= e(t($text)) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="section section--wine" id="team">
    <div class="container">
        <div class="section-head">
            <h2 class="h2"><?= e(t('The four people who will know your name')) ?></h2>
        </div>
        <ul class="team">
            <?php foreach ($team as [$initials, $name, $role]): ?>
                <li data-reveal>
                    <span class="team__mark" aria-hidden="true"><?= e(t($initials)) ?></span>
                    <h3 class="h4"><?= e(t($name)) ?></h3>
                    <p><?= e(t($role)) ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="section">
    <div class="container split split--reverse">
        <figure class="split__media" data-reveal>
            <img src="<?= e(asset('assets/site/showroom-detail.jpg')) ?>" width="1400" height="1000" alt="<?= e(t('Open-top car beneath a ribbed ceiling, reflected in a pale floor')) ?>" loading="lazy" decoding="async">
        </figure>
        <div class="split__text" data-reveal>
            <h2 class="h2"><?= e(t('Come and see the room.')) ?></h2>
            <p><?= e(t(SITE_HOURS)) ?>. <?= e(t(SITE_SUNDAY)) ?>.</p>
            <button type="button" class="btn btn--primary" data-open="booking"><?= e(t('Book a Private Viewing')) ?></button>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
