<?php
/**
 * One order in the admin panel: /admin/order.php?id=...
 * What is saved here is what the customer reads on the order page.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/orders.php';

admin_guard();

$id    = $_GET['id'] ?? '';
$order = is_string($id) ? find_order('id', $id) : null;
if (!$order) {
    admin_done('admin/index.php?tab=orders', 'This order does not exist.', true);
}

$here   = 'admin/order.php?id=' . $order['id'];
$closed = $order['stage'] === 'cancelled';
$errors = [];
$values = [
    'stage'    => $order['stage'],
    'location' => $order['location'],
    'eta'      => $order['eta'],
    'paid'     => (string) $order['paid'],
    'note'     => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$closed) {
    if (!csrf_valid()) {
        admin_done($here, 'Your session has expired. Please try again.', true);
    }
    $values = [
        'stage'    => post_choice('stage', [...array_keys(ORDER_STAGES), 'cancelled']),
        'location' => post_text('location', 120),
        'eta'      => post_text('eta', 10),
        'paid'     => post_text('paid', 12),
        'note'     => post_text('note', 400, true),
    ];

    if ($values['stage'] === '') {
        $errors['stage'] = 'Please choose a stage.';
    }
    if ($values['stage'] === 'transit' && $order['delivery'] !== 'collect' && $values['location'] === '') {
        $errors['location'] = 'Please write where the car is, for example "Port of Beirut".';
    }
    $eta = DateTimeImmutable::createFromFormat('!Y-m-d', $values['eta']);
    if ($values['eta'] !== '' && (!$eta || $eta->format('Y-m-d') !== $values['eta'])) {
        $errors['eta'] = 'Please choose a valid date.';
    }
    if (!ctype_digit($values['paid']) || (int) $values['paid'] > $order['price']) {
        $errors['paid'] = 'Please enter an amount from 0 to ' . format_price($order['price']) . ', digits only.';
    }

    if (!$errors) {
        $saved = update_order($order['id'], function (array $row) use ($values): ?array {
            if ($row['stage'] === 'cancelled') {
                return null;                // the customer cancelled in the meantime
            }
            $news = $values['note'] !== '' || $values['stage'] !== $row['stage'] || $values['location'] !== $row['location'];
            if ($news) {
                $row = with_stage($row, $values['stage'], $values['location'], $values['note']);
            }
            $row['eta']  = $values['eta'];
            $row['paid'] = (int) $values['paid'];
            return $row;
        });
        admin_done($here, $saved ? 'Saved. The customer sees it now.' : 'The order could not be saved. Please check it and try again.', !$saved);
    }
}

$stages = array_map(fn ($key) => stage_texts($key, $order['delivery'])[0], array_combine(array_keys(ORDER_STAGES), array_keys(ORDER_STAGES)));

admin_header('Order ' . $order['reference']);
?>
<p><a class="text-btn" href="<?= e(url('admin/index.php?tab=orders')) ?>">All orders</a></p>
<h1 class="h2 admin-title"><?= e($order['car_name']) ?> <small><?= e($order['reference']) ?></small></h1>

<div class="admin-columns">
    <section class="panel">
        <?php if ($closed): ?>
            <h2 class="h4">This order is cancelled</h2>
            <p class="panel__text">The car is for sale again. The order stays here for your records.</p>
        <?php else: ?>
            <h2 class="h4">Update the customer</h2>
            <p class="panel__text">Choose the stage and write where the car is. The customer sees both at once.</p>
            <form method="post" novalidate>
                <?= form_guard() ?>
                <div class="form-grid">
                    <?= field(['name' => 'stage', 'label' => 'Stage', 'type' => 'select', 'required' => true, 'options' => $stages + ['cancelled' => 'Cancelled (the car is for sale again)'], 'value' => $values['stage'], 'error' => $errors['stage'] ?? '']) ?>
                    <?= field(['name' => 'location', 'label' => 'Where the car is now', 'placeholder' => 'Empty means Regency House', 'value' => $values['location'], 'error' => $errors['location'] ?? '', 'attrs' => ['maxlength' => 120]]) ?>
                    <?= field(['name' => 'eta', 'label' => 'Expected delivery', 'type' => 'date', 'value' => $values['eta'], 'error' => $errors['eta'] ?? '']) ?>
                    <?= field(['name' => 'paid', 'label' => 'Received so far (USD)', 'type' => 'number', 'required' => true, 'value' => $values['paid'], 'error' => $errors['paid'] ?? '', 'attrs' => ['min' => 0, 'max' => $order['price'], 'step' => 1]]) ?>
                    <div class="form-grid__full">
                        <?= field(['name' => 'note', 'label' => 'Message to the customer', 'type' => 'textarea', 'rows' => 3, 'value' => $values['note'], 'attrs' => ['maxlength' => 400]]) ?>
                    </div>
                </div>
                <button type="submit" class="btn btn--primary">Save Update</button>
            </form>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2 class="h4">Order</h2>
        <dl class="facts">
            <div><dt>Customer</dt><dd><?= e($order['name']) ?><br><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $order['phone'])) ?>"><?= e($order['phone']) ?></a><br><a href="mailto:<?= e($order['email']) ?>"><?= e($order['email']) ?></a></dd></div>
            <div><dt>Placed</dt><dd><?= e(date('j M Y, H:i', strtotime($order['created']))) ?></dd></div>
            <div><dt>Price</dt><dd><?= e(format_price($order['price'])) ?></dd></div>
            <div><dt>First payment</dt><dd><?= e(format_price($order['first_payment'])) ?>, <?= e(PAYMENT_PLANS[$order['plan']]) ?></dd></div>
            <div><dt>Pays by</dt><dd><?= e(PAYMENT_METHODS[$order['method']][0]) ?></dd></div>
            <div><dt>Delivery</dt><dd><?= e(DELIVERY_METHODS[$order['delivery']][0]) ?><?php if ($order['address'] !== ''): ?><br><?= e($order['address']) ?><br><?= e($order['city'] . ', ' . $order['country']) ?><?php endif; ?></dd></div>
            <?php if ($order['notes'] !== ''): ?>
                <div><dt>Notes</dt><dd class="facts__notes"><?= e($order['notes']) ?></dd></div>
            <?php endif; ?>
        </dl>
    </section>
</div>

<section class="admin-history">
    <h2 class="h4">History</h2>
    <ol class="updates">
        <?php foreach (array_reverse($order['history']) as $update): ?>
            <li>
                <p class="updates__date"><?= e(date('j M Y, H:i', strtotime($update['date']))) ?></p>
                <p class="updates__stage"><?= e(stage_texts($update['stage'], $order['delivery'])[0]) ?></p>
                <?php if ($update['location'] !== ''): ?><p class="updates__place"><?= icon('pin', 16) ?><span dir="auto"><?= e($update['location']) ?></span></p><?php endif; ?>
                <?php if ($update['note'] !== ''): ?><p class="updates__note" dir="auto"><?= e($update['note']) ?></p><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</section>
<?php
admin_footer();
