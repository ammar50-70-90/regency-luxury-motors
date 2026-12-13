<?php
/**
 * Helpers: session, JSON storage, sanitizing, validation, formatting.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/language.php';

/* =====================================================================
   Session and CSRF
   ===================================================================== */

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('regency');
    session_set_cookie_params([
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

function csrf_token(): string
{
    start_session();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_valid(): bool
{
    start_session();
    $sent = $_POST['csrf'] ?? '';
    return is_string($sent) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent);
}

/** Hidden inputs every form carries: CSRF token and honeypot. */
function form_guard(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'
        . '<div class="trap" aria-hidden="true"><label>' . e(t('Leave this field empty'))
        . '<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
}

/** True when the hidden honeypot field was filled in, which only bots do. */
function is_spam(): bool
{
    $value = $_POST['website'] ?? '';
    return !is_string($value) || trim($value) !== '';
}

/** Store a one-time value for the next page load, or read and clear it. */
function flash(string $key, mixed $value = null): mixed
{
    start_session();
    if (func_num_args() === 2) {
        $_SESSION['flash'][$key] = $value;
        return null;
    }
    $stored = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $stored;
}

/* =====================================================================
   Output and URLs
   ===================================================================== */

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_PATH . ltrim($path, '/');
}

/** Asset URL with a version stamp, so browsers never keep an outdated file. */
function asset(string $path): string
{
    $file = ROOT_DIR . '/' . $path;
    return url($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

function car_url(array $car): string
{
    return url('car.php?id=' . rawurlencode($car['id']));
}

function redirect(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* =====================================================================
   JSON storage (with file locking)
   ===================================================================== */

function load_json(string $name): array
{
    $file = DATA_DIR . "/$name.json";
    if (!is_file($file) || !($handle = fopen($file, 'rb'))) {
        return [];
    }
    flock($handle, LOCK_SH);
    $raw = stream_get_contents($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
    $data = json_decode((string) $raw, true);
    return is_array($data) ? $data : [];
}

/**
 * Read, change and write a JSON file under one exclusive lock.
 * The callback receives the current rows and returns the new rows,
 * or null to leave the file untouched.
 */
function update_json(string $name, callable $change): bool
{
    $handle = fopen(DATA_DIR . "/$name.json", 'c+b');
    if (!$handle || !flock($handle, LOCK_EX)) {
        return false;
    }

    $raw  = (string) stream_get_contents($handle);
    $rows = trim($raw) === '' ? [] : json_decode($raw, true);
    $done = is_array($rows);                // a damaged file is never overwritten

    if ($done) {
        $rows = $change($rows);
        if ($rows !== null) {
            $json = json_encode(array_values($rows), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $done = $json !== false && ftruncate($handle, 0) && rewind($handle) && fwrite($handle, $json . "\n") !== false;
            fflush($handle);
        }
    }

    flock($handle, LOCK_UN);
    fclose($handle);
    return $done;
}

/* =====================================================================
   Cars
   ===================================================================== */

function all_cars(): array
{
    static $cars = null;
    return $cars ??= load_json('cars');
}

function find_car(mixed $id): ?array
{
    if (!is_string($id) || $id === '') {
        return null;
    }
    foreach (all_cars() as $car) {
        if ($car['id'] === $id) {
            return $car;
        }
    }
    return null;
}

/** Cars for a comma-separated id list, in the given order, unknown ids ignored. */
function cars_by_ids(mixed $list, int $limit = 50): array
{
    if (!is_string($list)) {
        return [];
    }
    $cars = array_filter(array_map('find_car', array_unique(explode(',', $list))));
    return array_slice(array_values($cars), 0, $limit);
}

function car_name(array $car): string
{
    return $car['brand'] . ' ' . $car['model'];
}

function car_price(array $car): string
{
    if ($car['status'] === 'sold') {
        return t('Sold');
    }
    return $car['price_usd'] === null ? t('Price on request') : format_price($car['price_usd']);
}

/** Same category first, then the closest in power, never a sold car. */
function similar_cars(array $car, int $count = 3): array
{
    $others = array_filter(all_cars(), fn ($c) => $c['id'] !== $car['id'] && $c['status'] !== 'sold');
    $rank   = fn ($c) => [$c['category'] !== $car['category'], abs($c['power_hp'] - $car['power_hp'])];
    usort($others, fn ($a, $b) => $rank($a) <=> $rank($b));
    return array_slice($others, 0, $count);
}

/* =====================================================================
   Formatting
   ===================================================================== */

function format_price(int|float $amount): string
{
    return '$' . number_format((float) $amount);
}

function format_km(int|float $km): string
{
    return t('%s km', number_format((float) $km));
}

function format_power(int|float $hp): string
{
    return t('%s hp', number_format((float) $hp));
}

/** "Saturday, 14 February", or the same in Arabic with the month names used in Lebanon. */
function format_day(DateTimeInterface $day): string
{
    if (!is_arabic()) {
        return $day->format('l, j F');
    }
    $days   = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    $months = ['كانون الثاني', 'شباط', 'آذار', 'نيسان', 'أيار', 'حزيران', 'تموز', 'آب', 'أيلول', 'تشرين الأول', 'تشرين الثاني', 'كانون الأول'];
    return $days[(int) $day->format('w')] . ' ' . $day->format('j') . ' ' . $months[(int) $day->format('n') - 1];
}

/* =====================================================================
   Sanitizing and validation
   ===================================================================== */

/** One clean value from POST: trimmed, no control characters, limited length. */
function post_text(string $key, int $max = 120, bool $multiline = false): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        return '';
    }
    $value = $multiline
        ? preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/u', '', str_replace("\r\n", "\n", $value))
        : preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value);
    return mb_substr(trim((string) $value), 0, $max);
}

/** POST value limited to a list of allowed values. */
function post_choice(string $key, array $allowed, string $default = ''): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) && in_array($value, array_map('strval', $allowed), true) ? $value : $default;
}

function valid_phone(string $phone): bool
{
    $digits = strlen((string) preg_replace('/\D/', '', $phone));
    return preg_match('/^\+?[\d\s().\-]+$/', $phone) === 1 && $digits >= 6 && $digits <= 15;
}

/** Validate the shared name, phone and email fields. Returns [values, errors]. */
function validate_person(): array
{
    $person = [
        'name'  => post_text('name', 80),
        'phone' => post_text('phone', 30),
        'email' => post_text('email', 120),
    ];
    $errors = [];
    if (mb_strlen($person['name']) < 2) {
        $errors['name'] = t('Please enter your name.');
    }
    if (!valid_phone($person['phone'])) {
        $errors['phone'] = t('Please enter a valid phone number.');
    }
    if (!filter_var($person['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = t('Please enter a valid email address.');
    }
    return [$person, $errors];
}

/** Save an inquiry of any type (enquiry, contact, trade-in). */
function save_inquiry(array $fields): bool
{
    return update_json('inquiries', function (array $rows) use ($fields): array {
        $rows[] = ['id' => bin2hex(random_bytes(8)), 'date' => date('c'), 'status' => 'new'] + $fields;
        return $rows;
    });
}

/**
 * Shared opening checks for the JSON endpoints in /api.
 * A form with mistakes is a normal answer (200 with "ok": false), so the
 * browser console stays clean; only misuse and failures get an error status.
 */
function api_guard(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        json_response(['ok' => false, 'message' => t('This address accepts form submissions only.')], 405);
    }
    if (!csrf_valid()) {
        json_response(['ok' => false, 'message' => t('Your session has expired. Please refresh the page and try again.')], 403);
    }
}

function message_save_failed(): string
{
    return t('We could not save your request. Please try again, or call us on %s.', SITE_PHONE);
}

const MESSAGE_CHECK_FORM = 'Please check the highlighted fields.';
