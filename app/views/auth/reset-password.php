<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Réinitialiser le mot de passe - Gargote</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php $user = null; include __DIR__ . '/../partials/navigation.php'; ?>
<main class="container mt-5" style="max-width: 420px">
  <h1 class="h3 mb-3">Nouveau mot de passe</h1>
  <?php if (!$valid): ?>
    <div class="alert alert-danger" role="alert">
      Ce lien de réinitialisation est invalide ou a expiré. Demandez-en un nouveau.
    </div>
    <a class="btn btn-success" href="/mot-de-passe-oublie">Demander un nouveau lien</a>
  <?php else: ?>
    <p class="text-muted">Choisissez un nouveau mot de passe d’au moins 8 caractères.</p>
    <form method="post" action="/reinitialiser-mot-de-passe">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="token" value="<?= e($token) ?>">
      <?php foreach ([
        'new_password' => 'Nouveau mot de passe',
        'confirm_password' => 'Confirmer le nouveau mot de passe',
      ] as $field => $label): ?>
        <div class="mb-3">
          <label for="<?= e($field) ?>" class="form-label"><?= e($label) ?></label>
          <input
            id="<?= e($field) ?>"
            name="<?= e($field) ?>"
            type="password"
            class="form-control <?= $errors[$field] !== '' ? 'is-invalid' : '' ?>"
            autocomplete="new-password"
            required
          >
          <?php if ($errors[$field] !== ''): ?>
            <div class="invalid-feedback"><?= e($errors[$field]) ?></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <button class="btn btn-success w-100" type="submit">Réinitialiser le mot de passe</button>
    </form>
  <?php endif; ?>
  <p class="mt-4"><a href="/login">Retour à la connexion</a></p>
</main>
</body>
</html>
