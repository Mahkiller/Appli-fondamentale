<?php
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/services/Validator.php';
require_once __DIR__ . '/services/UserService.php';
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
Flight::map('notFound', function () {
  Flight::response()->status(404)->write('<h1>Page introuvable</h1><a href="/">Accueil</a>')->send();
});
