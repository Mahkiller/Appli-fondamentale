<?php
function cls_invalid($errors, $field){ return ($errors[$field] ?? '') !== '' ? 'is-invalid' : ''; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Inscription</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php $user = null; include __DIR__ . '/../partials/navigation.php'; ?>
<div class="container mt-5">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="card">
        <div class="card-header text-center"><h4>Inscription utilisateur</h4></div>
        <div class="card-body">

          <?php if (!empty($success)): ?>
            <div class="alert alert-success">Inscription réussie ✅</div>
          <?php endif; ?>

          <form id="registerForm" method="post" action="/register" novalidate>
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <div id="formStatus" class="alert d-none"></div>

            <div class="mb-3">
              <label for="nom" class="form-label">Nom</label>
              <input id="nom" name="nom" class="form-control <?= cls_invalid($errors,'nom') ?>" value="<?= e($values['nom'] ?? '') ?>">
              <div class="invalid-feedback" id="nomError"><?= e($errors['nom'] ?? '') ?></div>
            </div>

            <div class="mb-3">
              <label for="prenom" class="form-label">Prénom</label>
              <input id="prenom" name="prenom" class="form-control <?= cls_invalid($errors,'prenom') ?>" value="<?= e($values['prenom'] ?? '') ?>">
              <div class="invalid-feedback" id="prenomError"><?= e($errors['prenom'] ?? '') ?></div>
            </div>

            <div class="mb-3">
              <label for="email" class="form-label">Email</label>
              <input id="email" name="email" class="form-control <?= cls_invalid($errors,'email') ?>" value="<?= e($values['email'] ?? '') ?>">
              <div class="invalid-feedback" id="emailError"><?= e($errors['email'] ?? '') ?></div>
            </div>

            <div class="mb-3">
              <label for="password" class="form-label">Mot de passe</label>
              <div class="input-group">
                <input id="password" name="password" type="password" autocomplete="new-password" class="form-control <?= cls_invalid($errors,'password') ?>">
                <button class="btn btn-outline-secondary" type="button" data-password-toggle aria-controls="password" aria-label="Afficher le mot de passe" aria-pressed="false">
                  <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                    <path data-eye-slash class="d-none" d="M3 3l18 18"></path>
                  </svg>
                </button>
              </div>
              <div class="invalid-feedback <?= !empty($errors['password']) ? 'd-block' : '' ?>" id="passwordError"><?= e($errors['password'] ?? '') ?></div>
            </div>

            <div class="mb-3">
              <label for="confirm_password" class="form-label">Confirmation</label>
              <div class="input-group">
                <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" class="form-control <?= cls_invalid($errors,'confirm_password') ?>">
                <button class="btn btn-outline-secondary" type="button" data-password-toggle aria-controls="confirm_password" aria-label="Afficher le mot de passe" aria-pressed="false">
                  <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                    <path data-eye-slash class="d-none" d="M3 3l18 18"></path>
                  </svg>
                </button>
              </div>
              <div class="invalid-feedback <?= !empty($errors['confirm_password']) ? 'd-block' : '' ?>" id="confirmPasswordError"><?= e($errors['confirm_password'] ?? '') ?></div>
            </div>

            <div class="mb-3">
              <label for="telephone" class="form-label">Téléphone</label>
              <input id="telephone" name="telephone" class="form-control <?= cls_invalid($errors,'telephone') ?>" value="<?= e($values['telephone'] ?? '') ?>">
              <div class="invalid-feedback" id="telephoneError"><?= e($errors['telephone'] ?? '') ?></div>
            </div>

            <button class="btn btn-primary w-100" type="submit">S'inscrire</button>
            <p class="text-center mt-3 mb-0"><a href="/login">J'ai déjà un compte</a></p>
          </form>

          <script src="/js/validation-ajax.js" defer></script>
          <script src="/js/password-toggle.js" defer></script>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
