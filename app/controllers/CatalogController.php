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
      'statuses' => ['en_cours' => 'En cours', 'payee' => 'Payée', 'annulee' => 'Annulée'],
      'canDelete' => $canDelete,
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
