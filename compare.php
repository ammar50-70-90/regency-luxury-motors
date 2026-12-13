<?php
/**
 * Side-by-side comparison of up to three cars: /compare.php?ids=a,b,c
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$page = [
    'id'          => 'compare',
    'title'       => t('Compare'),
    'description' => t('Compare up to three automobiles from the Regency collection, side by side.'),
    'scripts'     => ['compare'],
];
require __DIR__ . '/includes/header.php';

$cars = cars_by_ids($_GET['ids'] ?? '', 3);
$ids  = array_column($cars, 'id');

$compareUrl = fn (array $list): string => url('compare.php' . ($list ? '?ids=' . implode(',', array_map('rawurlencode', $list)) : ''));

/* label => [value as text, number to compare or null, 'max' or 'min' wins] */
$rows = [
    'Price'        => [fn ($c) => car_price($c), fn ($c) => $c['status'] === 'sold' ? null : $c['price_usd'], 'min'],
    'Year'         => [fn ($c) => $c['year'], fn ($c) => $c['year'], 'max'],
    'Mileage'      => [fn ($c) => format_km($c['mileage_km']), fn ($c) => $c['mileage_km'], 'min'],
    'Engine'       => [fn ($c) => car_text($c, 'engine'), null, ''],
    'Power'        => [fn ($c) => format_power($c['power_hp']), fn ($c) => $c['power_hp'], 'max'],
    '0 to 100'     => [fn ($c) => t('%s s', $c['acceleration_0_100']), fn ($c) => $c['acceleration_0_100'], 'min'],
    'Top speed'    => [fn ($c) => t('%s km/h', $c['top_speed_kmh']), fn ($c) => $c['top_speed_kmh'], 'max'],
    'Transmission' => [fn ($c) => car_text($c, 'transmission'), null, ''],
    'Drivetrain'   => [fn ($c) => car_text($c, 'drivetrain'), null, ''],
    'Exterior'     => [fn ($c) => car_text($c, 'exterior_color'), null, ''],
    'Interior'     => [fn ($c) => car_text($c, 'interior'), null, ''],
];

/* The winning number in a row, or null when there is nothing to distinguish. */
$best = function (?callable $number, string $wins) use ($cars): int|float|null {
    if (!$number || count($cars) < 2) {
        return null;
    }
    $values = array_filter(array_map($number, $cars), fn ($v) => $v !== null);
    if (count(array_unique($values)) < 2) {
        return null;
    }
    return $wins === 'max' ? max($values) : min($values);
};

$others = array_filter(all_cars(), fn ($c) => !in_array($c['id'], $ids, true));
?>

<header class="page-head">
    <div class="container page-head__inner">
        <h1 class="h1"><?= e(t('Side by side')) ?></h1>
        <?php if ($cars): ?><p class="page-head__count"><?= e(t('%s of 3', count($cars))) ?></p><?php endif; ?>
    </div>
</header>

<section class="container compare" data-compare-page data-ids="<?= e(implode(',', $ids)) ?>">
    <?php if ($cars): ?>
        <div class="compare__scroll" tabindex="0" role="region" aria-label="<?= e(t('Comparison table')) ?>">
            <table class="compare__table">
                <thead>
                    <tr>
                        <td></td>
                        <?php foreach ($cars as $car): ?>
                            <th scope="col">
                                <a class="compare__media" href="<?= e(car_url($car)) ?>"><?= car_image($car, 0, '400px', true) ?></a>
                                <p class="label"><?= e(t('Lot %s', $car['lot'])) ?></p>
                                <p class="compare__name"><span><?= e($car['brand']) ?></span> <bdi><?= e($car['model']) ?></bdi></p>
                                <a class="text-btn" href="<?= e($compareUrl(array_values(array_diff($ids, [$car['id']])))) ?>" data-compare-remove="<?= e($car['id']) ?>"><?= e(t('Remove')) ?><span class="sr-only"> <?= e(car_name($car)) ?></span></a>
                            </th>
                        <?php endforeach; ?>
                        <?php if (count($cars) < 3): ?>
                            <th scope="col" class="compare__add">
                                <button type="button" class="compare__add-btn" data-compare-add aria-expanded="false" aria-controls="compare-list"><span><?= e(t('Add a car')) ?></span></button>
                            </th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $label => [$text, $number, $wins]):
                        $winner = $best($number, $wins); ?>
                        <tr>
                            <th scope="row"><?= e(t($label)) ?></th>
                            <?php foreach ($cars as $car):
                                $isBest = $winner !== null && $number($car) === $winner; ?>
                                <td<?= $isBest ? ' class="is-best"' : '' ?>><?= e($text($car)) ?><?= $isBest ? '<span class="sr-only"> ' . e(t('(best)')) . '</span>' : '' ?></td>
                            <?php endforeach; ?>
                            <?= count($cars) < 3 ? '<td></td>' : '' ?>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="compare__book">
                        <th scope="row"><span class="sr-only"><?= e(t('Appointment')) ?></span></th>
                        <?php foreach ($cars as $car): ?>
                            <td>
                                <?php if ($car['status'] === 'available'): ?>
                                    <button type="button" class="btn btn--secondary" data-open="booking" data-type="viewing" data-car="<?= e($car['id']) ?>"><?= e(t('Book a Viewing')) ?></button>
                                <?php else: ?>
                                    <p class="note"><?= e(t('%s, no appointments', t(STATUSES[$car['status']]))) ?></p>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                        <?= count($cars) < 3 ? '<td></td>' : '' ?>
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="note compare__note"><?= e(t('The strongest figure in each row is set in burgundy.')) ?></p>
    <?php else: ?>
        <div class="empty">
            <p class="empty__title"><?= e(t('Choose up to three cars and we will lay them out together.')) ?></p>
            <button type="button" class="btn btn--primary" data-compare-add aria-expanded="false" aria-controls="compare-list"><?= e(t('Add a car')) ?></button>
        </div>
    <?php endif; ?>

    <div class="picker" id="compare-list" data-compare-list hidden>
        <p class="label"><?= e(t('Add to the comparison')) ?></p>
        <ul>
            <?php foreach ($others as $car): ?>
                <li><a href="<?= e($compareUrl([...$ids, $car['id']])) ?>"><span><?= e(t('Lot %s', $car['lot'])) ?></span><?= e(car_name($car)) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
