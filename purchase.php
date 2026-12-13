<?php
/**
 * Purchase page: /purchase.php?id=slug
 * Details, delivery and payment on one page. Visitors without an account
 * create it here with the order. No card number is ever asked for or stored:
 * the consultant sends the bank details or a payment link afterwards.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/customers.php';
require_once __DIR__ . '/includes/orders.php';
require_once __DIR__ . '/includes/components.php';

$car = find_car($_GET['id'] ?? null);
if (!$car) {
    require __DIR__ . '/404.php';
    exit;
}

$name     = car_name($car);
$customer = customer();
$for_sale = $car['status'] === 'available' && $car['price_usd'] !== null;
$price    = (int) $car['price_usd'];
$deposit  = deposit_of($price);
$errors   = [];
$notice   = '';
$values   = [
    'name'     => $customer['name'] ?? '',
    'phone'    => $customer['phone'] ?? '',
    'email'    => $customer['email'] ?? '',
    'delivery' => 'collect',
    'country'  => '',
    'city'     => '',
    'address'  => '',
    'plan'     => 'deposit',
    'method'   => 'transfer',
    'notes'    => '',
];

/* =====================================================================
   Placing the order
   ===================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $for_sale) {
    [$person, $errors] = validate_person();
    if ($customer) {
        $person['email'] = $customer['email'];
        unset($errors['email']);
    }
    $values = $person + [
        'delivery' => post_choice('delivery', array_keys(DELIVERY_METHODS)),
        'country'  => post_text('country', 60),
        'city'     => post_text('city', 60),
        'address'  => post_text('address', 200),
        'plan'     => post_choice('plan', array_keys(PAYMENT_PLANS)),
        'method'   => post_choice('method', array_keys(PAYMENT_METHODS)),
        'notes'    => post_text('notes', 600, true),
    ];

    if ($values['delivery'] === '') {
        $errors['delivery'] = t('Please choose how you receive the car.');
    }
    if ($values['delivery'] !== 'worldwide') {
        $values['country'] = $values['delivery'] === 'lebanon' ? 'Lebanon' : '';
    } elseif ($values['country'] === '') {
        $errors['country'] = t('Please enter the country.');
    }
    if ($values['delivery'] === 'collect') {
        $values['city'] = $values['address'] = '';
    } else {
        if ($values['city'] === '') {
            $errors['city'] = t('Please enter the city.');
        }
        if (mb_strlen($values['address']) < 5) {
            $errors['address'] = t('Please enter the full address.');
        }
    }
    if ($values['method'] === 'finance') {
        $values['plan'] = 'deposit';        // the bank pays the rest
    }
    if ($values['plan'] === '') {
        $errors['plan'] = t('Please choose how much you pay first.');
    }
    if ($values['method'] === '') {
        $errors['method'] = t('Please choose how you pay.');
    }
    if (post_choice('agree', ['1']) === '') {
        $errors['agree'] = t('Please tick this box to place the order.');
    }

    $password = post_password('new_password');
    if (!$customer) {
        if ($error = password_error($password)) {
            $errors['new_password'] = $error;
        }
        if (empty($errors['email']) && find_customer_by_email($values['email'])) {
            $errors['email'] = t('This address already has an account. Please sign in.');
        }
    }

    if (!csrf_valid()) {
        $notice = t('Your session has expired. Please send the form again.');
    } elseif (post_text('price') !== (string) $price) {
        $notice = t('The price of this car has changed since you opened the page. Please check it and send the order again.');
    } elseif ($errors) {
        $notice = t(MESSAGE_CHECK_FORM);
    } elseif (is_spam()) {
        redirect('collection.php');         // only bots fill in the hidden field
    } elseif ($customer && count(array_filter(orders_of($customer['id']), 'is_open_order')) >= ORDER_LIMIT) {
        $notice = t('You already have %s open orders. Please call us on %s to add another car.', ORDER_LIMIT, SITE_PHONE);
    } else {
        if (!$customer && ($customer = register_customer($person, $password))) {
            sign_in($customer);
        }
        $first = $values['plan'] === 'full' ? $price : $deposit;
        $order = $customer ? place_order($car, $customer, $values + ['first_payment' => $first]) : null;
        if ($order) {
            flash('order', $order['reference']);
            redirect('order.php?ref=' . $order['reference']);
        }
        $now      = array_column(load_json('cars'), 'status', 'id')[$car['id']] ?? '';
        $for_sale = $now === 'available';   // false when another customer was faster
        $notice   = message_save_failed();
    }
}

$page = [
    'id'          => 'purchase',
    'title'       => t('Buy the %s', $name),
    'description' => t('Order the %s, Lot %s, from Regency Luxury Motors in Beirut.', $name, $car['lot']),
    'image'       => "assets/cars/{$car['id']}/" . ($car['images'][0]['file'] ?? '1.jpg'),
    'scripts'     => ['purchase'],
];
require __DIR__ . '/includes/header.php';
?>

<nav class="container breadcrumb" aria-label="<?= e(t('Breadcrumb')) ?>">
    <ol>
        <li><a href="<?= e(url('collection.php')) ?>"><?= e(t('Collection')) ?></a></li>
        <li><a href="<?= e(car_url($car)) ?>"><bdi><?= e($name) ?></bdi></a></li>
        <li aria-current="page"><?= e(t('Purchase')) ?></li>
    </ol>
</nav>

<?php if (!$for_sale): ?>
<section class="container empty">
    <h1 class="empty__title"><?= e($car['price_usd'] === null && $car['status'] === 'available'
        ? t('The price of the %s is given on request.', $name)
        : t('The %s is no longer available.', $name)) ?></h1>
    <a class="btn btn--primary" href="<?= e(url('collection.php')) ?>"><?= e(t('Explore the Collection')) ?></a>
    <a class="btn btn--secondary" href="<?= e(url('contact.php')) ?>"><?= e(t('Write to us')) ?></a>
</section>

<?php else: ?>
<form class="container purchase" method="post" novalidate data-validate data-purchase
      data-price="<?= e($price) ?>" data-deposit="<?= e($deposit) ?>">
    <?= form_guard() ?>
    <input type="hidden" name="price" value="<?= e($price) ?>">

    <div class="purchase__form">
        <div>
            <h1 class="h2"><?= e(t('Your order')) ?></h1>
            <p class="purchase__lead"><?= e(t('Nothing is charged on this page. We hold the car for you, and a consultant calls to confirm before you pay.')) ?></p>
        </div>

        <section class="panel">
            <h2 class="h4 panel__step"><span>1</span><?= e(t('Your details')) ?></h2>
            <?php if (!$customer): ?>
                <p class="panel__text"><?= e(t('These details also create your account, where you follow the car.')) ?>
                    <a class="underlined" href="<?= e(url('account.php?car=' . rawurlencode($car['id']))) ?>"><?= e(t('I already have an account')) ?></a></p>
            <?php else: ?>
                <p class="panel__text"><?= e(t('Signed in as')) ?> <bdi><?= e($customer['email']) ?></bdi></p>
            <?php endif; ?>
            <div class="form-grid">
                <?php if ($customer): ?>
                    <?= field(['name' => 'name', 'label' => 'Full name', 'required' => true, 'value' => $values['name'], 'error' => $errors['name'] ?? '', 'attrs' => ['autocomplete' => 'name', 'maxlength' => 80]]) ?>
                    <?= field(['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'required' => true, 'value' => $values['phone'], 'error' => $errors['phone'] ?? '', 'attrs' => ['autocomplete' => 'tel', 'maxlength' => 30]]) ?>
                <?php else: ?>
                    <?= person_fields($values, $errors) ?>
                    <?= new_password_field('Password, at least 8 characters', $errors['new_password'] ?? '') ?>
                <?php endif; ?>
            </div>
        </section>

        <section class="panel">
            <h2 class="h4 panel__step"><span>2</span><?= e(t('Delivery')) ?></h2>
            <?= option_cards('delivery', 'How would you like to receive the car?', DELIVERY_METHODS, $values['delivery'], $errors['delivery'] ?? '') ?>
            <fieldset class="form-grid purchase__address" data-address>
                <legend class="sr-only"><?= e(t('Delivery address')) ?></legend>
                <div class="form-grid__full" data-country>
                    <?= field(['name' => 'country', 'label' => 'Country', 'required' => true, 'value' => $values['delivery'] === 'worldwide' ? $values['country'] : '', 'error' => $errors['country'] ?? '', 'attrs' => ['autocomplete' => 'country-name', 'maxlength' => 60]]) ?>
                </div>
                <?= field(['name' => 'city', 'label' => 'City', 'required' => true, 'value' => $values['city'], 'error' => $errors['city'] ?? '', 'attrs' => ['autocomplete' => 'address-level2', 'maxlength' => 60]]) ?>
                <?= field(['name' => 'address', 'label' => 'Street, building and floor', 'required' => true, 'value' => $values['address'], 'error' => $errors['address'] ?? '', 'attrs' => ['autocomplete' => 'street-address', 'maxlength' => 200]]) ?>
            </fieldset>
        </section>

        <section class="panel">
            <h2 class="h4 panel__step"><span>3</span><?= e(t('Payment')) ?></h2>
            <?= option_cards('method', 'How would you like to pay?', PAYMENT_METHODS, $values['method'], $errors['method'] ?? '') ?>
            <div data-plan>
                <?= option_cards('plan', 'What would you like to pay first?', [
                    'deposit' => [PAYMENT_PLANS['deposit'], t('%s now and the rest before delivery.', format_price($deposit))],
                    'full'    => [PAYMENT_PLANS['full'], t('%s in one payment.', format_price($price))],
                ], $values['plan'], $errors['plan'] ?? '') ?>
            </div>
            <?= field(['name' => 'notes', 'label' => 'Anything we should know?', 'type' => 'textarea', 'rows' => 3, 'value' => $values['notes'], 'attrs' => ['maxlength' => 600]]) ?>
        </section>
    </div>

    <aside class="purchase__summary" aria-label="<?= e(t('Summary')) ?>">
        <div class="panel">
            <div class="purchase__photo"><?= car_image($car, 0, '(min-width: 1080px) 420px, 100vw', true) ?></div>
            <p class="label label--accent"><?= e(t('Lot %s', $car['lot'])) ?></p>
            <h2 class="h3"><bdi><?= e($name) ?></bdi></h2>
            <p class="purchase__facts"><?= e($car['year']) ?> · <?= e(car_text($car, 'exterior_color')) ?> · <?= e(format_km($car['mileage_km'])) ?></p>
            <dl class="sums">
                <div><dt><?= e(t('Price')) ?></dt><dd><?= e(format_price($price)) ?></dd></div>
                <div><dt><?= e(t('You pay first')) ?></dt><dd data-sum-first><?= e(format_price($values['plan'] === 'full' ? $price : $deposit)) ?></dd></div>
                <div><dt><?= e(t('Before delivery')) ?></dt><dd data-sum-rest><?= e(format_price($values['plan'] === 'full' ? 0 : $price - $deposit)) ?></dd></div>
            </dl>
            <div class="field purchase__agree">
                <label class="check">
                    <input type="checkbox" name="agree" value="1" required autocomplete="off" aria-describedby="agree-error"<?= isset($errors['agree']) ? ' aria-invalid="true"' : '' ?>>
                    <span class="check__box" aria-hidden="true"></span><span><?= e(t('I want to buy this car at the price shown.')) ?></span>
                </label>
                <p class="field__error" id="agree-error" role="alert"><?= e($errors['agree'] ?? '') ?></p>
            </div>
            <p class="form-status is-error" data-form-status role="alert"><?= e($notice) ?></p>
            <button type="submit" class="btn btn--primary btn--wide"><?= e(t('Place my order')) ?></button>
            <p class="note"><?= e(t('You can cancel free of charge until the payment is confirmed.')) ?></p>
        </div>
    </aside>
</form>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
