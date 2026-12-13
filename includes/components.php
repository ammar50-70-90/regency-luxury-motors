<?php
/**
 * Reusable interface parts: icons, images, form fields, car cards, estimator.
 */

declare(strict_types=1);

/* =====================================================================
   Icons and logo
   ===================================================================== */

/** Hand-drawn line icons, 24 x 24, inheriting the text colour. */
function icon(string $name, int $size = 20): string
{
    static $paths = [
        'arrow'       => '<path d="M2 12h20M16 6l6 6-6 6"/>',
        'arrow-left'  => '<path d="M22 12H2M8 6l-6 6 6 6"/>',
        'arrow-up'    => '<path d="M12 22V2M6 8l6-6 6 6"/>',
        'sun'         => '<circle cx="12" cy="12" r="4.2"/><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8"/>',
        'moon'        => '<path d="M20.5 14.2A8.8 8.8 0 1 1 9.8 3.5a7 7 0 0 0 10.7 10.7z"/>',
        'user'        => '<circle cx="12" cy="8" r="4.5"/><path d="M3.5 21c.6-4.4 4-6.5 8.5-6.5s7.9 2.1 8.5 6.5"/>',
        'pin'         => '<path d="M12 21.5S5 15.2 5 9.8a7 7 0 0 1 14 0c0 5.4-7 11.7-7 11.7z"/><circle cx="12" cy="9.8" r="2.6"/>',
        'check'       => '<path d="M4 12.5l5.5 5.5L20 7"/>',
        'close'       => '<path d="M4 4l16 16M20 4L4 20"/>',
        'heart'       => '<path d="M12 20.5S3 15 3 8.8A4.8 4.8 0 0 1 12 6.5a4.8 4.8 0 0 1 9 2.3c0 6.2-9 11.7-9 11.7z"/>',
        'compare'     => '<path d="M4 4h6v16H4zM14 4h6v16h-6zM4 10h6M14 10h6"/>',
        'share'       => '<path d="M12 15V3M7.5 7L12 3l4.5 4M5 12v9h14v-9"/>',
        'brochure'    => '<path d="M6 3h9l4 4v14H6zM15 3v4h4M9.5 12h6M9.5 16h6"/>',
        'grid'        => '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/>',
        'list'        => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'plus'        => '<path d="M12 4v16M4 12h16"/>',
        'minus'       => '<path d="M4 12h16"/>',
        'reset'       => '<path d="M4.5 12a7.5 7.5 0 1 0 2.4-5.5M4 3.5v4h4"/>',
        'expand'      => '<path d="M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5"/>',
        'cube'        => '<path d="M12 2.5l8.5 4.8v9.4L12 21.5l-8.5-4.8V7.3zM12 12l8.5-4.7M12 12v9.5M12 12L3.5 7.3"/>',
        'acquisition' => '<circle cx="8" cy="8" r="5"/><path d="M11.6 11.6L21 21M17 17l2.5-2.5M14.5 14.5L17 12"/>',
        'trade'       => '<path d="M3 8h17M16 4l4 4-4 4M21 16H4M8 12l-4 4 4 4"/>',
        'finance'     => '<path d="M3 21h18M5 21V10M10 21V10M14 21V10M19 21V10M3 10h18L12 3z"/>',
        'delivery'    => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 2.6 4.2 5.6 4.2 9S15 18.4 12 21c-3-2.6-4.2-5.6-4.2-9S9 5.6 12 3z"/>',
        'instagram'   => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4.2"/><path d="M17.2 6.8h.01"/>',
        'linkedin'    => '<path d="M4 9.5V20M4 5v.01M9.5 20V9.5M9.5 14c0-2.5 1.7-4.5 4.5-4.5s4.5 1.8 4.5 5V20"/>',
        'whatsapp'    => '<path d="M3.5 20.5l1.3-4.6A8.5 8.5 0 1 1 8.2 19.3z"/><path d="M9 8.2c-.8.8-.6 2.2.9 4 1.6 1.9 3.3 2.7 4.5 2.3.9-.3 1.3-1 1.2-1.7l-2-1-1 1c-1.1-.5-1.9-1.3-2.4-2.4l1-1-1-2c-.5-.1-.9.1-1.2.8z"/>',
    ];
    return '<svg class="icon icon--' . $name . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
        . ' stroke-width="1.2" stroke-linecap="square" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
}

/** Inline an SVG from /assets so it can use the page fonts. */
function logo(string $file, string $class = '', string $label = ''): string
{
    $svg  = (string) file_get_contents(ROOT_DIR . "/assets/$file.svg");
    $aria = $label === '' ? 'aria-hidden="true"' : 'role="img" aria-label="' . e($label) . '"';
    return str_replace('<svg ', '<svg class="' . e($class) . '" ' . $aria . ' ', $svg);
}

/** Text link with the thin arrow. */
function arrow_link(string $href, string $label, string $class = ''): string
{
    return '<a class="link-arrow ' . e($class) . '" href="' . e($href) . '"><span>' . e(t($label)) . '</span>' . icon('arrow', 18) . '</a>';
}

/* =====================================================================
   Car images
   ===================================================================== */

/** Button to the other language. It shows that language's own name. */
function language_switch(string $class = ''): string
{
    $other = is_arabic() ? 'en' : 'ar';
    $name  = LANGUAGES[$other]['name'];
    return '<a class="lang-switch ' . e($class) . '" href="' . e(lang_url($other)) . '" hreflang="' . $other . '" lang="' . $other . '"'
        . ' aria-label="' . e($other === 'ar' ? 'العربية: عرض الموقع بالعربية' : 'English: show the site in English') . '">'
        . '<span aria-hidden="true">' . e($other === 'ar' ? 'ع' : 'EN') . '</span><span class="lang-switch__name">' . e($name) . '</span></a>';
}

/** Light and dark mode button. js/theme.js does the work; without JavaScript it stays hidden. */
function theme_toggle(string $class = ''): string
{
    return '<button type="button" class="icon-btn theme-toggle ' . e($class) . '" data-theme-toggle'
        . ' data-to-dark="' . e(t('Switch to dark mode')) . '" data-to-light="' . e(t('Switch to light mode')) . '"'
        . ' aria-label="' . e(t('Switch between light and dark mode')) . '">'
        . icon('moon', 21) . icon('sun', 21) . '</button>';
}

/**
 * Car photograph, or the dark name plate when the file is missing.
 * $index is the position in the car's images list.
 */
function car_image(array $car, int $index = 0, string $sizes = '100vw', bool $eager = false, string $class = ''): string
{
    $image = $car['images'][$index] ?? null;
    $path  = $image ? 'assets/cars/' . $car['id'] . '/' . $image['file'] : '';
    if (!$image || !is_file(ROOT_DIR . '/' . $path)) {
        return car_plate($car, $class);
    }
    $small  = small_image($path);
    $srcset = is_file(ROOT_DIR . '/' . $small)
        ? ' srcset="' . e(asset($small)) . ' 800w, ' . e(asset($path)) . ' 1600w" sizes="' . e($sizes) . '"'
        : '';
    return '<img class="' . e($class) . '" src="' . e(asset($path)) . '"' . $srcset
        . ' width="1600" height="1000" alt="' . e(image_alt($car, $image)) . '" data-plate="' . e(car_name($car)) . '"'
        . ($eager ? ' fetchpriority="high"' : ' loading="lazy"') . ' decoding="async">';
}

/** Description of a photograph. In Arabic it is put together from the model and the view. */
function image_alt(array $car, array $image): string
{
    return is_arabic() ? car_name($car) . '، ' . t($image['view'] ?? 'View') : $image['alt'];
}

/** "1.jpg" => "1-800.jpg", the 800 pixel version used on cards. */
function small_image(string $path): string
{
    return (string) preg_replace('/(\.\w+)$/', '-800$1', $path);
}

/** Elegant stand-in for a missing photograph. */
function car_plate(array $car, string $class = ''): string
{
    $name = e(car_name($car));
    return '<span class="plate ' . e($class) . '" role="img" aria-label="' . $name . '"><span>' . $name . '</span></span>';
}

/** Gallery caption. Photographs of another example of the model are labelled as such. */
function image_caption(array $image): string
{
    return t($image['view'] ?? 'View') . (empty($image['reference']) ? '' : t(', another example of this model'));
}

/* =====================================================================
   Cars
   ===================================================================== */

function heart_button(array $car, string $class = ''): string
{
    return '<button type="button" class="heart ' . e($class) . '" data-favorite="' . e($car['id']) . '" aria-pressed="false"'
        . ' aria-label="' . e(t('Save %s to your Private Selection', car_name($car))) . '">' . icon('heart', 20) . '</button>';
}

/** Car card, used by the collection and by "You may also consider". */
function car_card(array $car, array $options = []): string
{
    $sizes = '(min-width: 1080px) 420px, (min-width: 680px) 50vw, 100vw';
    ob_start(); ?>
    <article class="card card--<?= e($car['status']) ?>"
             data-card
             data-brand="<?= e($car['brand']) ?>"
             data-category="<?= e($car['category']) ?>"
             data-status="<?= e($car['status']) ?>"
             data-price="<?= e($car['price_usd'] ?? '') ?>"
             data-power="<?= e($car['power_hp']) ?>"
             data-year="<?= e($car['year']) ?>"
             data-lot="<?= e($car['lot']) ?>"
             data-search="<?= e(mb_strtolower(car_name($car))) ?>"<?= empty($options['hidden']) ? '' : ' hidden' ?>>
        <div class="card__media">
            <?= car_image($car, 0, $sizes, !empty($options['eager']), 'card__image') ?>
            <?php if (isset($car['images'][1])): ?>
                <?= car_image($car, 1, $sizes, false, 'card__image card__image--alt') ?>
            <?php endif; ?>
            <?php if ($car['status'] !== 'available'): ?>
                <span class="badge badge--<?= e($car['status']) ?>"><?= e(t(STATUSES[$car['status']])) ?></span>
            <?php endif; ?>
        </div>
        <div class="card__body">
            <div class="card__head">
                <p class="label"><?= e(t('Lot %s', $car['lot'])) ?></p>
                <?= heart_button($car) ?>
            </div>
            <h3 class="card__title">
                <a class="card__link" href="<?= e(car_url($car)) ?>">
                    <span class="card__brand"><?= e($car['brand']) ?></span>
                    <span class="card__model"><bdi><?= e($car['model']) ?></bdi></span>
                </a>
            </h3>
            <p class="card__facts"><?= e($car['year']) ?> · <?= e(format_km($car['mileage_km'])) ?> · <?= e(format_power($car['power_hp'])) ?></p>
            <div class="card__foot">
                <p class="card__price"><?= e(car_price($car)) ?></p>
                <label class="check">
                    <input type="checkbox" data-compare="<?= e($car['id']) ?>" autocomplete="off">
                    <span class="check__box" aria-hidden="true"></span><?= e(t('Compare')) ?><span class="sr-only"> <?= e(car_name($car)) ?></span>
                </label>
            </div>
        </div>
    </article>
    <?php return (string) ob_get_clean();
}

/* =====================================================================
   Forms
   ===================================================================== */

/**
 * One labelled form field with its error line.
 * Options: name, label, type, required, value, error, options, placeholder, rows, attrs
 */
function field(array $o): string
{
    static $count = 0;
    $type     = $o['type'] ?? 'text';
    $id       = 'field-' . $o['name'] . '-' . ++$count;
    $error    = $o['error'] ?? '';
    $value    = (string) ($o['value'] ?? '');
    $required = !empty($o['required']);

    $attrs = ' id="' . e($id) . '" name="' . e($o['name']) . '" aria-describedby="' . e($id) . '-error"'
        . ($required ? ' required' : '')
        . ($error ? ' aria-invalid="true"' : '')
        . (isset($o['placeholder']) ? ' placeholder="' . e($o['placeholder']) . '"' : '');
    foreach ($o['attrs'] ?? [] as $name => $attribute) {
        $attrs .= ' ' . e($name) . '="' . e($attribute) . '"';
    }

    $html = '<div class="field' . ($error ? ' has-error' : '') . '">'
        . '<label for="' . e($id) . '">' . e(t($o['label'])) . ($required ? '' : ' <span class="field__optional">' . e(t('(optional)')) . '</span>') . '</label>';

    if ($type === 'select') {
        $html .= '<select' . $attrs . '>';
        foreach ($o['options'] as $key => $text) {
            $html .= '<option value="' . e($key) . '"' . ((string) $key === $value ? ' selected' : '') . '>' . e(t((string) $text)) . '</option>';
        }
        $html .= '</select>';
    } elseif ($type === 'textarea') {
        $html .= '<textarea' . $attrs . ' rows="' . (int) ($o['rows'] ?? 4) . '">' . e($value) . '</textarea>';
    } else {
        $html .= '<input type="' . e($type) . '" value="' . e($value) . '"' . $attrs . '>';
    }
    return $html . '<p class="field__error" id="' . e($id) . '-error" role="alert">' . e($error) . '</p></div>';
}

/** Name, phone and email, identical in every form. */
function person_fields(array $values = [], array $errors = []): string
{
    $html = '';
    foreach ([
        ['name', 'Full name', 'text', 'name'],
        ['phone', 'Phone', 'tel', 'tel'],
        ['email', 'Email', 'email', 'email'],
    ] as [$name, $label, $type, $autocomplete]) {
        $html .= field([
            'name'     => $name,
            'label'    => $label,
            'type'     => $type,
            'required' => true,
            'value'    => $values[$name] ?? '',
            'error'    => $errors[$name] ?? '',
            'attrs'    => ['autocomplete' => $autocomplete, 'maxlength' => $name === 'phone' ? 30 : ($name === 'name' ? 80 : 120)],
        ]);
    }
    return $html;
}

/**
 * Large radio buttons with a title and a line of explanation.
 * $options: key => [title, explanation]
 */
function option_cards(string $name, string $legend, array $options, string $value, string $error = ''): string
{
    $html = '<fieldset class="options"><legend>' . e(t($legend)) . '</legend>';
    foreach ($options as $key => [$title, $text]) {
        $html .= '<label class="option"><input type="radio" name="' . e($name) . '" value="' . e($key) . '"' . ($key === $value ? ' checked' : '') . '>'
            . '<span class="option__card"><span class="option__title">' . e(t($title)) . '</span><span class="option__text">' . e(t($text)) . '</span></span></label>';
    }
    return $html . ($error === '' ? '' : '<p class="field__error">' . e($error) . '</p>') . '</fieldset>';
}

/** The choose-a-password field of every sign-up form. */
function new_password_field(string $label, string $error = '', bool $required = true): string
{
    return field(['name' => 'new_password', 'label' => $label, 'type' => 'password', 'required' => $required, 'error' => $error,
        'attrs' => ['autocomplete' => 'new-password', 'minlength' => 8, 'maxlength' => 72]]);
}

/** Options for a car <select>: id => "Lot 08 · Lamborghini Revuelto". */
function car_options(string $empty, bool $availableOnly = false): array
{
    $options = ['' => $empty];
    foreach (all_cars() as $car) {
        if (!$availableOnly || $car['status'] === 'available') {
            $options[$car['id']] = t('Lot %s', $car['lot']) . ' · ' . car_name($car);
        }
    }
    return $options;
}

/** Monthly payment estimator. Fixed price on a car page, free price input on Services. */
function estimator(?array $car = null): string
{
    $price = $car['price_usd'] ?? 300000;
    ob_start(); ?>
    <div class="estimator" data-estimator data-rate="<?= e(FINANCE_RATE) ?>" data-price="<?= e($price) ?>">
        <div class="estimator__controls">
            <?php if (!$car): ?>
                <div class="field">
                    <label for="estimator-price"><?= e(t('Price of the car (USD)')) ?></label>
                    <input type="number" id="estimator-price" data-estimator-price min="10000" max="20000000" step="1000" value="<?= e($price) ?>" inputmode="numeric" aria-describedby="estimator-price-error">
                    <p class="field__error" id="estimator-price-error" role="alert"></p>
                </div>
            <?php endif; ?>
            <div class="slider">
                <label for="estimator-down"><?= e(t('Down payment')) ?></label>
                <output data-estimator-down-text for="estimator-down">30%</output>
                <input type="range" id="estimator-down" data-estimator-down min="20" max="60" step="5" value="30" autocomplete="off">
                <p class="slider__scale" aria-hidden="true"><span>20%</span><span>60%</span></p>
            </div>
            <div class="slider">
                <label for="estimator-term"><?= e(t('Term')) ?></label>
                <output data-estimator-term-text for="estimator-term"><?= e(t('%s months', 48)) ?></output>
                <input type="range" id="estimator-term" data-estimator-term min="12" max="60" step="12" value="48" autocomplete="off">
                <p class="slider__scale" aria-hidden="true"><?php foreach (FINANCE_TERMS as $term): ?><span><?= $term ?></span><?php endforeach; ?></p>
            </div>
        </div>
        <div class="estimator__result">
            <p class="label"><?= e(t('Estimated monthly payment')) ?></p>
            <p class="estimator__monthly" data-estimator-monthly aria-live="polite">&nbsp;</p>
            <dl class="estimator__facts">
                <div><dt><?= e(t('Down payment')) ?></dt><dd data-estimator-deposit></dd></div>
                <div><dt><?= e(t('Amount financed')) ?></dt><dd data-estimator-loan></dd></div>
                <div><dt><?= e(t('Fixed rate')) ?></dt><dd><?= e(FINANCE_RATE) ?>%</dd></div>
            </dl>
            <button type="button" class="btn btn--primary" data-open="enquiry" data-subject="finance" data-from-estimator<?= $car ? ' data-car="' . e($car['id']) . '"' : '' ?>><?= e(t('Apply for Finance')) ?></button>
            <p class="note"><?= e(t('Indicative only. Final terms subject to approval.')) ?></p>
        </div>
    </div>
    <?php return (string) ob_get_clean();
}
