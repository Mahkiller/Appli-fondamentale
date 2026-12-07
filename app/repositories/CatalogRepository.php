<?php
class CatalogRepository {
  private $pdo;

  public function __construct(PDO $pdo) { $this->pdo = $pdo; }

  public function categories() {
    return $this->pdo->query('SELECT id, nom FROM categories ORDER BY nom')->fetchAll();
  }

  public function customers() {
    return $this->pdo->query('SELECT id, nom FROM customers WHERE deleted_at IS NULL ORDER BY nom')->fetchAll();
  }

  public function products() {
    return $this->pdo->query('SELECT id, nom, prix FROM products WHERE deleted_at IS NULL ORDER BY nom')->fetchAll();
  }

  public function categoryExists($id) {
    $statement = $this->pdo->prepare('SELECT 1 FROM categories WHERE id = ?');
    $statement->execute([(int)$id]);
    return (bool)$statement->fetchColumn();
  }

  public function customerExists($id) {
    $statement = $this->pdo->prepare('SELECT 1 FROM customers WHERE id = ? AND deleted_at IS NULL');
    $statement->execute([(int)$id]);
    return (bool)$statement->fetchColumn();
  }

  public function productExists($id) {
    $statement = $this->pdo->prepare('SELECT 1 FROM products WHERE id = ? AND deleted_at IS NULL');
    $statement->execute([(int)$id]);
    return (bool)$statement->fetchColumn();
  }

  public function createProduct(array $values) {
    $statement = $this->pdo->prepare('INSERT INTO products(category_id, nom, prix) VALUES(?, ?, ?)');
    $statement->execute([$values['category_id'], $values['nom'], $values['prix']]);
    return (int)$this->pdo->lastInsertId();
  }

  public function updateProduct($id, array $values) {
    $statement = $this->pdo->prepare('UPDATE products SET category_id = ?, nom = ?, prix = ? WHERE id = ? AND deleted_at IS NULL');
    $statement->execute([$values['category_id'], $values['nom'], $values['prix'], (int)$id]);
    return $statement->rowCount() > 0;
  }

  public function createOrder(array $values, $userId) {
    $this->pdo->beginTransaction();
    try {
      $statement = $this->pdo->prepare('INSERT INTO orders(customer_id, user_id, statut) VALUES(?, ?, ?)');
      $statement->execute([$values['customer_id'], (int)$userId, $values['statut']]);
      $orderId = (int)$this->pdo->lastInsertId();
      $this->saveOrderLines($orderId, $values['lines']);
      $this->pdo->commit();
      return $orderId;
    } catch (Throwable $error) {
      if ($this->pdo->inTransaction()) $this->pdo->rollBack();
      throw $error;
    }
  }

  public function updateOrder($id, array $values) {
    $this->pdo->beginTransaction();
    try {
      $oldLines = $this->pdo->prepare('SELECT product_id, prix_unitaire FROM order_lines WHERE order_id = ?');
      $oldLines->execute([(int)$id]);
      $preservedPrices = [];
      foreach ($oldLines->fetchAll() as $oldLine) {
        $preservedPrices[(int)$oldLine['product_id']] = (int)$oldLine['prix_unitaire'];
      }
      $statement = $this->pdo->prepare('UPDATE orders SET customer_id = ?, statut = ? WHERE id = ?');
      $statement->execute([$values['customer_id'], $values['statut'], (int)$id]);
      if ($statement->rowCount() === 0 && !$this->findOrder($id)) {
        throw new RuntimeException('Commande introuvable.');
      }
      $delete = $this->pdo->prepare('DELETE FROM order_lines WHERE order_id = ?');
      $delete->execute([(int)$id]);
      $this->saveOrderLines((int)$id, $values['lines'], $preservedPrices);
      $this->pdo->commit();
      return (int)$id;
    } catch (Throwable $error) {
      if ($this->pdo->inTransaction()) $this->pdo->rollBack();
      throw $error;
    }
  }

  private function saveOrderLines($orderId, array $lines, array $preservedPrices = []) {
    $productQuery = $this->pdo->prepare('SELECT prix FROM products WHERE id = ? AND deleted_at IS NULL');
    $insert = $this->pdo->prepare('INSERT INTO order_lines(order_id, product_id, quantite, prix_unitaire) VALUES(?, ?, ?, ?)');
    foreach ($lines as $line) {
      $productQuery->execute([(int)$line['product_id']]);
      $currentPrice = $productQuery->fetchColumn();
      if ($currentPrice === false) throw new RuntimeException('Un produit de la commande est introuvable.');
      $price = $preservedPrices[(int)$line['product_id']] ?? (int)$currentPrice;
      $insert->execute([(int)$orderId, (int)$line['product_id'], (int)$line['quantity'], (int)$price]);
    }
  }

  public function findProduct($id) {
    $statement = $this->pdo->prepare(
      'SELECT p.id, p.category_id, p.nom, p.prix, c.nom AS category_name
       FROM products p JOIN categories c ON c.id = p.category_id
       WHERE p.id = :id AND p.deleted_at IS NULL'
    );
    $statement->execute([':id' => (int)$id]);
    return $statement->fetch() ?: null;
  }

  public function findOrder($id) {
    $statement = $this->pdo->prepare(
      "SELECT o.id, o.customer_id, o.statut, o.created_at, c.nom AS customer_name,
              c.telephone AS customer_telephone, c.adresse AS customer_address,
              u.prenom || ' ' || u.nom AS employee_name,
              COALESCE(SUM(ol.quantite * ol.prix_unitaire), 0) AS montant_total
       FROM orders o
       JOIN customers c ON c.id = o.customer_id
       JOIN users u ON u.id = o.user_id
       LEFT JOIN order_lines ol ON ol.order_id = o.id
       WHERE o.id = :id
       GROUP BY o.id, c.nom, c.telephone, c.adresse, u.prenom, u.nom"
    );
    $statement->execute([':id' => (int)$id]);
    return $statement->fetch() ?: null;
  }

  public function findOrderLines($orderId) {
    $statement = $this->pdo->prepare(
      'SELECT p.id AS product_id, p.nom AS product_name, ol.quantite, ol.prix_unitaire,
              ol.quantite * ol.prix_unitaire AS line_total
       FROM order_lines ol JOIN products p ON p.id = ol.product_id
       WHERE ol.order_id = :order_id
       ORDER BY ol.id'
    );
    $statement->execute([':order_id' => (int)$orderId]);
    return $statement->fetchAll();
  }

  public function list($type, array $filters, $sort, $direction, $page, $perPage) {
    $definitions = [
      'clients' => [
        'from' => 'customers c',
        'select' => 'c.id, c.nom, c.telephone, c.adresse',
        'search' => ['c.nom', "COALESCE(c.telephone, '')", "COALESCE(c.adresse, '')"],
        'sorts' => ['id' => 'c.id', 'nom' => 'c.nom', 'telephone' => 'c.telephone', 'adresse' => 'c.adresse'],
        'columns' => [
          ['key' => 'nom', 'label' => 'Nom'],
          ['key' => 'telephone', 'label' => 'Téléphone'],
          ['key' => 'adresse', 'label' => 'Adresse'],
        ],
        'filter' => 'contact',
      ],
      'produits' => [
        'from' => 'products p JOIN categories c ON c.id = p.category_id',
        'select' => 'p.id, p.nom, c.nom AS category_name, p.prix',
        'search' => ['p.nom', 'c.nom'],
        'sorts' => ['id' => 'p.id', 'nom' => 'p.nom', 'category' => 'category_name', 'prix' => 'p.prix'],
        'columns' => [
          ['key' => 'nom', 'label' => 'Produit'],
          ['key' => 'category_name', 'label' => 'Catégorie'],
          ['key' => 'prix', 'label' => 'Prix'],
        ],
        'filter' => 'category',
      ],
      'commandes' => [
        'from' => 'orders o JOIN customers c ON c.id = o.customer_id JOIN users u ON u.id = o.user_id LEFT JOIN order_lines ol ON ol.order_id = o.id',
        'select' => "o.id, c.nom AS customer_name, o.statut, o.created_at, COALESCE(SUM(ol.quantite * ol.prix_unitaire), 0) AS montant_total",
        'search' => ['CAST(o.id AS TEXT)', 'c.nom', "CASE o.statut WHEN 'en_cours' THEN 'En cours' WHEN 'payee' THEN 'Payée' ELSE 'Annulée' END", "u.prenom || ' ' || u.nom"],
        'sorts' => ['id' => 'o.id', 'client' => 'customer_name', 'statut' => 'o.statut', 'date' => 'o.created_at', 'montant' => 'montant_total'],
        'columns' => [
          ['key' => 'id', 'label' => 'N°'],
          ['key' => 'customer_name', 'label' => 'Client'],
          ['key' => 'statut', 'label' => 'Statut'],
          ['key' => 'created_at', 'label' => 'Date'],
          ['key' => 'montant_total', 'label' => 'Montant'],
        ],
        'filter' => 'status',
      ],
    ];

    if (!isset($definitions[$type])) {
      throw new InvalidArgumentException('Type de liste inconnu.');
    }

    $definition = $definitions[$type];
    $conditions = [];
    $parameters = [];
    $search = $filters['search'];

    if ($search !== '') {
      $searchConditions = [];
      foreach ($definition['search'] as $index => $expression) {
        $parameter = ':search_' . $index;
        $searchConditions[] = $expression . ' LIKE ' . $parameter;
        $parameters[$parameter] = '%' . $search . '%';
      }
      $conditions[] = '(' . implode(' OR ', $searchConditions) . ')';
    }

    if ($type === 'clients' && $filters['contact'] === 'with') {
      $conditions[] = "c.telephone IS NOT NULL AND c.telephone <> ''";
    } elseif ($type === 'clients' && $filters['contact'] === 'without') {
      $conditions[] = "(c.telephone IS NULL OR c.telephone = '')";
    } elseif ($type === 'produits' && $filters['category'] !== '') {
      $conditions[] = 'p.category_id = :category_id';
      $parameters[':category_id'] = (int)$filters['category'];
    } elseif ($type === 'commandes' && $filters['status'] !== '') {
      $conditions[] = 'o.statut = :status';
      $parameters[':status'] = $filters['status'];
    }

    if ($type === 'clients') {
      $conditions[] = 'c.deleted_at IS NULL';
    } elseif ($type === 'produits') {
      $conditions[] = 'p.deleted_at IS NULL';
    }

    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    $groupBy = $type === 'commandes' ? ' GROUP BY o.id, c.nom, u.prenom, u.nom' : '';

    $countExpression = $type === 'commandes' ? 'COUNT(DISTINCT o.id)' : 'COUNT(*)';
    $count = $this->pdo->prepare('SELECT ' . $countExpression . ' FROM ' . $definition['from'] . $where);
    $count->execute($parameters);
    $total = (int)$count->fetchColumn();
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $pages);

    $sortColumn = $definition['sorts'][$sort] ?? $definition['sorts']['id'];
    $direction = $direction === 'desc' ? 'DESC' : 'ASC';
    $offset = ($page - 1) * $perPage;
    $sql = 'SELECT ' . $definition['select'] . ' FROM ' . $definition['from'] . $where . $groupBy
      . ' ORDER BY ' . $sortColumn . ' ' . $direction . ', ' . $definition['sorts']['id'] . ' DESC'
      . ' LIMIT :limit OFFSET :offset';
    $statement = $this->pdo->prepare($sql);
    foreach ($parameters as $name => $value) {
      $statement->bindValue($name, $value);
    }
    $statement->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
    $statement->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $statement->execute();

    return [
      'rows' => $statement->fetchAll(),
      'columns' => $definition['columns'],
      'total' => $total,
      'pages' => $pages,
      'page' => $page,
      'sort' => isset($definition['sorts'][$sort]) ? $sort : 'id',
      'direction' => $direction === 'DESC' ? 'desc' : 'asc',
    ];
  }
}
