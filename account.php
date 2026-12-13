<?php
/**
 * Customer account.
 * Signed out: sign in or create an account. Signed in: orders, details, sign out.
 * ?car=<id> and ?order=<reference> lead back to where the visitor came from.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/customers.php';
require_once __DIR__ . '/includes/orders.php';

$customer = customer();
$target   = after_sign_in();
$action   = '';
$values   = [];
$errors   = [];
$notice   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_choice('action', $customer ? ['details', 'sign-out'] : ['sign-in', 'register']);

    if (!csrf_valid()) {
        $notice = t('Your session has expired. Please send the form again.');

    } elseif ($action === 'sign-in' && !is_spam()) {
        $values = ['email' => post_text('email', 120)];
        $found  = find_customer_by_email($values['email']);
        if ($found && password_verify(post_password('password'), $found['password'])) {
            sign_in($found);
            redirect($target);
        }
        sleep(1);                           // slows down guessing
        $notice = t('The email address or the password is not correct.');

    } elseif ($action === 'register' && !is_spam()) {
        [$values, $errors] = validate_person();
        $password = post_password('new_password');
        if ($error = password_error($password)) {
            $errors['new_password'] = $error;
        }
        if (empty($errors['email']) && find_customer_by_email($values['email'])) {
            $errors['email'] = t('This address already has an account. Please sign in.');
        }
        if ($errors) {
            $notice = t(MESSAGE_CHECK_FORM);
        } elseif ($created = register_customer($values, $password)) {
            sign_in($created);
            redirect($target);
        } else {
            $notice = message_save_failed();
        }

    } elseif ($action === 'details') {
        $values = ['name' => post_text('name', 80), 'phone' => post_text('phone', 30)];
        if (mb_strlen($values['name']) < 2) {
            $errors['name'] = t('Please enter your name.');
        }
        if (!valid_phone($values['phone'])) {
            $errors['phone'] = t('Please enter a valid phone number.');
        }
        $changes  = $values;
        $password = post_password('new_password');
        if ($password !== '') {
            if ($error = password_error($password)) {
                $errors['new_password'] = $error;
            }
            if (!password_verify(post_password('password'), $customer['password'])) {
                $errors['password'] = t('Your present password is not correct.');
            }
            if (!$errors) {
                $changes['password'] = password_hash($password, PASSWORD_DEFAULT);
            }
        }
        if ($errors) {
            $notice = t(MESSAGE_CHECK_FORM);
        } elseif ($changed = update_customer($customer['id'], $changes)) {
            sign_in($changed);
            flash('account', 'Your details are saved.');
            redirect('account.php#details');
        } else {
            $notice = message_save_failed();
        }

    } elseif ($action === 'sign-out') {
        sign_out();
        redirect('account.php');
    }
}

$details = $action === 'details' ? $values : $customer;
$saved   = flash('account');

$page = [
    'id'          => 'account',
    'title'       => $customer ? t('My account') : t('Sign in'),
    'description' => t('Follow your order with Regency Luxury Motors: where your car is and what happens next.'),
];
require __DIR__ . '/includes/header.php';
?>

<?php if (!$customer): ?>
<header class="page-head">
    <div class="container page-head__inner">
        <h1 class="h1"><?= e(t('Your account')) ?></h1>
        <p class="page-head__text"><?= e($target === 'account.php'
            ? t('Follow your car from our door to yours: every stage, every place, every paper.')
            : t('Please sign in or create an account to continue.')) ?></p>
    </div>
</header>

<div class="container account-entry">
    <section class="panel" aria-labelledby="sign-in-title">
        <h2 class="h3" id="sign-in-title"><?= e(t('Sign in')) ?></h2>
        <p class="panel__text"><?= e(t('Welcome back.')) ?></p>
        <form method="post" novalidate data-validate>
            <?= form_guard() ?>
            <input type="hidden" name="action" value="sign-in">
            <?= field(['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true, 'value' => $action === 'sign-in' ? $values['email'] ?? '' : '', 'attrs' => ['autocomplete' => 'email', 'maxlength' => 120]]) ?>
            <?= field(['name' => 'password', 'label' => 'Password', 'type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'current-password', 'maxlength' => 72]]) ?>
            <p class="form-status is-error" data-form-status role="alert"><?= e($action === 'sign-in' ? $notice : '') ?></p>
            <button type="submit" class="btn btn--primary btn--wide"><?= e(t('Sign in')) ?></button>
        </form>
        <p class="note"><?= e(t('Password forgotten? Call us and we will give you a new one:')) ?> <a class="underlined" href="tel:<?= e(str_replace(' ', '', SITE_PHONE)) ?>"><bdi dir="ltr"><?= e(SITE_PHONE) ?></bdi></a></p>
    </section>

    <section class="panel" aria-labelledby="register-title">
        <h2 class="h3" id="register-title"><?= e(t('Create an account')) ?></h2>
        <p class="panel__text"><?= e(t('It takes a minute and you need it only once.')) ?></p>
        <form method="post" novalidate data-validate>
            <?= form_guard() ?>
            <input type="hidden" name="action" value="register">
            <div class="form-grid">
                <?= person_fields($action === 'register' ? $values : [], $action === 'register' ? $errors : []) ?>
                <?= new_password_field('Password, at least 8 characters', $errors['new_password'] ?? '') ?>
            </div>
            <p class="form-status is-error" data-form-status role="alert"><?= e($action === 'register' ? $notice : '') ?></p>
            <button type="submit" class="btn btn--secondary btn--wide"><?= e(t('Create my account')) ?></button>
        </form>
    </section>
</div>

<p class="container account-admin"><?= e(t('Do you work at the showroom?')) ?> <a class="underlined" href="<?= e(url('admin/')) ?>"><?= e(t('Admin sign-in')) ?></a></p>

<?php else:
    $orders = orders_of($customer['id']); ?>
<header class="page-head">
    <div class="container page-head__inner">
        <h1 class="h1"><?= e(t('Welcome, %s.', $customer['name'])) ?></h1>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="sign-out">
            <button type="submit" class="text-btn"><?= e(t('Sign out')) ?></button>
        </form>
    </div>
</header>

<div class="container account">
    <section aria-labelledby="orders-title">
        <h2 class="h3 account__title" id="orders-title"><?= e(t('My orders')) ?></h2>
        <?php if (!$orders): ?>
            <div class="panel">
                <p class="panel__text"><?= e(t('You have no orders yet. When you buy a car, you can follow it here.')) ?></p>
                <a class="btn btn--primary" href="<?= e(url('collection.php')) ?>"><?= e(t('Explore the Collection')) ?></a>
            </div>
        <?php else: ?>
            <ul class="orders">
                <?php foreach ($orders as $order):
                    $car = find_car($order['car']); ?>
                    <li class="order-card<?= $order['stage'] === 'cancelled' ? ' order-card--cancelled' : '' ?>">
                        <div class="order-card__media"><?= $car ? car_image($car, 0, '220px') : '' ?></div>
                        <div class="order-card__text">
                            <p class="label"><bdi><?= e($order['reference']) ?></bdi></p>
                            <h3 class="order-card__name"><a href="<?= e(url('order.php?ref=' . $order['reference'])) ?>"><bdi><?= e($order['car_name']) ?></bdi></a></h3>
                            <p class="order-card__stage"><?= e(t(stage_texts($order['stage'], $order['delivery'])[0])) ?></p>
                            <?php if (is_open_order($order)): ?>
                                <p class="order-card__place"><?= icon('pin', 18) ?><span dir="auto"><?= e(order_place($order)) ?></span></p>
                            <?php endif; ?>
                        </div>
                        <span class="order-card__arrow"><?= icon('arrow', 20) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="panel" id="details" aria-labelledby="details-title">
        <h2 class="h3" id="details-title"><?= e(t('My details')) ?></h2>
        <p class="panel__text"><bdi><?= e($customer['email']) ?></bdi></p>
        <form action="<?= e(url('account.php#details')) ?>" method="post" novalidate data-validate>
            <?= form_guard() ?>
            <input type="hidden" name="action" value="details">
            <?= field(['name' => 'name', 'label' => 'Full name', 'required' => true, 'value' => $details['name'], 'error' => $errors['name'] ?? '', 'attrs' => ['autocomplete' => 'name', 'maxlength' => 80]]) ?>
            <?= field(['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'required' => true, 'value' => $details['phone'], 'error' => $errors['phone'] ?? '', 'attrs' => ['autocomplete' => 'tel', 'maxlength' => 30]]) ?>
            <?= field(['name' => 'password', 'label' => 'Present password', 'type' => 'password', 'error' => $errors['password'] ?? '', 'attrs' => ['autocomplete' => 'current-password', 'maxlength' => 72]]) ?>
            <?= new_password_field('New password', $errors['new_password'] ?? '', false) ?>
            <p class="form-status<?= $notice ? ' is-error' : '' ?>" data-form-status role="status"><?= e($notice ?: ($saved ? t($saved) : '')) ?></p>
            <button type="submit" class="btn btn--secondary btn--wide"><?= e(t('Save my details')) ?></button>
        </form>
    </section>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
