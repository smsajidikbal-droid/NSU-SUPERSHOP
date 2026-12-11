<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/stock.php';

ini_set('display_errors', '0');

set_exception_handler(function ($e) {
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo '<!doctype html><meta charset="utf-8"><link rel="stylesheet" href="assets/style.css">';
    echo '<div class="auth"><div class="card"><h1>Something went wrong</h1><p>' . e(friendly_error($e)) . '</p>';
    echo '<p><a class="btn" href="index.php">Back to dashboard</a></p></div></div>';
});

session_name('SIEMSESSID');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
