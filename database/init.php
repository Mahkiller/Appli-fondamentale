<?php
// Usage : php database/init.php  (recrée la base avec les données de démo)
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
$db->exec("
INSERT INTO categories(nom) VALUES ('Plats'),('Boissons');
INSERT INTO products(category_id,nom,prix) VALUES (1,'Vary sy henakisoa',6000),(1,'Mi sao',5000),(2,'Ranovola',500);
INSERT INTO customers(nom,telephone,adresse) VALUES ('Client comptoir',NULL,NULL),('Hery','0320000000','Analakely');
INSERT INTO orders(customer_id,user_id,statut) VALUES (2,3,'payee');
INSERT INTO order_lines(order_id,product_id,quantite,prix_unitaire) VALUES (1,1,2,6000),(1,3,2,500);
");
echo "Base créée : " . DB_PATH . PHP_EOL;
