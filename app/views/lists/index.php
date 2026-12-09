<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | Gargote</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
  <link rel="stylesheet" href="/css/catalog.css">
</head>

<body class="bg-light">

<?php include __DIR__ . '/../partials/navigation.php'; ?>

<main class="container py-4">

  <div class="mb-4">
    <h1 class="h2 mb-1"><?= e($title) ?></h1>
    <p class="text-muted mb-0"><?= e($description) ?></p>
  </div>

  <?php if ($type === 'produits' && !empty($canManageProducts)): ?>
    <p>
      <a class="btn btn-primary" href="/produits/nouveau">
        Ajouter un produit
      </a>
    </p>
  <?php endif; ?>

  <?php if (!empty($deleted)): ?>
    <div class="alert alert-success" role="status">
      L’élément a été archivé. Ses données et ses éléments liés restent conservés.

      <?php if (!empty($canDelete)): ?>
        <a href="/admin/archive">Consulter les archives</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <!-- FORMULAIRE DES FILTRES -->
  <form method="get" action="/<?= e($type) ?>" class="card card-body mb-4">
    <input type="hidden" name="sort" value="<?= e($result['sort']) ?>">
    <input type="hidden" name="direction" value="<?= e($result['direction']) ?>">

    <div class="row g-3 align-items-end">

      <!-- Recherche -->
      <div class="col-md-5">
        <label for="search" class="form-label">
          Recherche
        </label>

        <input
          id="search"
          name="search"
          type="search"
          class="form-control"
          value="<?= e($filters['search']) ?>"
          placeholder="Saisir un nom ou un mot-clé"
        >
      </div>

      <!-- Filtres des clients -->
      <?php if ($type === 'clients'): ?>

        <div class="col-md-3">
          <label for="contact" class="form-label">
            Téléphone
          </label>

          <select id="contact" name="contact" class="form-select">

            <option value="" <?= $filters['contact'] === '' ? 'selected' : '' ?>>
              Tous les clients
            </option>

            <option value="with" <?= $filters['contact'] === 'with' ? 'selected' : '' ?>>
              Téléphone renseigné
            </option>

            <option value="without" <?= $filters['contact'] === 'without' ? 'selected' : '' ?>>
              Sans téléphone
            </option>

          </select>
        </div>

      <!-- Filtres des produits -->
      <?php elseif ($type === 'produits'): ?>

        <div class="col-md-3">
          <label for="category" class="form-label">
            Catégorie
          </label>

          <select id="category" name="category" class="form-select">

            <option value="">
              Toutes les catégories
            </option>

            <?php foreach ($categories as $category): ?>

              <option
                value="<?= e($category['id']) ?>"
                <?= $filters['category'] === (string)$category['id'] ? 'selected' : '' ?>
              >
                <?= e($category['nom']) ?>
              </option>

            <?php endforeach; ?>

          </select>
        </div>

      <!-- Filtres des commandes -->
      <?php elseif ($type === 'commandes'): ?>

        <div class="col-md-3">
          <label for="status" class="form-label">
            Statut
          </label>

          <select id="status" name="status" class="form-select">

            <option value="">
              Tous les statuts
            </option>

            <?php foreach ($statuses as $value => $label): ?>

              <option
                value="<?= e($value) ?>"
                <?= $filters['status'] === $value ? 'selected' : '' ?>
              >
                <?= e($label) ?>
              </option>

            <?php endforeach; ?>

          </select>
        </div>

        <div class="col-md-3">
          <label for="date_from" class="form-label">
            Date de début
          </label>

          <input
            id="date_from"
            name="date_from"
            type="date"
            class="form-control"
            value="<?= e($filters['date_from']) ?>"
          >
        </div>

        <div class="col-md-3">
          <label for="date_to" class="form-label">
            Date de fin
          </label>

          <input
            id="date_to"
            name="date_to"
            type="date"
            class="form-control"
            value="<?= e($filters['date_to']) ?>"
          >
        </div>

      <?php endif; ?>

      <!-- Boutons -->
      <div class="col-md-auto">

        <button class="btn btn-primary" type="submit">
          Filtrer
        </button>

        <a class="btn btn-outline-secondary" href="/<?= e($type) ?>">
          Réinitialiser
        </a>

      </div>

    </div>
  </form>

  <!-- NOMBRE DE RÉSULTATS -->
  <div class="d-flex justify-content-between align-items-center mb-2">

    <p class="text-muted mb-0">
      <?= e($result['total']) ?>
      résultat<?= $result['total'] > 1 ? 's' : '' ?>
    </p>

    <span class="small text-muted">
      <?= in_array($type, ['produits', 'commandes'], true)
        ? 'Cliquer sur une ligne pour voir le détail; en-têtes pour trier'
        : 'Cliquer sur un en-tête pour trier' ?>
    </span>

  </div>

  <!-- TABLEAU -->
  <div class="table-responsive bg-white border rounded">

    <table class="table table-striped table-hover align-middle mb-0">

      <thead>
        <tr>

          <?php foreach ($result['columns'] as $column): ?>

            <?php

              $sortKeys = [
                'nom' => 'nom',
                'telephone' => 'telephone',
                'adresse' => 'adresse',
                'category_name' => 'category',
                'prix' => 'prix',
                'id' => 'id',
                'stock' => 'stock',
                'customer_name' => 'client',
                'statut' => 'statut',
                'created_at' => 'date',
                'montant_total' => 'montant',
              ];

              $columnSort = $sortKeys[$column['key']] ?? 'id';

              $nextDirection =
                $result['sort'] === $columnSort
                && $result['direction'] === 'asc'
                ? 'desc'
                : 'asc';

              // Conserver les filtres lors du tri
              $query = array_filter([
                'search' => $filters['search'],
                'contact' => $filters['contact'],
                'category' => $filters['category'],
                'status' => $filters['status'],
                'date_from' => $filters['date_from'],
                'date_to' => $filters['date_to'],
                'sort' => $columnSort,
                'direction' => $nextDirection,
              ], function ($value) {
                return $value !== '';
              });

            ?>

            <th scope="col">

              <a
                class="link-dark text-decoration-none"
                href="/<?= e($type) ?>?<?= e(http_build_query($query)) ?>"
              >

                <?= e($column['label']) ?>

                <?php if ($result['sort'] === $columnSort): ?>

                  <span aria-hidden="true">
                    <?= $result['direction'] === 'asc' ? '↑' : '↓' ?>
                  </span>

                <?php endif; ?>

              </a>

            </th>

          <?php endforeach; ?>

          <?php if (!empty($canManageProducts)): ?>
            <th scope="col">Modification</th>
          <?php endif; ?>

          <?php if (!empty($canDelete)): ?>
            <th scope="col">Suppression</th>
          <?php endif; ?>

        </tr>
      </thead>

      <tbody>

        <?php if (!$result['rows']): ?>

          <tr>
            <td
              class="text-center text-muted py-4"
              colspan="<?= count($result['columns']) + (!empty($canManageProducts) ? 1 : 0) + (!empty($canDelete) ? 1 : 0) ?>"
              role="status"
            >
              Aucun résultat ne correspond à votre recherche et aux filtres sélectionnés.
              Modifiez vos critères ou cliquez sur « Réinitialiser » pour afficher toute la liste.
            </td>
          </tr>

        <?php else: ?>

          <?php foreach ($result['rows'] as $row): ?>

            <?php

              $detailUrl = $type === 'produits'
                ? '/produits/' . $row['id']
                : ($type === 'commandes'
                  ? '/commandes/' . $row['id']
                  : '');

            ?>

            <tr<?= $detailUrl !== ''
              ? ' class="catalog-row" data-detail-url="' . e($detailUrl) . '"'
              : '' ?>>

              <?php foreach ($result['columns'] as $column): ?>

                <?php $value = $row[$column['key']] ?? ''; ?>

                <td>

                  <?php if ($type === 'produits' && $column['key'] === 'nom'): ?>

                    <a class="link-dark fw-semibold" href="<?= e($detailUrl) ?>">
                      <?= e($value !== '' ? $value : '—') ?>
                    </a>

                  <?php elseif ($type === 'commandes' && $column['key'] === 'id'): ?>

                    <a class="link-dark fw-semibold" href="<?= e($detailUrl) ?>">
                      N° <?= e($value) ?>
                    </a>

                  <?php elseif ($column['key'] === 'statut'): ?>

                    <?php
                      $statusLabels = [
                        'en_cours' => 'En cours',
                        'payee' => 'Payée',
                        'annulee' => 'Annulée'
                      ];
                    ?>

                    <?= e($statusLabels[$value] ?? $value) ?>

                  <?php elseif ($column['key'] === 'prix' || $column['key'] === 'montant_total'): ?>

                    <?= e(number_format((float)$value, 0, ',', ' ')) ?> Ar

                  <?php elseif ($column['key'] === 'stock'): ?>

                    <?= e($value) ?>

                  <?php elseif ($column['key'] === 'created_at'): ?>

                    <?= e(date('d/m/Y H:i', strtotime($value))) ?>

                  <?php else: ?>

                    <?= e($value !== '' ? $value : '—') ?>

                  <?php endif; ?>

                </td>

              <?php endforeach; ?>

              <!-- Modification des produits -->
              <?php if ($type === 'produits' && !empty($canManageProducts)): ?>

                <td>
                  <a
                    class="btn btn-outline-primary btn-sm"
                    href="/produits/<?= e($row['id']) ?>/modifier"
                  >
                    Modifier
                  </a>
                </td>

              <?php endif; ?>

              <!-- Suppression -->
              <?php if (!empty($canDelete)): ?>

                <td>

                  <form
                    method="post"
                    action="/<?= e($type) ?>/<?= e($row['id']) ?>/delete"
                    onsubmit="return confirm('Archiver cet élément ? Les données liées seront conservées.')"
                  >

                    <input
                      type="hidden"
                      name="csrf"
                      value="<?= e(csrf_token()) ?>"
                    >

                    <button class="btn btn-outline-danger btn-sm" type="submit">
                      Supprimer
                    </button>

                  </form>

                </td>

              <?php endif; ?>

            </tr>

          <?php endforeach; ?>

        <?php endif; ?>

      </tbody>

    </table>

  </div>

  <!-- PAGINATION -->
  <?php if ($result['pages'] > 1): ?>

    <nav class="mt-4" aria-label="Pagination">

      <?php
        $paginationPages = [1];
        for (
          $pageNumber = max(2, $page - 1);
          $pageNumber <= min($result['pages'] - 1, $page + 1);
          $pageNumber++
        ) {
          $paginationPages[] = $pageNumber;
        }
        if ($result['pages'] > 1) {
          $paginationPages[] = $result['pages'];
        }
        $paginationPages = array_values(array_unique($paginationPages));
      ?>

      <ul class="pagination justify-content-center flex-wrap">
        <?php if ($page > 1): ?>
          <?php
            $previousQuery = array_filter([
              'search' => $filters['search'],
              'contact' => $filters['contact'],
              'category' => $filters['category'],
              'status' => $filters['status'],
              'date_from' => $filters['date_from'],
              'date_to' => $filters['date_to'],
              'sort' => $result['sort'],
              'direction' => $result['direction'],
              'page' => $page - 1,
            ], function ($value) {
              return $value !== '';
            });
          ?>
          <li class="page-item">
            <a class="page-link" href="/<?= e($type) ?>?<?= e(http_build_query($previousQuery)) ?>" aria-label="Page précédente">Précédent</a>
          </li>
        <?php endif; ?>

        <?php $previousPage = 0; ?>
        <?php foreach ($paginationPages as $pageNumber): ?>
          <?php if ($previousPage > 0 && $pageNumber - $previousPage > 1): ?>
            <li class="page-item disabled" aria-hidden="true">
              <span class="page-link">…</span>
            </li>
          <?php endif; ?>

          <?php
            // Conserver les filtres lors du changement de page
            $pageQuery = array_filter([
              'search' => $filters['search'],
              'contact' => $filters['contact'],
              'category' => $filters['category'],
              'status' => $filters['status'],
              'date_from' => $filters['date_from'],
              'date_to' => $filters['date_to'],
              'sort' => $result['sort'],
              'direction' => $result['direction'],
              'page' => $pageNumber,
            ], function ($value) {
              return $value !== '';
            });
          ?>

          <li class="page-item <?= $pageNumber === $page ? 'active' : '' ?>">

            <a
              class="page-link"
              href="/<?= e($type) ?>?<?= e(http_build_query($pageQuery)) ?>"
              <?= $pageNumber === $page ? 'aria-current="page"' : '' ?>
            >
              <?= e($pageNumber) ?>
            </a>

          </li>
          <?php $previousPage = $pageNumber; ?>
        <?php endforeach; ?>

        <?php if ($page < $result['pages']): ?>
          <?php
            $nextQuery = array_filter([
              'search' => $filters['search'],
              'contact' => $filters['contact'],
              'category' => $filters['category'],
              'status' => $filters['status'],
              'date_from' => $filters['date_from'],
              'date_to' => $filters['date_to'],
              'sort' => $result['sort'],
              'direction' => $result['direction'],
              'page' => $page + 1,
            ], function ($value) {
              return $value !== '';
            });
          ?>
          <li class="page-item">
            <a class="page-link" href="/<?= e($type) ?>?<?= e(http_build_query($nextQuery)) ?>" aria-label="Page suivante">Suivant</a>
          </li>
        <?php endif; ?>
      </ul>

    </nav>

  <?php endif; ?>

</main>

<script src="/js/list-details.js" defer></script>

</body>
</html> 