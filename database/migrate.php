<?php
require __DIR__ . '/../app/config.php';

if (!is_file(DB_PATH)) {
  fwrite(STDERR, 'Base absente : lancez "php database/init.php" pour la créer.' . PHP_EOL);
  exit(1);
}

$db = new PDO('sqlite:' . DB_PATH);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');

$tables = $db->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(PDO::FETCH_COLUMN);
foreach (['users', 'customers', 'products', 'orders'] as $requiredTable) {
  if (!in_array($requiredTable, $tables, true)) {
    fwrite(STDERR, 'Table requise absente : ' . $requiredTable . PHP_EOL);
    exit(1);
  }
}

$db->exec('PRAGMA foreign_keys = OFF');
$db->beginTransaction();
try {
  foreach (['customers', 'products', 'orders'] as $table) {
    $columns = $db->query('PRAGMA table_info(' . $table . ')')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('deleted_at', $columns, true)) {
      $db->exec('ALTER TABLE ' . $table . ' ADD COLUMN deleted_at TEXT');
    }
  }

  $productColumns = $db->query('PRAGMA table_info(products)')->fetchAll(PDO::FETCH_COLUMN, 1);
  if (!in_array('stock', $productColumns, true)) {
    $db->exec('ALTER TABLE products ADD COLUMN stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0)');
  }

  $ordersSql = $db->query("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'orders'")->fetchColumn();
  if (strpos($ordersSql, "'en_cours'") !== false || strpos($ordersSql, "'payee'") !== false || strpos($ordersSql, "'annulee'") !== false) {
    $db->exec("
      CREATE TABLE orders_new (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE RESTRICT,
        user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
        statut TEXT NOT NULL DEFAULT 'draft' CHECK (statut IN ('draft','validated','delivered','cancelled')),
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        deleted_at TEXT
      )
    ");
    $db->exec("
      INSERT INTO orders_new(id, customer_id, user_id, statut, created_at, deleted_at)
      SELECT id, customer_id, user_id,
             CASE statut
               WHEN 'en_cours' THEN 'validated'
               WHEN 'payee' THEN 'validated'
               WHEN 'annulee' THEN 'cancelled'
               ELSE statut
             END,
             created_at, deleted_at
      FROM orders
    ");
    $db->exec('DROP TABLE orders');
    $db->exec('ALTER TABLE orders_new RENAME TO orders');
  }

  $db->exec("
    CREATE TABLE IF NOT EXISTS deleted_records (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      entity_type TEXT NOT NULL CHECK (entity_type IN ('clients','produits','commandes')),
      entity_id INTEGER NOT NULL,
      snapshot_json TEXT NOT NULL,
      deleted_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
      deleted_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )
  ");
  $db->exec('CREATE INDEX IF NOT EXISTS idx_deleted_records_deleted_at ON deleted_records(deleted_at)');
  $db->exec('CREATE INDEX IF NOT EXISTS idx_orders_status_created_at ON orders(statut, created_at)');

  $demoUsers = [
    ['email' => 'admin@gargote.mg', 'old' => 'Admin', 'prenom' => 'Andry', 'role' => 'administrateur'],
    ['email' => 'gestion@gargote.mg', 'old' => 'Gestion', 'prenom' => 'Lova', 'role' => 'gestionnaire'],
    ['email' => 'caisse@gargote.mg', 'old' => 'Caisse', 'prenom' => 'Mialy', 'role' => 'utilisateur'],
  ];
  $updateDemoUser = $db->prepare(
    'UPDATE users SET prenom = :prenom
     WHERE email = :email AND prenom = :old AND role = :role'
  );
  foreach ($demoUsers as $user) {
    $updateDemoUser->execute([
      ':prenom' => $user['prenom'],
      ':email' => $user['email'],
      ':old' => $user['old'],
      ':role' => $user['role'],
    ]);
  }

  $db->commit();
} catch (Throwable $error) {
  if ($db->inTransaction()) {
    $db->rollBack();
  }
  $db->exec('PRAGMA foreign_keys = ON');
  throw $error;
}

$db->exec('PRAGMA foreign_keys = ON');
$foreignKeyErrors = $db->query('PRAGMA foreign_key_check')->fetchAll();
if ($foreignKeyErrors) {
  fwrite(STDERR, 'La migration a révélé des références invalides. Vérifiez la base avant de continuer.' . PHP_EOL);
  exit(1);
}

echo "Migration terminée. Les données existantes ont été conservées." . PHP_EOL;
