<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $productId ? 'Modifier un produit' : 'Ajouter un produit' ?> | Gargote</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/navigation.php'; ?>
<main class="container py-4" style="max-width:760px">
  <p><a class="btn btn-outline-secondary" href="/produits">Retour au catalogue</a></p>
  <h1 class="h2 mb-4"><?= $productId ? 'Modifier un produit' : 'Ajouter un produit' ?></h1>

  <form method="post" action="<?= $productId ? '/produits/' . e($productId) . '/modifier' : '/produits/nouveau' ?>" class="card card-body">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

    <div class="mb-3">
      <label for="nom" class="form-label">Nom du produit</label>
      <input id="nom" name="nom" maxlength="120" required class="form-control <?= isset($errors['nom']) ? 'is-invalid' : '' ?>" value="<?= e($values['nom'] ?? '') ?>">
      <?php if (isset($errors['nom'])): ?><div class="invalid-feedback"><?= e($errors['nom']) ?></div><?php endif; ?>
    </div>

    <div class="mb-3">
      <label for="description" class="form-label">Description</label>
      <textarea id="description" name="description" rows="4" maxlength="2000" class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"><?= e($values['description'] ?? '') ?></textarea>
      <?php if (isset($errors['description'])): ?><div class="invalid-feedback"><?= e($errors['description']) ?></div><?php endif; ?>
    </div>

    <div class="mb-3">
      <label for="category_id" class="form-label">Catégorie</label>
      <select id="category_id" name="category_id" required class="form-select <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>">
        <option value="">Choisir une catégorie</option>
        <?php foreach ($categories as $category): ?>
          <option value="<?= e($category['id']) ?>" <?= (string)($values['category_id'] ?? '') === (string)$category['id'] ? 'selected' : '' ?>><?= e($category['nom']) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (isset($errors['category_id'])): ?><div class="invalid-feedback"><?= e($errors['category_id']) ?></div><?php endif; ?>
    </div>

    <div class="row">
      <div class="col-md-6 mb-3">
        <label for="prix" class="form-label">Prix (Ar)</label>
        <input id="prix" name="prix" type="number" min="0" step="1" required class="form-control <?= isset($errors['prix']) ? 'is-invalid' : '' ?>" value="<?= e($values['prix'] ?? '') ?>">
        <?php if (isset($errors['prix'])): ?><div class="invalid-feedback"><?= e($errors['prix']) ?></div><?php endif; ?>
      </div>
      <div class="col-md-6 mb-3">
        <label for="stock" class="form-label">Stock disponible</label>
        <input id="stock" name="stock" type="number" min="0" step="1" required class="form-control <?= isset($errors['stock']) ? 'is-invalid' : '' ?>" value="<?= e($values['stock'] ?? '0') ?>">
        <?php if (isset($errors['stock'])): ?><div class="invalid-feedback"><?= e($errors['stock']) ?></div><?php endif; ?>
      </div>
    </div>

    <div class="d-flex gap-2">
      <button class="btn btn-primary" type="submit"><?= $productId ? 'Enregistrer les modifications' : 'Créer le produit' ?></button>
      <a class="btn btn-outline-secondary" href="/produits">Annuler</a>
    </div>
  </form>
</main>
</body>
</html>
