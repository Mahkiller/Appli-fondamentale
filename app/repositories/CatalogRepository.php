<?php
class OrderValidationException extends DomainException {
  public $field;
  public $productId;

  public function __construct($message, $field, $productId = null) {
    parent::__construct($message);
    $this->field = $field;
    $this->productId = $productId;
  }
}

class CatalogRepository {
  private $pdo;

  public function __construct(PDO $pdo) { $this->pdo = $pdo; }

  public function featuredProducts($limit = 5) {
    $statement = $this->pdo->prepare("
      SELECT p.nom, c.nom AS category_name, p.prix
      FROM products p
      JOIN categories c ON c.id = p.category_id
      WHERE p.deleted_at IS NULL
      ORDER BY p.id DESC
      LIMIT :limit
    ");
    $statement->bindValue(':limit', max(1, min(10, (int)$limit)), PDO::PARAM_INT);
    $statement->execute();

    return $statement->fetchAll();
  }

  public function todayOrders($date) {
    $start = $date . ' 00:00:00';
    $endDate = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$endDate) {
      throw new InvalidArgumentException('La date du tableau de bord est invalide.');
    }
    $end = $endDate->modify('+1 day')->format('Y-m-d') . ' 00:00:00';

    $countStatement = $this->pdo->prepare(
      "SELECT COUNT(DISTINCT o.id)
       FROM orders o
       JOIN customers c ON c.id = o.customer_id
       JOIN users u ON u.id = o.user_id
       LEFT JOIN order_lines ol ON ol.order_id = o.id
       WHERE o.deleted_at IS NULL
         AND o.created_at >= :start
         AND o.created_at < :end"
    );
    $countStatement->execute([
      ':start' => $start,
      ':end' => $end,
    ]);

    $ordersStatement = $this->pdo->prepare(
      "SELECT o.id, c.nom AS customer_name, o.statut, o.created_at,
              COALESCE(SUM(ol.quantite * ol.prix_unitaire), 0) AS montant_total
       FROM orders o
       JOIN customers c ON c.id = o.customer_id
      JOIN users u ON u.id = o.user_id
       LEFT JOIN order_lines ol ON ol.order_id = o.id
       WHERE o.deleted_at IS NULL
         AND o.created_at >= :start
         AND o.created_at < :end
       GROUP BY o.id, c.nom, o.statut, o.created_at
       ORDER BY o.created_at DESC, o.id DESC"
    );
    $ordersStatement->execute([
      ':start' => $start,
      ':end' => $end,
    ]);

    return [
      'count' => (int)$countStatement->fetchColumn(),
      'rows' => $ordersStatement->fetchAll(),
    ];
  }

  public function todayRevenue($date) {
    $start = $date . ' 00:00:00';
    $endDate = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$endDate) {
      throw new InvalidArgumentException('La date du chiffre d’affaires est invalide.');
    }
    $end = $endDate->modify('+1 day')->format('Y-m-d') . ' 00:00:00';

    $statement = $this->pdo->prepare(
      "SELECT COALESCE(SUM(ol.quantite * ol.prix_unitaire), 0)
       FROM orders o
       JOIN order_lines ol ON ol.order_id = o.id
       WHERE o.deleted_at IS NULL
         AND o.statut = 'payee'
         AND o.created_at >= :start
         AND o.created_at < :end"
    );
    $statement->execute([
      ':start' => $start,
      ':end' => $end,
    ]);

    return (int)$statement->fetchColumn();
  }

  public function dashboardPeriod($dateFrom, $dateTo) {
    $start = $dateFrom . ' 00:00:00';
    $endDate = DateTime::createFromFormat('!Y-m-d', $dateTo);
    $errors = DateTime::getLastErrors();
    if (
      !$endDate
      || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
    ) {
      throw new InvalidArgumentException('La période du tableau de bord est invalide.');
    }
    $end = $endDate->modify('+1 day')->format('Y-m-d') . ' 00:00:00';

    $countStatement = $this->pdo->prepare(
      "SELECT COUNT(DISTINCT o.id)
       FROM orders o
       JOIN customers c ON c.id = o.customer_id
       JOIN users u ON u.id = o.user_id
       LEFT JOIN order_lines ol ON ol.order_id = o.id
       WHERE o.deleted_at IS NULL
         AND o.created_at >= :start
         AND o.created_at < :end"
    );
    $countStatement->execute([':start' => $start, ':end' => $end]);

    $pendingStatement = $this->pdo->prepare(
      "SELECT COUNT(DISTINCT o.id)
       FROM orders o
       JOIN customers c ON c.id = o.customer_id
       JOIN users u ON u.id = o.user_id
       LEFT JOIN order_lines ol ON ol.order_id = o.id
       WHERE o.deleted_at IS NULL
         AND o.statut = 'en_cours'
         AND o.created_at >= :start
         AND o.created_at < :end"
    );
    $pendingStatement->execute([':start' => $start, ':end' => $end]);

    $revenueStatement = $this->pdo->prepare(
      "SELECT COALESCE(SUM(ol.quantite * ol.prix_unitaire), 0)
       FROM orders o
       JOIN customers c ON c.id = o.customer_id
       JOIN users u ON u.id = o.user_id
       LEFT JOIN order_lines ol ON ol.order_id = o.id
       WHERE o.deleted_at IS NULL
         AND o.statut = 'payee'
         AND o.created_at >= :start
         AND o.created_at < :end"
    );
    $revenueStatement->execute([':start' => $start, ':end' => $end]);

    return [
      'count' => (int)$countStatement->fetchColumn(),
      'pending' => (int)$pendingStatement->fetchColumn(),
      'revenue' => (int)$revenueStatement->fetchColumn(),
    ];
  }

  public function revenueTrend($dateFrom, $dateTo) {
    $from = DateTimeImmutable::createFromFormat('!Y-m-d', $dateFrom);
    $to = DateTimeImmutable::createFromFormat('!Y-m-d', $dateTo);
    if (!$from || !$to || $from > $to) {
      throw new InvalidArgumentException('La période du graphique est invalide.');
    }

    $days = (int)$from->diff($to)->days;
    if ($days === 0) {
      $granularity = 'hour';
      $keyExpression = "strftime('%H', o.created_at)";
    } elseif ($days < 31) {
      $granularity = 'day';
      $keyExpression = "strftime('%Y-%m-%d', o.created_at)";
    } else {
      $granularity = 'month';
      $keyExpression = "strftime('%Y-%m', o.created_at)";
    }

    $statement = $this->pdo->prepare(
      "SELECT " . $keyExpression . " AS period_key,
              SUM(ol.quantite * ol.prix_unitaire) AS revenue
       FROM orders o
       JOIN order_lines ol ON ol.order_id = o.id
       JOIN customers c ON c.id = o.customer_id
       JOIN users u ON u.id = o.user_id
       WHERE o.deleted_at IS NULL
         AND o.statut = 'payee'
         AND o.created_at >= :start
         AND o.created_at < :end
       GROUP BY period_key
       ORDER BY period_key"
    );
    $statement->execute([
      ':start' => $dateFrom . ' 00:00:00',
      ':end' => $to->modify('+1 day')->format('Y-m-d') . ' 00:00:00',
    ]);

    $revenues = [];
    foreach ($statement->fetchAll() as $row) {
      $revenues[$row['period_key']] = (int)$row['revenue'];
    }

    $points = [];
    if ($granularity === 'hour') {
      for ($hour = 0; $hour < 24; $hour++) {
        $key = sprintf('%02d', $hour);
        $points[] = [
          'label' => $key . ' h',
          'revenue' => $revenues[$key] ?? 0,
        ];
      }
    } elseif ($granularity === 'day') {
      for ($day = $from; $day <= $to; $day = $day->modify('+1 day')) {
        $key = $day->format('Y-m-d');
        $points[] = [
          'label' => $day->format('d/m'),
          'revenue' => $revenues[$key] ?? 0,
        ];
      }
    } else {
      $lastMonth = $to->modify('first day of this month');
      for ($month = $from->modify('first day of this month'); $month <= $lastMonth; $month = $month->modify('+1 month')) {
        $key = $month->format('Y-m');
        $points[] = [
          'label' => $month->format('m/Y'),
          'revenue' => $revenues[$key] ?? 0,
        ];
      }
    }

    return [
      'granularity' => $granularity,
      'points' => $points,
    ];
  }

  public function categories() {
    return $this->pdo->query('SELECT id, nom FROM categories ORDER BY nom')->fetchAll();
  }

  public function categoryExists($id) {
    $statement = $this->pdo->prepare('SELECT 1 FROM categories WHERE id = :id');
    $statement->execute([':id' => (int)$id]);
    return (bool)$statement->fetchColumn();
  }

  public function createProduct(array $product) {
    $statement = $this->pdo->prepare(
      'INSERT INTO products(category_id, nom, description, prix, stock)
       VALUES(:category_id, :nom, :description, :prix, :stock)'
    );
    $statement->execute([
      ':category_id' => $product['category_id'],
      ':nom' => $product['nom'],
      ':description' => $product['description'],
      ':prix' => $product['prix'],
      ':stock' => $product['stock'],
    ]);

    return (int)$this->pdo->lastInsertId();
  }

  public function updateProduct($id, array $product) {
    $statement = $this->pdo->prepare(
      'UPDATE products
       SET category_id = :category_id, nom = :nom, description = :description,
           prix = :prix, stock = :stock
       WHERE id = :id AND deleted_at IS NULL'
    );
    $statement->execute([
      ':id' => (int)$id,
      ':category_id' => $product['category_id'],
      ':nom' => $product['nom'],
      ':description' => $product['description'],
      ':prix' => $product['prix'],
      ':stock' => $product['stock'],
    ]);

    return $statement->rowCount() > 0 || $this->findProduct($id) !== null;
  }

  public function findProduct($id) {
    $statement = $this->pdo->prepare(
      'SELECT p.id, p.category_id, p.nom, p.description, p.prix, p.stock, c.nom AS category_name
       FROM products p JOIN categories c ON c.id = p.category_id
       WHERE p.id = :id AND p.deleted_at IS NULL'
    );
    $statement->execute([':id' => (int)$id]);
    return $statement->fetch() ?: null;
  }

  public function findOrder($id) {
    $statement = $this->pdo->prepare(
      "SELECT o.id, o.user_id AS creator_id, o.customer_id, o.statut, o.created_at, c.nom AS customer_name,
              c.telephone AS customer_telephone, c.adresse AS customer_address,
              u.prenom || ' ' || u.nom AS employee_name,
              COALESCE(SUM(ol.quantite * ol.prix_unitaire), 0) AS montant_total
       FROM orders o
       JOIN customers c ON c.id = o.customer_id
       JOIN users u ON u.id = o.user_id
       LEFT JOIN order_lines ol ON ol.order_id = o.id
       WHERE o.id = :id AND o.deleted_at IS NULL
       GROUP BY o.id, o.user_id, o.customer_id, c.nom, c.telephone, c.adresse, u.prenom, u.nom"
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

  public function orderCustomers() {
    return $this->pdo->query(
      'SELECT id, nom, telephone
       FROM customers
       WHERE deleted_at IS NULL
       ORDER BY nom, id'
    )->fetchAll();
  }

  public function orderProducts() {
    return $this->pdo->query(
      'SELECT id, nom, prix, stock
       FROM products
       WHERE deleted_at IS NULL
       ORDER BY nom, id'
    )->fetchAll();
  }

  public function addStock($productId, $quantity) {
    if ($productId < 1 || $quantity < 1 || $quantity > PHP_INT_MAX) {
      throw new InvalidArgumentException('La quantité à ajouter doit être un entier positif.');
    }

    $statement = $this->pdo->prepare(
      'UPDATE products
       SET stock = stock + :quantity
       WHERE id = :id AND deleted_at IS NULL AND stock <= :max_stock'
    );
    $statement->bindValue(':quantity', (int)$quantity, PDO::PARAM_INT);
    $statement->bindValue(':id', (int)$productId, PDO::PARAM_INT);
    $statement->bindValue(':max_stock', PHP_INT_MAX - (int)$quantity, PDO::PARAM_INT);
    $statement->execute();

    return $statement->rowCount() === 1;
  }

  public function createOrder($customerId, $userId, array $lines) {
    $quantities = [];
    foreach ($lines as $line) {
      $productId = filter_var($line['product_id'] ?? null, FILTER_VALIDATE_INT);
      $quantity = filter_var($line['quantite'] ?? null, FILTER_VALIDATE_INT);
      if ($productId === false || $productId < 1 || $quantity === false || $quantity < 1) {
        throw new InvalidArgumentException('Les articles de la commande sont invalides.');
      }
      if ($quantity > PHP_INT_MAX - ($quantities[$productId] ?? 0)) {
        throw new InvalidArgumentException('La quantité demandée est trop élevée.');
      }
      $quantities[$productId] = ($quantities[$productId] ?? 0) + $quantity;
    }

    if (!$quantities) {
      throw new InvalidArgumentException('Ajoutez au moins un article à la commande.');
    }

    $this->pdo->beginTransaction();
    try {
      $customer = $this->pdo->prepare(
        'SELECT 1 FROM customers WHERE id = :id AND deleted_at IS NULL'
      );
      $customer->execute([':id' => (int)$customerId]);
      if (!$customer->fetchColumn()) {
        throw new OrderValidationException('Choisissez un client actif.', 'customer_id');
      }

      $order = $this->pdo->prepare(
        "INSERT INTO orders(customer_id, user_id, statut)
         VALUES(:customer_id, :user_id, 'draft')"
      );
      $order->execute([
        ':customer_id' => (int)$customerId,
        ':user_id' => (int)$userId,
      ]);
      $orderId = (int)$this->pdo->lastInsertId();

      $productQuery = $this->pdo->prepare(
        'SELECT nom, prix
         FROM products
         WHERE id = :id AND deleted_at IS NULL'
      );
      $lineInsert = $this->pdo->prepare(
        'INSERT INTO order_lines(order_id, product_id, quantite, prix_unitaire)
         VALUES(:order_id, :product_id, :quantity, :unit_price)'
      );

      foreach ($quantities as $productId => $quantity) {
        $productQuery->execute([':id' => $productId]);
        $product = $productQuery->fetch();
        if (!$product) {
          throw new OrderValidationException('Ce produit n’est plus disponible.', 'product_id', $productId);
        }
        $lineInsert->execute([
          ':order_id' => $orderId,
          ':product_id' => $productId,
          ':quantity' => $quantity,
          ':unit_price' => (int)$product['prix'],
        ]);
      }

      $this->pdo->commit();
      return $orderId;
    } catch (Throwable $error) {
      if ($this->pdo->inTransaction()) {
        $this->pdo->rollBack();
      }
      throw $error;
    }
  }

  public function updateDraftOrder($orderId, $userId, $isAdministrator, $customerId, array $lines) {
    $quantities = [];
    foreach ($lines as $line) {
      $productId = filter_var($line['product_id'] ?? null, FILTER_VALIDATE_INT);
      $quantity = filter_var($line['quantite'] ?? null, FILTER_VALIDATE_INT);
      if ($productId === false || $productId < 1 || $quantity === false || $quantity < 1) {
        throw new InvalidArgumentException('Les articles de la commande sont invalides.');
      }
      if ($quantity > PHP_INT_MAX - ($quantities[$productId] ?? 0)) {
        throw new InvalidArgumentException('La quantité demandée est trop élevée.');
      }
      $quantities[$productId] = ($quantities[$productId] ?? 0) + $quantity;
    }
    if (!$quantities) {
      throw new InvalidArgumentException('Ajoutez au moins un article à la commande.');
    }

    $this->pdo->beginTransaction();
    try {
      $orderQuery = $this->pdo->prepare(
        'SELECT user_id FROM orders
         WHERE id = :id AND statut = :status AND deleted_at IS NULL'
      );
      $orderQuery->execute([':id' => (int)$orderId, ':status' => 'draft']);
      $ownerId = $orderQuery->fetchColumn();
      if ($ownerId === false) {
        throw new OutOfBoundsException('Cette commande n’existe plus ou n’est plus modifiable.');
      }
      if (!$isAdministrator && (int)$ownerId !== (int)$userId) {
        throw new OutOfBoundsException('Vous ne pouvez modifier que vos propres commandes.');
      }

      $customer = $this->pdo->prepare(
        'SELECT 1 FROM customers WHERE id = :id AND deleted_at IS NULL'
      );
      $customer->execute([':id' => (int)$customerId]);
      if (!$customer->fetchColumn()) {
        throw new OrderValidationException('Choisissez un client actif.', 'customer_id');
      }

      $productQuery = $this->pdo->prepare(
        'SELECT nom, prix FROM products WHERE id = :id AND deleted_at IS NULL'
      );
      $preparedLines = [];
      foreach ($quantities as $productId => $quantity) {
        $productQuery->execute([':id' => $productId]);
        $product = $productQuery->fetch();
        if (!$product) {
          throw new OrderValidationException('Ce produit n’est plus disponible.', 'product_id', $productId);
        }
        $preparedLines[] = [
          'product_id' => $productId,
          'quantite' => $quantity,
          'prix_unitaire' => (int)$product['prix'],
        ];
      }

      $updateOrder = $this->pdo->prepare(
        'UPDATE orders SET customer_id = :customer_id
         WHERE id = :id AND statut = :status AND deleted_at IS NULL'
      );
      $updateOrder->execute([
        ':customer_id' => (int)$customerId,
        ':id' => (int)$orderId,
        ':status' => 'draft',
      ]);
      if ($updateOrder->rowCount() !== 1) {
        throw new DomainException('Cette commande a changé. Rechargez la page.');
      }

      $deleteLines = $this->pdo->prepare('DELETE FROM order_lines WHERE order_id = :order_id');
      $deleteLines->execute([':order_id' => (int)$orderId]);
      $insertLine = $this->pdo->prepare(
        'INSERT INTO order_lines(order_id, product_id, quantite, prix_unitaire)
         VALUES(:order_id, :product_id, :quantity, :unit_price)'
      );
      foreach ($preparedLines as $line) {
        $insertLine->execute([
          ':order_id' => (int)$orderId,
          ':product_id' => $line['product_id'],
          ':quantity' => $line['quantite'],
          ':unit_price' => $line['prix_unitaire'],
        ]);
      }

      $this->pdo->commit();
      return true;
    } catch (Throwable $error) {
      if ($this->pdo->inTransaction()) {
        $this->pdo->rollBack();
      }
      throw $error;
    }
  }

  public function changeOrderStatus($orderId, $newStatus) {
    $transitions = [
      'draft' => ['validated', 'cancelled'],
      'validated' => ['delivered', 'cancelled'],
      'delivered' => [],
      'cancelled' => [],
    ];
    if (!isset($transitions[$newStatus])) {
      throw new InvalidArgumentException('Statut de commande invalide.');
    }

    $this->pdo->beginTransaction();
    try {
      $orderQuery = $this->pdo->prepare(
        'SELECT statut FROM orders WHERE id = :id AND deleted_at IS NULL'
      );
      $orderQuery->execute([':id' => (int)$orderId]);
      $currentStatus = $orderQuery->fetchColumn();
      if ($currentStatus === false) {
        $this->pdo->rollBack();
        return false;
      }

      if (!in_array($newStatus, $transitions[$currentStatus] ?? [], true)) {
        throw new DomainException('Ce changement de statut n’est pas autorisé.');
      }

      if ($currentStatus === 'draft' && $newStatus === 'validated') {
        $this->adjustOrderStock($orderId, false);
      } elseif ($currentStatus === 'validated' && $newStatus === 'cancelled') {
        $this->adjustOrderStock($orderId, true);
      }

      $update = $this->pdo->prepare(
        'UPDATE orders SET statut = :status
         WHERE id = :id AND statut = :current_status AND deleted_at IS NULL'
      );
      $update->execute([
        ':status' => $newStatus,
        ':id' => (int)$orderId,
        ':current_status' => $currentStatus,
      ]);
      if ($update->rowCount() !== 1) {
        throw new DomainException('Le statut de cette commande a changé. Rechargez la page.');
      }

      $this->pdo->commit();
      return true;
    } catch (Throwable $error) {
      if ($this->pdo->inTransaction()) {
        $this->pdo->rollBack();
      }
      throw $error;
    }
  }

  private function adjustOrderStock($orderId, $restore) {
    $statement = $this->pdo->prepare(
      'SELECT ol.product_id, SUM(ol.quantite) AS quantite, p.nom, p.deleted_at
       FROM order_lines ol
       JOIN products p ON p.id = ol.product_id
       WHERE ol.order_id = :order_id
       GROUP BY ol.product_id, p.nom, p.deleted_at'
    );
    $statement->execute([':order_id' => (int)$orderId]);
    $lines = $statement->fetchAll();
    if (!$lines) {
      throw new DomainException('Une commande sans article ne peut pas changer de statut.');
    }

    $decrement = $this->pdo->prepare(
      'UPDATE products SET stock = stock - :quantity
       WHERE id = :id AND deleted_at IS NULL AND stock >= :quantity'
    );
    $increment = $this->pdo->prepare(
      'UPDATE products SET stock = stock + :quantity
       WHERE id = :id AND stock <= :max_stock'
    );

    foreach ($lines as $line) {
      $quantity = filter_var($line['quantite'], FILTER_VALIDATE_INT);
      if ($quantity === false || $quantity < 1) {
        throw new RuntimeException('La quantité enregistrée dans une commande est invalide.');
      }

      if ($restore) {
        $increment->bindValue(':quantity', $quantity, PDO::PARAM_INT);
        $increment->bindValue(':id', (int)$line['product_id'], PDO::PARAM_INT);
        $increment->bindValue(':max_stock', PHP_INT_MAX - $quantity, PDO::PARAM_INT);
        $increment->execute();
        if ($increment->rowCount() !== 1) {
          throw new RuntimeException('Impossible de restituer le stock de « ' . $line['nom'] . ' » sans dépasser sa limite.');
        }
      } else {
        if ($line['deleted_at'] !== null) {
          throw new OrderValidationException(
            'Ce produit a été archivé et ne peut pas être validé.',
            'product_id',
            (int)$line['product_id']
          );
        }
        $decrement->execute([
          ':id' => (int)$line['product_id'],
          ':quantity' => $quantity,
        ]);
        if ($decrement->rowCount() !== 1) {
          $stockQuery = $this->pdo->prepare('SELECT stock FROM products WHERE id = :id');
          $stockQuery->execute([':id' => (int)$line['product_id']]);
          $stock = $stockQuery->fetchColumn();
          throw new OrderValidationException(
            'Stock insuffisant pour « ' . $line['nom'] . ' » (disponible : ' . (int)$stock . ').',
            'product_id',
            (int)$line['product_id']
          );
        }
      }
    }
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
        'select' => 'p.id, p.nom, p.description, c.nom AS category_name, p.prix, p.stock',
        'search' => ['p.nom', 'p.description', 'c.nom'],
        'sorts' => ['id' => 'p.id', 'nom' => 'p.nom', 'category' => 'category_name', 'prix' => 'p.prix', 'stock' => 'p.stock'],
        'columns' => [
          ['key' => 'nom', 'label' => 'Produit'],
          ['key' => 'category_name', 'label' => 'Catégorie'],
          ['key' => 'prix', 'label' => 'Prix'],
          ['key' => 'stock', 'label' => 'Stock'],
        ],
        'filter' => 'category',
      ],
      'commandes' => [
        'from' => 'orders o JOIN customers c ON c.id = o.customer_id JOIN users u ON u.id = o.user_id LEFT JOIN order_lines ol ON ol.order_id = o.id',
        'select' => "o.id, c.nom AS customer_name, o.statut, o.created_at, COALESCE(SUM(ol.quantite * ol.prix_unitaire), 0) AS montant_total",
        'search' => ['CAST(o.id AS TEXT)', 'c.nom', "CASE o.statut WHEN 'draft' THEN 'Brouillon' WHEN 'validated' THEN 'Validée' WHEN 'delivered' THEN 'Livrée' ELSE 'Annulée' END", "u.prenom || ' ' || u.nom"],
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

    if ($type === 'commandes' && !empty($filters['date_from'])) {
      $conditions[] = 'o.created_at >= :date_from';
      $parameters[':date_from'] = $filters['date_from'];
    }

    if ($type === 'commandes' && !empty($filters['date_to'])) {
      $endDate = DateTime::createFromFormat('!Y-m-d', $filters['date_to']);
      $dateErrors = DateTime::getLastErrors();
      if (
        !$endDate
        || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
        || $endDate->format('Y-m-d') !== $filters['date_to']
      ) {
        throw new InvalidArgumentException('La date de fin est invalide.');
      }

      $conditions[] = 'o.created_at < :date_to_exclusive';
      $parameters[':date_to_exclusive'] = $endDate->modify('+1 day')->format('Y-m-d');
    }

    if ($type === 'clients') {
      $conditions[] = 'c.deleted_at IS NULL';
    } elseif ($type === 'produits') {
      $conditions[] = 'p.deleted_at IS NULL';
    } elseif ($type === 'commandes') {
      $conditions[] = 'o.deleted_at IS NULL';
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

  public function archive($type, $id, $userId) {
    $tables = ['clients' => 'customers', 'produits' => 'products', 'commandes' => 'orders'];
    if (!isset($tables[$type])) {
      throw new InvalidArgumentException('Type d’archive inconnu.');
    }

    $this->pdo->beginTransaction();
    try {
      $snapshot = $this->snapshot($type, $id);
      if ($snapshot === null) {
        $this->pdo->rollBack();
        return false;
      }

      $snapshotJson = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
      if ($snapshotJson === false) {
        throw new RuntimeException('Impossible d’archiver les données : ' . json_last_error_msg());
      }

      $archive = $this->pdo->prepare(
        'INSERT INTO deleted_records (entity_type, entity_id, snapshot_json, deleted_by)
         VALUES (:entity_type, :entity_id, :snapshot_json, :deleted_by)'
      );
      $archive->execute([
        ':entity_type' => $type,
        ':entity_id' => (int)$id,
        ':snapshot_json' => $snapshotJson,
        ':deleted_by' => (int)$userId,
      ]);

      $update = $this->pdo->prepare(
        'UPDATE ' . $tables[$type] . ' SET deleted_at = CURRENT_TIMESTAMP
         WHERE id = :id AND deleted_at IS NULL'
      );
      $update->execute([':id' => (int)$id]);
      if ($update->rowCount() !== 1) {
        throw new RuntimeException('Cet élément a déjà été supprimé.');
      }

      $this->pdo->commit();
      return true;
    } catch (Throwable $error) {
      if ($this->pdo->inTransaction()) {
        $this->pdo->rollBack();
      }
      throw $error;
    }
  }

  public function deletedRecords() {
    $records = $this->pdo->query(
      "SELECT d.id, d.entity_type, d.entity_id, d.snapshot_json, d.deleted_at,
              u.prenom || ' ' || u.nom AS deleted_by_name
       FROM deleted_records d
       LEFT JOIN users u ON u.id = d.deleted_by
       ORDER BY d.deleted_at DESC, d.id DESC"
    )->fetchAll();

    foreach ($records as &$record) {
      $record['snapshot'] = json_decode($record['snapshot_json'], true);
      if (!is_array($record['snapshot'])) {
        throw new RuntimeException('Une archive contient des données JSON invalides.');
      }
      unset($record['snapshot_json']);
    }
    unset($record);

    return $records;
  }

  private function snapshot($type, $id) {
    $queries = [
      'clients' => [
        'record' => 'SELECT id, nom, telephone, adresse, created_at FROM customers
                     WHERE id = :id AND deleted_at IS NULL',
        'related' => 'SELECT id, statut, created_at FROM orders WHERE customer_id = :id ORDER BY id',
      ],
      'produits' => [
        'record' => 'SELECT p.id, p.nom, p.description, p.prix, p.stock, c.nom AS category_name
                     FROM products p JOIN categories c ON c.id = p.category_id
                     WHERE p.id = :id AND p.deleted_at IS NULL',
        'related' => 'SELECT ol.order_id, ol.quantite, ol.prix_unitaire
                      FROM order_lines ol WHERE ol.product_id = :id ORDER BY ol.id',
      ],
      'commandes' => [
        'record' => 'SELECT o.id, o.customer_id, c.nom AS customer_name, o.user_id,
                            o.statut, o.created_at
                     FROM orders o JOIN customers c ON c.id = o.customer_id
                     WHERE o.id = :id AND o.deleted_at IS NULL',
        'related' => 'SELECT ol.id, ol.product_id, p.nom AS product_name,
                             ol.quantite, ol.prix_unitaire
                      FROM order_lines ol JOIN products p ON p.id = ol.product_id
                      WHERE ol.order_id = :id ORDER BY ol.id',
      ],
    ];

    if (!isset($queries[$type])) {
      throw new InvalidArgumentException('Type de suppression inconnu.');
    }

    $recordQuery = $this->pdo->prepare($queries[$type]['record']);
    $recordQuery->execute([':id' => (int)$id]);
    $record = $recordQuery->fetch();
    if (!$record) {
      return null;
    }

    $relatedQuery = $this->pdo->prepare($queries[$type]['related']);
    $relatedQuery->execute([':id' => (int)$id]);
    $record['related_records'] = $relatedQuery->fetchAll();

    return $record;
  }
}
