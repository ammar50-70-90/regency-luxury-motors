<?php
/**
 * Router for PHP's built-in server:
 *   php -S localhost:8000 router.php
 *
 * The built-in server ignores .htaccess, so this file does the same job:
 * it blocks /data, /includes and the README, and shows the custom 404 page.
 */

$path = str_replace('\\', '/', rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)));

$private = preg_match('#^/+(data|includes)(/|$)|/\.|\.(md|bat)$#i', $path) === 1;
$file    = __DIR__ . $path;
$exists  = is_file($file) || (is_dir($file) && is_file(rtrim($file, '/') . '/index.php'));

if ($exists && !$private) {
    return false;                           // let the server deliver it
}

$_SERVER['SCRIPT_NAME'] = '/404.php';
require __DIR__ . '/404.php';
