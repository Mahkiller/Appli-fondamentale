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

    $direction = self::queryString($request->query->direction) === 'desc'
        ? 'desc'
        : 'asc';

    $page = filter_var($request->query->page, FILTER_VALIDATE_INT);
    $page = $page !== false && $page > 0 ? $page : 1;

    // Filtre des clients
    $contact = self::queryString($request->query->contact);

    if (!in_array($contact, ['', 'with', 'without'], true)) {
        $contact = '';
    }

    // Filtre des produits
    $category = filter_var(
        $request->query->category,
        FILTER_VALIDATE_INT
    );

    $category = $category !== false && $category > 0
        ? (string)$category
        : '';

    // Filtre du statut des commandes
    $status = self::queryString($request->query->status);

    if (!in_array($status, ['', 'en_cours', 'payee', 'annulee'], true)) {
        $status = '';
    }

    // Filtres par date des commandes
    $dateFrom = self::validDate(
        self::queryString($request->query->date_from)
    );

    $dateTo = self::validDate(
        self::queryString($request->query->date_to)
    );

    // Vérifier que la date de début ne dépasse pas la date de fin
    if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
        $dateFrom = '';
        $dateTo = '';
    }

    // Regrouper tous les filtres
    $filters = [
        'search' => $search,
        'contact' => $contact,
        'category' => $category,
        'status' => $status,
        'date_from' => $dateFrom,
        'date_to' => $dateTo,
    ];

    $repository = new CatalogRepository(Flight::db());

    $perPage = 10;

    $result = $repository->list(
        $type,
        $filters,
        $sort,
        $direction,
        $page,
        $perPage
    );

    $page = $result['page'];

    $canDelete = $user && in_array(
        $user['role'],
        ['gestionnaire', 'administrateur'],
        true
    );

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
        'categories' => $type === 'produits'
            ? $repository->categories()
            : [],
        'statuses' => [
            'en_cours' => 'En cours',
            'payee' => 'Payée',
            'annulee' => 'Annulée'
        ],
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
      'activePath' => '/corbeille',
      'records' => $records,
      'entityLabels' => ['clients' => 'Client', 'produits' => 'Produit', 'commandes' => 'Commande'],
    ]);
  }

  public static function journal() {
    $user = require_login(['administrateur']);
    $records = (new CatalogRepository(Flight::db()))->recentActions();
    Flight::render('admin/journal', [
      'user' => $user,
      'activePath' => '/admin/journal',
      'records' => $records,
      'entityLabels' => ['clients' => 'Client', 'produits' => 'Produit', 'commandes' => 'Commande'],
      'actionLabels' => [
        'restauration' => 'Restauration',
        'suppression_definitive' => 'Suppression définitive',
      ],
    ]);
  }

  public static function restore($type, $id) {
    $user = require_login(['gestionnaire', 'administrateur']);
    csrf_check();

    $id = filter_var($id, FILTER_VALIDATE_INT);
    if (!$id || $id < 1 || !in_array($type, ['clients', 'produits', 'commandes'], true)) {
      Flight::response()->status(404);
      Flight::render('errors/404', ['user' => $user]);
      return;
    }

    $restored = (new CatalogRepository(Flight::db()))->restore($type, $id, $user['id']);
    if (!$restored) {
      Flight::response()->status(404);
      Flight::render('errors/404', ['user' => $user]);
      return;
    }

    Flight::redirect('/corbeille?restaure=1');
  }

  public static function permanentlyDelete($type, $id) {
    $user = require_login(['administrateur']);
    csrf_check();

    $id = filter_var($id, FILTER_VALIDATE_INT);
    if (!$id || $id < 1 || !in_array($type, ['clients', 'produits', 'commandes'], true)) {
      Flight::response()->status(404);
      Flight::render('errors/404', ['user' => $user]);
      return;
    }

    $result = (new CatalogRepository(Flight::db()))->permanentlyDelete($type, $id, $user['id']);
    if ($result === 'linked') {
      Flight::redirect('/corbeille?conserve=1');
      return;
    }
    if ($result !== 'deleted') {
      Flight::response()->status(404);
      Flight::render('errors/404', ['user' => $user]);
      return;
    }

    Flight::redirect('/corbeille?supprime-definitivement=1');
  }

  private static function queryString($value) {
    return is_string($value) || is_numeric($value) ? trim((string)$value) : '';
  }

  private static function validDate($value) {
    if ($value === '') {
      return '';
    }

    $date = DateTime::createFromFormat('!Y-m-d', $value);
    $errors = DateTime::getLastErrors();

    if (
      !$date
      || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
      || $date->format('Y-m-d') !== $value
    ) {
      return '';
    }

    return $value;
  }
}
