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

      <section class="card mb-3" aria-labelledby="revenue-trend-title">
        <div class="card-body">
          <h3 id="revenue-trend-title" class="h6 mb-1">Évolution du chiffre d’affaires</h3>
          <p class="small text-muted mb-3">
            Ventes payées<?= $dashboardPeriod['trend']['granularity'] === 'hour' ? ' par heure' : ($dashboardPeriod['trend']['granularity'] === 'day' ? ' par jour' : ' par mois') ?> sur la période sélectionnée.
          </p>
          <?php
            $chartPoints = $dashboardPeriod['trend']['points'];
            $chartWidth = 900;
            $chartHeight = 300;
            $chartLeft = 72;
            $chartRight = 24;
            $chartTop = 20;
            $chartBottom = 242;
            $chartMax = max(1, max(array_column($chartPoints, 'revenue')));
            $chartPlotWidth = $chartWidth - $chartLeft - $chartRight;
            $chartPlotHeight = $chartBottom - $chartTop;
            $chartCoordinates = [];
            foreach ($chartPoints as $index => $point) {
              $x = count($chartPoints) === 1
                ? $chartLeft + $chartPlotWidth / 2
                : $chartLeft + $index * $chartPlotWidth / (count($chartPoints) - 1);
              $y = $chartBottom - ($point['revenue'] / $chartMax * $chartPlotHeight);
              $chartCoordinates[] = round($x, 2) . ',' . round($y, 2);
            }
            $chartLabelStep = max(1, (int)ceil(count($chartPoints) / 8));
          ?>
          <div class="table-responsive">
            <svg class="w-100" viewBox="0 0 <?= e($chartWidth) ?> <?= e($chartHeight) ?>" role="img" aria-labelledby="revenue-chart-svg-title revenue-chart-svg-description">
              <title id="revenue-chart-svg-title">Évolution des ventes payées</title>
              <desc id="revenue-chart-svg-description">Graphique du chiffre d’affaires des commandes payées pour la période choisie.</desc>
              <?php for ($grid = 0; $grid <= 4; $grid++): ?>
                <?php
                  $gridY = $chartBottom - $grid * $chartPlotHeight / 4;
                  $gridValue = $chartMax * $grid / 4;
                ?>
                <line x1="<?= e($chartLeft) ?>" y1="<?= e($gridY) ?>" x2="<?= e($chartWidth - $chartRight) ?>" y2="<?= e($gridY) ?>" stroke="#dee2e6" stroke-width="1" />
                <text x="<?= e($chartLeft - 8) ?>" y="<?= e($gridY + 4) ?>" text-anchor="end" fill="#6c757d" font-size="12"><?= e(number_format($gridValue, 0, ',', ' ')) ?></text>
              <?php endfor; ?>
              <?php if (max(array_column($chartPoints, 'revenue')) > 0): ?>
                <polyline points="<?= e(implode(' ', $chartCoordinates)) ?>" fill="none" stroke="#198754" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
              <?php endif; ?>
              <?php foreach ($chartPoints as $index => $point): ?>
                <?php
                  $x = count($chartPoints) === 1
                    ? $chartLeft + $chartPlotWidth / 2
                    : $chartLeft + $index * $chartPlotWidth / (count($chartPoints) - 1);
                  $y = $chartBottom - ($point['revenue'] / $chartMax * $chartPlotHeight);
                ?>
                <circle cx="<?= e($x) ?>" cy="<?= e($y) ?>" r="4" fill="#198754">
                  <title><?= e($point['label']) ?> : <?= e(number_format($point['revenue'], 0, ',', ' ')) ?> Ar</title>
                </circle>
                <?php if ($index % $chartLabelStep === 0 || $index === count($chartPoints) - 1): ?>
                  <text x="<?= e($x) ?>" y="<?= e($chartBottom + 22) ?>" text-anchor="middle" fill="#6c757d" font-size="12"><?= e($point['label']) ?></text>
                <?php endif; ?>
              <?php endforeach; ?>
              <text x="<?= e($chartLeft) ?>" y="<?= e($chartTop + 4) ?>" fill="#6c757d" font-size="12">Montant (Ar)</text>
            </svg>
          </div>
        </div>
      </section>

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
