<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $mode === 'create' ? 'Créer un produit' : 'Modifier un produit' ?> | Gargote</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/navigation.php'; ?>
<main class="container py-4" style="max-width: 760px">
  <p><a class="btn btn-outline-secondary" href="/produits">Retour aux produits</a></p>
  <h1 class="h2 mb-4"><?= $mode === 'create' ? 'Créer un produit' : 'Modifier le produit' ?></h1>

  <form method="post" action="<?= $mode === 'create' ? '/produits/create' : '/produits/' . e($id) . '/edit' ?>" data-admin-form>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="submission_token" value="<?= e($submissionToken) ?>">

    <div class="mb-3">
      <label class="form-label" for="productName">Nom du produit</label>
      <input class="form-control <?= $errors['nom'] ? 'is-invalid' : '' ?>" id="productName" name="nom" maxlength="100" required value="<?= e($values['nom']) ?>">
      <?php if ($errors['nom']): ?><div class="invalid-feedback"><?= e($errors['nom']) ?></div><?php endif; ?>
    </div>
    <div class="mb-3">
      <label class="form-label" for="productCategory">Catégorie</label>
      <select class="form-select <?= $errors['category_id'] ? 'is-invalid' : '' ?>" id="productCategory" name="category_id" required>
        <option value="">Choisir une catégorie</option>
        <?php foreach ($categories as $category): ?>
          <option value="<?= e($category['id']) ?>" <?= (string)$values['category_id'] === (string)$category['id'] ? 'selected' : '' ?>><?= e($category['nom']) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if ($errors['category_id']): ?><div class="invalid-feedback"><?= e($errors['category_id']) ?></div><?php endif; ?>
      <?php if (!$categories): ?><div class="form-text">Créez d’abord une catégorie pour ajouter un produit.</div><?php endif; ?>
    </div>
    <div class="mb-4">
      <label class="form-label" for="productPrice">Prix (Ar)</label>
      <input class="form-control <?= $errors['prix'] ? 'is-invalid' : '' ?>" id="productPrice" name="prix" type="number" min="0" step="1" required value="<?= e($values['prix']) ?>">
      <?php if ($errors['prix']): ?><div class="invalid-feedback"><?= e($errors['prix']) ?></div><?php endif; ?>
    </div>

    <button class="btn btn-primary" type="submit" <?= !$categories ? 'disabled' : '' ?>><?= $mode === 'create' ? 'Créer le produit' : 'Enregistrer les modifications' ?></button>
  </form>
</main>
<script src="/js/admin-forms.js" defer></script>
</body>
</html>