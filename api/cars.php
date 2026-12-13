<?php
/**
 * GET /api/cars.php: the collection as JSON, built from cars.json.
 * Used by the Private Selection page and the compare bar.
 * Optional: ?ids=slug,slug to return only those cars, in that order.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/components.php';

$cars = isset($_GET['ids']) ? cars_by_ids($_GET['ids']) : all_cars();

header('Cache-Control: no-cache');
json_response(['cars' => array_map(function (array $car): array {
    $file  = $car['images'][0]['file'] ?? '';
    $path  = 'assets/cars/' . $car['id'] . '/' . $file;
    $small = small_image($path);
    $image = match (true) {
        $file !== '' && is_file(ROOT_DIR . '/' . $small) => asset($small),
        $file !== '' && is_file(ROOT_DIR . '/' . $path)  => asset($path),
        default                                          => null,
    };
    return [
        'id'          => $car['id'],
        'lot'         => $car['lot'],
        'brand'       => $car['brand'],
        'model'       => $car['model'],
        'name'        => car_name($car),
        'year'        => $car['year'],
        'mileage'     => format_km($car['mileage_km']),
        'power'       => format_power($car['power_hp']),
        'status'      => $car['status'],
        'statusLabel' => t(STATUSES[$car['status']]),
        'price'       => car_price($car),
        'image'       => $image,
        'url'         => car_url($car),
    ];
}, $cars)]);
