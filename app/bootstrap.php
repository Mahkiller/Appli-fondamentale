<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';

session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);

if (!is_file(DB_PATH)) exit('Base absente : lancez "php database/init.php".');

Flight::register('db', 'PDO', array(
    'sqlite:' . DB_PATH, null, null,
    array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    )
), function ($db) {
    $db->exec('PRAGMA foreign_keys = ON');
});

Flight::set('flight.views.path', __DIR__ . '/views');

require_once __DIR__ . '/routes.php';
