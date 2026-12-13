<?php
/**
 * Add a car, or edit one: /admin/car-edit.php?id=slug
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

admin_guard();

/* =====================================================================
   Helpers for this page
   ===================================================================== */

/** Texts with an Arabic version: key => [label, longest]. Long ones are textareas. */
const ARABIC_FIELDS = [
    'engine'         => ['Engine', 120],
    'transmission'   => ['Transmission', 80],
    'drivetrain'     => ['Drivetrain', 80],
    'exterior_color' => ['Exterior colour', 80],
    'interior'       => ['Interior', 120],
    'story'          => ['Story', 1200],
    'highlights'     => ['Four highlights, one on each line', 800],
];

/** Number from POST within a range, or null when it is missing or wrong. */
function post_number(string $key, float $min, float $max, bool $whole = true): int|float|null
{
    $value  = str_replace([',', ' ', '$'], '', post_text($key, 20));
    $number = filter_var($value, $whole ? FILTER_VALIDATE_INT : FILTER_VALIDATE_FLOAT);
    return $number !== false && $number >= $min && $number <= $max ? $number : null;
}

/** "Citroën SM Présidentielle" becomes "citroen-sm-presidentielle". */
function slug(string $text): string
{
    $accents = [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a', 'å' => 'a', 'ç' => 'c',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'ñ' => 'n', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'š' => 's', 'ú' => 'u', 'û' => 'u',
        'ü' => 'u', 'ž' => 'z',
    ];
    $text = strtr(mb_strtolower($text), $accents);
    return trim((string) preg_replace('/[^a-z0-9]+/', '-', $text), '-') ?: 'car';
}

/** Check the uploaded photographs. Returns [[[temporary path, extension], ...], error text]. */
function read_uploads(): array
{
    $files   = $_FILES['photographs'] ?? null;
    $uploads = [];
    if (!is_array($files) || !is_array($files['error'])) {
        return [[], ''];
    }
    foreach ($files['error'] as $i => $code) {
        if ($code === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $name = mb_substr((string) $files['name'][$i], 0, 60);
        if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE || $files['size'][$i] > UPLOAD_MAX_BYTES) {
            return [[], "$name is larger than 5 MB."];
        }
        if ($code !== UPLOAD_ERR_OK || !is_uploaded_file($files['tmp_name'][$i])) {
            return [[], "$name could not be uploaded. Please try again."];
        }
        /* The type is read from the file itself, never from its name. */
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($files['tmp_name'][$i]);
        if (!isset(UPLOAD_TYPES[$mime]) || !getimagesize($files['tmp_name'][$i])) {
            return [[], "$name is not a JPG, PNG or WebP image."];
        }
        $uploads[] = [$files['tmp_name'][$i], UPLOAD_TYPES[$mime]];
    }
    return [$uploads, ''];
}

/** Write the 800 px version used on cards. Skipped quietly when PHP has no GD extension. */
function write_small_version(string $path): void
{
    $size = getimagesize($path);
    if (!extension_loaded('gd') || !$size || $size[0] <= 800 || $size[0] * $size[1] > 24_000_000) {
        return;
    }
    $source = imagecreatefromstring((string) file_get_contents($path));
    $small  = $source ? imagescale($source, 800) : false;
    if (!$small) {
        return;
    }
    $target = small_image($path);
    match ($size['mime']) {
        'image/png'  => imagepng($small, $target, 8),
        'image/webp' => imagewebp($small, $target, 80),
        default      => imagejpeg($small, $target, 82),
    };
}

/* =====================================================================
   The car being edited, or an empty one
   ===================================================================== */
$id  = $_GET['id'] ?? null;
$car = $id === null ? null : find_car($id);
if ($id !== null && !$car) {
    admin_done('admin/index.php?tab=cars', 'This car is not in the collection.', true);
}
$is_new = $car === null;
$here   = 'admin/car-edit.php' . ($is_new ? '' : '?id=' . rawurlencode($car['id']));
$title  = $is_new ? 'Add a car' : car_name($car);

if ($is_new) {
    $lots = array_map(fn ($row) => (int) $row['lot'], all_cars());
    $car  = [
        'id'                 => '',
        'lot'                => sprintf('%02d', max([0, ...$lots]) + 1),
        'brand'              => '',
        'model'              => '',
        'year'               => (int) date('Y'),
        'category'           => CATEGORIES[0],
        'status'             => 'available',
        'price_usd'          => null,
        'mileage_km'         => '',
        'exterior_color'     => '',
        'interior'           => '',
        'engine'             => '',
        'power_hp'           => '',
        'acceleration_0_100' => '',
        'top_speed_kmh'      => '',
        'transmission'       => '',
        'drivetrain'         => '',
        'featured'           => false,
        'story'              => '',
        'highlights'         => [],
        'images'             => [],
    ];
}
$car['ar'] = ($car['ar'] ?? []) + array_fill_keys(array_keys(ARABIC_FIELDS), '');
$errors    = [];

/* =====================================================================
   Save
   ===================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* PHP empties the whole request when it is larger than post_max_size. */
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        admin_done($here, 'These photographs are too large to send together. Please add fewer at a time.', true);
    }
    if (!csrf_valid()) {
        admin_done($here, 'Your session has expired. Please try again.', true);
    }

    /* ---------- Text ---------- */
    $texts = [
        'brand'          => [60, 'Please enter the brand.'],
        'model'          => [80, 'Please enter the model.'],
        'exterior_color' => [80, 'Please enter the exterior colour.'],
        'interior'       => [120, 'Please describe the interior.'],
        'engine'         => [120, 'Please describe the engine.'],
        'transmission'   => [80, 'Please enter the transmission.'],
        'drivetrain'     => [80, 'Please enter the drivetrain.'],
    ];
    foreach ($texts as $key => [$max, $message]) {
        $car[$key] = post_text($key, $max);
        if ($car[$key] === '') {
            $errors[$key] = $message;
        }
    }
    $car['story'] = post_text('story', 1200, true);
    if ($car['story'] === '') {
        $errors['story'] = 'Please write a short story for this car.';
    }
    $lines             = array_filter(array_map('trim', explode("\n", post_text('highlights', 800, true))));
    $car['highlights'] = array_slice(array_values($lines), 0, 4);
    if (count($car['highlights']) < 4) {
        $errors['highlights'] = 'Please write four highlights, one on each line.';
    }

    /* ---------- Arabic: optional, the page shows English where a text is missing ---------- */
    foreach (ARABIC_FIELDS as $key => [, $max]) {
        $car['ar'][$key] = post_text("ar_$key", $max, $max > 120);
    }
    $lines                   = array_filter(array_map('trim', explode("\n", $car['ar']['highlights'])));
    $car['ar']['highlights'] = array_slice(array_values($lines), 0, 4);

    /* ---------- Numbers ---------- */
    $numbers = [
        'year'               => [1900, (int) date('Y') + 2, true, 'Please enter a valid year.'],
        'mileage_km'         => [0, 2_000_000, true, 'Please enter the mileage in km.'],
        'power_hp'           => [1, 5000, true, 'Please enter the power in hp.'],
        'acceleration_0_100' => [0.5, 60, false, 'Please enter the seconds, for example 3.2.'],
        'top_speed_kmh'      => [1, 600, true, 'Please enter the top speed in km/h.'],
    ];
    foreach ($numbers as $key => [$min, $max, $whole, $message]) {
        $number    = post_number($key, $min, $max, $whole);
        $car[$key] = $number ?? post_text($key, 20);
        if ($number === null) {
            $errors[$key] = $message;
        }
    }
    $price            = post_text('price_usd', 20);
    $car['price_usd'] = $price === '' ? null : post_number('price_usd', 1, 100_000_000);
    if ($price !== '' && $car['price_usd'] === null) {
        $car['price_usd']    = $price;
        $errors['price_usd'] = 'Please enter a whole number, or leave this empty.';
    }

    /* ---------- Choices ---------- */
    $car['category'] = post_choice('category', CATEGORIES, $car['category']);
    $car['status']   = post_choice('status', array_keys(STATUSES), $car['status']);
    $car['featured'] = isset($_POST['featured']);

    $car['lot'] = post_text('lot', 4);
    if (!preg_match('/^\d{1,4}$/', $car['lot'])) {
        $errors['lot'] = 'Please enter a lot number.';
    } else {
        $car['lot'] = sprintf('%02d', $car['lot']);
        foreach (all_cars() as $other) {
            if ($other['lot'] === $car['lot'] && $other['id'] !== $car['id']) {
                $errors['lot'] = 'This lot number belongs to the ' . car_name($other) . '.';
            }
        }
    }

    /* ---------- Photographs already there: describe, remove, choose the main one ---------- */
    $current = $car['images'];
    $remove  = array_filter((array) ($_POST['remove'] ?? []), 'is_string');
    $views   = (array) ($_POST['view'] ?? []);
    $main    = post_text('main');
    $kept    = [];
    foreach ($current as $i => $image) {
        $view = is_string($views[$i] ?? null) ? mb_substr(trim($views[$i]), 0, 60) : '';
        if ($view !== '' && $view !== $image['view']) {
            $image['view'] = $view;
            $image['alt']  = car_name($car) . ', ' . mb_strtolower($view);
        }
        if (!in_array($image['file'], $remove, true)) {
            $kept[] = $image;
        }
    }
    usort($kept, fn ($a, $b) => ($b['file'] === $main) <=> ($a['file'] === $main));

    [$uploads, $upload_error] = read_uploads();
    if ($upload_error !== '') {
        $errors['photographs'] = $upload_error;
    }

    if (!$errors) {
        /* A new car gets an id that is free both in the list and on disk. */
        if ($is_new) {
            $base = $slug = slug(car_name($car));
            for ($n = 2; find_car($slug) || is_dir(CARS_DIR . "/$slug"); $n++) {
                $slug = "$base-$n";
            }
            $car['id'] = $slug;
        }

        /* New photographs get a number for a name, never the name they were sent with. */
        $folder = CARS_DIR . '/' . $car['id'];
        if ($uploads && !is_dir($folder)) {
            mkdir($folder, 0755, true);
        }
        $number = max([0, ...array_map(fn ($image) => (int) $image['file'], $current)]);
        foreach ($uploads as [$temporary, $extension]) {
            $file = ++$number . '.' . $extension;
            if (!move_uploaded_file($temporary, "$folder/$file")) {
                $errors['photographs'] = 'The folder assets/cars could not be written. Please check its permissions.';
                break;
            }
            write_small_version("$folder/$file");
            $kept[] = [
                'file'      => $file,
                'view'      => "View $number",
                'alt'       => car_name($car) . ", photograph $number",
                'reference' => false,
            ];
        }
    }

    if (!$errors) {
        $car['images'] = $kept;
        $saved = update_json('cars', function (array $rows) use ($car, $is_new): array {
            if ($is_new) {
                $rows[] = $car;
                return $rows;
            }
            return array_map(fn ($row) => $row['id'] === $car['id'] ? $car : $row, $rows);
        });

        if ($saved) {
            /* Removed photographs leave the disk only once the list is safely stored. */
            foreach ($current as $image) {
                if (!in_array($image['file'], $remove, true)) {
                    continue;
                }
                foreach ([$image['file'], small_image($image['file'])] as $file) {
                    if (is_file("$folder/$file")) {
                        unlink("$folder/$file");
                    }
                }
            }
            admin_done('admin/index.php?tab=cars', car_name($car) . ' is saved.');
        }
        $errors['form'] = 'The file data/cars.json could not be written. Please check its permissions.';
    }
}

/* =====================================================================
   Form
   ===================================================================== */
$input = function (string $name, string $label, array $options = []) use ($car, $errors): string {
    $defaults = ['name' => $name, 'label' => $label, 'value' => $car[$name], 'required' => true, 'error' => $errors[$name] ?? ''];
    return field($options + $defaults);
};
$numeric = ['attrs' => ['inputmode' => 'numeric']];
$resend  = $errors && array_filter((array) ($_FILES['photographs']['name'] ?? []));

admin_header($title);
?>
<form class="admin-form" method="post" enctype="multipart/form-data" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <h1 class="h2"><?= e($title) ?></h1>

    <?php if ($errors): ?>
        <p class="admin-notice admin-notice--error" role="alert">
            <?= e($errors['form'] ?? MESSAGE_CHECK_FORM) ?>
            <?= $resend ? 'New photographs have to be chosen again.' : '' ?>
        </p>
    <?php endif; ?>

    <h2>The car</h2>
    <div class="form-grid">
        <?= $input('brand', 'Brand') ?>
        <?= $input('model', 'Model') ?>
        <?= $input('lot', 'Lot number', $numeric) ?>
        <?= $input('year', 'Year', $numeric) ?>
        <?= $input('category', 'Category', ['type' => 'select', 'options' => array_combine(CATEGORIES, CATEGORIES)]) ?>
        <?= $input('status', 'Status', ['type' => 'select', 'options' => STATUSES]) ?>
        <?= $input('price_usd', 'Price in USD, empty for price on request', $numeric + ['required' => false]) ?>
        <?= $input('mileage_km', 'Mileage in km', $numeric) ?>
        <label class="check form-grid__full"><input type="checkbox" name="featured" value="1"<?= $car['featured'] ? ' checked' : '' ?>><span class="check__box"></span><span>Feature on Home</span></label>
    </div>

    <h2>Specifications</h2>
    <div class="form-grid">
        <?= $input('engine', 'Engine') ?>
        <?= $input('power_hp', 'Power in hp', $numeric) ?>
        <?= $input('acceleration_0_100', '0 to 100 km/h in seconds', ['attrs' => ['inputmode' => 'decimal']]) ?>
        <?= $input('top_speed_kmh', 'Top speed in km/h', $numeric) ?>
        <?= $input('transmission', 'Transmission') ?>
        <?= $input('drivetrain', 'Drivetrain') ?>
        <?= $input('exterior_color', 'Exterior colour') ?>
        <?= $input('interior', 'Interior') ?>
    </div>

    <h2>The story</h2>
    <?= $input('story', 'Story', ['type' => 'textarea', 'rows' => 6, 'attrs' => ['maxlength' => 1200]]) ?>
    <?= $input('highlights', 'Four highlights, one on each line', ['type' => 'textarea', 'rows' => 4, 'value' => implode("\n", $car['highlights'])]) ?>

    <h2>Arabic</h2>
    <p class="note">Optional. Where a text is empty, the Arabic site shows the English one. Please change both together.</p>
    <div class="form-grid">
        <?php foreach (ARABIC_FIELDS as $key => [$label, $max]): ?>
            <?= field([
                'name'  => "ar_$key",
                'label' => $label,
                'value' => is_array($car['ar'][$key]) ? implode("\n", $car['ar'][$key]) : $car['ar'][$key],
                'type'  => $max > 120 ? 'textarea' : 'text',
                'attrs' => ['maxlength' => $max, 'lang' => 'ar', 'dir' => 'rtl'],
            ]) ?>
        <?php endforeach; ?>
    </div>

    <h2>Photographs</h2>
    <?php if ($car['images']): ?>
        <div class="admin-images">
            <?php foreach ($car['images'] as $i => $image): ?>
                <div>
                    <?= car_image($car, $i, '200px') ?>
                    <?= field(['name' => "view[$i]", 'label' => 'Caption', 'value' => $image['view'], 'required' => true, 'attrs' => ['maxlength' => 60]]) ?>
                    <label class="check"><input type="radio" name="main" value="<?= e($image['file']) ?>"<?= $i === 0 ? ' checked' : '' ?>><span class="check__box"></span><span>Main photograph</span></label>
                    <label class="check"><input type="checkbox" name="remove[]" value="<?= e($image['file']) ?>"><span class="check__box"></span><span>Remove on saving</span></label>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?= field([
        'name'  => 'photographs[]',
        'label' => 'Add photographs: JPG, PNG or WebP, up to 5 MB each, ideally 1600 × 1000',
        'type'  => 'file',
        'error' => $errors['photographs'] ?? '',
        'attrs' => ['multiple' => 'multiple', 'accept' => implode(',', array_keys(UPLOAD_TYPES))],
    ]) ?>

    <div class="admin-form__foot">
        <button type="submit" class="btn btn--primary">Save Car</button>
        <a class="text-btn" href="<?= e(url('admin/index.php?tab=cars')) ?>">Back without saving</a>
    </div>
</form>
<?php
admin_footer();
