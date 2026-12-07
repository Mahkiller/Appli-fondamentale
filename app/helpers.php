<?php
function e($v) { return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }

function csrf_token() {
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
  return $_SESSION['csrf'];
}
function csrf_check() {
  $sent = $_POST['csrf'] ?? '';
  if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) Flight::halt(403, 'Requête refusée. Rechargez la page.');
}
// Le rôle est relu en base à chaque requête, jamais pris du client.
function current_user() {
  if (empty($_SESSION['user_id'])) return null;
  $repo = new UserRepository(Flight::db());
  return $repo->findById($_SESSION['user_id']);
}
// require_login() : connecté ; require_login(['administrateur']) : rôle exigé
function require_login(array $roles = []) {
  $user = current_user();
  if (!$user) { Flight::redirect('/login'); exit; }
  if ($roles && !in_array($user['role'], $roles, true)) Flight::halt(403, 'Accès interdit.');
  return $user;
}
