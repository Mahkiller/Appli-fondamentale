<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mon profil | Gargote</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/navigation.php'; ?>
<main class="container mt-5" style="max-width:640px">
  <h1 class="h3 mb-2">Mon profil</h1>
  <p class="text-muted">Modifiez votre nom, votre prénom et votre e-mail. Votre rôle ne peut pas être modifié depuis cette page.</p>

  <?php if (!empty($success)): ?>
    <div class="alert alert-success" role="status">Votre profil a été mis à jour.</div>
  <?php endif; ?>
  <?php if (!empty($passwordChanged)): ?>
    <div class="alert alert-success" role="status">Votre mot de passe a été modifié.</div>
  <?php endif; ?>

  <form method="post" action="/profil" class="card card-body">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

    <div class="mb-3">
      <label for="nom" class="form-label">Nom</label>
      <input id="nom" name="nom" class="form-control <?= $errors['nom'] !== '' ? 'is-invalid' : '' ?>" value="<?= e($values['nom']) ?>" autocomplete="family-name" required>
      <?php if ($errors['nom'] !== ''): ?>
        <div class="invalid-feedback"><?= e($errors['nom']) ?></div>
      <?php endif; ?>
    </div>

    <div class="mb-3">
      <label for="prenom" class="form-label">Prénom</label>
      <input id="prenom" name="prenom" class="form-control <?= $errors['prenom'] !== '' ? 'is-invalid' : '' ?>" value="<?= e($values['prenom']) ?>" autocomplete="given-name" required>
      <?php if ($errors['prenom'] !== ''): ?>
        <div class="invalid-feedback"><?= e($errors['prenom']) ?></div>
      <?php endif; ?>
    </div>

    <div class="mb-3">
      <label for="email" class="form-label">E-mail</label>
      <input id="email" name="email" type="email" class="form-control <?= $errors['email'] !== '' ? 'is-invalid' : '' ?>" value="<?= e($values['email']) ?>" autocomplete="email" required>
      <?php if ($errors['email'] !== ''): ?>
        <div class="invalid-feedback"><?= e($errors['email']) ?></div>
      <?php endif; ?>
    </div>

    <button class="btn btn-primary" type="submit">Enregistrer les modifications</button>
  </form>

  <section class="card card-body mt-4">
    <h2 class="h5">Changer le mot de passe</h2>
    <form method="post" action="/profil/mot-de-passe">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <?php foreach ([
        'current_password' => ['Mot de passe actuel', 'current-password'],
        'new_password' => ['Nouveau mot de passe', 'new-password'],
        'confirm_password' => ['Confirmer le nouveau mot de passe', 'new-password'],
      ] as $field => $inputInfo): ?>
        <div class="mb-3">
          <label for="<?= e($field) ?>" class="form-label"><?= e($inputInfo[0]) ?></label>
          <div class="input-group">
            <input
              id="<?= e($field) ?>"
              name="<?= e($field) ?>"
              type="password"
              class="form-control <?= $passwordErrors[$field] !== '' ? 'is-invalid' : '' ?>"
              autocomplete="<?= e($inputInfo[1]) ?>"
              required
            >
            <button class="btn btn-outline-secondary" type="button" data-password-toggle aria-controls="<?= e($field) ?>" aria-label="Afficher le mot de passe" aria-pressed="false">
              <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"></path>
                <circle cx="12" cy="12" r="3"></circle>
                <path data-eye-slash class="d-none" d="M3 3l18 18"></path>
              </svg>
            </button>
          </div>
          <?php if ($passwordErrors[$field] !== ''): ?>
            <div class="invalid-feedback d-block"><?= e($passwordErrors[$field]) ?></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>

      <button class="btn btn-primary" type="submit">Modifier le mot de passe</button>
    </form>
  </section>
</main>
<script src="/js/password-toggle.js" defer></script>
</body>
</html>
