<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $orderId ? 'Modifier une commande' : 'Créer une commande' ?> | Gargote</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/navigation.php'; ?>
<main class="container py-4">
  <p><a class="btn btn-outline-secondary" href="<?= $orderId ? '/commandes/' . e($orderId) : '/commandes' ?>">Retour<?= $orderId ? ' à la commande' : ' aux commandes' ?></a></p>
  <h1 class="h2 mb-4"><?= $orderId ? 'Modifier la commande #' . e($orderId) : 'Créer une commande' ?></h1>

  <?php if (!empty($errors['global'])): ?>
    <div class="alert alert-danger" role="alert"><?= e($errors['global']) ?></div>
  <?php endif; ?>
  <?php if (!$customers): ?>
    <div class="alert alert-warning" role="status">Aucun client actif n’est disponible pour une commande.</div>
  <?php endif; ?>
  <?php if (!$products): ?>
    <div class="alert alert-warning" role="status">Aucun produit actif n’est disponible pour une commande.</div>
  <?php endif; ?>

  <form method="post" action="<?= $orderId ? '/commandes/' . e($orderId) . '/modifier' : '/commandes/nouveau' ?>" class="card card-body" id="order-form">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

    <div class="mb-4">
      <label for="customer_id" class="form-label">Client</label>
      <select id="customer_id" name="customer_id" required class="form-select <?= isset($errors['customer_id']) ? 'is-invalid' : '' ?>">
        <option value="">Choisir un client</option>
        <?php foreach ($customers as $customer): ?>
          <option value="<?= e($customer['id']) ?>" <?= (string)$values['customer_id'] === (string)$customer['id'] ? 'selected' : '' ?>>
            <?= e($customer['nom']) ?><?= $customer['telephone'] ? ' — ' . e($customer['telephone']) : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
      <?php if (isset($errors['customer_id'])): ?><div class="invalid-feedback"><?= e($errors['customer_id']) ?></div><?php endif; ?>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
      <h2 class="h5 mb-0">Articles</h2>
      <button class="btn btn-outline-primary btn-sm" type="button" id="add-order-line">Ajouter un article</button>
    </div>
    <div id="order-lines">
      <?php foreach ($values['lines'] as $index => $line): ?>
        <div class="order-line row g-2 align-items-start mb-3">
          <div class="col-md-7">
            <label class="form-label" for="product-<?= e($index) ?>">Produit</label>
            <select id="product-<?= e($index) ?>" name="lines[<?= e($index) ?>][product_id]" required class="form-select <?= isset($errors['lines'][$index]['product_id']) ? 'is-invalid' : '' ?>">
              <option value="">Choisir un produit</option>
              <?php foreach ($products as $product): ?>
                <option value="<?= e($product['id']) ?>" data-price="<?= e($product['prix']) ?>" <?= (string)$line['product_id'] === (string)$product['id'] ? 'selected' : '' ?>>
                  <?= e($product['nom']) ?> — <?= e(number_format((float)$product['prix'], 0, ',', ' ')) ?> Ar (stock : <?= e($product['stock']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
            <?php if (isset($errors['lines'][$index]['product_id'])): ?><div class="invalid-feedback"><?= e($errors['lines'][$index]['product_id']) ?></div><?php endif; ?>
          </div>
          <div class="col-md-3">
            <label class="form-label" for="quantity-<?= e($index) ?>">Quantité</label>
            <input id="quantity-<?= e($index) ?>" name="lines[<?= e($index) ?>][quantite]" type="number" min="1" step="1" required class="form-control <?= isset($errors['lines'][$index]['quantite']) ? 'is-invalid' : '' ?>" value="<?= e($line['quantite']) ?>">
            <?php if (isset($errors['lines'][$index]['quantite'])): ?><div class="invalid-feedback"><?= e($errors['lines'][$index]['quantite']) ?></div><?php endif; ?>
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-outline-danger w-100 remove-order-line" type="button" aria-label="Retirer cet article">Retirer</button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="text-muted mb-4">Le total est calculé avec les prix actuels. La commande restera en brouillon ; le stock sera vérifié lors de sa validation.</p>
    <p class="h5 text-end">Total estimé : <span id="order-total">0</span> Ar</p>

    <div class="d-flex gap-2">
      <button class="btn btn-primary" type="submit" <?= !$customers || !$products ? 'disabled' : '' ?>><?= $orderId ? 'Enregistrer les modifications' : 'Créer le brouillon' ?></button>
      <a class="btn btn-outline-secondary" href="<?= $orderId ? '/commandes/' . e($orderId) : '/commandes' ?>">Annuler</a>
    </div>
  </form>

  <template id="order-line-template">
    <div class="order-line row g-2 align-items-start mb-3">
      <div class="col-md-7">
        <label class="form-label" for="product-__INDEX__">Produit</label>
        <select id="product-__INDEX__" name="lines[__INDEX__][product_id]" required class="form-select">
          <option value="">Choisir un produit</option>
          <?php foreach ($products as $product): ?>
            <option value="<?= e($product['id']) ?>" data-price="<?= e($product['prix']) ?>">
              <?= e($product['nom']) ?> — <?= e(number_format((float)$product['prix'], 0, ',', ' ')) ?> Ar (stock : <?= e($product['stock']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="quantity-__INDEX__">Quantité</label>
        <input id="quantity-__INDEX__" name="lines[__INDEX__][quantite]" type="number" min="1" step="1" required class="form-control" value="1">
      </div>
      <div class="col-md-2 d-flex align-items-end">
        <button class="btn btn-outline-danger w-100 remove-order-line" type="button" aria-label="Retirer cet article">Retirer</button>
      </div>
    </div>
  </template>
</main>
<script src="/js/order-form.js" defer></script>
</body>
</html>
