<?php
$autoload = __DIR__ . '/../vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    exit('Dépendances Composer manquantes. Exécutez "composer install" à la racine du projet.');
}

require_once $autoload;
require_once __DIR__ . '/../app/bootstrap.php';

Flight::start();
