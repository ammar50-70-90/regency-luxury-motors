<?php
/**
 * Services, trade-in valuation form and finance calculator.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

/* ---------- Trade-in form ---------- */
$values = [];
$errors = [];
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = [
        'brand'     => post_text('brand', 60),
        'model'     => post_text('model', 80),
        'year'      => post_text('year', 4),
        'mileage'   => str_replace([',', ' '], '', post_text('mileage', 12)),
        'condition' => post_choice('condition', CAR_CONDITIONS),
        'phone'     => post_text('phone', 30),
    ];
    if ($values['brand'] === '') {
        $errors['brand'] = t('Please enter the brand.');
    }
    if ($values['model'] === '') {
        $errors['model'] = t('Please enter the model.');
    }
    if (!ctype_digit($values['year']) || $values['year'] < 1920 || $values['year'] > (int) date('Y') + 1) {
        $errors['year'] = t('Please enter a valid year.');
    }
    if (!ctype_digit($values['mileage']) || $values['mileage'] > 2000000) {
        $errors['mileage'] = t('Please enter the mileage in kilometres.');
    }
    if ($values['condition'] === '') {
        $errors['condition'] = t('Please choose the condition.');
    }
    if (!valid_phone($values['phone'])) {
        $errors['phone'] = t('Please enter a valid phone number.');
    }

    if (!csrf_valid()) {
        $notice = t('Your session has expired. Please send the form again.');
    } elseif ($errors) {
        $notice = t(MESSAGE_CHECK_FORM);
    } elseif (is_spam() || save_inquiry([
        'type'    => 'trade-in',
        'subject' => 'trade-in',
        'car'     => '',
        'name'    => '',
        'phone'   => $values['phone'],
        'email'   => '',
        'message' => sprintf(
            '%s %s, %s, %s, condition: %s',
            $values['brand'],
            $values['model'],
            $values['year'],
            format_km((int) $values['mileage']),
            $values['condition']
        ),
    ])) {
        flash('trade-in', $values['brand'] . ' ' . $values['model']);
        redirect('services.php#valuation');
    } else {
        $notice = message_save_failed();
    }
}
$valued = flash('trade-in');

$page = [
    'id'          => 'services',
    'title'       => t('Services'),
    'description' => t('Acquisition, trade-in, bespoke finance, registration, global delivery and aftercare from Regency Luxury Motors, Beirut.'),
    'scripts'     => ['car'],
];
require __DIR__ . '/includes/header.php';

/* [subject, title, text, facts, car id and image number] */
$services = [
    ['sourcing', 'Acquisition & Sourcing',
        'Tell us the car, the colour and the year, and how long you are willing to wait. We have agents in Geneva, London, Stuttgart and Dubai, and a good many friends who prefer to sell without an advertisement.',
        ['Independent inspection before purchase', 'Provenance and service history verified', 'Most searches concluded in ten weeks'],
        ['bugatti-chiron-super-sport', 3]],
    ['trade-in', 'Trade-In & Valuation',
        'Bring your car on any weekday morning. Two of us will look at it properly, with a lamp and a paint gauge, and you will have a written figure before your coffee is cold. It stands for fourteen days.',
        ['Written offer, valid fourteen days', 'Outstanding finance settled for you', 'No obligation to buy from us'],
        ['bentley-continental-gt-speed', 4]],
    ['finance', 'Bespoke Finance',
        'We work with three private banks and one very patient accountant. Terms run from twelve to sixty months, with a structure that suits how you are actually paid, not how a form supposes you are.',
        [t('Fixed rate from %s%%', FINANCE_RATE), '20 to 60% down payment', 'Decision within two working days'],
        ['mercedes-maybach-s-680', 2]],
    ['insurance', 'Insurance & Registration',
        'Customs, inspection, plates, agreed-value cover: the paperwork is ours from the first signature to the last stamp. You will be asked for your licence, once.',
        ['Agreed-value policies', 'Registration completed in five days', 'Annual renewals handled quietly'],
        ['rolls-royce-spectre', 4]],
    ['delivery', 'Global Delivery',
        'Enclosed transport by road, sea or air, with one named person who answers the telephone throughout. We have delivered to thirty-four countries, a ski resort and, on one occasion, a yacht.',
        ['Enclosed, insured carriers', 'Export papers and customs clearance', 'Handover at your door'],
        ['range-rover-sv', 1]],
    ['aftercare', 'Aftercare & Storage',
        'A climate-controlled floor beneath the gallery holds forty cars at eighteen degrees. Batteries are kept, tyres are turned, and the car is washed and warm an hour before you ask for it.',
        ['Monitored storage at 18°C', 'Servicing with factory-trained technicians', 'Collection and return anywhere in Lebanon'],
        ['porsche-911-turbo-s', 2]],
];
?>

<header class="page-head">
    <div class="container page-head__inner">
        <h1 class="h1"><?= e(t('Services')) ?></h1>
        <p class="page-head__text"><?= e(t('Buying the car is an afternoon. Owning it well takes rather longer, and that is the part we enjoy.')) ?></p>
    </div>
</header>

<div class="container service-list">
    <?php foreach ($services as $i => [$subject, $title, $text, $facts, [$carId, $image]]):
        $car = find_car($carId); ?>
        <section class="service" id="<?= e($subject) ?>">
            <div class="service__media" data-reveal><?= $car ? car_image($car, $image, '(min-width: 1080px) 760px, 100vw') : '' ?></div>
            <div class="service__text" data-reveal>
                <h2 class="h3"><?= e(t($title)) ?></h2>
                <p><?= e(t($text)) ?></p>
                <ul class="lines">
                    <?php foreach ($facts as $fact): ?><li><?= e(t($fact)) ?></li><?php endforeach; ?>
                </ul>
                <?= arrow_link(url('contact.php?subject=' . $subject), 'Request this service') ?>
            </div>
        </section>
    <?php endforeach; ?>
</div>

<section class="section section--wine" id="valuation">
    <div class="container form-split">
        <div class="form-split__intro">
            <h2 class="h2"><?= e(t('What is your car worth?')) ?></h2>
            <p><?= e(t('Six details are enough for a first figure. A consultant will call you back the same working day.')) ?></p>
        </div>
        <div class="form-split__form">
            <?php if ($valued): ?>
                <div class="success" role="status">
                    <p class="h3"><?= e(t('Thank you. We have the details of your %s.', $valued)) ?></p>
                    <p><?= e(t('A consultant will call you with a first figure before the end of the working day.')) ?></p>
                </div>
            <?php else: ?>
                <form action="<?= e(url('services.php#valuation')) ?>" method="post" novalidate data-validate>
                    <?= form_guard() ?>
                    <div class="form-grid">
                        <?php foreach ([
                            ['name' => 'brand', 'label' => 'Brand', 'attrs' => ['maxlength' => 60]],
                            ['name' => 'model', 'label' => 'Model', 'attrs' => ['maxlength' => 80]],
                            ['name' => 'year', 'label' => 'Year', 'type' => 'number', 'attrs' => ['min' => 1920, 'max' => date('Y') + 1, 'inputmode' => 'numeric']],
                            ['name' => 'mileage', 'label' => 'Mileage (km)', 'type' => 'number', 'attrs' => ['min' => 0, 'max' => 2000000, 'inputmode' => 'numeric']],
                            ['name' => 'condition', 'label' => 'Condition', 'type' => 'select', 'options' => ['' => 'Select'] + array_combine(CAR_CONDITIONS, CAR_CONDITIONS)],
                            ['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'attrs' => ['autocomplete' => 'tel', 'maxlength' => 30]],
                        ] as $input): ?>
                            <?= field($input + ['required' => true, 'value' => $values[$input['name']] ?? '', 'error' => $errors[$input['name']] ?? '']) ?>
                        <?php endforeach; ?>
                    </div>
                    <p class="form-status is-error" data-form-status role="alert"><?= e($notice) ?></p>
                    <button type="submit" class="btn btn--primary"><?= e(t('Request a Valuation')) ?></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section" id="calculator">
    <div class="container">
        <div class="section-head">
            <h2 class="h2"><?= e(t('Finance calculator')) ?></h2>
            <p class="section-head__text"><?= e(t('Enter any price, adjust the terms, and see what a month looks like.')) ?></p>
        </div>
        <?= estimator() ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
