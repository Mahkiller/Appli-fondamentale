<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Archives | Gargote</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/navigation.php'; ?>
<main class="container py-4">
  <h1 class="h2">Archives</h1>
  <p class="text-muted">Les éléments archivés sont masqués des listes actives. Leurs données liées restent dans la base.</p>

  <div class="table-responsive bg-white border rounded">
    <table class="table table-striped align-middle mb-0">
      <thead>
        <tr>
          <th scope="col">Type</th>
          <th scope="col">Référence</th>
          <th scope="col">Date d’archivage</th>
          <th scope="col">Archivé par</th>
          <th scope="col">Données conservées</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$records): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">Aucune archive.</td></tr>
        <?php else: ?>
          <?php foreach ($records as $record): ?>
            <tr>
              <td><?= e($entityLabels[$record['entity_type']] ?? $record['entity_type']) ?></td>
              <td>#<?= e($record['entity_id']) ?></td>
              <td><?= e(date('d/m/Y H:i', strtotime($record['deleted_at']))) ?></td>
              <td><?= e($record['deleted_by_name'] ?: '—') ?></td>
              <td>
                <details>
                  <summary>Afficher la copie et les éléments liés</summary>
                  <pre class="small text-wrap mb-0 mt-2"><?= e(json_encode($record['snapshot'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>
                </details>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>
</body>
</html>
