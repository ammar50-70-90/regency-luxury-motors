<?php
/**
 * 3D Studio: the G 63 as a 3D model to turn, open and look into.
 * The model is drawn by js/studio/*.js; this page holds the controls and the texts.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$page = [
    'id'          => 'studio',
    'title'       => t('3D Studio'),
    'description' => t('Turn the Mercedes-AMG G 63, open its doors and sit inside, in three dimensions.'),
    'overlay'     => true,
    'image'       => 'assets/site/studio-1.jpg',
    'scripts'     => ['studio/geometry', 'studio/car', 'studio/renderer', 'studio/page'],
];
require __DIR__ . '/includes/header.php';

$car = find_car(STUDIO_CAR);

/*
 * Detail points: [name, title, text, place on the car, direction it faces,
 * camera view, part that opens]. Places are in metres: front, up, right.
 */
$points = [
    ['lamp', t('Round lamps'), t('A ring of light in two halves around a single projector. The round lamp has been part of this face since 1979.'),
        [2.1, 1.035, -0.68], [1, 0, 0], ['yaw' => -0.3, 'pitch' => 0.06, 'distance' => 2.5, 'target' => [2.0, 1.0, -0.5]], null],
    ['grille', t('Upright grille'), t('Fifteen upright fins in dark chrome, set in front of a fine mesh so the radiators can breathe.'),
        [2.14, 1.14, 0.2], [1, 0, 0], ['yaw' => 0.22, 'pitch' => 0.05, 'distance' => 2.7, 'target' => [2.1, 0.95, 0]], null],
    ['engine', t('The V8'), t('A 4.0-litre twin-turbo V8 with 585 hp. Both turbochargers sit between the cylinder banks, which keeps the bonnet short.'),
        [1.45, 1.35, 0], [0.3, 1, 0], ['yaw' => 0.55, 'pitch' => 0.5, 'distance' => 3.3, 'target' => [1.4, 1.1, 0]], 'bonnet'],
    ['wheel', t('Wheels and brakes'), t('Forged 22-inch wheels with split spokes. Behind them, drilled discs and six-piston calipers at the front.'),
        [1.445, 0.4, 0.98], [0, 0, 1], ['yaw' => 1.2, 'pitch' => 0.06, 'distance' => 2.4, 'target' => [1.4, 0.5, 0.8]], null],
    ['door', t('Doors like a vault'), t('Hinges on the outside, push-button handles and a lock that closes with a sound people remember.'),
        [-0.05, 1.06, 0.93], [0, 0, 1], ['yaw' => 1.35, 'pitch' => 0.1, 'distance' => 2.9, 'target' => [0.1, 1.05, 0.8]], null],
    ['exhaust', t('Side pipes'), t('Two pipes on each side, ending under the running board just ahead of the rear wheels.'),
        [-0.74, 0.39, 1.0], [0, 0, 1], ['yaw' => 1.15, 'pitch' => 0.02, 'distance' => 2.3, 'target' => [-0.75, 0.5, 0.8]], null],
    ['spare', t('The spare wheel'), t('Still carried on the rear door, under a painted cover with a bright ring.'),
        [-2.47, 1.15, 0], [-1, 0, 0], ['yaw' => 2.75, 'pitch' => 0.08, 'distance' => 3.1, 'target' => [-2.1, 1.1, 0]], null],
    ['roof', t('Straight glass, flat roof'), t('The windows are almost upright and the roof is nearly flat, so the corners are easy to place in a tight street.'),
        [0.2, 1.95, 0], [0, 1, 0], ['yaw' => 0.95, 'pitch' => 0.55, 'distance' => 4.6, 'target' => [0, 1.3, 0]], null],
];

/* [value, name, colour of the sample] */
$finishes = [
    'paint' => [t('Paint'), [
        ['night-black', t('Night black, matte'), '#26272A'],
        ['obsidian-black', t('Obsidian black'), '#08080A'],
        ['graphite-grey', t('Graphite grey'), '#6A6D74'],
        ['polar-white', t('Polar white'), '#EDEDEA'],
        ['cedar-green', t('Cedar green'), '#1F4A38'],
        ['desert-sand', t('Desert sand, matte'), '#B7A488'],
    ]],
    'wheels' => [t('Wheels'), [
        ['black', t('Black'), '#1B1C1F'],
        ['silver', t('Silver'), '#C3C5CA'],
        ['bronze', t('Bronze'), '#8C6E4C'],
    ]],
    'leather' => [t('Leather'), [
        ['saddle', t('Saddle brown'), '#8A4B27'],
        ['black', t('Black'), '#1E1E20'],
        ['burgundy', t('Burgundy'), '#5E1420'],
        ['ivory', t('Ivory'), '#D9D0BE'],
    ]],
];
$toggles = [
    'doors'    => t('Doors'),
    'bonnet'   => t('Bonnet'),
    'tailgate' => t('Rear door'),
    'lamps'    => t('Lamps'),
    'turn'     => t('Turn slowly'),
];
?>

<section class="studio is-loading" data-studio data-car="<?= e(STUDIO_CAR) ?>" aria-label="<?= e(t('3D model of the Mercedes-AMG G 63')) ?>">
    <div class="studio__view">
        <canvas class="studio__canvas" data-studio-canvas tabindex="0" role="application"
                aria-label="<?= e(t('3D model. Drag or use the arrow keys to turn it, plus and minus to zoom.')) ?>"></canvas>

        <div class="studio__points">
            <?php foreach ($points as $i => [$name, $title, $text, $at, $normal, $view, $opens]): ?>
                <button type="button" class="studio__point is-hidden" aria-pressed="false" tabindex="-1"
                        data-point="<?= e($name) ?>" data-title="<?= e($title) ?>" data-text="<?= e($text) ?>"
                        data-at="<?= e(json_encode($at)) ?>" data-normal="<?= e(json_encode($normal)) ?>" data-view="<?= e(json_encode($view)) ?>"
                        <?= $opens ? 'data-opens="' . e($opens) . '"' : '' ?> aria-label="<?= e($title) ?>"><span><?= $i + 1 ?></span></button>
            <?php endforeach; ?>
        </div>

        <header class="studio__head">
            <p class="label label--accent"><?= e(t('3D Studio')) ?></p>
            <h1 class="studio__title"><?= e(t('The G 63, from every side.')) ?></h1>
            <p class="studio__hint"><?= e(t('Drag to turn it. Press a door to open it.')) ?></p>
        </header>

        <div class="studio__caption" data-studio-caption hidden aria-live="polite">
            <button type="button" class="icon-btn studio__caption-close" data-caption-close aria-label="<?= e(t('Close')) ?>"><?= icon('close', 18) ?></button>
            <p class="label" data-caption-count></p>
            <h2 class="h4" data-caption-title></h2>
            <p data-caption-text></p>
            <div class="studio__steps">
                <button type="button" class="icon-btn" data-caption-step="-1" aria-label="<?= e(t('Previous detail')) ?>"><?= icon('arrow-left', 22) ?></button>
                <button type="button" class="icon-btn" data-caption-step="1" aria-label="<?= e(t('Next detail')) ?>"><?= icon('arrow', 22) ?></button>
            </div>
        </div>

        <div class="studio__tools" role="group" aria-label="<?= e(t('View')) ?>">
            <div class="segmented">
                <button type="button" data-side="outside" aria-pressed="true"><?= e(t('Outside')) ?></button>
                <button type="button" data-side="inside" aria-pressed="false"><?= e(t('Inside')) ?></button>
            </div>
            <button type="button" class="icon-btn" data-zoom="0.86" aria-label="<?= e(t('Zoom in')) ?>"><?= icon('plus', 20) ?></button>
            <button type="button" class="icon-btn" data-zoom="1.16" aria-label="<?= e(t('Zoom out')) ?>"><?= icon('minus', 20) ?></button>
            <button type="button" class="icon-btn" data-studio-reset aria-label="<?= e(t('Start again')) ?>"><?= icon('reset', 20) ?></button>
            <button type="button" class="icon-btn" data-studio-full aria-pressed="false" aria-label="<?= e(t('Full screen')) ?>" hidden><?= icon('expand', 20) ?></button>
        </div>

        <p class="studio__message" data-studio-loading role="status"><?= e(t('Preparing the car')) ?></p>
        <div class="studio__message" data-studio-unavailable hidden>
            <p><?= e(t('This browser cannot show the car in 3D. The photographs show the same model.')) ?></p>
            <a class="btn btn--secondary" href="<?= e(car_url($car)) ?>"><?= e(t('See the photographs')) ?></a>
        </div>
        <noscript><p class="studio__message"><?= e(t('Please enable JavaScript to see the car in 3D.')) ?></p></noscript>
    </div>

    <div class="studio__panel" data-studio-panel>
        <fieldset class="studio__group">
            <legend><?= e(t('Open and light')) ?></legend>
            <div class="studio__toggles">
                <?php foreach ($toggles as $name => $label): ?>
                    <button type="button" class="toggle" data-toggle="<?= e($name) ?>" aria-pressed="false"><?= e($label) ?></button>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <?php foreach ($finishes as $name => [$title, $options]): ?>
            <fieldset class="studio__group">
                <legend><?= e($title) ?><span data-choice="<?= e($name) ?>"><?= e($options[0][1]) ?></span></legend>
                <div class="swatches">
                    <?php foreach ($options as $i => [$value, $label, $color]): ?>
                        <label class="swatch" title="<?= e($label) ?>">
                            <input type="radio" name="<?= e($name) ?>" value="<?= e($value) ?>" data-label="<?= e($label) ?>" autocomplete="off"<?= $i === 0 ? ' checked' : '' ?>>
                            <span style="--swatch: <?= e($color) ?>"></span><span class="sr-only"><?= e($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
        <?php endforeach; ?>
        <button type="button" class="btn btn--primary btn--wide" data-studio-enquire><?= e(t('Ask for this finish')) ?></button>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2 class="h2"><?= e(t('What to look for')) ?></h2>
            <p class="section-head__text"><?= e(t('The car was drawn by hand for this page, from its real measurements. It is an illustration, not a model supplied by the maker, and colours on a screen are a guide only.')) ?></p>
        </div>
        <ol class="details-list">
            <?php foreach ($points as $i => [, $title, $text]): ?>
                <li>
                    <span class="details-list__number" aria-hidden="true"><?= $i + 1 ?></span>
                    <h3 class="h4"><?= e($title) ?></h3>
                    <p><?= e($text) ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
        <div class="studio-next">
            <?= arrow_link(car_url($car), t('See Lot %s in the collection', $car['lot'])) ?>
            <button type="button" class="btn btn--secondary" data-open="booking" data-car="<?= e($car['id']) ?>" data-type="viewing"><?= e(t('Book a Private Viewing')) ?></button>
            <?php if ($car['status'] === 'available' && $car['price_usd'] !== null): ?>
                <a class="btn btn--primary" href="<?= e(url('purchase.php?id=' . rawurlencode($car['id']))) ?>"><?= e(t('Buy this Car')) ?></a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
