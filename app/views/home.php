<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gargote</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php $activePath = '/'; include __DIR__ . '/partials/navigation.php'; ?>
<main class="container py-5">
  <?php if (!empty($user)): ?>
    <h1 class="h3">Bonjour <?= e($user['prenom']) ?></h1>
    <p class="text-muted">Rôle : <?= e($user['role']) ?></p>
  <?php else: ?>
    <h1 class="h3">Bienvenue chez Gargote</h1>
    <p class="text-muted">Visiteur : parcourez notre sélection de produits sans vous connecter.</p>
  <?php endif; ?>

  <section class="mt-4" aria-labelledby="featured-products-title">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 id="featured-products-title" class="h5 mb-0">Quelques produits</h2>
      <a href="/produits">Voir le catalogue</a>
    </div>
    <?php if ($products): ?>
      <ul class="list-group">
        <?php foreach ($products as $product): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <span>
              <strong><?= e($product['nom']) ?></strong>
              <span class="text-muted"> · <?= e($product['category_name']) ?></span>
            </span>
            <span class="text-nowrap"><?= e(number_format((float)$product['prix'], 0, ',', ' ')) ?> Ar</span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="text-muted">Aucun produit n’est disponible pour le moment.</p>
    <?php endif; ?>
  </section>

  <?php if (empty($user)): ?>
    <p class="small text-muted mt-4 mb-0">Les informations clients et commandes sont réservées aux utilisateurs connectés.</p>
  <?php endif; ?>
</main>
</body>
</html>
