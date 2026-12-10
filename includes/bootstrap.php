<?php
/**
 * Loaded at the top of every page: errors, session, helpers, database.
 */
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/cart.php';
require_once __DIR__ . '/icons.php';

$debug = (bool)config('app.debug');
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');

date_default_timezone_set('Asia/Riyadh');

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_name('dukkan_sid');
session_start();

/* Friendly error page instead of a white screen or leaked details */
set_exception_handler(function (Throwable $e) use ($debug) {
    http_response_code(500);
    error_log((string)$e);
    echo $debug
        ? '<pre>' . e((string)$e) . '</pre>'
        : '<h1 style="font-family:sans-serif;text-align:center;margin-top:20vh">حدث خطأ غير متوقع، يرجى المحاولة لاحقاً.</h1>';
});
