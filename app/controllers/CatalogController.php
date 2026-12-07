<?php
class CatalogController {
  private static $pages = [
    'clients' => ['title' => 'Clients', 'description' => 'Retrouvez et filtrez les clients enregistrés.'],
    'produits' => ['title' => 'Produits', 'description' => 'Consultez les produits et leurs catégories.'],
    'commandes' => ['title' => 'Commandes', 'description' => 'Suivez les commandes et leur montant total.'],
  ];

  public static function index($type) {
    $user = require_login();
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
    if (!in_array($status, ['', 'en_cours', 'payee', 'annulee'], true)) $status = '';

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

    Flight::render('lists/index', [
      'user' => $user,
      'activePath' => '/' . $type,
      'type' => $type,
      'canManage' => $user['role'] === 'administrateur',
      'title' => $pageInfo['title'],
      'description' => $pageInfo['description'],
      'filters' => $filters,
      'result' => $result,
      'page' => $page,
      'perPage' => $perPage,
      'categories' => $type === 'produits' ? $repository->categories() : [],
      'statuses' => ['en_cours' => 'En cours', 'payee' => 'Payée', 'annulee' => 'Annulée'],
    ]);
  }

  public static function detail($type, $id) {
    $user = require_login();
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
      'canManage' => $user['role'] === 'administrateur',
      'detail' => $detail,
      'items' => $items,
    ]);
  }

  public static function productForm($id = null) {
    $user = require_login(['administrateur']);
    $repository = new CatalogRepository(Flight::db());
    $editing = $id !== null;
    $values = ['nom' => '', 'category_id' => '', 'prix' => ''];
    if ($editing) {
      $product = $repository->findProduct($id);
      if (!$product) {
        Flight::response()->status(404);
        Flight::render('errors/404', ['user' => $user]);
        return;
      }
      $values = $product;
    }
    self::renderProductForm($user, $repository, $editing ? 'edit' : 'create', $id, $values, [], self::newSubmissionToken(self::productAction($id)));
  }

  public static function saveProduct($id = null) {
    csrf_check();
    $user = require_login(['administrateur']);
    $repository = new CatalogRepository(Flight::db());
    $editing = $id !== null;
    $action = self::productAction($id);
    $token = self::submittedToken(Flight::request()->data->submission_token);
    if (!self::acceptSubmissionToken($token, $action)) return;

    $result = CatalogValidator::validateProduct([
      'nom' => Flight::request()->data->nom,
      'category_id' => Flight::request()->data->category_id,
      'prix' => Flight::request()->data->prix,
    ], $repository);
    if (!$result['ok']) {
      self::renderProductForm($user, $repository, $editing ? 'edit' : 'create', $id, $result['values'], $result['errors'], $token);
      return;
    }

    if ($editing) {
      $repository->updateProduct($id, $result['values']);
      $productId = (int)$id;
    } else {
      $productId = $repository->createProduct($result['values']);
    }
    $redirect = '/produits/' . $productId;
    self::completeSubmissionToken($token, $redirect, $action);
    Flight::redirect($redirect);
  }

  public static function orderForm($id = null) {
    $user = require_login(['administrateur']);
    $repository = new CatalogRepository(Flight::db());
    $editing = $id !== null;
    $values = ['customer_id' => '', 'statut' => 'en_cours', 'lines' => [['product_id' => '', 'quantity' => '1']]];
    if ($editing) {
      $order = $repository->findOrder($id);
      if (!$order) {
        Flight::response()->status(404);
        Flight::render('errors/404', ['user' => $user]);
        return;
      }
      $values = [
        'customer_id' => $order['customer_id'],
        'statut' => $order['statut'],
        'lines' => array_map(function ($line) {
          return ['product_id' => $line['product_id'], 'quantity' => $line['quantite']];
        }, $repository->findOrderLines($id)),
      ];
      if (!$values['lines']) $values['lines'] = [['product_id' => '', 'quantity' => '1']];
    }
    self::renderOrderForm($user, $repository, $editing ? 'edit' : 'create', $id, $values, [], self::newSubmissionToken(self::orderAction($id)));
  }

  public static function saveOrder($id = null) {
    csrf_check();
    $user = require_login(['administrateur']);
    $repository = new CatalogRepository(Flight::db());
    $editing = $id !== null;
    $action = self::orderAction($id);
    $request = Flight::request();
    $token = self::submittedToken($request->data->submission_token);
    if (!self::acceptSubmissionToken($token, $action)) return;

    $result = CatalogValidator::validateOrder([
      'customer_id' => $request->data->customer_id,
      'statut' => $request->data->statut,
      'product_ids' => $request->data->product_ids,
      'quantities' => $request->data->quantities,
    ], $repository);
    if (!$result['ok']) {
      self::renderOrderForm($user, $repository, $editing ? 'edit' : 'create', $id, $result['values'], $result['errors'], $token);
      return;
    }

    if ($editing) {
      $repository->updateOrder($id, $result['data']);
      $orderId = (int)$id;
    } else {
      $orderId = $repository->createOrder($result['data'], $user['id']);
    }
    $redirect = '/commandes/' . $orderId;
    self::completeSubmissionToken($token, $redirect, $action);
    Flight::redirect($redirect);
  }

  private static function renderProductForm($user, CatalogRepository $repository, $mode, $id, array $values, array $errors, $token) {
    $errors += ['nom' => '', 'category_id' => '', 'prix' => ''];
    Flight::render('lists/product-form', [
      'user' => $user,
      'activePath' => '/produits',
      'mode' => $mode,
      'id' => $id,
      'values' => $values,
      'errors' => $errors,
      'categories' => $repository->categories(),
      'submissionToken' => $token,
    ]);
  }

  private static function renderOrderForm($user, CatalogRepository $repository, $mode, $id, array $values, array $errors, $token) {
    $errors += ['customer_id' => '', 'statut' => '', 'items' => ''];
    Flight::render('lists/order-form', [
      'user' => $user,
      'activePath' => '/commandes',
      'mode' => $mode,
      'id' => $id,
      'values' => $values,
      'errors' => $errors,
      'customers' => $repository->customers(),
      'products' => $repository->products(),
      'submissionToken' => $token,
    ]);
  }

  private static function productAction($id) {
    return $id === null ? 'product:create' : 'product:update:' . (int)$id;
  }

  private static function orderAction($id) {
    return $id === null ? 'order:create' : 'order:update:' . (int)$id;
  }

  private static function newSubmissionToken($action) {
    self::pruneSubmissionTokens();
    $token = bin2hex(random_bytes(32));
    $_SESSION['pending_submissions'][$token] = ['action' => $action, 'created_at' => time()];
    return $token;
  }

  private static function submittedToken($value) {
    return is_string($value) ? $value : '';
  }

  private static function acceptSubmissionToken($token, $action) {
    self::pruneSubmissionTokens();
    if (isset($_SESSION['completed_submissions'][$token])) {
      if ($_SESSION['completed_submissions'][$token]['action'] !== $action) Flight::halt(409, 'Ce formulaire a déjà été envoyé.');
      Flight::redirect($_SESSION['completed_submissions'][$token]['redirect']);
      return false;
    }
    $pending = $_SESSION['pending_submissions'][$token] ?? null;
    if (!$pending || $pending['action'] !== $action) Flight::halt(409, 'Ce formulaire a expiré ou a déjà été envoyé.');
    return true;
  }

  private static function completeSubmissionToken($token, $redirect, $action) {
    unset($_SESSION['pending_submissions'][$token]);
    $_SESSION['completed_submissions'][$token] = ['action' => $action, 'redirect' => $redirect, 'created_at' => time()];
  }

  private static function pruneSubmissionTokens() {
    $expiration = time() - 3600;
    foreach (['pending_submissions', 'completed_submissions'] as $key) {
      foreach ($_SESSION[$key] ?? [] as $token => $submission) {
        if (($submission['created_at'] ?? 0) < $expiration) unset($_SESSION[$key][$token]);
      }
    }
  }

  private static function queryString($value) {
    return is_string($value) || is_numeric($value) ? trim((string)$value) : '';
  }
}
