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

  <?php if (!empty($dashboardOrders)): ?>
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
                <p class="h2 mb-0"><?= e($dashboardPeriod['count']) ?></p>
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
            $chartDataMax = max(array_column($chartPoints, 'revenue'));
            $chartScale = pow(10, floor(log10(max(1, $chartDataMax))));
            $chartTick = ceil(($chartDataMax / 4) / $chartScale) * $chartScale;
            $chartAxisMax = max($chartTick * 4, 1);
            $chartPlotWidth = $chartWidth - $chartLeft - $chartRight;
            $chartPlotHeight = $chartBottom - $chartTop;
            $chartCoordinates = [];
            foreach ($chartPoints as $index => $point) {
              $x = count($chartPoints) === 1
                ? $chartLeft + $chartPlotWidth / 2
                : $chartLeft + $index * $chartPlotWidth / (count($chartPoints) - 1);
              $y = $chartBottom - ($point['revenue'] / $chartAxisMax * $chartPlotHeight);
              $chartCoordinates[] = round($x, 2) . ',' . round($y, 2);
            }
            $chartAreaPath = '';
            if ($chartDataMax > 0) {
              $chartAreaPath = 'M ' . $chartLeft . ' ' . $chartBottom . ' L '
                . implode(' L ', $chartCoordinates)
                . ' L ' . ($chartLeft + $chartPlotWidth) . ' ' . $chartBottom . ' Z';
            }
            $chartLabelStep = max(1, (int)ceil(count($chartPoints) / 8));
          ?>
          <?php if ($chartDataMax > 0): ?>
          <div class="table-responsive rounded bg-light p-2">
            <svg class="w-100" style="min-width: 720px" viewBox="0 0 <?= e($chartWidth) ?> <?= e($chartHeight) ?>" role="img" aria-labelledby="revenue-chart-svg-title revenue-chart-svg-description">
              <title id="revenue-chart-svg-title">Évolution des ventes payées</title>
              <desc id="revenue-chart-svg-description">Graphique du chiffre d’affaires des commandes payées pour la période choisie.</desc>
              <defs>
                <linearGradient id="revenue-chart-area" x1="0" x2="0" y1="0" y2="1">
                  <stop offset="0%" stop-color="#198754" stop-opacity=".28" />
                  <stop offset="100%" stop-color="#198754" stop-opacity=".02" />
                </linearGradient>
              </defs>
              <?php for ($grid = 0; $grid <= 4; $grid++): ?>
                <?php
                  $gridY = $chartBottom - $grid * $chartPlotHeight / 4;
                  $gridValue = $chartAxisMax * $grid / 4;
                ?>
                <line x1="<?= e($chartLeft) ?>" y1="<?= e($gridY) ?>" x2="<?= e($chartWidth - $chartRight) ?>" y2="<?= e($gridY) ?>" stroke="#dce3e8" stroke-width="1" stroke-dasharray="4 5" />
                <text x="<?= e($chartLeft - 8) ?>" y="<?= e($gridY + 4) ?>" text-anchor="end" fill="#6c757d" font-size="12"><?= e(number_format($gridValue, 0, ',', ' ')) ?></text>
              <?php endfor; ?>
              <path d="<?= e($chartAreaPath) ?>" fill="url(#revenue-chart-area)" />
              <polyline points="<?= e(implode(' ', $chartCoordinates)) ?>" fill="none" stroke="#13734a" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" />
              <?php foreach ($chartPoints as $index => $point): ?>
                <?php
                  $x = count($chartPoints) === 1
                    ? $chartLeft + $chartPlotWidth / 2
                    : $chartLeft + $index * $chartPlotWidth / (count($chartPoints) - 1);
                  $y = $chartBottom - ($point['revenue'] / $chartAxisMax * $chartPlotHeight);
                ?>
                <?php if ($point['revenue'] > 0): ?>
                  <circle cx="<?= e($x) ?>" cy="<?= e($y) ?>" r="5" fill="#13734a" stroke="#fff" stroke-width="2">
                    <title><?= e($point['label']) ?> : <?= e(number_format($point['revenue'], 0, ',', ' ')) ?> Ar</title>
                  </circle>
                <?php endif; ?>
                <?php if ($index % $chartLabelStep === 0 || $index === count($chartPoints) - 1): ?>
                  <text x="<?= e($x) ?>" y="<?= e($chartBottom + 22) ?>" text-anchor="middle" fill="#6c757d" font-size="12"><?= e($point['label']) ?></text>
                <?php endif; ?>
              <?php endforeach; ?>
              <text x="<?= e($chartLeft) ?>" y="<?= e($chartTop + 4) ?>" fill="#6c757d" font-size="12">Montant (Ar)</text>
            </svg>
          </div>
          <?php else: ?>
            <p class="alert alert-light border mb-0" role="status">Aucune vente payée sur cette période pour afficher le graphique.</p>
          <?php endif; ?>
        </div>
      </section>

      <?php if ($dashboardOrders['rows']): ?>
        <?php
          $firstOrderNumber = (($dashboardOrders['page'] - 1) * 5) + 1;
          $lastOrderNumber = min($dashboardPeriod['count'], $dashboardOrders['page'] * 5);
        ?>
        <p class="small text-muted mb-2">
          Commandes <?= e($firstOrderNumber) ?> à <?= e($lastOrderNumber) ?> sur <?= e($dashboardPeriod['count']) ?>
        </p>
        <div class="table-responsive bg-white border rounded">
          <table class="table table-striped table-hover align-middle mb-0">
            <thead>
              <tr>
                <th scope="col">N°</th>
                <th scope="col">Client</th>
                <th scope="col">Statut</th>
                <th scope="col">Date</th>
                <th scope="col">Montant</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($dashboardOrders['rows'] as $order): ?>
                <tr>
                  <td><a class="link-dark fw-semibold" href="/commandes/<?= e($order['id']) ?>">#<?= e($order['id']) ?></a></td>
                  <td><?= e($order['customer_name']) ?></td>
                  <td><span class="badge <?= e($statusClasses[$order['statut']] ?? 'bg-secondary') ?>"><?= e($statusLabels[$order['statut']] ?? $order['statut']) ?></span></td>
                  <td><?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></td>
                  <td><?= e(number_format((float)$order['montant_total'], 0, ',', ' ')) ?> Ar</td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if ($dashboardOrders['pages'] > 1): ?>
          <?php
            $pageQuery = [
              'period' => $dashboardPeriod['period'],
              'date_from' => $dashboardPeriod['date_from'],
              'date_to' => $dashboardPeriod['date_to'],
            ];
          ?>
          <nav class="mt-3" aria-label="Pagination des commandes du tableau de bord">
            <ul class="pagination pagination-sm justify-content-center align-items-center mb-0">
              <?php if ($dashboardOrders['page'] > 1): ?>
                <li class="page-item">
                  <a class="page-link" href="/?<?= e(http_build_query($pageQuery + ['dashboard_page' => $dashboardOrders['page'] - 1])) ?>" aria-label="Page précédente">Précédent</a>
                </li>
              <?php endif; ?>
              <li class="page-item disabled" aria-current="page">
                <span class="page-link">Page <?= e($dashboardOrders['page']) ?> / <?= e($dashboardOrders['pages']) ?></span>
              </li>
              <?php if ($dashboardOrders['page'] < $dashboardOrders['pages']): ?>
                <li class="page-item">
                  <a class="page-link" href="/?<?= e(http_build_query($pageQuery + ['dashboard_page' => $dashboardOrders['page'] + 1])) ?>" aria-label="Page suivante">Suivant</a>
                </li>
              <?php endif; ?>
            </ul>
          </nav>
        <?php endif; ?>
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
