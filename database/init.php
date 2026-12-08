<?php
// Usage : php database/init.php  (recrée la base avec les données de démo)
// Cette commande efface les données existantes.
require __DIR__ . '/../app/config.php';
if (file_exists(DB_PATH)) unlink(DB_PATH);
$db = new PDO('sqlite:' . DB_PATH);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec(file_get_contents(__DIR__ . '/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/seed.sql'));
echo "Base créée : " . DB_PATH . PHP_EOL;
