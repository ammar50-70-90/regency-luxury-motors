<?php
/**
 * Admin sign-out. Answers the "Log out" button only.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/admin.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    unset($_SESSION['admin'], $_SESSION['csrf']);
    session_regenerate_id(true);
}
redirect('admin/login.php');
