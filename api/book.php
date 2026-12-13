<?php
/**
 * POST /api/book.php: save a viewing or test drive in bookings.json.
 * Rejects past hours, Sundays and a slot already taken for the same car.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

api_guard();

[$person, $errors] = validate_person();
$type  = post_choice('type', array_keys(BOOKING_TYPES));
$car   = find_car(post_text('car'));
$time  = post_choice('time', BOOKING_SLOTS);
$notes = post_text('notes', 600, true);

$day  = post_text('date', 10);
$date = DateTimeImmutable::createFromFormat('!Y-m-d', $day) ?: null;
if ($date && $date->format('Y-m-d') !== $day) {
    $date = null;                           // rejects dates such as 2026-02-31
}

if ($type === '') {
    $errors['type'] = t('Please choose the type of appointment.');
}
if (!$car) {
    $errors['car'] = t('Please choose a car.');
} elseif ($car['status'] !== 'available') {
    $errors['car'] = t('This car is no longer available for appointments.');
}
if (!$date) {
    $errors['date'] = t('Please choose a date.');
} elseif ($date < new DateTimeImmutable('today')) {
    $errors['date'] = t('Please choose a date in the future.');
} elseif ($date > new DateTimeImmutable('today +6 months')) {
    $errors['date'] = t('We take appointments up to six months ahead.');
} elseif ($date->format('N') === '7') {
    $errors['date'] = t('We are closed on Sundays. Please call us to arrange a Sunday visit.');
}
if ($time === '') {
    $errors['time'] = t('Please choose an hour.');
} elseif ($date && !isset($errors['date']) && new DateTimeImmutable("$day $time") <= new DateTimeImmutable()) {
    $errors['time'] = t('This hour has already passed. Please choose a later one.');
}

if ($errors) {
    json_response(['ok' => false, 'message' => t(MESSAGE_CHECK_FORM), 'errors' => $errors]);
}

if (is_spam()) {                            // look successful, store nothing
    json_response(['ok' => true, 'reference' => 'RLM-' . random_int(10000, 99999), 'title' => t('Thank you.'), 'text' => '']);
}

$reference = null;
$saved = update_json('bookings', function (array $rows) use ($person, $type, $car, $day, $time, $notes, &$reference): ?array {
    foreach ($rows as $row) {
        if ($row['car'] === $car['id'] && $row['date'] === $day && $row['time'] === $time && $row['status'] !== 'cancelled') {
            return null;
        }
    }
    $taken = array_column($rows, 'reference');
    do {
        $reference = 'RLM-' . random_int(10000, 99999);
    } while (in_array($reference, $taken, true));

    $rows[] = [
        'id'        => bin2hex(random_bytes(8)),
        'reference' => $reference,
        'created'   => date('c'),
        'status'    => 'new',
        'type'      => $type,
        'car'       => $car['id'],
        'date'      => $day,
        'time'      => $time,
    ] + $person + ['notes' => $notes];
    return $rows;
});

if (!$saved) {
    json_response(['ok' => false, 'message' => message_save_failed()], 500);
}
if ($reference === null) {
    $message = t('This hour is already booked for the %s. Please choose another.', car_name($car));
    json_response(['ok' => false, 'message' => $message, 'errors' => ['time' => $message]]);
}

json_response([
    'ok'        => true,
    'reference' => $reference,
    'title'     => t('Thank you, %s.', $person['name']),
    'text'      => t(
        $type === 'viewing'
            ? 'We have you down for a private viewing of the %s on %s at %s. A consultant will call to confirm.'
            : 'We have you down for a test drive of the %s on %s at %s. A consultant will call to confirm.',
        car_name($car),
        format_day($date),
        $time
    ),
]);
