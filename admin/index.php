<?php
/**
 * Admin dashboard: an overview, then orders, inquiries, bookings, cars and customers.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/customers.php';
require_once __DIR__ . '/../includes/orders.php';

admin_guard();

const TABS          = ['overview' => 'Dashboard', 'orders' => 'Orders', 'inquiries' => 'Inquiries', 'bookings' => 'Bookings', 'cars' => 'Cars', 'customers' => 'Customers'];
const INQUIRY_TYPES = ['enquiry' => 'Enquiry', 'contact' => 'Contact', 'trade-in' => 'Trade-In'];

$tab  = $_GET['tab'] ?? '';
$tab  = is_string($tab) && isset(TABS[$tab]) ? $tab : 'overview';
$here = 'admin/index.php?tab=' . $tab;

/* =====================================================================
   Row actions: [file, change to the row (null deletes it), message]
   ===================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        admin_done($here, 'Your session has expired. Please try again.', true);
    }

    /* A customer forgot the password: make a new one, shown once */
    if (post_choice('action', ['password']) === 'password') {
        $password = rtrim(strtr(base64_encode(random_bytes(9)), '+/', 'xy'), '=');
        $customer = update_customer(post_text('id'), ['password' => password_hash($password, PASSWORD_DEFAULT)]);
        admin_done($here, $customer
            ? "New password for {$customer['name']}: $password  Give it to the customer by phone. It is shown only once."
            : 'The password could not be changed.', !$customer);
    }

    $actions = [
        'handle'    => ['inquiries', fn ($row) => array_merge($row, ['status' => 'handled']), 'Marked as handled.'],
        'delete'    => ['inquiries', fn ($row) => null, 'The inquiry was deleted.'],
        'confirm'   => ['bookings', fn ($row) => array_merge($row, ['status' => 'confirmed']), 'The booking is confirmed.'],
        'cancel'    => ['bookings', fn ($row) => array_merge($row, ['status' => 'cancelled']), 'The booking is cancelled and the hour is free again.'],
        'sold'      => ['cars', fn ($row) => array_merge($row, ['status' => 'sold']), 'Marked as sold.'],
        'available' => ['cars', fn ($row) => array_merge($row, ['status' => 'available']), 'Marked as available.'],
        'feature'   => ['cars', fn ($row) => array_merge($row, ['featured' => empty($row['featured'])]), 'The home page selection is updated.'],
    ];

    $action = post_choice('action', array_keys($actions));
    $id     = post_text('id');
    if ($action === '') {
        admin_done($here, 'This action is not known.', true);
    }

    [$file, $change, $message] = $actions[$action];
    $found = false;
    $saved = update_json($file, function (array $rows) use ($id, $change, &$found): ?array {
        foreach ($rows as $key => $row) {
            if ($row['id'] === $id) {
                $found      = true;
                $rows[$key] = $change($row);
            }
        }
        return $found ? array_filter($rows) : null;
    });

    if (!$saved) {
        admin_done($here, "The file data/$file.json could not be written. Please check its permissions.", true);
    }
    admin_done($here, $found ? $message : 'This entry no longer exists.', !$found);
}

/* =====================================================================
   Data
   ===================================================================== */
$cars      = all_cars();
$inquiries = load_json('inquiries');
$bookings  = load_json('bookings');
$orders    = load_json('orders');
$customers = load_json('customers');

usort($inquiries, fn ($a, $b) => strcmp($b['date'], $a['date']));
usort($bookings, fn ($a, $b) => [$a['date'], $a['time']] <=> [$b['date'], $b['time']]);
usort($orders, fn ($a, $b) => strcmp($b['created'], $a['created']));
usort($customers, fn ($a, $b) => strcmp($b['created'], $a['created']));
usort($cars, fn ($a, $b) => strnatcmp($a['lot'], $b['lot']));

$is_new  = fn (array $row): bool => $row['status'] === 'new';
$waiting = [
    'overview'  => 0,
    'orders'    => count(array_filter($orders, fn ($row) => $row['stage'] === 'received')),
    'inquiries' => count(array_filter($inquiries, $is_new)),
    'bookings'  => count(array_filter($bookings, $is_new)),
    'cars'      => 0,
    'customers' => 0,
];

/** The orders table, used by the dashboard and by the Orders tab. */
function orders_table(array $orders): string
{
    ob_start(); ?>
    <div class="admin-scroll">
        <table class="admin-table">
            <thead><tr><th>Order</th><th>Customer</th><th>Car</th><th>Price</th><th>Received</th><th>Stage</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
                <tr<?= is_open_order($order) ? '' : ' class="is-done"' ?>>
                    <td class="nowrap"><?= e($order['reference']) ?><br><small><?= e(date('j M Y', strtotime($order['created']))) ?></small></td>
                    <td><?= e($order['name']) ?><br><small><?= e($order['phone']) ?></small></td>
                    <td><?= e($order['car_name']) ?><br><small>Lot <?= e($order['lot']) ?></small></td>
                    <td><?= e(format_price($order['price'])) ?></td>
                    <td><?= e(format_price($order['paid'])) ?></td>
                    <td class="status-<?= $order['stage'] === 'received' ? 'new' : e($order['stage']) ?>"><?= e(stage_texts($order['stage'], $order['delivery'])[0]) ?><br><small><?= e(is_open_order($order) ? order_place($order) : '') ?></small></td>
                    <td><div class="admin-actions"><a class="text-btn" href="<?= e(url('admin/order.php?id=' . $order['id'])) ?>">Open<span class="sr-only"> <?= e($order['reference']) ?></span></a></div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php return (string) ob_get_clean();
}

/** "Lot 08, Lamborghini Revuelto", or a dash when no car is linked. */
function lot_name(string $id): string
{
    $car = find_car($id);
    return $car ? 'Lot ' . $car['lot'] . ', ' . car_name($car) : '–';
}

/** Phone, email and any extra lines, folded under the name. */
function contact_details(array $row, array $lines): string
{
    $html = '';
    if (!empty($row['phone'])) {
        $html .= '<p><a href="tel:' . e(preg_replace('/[^\d+]/', '', $row['phone'])) . '">' . e($row['phone']) . '</a></p>';
    }
    if (!empty($row['email'])) {
        $html .= '<p><a href="mailto:' . e($row['email']) . '">' . e($row['email']) . '</a></p>';
    }
    foreach (array_filter($lines) as $line) {
        $html .= '<p>' . e($line) . '</p>';
    }
    return $html === '' ? '' : '<details><summary>Details</summary>' . $html . '</details>';
}

admin_header(TABS[$tab]);
?>
<h1 class="h2"><?= e(TABS[$tab]) ?></h1>

<nav class="admin-tabs" aria-label="Dashboard">
    <?php foreach (TABS as $key => $label): ?>
        <a href="<?= e(url("admin/index.php?tab=$key")) ?>"<?= $key === $tab ? ' aria-current="page"' : '' ?>><?= e($label) ?><?php if ($waiting[$key]): ?> <small><?= $waiting[$key] ?> new</small><?php endif; ?></a>
    <?php endforeach; ?>
</nav>

<?php if ($tab === 'overview'):
    $today    = date('Y-m-d');
    $open     = array_filter($orders, 'is_open_order');
    $upcoming = array_filter($bookings, fn ($row) => $row['date'] >= $today && $row['status'] !== 'cancelled');
    $forSale  = array_filter($cars, fn ($row) => $row['status'] === 'available');
    $figures  = [
        ['Open orders', count($open), format_price(array_sum(array_column($open, 'price'))) . ' in total', 'orders'],
        ['Payments received', format_price(array_sum(array_column(array_filter($orders, fn ($row) => $row['stage'] !== 'cancelled'), 'paid'))), 'from all orders', 'orders'],
        ['New inquiries', $waiting['inquiries'], count($inquiries) . ' in total', 'inquiries'],
        ['Coming appointments', count($upcoming), $waiting['bookings'] . ' to confirm', 'bookings'],
        ['Cars for sale', count($forSale), 'of ' . count($cars) . ' in the collection', 'cars'],
        ['Customers', count($customers), 'with an account', 'customers'],
    ]; ?>
    <ul class="admin-figures">
        <?php foreach ($figures as [$label, $number, $text, $link]): ?>
            <li><a href="<?= e(url("admin/index.php?tab=$link")) ?>">
                <span class="admin-figures__label"><?= e($label) ?></span>
                <strong><?= e($number) ?></strong>
                <span class="admin-figures__text"><?= e($text) ?></span>
            </a></li>
        <?php endforeach; ?>
    </ul>

    <h2 class="h4 admin-subtitle">Orders in progress</h2>
    <?php if ($open): ?>
        <?= orders_table(array_slice($open, 0, 6)) ?>
    <?php else: ?>
        <p class="admin-none">No open orders. A new order appears here as soon as a customer places it.</p>
    <?php endif; ?>

    <div class="admin-columns admin-columns--even">
        <section class="panel">
            <h2 class="h4">Next appointments</h2>
            <?php if (!$upcoming): ?><p class="panel__text">None at the moment.</p><?php endif; ?>
            <ul class="admin-list">
                <?php foreach (array_slice($upcoming, 0, 5) as $row): ?>
                    <li><span><?= e($row['name']) ?><small><?= e(lot_name($row['car'])) ?></small></span><span class="nowrap"><?= e(date('D j M', strtotime($row['date'])) . ', ' . $row['time']) ?></span></li>
                <?php endforeach; ?>
            </ul>
        </section>
        <section class="panel">
            <h2 class="h4">New inquiries</h2>
            <?php $fresh = array_slice(array_filter($inquiries, $is_new), 0, 5); ?>
            <?php if (!$fresh): ?><p class="panel__text">All answered.</p><?php endif; ?>
            <ul class="admin-list">
                <?php foreach ($fresh as $row): ?>
                    <li><span><?= e(($row['name'] ?? '') ?: 'Name not given') ?><small><?= e(INQUIRY_TYPES[$row['type']] ?? $row['type']) ?></small></span><span class="nowrap"><?= e(date('j M, H:i', strtotime($row['date']))) ?></span></li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>

<?php elseif ($tab === 'orders'): ?>
    <?= $orders ? orders_table($orders) : '<p class="empty__title">No orders yet.</p>' ?>

<?php elseif ($tab === 'customers' && !$customers): ?>
    <p class="empty__title">No customer accounts yet.</p>

<?php elseif ($tab === 'customers'): ?>
    <div class="admin-scroll">
        <table class="admin-table">
            <thead><tr><th>Name</th><th>Phone</th><th>Email</th><th>Since</th><th>Orders</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            <?php foreach ($customers as $row): ?>
                <tr>
                    <td><?= e($row['name']) ?></td>
                    <td class="nowrap"><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $row['phone'])) ?>"><?= e($row['phone']) ?></a></td>
                    <td><a href="mailto:<?= e($row['email']) ?>"><?= e($row['email']) ?></a></td>
                    <td class="nowrap"><?= e(date('j M Y', strtotime($row['created']))) ?></td>
                    <td><?= count(orders_of($row['id'])) ?></td>
                    <td><div class="admin-actions"><?= admin_action('password', $row['id'], 'New password', 'Make a new password? The old one stops working at once.', 'Yes, make one') ?></div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($tab === 'inquiries' && !$inquiries): ?>
    <p class="empty__title">No inquiries yet.</p>

<?php elseif ($tab === 'inquiries'): ?>
    <div class="admin-scroll">
        <table class="admin-table">
            <thead><tr><th>Date</th><th>Name</th><th>Type</th><th>Car</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            <?php foreach ($inquiries as $row):
                $name    = ($row['name'] ?? '') ?: 'Name not given';
                $handled = $row['status'] === 'handled';
                $method  = CONTACT_METHODS[$row['method'] ?? ''] ?? '';
                ?>
                <tr<?= $handled ? ' class="is-done"' : '' ?>>
                    <td class="nowrap"><?= e(date('j M Y', strtotime($row['date']))) ?><br><small><?= e(date('H:i', strtotime($row['date']))) ?></small></td>
                    <td><?= e($name) ?><?= contact_details($row, [$method ? "Prefers $method" : '', $row['message'] ?? '']) ?></td>
                    <td><?= e(INQUIRY_TYPES[$row['type']] ?? $row['type']) ?><br><small><?= e(SUBJECTS[$row['subject'] ?? ''] ?? '') ?></small></td>
                    <td><?= e(lot_name($row['car'] ?? '')) ?></td>
                    <td class="status-<?= e($row['status']) ?>"><?= $handled ? 'Handled' : 'New' ?></td>
                    <td>
                        <div class="admin-actions">
                            <?= $handled ? '' : admin_action('handle', $row['id'], 'Mark as handled') ?>
                            <?= admin_action('delete', $row['id'], 'Delete', 'Delete this inquiry? It cannot be brought back.') ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($tab === 'bookings' && !$bookings): ?>
    <p class="empty__title">No bookings yet.</p>

<?php elseif ($tab === 'bookings'): ?>
    <div class="admin-scroll">
        <table class="admin-table">
            <thead><tr><th>Appointment</th><th>Name</th><th>Type</th><th>Car</th><th>Reference</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            <?php foreach ($bookings as $row): ?>
                <tr<?= $row['status'] === 'cancelled' || $row['date'] < date('Y-m-d') ? ' class="is-done"' : '' ?>>
                    <td class="nowrap"><?= e(date('D j M Y', strtotime($row['date']))) ?><br><small><?= e($row['time']) ?></small></td>
                    <td><?= e($row['name']) ?><?= contact_details($row, [$row['notes']]) ?></td>
                    <td><?= e(BOOKING_TYPES[$row['type']] ?? $row['type']) ?></td>
                    <td><?= e(lot_name($row['car'])) ?></td>
                    <td class="nowrap"><?= e($row['reference']) ?></td>
                    <td class="status-<?= e($row['status']) ?>"><?= e(ucfirst($row['status'])) ?></td>
                    <td>
                        <div class="admin-actions">
                            <?= $row['status'] === 'new' ? admin_action('confirm', $row['id'], 'Confirm') : '' ?>
                            <?= $row['status'] === 'cancelled' ? '' : admin_action('cancel', $row['id'], 'Cancel') ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php else: ?>
    <div class="admin-bar">
        <p><?= count($cars) ?> automobiles</p>
        <a class="btn btn--primary" href="<?= e(url('admin/car-edit.php')) ?>">Add New Car</a>
    </div>
    <div class="admin-scroll">
        <table class="admin-table">
            <thead><tr><th><span class="sr-only">Photograph</span></th><th>Lot</th><th>Car</th><th>Price</th><th>Status</th><th>Home</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            <?php foreach ($cars as $car): ?>
                <tr>
                    <td><?= car_image($car, 0, '96px') ?></td>
                    <td><?= e($car['lot']) ?></td>
                    <td><a href="<?= e(car_url($car)) ?>" target="_blank" rel="noopener"><?= e(car_name($car)) ?></a><br><small><?= e($car['year'] . ' · ' . $car['category']) ?></small></td>
                    <td><?= $car['price_usd'] === null ? 'On request' : e(format_price($car['price_usd'])) ?></td>
                    <td class="status-<?= e($car['status']) ?>"><?= e(STATUSES[$car['status']]) ?></td>
                    <td><?= $car['featured'] ? 'Featured' : '–' ?></td>
                    <td>
                        <div class="admin-actions">
                            <a class="text-btn" href="<?= e(url('admin/car-edit.php?id=' . rawurlencode($car['id']))) ?>">Edit</a>
                            <?= $car['status'] === 'sold' ? '' : admin_action('sold', $car['id'], 'Mark as Sold') ?>
                            <?= $car['status'] === 'available' ? '' : admin_action('available', $car['id'], 'Mark as Available') ?>
                            <?= admin_action('feature', $car['id'], $car['featured'] ? 'Remove from Home' : 'Feature on Home') ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php
admin_footer();
