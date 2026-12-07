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
  <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="/login">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label for="email" class="form-label">Email</label>
    <input id="email" name="email" type="email" class="form-control mb-3" value="<?= e($email) ?>" required autofocus>
    <label for="password" class="form-label">Mot de passe</label>
    <input id="password" name="password" type="password" class="form-control mb-3" required>
    <button class="btn btn-success w-100">Se connecter</button>
  </form>
  <p class="mt-3"><a href="/register">Créer un compte</a></p>
</main>
</body>
</html>
