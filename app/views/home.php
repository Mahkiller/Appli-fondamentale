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

  <?php if (!empty($todayOrders)): ?>
    <?php
      $statusLabels = [
        'en_cours' => 'En cours',
        'payee' => 'Payée',
        'annulee' => 'Annulée',
      ];
      $statusClasses = [
        'en_cours' => 'bg-warning text-dark',
        'payee' => 'bg-success',
        'annulee' => 'bg-secondary',
      ];
    ?>
    <section class="mt-4" aria-labelledby="today-orders-title">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 id="today-orders-title" class="h5 mb-0">Tableau de bord</h2>
        <a href="/commandes?date_from=<?= e($dashboardPeriod['date_from']) ?>&amp;date_to=<?= e($dashboardPeriod['date_to']) ?>">Voir toutes les commandes</a>
      </div>

      <form method="get" action="/" class="card card-body mb-3">
        <div class="row g-3 align-items-end">
          <div class="col-md-4">
            <label for="dashboard-period" class="form-label">Choix de la période</label>
            <select id="dashboard-period" name="period" class="form-select">
              <option value="today" <?= $dashboardPeriod['period'] === 'today' ? 'selected' : '' ?>>Aujourd’hui</option>
              <option value="week" <?= $dashboardPeriod['period'] === 'week' ? 'selected' : '' ?>>Cette semaine</option>
              <option value="month" <?= $dashboardPeriod['period'] === 'month' ? 'selected' : '' ?>>Ce mois</option>
              <option value="custom" <?= $dashboardPeriod['period'] === 'custom' ? 'selected' : '' ?>>Période personnalisée</option>
            </select>
          </div>
          <div class="col-md-3">
            <label for="dashboard-date-from" class="form-label">Du</label>
            <input id="dashboard-date-from" name="date_from" type="date" class="form-control" value="<?= e($dashboardPeriod['date_from']) ?>">
          </div>
          <div class="col-md-3">
            <label for="dashboard-date-to" class="form-label">Au</label>
            <input id="dashboard-date-to" name="date_to" type="date" class="form-control" value="<?= e($dashboardPeriod['date_to']) ?>">
          </div>
          <div class="col-md-2">
            <button class="btn btn-primary w-100" type="submit">Afficher</button>
          </div>
        </div>
      </form>

      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <div class="card border-primary h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
              <div>
                <h3 class="h6 text-muted mb-1">Commandes</h3>
                <p class="h2 mb-0"><?= e($todayOrders['count']) ?></p>
              </div>
              <span class="badge bg-primary rounded-pill"><?= e(date('d/m/Y', strtotime($dashboardPeriod['date_from']))) ?></span>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card border-warning h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
              <div>
                <h3 class="h6 text-muted mb-1">Commandes en attente</h3>
                <p class="h2 mb-0"><?= e($dashboardPeriod['pending']) ?></p>
              </div>
              <span class="badge bg-warning text-dark rounded-pill">En cours</span>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card border-success h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
              <div>
                <h3 class="h6 text-muted mb-1">Chiffre d’affaires de la période</h3>
                <p class="h2 mb-0"><?= e(number_format((float)$todayRevenue, 0, ',', ' ')) ?> Ar</p>
              </div>
              <span class="badge bg-success rounded-pill">Payées</span>
            </div>
          </div>
        </div>
      </div>

      <?php if ($todayOrders['rows']): ?>
        <div class="table-responsive bg-white border rounded">
          <table class="table table-striped table-hover align-middle mb-0">
            <thead>
              <tr>
                <th scope="col">N°</th>
                <th scope="col">Client</th>
                <th scope="col">Statut</th>
                <th scope="col">Heure</th>
                <th scope="col">Montant</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($todayOrders['rows'] as $order): ?>
                <tr>
                  <td><a class="link-dark fw-semibold" href="/commandes/<?= e($order['id']) ?>">#<?= e($order['id']) ?></a></td>
                  <td><?= e($order['customer_name']) ?></td>
                  <td><span class="badge <?= e($statusClasses[$order['statut']] ?? 'bg-secondary') ?>"><?= e($statusLabels[$order['statut']] ?? $order['statut']) ?></span></td>
                  <td><?= e(date('H:i', strtotime($order['created_at']))) ?></td>
                  <td><?= e(number_format((float)$order['montant_total'], 0, ',', ' ')) ?> Ar</td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="alert alert-light border mb-0" role="status">Aucune commande n’a été enregistrée pour cette période.</div>
      <?php endif; ?>
    </section>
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
