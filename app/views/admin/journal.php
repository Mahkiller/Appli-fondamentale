<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Journal des actions | Gargote</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php include __DIR__ . '/../partials/navigation.php'; ?>
<main class="container py-4">
  <h1 class="h2">Journal des actions</h1>
  <p class="text-muted">Les 200 actions les plus récentes de restauration et de suppression définitive.</p>

  <div class="table-responsive bg-white border rounded">
    <table class="table table-striped align-middle mb-0">
      <thead>
        <tr>
          <th scope="col">Date</th>
          <th scope="col">Utilisateur</th>
          <th scope="col">Action</th>
          <th scope="col">Élément</th>
          <th scope="col">Référence</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$records): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">Aucune action enregistrée.</td></tr>
        <?php else: ?>
          <?php foreach ($records as $record): ?>
            <tr>
              <td><?= e(date('d/m/Y H:i', strtotime($record['created_at']))) ?></td>
              <td><?= e($record['user_name']) ?></td>
              <td><?= e($actionLabels[$record['action']] ?? $record['action']) ?></td>
              <td><?= e($entityLabels[$record['entity_type']] ?? $record['entity_type']) ?></td>
              <td>#<?= e($record['entity_id']) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>
</body>
</html>