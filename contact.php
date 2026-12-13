<?php
/**
 * Contact details, map and contact form.
 * ?subject=<key> and ?car=<id> pre-select the matching fields.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$subject = $_GET['subject'] ?? '';
$values  = [
    'subject' => is_string($subject) && isset(SUBJECTS[$subject]) ? $subject : 'general',
    'car'     => find_car($_GET['car'] ?? null)['id'] ?? '',
    'method'  => 'phone',
];
$errors = [];
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$person, $errors] = validate_person();
    $carId  = post_text('car');
    $values = $person + [
        'subject' => post_choice('subject', array_keys(SUBJECTS)),
        'car'     => find_car($carId)['id'] ?? '',
        'method'  => post_choice('method', array_keys(CONTACT_METHODS)),
        'message' => post_text('message', 2000, true),
    ];
    if ($values['subject'] === '') {
        $errors['subject'] = t('Please choose a subject.');
    }
    if ($carId !== '' && $values['car'] === '') {
        $errors['car'] = t('Please choose a car from the list.');
    }
    if ($values['method'] === '') {
        $errors['method'] = t('Please choose how we should reply.');
    }
    if (mb_strlen($values['message']) < 5) {
        $errors['message'] = t('Please write a short message.');
    }

    if (!csrf_valid()) {
        $notice = t('Your session has expired. Please send the form again.');
    } elseif ($errors) {
        $notice = t(MESSAGE_CHECK_FORM);
    } elseif (is_spam() || save_inquiry(['type' => 'contact'] + $values)) {
        flash('contact', $person['name']);
        redirect('contact.php#message');
    } else {
        $notice = message_save_failed();
    }
}
$sent = flash('contact');

$page = [
    'id'          => 'contact',
    'title'       => t('Contact'),
    'description' => t('Visit or write to Regency Luxury Motors, Regency House, Foch Street, Downtown Beirut.'),
];
require __DIR__ . '/includes/header.php';
?>

<header class="page-head">
    <div class="container page-head__inner">
        <h1 class="h1"><?= e(t('Contact')) ?></h1>
        <p class="page-head__text"><?= e(t('Ring the bell, pick up the telephone, or write. A person answers all three.')) ?></p>
    </div>
</header>

<div class="container contact">
    <section class="contact__details" aria-label="<?= e(t('Visit us')) ?>">
        <dl class="details">
            <div><dt><?= e(t('Address')) ?></dt><dd><address><?= e(t('Regency House, Foch Street')) ?><br><?= e(t('Downtown Beirut, Lebanon')) ?></address></dd></div>
            <div><dt><?= e(t('Phone')) ?></dt><dd><a href="tel:<?= e(str_replace(' ', '', SITE_PHONE)) ?>" dir="ltr"><?= e(SITE_PHONE) ?></a></dd></div>
            <div><dt><?= e(t('Email')) ?></dt><dd><a href="mailto:<?= e(SITE_EMAIL) ?>" dir="ltr"><?= e(SITE_EMAIL) ?></a></dd></div>
            <div><dt><?= e(t('Hours')) ?></dt><dd><?= e(t(SITE_HOURS)) ?><br><?= e(t(SITE_SUNDAY)) ?></dd></div>
        </dl>
        <iframe class="contact__map" src="<?= e(URL_MAP_EMBED) ?>" title="<?= e(t('Map of Foch Street, Downtown Beirut')) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        <a class="btn btn--secondary" href="<?= e(URL_DIRECTIONS) ?>" target="_blank" rel="noopener"><?= e(t('Get Directions')) ?></a>
    </section>

    <section class="contact__form" id="message" aria-label="<?= e(t('Write to us')) ?>">
        <?php if ($sent): ?>
            <div class="success" role="status">
                <?= logo('logo-mark', 'success__mark') ?>
                <h2 class="h2"><?= e(t('Thank you, %s.', $sent)) ?></h2>
                <p><?= e(t('A consultant will contact you within 24 hours.')) ?></p>
                <?= arrow_link(url('collection.php'), 'Return to the Collection') ?>
            </div>
        <?php else: ?>
            <form action="<?= e(url('contact.php#message')) ?>" method="post" novalidate data-validate>
                <?= form_guard() ?>
                <div class="form-grid">
                    <?= person_fields($values, $errors) ?>
                    <?= field(['name' => 'subject', 'label' => 'Subject', 'type' => 'select', 'required' => true, 'options' => SUBJECTS, 'value' => $values['subject'], 'error' => $errors['subject'] ?? '']) ?>
                    <div class="form-grid__full">
                        <?= field(['name' => 'car', 'label' => 'Related car', 'type' => 'select', 'options' => car_options('No particular car'), 'value' => $values['car'], 'error' => $errors['car'] ?? '']) ?>
                    </div>
                    <div class="form-grid__full">
                        <?= field(['name' => 'message', 'label' => 'Message', 'type' => 'textarea', 'rows' => 5, 'required' => true, 'value' => $values['message'] ?? '', 'error' => $errors['message'] ?? '', 'attrs' => ['maxlength' => 2000]]) ?>
                    </div>
                </div>
                <fieldset class="choice">
                    <legend><?= e(t('Preferred contact method')) ?></legend>
                    <?php foreach (CONTACT_METHODS as $key => $label): ?>
                        <label><input type="radio" name="method" value="<?= e($key) ?>"<?= $values['method'] === $key ? ' checked' : '' ?>><span><?= e(t($label)) ?></span></label>
                    <?php endforeach; ?>
                    <p class="field__error"><?= e($errors['method'] ?? '') ?></p>
                </fieldset>
                <p class="form-status is-error" data-form-status role="alert"><?= e($notice) ?></p>
                <button type="submit" class="btn btn--primary"><?= e(t('Send Message')) ?></button>
            </form>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
