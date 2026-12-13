<?php
/**
 * Orders: placing one, following it, and moving it from stage to stage.
 * Orders are rows in data/orders.json. Each keeps its own history, which
 * is what the customer reads on order.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/* =====================================================================
   Reading
   ===================================================================== */

function find_order(string $key, string $value): ?array
{
    foreach (load_json('orders') as $order) {
        if ($value !== '' && $order[$key] === $value) {
            return $order;
        }
    }
    return null;
}

/** The orders of one customer, newest first. */
function orders_of(string $customerId): array
{
    $orders = array_filter(load_json('orders'), fn ($order) => $order['customer'] === $customerId);
    usort($orders, fn ($a, $b) => strcmp($b['created'], $a['created']));
    return $orders;
}

/** True until the car is delivered or the order is cancelled. */
function is_open_order(array $order): bool
{
    return !in_array($order['stage'], ['delivered', 'cancelled'], true);
}

/** Customers may cancel on their own until a payment or a consultant has moved the order. */
function can_cancel(array $order): bool
{
    return $order['stage'] === 'received' && $order['paid'] === 0;
}

/** [label, explanation] of a stage, in English. Collected cars have their own wording. */
function stage_texts(string $stage, string $delivery): array
{
    return $delivery === 'collect' && isset(COLLECT_STAGES[$stage])
        ? COLLECT_STAGES[$stage]
        : (ORDER_STAGES[$stage] ?? ORDER_CANCELLED);
}

/** Where the car is, for the customer. An empty location means it is at the house. */
function order_place(array $order): string
{
    if ($order['stage'] === 'delivered') {
        return t('With you');
    }
    return $order['location'] === '' ? t('Regency House, Foch Street') : $order['location'];
}

function deposit_of(int|float $price): int
{
    return (int) round($price * DEPOSIT_RATE / 100);
}

/* =====================================================================
   Changing
   ===================================================================== */

/** Move a car from one status to another. False when it was not in the first one any more. */
function move_car_status(string $carId, array $from, string $to): bool
{
    $moved = false;
    $saved = update_json('cars', function (array $rows) use ($carId, $from, $to, &$moved): ?array {
        foreach ($rows as $key => $row) {
            if ($row['id'] === $carId && in_array($row['status'], $from, true)) {
                $rows[$key]['status'] = $to;
                $moved = true;
            }
        }
        return $moved ? $rows : null;
    });
    return $saved && $moved;
}

/**
 * Hold the car and write the order. Two visitors can never buy the same car:
 * the status changes under a file lock, and only the first one finds it available.
 * Returns the order, or null when the car was taken or the file could not be written.
 */
function place_order(array $car, array $customer, array $fields): ?array
{
    if (!move_car_status($car['id'], ['available'], 'reserved')) {
        return null;
    }

    $now   = date('c');
    $order = [
        'id'        => bin2hex(random_bytes(8)),
        'reference' => '',
        'created'   => $now,
        'customer'  => $customer['id'],
        'car'       => $car['id'],
        'car_name'  => car_name($car),
        'lot'       => $car['lot'],
        'price'     => (int) $car['price_usd'],
        'paid'      => 0,
        'stage'     => 'received',
        'location'  => '',
        'eta'       => '',
    ] + $fields + [
        'history'   => [['date' => $now, 'stage' => 'received', 'location' => '', 'note' => '']],
    ];

    $saved = update_json('orders', function (array $rows) use (&$order): array {
        $taken = array_column($rows, 'reference');
        do {
            $order['reference'] = 'ORD-' . random_int(100000, 999999);
        } while (in_array($order['reference'], $taken, true));
        $rows[] = $order;
        return $rows;
    });

    if (!$saved) {
        move_car_status($car['id'], ['reserved'], 'available');
        return null;
    }
    return $order;
}

/**
 * Change an order. $change receives the current row and returns the new one,
 * or null to refuse. The car's status follows: cancelled frees it, delivered sells it.
 */
function update_order(string $id, callable $change): ?array
{
    $changed = null;
    $saved   = update_json('orders', function (array $rows) use ($id, $change, &$changed): ?array {
        foreach ($rows as $key => $row) {
            if ($row['id'] === $id && ($changed = $change($row))) {
                $rows[$key] = $changed;
            }
        }
        return $changed ? $rows : null;
    });
    if (!$saved || !$changed) {
        return null;
    }

    $status = ['cancelled' => 'available', 'delivered' => 'sold'][$changed['stage']] ?? 'reserved';
    move_car_status($changed['car'], array_diff(array_keys(STATUSES), [$status]), $status);
    return $changed;
}

/** The order with a new stage and one more line of history. */
function with_stage(array $order, string $stage, string $location = '', string $note = ''): array
{
    $order['stage']     = $stage;
    $order['location']  = $location;
    $order['history'][] = ['date' => date('c'), 'stage' => $stage, 'location' => $location, 'note' => $note];
    return $order;
}
