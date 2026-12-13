<?php
/**
 * Customer accounts: register, sign in, and who is signed in now.
 * Accounts are rows in data/customers.json; only a password hash is stored.
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

const PASSWORD_MIN = 8;

/* =====================================================================
   Who is signed in
   ===================================================================== */

/** Changes with the password, so a new password signs out every other device. */
function customer_key(array $customer): string
{
    return hash('sha256', $customer['id'] . $customer['password']);
}

/** The signed-in customer, or null. */
function customer(): ?array
{
    start_session();
    $id = $_SESSION['customer'] ?? null;
    if (!is_string($id)) {
        return null;
    }
    foreach (load_json('customers') as $row) {
        if ($row['id'] === $id && hash_equals(customer_key($row), (string) ($_SESSION['customer_key'] ?? ''))) {
            return $row;
        }
    }
    return null;
}

function sign_in(array $customer): void
{
    start_session();
    session_regenerate_id(true);
    $_SESSION['customer']     = $customer['id'];
    $_SESSION['customer_key'] = customer_key($customer);
    $_SESSION['csrf']         = bin2hex(random_bytes(32));
}

function sign_out(): void
{
    start_session();
    unset($_SESSION['customer'], $_SESSION['customer_key'], $_SESSION['csrf']);
    session_regenerate_id(true);
}

/* =====================================================================
   Accounts
   ===================================================================== */

function find_customer_by_email(string $email): ?array
{
    $email = mb_strtolower($email);
    foreach (load_json('customers') as $row) {
        if ($row['email'] === $email) {
            return $row;
        }
    }
    return null;
}

/** A password from POST, unchanged: spaces and symbols are part of it. */
function post_password(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

/** Error text for a new password, or an empty string. 72 bytes is all that bcrypt reads. */
function password_error(string $password): string
{
    if (mb_strlen($password) < PASSWORD_MIN) {
        return t('Please choose a password of at least 8 characters.');
    }
    return strlen($password) > 72 ? t('Please choose a shorter password.') : '';
}

/** Create an account. Returns it, or null when the address is taken or saving failed. */
function register_customer(array $person, string $password): ?array
{
    $customer = [
        'id'       => bin2hex(random_bytes(8)),
        'created'  => date('c'),
        'name'     => $person['name'],
        'phone'    => $person['phone'],
        'email'    => mb_strtolower($person['email']),
        'password' => password_hash($password, PASSWORD_DEFAULT),
    ];
    $added = false;
    $saved = update_json('customers', function (array $rows) use ($customer, &$added): ?array {
        if (in_array($customer['email'], array_column($rows, 'email'), true)) {
            return null;
        }
        $rows[] = $customer;
        $added  = true;
        return $rows;
    });
    return $saved && $added ? $customer : null;
}

/** Change fields of one account. Returns the new row, or null when it was not saved. */
function update_customer(string $id, array $changes): ?array
{
    $changed = null;
    $saved   = update_json('customers', function (array $rows) use ($id, $changes, &$changed): ?array {
        foreach ($rows as $key => $row) {
            if ($row['id'] === $id) {
                $rows[$key] = $changed = array_merge($row, $changes);
            }
        }
        return $changed ? $rows : null;
    });
    return $saved ? $changed : null;
}

/**
 * Where to go after signing in: back to the purchase (?car=) or the order (?order=)
 * the visitor came from. Only these two are accepted, so no link can lead elsewhere.
 */
function after_sign_in(): string
{
    if ($car = find_car($_GET['car'] ?? null)) {
        return 'purchase.php?id=' . rawurlencode($car['id']);
    }
    $order = $_GET['order'] ?? '';
    return is_string($order) && preg_match('/^ORD-\d{6}$/D', $order) ? 'order.php?ref=' . $order : 'account.php';
}
