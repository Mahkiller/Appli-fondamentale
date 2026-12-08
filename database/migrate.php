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
foreach (['users', 'customers', 'products'] as $requiredTable) {
  if (!in_array($requiredTable, $tables, true)) {
    fwrite(STDERR, 'Table requise absente : ' . $requiredTable . PHP_EOL);
    exit(1);
  }
}

$db->beginTransaction();
try {
  foreach (['orders' => 'Order', 'order_lines' => 'OrderLine'] as $oldName => $newName) {
    $hasOldName = in_array($oldName, $tables, true);
    $hasNewName = in_array($newName, $tables, true);
    if ($hasOldName && $hasNewName) {
      throw new RuntimeException('Les tables ' . $oldName . ' et ' . $newName . ' coexistent ; migration manuelle requise.');
    }
    if ($hasOldName) {
      $db->exec('ALTER TABLE ' . $oldName . ' RENAME TO "' . $newName . '"');
      $tables[] = $newName;
    } elseif (!$hasNewName) {
      throw new RuntimeException('Table requise absente : ' . $newName);
    }
  }

  foreach (['customers', 'products', '"Order"'] as $table) {
    $columns = $db->query('PRAGMA table_info(' . $table . ')')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('deleted_at', $columns, true)) {
      $db->exec('ALTER TABLE ' . $table . ' ADD COLUMN deleted_at TEXT');
    }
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
  $db->commit();
} catch (Throwable $error) {
  if ($db->inTransaction()) {
    $db->rollBack();
  }
  throw $error;
}

$foreignKeyErrors = $db->query('PRAGMA foreign_key_check')->fetchAll();
if ($foreignKeyErrors) {
  fwrite(STDERR, 'La migration a révélé des références invalides. Vérifiez la base avant de continuer.' . PHP_EOL);
  exit(1);
}

echo "Migration terminée. Les données existantes ont été conservées." . PHP_EOL;
