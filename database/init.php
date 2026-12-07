<?php
// Usage : php database/init.php  (recrée la base avec les données de démo)
// Cette commande efface les données existantes.
require __DIR__ . '/../app/config.php';
if (file_exists(DB_PATH)) unlink(DB_PATH);
$db = new PDO('sqlite:' . DB_PATH);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec(file_get_contents(__DIR__ . '/schema.sql'));

$st = $db->prepare('INSERT INTO users(nom,prenom,email,password_hash,telephone,role) VALUES(?,?,?,?,?,?)');
foreach ([['Rakoto','Admin','admin@gargote.mg','administrateur'],
          ['Rabe','Gestion','gestion@gargote.mg','gestionnaire'],
          ['Randria','Caisse','caisse@gargote.mg','utilisateur']] as $u) {
  $st->execute([$u[0], $u[1], $u[2], password_hash('gargote123', PASSWORD_DEFAULT), '0340000000', $u[3]]);
}
$db->exec(file_get_contents(__DIR__ . '/seed.sql'));
echo "Base créée : " . DB_PATH . PHP_EOL;
