<?php
/**
 * The Collection: full inventory with filters.
 * PHP applies the filters found in the URL on first load;
 * js/collection.js then filters instantly and keeps the URL in step.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$page = [
    'id'          => 'collection',
    'title'       => t('The Collection'),
    'description' => t('The complete collection at Regency Luxury Motors, Beirut. Filter by marque, character, price and availability.'),
    'scripts'     => ['collection'],
];
require __DIR__ . '/includes/header.php';

$sorts = [
    'newest'     => 'Newest',
    'price-asc'  => 'Price, low to high',
    'price-desc' => 'Price, high to low',
    'power'      => 'Most powerful',
];
$statusFilter = ['' => 'All', 'available' => 'Available', 'reserved' => 'Reserved'];

$brands = array_unique(array_column(all_cars(), 'brand'));
sort($brands);

/* ---------- Read the filters, accepting known values only ---------- */
$query  = fn (string $key): string => is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
$oneOf  = fn (string $key, array $allowed): string => in_array($query($key), $allowed, true) ? $query($key) : '';
$number = fn (string $key): ?int => ctype_digit($query($key)) && strlen($query($key)) < 10 ? (int) $query($key) : null;

$filter = [
    'brand'    => $oneOf('brand', $brands),
    'category' => $oneOf('category', CATEGORIES),
    'status'   => $oneOf('status', array_keys($statusFilter)),
    'min'      => $number('min'),
    'max'      => $number('max'),
    'q'        => mb_substr($query('q'), 0, 60),
    'sort'     => $oneOf('sort', array_keys($sorts)) ?: 'newest',
];

$matches = function (array $car) use ($filter): bool {
    $price = $car['price_usd'];
    return ($filter['brand'] === '' || $car['brand'] === $filter['brand'])
        && ($filter['category'] === '' || $car['category'] === $filter['category'])
        && ($filter['status'] === '' || $car['status'] === $filter['status'])
        && ($filter['min'] === null || ($price !== null && $price >= $filter['min']))
        && ($filter['max'] === null || ($price !== null && $price <= $filter['max']))
        && ($filter['q'] === '' || str_contains(mb_strtolower(car_name($car)), mb_strtolower($filter['q'])));
};

/* ---------- Sort (cars priced on request always come last by price) ---------- */
$cars = all_cars();
usort($cars, fn ($a, $b) => match ($filter['sort']) {
    'price-asc'  => ($a['price_usd'] ?? INF) <=> ($b['price_usd'] ?? INF),
    'price-desc' => ($b['price_usd'] ?? -1) <=> ($a['price_usd'] ?? -1),
    'power'      => $b['power_hp'] <=> $a['power_hp'],
    default      => $b['year'] <=> $a['year'],
} ?: strcmp($a['lot'], $b['lot']));

$count = count(array_filter($cars, $matches));
?>

<header class="page-head">
    <div class="container page-head__inner">
        <h1 class="h1"><?= e(t('The Collection')) ?></h1>
        <p class="page-head__count" aria-live="polite" data-result-count><?= e(count_label($count, 'automobile', 'automobiles')) ?></p>
    </div>
</header>

<form class="filters" data-filters action="<?= e(url('collection.php')) ?>" method="get" role="search" aria-label="<?= e(t('Filter the collection')) ?>">
    <div class="container filters__inner">
        <button type="button" class="filters__toggle text-btn" data-filters-toggle aria-expanded="false" aria-controls="filter-fields"><?= e(t('Filter and sort')) ?></button>

        <div class="filters__fields" id="filter-fields">
            <div class="filter filter--search">
                <label for="filter-q"><?= e(t('Search')) ?></label>
                <input type="search" id="filter-q" name="q" value="<?= e($filter['q']) ?>" placeholder="<?= e(t('Brand or model')) ?>" maxlength="60" autocomplete="off">
            </div>
            <div class="filter">
                <label for="filter-brand"><?= e(t('Brand')) ?></label>
                <select id="filter-brand" name="brand" autocomplete="off">
                    <option value=""><?= e(t('All')) ?></option>
                    <?php foreach ($brands as $brand): ?>
                        <option<?= $filter['brand'] === $brand ? ' selected' : '' ?>><?= e($brand) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter">
                <label for="filter-category"><?= e(t('Category')) ?></label>
                <select id="filter-category" name="category" autocomplete="off">
                    <option value=""><?= e(t('All')) ?></option>
                    <?php foreach (CATEGORIES as $category): ?>
                        <option value="<?= e($category) ?>"<?= $filter['category'] === $category ? ' selected' : '' ?>><?= e(t($category)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter filter--price" role="group" aria-label="<?= e(t('Price range in US dollars')) ?>">
                <label for="filter-min"><?= e(t('Price, USD')) ?></label>
                <div class="filter__range">
                    <input type="number" id="filter-min" name="min" value="<?= e($filter['min'] ?? '') ?>" placeholder="<?= e(t('Min')) ?>" min="0" step="10000" inputmode="numeric" aria-label="<?= e(t('Minimum price')) ?>" autocomplete="off">
                    <span aria-hidden="true">–</span>
                    <input type="number" name="max" value="<?= e($filter['max'] ?? '') ?>" placeholder="<?= e(t('Max')) ?>" min="0" step="10000" inputmode="numeric" aria-label="<?= e(t('Maximum price')) ?>" autocomplete="off">
                </div>
            </div>
            <div class="filter">
                <label for="filter-status"><?= e(t('Status')) ?></label>
                <select id="filter-status" name="status" autocomplete="off">
                    <?php foreach ($statusFilter as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= $filter['status'] === $key ? ' selected' : '' ?>><?= e(t($label)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter">
                <label for="filter-sort"><?= e(t('Sort')) ?></label>
                <select id="filter-sort" name="sort" autocomplete="off">
                    <?php foreach ($sorts as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= $filter['sort'] === $key ? ' selected' : '' ?>><?= e(t($label)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="filters__tools">
            <noscript><button type="submit" class="text-btn"><?= e(t('Apply')) ?></button></noscript>
            <button type="button" class="text-btn" data-filters-reset><?= e(t('Reset')) ?></button>
            <div class="view-switch" role="group" aria-label="<?= e(t('View')) ?>">
                <button type="button" class="icon-btn" data-view="grid" aria-label="<?= e(t('Grid view')) ?>" aria-pressed="true"><?= icon('grid', 20) ?></button>
                <button type="button" class="icon-btn" data-view="list" aria-label="<?= e(t('List view')) ?>" aria-pressed="false"><?= icon('list', 20) ?></button>
            </div>
        </div>
    </div>
</form>

<section class="inventory container" aria-label="<?= e(t('Cars')) ?>">
    <h2 class="sr-only"><?= e(t('Cars')) ?></h2>
    <div class="cards" data-cards>
        <?php foreach ($cars as $i => $car): ?>
            <?= car_card($car, ['hidden' => !$matches($car), 'eager' => $i === 0]) ?>
        <?php endforeach; ?>
    </div>

    <div class="empty" data-empty<?= $count ? ' hidden' : '' ?>>
        <p class="empty__title"><?= e(t('No automobile matches these criteria. Our consultants can source it for you.')) ?></p>
        <a class="btn btn--primary" href="<?= e(url('contact.php?subject=sourcing')) ?>"><?= e(t('Request a Car')) ?></a>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
