<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gargote</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php $user = null; include __DIR__ . '/../partials/navigation.php'; ?>
<main class="container mt-5" style="max-width:420px">
  <h1 class="h3 mb-4">Gargote : connexion</h1>
  <?php if (!empty($passwordReset)): ?><div class="alert alert-success" role="status">Votre mot de passe a été réinitialisé. Vous pouvez vous connecter.</div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="/login">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label for="email" class="form-label">Email</label>
    <input id="email" name="email" type="email" class="form-control mb-3" value="<?= e($email) ?>" required autofocus>
    <label for="password" class="form-label">Mot de passe</label>
    <div class="input-group mb-3">
      <input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required>
      <button class="btn btn-outline-secondary" type="button" data-password-toggle aria-controls="password" aria-label="Afficher le mot de passe" aria-pressed="false">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"></path>
          <circle cx="12" cy="12" r="3"></circle>
          <path data-eye-slash class="d-none" d="M3 3l18 18"></path>
        </svg>
      </button>
    </div>
    <button class="btn btn-success w-100">Se connecter</button>
  </form>
  <p class="mt-3"><a href="/mot-de-passe-oublie">Mot de passe oublié ?</a></p>
  <p><a href="/register">Créer un compte</a></p>
</main>
<script src="/js/password-toggle.js" defer></script>
</body>
</html>
