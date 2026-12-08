<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $type === 'produits' ? 'Produit' : 'Commande' ?> | Gargote</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/navigation.php'; ?>
<main class="container py-4">
  <p><a class="btn btn-outline-secondary" href="/<?= e($type) ?>">Retour à la liste</a></p>

  <?php if ($type === 'produits'): ?>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
      <h1 class="h2 mb-0"><?= e($detail['nom']) ?></h1>
      <?php if (!empty($canManageProducts)): ?>
        <a class="btn btn-primary" href="/produits/<?= e($detail['id']) ?>/modifier">Modifier le produit</a>
      <?php endif; ?>
    </div>
    <?php if (!empty($saved)): ?>
      <div class="alert alert-success" role="status">Le produit a été enregistré.</div>
    <?php endif; ?>
    <section class="card" aria-label="Détails du produit">
      <div class="card-body">
        <dl class="row mb-0">
          <dt class="col-sm-3">Catégorie</dt>
          <dd class="col-sm-9"><?= e($detail['category_name']) ?></dd>
          <dt class="col-sm-3">Description</dt>
          <dd class="col-sm-9"><?= nl2br(e($detail['description'] ?: 'Aucune description.')) ?></dd>
          <dt class="col-sm-3">Prix</dt>
          <dd class="col-sm-9"><?= e(number_format((float)$detail['prix'], 0, ',', ' ')) ?> Ar</dd>
          <dt class="col-sm-3">Stock</dt>
          <dd class="col-sm-9"><?= e($detail['stock']) ?></dd>
          <dt class="col-sm-3">Référence</dt>
          <dd class="col-sm-9">#<?= e($detail['id']) ?></dd>
        </dl>
      </div>
    </section>
  <?php else: ?>
    <?php if (!empty($created)): ?>
      <div class="alert alert-success" role="status">La commande a été créée en brouillon. Le stock sera vérifié lors de sa validation.</div>
    <?php endif; ?>
    <?php if (!empty($orderUpdated)): ?>
      <div class="alert alert-success" role="status">La commande a été modifiée.</div>
    <?php endif; ?>
    <?php if (!empty($statusChanged)): ?>
      <div class="alert alert-success" role="status">Le statut de la commande a été mis à jour.</div>
    <?php endif; ?>
    <?php if (!empty($statusError)): ?>
      <div class="alert alert-danger" role="alert"><?= e($statusError) ?></div>
    <?php endif; ?>
    <?php if ($detail['statut'] === 'draft' && !empty($canManageOrderStatus) && empty($isAdministrator)): ?>
      <div class="alert alert-info" role="status">Seul un administrateur peut valider cette commande.</div>
    <?php endif; ?>
    <?php
      $statusLabels = ['draft' => 'Brouillon', 'validated' => 'Validée', 'delivered' => 'Livrée', 'cancelled' => 'Annulée'];
      $statusClasses = ['draft' => 'bg-warning text-dark', 'validated' => 'bg-primary', 'delivered' => 'bg-success', 'cancelled' => 'bg-secondary'];
    ?>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
      <div>
        <h1 class="h2 mb-2">Commande #<?= e($detail['id']) ?></h1>
        <span class="badge <?= e($statusClasses[$detail['statut']] ?? 'bg-secondary') ?>"><?= e($statusLabels[$detail['statut']] ?? $detail['statut']) ?></span>
      </div>
      <p class="h4 mb-0"><?= e(number_format((float)$detail['montant_total'], 0, ',', ' ')) ?> Ar</p>
    </div>

    <section class="card mb-4" aria-label="Informations de la commande">
      <div class="card-body">
        <dl class="row mb-0">
          <dt class="col-sm-3">Client</dt>
          <dd class="col-sm-9"><?= e($detail['customer_name']) ?></dd>
          <dt class="col-sm-3">Téléphone</dt>
          <dd class="col-sm-9"><?= e($detail['customer_telephone'] ?: '—') ?></dd>
          <dt class="col-sm-3">Adresse</dt>
          <dd class="col-sm-9"><?= e($detail['customer_address'] ?: '—') ?></dd>
          <dt class="col-sm-3">Enregistrée par</dt>
          <dd class="col-sm-9"><?= e($detail['employee_name']) ?></dd>
          <dt class="col-sm-3">Date</dt>
          <dd class="col-sm-9"><?= e(date('d/m/Y H:i', strtotime($detail['created_at']))) ?></dd>
        </dl>
      </div>
    </section>

    <?php if (!empty($canEditOrder)): ?>
      <p><a class="btn btn-outline-primary mb-4" href="/commandes/<?= e($detail['id']) ?>/modifier">Modifier cette commande</a></p>
    <?php endif; ?>

    <?php if (!empty($canManageOrderStatus)): ?>
      <?php
        $statusActions = [
          'draft' => ['validated' => 'Valider la commande', 'cancelled' => 'Annuler la commande'],
          'validated' => ['delivered' => 'Marquer comme livrée', 'cancelled' => 'Annuler la commande'],
        ];
        if (empty($isAdministrator)) {
          unset($statusActions['draft']['validated']);
        }
      ?>
      <?php if (!empty($statusActions[$detail['statut']])): ?>
        <section class="card mb-4" aria-label="Changer le statut de la commande">
          <div class="card-body">
            <h2 class="h5">Actions</h2>
            <div class="d-flex flex-wrap gap-2">
              <?php foreach ($statusActions[$detail['statut']] as $nextStatus => $actionLabel): ?>
                <form method="post" action="/commandes/<?= e($detail['id']) ?>/statut" onsubmit="<?= $nextStatus === 'cancelled' ? "return confirm('Annuler cette commande ?" . ($detail['statut'] === 'validated' ? " Le stock sera restitué." : '') . "')" : '' ?>">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="statut" value="<?= e($nextStatus) ?>">
                  <button class="btn <?= $nextStatus === 'cancelled' ? 'btn-outline-danger' : 'btn-primary' ?>" type="submit"><?= e($actionLabel) ?></button>
                </form>
              <?php endforeach; ?>
            </div>
          </div>
        </section>
      <?php endif; ?>
    <?php endif; ?>

    <h2 class="h5 mb-3">Articles commandés</h2>
    <div class="table-responsive bg-white border rounded">
      <table class="table table-striped align-middle mb-0">
        <thead>
          <tr><th scope="col">Produit</th><th scope="col">Quantité</th><th scope="col">Prix unitaire</th><th scope="col">Total</th></tr>
        </thead>
        <tbody>
          <?php if (!$items): ?>
            <tr><td class="text-center text-muted py-4" colspan="4">Cette commande ne contient aucun article.</td></tr>
          <?php else: ?>
            <?php foreach ($items as $item): ?>
              <tr>
                <td><?= e($item['product_name']) ?></td>
                <td><?= e($item['quantite']) ?></td>
                <td><?= e(number_format((float)$item['prix_unitaire'], 0, ',', ' ')) ?> Ar</td>
                <td><?= e(number_format((float)$item['line_total'], 0, ',', ' ')) ?> Ar</td>
              </tr>
              <?php if (!empty($statusErrorProductId) && (int)$statusErrorProductId === (int)$item['product_id']): ?>
                <tr><td class="text-danger small pt-0" colspan="4" role="alert"><?= e($statusError) ?></td></tr>
              <?php endif; ?>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</main>
</body>
</html>