<?php
/**
 * POST /api/enquire.php: save an enquiry from the Enquiry Modal in inquiries.json.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

api_guard();

[$person, $errors] = validate_person();
$subject = post_choice('subject', array_keys(SUBJECTS));
$carId   = post_text('car');
$car     = find_car($carId);
$message = post_text('message', 2000, true);

if ($subject === '') {
    $errors['subject'] = t('Please choose a subject.');
}
if ($carId !== '' && !$car) {
    $errors['car'] = t('Please choose a car from the list.');
}
if (mb_strlen($message) < 5) {
    $errors['message'] = t('Please write a short message.');
}

if ($errors) {
    json_response(['ok' => false, 'message' => t(MESSAGE_CHECK_FORM), 'errors' => $errors]);
}

$saved = is_spam() || save_inquiry([
    'type'    => 'enquiry',
    'subject' => $subject,
    'car'     => $car['id'] ?? '',
] + $person + ['message' => $message]);

if (!$saved) {
    json_response(['ok' => false, 'message' => message_save_failed()], 500);
}

json_response([
    'ok'    => true,
    'title' => t('Thank you, %s.', $person['name']),
    'text'  => 'A consultant will contact you within 24 hours.',
]);
