<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mot de passe oublié - Gargote</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php $user = null; include __DIR__ . '/../partials/navigation.php'; ?>
<main class="container mt-5" style="max-width: 420px">
  <h1 class="h3 mb-3">Mot de passe oublié</h1>
  <p class="text-muted">Saisissez l’adresse e-mail associée à votre compte pour demander la réinitialisation de votre mot de passe.</p>
  <?php if ($success): ?>
    <div class="alert alert-success" role="status">
      Si un compte correspond à cette adresse, sa demande de réinitialisation a été enregistrée.
      La limite est de 5 demandes par adresse sur une période de 15 minutes.
    </div>
    <div class="alert alert-info">
      <strong>Envoi simulé :</strong> utilisez ce lien de test
      <a href="<?= e($resetLink) ?>">Réinitialiser mon mot de passe</a>.
    </div>
  <?php else: ?>
    <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="/mot-de-passe-oublie">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <label for="email" class="form-label">Adresse e-mail</label>
      <input id="email" name="email" type="email" class="form-control mb-3" autocomplete="email" value="<?= e($email) ?>" required autofocus>
      <button class="btn btn-success w-100" type="submit">Demander la réinitialisation</button>
    </form>
  <?php endif; ?>
  <p class="mt-4"><a href="/login">Retour à la connexion</a></p>
</main>
</body>
</html>
