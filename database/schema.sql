PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  nom TEXT NOT NULL,
  -- Le prénom identifie la personne ; le rôle définit ses permissions.
  prenom TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE COLLATE NOCASE,
  email_verified_at TEXT,
  password_hash TEXT NOT NULL,
  telephone TEXT NOT NULL,
  role TEXT NOT NULL DEFAULT 'utilisateur'
    CHECK (role IN ('utilisateur','gestionnaire','administrateur')),
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS customers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  nom TEXT NOT NULL,
  telephone TEXT,
  adresse TEXT,
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at TEXT
);
CREATE TABLE IF NOT EXISTS categories (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  nom TEXT NOT NULL UNIQUE
);
CREATE TABLE IF NOT EXISTS products (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
  nom TEXT NOT NULL,
  description TEXT NOT NULL DEFAULT '',
  prix INTEGER NOT NULL CHECK (prix >= 0), -- en ariary
  stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
  deleted_at TEXT
);
CREATE TABLE IF NOT EXISTS orders (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE RESTRICT,
  user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
  statut TEXT NOT NULL DEFAULT 'en_cours' CHECK (statut IN ('en_cours','payee','annulee')),
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at TEXT
);
CREATE INDEX IF NOT EXISTS idx_orders_status_created_at ON orders(statut, created_at);
CREATE TABLE IF NOT EXISTS order_lines (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
  product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
  quantite INTEGER NOT NULL CHECK (quantite > 0),
  prix_unitaire INTEGER NOT NULL CHECK (prix_unitaire >= 0)
);
CREATE TABLE IF NOT EXISTS login_attempts (
  email TEXT NOT NULL COLLATE NOCASE,
  attempted_at INTEGER NOT NULL
);
CREATE TABLE IF NOT EXISTS password_reset_requests (
  email TEXT NOT NULL COLLATE NOCASE,
  requested_at INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_password_reset_requests_email_requested_at
  ON password_reset_requests(email, requested_at);
CREATE INDEX IF NOT EXISTS idx_password_reset_requests_requested_at
  ON password_reset_requests(requested_at);
CREATE TABLE IF NOT EXISTS password_reset_tokens (
  user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
  token_hash TEXT NOT NULL UNIQUE,
  expires_at INTEGER NOT NULL,
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_password_reset_tokens_expires_at ON password_reset_tokens(expires_at);
CREATE TABLE IF NOT EXISTS deleted_records (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  entity_type TEXT NOT NULL CHECK (entity_type IN ('clients','produits','commandes')),
  entity_id INTEGER NOT NULL,
  snapshot_json TEXT NOT NULL,
  deleted_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
  deleted_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_deleted_records_deleted_at ON deleted_records(deleted_at);
