<?php
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/CatalogController.php';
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
Flight::route('GET /profil', ['AuthController', 'showProfile']);
Flight::route('POST /profil', ['AuthController', 'saveProfile']);
Flight::route('POST /profil/mot-de-passe', ['AuthController', 'changePassword']);
Flight::route('GET /admin/users', ['AuthController', 'users']);
Flight::route('POST /admin/users/role', ['AuthController', 'updateUserRole']);
Flight::route('GET /admin/archive', ['CatalogController', 'archive']);
Flight::route('POST /clients/@id:[0-9]+/delete', function ($id) { CatalogController::delete('clients', $id); });
Flight::route('GET /clients', function () { CatalogController::index('clients'); });
Flight::route('GET /produits/nouveau', ['CatalogController', 'newProduct']);
Flight::route('POST /produits/nouveau', ['CatalogController', 'saveProduct']);
Flight::route('GET /produits/@id:[0-9]+/modifier', ['CatalogController', 'editProduct']);
Flight::route('POST /produits/@id:[0-9]+/modifier', ['CatalogController', 'saveProduct']);
Flight::route('POST /produits/@id:[0-9]+/delete', function ($id) { CatalogController::delete('produits', $id); });
Flight::route('GET /produits/@id:[0-9]+', function ($id) { CatalogController::detail('produits', $id); });
Flight::route('GET /produits', function () { CatalogController::index('produits'); });
Flight::route('GET /commandes/nouveau', ['CatalogController', 'newOrder']);
Flight::route('POST /commandes/nouveau', ['CatalogController', 'saveOrder']);
Flight::route('GET /commandes/@id:[0-9]+/modifier', ['CatalogController', 'editOrder']);
Flight::route('POST /commandes/@id:[0-9]+/modifier', ['CatalogController', 'updateOrder']);
Flight::route('POST /commandes/@id:[0-9]+/statut', ['CatalogController', 'changeOrderStatus']);
Flight::route('POST /commandes/@id:[0-9]+/delete', function ($id) { CatalogController::delete('commandes', $id); });
Flight::route('GET /commandes/@id:[0-9]+', function ($id) { CatalogController::detail('commandes', $id); });
Flight::route('GET /commandes', function () { CatalogController::index('commandes'); });
Flight::map('notFound', function () {
  Flight::response()->status(404);
  Flight::render('errors/404', ['user' => current_user()]);
});
