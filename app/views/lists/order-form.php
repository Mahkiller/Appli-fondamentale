<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $mode === 'create' ? 'Créer une commande' : 'Modifier une commande' ?> | Gargote</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/navigation.php'; ?>
<main class="container py-4" style="max-width: 900px">
  <p><a class="btn btn-outline-secondary" href="/commandes">Retour aux commandes</a></p>
  <h1 class="h2 mb-4"><?= $mode === 'create' ? 'Créer une commande' : 'Modifier la commande' ?></h1>

  <form method="post" action="<?= $mode === 'create' ? '/commandes/create' : '/commandes/' . e($id) . '/edit' ?>" data-admin-form>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="submission_token" value="<?= e($submissionToken) ?>">

    <div class="row g-3 mb-4">
      <div class="col-md-8">
        <label class="form-label" for="customerId">Client</label>
        <select class="form-select <?= $errors['customer_id'] ? 'is-invalid' : '' ?>" id="customerId" name="customer_id" required>
          <option value="">Choisir un client</option>
          <?php foreach ($customers as $customer): ?>
            <option value="<?= e($customer['id']) ?>" <?= (string)$values['customer_id'] === (string)$customer['id'] ? 'selected' : '' ?>><?= e($customer['nom']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if ($errors['customer_id']): ?><div class="invalid-feedback"><?= e($errors['customer_id']) ?></div><?php endif; ?>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="orderStatus">Statut</label>
        <select class="form-select <?= $errors['statut'] ? 'is-invalid' : '' ?>" id="orderStatus" name="statut" required>
          <?php foreach (['en_cours' => 'En cours', 'payee' => 'Payée', 'annulee' => 'Annulée'] as $status => $label): ?>
            <option value="<?= e($status) ?>" <?= $values['statut'] === $status ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if ($errors['statut']): ?><div class="invalid-feedback"><?= e($errors['statut']) ?></div><?php endif; ?>
      </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-2">
      <h2 class="h5 mb-0">Produits commandés</h2>
      <button class="btn btn-outline-primary btn-sm" id="addOrderLine" type="button" <?= !$products ? 'disabled' : '' ?>>Ajouter un produit</button>
    </div>
    <?php if ($errors['items']): ?><p class="text-danger" role="alert"><?= e($errors['items']) ?></p><?php endif; ?>
    <?php if (!$products): ?><p class="text-muted">Créez d’abord un produit pour composer une commande.</p><?php endif; ?>

    <div id="orderLines" class="mb-4">
      <?php foreach ($values['lines'] as $lineIndex => $line): ?>
        <div class="row g-2 align-items-end order-line mb-2">
          <div class="col-md-7">
            <label class="form-label" for="orderProduct<?= e($lineIndex) ?>">Produit</label>
            <select class="form-select" id="orderProduct<?= e($lineIndex) ?>" name="product_ids[]" required>
              <option value="">Choisir un produit</option>
              <?php foreach ($products as $product): ?>
                <option value="<?= e($product['id']) ?>" <?= (string)$line['product_id'] === (string)$product['id'] ? 'selected' : '' ?>><?= e($product['nom']) ?> · <?= e(number_format((float)$product['prix'], 0, ',', ' ')) ?> Ar</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label" for="orderQuantity<?= e($lineIndex) ?>">Quantité</label>
            <input class="form-control" id="orderQuantity<?= e($lineIndex) ?>" name="quantities[]" type="number" min="1" max="9999" step="1" required value="<?= e($line['quantity']) ?>">
          </div>
          <div class="col-md-2 d-grid">
            <button class="btn btn-outline-danger remove-order-line" type="button" title="Retirer ce produit">Retirer</button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <template id="orderLineTemplate">
      <div class="row g-2 align-items-end order-line mb-2">
        <div class="col-md-7">
          <label class="form-label" for="orderProductTemplate">Produit</label>
          <select class="form-select" id="orderProductTemplate" name="product_ids[]" required>
            <option value="">Choisir un produit</option>
            <?php foreach ($products as $product): ?>
              <option value="<?= e($product['id']) ?>"><?= e($product['nom']) ?> · <?= e(number_format((float)$product['prix'], 0, ',', ' ')) ?> Ar</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label" for="orderQuantityTemplate">Quantité</label>
          <input class="form-control" id="orderQuantityTemplate" name="quantities[]" type="number" min="1" max="9999" step="1" required value="1">
        </div>
        <div class="col-md-2 d-grid">
          <button class="btn btn-outline-danger remove-order-line" type="button" title="Retirer ce produit">Retirer</button>
        </div>
      </div>
    </template>

    <button class="btn btn-primary" type="submit" <?= (!$products || !$customers) ? 'disabled' : '' ?>><?= $mode === 'create' ? 'Créer la commande' : 'Enregistrer les modifications' ?></button>
  </form>
</main>
<script src="/js/admin-forms.js" defer></script>
</body>
</html>