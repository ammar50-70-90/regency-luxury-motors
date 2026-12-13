<?php
/**
 * POST /api/newsletter.php: save a "Private Updates" address in newsletter.json.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

api_guard();

$email = mb_strtolower(post_text('email', 120));

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['ok' => false, 'errors' => ['email' => t('Please enter a valid email address.')]]);
}

$duplicate = false;
$saved = is_spam() || update_json('newsletter', function (array $rows) use ($email, &$duplicate): ?array {
    if (in_array($email, array_column($rows, 'email'), true)) {
        $duplicate = true;
        return null;
    }
    $rows[] = ['email' => $email, 'date' => date('c')];
    return $rows;
});

if (!$saved) {
    json_response(['ok' => false, 'message' => t('We could not save your address. Please try again.')], 500);
}
if ($duplicate) {
    json_response(['ok' => false, 'errors' => ['email' => t('This address is already on the list.')]]);
}

json_response(['ok' => true, 'message' => t('Thank you. You will hear from us when there is something to say.')]);
