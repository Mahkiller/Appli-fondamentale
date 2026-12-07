<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gargote</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<main class="container mt-5">
  <h1 class="h3">Bonjour <?= e($user['prenom']) ?></h1>
  <p>Rôle : <?= e($user['role']) ?></p>
  <?php if ($user['role'] === 'administrateur'): ?>
    <p><a class="btn btn-primary" href="/admin/users">Gérer les rôles</a></p>
  <?php endif; ?>
  <form method="post" action="/logout">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <button class="btn btn-outline-secondary">Se déconnecter</button>
  </form>
</main>
</body>
</html>
