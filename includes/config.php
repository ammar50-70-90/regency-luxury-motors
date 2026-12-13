<?php
/**
 * Site configuration.
 * Change business details here: every page reads them from these constants.
 */

declare(strict_types=1);

date_default_timezone_set('Asia/Beirut');

/* ---------- Business details ----------
 * Texts here are English; their Arabic is in includes/lang/ar.php. */
const SITE_NAME     = 'Regency Luxury Motors';
const SITE_TAGLINE  = 'Exceptional automobiles. Privately presented.';
const SITE_ADDRESS  = 'Regency House, Foch Street, Downtown Beirut, Lebanon';
const SITE_PHONE    = '+961 1 000 000';
const SITE_WHATSAPP = '9611000000';
const SITE_EMAIL    = 'concierge@regencymotors.com';
const SITE_HOURS    = 'Mon to Sat, 10:00 to 19:00';
const SITE_SUNDAY   = 'Sunday by private appointment only';

const URL_MAPS       = 'https://www.google.com/maps/search/?api=1&query=Foch+Street+Downtown+Beirut+Lebanon';
const URL_DIRECTIONS = 'https://www.google.com/maps/dir/?api=1&destination=Foch+Street+Downtown+Beirut+Lebanon';
const URL_MAP_EMBED  = 'https://www.google.com/maps?q=Foch+Street,+Downtown+Beirut,+Lebanon&z=16&output=embed';
const URL_INSTAGRAM  = 'https://www.instagram.com/';
const URL_LINKEDIN   = 'https://www.linkedin.com/';

/* ---------- Admin ----------
 * To change the password, run:
 *   php -r "echo password_hash('your-new-password', PASSWORD_DEFAULT);"
 * and paste the result below.
 */
const ADMIN_PASSWORD_HASH = '$2y$10$ozr9EWG43tiu66jtc96atOhcXf2GGLWG00UHTJNHByP4ecy6p9IO6';

/* ---------- Catalogue vocabulary ---------- */
const CATEGORIES = ['SUV', 'Coupé', 'Grand Tourer', 'Supercar', 'Hypercar', 'Limousine'];
const STATUSES   = ['available' => 'Available', 'reserved' => 'Reserved', 'sold' => 'Sold'];

/* Enquiry subjects: key used in ?subject= => label shown to the visitor */
const SUBJECTS = [
    'general'    => 'General',
    'sourcing'   => 'Sourcing',
    'finance'    => 'Finance',
    'trade-in'   => 'Trade-In',
    'test-drive' => 'Test Drive',
    'insurance'  => 'Insurance & Registration',
    'delivery'   => 'Global Delivery',
    'aftercare'  => 'Aftercare & Storage',
    'other'      => 'Other',
];

const CONTACT_METHODS = ['phone' => 'Phone', 'email' => 'Email', 'whatsapp' => 'WhatsApp'];
const BOOKING_TYPES   = ['viewing' => 'Private Viewing', 'test-drive' => 'Test Drive'];
const BOOKING_SLOTS   = ['10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00'];
const CAR_CONDITIONS  = ['Excellent', 'Very good', 'Good', 'Fair'];

/* ---------- Orders ---------- */
const DEPOSIT_RATE     = 10;                // percent of the price that holds a car
const ORDER_LIMIT      = 3;                 // open orders one customer may have
const PAYMENT_PLANS    = ['deposit' => 'Reservation deposit', 'full' => 'Full amount'];
const PAYMENT_METHODS  = [
    'transfer' => ['Bank transfer', 'Your consultant sends you the bank details with the contract.'],
    'card'     => ['Card, by secure link', 'Your consultant sends you a payment link from our bank.'],
    'house'    => ['In person', 'By card or banker\'s cheque at Regency House.'],
    'finance'  => ['Finance', 'You pay the deposit and we arrange the rest with the bank.'],
];
const DELIVERY_METHODS = [
    'collect'   => ['Collect it at Regency House', 'We hand the car over to you in person, without extra cost.'],
    'lebanon'   => ['Delivery in Lebanon', 'On a covered truck to your door, without extra cost.'],
    'worldwide' => ['Shipping abroad', 'By sea or air. Your consultant sends you the cost before you pay.'],
];

/* The stages of an order: key => label and explanation for the customer */
const ORDER_STAGES = [
    'received'    => ['Order received', 'The car is held for you. A consultant will call to confirm the order and the payment.'],
    'payment'     => ['Payment confirmed', 'Your payment has arrived and the car is yours alone.'],
    'papers'      => ['Papers and registration', 'We are preparing the contract, the registration and the insurance.'],
    'preparation' => ['Inspection and preparation', 'The car is in our workshop for its last inspection and detailing.'],
    'transit'     => ['On its way', 'The car has left Regency House and is travelling to you.'],
    'delivered'   => ['Delivered', 'The car is with you. Thank you for your trust.'],
];
const COLLECT_STAGES  = [
    'transit'     => ['Ready to collect', 'The car is ready for you. Please call to agree on an hour.'],
];
const ORDER_CANCELLED = ['Cancelled', 'This order was cancelled. The car is no longer held.'];

/* The car shown in the 3D Studio */
const STUDIO_CAR = 'mercedes-amg-g-63';

/* ---------- Finance calculator ---------- */
const FINANCE_RATE  = 6.9;
const FINANCE_TERMS = [12, 24, 36, 48, 60];

/* ---------- Uploads ---------- */
const UPLOAD_MAX_BYTES = 5 * 1024 * 1024;
const UPLOAD_TYPES     = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

/* ---------- Paths ---------- */
define('ROOT_DIR', dirname(__DIR__));
const DATA_DIR = ROOT_DIR . '/data';
const CARS_DIR = ROOT_DIR . '/assets/cars';

/* Web path of the project, so it also works from a sub-folder such as
 * http://localhost/regency/. Spaces in folder names are encoded. */
define('BASE_PATH', str_replace('%2F', '/', rawurlencode(preg_replace(
    '#/(admin|api)$#',
    '',
    rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/.')
))) . '/');
