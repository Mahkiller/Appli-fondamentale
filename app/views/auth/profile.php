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
</main>
</body>
</html>
