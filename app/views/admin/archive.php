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
  <?php if (!empty($purgeError)): ?>
    <div class="alert alert-danger" role="alert"><?= e($purgeError) ?></div>
  <?php elseif (!empty($purged)): ?>
    <div class="alert alert-success" role="status">L’élément et sa copie d’archive ont été supprimés définitivement.</div>
  <?php endif; ?>

  <div class="table-responsive bg-white border rounded">
    <table class="table table-striped align-middle mb-0">
      <thead>
        <tr>
          <th scope="col">Type</th>
          <th scope="col">Référence</th>
          <th scope="col">Date d’archivage</th>
          <th scope="col">Archivé par</th>
          <th scope="col">Données conservées</th>
          <?php if (!empty($canPermanentlyDelete)): ?>
            <th scope="col">Action</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (!$records): ?>
          <tr><td colspan="<?= !empty($canPermanentlyDelete) ? 6 : 5 ?>" class="text-center text-muted py-4">Aucune archive.</td></tr>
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
              <?php if (!empty($canPermanentlyDelete)): ?>
                <td>
                  <form
                    method="post"
                    action="/admin/archive/<?= e($record['id']) ?>/purge"
                    onsubmit="return confirm('Cette suppression est définitive et irréversible. Continuer ?')"
                  >
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <button class="btn btn-outline-danger btn-sm" type="submit">
                      Supprimer définitivement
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
</main>
</body>
</html>
