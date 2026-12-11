<?php
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'siem');

define('APP_TIMEZONE', 'Asia/Dhaka');
date_default_timezone_set(APP_TIMEZONE);

function db($withDatabase = true)
{
    static $connections = [];
    $key = $withDatabase ? 'db' : 'server';
    if (!isset($connections[$key])) {
        $dsn = 'mysql:host=' . DB_HOST . ';charset=utf8mb4' . ($withDatabase ? ';dbname=' . DB_NAME : '');
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
       
        $pdo->exec("SET time_zone = '" . date('P') . "'");
        $connections[$key] = $pdo;
    }
    return $connections[$key];
}


function run($sql, array $params = [])
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
