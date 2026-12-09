<?php
class AuthController {

  public static function showRegister() {
    Flight::render('auth/register', [
      'values' => ['nom'=>'','prenom'=>'','email'=>'','telephone'=>''],
      'errors' => ['nom'=>'','prenom'=>'','email'=>'','password'=>'','confirm_password'=>'','telephone'=>''],
      'success' => false
    ]);
  }

  public static function validateRegisterAjax() {
    header('Content-Type: application/json; charset=utf-8');

    try {
      $pdo  = Flight::db();
      $repo = new UserRepository($pdo);

      $req = Flight::request();

      $input = [
        'nom' => $req->data->nom,
        'prenom' => $req->data->prenom,
        'email' => $req->data->email,
        'password' => $req->data->password,
        'confirm_password' => $req->data->confirm_password,
        'telephone' => $req->data->telephone,
      ];

      $res = Validator::validateRegister($input, $repo);

      Flight::json([
        'ok' => $res['ok'],
        'errors' => $res['errors'],
        'values' => $res['values'],
      ]);
    } catch (Throwable $e) {
      http_response_code(500);
      Flight::json([
        'ok' => false,
        'errors' => ['_global' => 'Erreur serveur lors de la validation.'],
        'values' => []
      ]);
    }
  }

  public static function showLogin() {
    if (current_user()) { Flight::redirect('/'); return; }
    Flight::render('auth/login', [
      'email' => '',
      'error' => '',
      'passwordReset' => Flight::request()->query->motdepasse === '1',
    ]);
  }

  public static function showForgotPassword() {
    if (current_user()) { Flight::redirect('/'); return; }
    Flight::render('auth/forgot-password', [
      'email' => '',
      'error' => '',
      'success' => false,
      'resetLink' => '',
    ]);
  }

  public static function postForgotPassword() {
    if (current_user()) { Flight::redirect('/'); return; }
    csrf_check();

    $email = trim((string)Flight::request()->data->email);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      Flight::response()->status(422);
      Flight::render('auth/forgot-password', [
        'email' => $email,
        'error' => 'Saisissez une adresse e-mail valide.',
        'success' => false,
        'resetLink' => '',
      ]);
      return;
    }

    $repository = new UserRepository(Flight::db());
    $withinRateLimit = $repository->registerPasswordResetRequest($email, time(), 5, 900);
    $token = bin2hex(random_bytes(32));
    $userId = $withinRateLimit ? $repository->findIdByEmail($email) : null;
    if ($withinRateLimit && $userId !== null) {
      $tokenHash = hash('sha256', $token);
      $repository->storePasswordResetToken($userId, $tokenHash, time() + 3600);
    }
    $resetLink = '/reinitialiser-mot-de-passe?' . http_build_query(['token' => $token]);

    Flight::render('auth/forgot-password', [
      'email' => '',
      'error' => '',
      'success' => true,
      'resetLink' => $resetLink,
    ]);
  }

  public static function showResetPassword() {
    $token = Flight::request()->query->token;
    $token = is_string($token) ? $token : '';
    $repository = new UserRepository(Flight::db());
    $valid = self::isValidResetToken($token)
      && $repository->findValidPasswordResetToken(hash('sha256', $token), time()) !== null;

    Flight::render('auth/reset-password', [
      'token' => $valid ? $token : '',
      'errors' => ['new_password' => '', 'confirm_password' => ''],
      'valid' => $valid,
    ]);
  }

  public static function postResetPassword() {
    csrf_check();

    $request = Flight::request();
    $token = $request->data->token;
    $token = is_string($token) ? $token : '';
    $repository = new UserRepository(Flight::db());
    $tokenHash = self::isValidResetToken($token) ? hash('sha256', $token) : '';
    $tokenExists = $tokenHash !== ''
      && $repository->findValidPasswordResetToken($tokenHash, time()) !== null;

    if (!$tokenExists) {
      Flight::response()->status(400);
      Flight::render('auth/reset-password', [
        'token' => '',
        'errors' => ['new_password' => '', 'confirm_password' => ''],
        'valid' => false,
      ]);
      return;
    }

    $input = [
      'new_password' => (string)$request->data->new_password,
      'confirm_password' => (string)$request->data->confirm_password,
    ];
    $result = Validator::validatePasswordChange($input);
    $errors = [
      'new_password' => $result['errors']['new_password'],
      'confirm_password' => $result['errors']['confirm_password'],
    ];

    if (!$result['ok']) {
      Flight::response()->status(422);
      Flight::render('auth/reset-password', [
        'token' => $token,
        'errors' => $errors,
        'valid' => true,
      ]);
      return;
    }

    $passwordHash = password_hash($input['new_password'], PASSWORD_DEFAULT);
    if (!is_string($passwordHash)) {
      throw new RuntimeException('Impossible de chiffrer le nouveau mot de passe.');
    }
    if (!$repository->resetPasswordWithToken($tokenHash, $passwordHash, time())) {
      Flight::response()->status(400);
      Flight::render('auth/reset-password', [
        'token' => '',
        'errors' => ['new_password' => '', 'confirm_password' => ''],
        'valid' => false,
      ]);
      return;
    }

    Flight::redirect('/login?motdepasse=1');
  }

  private static function isValidResetToken($token) {
    return is_string($token) && preg_match('/^[a-f0-9]{64}$/D', $token) === 1;
  }

  public static function postLogin() {
    csrf_check();
    $repo = new UserRepository(Flight::db());
    $req = Flight::request();
    $email = trim((string)$req->data->email);
    $password = (string)$req->data->password;

    // 5 échecs maximum sur 15 minutes pour une adresse
    if ($repo->countAttempts($email, time() - 900) >= 5) {
      Flight::render('auth/login', ['email' => $email, 'error' => 'Trop de tentatives. Réessayez dans 15 minutes.']);
      return;
    }

    $user = $repo->findByEmail($email);
    if (!$user || !password_verify($password, $user['password_hash'])) {
      $repo->addAttempt($email);
      // message neutre : ne révèle pas si le compte existe
      Flight::render('auth/login', ['email' => $email, 'error' => 'E-mail ou mot de passe incorrect.']);
      return;
    }

    $repo->clearAttempts($email);
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    Flight::redirect('/');
  }

  public static function logout() {
    csrf_check();
    $_SESSION = [];
    session_destroy();
    Flight::redirect('/login');
  }

  public static function home() {
    $user = current_user();
    $repository = new CatalogRepository(Flight::db());
    $products = $repository->featuredProducts(5);
    $dashboardOrders = null;
    $todayRevenue = null;
    $dashboardPeriod = null;

    if ($user && in_array($user['role'], ['gestionnaire', 'administrateur'], true)) {
      $request = Flight::request();
      $period = self::dashboardPeriodName((string)$request->query->period);
      $dateFrom = self::validDashboardDate((string)$request->query->date_from);
      $dateTo = self::validDashboardDate((string)$request->query->date_to);

      $today = new DateTimeImmutable('today');
      if ($period === 'week') {
        $dateFrom = $today->modify('monday this week')->format('Y-m-d');
        $dateTo = $today->format('Y-m-d');
      } elseif ($period === 'month') {
        $dateFrom = $today->format('Y-m-01');
        $dateTo = $today->format('Y-m-d');
      } elseif ($period === 'custom') {
        if ($dateFrom === '' || $dateTo === '' || $dateFrom > $dateTo) {
          $dateFrom = $today->format('Y-m-d');
          $dateTo = $today->format('Y-m-d');
        }
      } else {
        $period = 'today';
        $dateFrom = $today->format('Y-m-d');
        $dateTo = $today->format('Y-m-d');
      }

      $dashboardPeriod = $repository->dashboardPeriod($dateFrom, $dateTo);
      $dashboardPeriod['trend'] = $repository->revenueTrend($dateFrom, $dateTo);
      $dashboardPeriod['period'] = $period;
      $dashboardPeriod['date_from'] = $dateFrom;
      $dashboardPeriod['date_to'] = $dateTo;

      $dashboardPage = filter_var($request->query->dashboard_page, FILTER_VALIDATE_INT);
      $dashboardPage = $dashboardPage !== false && $dashboardPage > 0
        ? $dashboardPage
        : 1;
      $dashboardOrders = $repository->list('commandes', [
        'search' => '',
        'contact' => '',
        'category' => '',
        'status' => '',
        'date_from' => $dateFrom,
        'date_to' => $dateTo,
      ], 'date', 'desc', $dashboardPage, 5);
      $todayRevenue = $dashboardPeriod['revenue'];
    }

    Flight::render('home', [
      'user' => $user,
      'products' => $products,
      'dashboardOrders' => $dashboardOrders,
      'todayRevenue' => $todayRevenue,
      'dashboardPeriod' => $dashboardPeriod,
    ]);
  }

  private static function dashboardPeriodName($period) {
    return in_array($period, ['today', 'week', 'month', 'custom'], true)
      ? $period
      : 'today';
  }

  private static function validDashboardDate($value) {
    if (!is_string($value) || $value === '') {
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

  public static function users() {
    $admin = require_login(['administrateur']);
    $repo = new UserRepository(Flight::db());
    Flight::render('admin/users', ['admin' => $admin, 'users' => $repo->findAllWithRole()]);
  }

  public static function showProfile() {
    $user = require_login();
    self::renderProfile($user, [
      'nom' => $user['nom'],
      'prenom' => $user['prenom'],
      'email' => $user['email'],
    ], ['nom' => '', 'prenom' => '', 'email' => ''],
      Flight::request()->query->enregistre === '1',
      [],
      Flight::request()->query->motdepasse === '1');
  }

  public static function saveProfile() {
    $user = require_login();
    csrf_check();

    $request = Flight::request();
    if (isset($request->data->role)) {
      Flight::halt(400, 'Le rôle ne peut pas être modifié depuis le profil.');
      return;
    }

    $input = [
      'nom' => $request->data->nom,
      'prenom' => $request->data->prenom,
      'email' => $request->data->email,
    ];
    $repository = new UserRepository(Flight::db());
    $result = Validator::validateProfile($input, $repository, $user['id']);

    if (!$result['ok']) {
      Flight::response()->status(422);
      self::renderProfile($user, $result['values'], $result['errors']);
      return;
    }

    try {
      $repository->updateProfile($user['id'], $result['values']);
    } catch (PDOException $error) {
      if ($error->getCode() !== '23000') {
        throw $error;
      }

      $result['errors']['email'] = 'Cet e-mail est déjà utilisé.';
      Flight::response()->status(422);
      self::renderProfile($user, $result['values'], $result['errors']);
      return;
    }

    Flight::redirect('/profil?enregistre=1');
  }

  public static function changePassword() {
    $user = require_login();
    csrf_check();

    $request = Flight::request();
    $input = [
      'current_password' => (string)$request->data->current_password,
      'new_password' => (string)$request->data->new_password,
      'confirm_password' => (string)$request->data->confirm_password,
    ];
    $repository = new UserRepository(Flight::db());
    $result = Validator::validatePasswordChange($input);
    $currentHash = $repository->findPasswordHash($user['id']);

    if (!$currentHash || !password_verify($input['current_password'], $currentHash)) {
      $result['errors']['current_password'] = 'Le mot de passe actuel est incorrect.';
      $result['ok'] = false;
    }

    if (!$result['ok']) {
      Flight::response()->status(422);
      self::renderProfile($user, [
        'nom' => $user['nom'],
        'prenom' => $user['prenom'],
        'email' => $user['email'],
      ], ['nom' => '', 'prenom' => '', 'email' => ''], false, $result['errors']);
      return;
    }

    $passwordHash = password_hash($input['new_password'], PASSWORD_DEFAULT);
    if (!is_string($passwordHash)) {
      throw new RuntimeException('Impossible de chiffrer le nouveau mot de passe.');
    }
    $repository->updatePasswordHash($user['id'], $passwordHash);
    session_regenerate_id(true);
    Flight::redirect('/profil?motdepasse=1');
  }

  private static function renderProfile(
    $user,
    array $values,
    array $errors,
    $success = false,
    array $passwordErrors = [],
    $passwordChanged = false
  ) {
    $passwordErrors = array_merge([
      'current_password' => '',
      'new_password' => '',
      'confirm_password' => '',
    ], $passwordErrors);

    Flight::render('auth/profile', [
      'user' => $user,
      'activePath' => '/profil',
      'values' => $values,
      'errors' => $errors,
      'success' => $success,
      'passwordErrors' => $passwordErrors,
      'passwordChanged' => $passwordChanged,
    ]);
  }

  public static function updateUserRole() {
    csrf_check();
    $admin = require_login(['administrateur']);
    $req = Flight::request();
    $userId = filter_var($req->data->user_id, FILTER_VALIDATE_INT);
    $role = (string)$req->data->role;
    $allowedRoles = ['utilisateur', 'gestionnaire', 'administrateur'];

    if (!$userId || !in_array($role, $allowedRoles, true) || (int)$admin['id'] === $userId) {
      Flight::halt(400, 'Modification du rôle invalide.');
      return;
    }

    $repo = new UserRepository(Flight::db());
    $repo->updateRole($userId, $role);
    Flight::redirect('/admin/users');
  }

  public static function postRegister() {
    csrf_check();
    $pdo  = Flight::db();
    $repo = new UserRepository($pdo);
    $svc  = new UserService($repo);

    $req = Flight::request();

    $input = [
      'nom' => $req->data->nom,
      'prenom' => $req->data->prenom,
      'email' => $req->data->email,
      'password' => $req->data->password,
      'confirm_password' => $req->data->confirm_password,
      'telephone' => $req->data->telephone,
    ];

    $res = Validator::validateRegister($input, $repo);

    if ($res['ok']) {
      $svc->register($res['values'], (string)$input['password']);
      Flight::render('auth/register', [
        'values' => ['nom'=>'','prenom'=>'','email'=>'','telephone'=>''],
        'errors' => ['nom'=>'','prenom'=>'','email'=>'','password'=>'','confirm_password'=>'','telephone'=>''],
        'success' => true
      ]);
      return;
    }

    Flight::render('auth/register', [
      'values' => $res['values'],
      'errors' => $res['errors'],
      'success' => false
    ]);
  }
}
