<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Corbeille | Gargote</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/navigation.php'; ?>
<main class="container py-4">
  <h1 class="h2">Corbeille</h1>
  <p class="text-muted">Éléments supprimés des listes actives. Leurs données liées restent dans la base.</p>
  <?php if (($_GET['restaure'] ?? '') === '1'): ?>
    <div class="alert alert-success" role="status">L’élément a été restauré.</div>
  <?php endif; ?>
  <?php if (($_GET['supprime-definitivement'] ?? '') === '1'): ?>
    <div class="alert alert-success" role="status">L’élément a été supprimé définitivement.</div>
  <?php endif; ?>
  <?php if (($_GET['conserve'] ?? '') === '1'): ?>
    <div class="alert alert-warning" role="alert">Des données liées utilisent cet élément. Il ne peut pas être supprimé définitivement.</div>
  <?php endif; ?>

  <div class="table-responsive bg-white border rounded">
    <table class="table table-striped align-middle mb-0">
      <thead>
        <tr>
          <th scope="col">Type</th>
          <th scope="col">Référence</th>
          <th scope="col">Date de suppression</th>
          <th scope="col">Supprimé par</th>
          <th scope="col">Données conservées</th>
          <th scope="col">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$records): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">La corbeille est vide.</td></tr>
        <?php else: ?>
          <?php foreach ($records as $record): ?>
            <tr>
              <td><?= e($entityLabels[$record['entity_type']] ?? $record['entity_type']) ?></td>
              <td>#<?= e($record['entity_id']) ?></td>
              <td><?= e(date('d/m/Y H:i', strtotime($record['deleted_at']))) ?></td>
              <td><?= e($record['deleted_by_name'] ?: '—') ?></td>
              <td>
                <?php if ($record['snapshot'] !== null): ?>
                  <details>
                    <summary>Afficher la copie et les éléments liés</summary>
                    <pre class="small text-wrap mb-0 mt-2"><?= e(json_encode($record['snapshot'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>
                  </details>
                <?php else: ?>
                  —
                <?php endif; ?>
              </td>
              <td>
                <div class="d-flex flex-wrap gap-2">
                  <form method="post" action="/corbeille/<?= e($record['entity_type']) ?>/<?= e($record['entity_id']) ?>/restaurer">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <button class="btn btn-sm btn-outline-primary" type="submit">Restaurer</button>
                  </form>
                  <?php if (($user['role'] ?? '') === 'administrateur'): ?>
                    <form method="post" action="/corbeille/<?= e($record['entity_type']) ?>/<?= e($record['entity_id']) ?>/supprimer-definitivement" onsubmit="return confirm('Supprimer définitivement cet élément ? Cette action est irréversible.');">
                      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                      <button class="btn btn-sm btn-outline-danger" type="submit">Supprimer définitivement</button>
                    </form>
                  <?php endif; ?>
                </div>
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
