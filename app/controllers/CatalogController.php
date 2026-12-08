<?php
class CatalogController {
  private static $pages = [
    'clients' => ['title' => 'Clients', 'description' => 'Retrouvez et filtrez les clients enregistrés.'],
    'produits' => ['title' => 'Produits', 'description' => 'Consultez les produits et leurs catégories.'],
    'commandes' => ['title' => 'Commandes', 'description' => 'Suivez les commandes et leur montant total.'],
  ];

  public static function index($type) {
    $user = $type === 'produits' ? current_user() : require_login();
    $request = Flight::request();
    $pageInfo = self::$pages[$type];

    $search = self::queryString($request->query->search);
    $sort = self::queryString($request->query->sort);
    $direction = self::queryString($request->query->direction) === 'desc' ? 'desc' : 'asc';
    $page = filter_var($request->query->page, FILTER_VALIDATE_INT);
    $page = $page !== false && $page > 0 ? $page : 1;
    $contact = self::queryString($request->query->contact);
    if (!in_array($contact, ['', 'with', 'without'], true)) $contact = '';
    $category = filter_var($request->query->category, FILTER_VALIDATE_INT);
    $category = $category !== false && $category > 0 ? (string)$category : '';
    $status = self::queryString($request->query->status);
    if (!in_array($status, ['', 'draft', 'validated', 'delivered', 'cancelled'], true)) $status = '';

    $filters = [
      'search' => $search,
      'contact' => $contact,
      'category' => $category,
      'status' => $status,
    ];
    $repository = new CatalogRepository(Flight::db());
    $perPage = 10;
    $result = $repository->list($type, $filters, $sort, $direction, $page, $perPage);
    $page = $result['page'];
    $canDelete = $user && in_array($user['role'], ['gestionnaire', 'administrateur'], true);

    Flight::render('lists/index', [
      'user' => $user,
      'activePath' => '/' . $type,
      'type' => $type,
      'title' => $pageInfo['title'],
      'description' => $pageInfo['description'],
      'filters' => $filters,
      'result' => $result,
      'page' => $page,
      'perPage' => $perPage,
      'categories' => $type === 'produits' ? $repository->categories() : [],
      'statuses' => ['draft' => 'Brouillon', 'validated' => 'Validée', 'delivered' => 'Livrée', 'cancelled' => 'Annulée'],
      'canDelete' => $canDelete,
      'canManageProducts' => $type === 'produits' && $canDelete,
      'deleted' => self::queryString($request->query->supprime) === '1',
    ]);
  }

  public static function detail($type, $id) {
    $user = $type === 'produits' ? current_user() : require_login();
    $id = filter_var($id, FILTER_VALIDATE_INT);
    if (!$id || $id < 1 || !in_array($type, ['produits', 'commandes'], true)) {
      Flight::response()->status(404);
      Flight::render('errors/404', ['user' => $user]);
      return;
    }

    $repository = new CatalogRepository(Flight::db());
    if ($type === 'produits') {
      $detail = $repository->findProduct($id);
      $items = [];
    } else {
      $detail = $repository->findOrder($id);
      $items = $detail ? $repository->findOrderLines($id) : [];
    }

    if (!$detail) {
      Flight::response()->status(404);
      Flight::render('errors/404', ['user' => $user]);
      return;
    }

    Flight::render('lists/detail', [
      'user' => $user,
      'activePath' => '/' . $type,
      'type' => $type,
      'detail' => $detail,
      'items' => $items,
      'canManageProducts' => $type === 'produits' && $user
        && in_array($user['role'], ['gestionnaire', 'administrateur'], true),
      'saved' => self::queryString(Flight::request()->query->enregistre) === '1',
      'created' => self::queryString(Flight::request()->query->cree) === '1',
      'orderUpdated' => self::queryString(Flight::request()->query->modifie) === '1',
      'statusChanged' => self::queryString(Flight::request()->query->statut) === 'modifie',
      'statusError' => $type === 'commandes' ? self::takeOrderStatusError() : '',
      'statusErrorProductId' => $type === 'commandes' ? self::takeOrderStatusErrorProductId() : null,
      'isAdministrator' => $user && $user['role'] === 'administrateur',
      'canEditOrder' => $type === 'commandes' && $detail['statut'] === 'draft' && $user
        && ($user['role'] === 'administrateur' || (int)$detail['creator_id'] === (int)$user['id']),
      'canManageOrderStatus' => $type === 'commandes' && $user
        && in_array($user['role'], ['gestionnaire', 'administrateur'], true),
    ]);
  }

  public static function newProduct() {
    $user = require_login(['gestionnaire', 'administrateur']);
    self::renderProductForm($user, [
      'category_id' => '',
      'nom' => '',
      'description' => '',
      'prix' => '',
      'stock' => '0',
    ], [], null);
  }

  public static function editProduct($id) {
    $user = require_login(['gestionnaire', 'administrateur']);
    $product = (new CatalogRepository(Flight::db()))->findProduct($id);
    if (!$product) {
      Flight::response()->status(404);
      Flight::render('errors/404', ['user' => $user]);
      return;
    }

    self::renderProductForm($user, $product, [], (int)$product['id']);
  }

  public static function newOrder() {
    $user = require_login();
    self::renderOrderForm($user, [
      'customer_id' => '',
      'lines' => [['product_id' => '', 'quantite' => '1']],
    ], [], null);
  }

  public static function saveOrder() {
    $user = require_login();
    csrf_check();

    $input = self::orderInput(Flight::request());
    $repository = new CatalogRepository(Flight::db());
    if (!$input['errors']) {
      try {
        $orderId = $repository->createOrder($input['customerId'], $user['id'], $input['lines']);
        Flight::redirect('/commandes/' . $orderId . '?cree=1');
        return;
      } catch (OrderValidationException $error) {
        self::attachOrderValidationError($input, $error);
      } catch (DomainException $error) {
        $input['errors']['global'] = $error->getMessage();
      } catch (InvalidArgumentException $error) {
        $input['errors']['global'] = $error->getMessage();
      }
    }

    Flight::response()->status(422);
    self::renderOrderForm($user, $input['values'], $input['errors'], null);
  }

  public static function editOrder($id) {
    $user = require_login();
    $orderId = filter_var($id, FILTER_VALIDATE_INT);
    if (!$orderId || $orderId < 1) {
      Flight::response()->status(404);
      Flight::render('errors/404', ['user' => $user]);
      return;
    }

    $repository = new CatalogRepository(Flight::db());
    $order = $repository->findOrder($orderId);
    if (!$order || $order['statut'] !== 'draft'
      || ($user['role'] !== 'administrateur' && (int)$order['creator_id'] !== (int)$user['id'])) {
      Flight::response()->status(404);
      Flight::render('errors/404', ['user' => $user]);
      return;
    }

    $lines = [];
    foreach ($repository->findOrderLines($orderId) as $line) {
      $lines[] = [
        'product_id' => (string)$line['product_id'],
        'quantite' => (string)$line['quantite'],
      ];
    }
    self::renderOrderForm($user, [
      'customer_id' => (string)$order['customer_id'],
      'lines' => $lines ?: [['product_id' => '', 'quantite' => '1']],
    ], [], $orderId);
  }

  public static function updateOrder($id) {
    $user = require_login();
    csrf_check();

    $orderId = filter_var($id, FILTER_VALIDATE_INT);
    if (!$orderId || $orderId < 1) {
      Flight::response()->status(404);
      Flight::render('errors/404', ['user' => $user]);
      return;
    }

    $input = self::orderInput(Flight::request());
    $repository = new CatalogRepository(Flight::db());
    if (!$input['errors']) {
      try {
        $repository->updateDraftOrder(
          $orderId,
          $user['id'],
          $user['role'] === 'administrateur',
          $input['customerId'],
          $input['lines']
        );
        Flight::redirect('/commandes/' . $orderId . '?modifie=1');
        return;
      } catch (OrderValidationException $error) {
        self::attachOrderValidationError($input, $error);
      } catch (DomainException $error) {
        $input['errors']['global'] = $error->getMessage();
      } catch (OutOfBoundsException $error) {
        Flight::response()->status(404);
        Flight::render('errors/404', ['user' => $user]);
        return;
      } catch (InvalidArgumentException $error) {
        $input['errors']['global'] = $error->getMessage();
      }
    }

    Flight::response()->status(422);
    self::renderOrderForm($user, $input['values'], $input['errors'], $orderId);
  }

  private static function orderInput($request) {
    $customerValue = self::queryString($request->data->customer_id);
    $customerId = filter_var($customerValue, FILTER_VALIDATE_INT);
    $rawLines = isset($_POST['lines']) && is_array($_POST['lines']) ? $_POST['lines'] : [];
    $values = ['customer_id' => $customerValue, 'lines' => []];
    $errors = [];
    $lines = [];

    if (count($rawLines) > 50) {
      $errors['global'] = 'Une commande ne peut pas dépasser 50 lignes.';
      $rawLines = array_slice($rawLines, 0, 50, true);
    }

    foreach ($rawLines as $index => $line) {
      if (!is_array($line)) {
        $errors['global'] = 'Les lignes de commande envoyées sont invalides.';
        continue;
      }
      $productValue = self::queryString($line['product_id'] ?? '');
      $quantityValue = self::queryString($line['quantite'] ?? '');
      $values['lines'][$index] = ['product_id' => $productValue, 'quantite' => $quantityValue];
      if ($productValue === '') {
        continue;
      }

      $productId = filter_var($productValue, FILTER_VALIDATE_INT);
      $quantity = filter_var($quantityValue, FILTER_VALIDATE_INT);
      if ($productId === false || $productId < 1) {
        $errors['lines'][$index]['product_id'] = 'Choisissez un produit valide.';
        continue;
      }
      if ($quantity === false || $quantity < 1) {
        $errors['lines'][$index]['quantite'] = 'La quantité doit être un entier supérieur à zéro.';
        continue;
      }
      $lines[] = ['product_id' => $productId, 'quantite' => $quantity];
    }

    if (!$lines) {
      if (!$values['lines']) {
        $values['lines'][0] = ['product_id' => '', 'quantite' => '1'];
      }
      $firstLine = array_key_first($values['lines']);
      $errors['lines'][$firstLine]['product_id'] = 'Ajoutez au moins un article à la commande.';
    }
    if ($customerId === false || $customerId < 1) {
      $errors['customer_id'] = 'Choisissez un client valide.';
    }

    return ['customerId' => $customerId, 'values' => $values, 'errors' => $errors, 'lines' => $lines];
  }

  private static function attachOrderValidationError(array &$input, OrderValidationException $error) {
    if ($error->field === 'customer_id') {
      $input['errors']['customer_id'] = $error->getMessage();
      return;
    }

    $matched = false;
    foreach ($input['values']['lines'] as $index => $line) {
      if ((int)$line['product_id'] === (int)$error->productId) {
        $input['errors']['lines'][$index]['product_id'] = $error->getMessage();
        $matched = true;
      }
    }
    if ($matched) return;

    $input['errors']['global'] = $error->getMessage();
  }

  public static function changeOrderStatus($id) {
    $user = require_login(['gestionnaire', 'administrateur']);
    csrf_check();

    $orderId = filter_var($id, FILTER_VALIDATE_INT);
    if (!$orderId || $orderId < 1) {
      Flight::response()->status(404);
      Flight::render('errors/404', ['user' => $user]);
      return;
    }

    $status = self::queryString(Flight::request()->data->statut);
    if (!in_array($status, ['validated', 'delivered', 'cancelled'], true)) {
      Flight::halt(400, 'Statut de commande invalide.');
      return;
    }
    if ($status === 'validated' && $user['role'] !== 'administrateur') {
      Flight::halt(403, 'Seul un administrateur peut valider une commande.');
      return;
    }

    $repository = new CatalogRepository(Flight::db());
    try {
      if (!$repository->changeOrderStatus($orderId, $status)) {
        Flight::response()->status(404);
        Flight::render('errors/404', ['user' => $user]);
        return;
      }
    } catch (OrderValidationException $error) {
      $_SESSION['order_status_error'] = $error->getMessage();
      $_SESSION['order_status_error_product_id'] = $error->productId;
      Flight::redirect('/commandes/' . $orderId);
      return;
    } catch (DomainException $error) {
      $_SESSION['order_status_error'] = $error->getMessage();
      unset($_SESSION['order_status_error_product_id']);
      Flight::redirect('/commandes/' . $orderId);
      return;
    }

    Flight::redirect('/commandes/' . $orderId . '?statut=modifie');
  }

  private static function takeOrderStatusError() {
    $error = $_SESSION['order_status_error'] ?? '';
    unset($_SESSION['order_status_error']);
    return is_string($error) ? $error : '';
  }

  private static function takeOrderStatusErrorProductId() {
    $productId = $_SESSION['order_status_error_product_id'] ?? null;
    unset($_SESSION['order_status_error_product_id']);
    return filter_var($productId, FILTER_VALIDATE_INT) ?: null;
  }

  private static function renderOrderForm($user, array $values, array $errors, $orderId) {
    $repository = new CatalogRepository(Flight::db());
    Flight::render('orders/form', [
      'user' => $user,
      'activePath' => '/commandes',
      'values' => $values,
      'errors' => $errors,
      'orderId' => $orderId,
      'customers' => $repository->orderCustomers(),
      'products' => $repository->orderProducts(),
    ]);
  }

  public static function saveProduct($id = null) {
    $user = require_login(['gestionnaire', 'administrateur']);
    csrf_check();

    $request = Flight::request();
    $values = [
      'category_id' => self::queryString($request->data->category_id),
      'nom' => trim(self::queryString($request->data->nom)),
      'description' => trim(self::queryString($request->data->description)),
      'prix' => self::queryString($request->data->prix),
      'stock' => self::queryString($request->data->stock),
    ];
    $errors = [];
    $categoryId = filter_var($values['category_id'], FILTER_VALIDATE_INT);
    $price = filter_var($values['prix'], FILTER_VALIDATE_INT);
    $stock = filter_var($values['stock'], FILTER_VALIDATE_INT);

    if ($values['nom'] === '' || mb_strlen($values['nom']) > 120) {
      $errors['nom'] = 'Le nom est obligatoire et ne doit pas dépasser 120 caractères.';
    }
    if (mb_strlen($values['description']) > 2000) {
      $errors['description'] = 'La description ne doit pas dépasser 2 000 caractères.';
    }
    if ($price === false || $price < 0) {
      $errors['prix'] = 'Le prix doit être un nombre entier positif ou nul.';
    }
    if ($stock === false || $stock < 0) {
      $errors['stock'] = 'Le stock doit être un nombre entier positif ou nul.';
    }

    $repository = new CatalogRepository(Flight::db());
    if ($categoryId === false || $categoryId < 1 || !$repository->categoryExists($categoryId)) {
      $errors['category_id'] = 'Choisissez une catégorie valide.';
    }

    $productId = $id === null ? null : filter_var($id, FILTER_VALIDATE_INT);
    if ($id !== null && (!$productId || $productId < 1 || !$repository->findProduct($productId))) {
      Flight::response()->status(404);
      Flight::render('errors/404', ['user' => $user]);
      return;
    }

    if ($errors) {
      Flight::response()->status(422);
      self::renderProductForm($user, $values, $errors, $productId ?: null);
      return;
    }

    $product = [
      'category_id' => $categoryId,
      'nom' => $values['nom'],
      'description' => $values['description'],
      'prix' => $price,
      'stock' => $stock,
    ];
    if ($productId === null) {
      $productId = $repository->createProduct($product);
    } elseif (!$repository->updateProduct($productId, $product)) {
      Flight::response()->status(404);
      Flight::render('errors/404', ['user' => $user]);
      return;
    }

    Flight::redirect('/produits/' . $productId . '?enregistre=1');
  }

  private static function renderProductForm($user, array $values, array $errors, $id) {
    Flight::render('products/form', [
      'user' => $user,
      'activePath' => '/produits',
      'values' => $values,
      'errors' => $errors,
      'productId' => $id,
      'categories' => (new CatalogRepository(Flight::db()))->categories(),
    ]);
  }

  public static function delete($type, $id) {
    $user = require_login(['gestionnaire', 'administrateur']);
    csrf_check();

    $id = filter_var($id, FILTER_VALIDATE_INT);
    if (!$id || $id < 1 || !in_array($type, ['clients', 'produits', 'commandes'], true)) {
      Flight::response()->status(404);
      Flight::render('errors/404', ['user' => $user]);
      return;
    }

    $repository = new CatalogRepository(Flight::db());
    if (!$repository->archive($type, $id, $user['id'])) {
      Flight::response()->status(404);
      Flight::render('errors/404', ['user' => $user]);
      return;
    }

    Flight::redirect('/' . $type . '?supprime=1');
  }

  public static function archive() {
    $user = require_login(['gestionnaire', 'administrateur']);
    $records = (new CatalogRepository(Flight::db()))->deletedRecords();
    Flight::render('admin/archive', [
      'user' => $user,
      'activePath' => '/admin/archive',
      'records' => $records,
      'entityLabels' => ['clients' => 'Client', 'produits' => 'Produit', 'commandes' => 'Commande'],
    ]);
  }

  private static function queryString($value) {
    return is_string($value) || is_numeric($value) ? trim((string)$value) : '';
  }
}
