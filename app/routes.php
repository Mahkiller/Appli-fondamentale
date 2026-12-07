<?php
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/CatalogController.php';
require_once __DIR__ . '/services/CatalogValidator.php';
require_once __DIR__ . '/services/Validator.php';
require_once __DIR__ . '/services/UserService.php';
require_once __DIR__ . '/repositories/CatalogRepository.php';
require_once __DIR__ . '/repositories/UserRepository.php';

Flight::route('GET /register', ['AuthController', 'showRegister']);
Flight::route('POST /register', ['AuthController', 'postRegister']);
Flight::route('POST /api/validate/register', ['AuthController', 'validateRegisterAjax']);

Flight::route('GET /login', ['AuthController', 'showLogin']);
Flight::route('POST /login', ['AuthController', 'postLogin']);
Flight::route('POST /logout', ['AuthController', 'logout']);
Flight::route('GET /', ['AuthController', 'home']);
Flight::route('GET /admin/users', ['AuthController', 'users']);
Flight::route('POST /admin/users/role', ['AuthController', 'updateUserRole']);
Flight::route('GET /clients', function () { CatalogController::index('clients'); });
Flight::route('GET /produits/create', function () { CatalogController::productForm(); });
Flight::route('POST /produits/create', function () { CatalogController::saveProduct(); });
Flight::route('GET /produits/@id:[0-9]+/edit', function ($id) { CatalogController::productForm($id); });
Flight::route('POST /produits/@id:[0-9]+/edit', function ($id) { CatalogController::saveProduct($id); });
Flight::route('GET /produits/@id:[0-9]+', function ($id) { CatalogController::detail('produits', $id); });
Flight::route('GET /produits', function () { CatalogController::index('produits'); });
Flight::route('GET /commandes/create', function () { CatalogController::orderForm(); });
Flight::route('POST /commandes/create', function () { CatalogController::saveOrder(); });
Flight::route('GET /commandes/@id:[0-9]+/edit', function ($id) { CatalogController::orderForm($id); });
Flight::route('POST /commandes/@id:[0-9]+/edit', function ($id) { CatalogController::saveOrder($id); });
Flight::route('GET /commandes/@id:[0-9]+', function ($id) { CatalogController::detail('commandes', $id); });
Flight::route('GET /commandes', function () { CatalogController::index('commandes'); });
Flight::map('notFound', function () {
  Flight::response()->status(404);
  Flight::render('errors/404', ['user' => current_user()]);
});
