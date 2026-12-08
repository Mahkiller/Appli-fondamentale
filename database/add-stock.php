<?php
require __DIR__ . '/../app/config.php';
require __DIR__ . '/../app/repositories/CatalogRepository.php';

if (count($argv) !== 3) {
  fwrite(STDERR, 'Usage : php database/add-stock.php <id-produit> <quantité>' . PHP_EOL);
  exit(2);
}

$productId = filter_var($argv[1], FILTER_VALIDATE_INT);
$quantity = filter_var($argv[2], FILTER_VALIDATE_INT);
if ($productId === false || $productId < 1 || $quantity === false || $quantity < 1) {
  fwrite(STDERR, 'L’identifiant du produit et la quantité doivent être des entiers positifs.' . PHP_EOL);
  exit(2);
}

if (!is_file(DB_PATH)) {
  fwrite(STDERR, 'Base absente : lancez "php database/init.php" pour la créer.' . PHP_EOL);
  exit(1);
}

$db = new PDO('sqlite:' . DB_PATH);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$repository = new CatalogRepository($db);

if (!$repository->addStock($productId, $quantity)) {
  $statement = $db->prepare('SELECT 1 FROM products WHERE id = :id AND deleted_at IS NULL');
  $statement->execute([':id' => $productId]);
  if (!$statement->fetchColumn()) {
    fwrite(STDERR, 'Produit actif introuvable : ' . $productId . PHP_EOL);
  } else {
    fwrite(STDERR, 'L’ajout dépasse la quantité maximale autorisée.' . PHP_EOL);
  }
  exit(1);
}

$statement = $db->prepare('SELECT stock FROM products WHERE id = :id');
$statement->execute([':id' => $productId]);
$newStock = $statement->fetchColumn();
echo 'Stock du produit #' . $productId . ' augmenté de ' . $quantity
  . ' unité(s). Nouveau stock : ' . $newStock . PHP_EOL;
