<?php
/**
 * One order, for the customer who placed it: /order.php?ref=ORD-123456
 * Shows the stage, where the car is now, every update and the payments.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/customers.php';
require_once __DIR__ . '/includes/orders.php';

$reference = $_GET['ref'] ?? '';
$reference = is_string($reference) && preg_match('/^ORD-\d{6}$/D', $reference) ? $reference : '';
$customer  = customer();
if (!$customer && $reference !== '') {
    redirect('account.php?order=' . $reference);
}

$order = $customer ? find_order('reference', $reference) : null;
if (!$order || $order['customer'] !== $customer['id']) {
    require __DIR__ . '/404.php';           // the same answer for a wrong and for a foreign reference
    exit;
}

$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $notice = t('Your session has expired. Please send the form again.');
    } elseif (update_order($order['id'], fn ($row) => can_cancel($row) ? with_stage($row, 'cancelled') : null)) {
        redirect('order.php?ref=' . $reference);
    } else {
        $notice = t('This order can no longer be cancelled here. Please call us on %s.', SITE_PHONE);
    }
}

$is_new    = flash('order') === $reference;
$open      = is_open_order($order);
$cancelled = $order['stage'] === 'cancelled';
$car       = find_car($order['car']);
$position  = array_search($order['stage'], array_keys(ORDER_STAGES), true);
[$stage, $stage_text] = stage_texts($order['stage'], $order['delivery']);

/* The map shows the place the house has written down, never the customer's address */
$map = $order['location'] === ''
    ? URL_MAP_EMBED
    : 'https://www.google.com/maps?q=' . rawurlencode($order['location']) . '&z=11&output=embed';

$whatsapp = 'https://wa.me/' . SITE_WHATSAPP . '?text=' . rawurlencode(t('Hello, I have a question about my order %s.', $reference));

$page = [
    'id'    => 'account',
    'title' => t('Order %s', $reference),
];
require __DIR__ . '/includes/header.php';
?>

<nav class="container breadcrumb" aria-label="<?= e(t('Breadcrumb')) ?>">
    <ol>
        <li><a href="<?= e(url('account.php')) ?>"><?= e(t('My account')) ?></a></li>
        <li aria-current="page"><bdi><?= e($reference) ?></bdi></li>
    </ol>
</nav>

<div class="container tracking">
    <header class="tracking__head">
        <?php if ($is_new): ?>
            <p class="tracking__thanks" role="status"><strong><?= e(t('Thank you, %s.', $order['name'])) ?></strong> <?= e(t('The car is held for you. This page shows every step from here.')) ?></p>
        <?php endif; ?>
        <p class="label label--accent"><bdi><?= e($reference) ?></bdi></p>
        <h1 class="h2"><bdi><?= e($order['car_name']) ?></bdi></h1>
        <p class="form-status is-error" role="alert"><?= e($notice) ?></p>
    </header>

    <?php if (!$cancelled): ?>
        <ol class="stages" aria-label="<?= e(t('Progress of the order')) ?>">
            <?php foreach (array_keys(ORDER_STAGES) as $i => $key):
                $done = $i < $position || !$open; ?>
                <li class="<?= $done ? 'is-done' : ($i === $position ? 'is-now' : '') ?>"<?= $i === $position ? ' aria-current="step"' : '' ?>>
                    <span class="stages__mark" aria-hidden="true"><?= $done ? icon('check', 18) : $i + 1 ?></span>
                    <span class="stages__name"><?= e(t(stage_texts($key, $order['delivery'])[0])) ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>

    <div class="tracking__main">
        <section class="panel now" aria-labelledby="now-title">
            <h2 class="label" id="now-title"><?= e($cancelled ? t('The order') : t('Where your car is now')) ?></h2>
            <?php if ($cancelled): ?>
                <p class="h3"><?= e(t($stage)) ?></p>
            <?php else: ?>
                <p class="h3 now__place"><?= icon('pin', 26) ?><span dir="auto"><?= e(order_place($order)) ?></span></p>
            <?php endif; ?>
            <p class="now__text"><?= e(t($stage_text)) ?></p>
            <?php if ($open && $order['eta'] !== ''): ?>
                <p class="now__eta"><?= e($order['delivery'] === 'collect' ? t('Expected to be ready') : t('Expected delivery')) ?>: <strong><?= e(format_day(new DateTimeImmutable($order['eta']))) ?></strong></p>
            <?php endif; ?>
            <?php if ($open): ?>
                <iframe class="now__map" src="<?= e($map) ?>" title="<?= e(t('Map: where your car is now')) ?>" loading="lazy" referrerpolicy="no-referrer"></iframe>
            <?php endif; ?>
        </section>

        <section aria-labelledby="updates-title">
            <h2 class="h3 account__title" id="updates-title"><?= e(t('What has happened so far')) ?></h2>
            <ol class="updates">
                <?php foreach (array_reverse($order['history']) as $update):
                    $moment = new DateTimeImmutable($update['date']); ?>
                    <li>
                        <p class="updates__date"><?= e(format_day($moment)) ?> · <bdi><?= e($moment->format('H:i')) ?></bdi></p>
                        <p class="updates__stage"><?= e(t(stage_texts($update['stage'], $order['delivery'])[0])) ?></p>
                        <?php if ($update['location'] !== ''): ?>
                            <p class="updates__place"><?= icon('pin', 16) ?><span dir="auto"><?= e($update['location']) ?></span></p>
                        <?php endif; ?>
                        <?php if ($update['note'] !== ''): ?>
                            <p class="updates__note" dir="auto"><?= e($update['note']) ?></p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
    </div>

    <aside class="tracking__side" aria-label="<?= e(t('Summary')) ?>">
        <div class="panel">
            <?php if ($car): ?>
                <a class="purchase__photo" href="<?= e(car_url($car)) ?>"><?= car_image($car, 0, '(min-width: 1080px) 420px, 100vw') ?></a>
            <?php endif; ?>
            <dl class="sums">
                <div><dt><?= e(t('Price')) ?></dt><dd><?= e(format_price($order['price'])) ?></dd></div>
                <div><dt><?= e(t('Received')) ?></dt><dd><?= e(format_price($order['paid'])) ?></dd></div>
                <?php if ($open && $order['paid'] < $order['first_payment']): ?>
                    <div class="sums__due"><dt><?= e(t('Next payment')) ?></dt><dd><?= e(format_price($order['first_payment'] - $order['paid'])) ?></dd></div>
                <?php elseif (!$cancelled): ?>
                    <div><dt><?= e(t('Still to pay')) ?></dt><dd><?= e(format_price($order['price'] - $order['paid'])) ?></dd></div>
                <?php endif; ?>
            </dl>
            <dl class="facts">
                <div><dt><?= e(t('Payment')) ?></dt><dd><?= e(t(PAYMENT_METHODS[$order['method']][0])) ?></dd></div>
                <div>
                    <dt><?= e(t('Delivery')) ?></dt>
                    <dd><?= e(t(DELIVERY_METHODS[$order['delivery']][0])) ?>
                        <?php if ($order['address'] !== ''): ?>
                            <br><bdi><?= e($order['address']) ?></bdi><br><bdi><?= e($order['city']) ?></bdi> · <bdi><?= e(t($order['country'])) ?></bdi>
                        <?php endif; ?>
                    </dd>
                </div>
            </dl>
            <a class="btn btn--primary btn--wide" href="<?= e($whatsapp) ?>" target="_blank" rel="noopener"><?= e(t('Ask about this order')) ?></a>
            <?php if (can_cancel($order)): ?>
                <details class="cancel">
                    <summary><?= e(t('Cancel this order')) ?></summary>
                    <p><?= e(t('The car will be offered to other customers again.')) ?></p>
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <button type="submit" class="text-btn"><?= e(t('Yes, cancel it')) ?></button>
                    </form>
                </details>
            <?php endif; ?>
        </div>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
